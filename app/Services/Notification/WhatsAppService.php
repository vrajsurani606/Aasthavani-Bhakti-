<?php

namespace App\Services\Notification;

use App\Models\AppSetting;
use App\Models\NotificationLog;
use App\Models\PaymentTransaction;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class WhatsAppService
{
    /**
     * Resolve live WhatsApp configuration from Admin settings with safe config fallbacks.
     */
    public function getConfig(): array
    {
        $enabledRaw = $this->setting('whatsapp_enabled', '1');
        $enabled = filter_var($enabledRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($enabled === null) {
            $enabled = (string) $enabledRaw !== '0';
        }

        $mode = strtolower(trim((string) $this->setting('whatsapp_gateway_mode', '')));
        if (! in_array($mode, ['sandbox', 'live'], true)) {
            $mode = 'auto';
        }

        $provider = strtolower(trim((string) $this->setting('whatsapp_provider', config('services.whatsapp.provider', 'auto'))));
        if (! in_array($provider, ['auto', 'brandbaba', 'meta_cloud'], true)) {
            $provider = 'auto';
        }

        $templateName = trim((string) (
            $this->setting('whatsapp_template_name')
                ?: $this->setting('whatsapp_plan_template_name', config('services.whatsapp.template_name', 'bhakti_vip_order_confirmed'))
        ));
        $language = trim((string) $this->setting('whatsapp_language', config('services.whatsapp.language', 'en')));
        $brandbabaToken = trim((string) $this->setting('brandbaba_api_token', config('services.whatsapp.brandbaba_token', '')));
        $phoneNumberId = trim((string) $this->setting('whatsapp_phone_number_id', config('services.whatsapp.phone_number_id', '')));
        $accessToken = trim((string) $this->setting('whatsapp_access_token', config('services.whatsapp.access_token', '')));
        $apiVersion = trim((string) $this->setting('whatsapp_api_version', config('services.whatsapp.api_version', 'v21.0')));

        return [
            'enabled' => $enabled,
            'gateway_mode' => $mode,
            'provider' => $provider,
            'template_name' => $templateName !== '' ? $templateName : 'bhakti_vip_order_confirmed',
            'language' => $language !== '' ? $language : 'en',
            'brandbaba_token' => $brandbabaToken,
            'phone_number_id' => $phoneNumberId,
            'access_token' => $accessToken,
            'api_version' => $apiVersion !== '' ? $apiVersion : 'v21.0',
        ];
    }

    /**
     * Dispatch the configured WhatsApp order template after a payment webhook creates or settles an order.
     */
    public function sendOrderConfirmation(
        User $user,
        PaymentTransaction $transaction,
        ?Subscription $subscription = null,
        bool $force = false
    ): array {
        $metadata = is_array($transaction->metadata) ? $transaction->metadata : [];

        if (! $force && ! empty($metadata['whatsapp']['sent_at'])) {
            return array_merge($metadata['whatsapp'], ['status' => 'already_sent']);
        }

        // 60-second duplicate lock across simultaneous webhook + redirect calls
        $dedupKey = 'wa_plan_notif_' . ($transaction->transaction_reference ?: ('sub_' . ($subscription?->id ?? $transaction->id)));
        if (! $force && Cache::has($dedupKey)) {
            return Cache::get($dedupKey);
        }

        $config = $this->getConfig();

        if (! $config['enabled']) {
            $result = [
                'status' => 'skipped',
                'reason' => 'whatsapp_disabled',
                'template_name' => $config['template_name'],
                'language' => $config['language'],
                'checked_at' => now()->toIso8601String(),
            ];
            $this->persistTransactionStatus($transaction, $result);
            return $result;
        }

        $recipient = $this->formatRecipient($user->phone, $user->phone_country_code ?: '91');
        if (! $recipient) {
            $result = [
                'status' => 'skipped',
                'reason' => 'missing_phone',
                'template_name' => $config['template_name'],
                'language' => $config['language'],
                'checked_at' => now()->toIso8601String(),
            ];
            $this->persistTransactionStatus($transaction, $result);
            return $result;
        }

        $planName = $transaction->plan?->name ?? ($metadata['plan_name'] ?? 'Aasthavani VIP Pass');
        $validUntil = $subscription?->ends_at?->format('d M Y') ?? now()->addDay()->format('d M Y');
        $formattedAmount = '₹' . number_format((float) $transaction->amount, 2);

        // 5-parameter payload compatible with both Meta Cloud API and BrandBaba HSM templates:
        // [1: Name, 2: Plan Name, 3: Expiry Date, 4: Amount, 5: Order Reference]
        $parameters = [
            $user->name ?: 'Devotee',
            $planName,
            $validUntil,
            $formattedAmount,
            $transaction->transaction_reference,
        ];

        $result = $this->dispatchTemplate($recipient, $parameters, $config, [
            'transaction_id' => $transaction->id,
            'transaction_reference' => $transaction->transaction_reference,
            'user_id' => $user->id,
        ]);

        if (! empty($result['sent_at'])) {
            Cache::put($dedupKey, $result, 60);
        }

        $this->persistTransactionStatus($transaction, $result);
        $this->recordNotificationLog($recipient, $config['template_name'], $config['provider'], $result, $parameters, $user->id, $transaction->id);

        return $result;
    }

    /**
     * Send a test WhatsApp template message using current Admin Settings.
     */
    public function sendTestTemplate(string $phone, string $countryCode = '91'): array
    {
        $config = $this->getConfig();
        if (! $config['enabled']) {
            return [
                'status' => 'skipped',
                'reason' => 'whatsapp_disabled',
                'template_name' => $config['template_name'],
            ];
        }

        $recipient = $this->formatRecipient($phone, $countryCode);
        if (! $recipient) {
            return [
                'status' => 'failed',
                'reason' => 'invalid_phone',
                'template_name' => $config['template_name'],
            ];
        }

        return $this->dispatchTemplate($recipient, [
            'Admin Test Devotee',
            'Aasthavani VIP Pass',
            now()->addDay()->format('d M Y'),
            '₹5.00',
            'TEST_' . strtoupper(substr(md5((string) microtime(true)), 0, 8)),
        ], $config, ['test' => true]);
    }

    /**
     * Route template delivery to BrandBaba, Meta WhatsApp Cloud API, or structured log fallback.
     */
    protected function dispatchTemplate(string $recipient, array $parameters, array $config, array $context = []): array
    {
        $forceSandbox = ($config['gateway_mode'] ?? 'auto') === 'sandbox';

        if (! $forceSandbox) {
            $useBrandBaba = $config['provider'] === 'brandbaba'
                || ($config['provider'] === 'auto' && $config['brandbaba_token'] !== '');

            if ($useBrandBaba && $config['brandbaba_token'] !== '') {
                return $this->sendViaBrandBaba($recipient, $parameters, $config, $context);
            }

            $useMeta = $config['provider'] === 'meta_cloud'
                || ($config['provider'] === 'auto' && $config['phone_number_id'] !== '' && $config['access_token'] !== '');

            if ($useMeta && $config['phone_number_id'] !== '' && $config['access_token'] !== '') {
                return $this->sendViaMetaCloud($recipient, $parameters, $config, $context);
            }
        }

        Log::info('WhatsApp order template queued in log mode (provider credentials not set)', array_merge($context, [
            'to' => $recipient,
            'provider' => $config['provider'],
            'template_name' => $config['template_name'],
            'language' => $config['language'],
            'parameters' => $parameters,
        ]));

        return [
            'status' => 'logged',
            'mode' => 'log',
            'to' => $recipient,
            'template_name' => $config['template_name'],
            'language' => $config['language'],
            'parameters' => $parameters,
            'sent_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Dispatch HSM template through BrandBaba API with automatic 10-digit fallback retry.
     */
    protected function sendViaBrandBaba(string $recipient, array $parameters, array $config, array $context): array
    {
        $templateName = $config['template_name'];
        $tLower = strtolower($templateName);
        $locale = $config['language'] !== 'en' ? $config['language'] : 'en_US';
        if (str_ends_with($tLower, '_hi') || str_contains($tLower, 'hin')) {
            $locale = 'hi';
        } elseif (str_ends_with($tLower, '_gu') || str_contains($tLower, 'guj')) {
            $locale = 'gu';
        }

        if ($templateName === 'planpurchaseguj') {
            $hsmParams = [(string) ($parameters[0] ?? 'Devotee'), (string) ($parameters[4] ?? ($parameters[1] ?? ''))];
        } elseif ($templateName === 'order_completed_update') {
            $hsmParams = [(string) ($parameters[0] ?? 'Devotee'), (string) ($parameters[4] ?? ''), (string) ($parameters[1] ?? 'Plan Activated')];
        } elseif (in_array($templateName, ['oreder_jyotishikaka_en', 'Jyotishi_kaka_order'], true)) {
            $hsmParams = [(string) ($parameters[0] ?? 'Devotee'), (string) ($parameters[1] ?? 'Aasthavani VIP Pass')];
        } else {
            $hsmParams = array_values(array_map('strval', $parameters));
        }

        $postData = [
            'to' => $recipient,
            'hsm_name' => $templateName,
            'locale' => $locale,
            'hsm_params' => $hsmParams,
            'params' => $hsmParams,
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $config['brandbaba_token'],
                'Accept' => 'application/json',
            ])->timeout(12)->post('https://brandbaba.tech/api/v1/send-hsm', $postData);

            $json = $response->json() ?? [];
            $success = $response->successful() && ! empty($json['ok']);

            // Retry with 10-digit local number if 91-prefixed contact lookup failed
            if (! $success) {
                $clean10 = substr(preg_replace('/\D+/', '', $recipient), -10);
                if ($clean10 !== '' && $postData['to'] !== $clean10) {
                    $postData['to'] = $clean10;
                    $retry = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $config['brandbaba_token'],
                        'Accept' => 'application/json',
                    ])->timeout(12)->post('https://brandbaba.tech/api/v1/send-hsm', $postData);

                    if ($retry->successful() && ! empty($retry->json('ok'))) {
                        $json = $retry->json() ?? [];
                        $success = true;
                        $recipient = $clean10;
                    }
                }
            }

            if ($success) {
                Log::info('WhatsApp order template delivered via BrandBaba', array_merge($context, [
                    'to' => $recipient,
                    'template_name' => $templateName,
                ]));

                return [
                    'status' => 'sent',
                    'mode' => 'brandbaba',
                    'to' => $recipient,
                    'template_name' => $templateName,
                    'language' => $locale,
                    'message_id' => $json['message_id'] ?? ($json['id'] ?? null),
                    'sent_at' => now()->toIso8601String(),
                ];
            }

            return [
                'status' => 'failed',
                'mode' => 'brandbaba',
                'to' => $recipient,
                'template_name' => $templateName,
                'language' => $locale,
                'error' => $json['message'] ?? ($json['error'] ?? 'BrandBaba API error'),
                'attempted_at' => now()->toIso8601String(),
            ];
        } catch (Throwable $e) {
            Log::error('BrandBaba WhatsApp API exception', array_merge($context, [
                'to' => $recipient,
                'template_name' => $templateName,
                'error' => $e->getMessage(),
            ]));

            return [
                'status' => 'failed',
                'mode' => 'brandbaba',
                'to' => $recipient,
                'template_name' => $templateName,
                'error' => $e->getMessage(),
                'attempted_at' => now()->toIso8601String(),
            ];
        }
    }

    /**
     * Dispatch template via Meta Official WhatsApp Cloud API.
     */
    protected function sendViaMetaCloud(string $recipient, array $parameters, array $config, array $context): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipient,
            'type' => 'template',
            'template' => [
                'name' => $config['template_name'],
                'language' => ['code' => $config['language']],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => array_map(
                            fn (string $value) => ['type' => 'text', 'text' => $value],
                            $parameters
                        ),
                    ],
                ],
            ],
        ];

        $endpoint = sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            $config['api_version'],
            $config['phone_number_id']
        );

        try {
            $response = Http::withToken($config['access_token'])
                ->acceptJson()
                ->timeout(10)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                $messageId = $response->json('messages.0.id');
                Log::info('WhatsApp order template delivered via Meta Cloud API', array_merge($context, [
                    'to' => $recipient,
                    'template_name' => $config['template_name'],
                    'message_id' => $messageId,
                ]));

                return [
                    'status' => 'sent',
                    'mode' => 'cloud_api',
                    'to' => $recipient,
                    'template_name' => $config['template_name'],
                    'language' => $config['language'],
                    'message_id' => $messageId,
                    'sent_at' => now()->toIso8601String(),
                ];
            }

            Log::warning('WhatsApp Cloud API returned an error', array_merge($context, [
                'to' => $recipient,
                'template_name' => $config['template_name'],
                'http_status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]));

            return [
                'status' => 'failed',
                'mode' => 'cloud_api',
                'to' => $recipient,
                'template_name' => $config['template_name'],
                'language' => $config['language'],
                'http_status' => $response->status(),
                'error' => $response->json('error.message') ?? 'WhatsApp API error',
                'attempted_at' => now()->toIso8601String(),
            ];
        } catch (Throwable $e) {
            Log::error('WhatsApp Cloud API exception', array_merge($context, [
                'to' => $recipient,
                'template_name' => $config['template_name'],
                'error' => $e->getMessage(),
            ]));

            return [
                'status' => 'failed',
                'mode' => 'cloud_api',
                'to' => $recipient,
                'template_name' => $config['template_name'],
                'error' => $e->getMessage(),
                'attempted_at' => now()->toIso8601String(),
            ];
        }
    }

    /**
     * Format phone number into E.164 digits without leading plus.
     */
    protected function formatRecipient(?string $phone, string $countryCode = '91'): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '' || strlen($digits) < 8) {
            return null;
        }

        if (strlen($digits) === 10) {
            $cc = preg_replace('/\D+/', '', $countryCode) ?: '91';
            return $cc . $digits;
        }

        return ltrim($digits, '0');
    }

    protected function persistTransactionStatus(PaymentTransaction $transaction, array $result): void
    {
        $metadata = is_array($transaction->metadata) ? $transaction->metadata : [];
        $metadata['whatsapp'] = $result;
        $transaction->update(['metadata' => $metadata]);
    }

    protected function recordNotificationLog(
        string $recipient,
        string $templateName,
        string $provider,
        array $result,
        array $parameters,
        ?int $userId,
        ?int $transactionId
    ): void {
        try {
            if (! Schema::hasTable('notification_logs')) {
                return;
            }
            NotificationLog::create([
                'channel' => 'whatsapp',
                'provider' => $result['mode'] ?? $provider,
                'recipient' => $recipient,
                'template_name' => $templateName,
                'status' => $result['status'] ?? 'logged',
                'user_id' => $userId,
                'transaction_id' => $transactionId,
                'payload' => ['parameters' => $parameters],
                'response' => $result,
            ]);
        } catch (Throwable) {
            // Keep WhatsApp dispatch resilient
        }
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('app_settings')) {
                return $default;
            }
            $value = AppSetting::get($key);
            return ($value !== null && $value !== '') ? $value : $default;
        } catch (Throwable) {
            return $default;
        }
    }
}
