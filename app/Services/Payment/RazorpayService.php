<?php

namespace App\Services\Payment;

use App\Models\AppSetting;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhook;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Notification\WhatsAppService;
use App\Services\Subscription\EntitlementService;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class RazorpayService
{
    protected string $keyId;
    protected string $keySecret;
    protected string $webhookSecret;
    protected ?string $vipPlanId;
    protected EntitlementService $entitlementService;
    protected WhatsAppService $whatsAppService;

    public function __construct(EntitlementService $entitlementService, ?WhatsAppService $whatsAppService = null)
    {
        $this->keyId = $this->settingOrConfig('razorpay_key_id', 'services.razorpay.key_id', 'rzp_test_bhakti_dev2026');
        $this->keySecret = $this->settingOrConfig('razorpay_key_secret', 'services.razorpay.key_secret', 'rzp_sec_bhakti_dev2026secret');
        $this->webhookSecret = $this->settingOrConfig('razorpay_webhook_secret', 'services.razorpay.webhook_secret', 'rzp_wh_bhakti_dev2026secret');
        $this->vipPlanId = config('services.razorpay.vip_plan_id');
        $this->entitlementService = $entitlementService;
        $this->whatsAppService = $whatsAppService ?? app(WhatsAppService::class);
    }

    public function isSandboxGateway(): bool
    {
        return $this->keyId === '' || $this->keyId === 'rzp_test_bhakti_dev2026';
    }

    /**
     * Resolve plan pricing & intervals dynamically from database fields without hardcoded prices.
     */
    public function resolvePlanAmounts(Plan $plan): array
    {
        $recurring = (float) $plan->price;
        $recurringDays = (int) ($plan->duration_days ?: match ($plan->billing_interval) {
            'yearly' => 365,
            'quarterly' => 90,
            'weekly' => 7,
            default => 30,
        });

        if ((float) $plan->trial_price > 0 && (int) $plan->trial_duration_days > 0) {
            return [
                'setup_amount' => (float) $plan->trial_price,
                'recurring_amount' => $recurring,
                'setup_days' => (int) $plan->trial_duration_days,
                'recurring_days' => $recurringDays,
                'is_trial' => true,
            ];
        }

        return [
            'setup_amount' => $recurring,
            'recurring_amount' => $recurring,
            'setup_days' => $recurringDays,
            'recurring_days' => $recurringDays,
            'is_trial' => false,
        ];
    }

    /**
     * Create checkout order / subscription mandate for the VIP plan.
     * Eligible first-time devotees get the 1-day introductory trial for ₹5,
     * followed by ₹599/month.
     */
    public function createOrder(User $user, Plan $plan, string $requestedMode = 'auto'): array
    {
        $eligibleForTrial = $this->entitlementService->isEligibleForIntroTrial($user)
            && $plan->trial_duration_days > 0
            && (float) $plan->trial_price > 0;

        $isTrialCheckout = $requestedMode === 'trial'
            ? $eligibleForTrial
            : ($requestedMode === 'monthly' ? false : $eligibleForTrial);

        if ($requestedMode === 'trial' && ! $eligibleForTrial) {
            throw new Exception('Trial has already been used on this account.');
        }

        $checkoutType = $isTrialCheckout ? 'trial' : 'monthly';
        $chargeAmount = $isTrialCheckout ? (float) $plan->trial_price : (float) $plan->price;
        $amountInPaise = (int) round($chargeAmount * 100);
        $reference = 'TXN_' . strtoupper(Str::random(12));

        $orderId = 'order_dev_' . Str::random(14);
        $gatewaySubscriptionId = null;
        $razorpayPlanId = $plan->razorpay_plan_id ?: $this->vipPlanId;

        if (! $this->isSandboxGateway()) {
            if ($razorpayPlanId) {
                $subPayload = [
                    'plan_id' => $razorpayPlanId,
                    'total_count' => 120,
                    'customer_notify' => 1,
                    'notes' => [
                        'user_id' => (string) $user->id,
                        'plan_id' => (string) $plan->id,
                        'checkout_type' => $checkoutType,
                        'transaction_reference' => $reference,
                    ],
                ];
                if ($isTrialCheckout) {
                    $subPayload['start_at'] = now()->addDays($plan->trial_duration_days)->timestamp;
                    $subPayload['addons'] = [[
                        'item' => [
                            'name' => 'Bhakti VIP 1-Day Trial Access',
                            'amount' => $amountInPaise,
                            'currency' => $plan->currency,
                        ],
                    ]];
                }
                $resp = Http::withBasicAuth($this->keyId, $this->keySecret)
                    ->post('https://api.razorpay.com/v1/subscriptions', $subPayload);

                if (! $resp->successful()) {
                    Log::error('Razorpay subscription creation failed', ['body' => $resp->body()]);
                    throw new Exception('Unable to initiate subscription payment gateway.');
                }
                $gatewaySubscriptionId = $resp->json('id');
                $orderId = $gatewaySubscriptionId;
            } else {
                $resp = Http::withBasicAuth($this->keyId, $this->keySecret)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount' => $amountInPaise,
                        'currency' => $plan->currency,
                        'receipt' => $reference,
                        'notes' => [
                            'user_id' => (string) $user->id,
                            'plan_id' => (string) $plan->id,
                            'checkout_type' => $checkoutType,
                            'transaction_reference' => $reference,
                        ],
                    ]);

                if (! $resp->successful()) {
                    Log::error('Razorpay order creation failed', ['body' => $resp->body()]);
                    throw new Exception('Unable to initiate payment gateway.');
                }
                $orderId = $resp->json('id');
            }
        } elseif ($razorpayPlanId) {
            $gatewaySubscriptionId = 'sub_dev_' . Str::random(14);
        }

        PaymentTransaction::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'transaction_reference' => $reference,
            'amount' => $chargeAmount,
            'currency' => $plan->currency,
            'status' => 'pending',
            'gateway' => 'razorpay',
            'gateway_order_id' => $orderId,
            'metadata' => [
                'plan_name' => $plan->name,
                'billing_interval' => $plan->billing_interval,
                'checkout_type' => $checkoutType,
                'trial_days' => $isTrialCheckout ? (int) $plan->trial_duration_days : 0,
                'renewal_price' => (float) $plan->price,
                'gateway_subscription_id' => $gatewaySubscriptionId,
            ],
        ]);

        return [
            'order_id' => $orderId,
            'subscription_id' => $gatewaySubscriptionId,
            'amount' => $amountInPaise,
            'display_amount' => $chargeAmount,
            'currency' => $plan->currency,
            'key' => $this->keyId,
            'is_sandbox' => $this->isSandboxGateway(),
            'checkout_type' => $checkoutType,
            'trial_days' => $isTrialCheckout ? (int) $plan->trial_duration_days : 0,
            'renewal_price' => (float) $plan->price,
            'transaction_reference' => $reference,
            'plan' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => $plan->price,
                'trial_price' => $plan->trial_price,
                'trial_duration_days' => $plan->trial_duration_days,
                'duration_days' => $plan->duration_days,
            ],
            'prefill' => [
                'name' => $user->name,
                'contact' => $user->phone_country_code . $user->phone,
                'email' => $user->email,
            ],
        ];
    }

    /**
     * Verify payment signature server-side and activate subscription idempotently.
     */
    public function verifyPayment(
        User $user,
        string $orderId,
        string $paymentId,
        string $signature,
        ?string $subscriptionId = null
    ): array {
        $transaction = PaymentTransaction::where('gateway_order_id', $orderId)
            ->where('user_id', $user->id)
            ->first();

        if (! $transaction) {
            throw new Exception("Transaction not found for order: {$orderId}");
        }

        if ($transaction->status === 'completed') {
            $sub = Subscription::find($transaction->subscription_id);
            return [
                'success' => true,
                'message' => 'Payment already verified and active',
                'transaction_reference' => $transaction->transaction_reference,
                'subscription_id' => $transaction->subscription_id,
                'expires_at' => $sub?->ends_at?->toIso8601String(),
            ];
        }

        // Standard Razorpay Order signature OR Subscription checkout signature
        $orderSig = hash_hmac('sha256', $orderId . '|' . $paymentId, $this->keySecret);
        $isValid = hash_equals($orderSig, $signature);

        if (! $isValid && $subscriptionId) {
            $subSig = hash_hmac('sha256', $paymentId . '|' . $subscriptionId, $this->keySecret);
            $isValid = hash_equals($subSig, $signature);
        }

        // Local sandbox simulation support ONLY when app.env === 'local'
        if (! $isValid && config('app.env') === 'local' && $signature === 'simulated_success_sig') {
            $isValid = true;
        }

        if (! $isValid) {
            $meta = is_array($transaction->metadata) ? $transaction->metadata : [];
            $meta['is_lead'] = true;
            $meta['error_code'] = 'SIGNATURE_MISMATCH';
            $meta['error_message'] = 'Payment signature verification failed.';
            $transaction->update(['status' => 'failed', 'metadata' => $meta]);
            throw new Exception("Payment signature verification failed. Possible tampering detected.");
        }

        $activation = $this->activateTransaction($transaction, $paymentId, $signature, $subscriptionId);
        $subscription = $activation['subscription'];
        $settled = $activation['transaction'];

        if ($activation['newly_completed']) {
            $this->whatsAppService->sendOrderConfirmation(
                $user,
                $settled,
                $subscription
            );
        }

        $planAmounts = $this->resolvePlanAmounts($settled->plan);
        $trialDisplay = number_format($planAmounts['setup_amount'], 0);

        return [
            'success' => true,
            'message' => ($subscription->status === 'trial')
                ? "Your ₹{$trialDisplay} {$planAmounts['setup_days']}-Day VIP Trial is now active!"
                : 'VIP Membership activated successfully!',
            'transaction_reference' => $settled->transaction_reference,
            'subscription_id' => $subscription->id,
            'status' => $subscription->status,
            'expires_at' => $subscription->ends_at->toIso8601String(),
        ];
    }

    /**
     * Backwards-compatible Razorpay webhook entrypoint.
     */
    public function handleWebhook(string $rawPayload, string $signature): array
    {
        return $this->handleWebhookRequest($rawPayload, ['razorpay_signature' => $signature]);
    }

    /**
     * Unified, idempotent webhook handler supporting Razorpay and PhonePe payloads,
     * with raw audit logging into `payment_webhooks`, auto-user creation, order creation,
     * subscription activation, and immediate WhatsApp template dispatch.
     */
    public function handleWebhookRequest(string $rawPayload, array $headers = []): array
    {
        $razorpaySignature = (string) ($headers['razorpay_signature'] ?? '');
        $authorization = (string) ($headers['authorization'] ?? '');
        $xVerify = (string) ($headers['x_verify'] ?? '');

        $decoded = json_decode($rawPayload, true);
        if (is_array($decoded) && ! empty($decoded['response']) && is_string($decoded['response'])) {
            $unwrapped = json_decode(base64_decode($decoded['response']), true);
            if (is_array($unwrapped)) {
                $decoded = $unwrapped;
            }
        }

        $isPhonePe = $razorpaySignature === ''
            && ($authorization !== '' || $xVerify !== '' || $this->looksLikePhonePePayload($decoded));

        if ($isPhonePe) {
            return $this->processPhonePeWebhook($rawPayload, $decoded, $authorization, $xVerify);
        }

        return $this->processRazorpayWebhook($rawPayload, $decoded, $razorpaySignature);
    }

    protected function processRazorpayWebhook(string $rawPayload, mixed $event, string $signature): array
    {
        if ($signature === '') {
            $this->recordWebhookLog([
                'gateway' => 'razorpay',
                'payload_json' => $rawPayload,
                'auth_ok' => false,
                'processed' => false,
                'process_note' => 'missing_signature',
            ]);
            throw new Exception('Missing webhook signature');
        }

        $webhookSecret = $this->settingOrConfig(
            'razorpay_webhook_secret',
            'services.razorpay.webhook_secret',
            $this->webhookSecret
        );

        $expectedSignature = hash_hmac('sha256', $rawPayload, $webhookSecret);
        if (! hash_equals($expectedSignature, $signature)) {
            $this->recordWebhookLog([
                'gateway' => 'razorpay',
                'payload_json' => $rawPayload,
                'auth_ok' => false,
                'processed' => false,
                'process_note' => 'invalid_signature',
            ]);
            Log::warning('Razorpay Webhook signature mismatch');
            throw new Exception('Invalid webhook signature');
        }

        if (! is_array($event)) {
            $this->recordWebhookLog([
                'gateway' => 'razorpay',
                'payload_json' => $rawPayload,
                'auth_ok' => true,
                'processed' => false,
                'process_note' => 'invalid_json',
            ]);
            throw new Exception('Invalid webhook JSON payload');
        }

        $eventType = (string) ($event['event'] ?? '');
        $paymentEntity = $event['payload']['payment']['entity'] ?? [];
        $subEntity = $event['payload']['subscription']['entity'] ?? [];
        $orderEntity = $event['payload']['order']['entity'] ?? [];

        $merchantOrderId = $paymentEntity['order_id'] ?? ($orderEntity['id'] ?? ($subEntity['id'] ?? null));
        $merchantSubId = $subEntity['id'] ?? ($paymentEntity['subscription_id'] ?? null);

        $webhookLog = $this->recordWebhookLog([
            'gateway' => 'razorpay',
            'merchant_order_id' => $merchantOrderId,
            'merchant_subscription_id' => $merchantSubId,
            'event' => $eventType,
            'status' => strtoupper((string) ($paymentEntity['status'] ?? ($subEntity['status'] ?? ''))),
            'payload_json' => $rawPayload,
            'auth_ok' => true,
            'processed' => false,
        ]);

        Log::info("Processing Razorpay webhook event: {$eventType}");
        $outcome = [];

        switch ($eventType) {
            case 'payment.captured':
            case 'order.paid':
                if (empty($paymentEntity['order_id']) && ! empty($orderEntity['id'])) {
                    $paymentEntity['order_id'] = $orderEntity['id'];
                }
                $outcome = $this->handlePaymentCaptured($paymentEntity, $eventType);
                break;

            case 'payment.failed':
                $outcome = $this->handlePaymentFailed($paymentEntity);
                break;

            case 'subscription.authenticated':
            case 'subscription.activated':
                $outcome = $this->handleSubscriptionActivated($subEntity, $paymentEntity, $eventType);
                break;

            case 'subscription.charged':
            case 'invoice.paid':
                $outcome = $this->handleSubscriptionCharged($subEntity, $paymentEntity, $eventType);
                break;

            case 'subscription.halted':
                $this->handleSubscriptionHalted($subEntity);
                $outcome = ['process_note' => 'subscription_halted'];
                break;

            case 'subscription.cancelled':
            case 'subscription.completed':
                $this->handleSubscriptionCancelled($subEntity, $eventType);
                $outcome = ['process_note' => 'subscription_cancelled'];
                break;
        }

        $this->finalizeWebhookLog($webhookLog, $outcome);

        return array_merge([
            'success' => true,
            'status' => 'handled',
            'gateway' => 'razorpay',
            'event' => $eventType,
            'message' => ! empty($outcome['duplicate_replay']) ? 'Duplicate ignored' : 'Payment Fulfilled',
        ], $outcome);
    }

    protected function processPhonePeWebhook(
        string $rawPayload,
        mixed $data,
        string $authorization,
        string $xVerify
    ): array {
        $authOk = $this->verifyPhonePeAuth($authorization, $xVerify, $rawPayload);

        if (! is_array($data)) {
            $this->recordWebhookLog([
                'gateway' => 'phonepe',
                'payload_json' => $rawPayload,
                'auth_ok' => $authOk,
                'processed' => false,
                'process_note' => 'invalid_json',
            ]);
            throw new Exception('Invalid JSON');
        }

        $event = strtolower(str_replace(['_', ' '], '.', trim((string) ($data['event'] ?? ($data['code'] ?? 'unknown')))));
        $payload = $data['payload'] ?? ($data['data'] ?? $data);
        $state = strtoupper((string) ($payload['state'] ?? ($data['code'] ?? '')));
        $merchantOrderId = $payload['merchantOrderId'] ?? ($payload['merchantTransactionId'] ?? ($data['merchantOrderId'] ?? null));
        $merchantSubscriptionId = $payload['merchantSubscriptionId'] ?? ($payload['paymentFlow']['merchantSubscriptionId'] ?? null);
        $gatewayPaymentId = $payload['orderId'] ?? ($payload['transactionId'] ?? $merchantOrderId);

        $webhookLog = $this->recordWebhookLog([
            'gateway' => 'phonepe',
            'merchant_order_id' => $merchantOrderId,
            'merchant_subscription_id' => $merchantSubscriptionId,
            'event' => $event,
            'status' => $state,
            'payload_json' => $rawPayload,
            'auth_ok' => $authOk,
            'processed' => false,
        ]);

        $hasPhonePeSecretConfigured = $this->settingOrConfig('phonepe_webhook_username', 'services.phonepe.webhook_username', '') !== ''
            || $this->settingOrConfig('phonepe_salt_key', 'services.phonepe.salt_key', '') !== '';

        if (! $authOk && ($hasPhonePeSecretConfigured || app()->environment('production'))) {
            $webhookLog?->update(['process_note' => 'unauthorized_signature']);
            return [
                'success' => false,
                'status' => 'unauthorized',
                'http' => 401,
                'message' => 'Unauthorized Signature',
            ];
        }

        // Idempotency check across merchantOrderId / gatewayPaymentId
        $existingCompleted = PaymentTransaction::query()
            ->where('status', 'completed')
            ->where(function ($q) use ($merchantOrderId, $gatewayPaymentId) {
                if ($merchantOrderId) {
                    $q->orWhere('gateway_order_id', $merchantOrderId);
                }
                if ($gatewayPaymentId) {
                    $q->orWhere('gateway_payment_id', $gatewayPaymentId);
                }
            })
            ->first();

        if ($existingCompleted) {
            $this->finalizeWebhookLog($webhookLog, [
                'order_id' => $existingCompleted->id,
                'user_id' => $existingCompleted->user_id,
                'plan_id' => $existingCompleted->plan_id,
                'duplicate_replay' => true,
                'process_note' => 'duplicate_ignored',
            ]);

            return [
                'success' => true,
                'status' => 'handled',
                'gateway' => 'phonepe',
                'event' => $event,
                'order_id' => $existingCompleted->id,
                'order_reference' => $existingCompleted->transaction_reference,
                'order_created' => false,
                'duplicate_replay' => true,
                'message' => 'Duplicate ignored',
            ];
        }

        $kind = $this->classifyPhonePeEvent($event, $state);
        if ($kind === 'pending_wait') {
            $this->finalizeWebhookLog($webhookLog, ['process_note' => 'pending_wait']);
            return [
                'success' => true,
                'status' => 'handled',
                'gateway' => 'phonepe',
                'event' => $event,
                'message' => 'Pending acknowledged',
            ];
        }

        $meta = $payload['metaInfo'] ?? ($data['metaInfo'] ?? []);
        $notes = [
            'user_id' => $meta['udf1'] ?? null,
            'name' => $meta['udf2'] ?? null,
            'phone' => $meta['udf3'] ?? ($payload['mobile'] ?? null),
            'plan_id' => $meta['udf4'] ?? null,
        ];

        if ($kind === 'failed') {
            $failedOrder = $this->findExistingTransaction($merchantOrderId, $gatewayPaymentId, null);
            if ($failedOrder && $failedOrder->status === 'pending') {
                $failedMeta = is_array($failedOrder->metadata) ? $failedOrder->metadata : [];
                $failedMeta['is_lead'] = true;
                $failedMeta['error_message'] = $payload['errorMessage'] ?? 'Failed';
                $failedOrder->update(['status' => 'failed', 'metadata' => $failedMeta]);
            }
            $this->finalizeWebhookLog($webhookLog, ['process_note' => 'failed_lead_saved']);
            return [
                'success' => true,
                'status' => 'handled',
                'gateway' => 'phonepe',
                'event' => $event,
                'message' => 'Lead saved',
            ];
        }

        // Success fulfillment (setup_success, pg_success, redeem_success)
        $user = $this->resolveOrCreateUserFromPayload($notes, ['contact' => $notes['phone']]);
        $plan = $this->resolvePlanFromNotes($notes);

        if (! $user || ! $plan) {
            $this->finalizeWebhookLog($webhookLog, ['process_note' => 'user_or_plan_not_found']);
            return [
                'success' => false,
                'status' => 'ignored',
                'order_created' => false,
                'reason' => 'user_or_plan_not_found',
                'message' => 'Unable to resolve customer or plan',
            ];
        }

        $amount = isset($payload['amount']) ? ((float) $payload['amount'] / 100) : (float) ($plan->trial_price ?: $plan->price);
        $checkoutType = $kind === 'redeem_success'
            ? 'monthly'
            : (($kind === 'setup_success' || ($plan->trial_duration_days > 0 && $amount <= ((float) $plan->trial_price + 0.01)))
                ? 'trial'
                : 'monthly');

        $existingPending = $this->findExistingTransaction($merchantOrderId, $gatewayPaymentId, null);
        if (! $existingPending) {
            $existingPending = PaymentTransaction::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'transaction_reference' => $merchantOrderId ?: ('WH_' . strtoupper(Str::random(12))),
                'amount' => $amount,
                'currency' => 'INR',
                'status' => 'pending',
                'gateway' => 'phonepe',
                'gateway_order_id' => $merchantOrderId ?: ('pp_ord_' . Str::random(10)),
                'gateway_payment_id' => $gatewayPaymentId,
                'metadata' => [
                    'source' => 'webhook',
                    'webhook_event' => $event,
                    'webhook_kind' => $kind,
                    'plan_name' => $plan->name,
                    'billing_interval' => $plan->billing_interval,
                    'checkout_type' => $checkoutType,
                    'trial_days' => $checkoutType === 'trial' ? (int) $plan->trial_duration_days : 0,
                    'renewal_price' => (float) $plan->price,
                    'gateway_subscription_id' => $merchantSubscriptionId,
                    'raw_payload' => $payload,
                ],
            ]);
        }

        $outcome = $this->finalizeWebhookOrder($existingPending, $gatewayPaymentId, $merchantSubscriptionId);
        $outcome['user_id'] = $user->id;
        $outcome['plan_id'] = $plan->id;
        $outcome['process_note'] = 'plan_activated|wa_dispatched';

        $this->finalizeWebhookLog($webhookLog, $outcome);

        return array_merge([
            'success' => true,
            'status' => 'handled',
            'gateway' => 'phonepe',
            'event' => $event,
            'message' => 'Payment Fulfilled',
        ], $outcome);
    }

    /**
     * Activate subscription for a transaction atomically and return completion details.
     */
    protected function activateTransaction(
        PaymentTransaction $transaction,
        ?string $paymentId = null,
        ?string $signature = null,
        ?string $gatewaySubId = null
    ): array {
        return DB::transaction(function () use ($transaction, $paymentId, $signature, $gatewaySubId) {
            $locked = PaymentTransaction::with(['user', 'plan'])->where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'completed' && $locked->subscription_id) {
                return [
                    'transaction' => $locked,
                    'subscription' => Subscription::findOrFail($locked->subscription_id),
                    'newly_completed' => false,
                ];
            }

            $meta = is_array($locked->metadata) ? $locked->metadata : [];
            $checkoutType = (string) ($meta['checkout_type'] ?? 'monthly');
            $resolvedSubId = $gatewaySubId ?: ($meta['gateway_subscription_id'] ?? $paymentId);

            $subscription = $this->entitlementService->activatePaidSubscription(
                $locked->user,
                $locked->plan,
                $resolvedSubId,
                $checkoutType
            );

            $locked->update([
                'status' => 'completed',
                'gateway_payment_id' => $paymentId ?: $locked->gateway_payment_id,
                'gateway_signature' => $signature ?: $locked->gateway_signature,
                'subscription_id' => $subscription->id,
                'paid_at' => $locked->paid_at ?? now(),
            ]);

            return [
                'transaction' => $locked->fresh(['user', 'plan']),
                'subscription' => $subscription,
                'newly_completed' => true,
            ];
        });
    }

    protected function handlePaymentCaptured(array $payment, string $eventType = 'payment.captured'): array
    {
        $orderId = $payment['order_id'] ?? null;
        $paymentId = $payment['id'] ?? null;
        $ref = $payment['notes']['transaction_reference'] ?? null;

        $transaction = $this->findExistingTransaction($orderId, $paymentId, $ref);

        if (! $transaction) {
            $user = $this->resolveOrCreateUserFromPayload($payment['notes'] ?? [], $payment);
            $plan = $this->resolvePlanFromNotes($payment['notes'] ?? []);

            if (! $user || ! $plan) {
                Log::warning('Razorpay webhook payment.captured skipped: unable to resolve user or plan', [
                    'order_id' => $orderId,
                    'payment_id' => $paymentId,
                ]);
                return ['order_created' => false, 'reason' => 'user_or_plan_not_found', 'process_note' => 'user_or_plan_not_found'];
            }

            $transaction = $this->createWebhookOrderTransaction(
                $user,
                $plan,
                $payment,
                $orderId,
                $payment['subscription_id'] ?? null,
                $eventType
            );
        }

        return $this->finalizeWebhookOrder(
            $transaction,
            $paymentId,
            $payment['subscription_id'] ?? null
        );
    }

    protected function handlePaymentFailed(array $payment): array
    {
        $orderId = $payment['order_id'] ?? null;
        if ($orderId) {
            $transaction = PaymentTransaction::where('gateway_order_id', $orderId)->first();
            if ($transaction && $transaction->status === 'pending') {
                $meta = is_array($transaction->metadata) ? $transaction->metadata : [];
                $meta['is_lead'] = true;
                $meta['error_message'] = $payment['error_description'] ?? ($payment['error_reason'] ?? 'Failed');
                $transaction->update(['status' => 'failed', 'metadata' => $meta]);
            }
        }

        return ['order_created' => false, 'process_note' => 'failed_lead_saved'];
    }

    protected function handleSubscriptionActivated(array $subEntity, array $paymentEntity, string $eventType = 'subscription.activated'): array
    {
        $gatewaySubId = $subEntity['id'] ?? null;
        $paymentId = $paymentEntity['id'] ?? null;
        $orderId = $paymentEntity['order_id'] ?? $gatewaySubId;
        $ref = $subEntity['notes']['transaction_reference'] ?? ($paymentEntity['notes']['transaction_reference'] ?? null);

        $transaction = $this->findExistingTransaction($orderId ?: $gatewaySubId, $paymentId, $ref);

        if (! $transaction) {
            $notes = array_merge($paymentEntity['notes'] ?? [], $subEntity['notes'] ?? []);
            $user = $this->resolveOrCreateUserFromPayload($notes, $paymentEntity);
            $plan = $this->resolvePlanFromNotes($notes);

            if (! $user || ! $plan) {
                Log::warning('Razorpay subscription webhook skipped: unable to resolve user or plan', [
                    'subscription_id' => $gatewaySubId,
                ]);
                return ['order_created' => false, 'reason' => 'user_or_plan_not_found', 'process_note' => 'user_or_plan_not_found'];
            }

            $payloadWithNotes = $paymentEntity;
            $payloadWithNotes['notes'] = $notes;
            $transaction = $this->createWebhookOrderTransaction(
                $user,
                $plan,
                $payloadWithNotes,
                $orderId ?: ($gatewaySubId ?: ('wh_sub_' . Str::random(10))),
                $gatewaySubId,
                $eventType
            );
        }

        return $this->finalizeWebhookOrder($transaction, $paymentId, $gatewaySubId);
    }

    protected function handleSubscriptionCharged(array $subEntity, array $paymentEntity, string $eventType = 'subscription.charged'): array
    {
        $gatewaySubId = $subEntity['id'] ?? null;
        $paymentId = $paymentEntity['id'] ?? null;
        if (! $gatewaySubId) {
            return ['order_created' => false, 'process_note' => 'missing_subscription_id'];
        }

        if ($paymentId) {
            $existing = PaymentTransaction::where('gateway_payment_id', $paymentId)
                ->where('status', 'completed')
                ->first();
            if ($existing) {
                return [
                    'order_id' => $existing->id,
                    'order_reference' => $existing->transaction_reference,
                    'user_id' => $existing->user_id,
                    'plan_id' => $existing->plan_id,
                    'order_created' => false,
                    'duplicate_replay' => true,
                    'process_note' => 'duplicate_ignored',
                ];
            }
        }

        $subscription = Subscription::where('gateway_subscription_id', $gatewaySubId)
            ->latest('id')
            ->first();

        if (! $subscription) {
            $notes = array_merge($paymentEntity['notes'] ?? [], $subEntity['notes'] ?? []);
            $user = $this->resolveOrCreateUserFromPayload($notes, $paymentEntity);
            if ($user) {
                $subscription = Subscription::where('user_id', $user->id)->latest('id')->first();
            }
        }

        if (! $subscription || ! $subscription->plan) {
            return $this->handleSubscriptionActivated($subEntity, $paymentEntity, $eventType);
        }

        $transaction = DB::transaction(function () use ($subscription, $paymentEntity, $paymentId, $gatewaySubId, $eventType) {
            $plan = $subscription->plan;
            $amount = isset($paymentEntity['amount']) ? ((float) $paymentEntity['amount'] / 100) : (float) $plan->price;

            $this->entitlementService->renewSubscription($subscription, $plan, $paymentId);

            return PaymentTransaction::create([
                'user_id' => $subscription->user_id,
                'plan_id' => $plan->id,
                'subscription_id' => $subscription->id,
                'transaction_reference' => 'REN_' . strtoupper(Str::random(12)),
                'amount' => $amount,
                'currency' => $paymentEntity['currency'] ?? $plan->currency,
                'status' => 'completed',
                'gateway' => 'razorpay',
                'gateway_order_id' => $paymentEntity['order_id'] ?? $gatewaySubId,
                'gateway_payment_id' => $paymentId,
                'metadata' => [
                    'source' => 'webhook',
                    'webhook_event' => $eventType,
                    'plan_name' => $plan->name,
                    'billing_interval' => $plan->billing_interval,
                    'checkout_type' => 'recurring_renewal',
                    'gateway_subscription_id' => $gatewaySubId,
                ],
                'paid_at' => now(),
            ]);
        });

        $whatsapp = $this->whatsAppService->sendOrderConfirmation(
            $subscription->user,
            $transaction->fresh(['user', 'plan']),
            $subscription->fresh()
        );

        return [
            'order_id' => $transaction->id,
            'order_reference' => $transaction->transaction_reference,
            'user_id' => $transaction->user_id,
            'plan_id' => $transaction->plan_id,
            'order_created' => true,
            'subscription_status' => $subscription->fresh()->status,
            'whatsapp' => $whatsapp,
            'process_note' => 'plan_activated|wa_dispatched',
        ];
    }

    protected function handleSubscriptionHalted(array $subEntity): void
    {
        $gatewaySubId = $subEntity['id'] ?? null;
        if (! $gatewaySubId) {
            return;
        }
        $subscription = Subscription::where('gateway_subscription_id', $gatewaySubId)->latest('id')->first();
        if ($subscription) {
            $this->entitlementService->markPastDueFromWebhook($subscription, $subEntity);
        }
    }

    protected function handleSubscriptionCancelled(array $subEntity, string $eventType): void
    {
        $gatewaySubId = $subEntity['id'] ?? null;
        if (! $gatewaySubId) {
            return;
        }
        $subscription = Subscription::where('gateway_subscription_id', $gatewaySubId)->latest('id')->first();
        if ($subscription && $subscription->status !== 'cancelled') {
            $this->entitlementService->cancelFromWebhook($subscription, ['webhook_event' => $eventType]);
        }
    }

    protected function findExistingTransaction(?string $orderId, ?string $paymentId, ?string $ref): ?PaymentTransaction
    {
        if (! $orderId && ! $paymentId && ! $ref) {
            return null;
        }

        return PaymentTransaction::query()
            ->where(function ($query) use ($orderId, $paymentId, $ref) {
                if ($paymentId) {
                    $query->orWhere('gateway_payment_id', $paymentId);
                }
                if ($orderId) {
                    $query->orWhere('gateway_order_id', $orderId);
                }
                if ($ref) {
                    $query->orWhere('transaction_reference', $ref);
                }
            })
            ->latest('id')
            ->first();
    }

    /**
     * Resolve customer by user_id, phone/mobile, or email — and auto-create a User if a mobile exists.
     */
    protected function resolveOrCreateUserFromPayload(array $notes, array $paymentEntity): ?User
    {
        $userId = $notes['user_id'] ?? null;
        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                return $user;
            }
        }

        $rawPhone = $paymentEntity['contact'] ?? ($notes['phone'] ?? ($notes['mobile'] ?? null));
        $digits = preg_replace('/\D+/', '', (string) $rawPhone);
        $tenDigits = strlen($digits) > 10 ? substr($digits, -10) : $digits;

        if ($tenDigits !== '' && strlen($tenDigits) >= 8) {
            $user = User::where('phone', $tenDigits)
                ->orWhere('phone', $digits)
                ->first();
            if ($user) {
                return $user;
            }

            // Auto-create devotee account cleanly when direct gateway webhook carries mobile number
            return User::create([
                'name' => ! empty($notes['name']) ? (string) $notes['name'] : ('Devotee ' . substr($tenDigits, -4)),
                'phone' => $tenDigits,
                'phone_country_code' => '+91',
                'email' => $paymentEntity['email'] ?? ($notes['email'] ?? null),
                'role' => 'user',
                'is_active' => true,
                'password' => Str::random(24),
            ]);
        }

        $email = $paymentEntity['email'] ?? ($notes['email'] ?? null);
        if ($email) {
            return User::where('email', $email)->first();
        }

        return null;
    }

    protected function resolvePlanFromNotes(array $notes): ?Plan
    {
        if (! empty($notes['plan_id'])) {
            $plan = Plan::where('id', $notes['plan_id'])->where('is_active', true)->first();
            if ($plan) {
                return $plan;
            }
        }

        return Plan::where('slug', 'bhakti-vip')->where('is_active', true)->first()
            ?? Plan::where('is_active', true)->orderBy('sort_order')->first();
    }

    protected function createWebhookOrderTransaction(
        User $user,
        Plan $plan,
        array $paymentEntity,
        ?string $orderId,
        ?string $gatewaySubId,
        string $eventType
    ): PaymentTransaction {
        $notes = is_array($paymentEntity['notes'] ?? null) ? $paymentEntity['notes'] : [];
        $hasExplicitAmount = isset($paymentEntity['amount']) && (int) $paymentEntity['amount'] > 0;
        $amount = $hasExplicitAmount
            ? ((float) $paymentEntity['amount'] / 100)
            : (($plan->trial_duration_days > 0 && (float) $plan->trial_price > 0 && $this->entitlementService->isEligibleForIntroTrial($user))
                ? (float) $plan->trial_price
                : (float) $plan->price);

        $checkoutType = (string) ($notes['checkout_type'] ?? '');
        if ($checkoutType === '') {
            $checkoutType = ($plan->trial_duration_days > 0 && (float) $plan->trial_price > 0 && $amount <= ((float) $plan->trial_price + 0.01))
                ? 'trial'
                : 'monthly';
        }

        $reference = ! empty($notes['transaction_reference'])
            ? (string) $notes['transaction_reference']
            : ('WH_' . strtoupper(Str::random(12)));

        $resolvedOrderId = $orderId ?: ($gatewaySubId ?: ('wh_ord_' . ($paymentEntity['id'] ?? Str::random(12))));

        return PaymentTransaction::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'transaction_reference' => $reference,
            'amount' => $amount,
            'currency' => $paymentEntity['currency'] ?? $plan->currency,
            'status' => 'pending',
            'gateway' => 'razorpay',
            'gateway_order_id' => $resolvedOrderId,
            'gateway_payment_id' => $paymentEntity['id'] ?? null,
            'metadata' => [
                'source' => 'webhook',
                'webhook_event' => $eventType,
                'plan_name' => $plan->name,
                'billing_interval' => $plan->billing_interval,
                'checkout_type' => $checkoutType,
                'trial_days' => $checkoutType === 'trial' ? (int) $plan->trial_duration_days : 0,
                'renewal_price' => (float) $plan->price,
                'gateway_subscription_id' => $gatewaySubId,
            ],
        ]);
    }

    protected function finalizeWebhookOrder(
        PaymentTransaction $transaction,
        ?string $paymentId,
        ?string $gatewaySubId
    ): array {
        $wasWebhookOrigin = (($transaction->metadata['source'] ?? null) === 'webhook')
            && $transaction->status === 'pending';

        $activation = $this->activateTransaction($transaction, $paymentId, null, $gatewaySubId);
        $settled = $activation['transaction'];
        $subscription = $activation['subscription'];

        $whatsapp = null;
        if ($activation['newly_completed'] && $settled->user) {
            $whatsapp = $this->whatsAppService->sendOrderConfirmation(
                $settled->user,
                $settled,
                $subscription
            );
        }

        return [
            'order_id' => $settled->id,
            'order_reference' => $settled->transaction_reference,
            'user_id' => $settled->user_id,
            'plan_id' => $settled->plan_id,
            'order_created' => $wasWebhookOrigin || $activation['newly_completed'],
            'duplicate_replay' => ! $activation['newly_completed'],
            'subscription_status' => $subscription->status,
            'whatsapp' => $whatsapp ?? ($settled->metadata['whatsapp'] ?? null),
            'process_note' => $activation['newly_completed'] ? 'plan_activated|wa_dispatched' : 'duplicate_ignored',
        ];
    }

    protected function looksLikePhonePePayload(mixed $decoded): bool
    {
        if (! is_array($decoded)) {
            return false;
        }
        $payload = $decoded['payload'] ?? ($decoded['data'] ?? $decoded);

        return isset($payload['merchantOrderId'])
            || isset($payload['merchantSubscriptionId'])
            || isset($payload['metaInfo'])
            || isset($payload['paymentFlow']);
    }

    protected function verifyPhonePeAuth(string $authorization, string $xVerify, string $rawPayload): bool
    {
        $username = $this->settingOrConfig('phonepe_webhook_username', 'services.phonepe.webhook_username', '');
        $password = $this->settingOrConfig('phonepe_webhook_password', 'services.phonepe.webhook_password', '');

        if ($authorization !== '' && ($username !== '' || $password !== '')) {
            $expectedHash = hash('sha256', $username . ':' . $password);
            $cleanAuth = trim(preg_replace('/^(SHA256|Bearer)\s+/i', '', $authorization));
            if (hash_equals($expectedHash, $cleanAuth)) {
                return true;
            }
        }

        $saltKey = $this->settingOrConfig('phonepe_salt_key', 'services.phonepe.salt_key', '');
        $saltIndex = $this->settingOrConfig('phonepe_salt_index', 'services.phonepe.salt_index', '1');
        if ($xVerify !== '' && $saltKey !== '') {
            $json = json_decode($rawPayload, true);
            $base64 = (string) ($json['response'] ?? '');
            if ($base64 !== '') {
                $expected = hash('sha256', $base64 . $saltKey) . '###' . $saltIndex;
                return hash_equals($expected, trim($xVerify));
            }
        }

        return false;
    }

    protected function classifyPhonePeEvent(string $event, string $state): string
    {
        if (str_contains($event, 'failed') || in_array($state, ['FAILED', 'DECLINED', 'CANCELLED', 'EXPIRED'], true)) {
            return 'failed';
        }
        if (str_contains($event, 'pending') || $state === 'PENDING') {
            return 'pending_wait';
        }
        if (str_contains($event, 'redemption') && (str_contains($event, 'completed') || $state === 'COMPLETED')) {
            return 'redeem_success';
        }
        if (str_contains($event, 'setup') && (str_contains($event, 'completed') || $state === 'COMPLETED')) {
            return 'setup_success';
        }
        if (str_contains($event, 'completed') || in_array($state, ['COMPLETED', 'PAYMENT_SUCCESS', 'SUCCESS'], true)) {
            return 'pg_success';
        }

        return 'pending_wait';
    }

    protected function recordWebhookLog(array $attributes): ?PaymentWebhook
    {
        try {
            if (! Schema::hasTable('payment_webhooks')) {
                return null;
            }
            return PaymentWebhook::create($attributes);
        } catch (Throwable) {
            return null;
        }
    }

    protected function finalizeWebhookLog(?PaymentWebhook $log, array $outcome): void
    {
        if (! $log) {
            return;
        }
        $log->update([
            'user_id' => $outcome['user_id'] ?? $log->user_id,
            'plan_id' => $outcome['plan_id'] ?? $log->plan_id,
            'processed' => true,
            'process_note' => $outcome['process_note'] ?? ($log->process_note ?: 'handled'),
        ]);
    }

    protected function settingOrConfig(string $settingKey, string $configKey, mixed $default = null): string
    {
        try {
            if (Schema::hasTable('app_settings')) {
                $val = AppSetting::get($settingKey);
                if (is_string($val) && trim($val) !== '') {
                    return trim($val);
                }
            }
        } catch (Throwable) {
            // Fallback silently to config during early bootstrap or migrations
        }

        return (string) config($configKey, $default);
    }
}
