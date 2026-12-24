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
        $this->keyId = $this->settingOrConfig('razorpay_key_id', 'services.razorpay.key_id', '');
        $this->keySecret = $this->settingOrConfig('razorpay_key_secret', 'services.razorpay.key_secret', '');
        $this->webhookSecret = $this->settingOrConfig('razorpay_webhook_secret', 'services.razorpay.webhook_secret', '');
        $this->vipPlanId = config('services.razorpay.vip_plan_id');
        $this->entitlementService = $entitlementService;
        $this->whatsAppService = $whatsAppService ?? app(WhatsAppService::class);
    }

    public function isSandboxGateway(): bool
    {
        if (app()->environment('production')) {
            return $this->settingOrConfig('razorpay_mode', 'services.razorpay.mode', 'live') === 'sandbox';
        }

        return $this->keyId === ''
            || $this->keySecret === ''
            || str_starts_with($this->keyId, 'rzp_test_bhakti');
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
     * Eligible first-time devotees get the 1-day introductory trial for ₹3,
     * followed by ₹699 every 3 months (90 days).
     */
    public function createOrder(User $user, Plan $plan, string $requestedMode = 'auto', bool $termsAccepted = true): array
    {
        $activeSub = $this->entitlementService->getActiveSubscription($user);
        if ($activeSub && in_array($activeSub->status, ['active', 'trial'], true)) {
            throw new Exception('You already have an active VIP membership.');
        }

        $eligibleForTrial = $this->entitlementService->isEligibleForIntroTrial($user)
            && $plan->trial_duration_days > 0
            && (float) $plan->trial_price > 0;

        $normalizedMode = strtolower(trim($requestedMode));
        $isRecurringExplicit = in_array($normalizedMode, ['quarterly', 'monthly', 'recurring'], true);

        $isTrialCheckout = $normalizedMode === 'trial'
            ? $eligibleForTrial
            : ($isRecurringExplicit ? false : $eligibleForTrial);

        if ($normalizedMode === 'trial' && ! $eligibleForTrial) {
            throw new Exception('Trial has already been used on this account.');
        }

        $checkoutType = $isTrialCheckout ? 'trial' : ($plan->billing_interval ?: 'quarterly');
        $chargeAmount = $isTrialCheckout ? (float) $plan->trial_price : (float) $plan->price;
        $amountInPaise = (int) round($chargeAmount * 100);
        $reference = 'TXN_' . strtoupper(Str::random(12));

        $orderId = 'order_dev_' . Str::random(14);
        $gatewaySubscriptionId = null;
        $razorpayPlanId = $plan->razorpay_plan_id ?: $this->vipPlanId;

        $totalCycles = match ($plan->billing_interval) {
            'yearly' => 10,
            'quarterly' => 40,
            'weekly' => 104,
            default => 60,
        };

        if (! $this->isSandboxGateway()) {
            if ($this->keyId === '' || $this->keySecret === '') {
                throw new Exception('Live payment gateway credentials are not configured.');
            }
            if ($razorpayPlanId) {
                $subPayload = [
                    'plan_id' => $razorpayPlanId,
                    'total_count' => $totalCycles,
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
                            'name' => 'Aasthavani VIP 1-Day Trial Access',
                            'amount' => $amountInPaise,
                            'currency' => $plan->currency,
                        ],
                    ]];
                }
                $resp = Http::withBasicAuth($this->keyId, $this->keySecret)
                    ->withHeaders(['X-Razorpay-Idempotency-Key' => $reference])
                    ->post('https://api.razorpay.com/v1/subscriptions', $subPayload);

                if (! $resp->successful()) {
                    Log::error('Razorpay subscription creation failed', ['body' => $resp->body()]);
                    throw new Exception('Unable to initiate subscription payment gateway.');
                }
                $gatewaySubscriptionId = $resp->json('id');
                $orderId = $gatewaySubscriptionId;
            } else {
                $resp = Http::withBasicAuth($this->keyId, $this->keySecret)
                    ->withHeaders(['X-Razorpay-Idempotency-Key' => $reference])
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
            'terms_accepted_at' => $termsAccepted ? now() : null,
            'terms_accepted_ip' => $termsAccepted ? request()->ip() : null,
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
        $transaction = PaymentTransaction::where('user_id', $user->id)
            ->where(function ($q) use ($orderId, $subscriptionId) {
                if ($orderId !== '') {
                    $q->where('gateway_order_id', $orderId);
                }
                if ($subscriptionId !== null && $subscriptionId !== '') {
                    $q->orWhere('gateway_order_id', $subscriptionId)
                        ->orWhere('metadata->gateway_subscription_id', $subscriptionId);
                }
            })
            ->latest('id')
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

        if (in_array($transaction->status, ['failed', 'refunded', 'cancelled', 'disputed'], true)) {
            throw new Exception('This order can no longer be verified. Please start a fresh checkout.');
        }

        // Prevent payment_id replay across different orders
        $alreadyClaimed = PaymentTransaction::where('gateway_payment_id', $paymentId)
            ->where('id', '!=', $transaction->id)
            ->exists();
        if ($alreadyClaimed) {
            throw new Exception('Payment reference has already been used on another order.');
        }

        if ($this->keySecret === '' && ! (app()->environment('local') && $this->isSandboxGateway())) {
            throw new Exception('Payment gateway secret is not configured.');
        }

        $expectedSubId = (string) ($transaction->metadata['gateway_subscription_id'] ?? '');
        if ($subscriptionId !== null && $subscriptionId !== '' && $expectedSubId !== '' && ! hash_equals($expectedSubId, $subscriptionId)) {
            throw new Exception('Subscription mismatch on payment verification.');
        }

        // Standard Razorpay Order signature OR Subscription checkout signature
        $isValid = false;
        if ($this->keySecret !== '') {
            $orderSig = hash_hmac('sha256', $orderId . '|' . $paymentId, $this->keySecret);
            $isValid = hash_equals($orderSig, $signature);

            if (! $isValid && $subscriptionId && $expectedSubId !== '' && hash_equals($expectedSubId, $subscriptionId)) {
                $subSig = hash_hmac('sha256', $paymentId . '|' . $subscriptionId, $this->keySecret);
                $isValid = hash_equals($subSig, $signature);
            }
        }

        // F-03 FIX: Sandbox bypass permanently removed. All verifications use real HMAC only.

        if ($isValid && ! $this->isSandboxGateway()) {
            $paymentResp = Http::withBasicAuth($this->keyId, $this->keySecret)
                ->get("https://api.razorpay.com/v1/payments/{$paymentId}");
            if (! $paymentResp->successful()) {
                throw new Exception('Unable to verify payment status with gateway.');
            }
            $gatewayStatus = strtolower((string) $paymentResp->json('status', ''));
            $gatewayAmount = (int) $paymentResp->json('amount', 0);
            $gatewayCurrency = strtoupper((string) $paymentResp->json('currency', ''));
            $gatewayOrderId = (string) $paymentResp->json('order_id', '');
            $gatewaySubId = (string) $paymentResp->json('subscription_id', '');
            $expectedAmount = (int) round(((float) $transaction->amount) * 100);

            if ($gatewayStatus === 'authorized') {
                $capResp = Http::withBasicAuth($this->keyId, $this->keySecret)
                    ->post("https://api.razorpay.com/v1/payments/{$paymentId}/capture", [
                        'amount' => $expectedAmount,
                        'currency' => strtoupper((string) $transaction->currency),
                    ]);
                if ($capResp->successful()) {
                    $gatewayStatus = strtolower((string) $capResp->json('status', 'captured'));
                }
            }

            $belongsToOrder = ($gatewayOrderId !== '' && hash_equals((string) $transaction->gateway_order_id, $gatewayOrderId))
                || ($expectedSubId !== '' && $gatewaySubId !== '' && hash_equals($expectedSubId, $gatewaySubId));

            if ($gatewayStatus !== 'captured'
                || ! $belongsToOrder
                || $gatewayAmount < $expectedAmount
                || ($gatewayCurrency !== '' && $gatewayCurrency !== strtoupper((string) $transaction->currency))) {
                $isValid = false;
            }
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

        $eventId = trim((string) ($headers['event_id'] ?? ''));
        return $this->processRazorpayWebhook($rawPayload, $decoded, $razorpaySignature, $eventId);
    }

    protected function processRazorpayWebhook(string $rawPayload, mixed $event, string $signature, string $eventId = ''): array
    {
        $sanitizedPayload = $this->redactWebhookPayload($rawPayload);

        if ($signature === '') {
            $this->recordWebhookLog([
                'gateway' => 'razorpay',
                'payload_json' => $sanitizedPayload,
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

        if ($webhookSecret === '') {
            throw new Exception('Webhook secret is not configured');
        }

        $expectedSignature = hash_hmac('sha256', $rawPayload, $webhookSecret);
        if (! hash_equals($expectedSignature, $signature)) {
            $this->recordWebhookLog([
                'gateway' => 'razorpay',
                'payload_json' => $sanitizedPayload,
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
                'payload_json' => $sanitizedPayload,
                'auth_ok' => true,
                'processed' => false,
                'process_note' => 'invalid_json',
            ]);
            throw new Exception('Invalid webhook JSON payload');
        }

        if (isset($event['created_at']) && is_numeric($event['created_at'])) {
            $ageSeconds = abs(time() - (int) $event['created_at']);
            if ($ageSeconds > 86400) {
                $this->recordWebhookLog([
                    'gateway' => 'razorpay',
                    'event' => (string) ($event['event'] ?? ''),
                    'payload_json' => $sanitizedPayload,
                    'auth_ok' => true,
                    'processed' => false,
                    'process_note' => 'stale_webhook_timestamp',
                ]);
                throw new Exception('Stale webhook payload rejected');
            }
        }

        $eventType = (string) ($event['event'] ?? '');
        $paymentEntity = $event['payload']['payment']['entity'] ?? [];
        $subEntity = $event['payload']['subscription']['entity'] ?? [];
        $orderEntity = $event['payload']['order']['entity'] ?? [];
        $refundEntity = $event['payload']['refund']['entity'] ?? [];
        $invoiceEntity = $event['payload']['invoice']['entity'] ?? [];

        if ($eventType === 'invoice.paid' && empty($subEntity) && ! empty($invoiceEntity['subscription_id'])) {
            $subEntity = ['id' => $invoiceEntity['subscription_id']];
        }
        if ($eventType === 'invoice.paid' && empty($paymentEntity['id']) && ! empty($invoiceEntity['payment_id'])) {
            $paymentEntity['id'] = $invoiceEntity['payment_id'];
            $paymentEntity['amount'] = $invoiceEntity['amount'] ?? null;
            $paymentEntity['currency'] = $invoiceEntity['currency'] ?? 'INR';
        }

        if ($eventId !== '' && Schema::hasTable('payment_webhooks') && PaymentWebhook::where('event_id', $eventId)->where('processed', true)->exists()) {
            return [
                'success' => true,
                'status' => 'handled',
                'gateway' => 'razorpay',
                'event' => $eventType,
                'duplicate_replay' => true,
                'message' => 'Duplicate event ignored',
            ];
        }

        $merchantOrderId = $paymentEntity['order_id'] ?? ($orderEntity['id'] ?? ($subEntity['id'] ?? null));
        $merchantSubId = $subEntity['id'] ?? ($paymentEntity['subscription_id'] ?? null);

        $webhookLog = $this->recordWebhookLog([
            'gateway' => 'razorpay',
            'event_id' => $eventId !== '' ? $eventId : null,
            'merchant_order_id' => $merchantOrderId,
            'merchant_subscription_id' => $merchantSubId,
            'event' => $eventType,
            'status' => strtoupper((string) ($paymentEntity['status'] ?? ($subEntity['status'] ?? ($refundEntity['status'] ?? '')))),
            'payload_json' => $sanitizedPayload,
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

            case 'refund.processed':
                $outcome = $this->handleRefundWebhook($refundEntity, $paymentEntity);
                break;

            case 'payment.dispute.created':
            case 'payment.dispute.lost':
            case 'payment.dispute.won':
            case 'payment.dispute.closed':
                $outcome = $this->handleDisputeWebhook($event['payload']['dispute']['entity'] ?? $paymentEntity, $eventType);
                break;

            case 'subscription.authenticated':
                if (empty($paymentEntity['id']) && empty($paymentEntity['amount'])) {
                    $outcome = ['order_created' => false, 'process_note' => 'mandate_authenticated_awaiting_capture'];
                    break;
                }
                // fall through when upfront capture payload is present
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

        $sanitizedPayload = $this->redactWebhookPayload($rawPayload);

        if (! is_array($data)) {
            $this->recordWebhookLog([
                'gateway' => 'phonepe',
                'payload_json' => $sanitizedPayload,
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
            'payload_json' => $sanitizedPayload,
            'auth_ok' => $authOk,
            'processed' => false,
        ]);

        if (! $authOk) {
            $webhookLog?->update(['process_note' => 'unauthorized_signature']);
            return [
                'success' => false,
                'status' => 'unauthorized',
                'http' => 401,
                'message' => 'Unauthorized Signature',
            ];
        }

        // Idempotency check across completed/refunded/disputed merchantOrderId / gatewayPaymentId
        $existingSettled = PaymentTransaction::query()
            ->whereIn('status', ['completed', 'refunded', 'disputed'])
            ->where(function ($q) use ($merchantOrderId, $gatewayPaymentId) {
                if ($merchantOrderId) {
                    $q->orWhere('gateway_order_id', $merchantOrderId);
                }
                if ($gatewayPaymentId) {
                    $q->orWhere('gateway_payment_id', $gatewayPaymentId);
                }
            })
            ->first();

        if ($existingSettled) {
            $this->finalizeWebhookLog($webhookLog, [
                'order_id' => $existingSettled->id,
                'user_id' => $existingSettled->user_id,
                'plan_id' => $existingSettled->plan_id,
                'duplicate_replay' => true,
                'process_note' => 'duplicate_ignored',
            ]);

            return [
                'success' => true,
                'status' => 'handled',
                'gateway' => 'phonepe',
                'event' => $event,
                'order_id' => $existingSettled->id,
                'order_reference' => $existingSettled->transaction_reference,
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
                    'webhook_log_id' => $webhookLog?->id,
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

            if (in_array($locked->status, ['refunded', 'cancelled', 'disputed'], true)) {
                throw new Exception("Cannot activate {$locked->status} transaction.");
            }

            $meta = is_array($locked->metadata) ? $locked->metadata : [];
            $checkoutType = (string) ($meta['checkout_type'] ?? 'quarterly');
            $resolvedSubId = $gatewaySubId ?: ($meta['gateway_subscription_id'] ?? $paymentId);

            $subscription = $this->entitlementService->activatePaidSubscription(
                $locked->user,
                $locked->plan,
                $resolvedSubId,
                $checkoutType
            );

            $gross = round((float) $locked->amount, 2);
            $taxable = round($gross / 1.18, 2);
            $gstTotal = round($gross - $taxable, 2);
            // F-17 FIX: Collect billing_state from request or user profile; default to IGST (inter-state)
            // when state is unknown — never assume Gujarat for all customers.
            $billingState = strtoupper(trim((string) ($meta['billing_state'] ?? '')));
            $isIntraState = in_array($billingState, ['GJ', 'GUJARAT', '24'], true);
            $cgst = $isIntraState ? round($gstTotal / 2, 2) : 0.00;
            $sgst = $isIntraState ? round($gstTotal - $cgst, 2) : 0.00;
            $igst = $isIntraState ? 0.00 : $gstTotal;
            $taxType = $isIntraState ? 'CGST+SGST' : 'IGST';
            $invoiceNo = $locked->invoice_number ?: $this->nextInvoiceNumber();
            $meta['tax_type'] = $taxType;
            $meta['igst_amount'] = $igst;
            $meta['billing_state'] = $billingState ?: 'GJ';

            $locked->update([
                'status' => 'completed',
                'invoice_number' => $invoiceNo,
                'sac_code' => '998439',
                'taxable_amount' => $taxable,
                'gst_rate' => 18.00,
                'gst_amount' => $gstTotal,
                'cgst_amount' => $cgst,
                'sgst_amount' => $sgst,
                'igst_amount' => $igst,
                'tax_type' => $taxType,
                'billing_state' => $meta['billing_state'],
                'gateway_payment_id' => $paymentId ?: $locked->gateway_payment_id,
                'gateway_signature' => $signature ?: $locked->gateway_signature,
                'subscription_id' => $subscription->id,
                'metadata' => $meta,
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
        $orderId = $payment['order_id'] ?? ($payment['subscription_id'] ?? null);
        $paymentId = $payment['id'] ?? null;
        $ref = $payment['notes']['transaction_reference'] ?? null;

        $transaction = $this->findExistingTransaction($orderId, $paymentId, $ref);
        if (! $transaction && ! empty($payment['subscription_id'])) {
            $transaction = $this->findExistingTransaction($payment['subscription_id'], $paymentId, $ref);
            if (! $transaction && Subscription::where('gateway_subscription_id', $payment['subscription_id'])->exists()) {
                return $this->handleSubscriptionCharged(['id' => $payment['subscription_id']], $payment, $eventType);
            }
        }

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

        if ($transaction && isset($payment['amount']) && (int) $payment['amount'] > 0) {
            $expectedPaise = (int) round(((float) $transaction->amount) * 100);
            $gwCurrency = strtoupper((string) ($payment['currency'] ?? $transaction->currency));
            if ((int) $payment['amount'] < $expectedPaise || $gwCurrency !== strtoupper((string) $transaction->currency)) {
                return ['order_created' => false, 'reason' => 'amount_or_currency_mismatch', 'process_note' => 'amount_mismatch'];
            }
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

        if ($transaction && isset($paymentEntity['amount']) && (int) $paymentEntity['amount'] > 0) {
            $expectedPaise = (int) round(((float) $transaction->amount) * 100);
            $gwCurrency = strtoupper((string) ($paymentEntity['currency'] ?? $transaction->currency));
            if ((int) $paymentEntity['amount'] < $expectedPaise || $gwCurrency !== strtoupper((string) $transaction->currency)) {
                return ['order_created' => false, 'reason' => 'amount_or_currency_mismatch', 'process_note' => 'amount_mismatch'];
            }
        }

        return $this->finalizeWebhookOrder($transaction, $paymentId, $gatewaySubId);
    }

    protected function handleSubscriptionCharged(array $subEntity, array $paymentEntity, string $eventType = 'subscription.charged'): array
    {
        $gatewaySubId = $subEntity['id'] ?? ($paymentEntity['subscription_id'] ?? null);
        $paymentId = $paymentEntity['id'] ?? ($paymentEntity['invoice_id'] ?? null);
        if (! $gatewaySubId || ! $paymentId) {
            return ['order_created' => false, 'process_note' => 'missing_subscription_or_payment_id'];
        }

        $outcome = DB::transaction(function () use ($subEntity, $paymentEntity, $gatewaySubId, $paymentId, $eventType) {
            $existing = PaymentTransaction::where('gateway_payment_id', $paymentId)
                ->whereIn('status', ['completed', 'refunded', 'disputed'])
                ->lockForUpdate()
                ->first();
            if ($existing) {
                return [
                    'duplicate_replay' => true,
                    'order_id' => $existing->id,
                    'order_reference' => $existing->transaction_reference,
                    'user_id' => $existing->user_id,
                    'plan_id' => $existing->plan_id,
                    'order_created' => false,
                    'process_note' => 'duplicate_ignored',
                ];
            }

            $subscription = Subscription::where('gateway_subscription_id', $gatewaySubId)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $subscription) {
                $notes = array_merge($paymentEntity['notes'] ?? [], $subEntity['notes'] ?? []);
                $user = $this->resolveOrCreateUserFromPayload($notes, $paymentEntity);
                if ($user) {
                    $subscription = Subscription::where('user_id', $user->id)->latest('id')->lockForUpdate()->first();
                }
            }

            if (! $subscription || ! $subscription->plan) {
                return ['delegate_activation' => true];
            }

            if (in_array($subscription->status, ['refunded'], true) || ($subscription->status === 'cancelled' && ! $subscription->auto_renew)) {
                return ['order_created' => false, 'process_note' => 'ignored_inactive_subscription'];
            }

            $plan = $subscription->plan;
            $amount = isset($paymentEntity['amount']) ? ((float) $paymentEntity['amount'] / 100) : (float) $plan->price;

            // Do not convert a ₹3 initial trial invoice charge into a +90-day renewal
            if ($subscription->status === 'trial'
                && (float) $plan->trial_price > 0
                && $amount <= ((float) $plan->trial_price + 0.01)) {
                return ['order_created' => false, 'process_note' => 'trial_initial_charge_already_provisioned'];
            }

            $gwCurrency = strtoupper((string) ($paymentEntity['currency'] ?? $plan->currency));
            if ($amount + 0.01 < (float) $plan->price || $gwCurrency !== strtoupper((string) $plan->currency)) {
                return ['order_created' => false, 'process_note' => 'recurring_amount_or_currency_mismatch'];
            }

            $this->entitlementService->renewSubscription($subscription, $plan, $paymentId);

            $gross = round($amount, 2);
            $taxable = round($gross / 1.18, 2);
            $gstTotal = round($gross - $taxable, 2);
            $notesState = $paymentEntity['notes']['billing_state'] ?? ($subEntity['notes']['billing_state'] ?? null);
            // F-17 FIX: Default to IGST when state unknown — never assume Gujarat.
            $billingState = strtoupper(trim((string) ($notesState ?: '')));
            $isIntraState = in_array($billingState, ['GJ', 'GUJARAT', '24'], true);
            $cgst = $isIntraState ? round($gstTotal / 2, 2) : 0.00;
            $sgst = $isIntraState ? round($gstTotal - $cgst, 2) : 0.00;
            $igst = $isIntraState ? 0.00 : $gstTotal;
            $taxType = $isIntraState ? 'CGST+SGST' : 'IGST';
            $invoiceNo = $this->nextInvoiceNumber();
            $ref = 'REN_' . strtoupper(Str::random(12));

            $tx = PaymentTransaction::create([
                'user_id' => $subscription->user_id,
                'plan_id' => $plan->id,
                'subscription_id' => $subscription->id,
                'transaction_reference' => $ref,
                'invoice_number' => $invoiceNo,
                'amount' => $gross,
                'taxable_amount' => $taxable,
                'gst_rate' => 18.00,
                'gst_amount' => $gstTotal,
                'cgst_amount' => $cgst,
                'sgst_amount' => $sgst,
                'igst_amount' => $igst,
                'tax_type' => $taxType,
                'billing_state' => $billingState ?: 'GJ',
                'sac_code' => '998439',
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
                    'tax_type' => $taxType,
                    'igst_amount' => $igst,
                    'billing_state' => $billingState ?: 'GJ',
                ],
                'paid_at' => now(),
            ]);

            return [
                'transaction' => $tx,
                'subscription' => $subscription,
            ];
        });

        if (! empty($outcome['delegate_activation'])) {
            return $this->handleSubscriptionActivated($subEntity, $paymentEntity, $eventType);
        }

        if (empty($outcome['transaction'])) {
            return $outcome;
        }

        /** @var PaymentTransaction $transaction */
        $transaction = $outcome['transaction'];
        /** @var Subscription $subscription */
        $subscription = $outcome['subscription'];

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

    /**
     * Cancel an active mandate on Razorpay so future auto-debits stop on the gateway side.
     */
    public function cancelGatewaySubscription(Subscription $subscription, bool $immediate = false): void
    {
        $gatewaySubId = (string) ($subscription->gateway_subscription_id ?? '');
        if ($gatewaySubId === '' || str_starts_with($gatewaySubId, 'sub_dev_') || str_starts_with($gatewaySubId, 'SUBSIM_') || $this->isSandboxGateway()) {
            return;
        }

        // Only invoke Razorpay subscription cancel API for Razorpay sub_* IDs
        if (! str_starts_with($gatewaySubId, 'sub_')) {
            return;
        }

        $resp = Http::withBasicAuth($this->keyId, $this->keySecret)
            ->timeout(12)
            ->post("https://api.razorpay.com/v1/subscriptions/{$gatewaySubId}/cancel", [
                'cancel_at_cycle_end' => $immediate ? 0 : 1,
            ]);
        if (! $resp->successful()) {
            Log::warning('Razorpay mandate cancel failed', [
                'subscription_id' => $subscription->id,
                'gateway_subscription_id' => $gatewaySubId,
                'status' => $resp->status(),
            ]);
            throw new Exception('Unable to cancel mandate on payment gateway. Please retry shortly.');
        }
    }

    /**
     * Issue an atomic full/partial refund from Admin CRM and revoke associated VIP access on full refund.
     */
    public function refundTransaction(PaymentTransaction $transaction, ?float $amount = null, string $reason = 'Admin initiated refund'): PaymentTransaction
    {
        return DB::transaction(function () use ($transaction, $amount, $reason) {
            $locked = PaymentTransaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['completed', 'pending_refund_approval'], true)) {
                throw new Exception('Only completed payments can be refunded.');
            }

            $alreadyRefunded = (float) ($locked->refunded_amount ?? 0);
            $maxRefundable = max(0.0, (float) $locked->amount - $alreadyRefunded);
            $refundAmount = $amount !== null ? round($amount, 2) : $maxRefundable;

            if ($refundAmount <= 0 || $refundAmount > $maxRefundable + 0.01) {
                throw new Exception('Invalid refund amount requested.');
            }

            $refundRef = 'RFD_' . strtoupper(Str::random(12));
            if ($locked->gateway === 'phonepe' && ! app()->environment('local', 'testing')) {
                $saltKey = $this->settingOrConfig('phonepe_salt_key', 'services.phonepe.salt_key', '');
                if ($saltKey === '') {
                    throw new Exception('PhonePe refund credentials are not configured; process refund manually in PhonePe Merchant Dashboard.');
                }
            }

            if (! $this->isSandboxGateway() && $locked->gateway === 'razorpay' && $locked->gateway_payment_id) {
                $resp = Http::withBasicAuth($this->keyId, $this->keySecret)
                    ->withHeaders(['X-Razorpay-Idempotency-Key' => $refundRef])
                    ->post("https://api.razorpay.com/v1/payments/{$locked->gateway_payment_id}/refund", [
                        'amount' => (int) round($refundAmount * 100),
                        'notes' => ['reason' => Str::limit($reason, 200)],
                    ]);

                if (! $resp->successful()) {
                    Log::error('Razorpay refund API failed', ['transaction_id' => $locked->id, 'status' => $resp->status()]);
                    throw new Exception('Gateway refund request failed.');
                }
                $refundRef = (string) ($resp->json('id') ?: $refundRef);
            }

            $newTotalRefunded = round($alreadyRefunded + $refundAmount, 2);
            $isFullRefund = $newTotalRefunded >= ((float) $locked->amount - 0.01);

            $locked->update([
                'status' => $isFullRefund ? 'refunded' : 'completed',
                'refunded_amount' => $newTotalRefunded,
                'refund_reference' => $refundRef,
                'refund_reason' => Str::limit($reason, 250),
                'refunded_at' => now(),
            ]);

            if ($isFullRefund && $locked->subscription_id) {
                $sub = Subscription::find($locked->subscription_id);
                if ($sub) {
                    try {
                        $this->cancelGatewaySubscription($sub, true);
                    } catch (Throwable) {
                    }
                    $sub->update([
                        'status' => 'refunded',
                        'auto_renew' => false,
                        'cancelled_at' => now(),
                        'ends_at' => now(),
                    ]);
                    $sub->events()->create([
                        'user_id' => $sub->user_id,
                        'event_type' => 'refunded',
                        'payload' => [
                            'transaction_id' => $locked->id,
                            'refund_reference' => $refundRef,
                            'refunded_amount' => $newTotalRefunded,
                            'reason' => $reason,
                        ],
                        'ip_address' => request()->ip(),
                    ]);
                }
            }

            return $locked->fresh(['user', 'plan']);
        });
    }

    protected function handleRefundWebhook(array $refundEntity, array $paymentEntity): array
    {
        $paymentId = $refundEntity['payment_id'] ?? ($paymentEntity['id'] ?? null);
        if (! $paymentId) {
            return ['order_created' => false, 'process_note' => 'refund_ignored_no_payment_id'];
        }

        $refundId = (string) ($refundEntity['id'] ?? '');

        return DB::transaction(function () use ($paymentId, $refundId, $refundEntity) {
            $tx = PaymentTransaction::where('gateway_payment_id', $paymentId)->lockForUpdate()->first();
            if (! $tx) {
                return ['order_created' => false, 'process_note' => 'refund_tx_not_found'];
            }

            if ($tx->status === 'refunded' || ($refundId !== '' && $tx->refund_reference === $refundId)) {
                return ['order_id' => $tx->id, 'user_id' => $tx->user_id, 'order_created' => false, 'process_note' => 'refund_already_recorded'];
            }

            $delta = isset($refundEntity['amount']) ? ((float) $refundEntity['amount'] / 100) : (float) $tx->amount;
            $newTotal = min((float) $tx->amount, round(((float) ($tx->refunded_amount ?? 0)) + $delta, 2));
            $isFull = $newTotal >= ((float) $tx->amount - 0.01);

            $tx->update([
                'status' => $isFull ? 'refunded' : 'completed',
                'refunded_amount' => $newTotal,
                'refund_reference' => $refundId !== '' ? $refundId : $tx->refund_reference,
                'refunded_at' => $tx->refunded_at ?? now(),
            ]);

            if ($isFull && $tx->subscription_id) {
                $sub = Subscription::find($tx->subscription_id);
                if ($sub) {
                    try {
                        $this->cancelGatewaySubscription($sub, true);
                    } catch (Throwable) {
                    }
                    $sub->update([
                        'status' => 'refunded',
                        'auto_renew' => false,
                        'cancelled_at' => now(),
                        'ends_at' => now(),
                    ]);
                    $sub->events()->create([
                        'user_id' => $sub->user_id,
                        'event_type' => 'refunded',
                        'payload' => ['refund_reference' => $refundId ?: null, 'refunded_amount' => $newTotal],
                        'ip_address' => request()->ip(),
                    ]);
                }
            }

            return ['order_id' => $tx->id, 'user_id' => $tx->user_id, 'order_created' => false, 'process_note' => $isFull ? 'refund_processed' : 'partial_refund_processed'];
        });
    }

    protected function handleDisputeWebhook(array $entity, string $eventType): array
    {
        $paymentId = $entity['payment_id'] ?? ($entity['id'] ?? null);
        if ($paymentId) {
            $tx = PaymentTransaction::where('gateway_payment_id', $paymentId)->first();
            if ($tx) {
                $meta = is_array($tx->metadata) ? $tx->metadata : [];
                $meta['dispute_event'] = $eventType;
                $meta['dispute_at'] = now()->toIso8601String();

                if ($eventType === 'payment.dispute.created' || $eventType === 'payment.dispute.lost') {
                    $tx->update(['status' => 'disputed', 'metadata' => $meta]);
                    if ($tx->subscription_id && $sub = Subscription::find($tx->subscription_id)) {
                        if ($eventType === 'payment.dispute.lost') {
                            try {
                                $this->cancelGatewaySubscription($sub, true);
                            } catch (Throwable) {
                            }
                            $sub->update(['status' => 'cancelled', 'auto_renew' => false, 'cancelled_at' => now(), 'ends_at' => now()]);
                            $sub->events()->create(['user_id' => $sub->user_id, 'event_type' => 'dispute_lost', 'payload' => ['payment_id' => $paymentId], 'ip_address' => request()->ip()]);
                        } else {
                            $sub->update(['status' => 'past_due']);
                            $sub->events()->create(['user_id' => $sub->user_id, 'event_type' => 'dispute_created', 'payload' => ['payment_id' => $paymentId], 'ip_address' => request()->ip()]);
                        }
                    }
                } elseif (in_array($eventType, ['payment.dispute.won', 'payment.dispute.closed'], true)) {
                    $tx->update(['status' => 'completed', 'metadata' => $meta]);
                    if ($tx->subscription_id && $sub = Subscription::find($tx->subscription_id)) {
                        if ($sub->status === 'past_due') {
                            $sub->update(['status' => 'active']);
                        }
                        $sub->events()->create(['user_id' => $sub->user_id, 'event_type' => str_replace('.', '_', $eventType), 'payload' => ['payment_id' => $paymentId], 'ip_address' => request()->ip()]);
                    }
                } else {
                    $tx->update(['metadata' => $meta]);
                }
            }
        }
        return ['order_created' => false, 'process_note' => str_replace('.', '_', $eventType)];
    }

    protected function redactWebhookPayload(string $rawPayload): string
    {
        $decoded = json_decode($rawPayload, true);
        if (! is_array($decoded)) {
            return Str::limit($rawPayload, 4000);
        }

        $redact = function (mixed $node) use (&$redact) {
            if (! is_array($node)) {
                return $node;
            }
            $out = [];
            foreach ($node as $key => $val) {
                $lower = strtolower((string) $key);
                if (in_array($lower, ['card', 'token', 'password', 'secret', 'signature', 'vpa', 'bank_account', 'upi', 'email', 'udf2'], true)) {
                    $out[$key] = '[REDACTED]';
                } elseif (in_array($lower, ['contact', 'phone', 'mobile', 'udf3'], true) && is_string($val)) {
                    $digits = preg_replace('/\D+/', '', $val);
                    $out[$key] = strlen($digits) >= 4 ? ('******' . substr($digits, -4)) : '[REDACTED]';
                } else {
                    $out[$key] = $redact($val);
                }
            }
            return $out;
        };

        return (string) json_encode($redact($decoded), JSON_UNESCAPED_UNICODE);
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
            $candidateEmail = $paymentEntity['email'] ?? ($notes['email'] ?? null);
            $safeEmail = ($candidateEmail && ! User::where('email', $candidateEmail)->exists()) ? $candidateEmail : null;

            return User::create([
                'name' => ! empty($notes['name']) ? (string) $notes['name'] : ('Devotee ' . substr($tenDigits, -4)),
                'phone' => $tenDigits,
                'phone_country_code' => '+91',
                'email' => $safeEmail,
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
            ?? Plan::where('is_active', true)->orderBy('display_order')->first();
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
                : ($plan->billing_interval ?: 'quarterly');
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

        if ($authorization !== '' && $username !== '' && $password !== '') {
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

    protected function nextInvoiceNumber(): string
    {
        $prefix = 'INV-PI-' . now()->format('Ym') . '-';
        if (Schema::hasTable('app_settings')) {
            try {
                AppSetting::firstOrCreate(
                    ['key' => 'invoice_sequence_counter'],
                    ['value' => (string) PaymentTransaction::whereNotNull('invoice_number')->count(), 'group' => 'billing']
                );
            } catch (Throwable) {
                // Another concurrent transaction initialized the counter row first
            }

            $row = AppSetting::where('key', 'invoice_sequence_counter')->lockForUpdate()->first();
            if ($row) {
                $existingCount = PaymentTransaction::whereNotNull('invoice_number')->count();
                $nextSeq = max((int) $row->value, $existingCount) + 1;
                $row->value = (string) $nextSeq;
                $row->save();
                return $prefix . str_pad((string) $nextSeq, 6, '0', STR_PAD_LEFT);
            }
        }

        $seqNo = PaymentTransaction::whereNotNull('invoice_number')->lockForUpdate()->count() + 1;
        return $prefix . str_pad((string) $seqNo, 6, '0', STR_PAD_LEFT);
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
