<?php

namespace App\Services\Notification;

use App\Models\AppSetting;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SmsService
{
    public function getConfig(): array
    {
        $mode = strtolower(trim((string) $this->setting('sms_gateway_mode', config('services.sms.provider', 'local') === 'local' ? 'sandbox' : 'live')));
        if (! in_array($mode, ['sandbox', 'live'], true)) {
            $mode = 'sandbox';
        }

        $provider = strtolower(trim((string) $this->setting('sms_gateway_provider', config('services.sms.provider', 'fast2sms'))));
        $apiKey = trim((string) $this->setting('fast2sms_api_key', config('services.sms.fast2sms_key', config('services.sms.api_key', ''))));

        return [
            'mode' => $mode,
            'provider' => $provider ?: 'fast2sms',
            'api_key' => $apiKey,
        ];
    }

    public function sendCustomSms(string $phone, string $message, ?int $userId = null): array
    {
        $clean10 = substr(preg_replace('/\D+/', '', $phone), -10);
        if (strlen($clean10) < 8) {
            return ['status' => 'failed', 'reason' => 'invalid_phone'];
        }

        $config = $this->getConfig();
        $isSandbox = $config['mode'] !== 'live' || $config['api_key'] === '';

        $maskedPhone = str_repeat('*', max(0, strlen($clean10) - 4)) . substr($clean10, -4);

        if ($isSandbox) {
            Log::info('SMS queued in sandbox mode', ['to' => $maskedPhone]);
            $result = [
                'status' => 'logged',
                'mode' => 'sandbox',
                'provider' => $config['provider'],
                'to' => $maskedPhone,
                'sent_at' => now()->toIso8601String(),
            ];
            $this->recordLog($config['provider'], $maskedPhone, $result, ['length' => strlen($message)], $userId);
            return $result;
        }

        try {
            $dltTemplateId = trim((string) $this->setting('fast2sms_dlt_template_id', ''));
            $smsPayload = $dltTemplateId !== ''
                ? ['route' => 'dlt', 'sender_id' => 'AASTHV', 'message' => $dltTemplateId, 'variables_values' => $message, 'numbers' => $clean10]
                : ['route' => 'q', 'message' => $message, 'language' => 'english', 'numbers' => $clean10];

            $response = Http::withHeaders([
                'authorization' => $config['api_key'],
                'accept' => 'application/json',
            ])->timeout(10)->post('https://www.fast2sms.com/dev/bulkV2', $smsPayload);

            $result = [
                'status' => $response->successful() ? 'sent' : 'failed',
                'mode' => 'live',
                'provider' => $config['provider'],
                'to' => $maskedPhone,
                'http_status' => $response->status(),
                'sent_at' => $response->successful() ? now()->toIso8601String() : null,
            ];
            $this->recordLog($config['provider'], $maskedPhone, $result, ['length' => strlen($message)], $userId);

            return $result;
        } catch (Throwable $e) {
            $result = [
                'status' => 'failed',
                'mode' => 'live',
                'provider' => $config['provider'],
                'to' => $maskedPhone,
                'error' => $e->getMessage(),
            ];
            $this->recordLog($config['provider'], $maskedPhone, $result, ['length' => strlen($message)], $userId);

            return $result;
        }
    }

    protected function recordLog(string $provider, string $recipient, array $response, array $payload, ?int $userId): void
    {
        try {
            if (! Schema::hasTable('notification_logs')) {
                return;
            }
            NotificationLog::create([
                'channel' => 'sms',
                'provider' => $provider,
                'recipient' => $recipient,
                'status' => $response['status'] ?? 'logged',
                'user_id' => $userId,
                'payload' => $payload,
                'response' => $response,
            ]);
        } catch (Throwable) {
            // Keep SMS dispatch resilient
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
