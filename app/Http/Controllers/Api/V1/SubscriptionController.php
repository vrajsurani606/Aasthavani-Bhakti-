<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Payment\RazorpayService;
use App\Services\Subscription\EntitlementService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SubscriptionController extends Controller
{
    protected EntitlementService $entitlementService;
    protected RazorpayService $razorpayService;

    public function __construct(EntitlementService $entitlementService, RazorpayService $razorpayService)
    {
        $this->entitlementService = $entitlementService;
        $this->razorpayService = $razorpayService;
    }

    /**
     * Get active subscription plans
     */
    public function plans(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $eligible = $user ? $this->entitlementService->isEligibleForIntroTrial($user) : true;
        $plans = Plan::where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->map(function (Plan $plan) use ($eligible) {
                $plan->setAttribute('trial_eligible', $eligible);
                return $plan;
            });

        return response()->json([
            'success' => true,
            'data' => $plans,
        ]);
    }

    /**
     * Get current user subscription details
     */
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscription = $this->entitlementService->getActiveSubscription($user);

        return response()->json([
            'success' => true,
            'data' => $subscription ? [
                'id' => $subscription->id,
                'plan' => $subscription->plan,
                'status' => $subscription->status,
                'starts_at' => $subscription->starts_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
                'is_trial' => $subscription->status === 'trial',
                'auto_renew' => $subscription->auto_renew,
            ] : null,
        ]);
    }

    /**
     * Start Free Trial
     */
    public function startTrial(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'nullable|exists:plans,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $user = $request->user();
            $plan = $request->filled('plan_id')
                ? Plan::where('is_active', true)->findOrFail($request->input('plan_id'))
                : Plan::where('is_active', true)->orderBy('display_order')->firstOrFail();

            if ((float) $plan->trial_price > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Introductory trial requires checkout payment verification.',
                ], 402);
            }

            $subscription = $this->entitlementService->activateFreeTrial($user, $plan);

            return response()->json([
                'success' => true,
                'message' => 'Trial activated successfully!',
                'data' => $subscription,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Initiate checkout order for the VIP Membership plan (₹3 1-day trial -> ₹699 every 3 months)
     */
    public function checkout(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'plan_id'        => 'nullable|exists:plans,id',
            'mode'           => 'nullable|in:auto,trial,quarterly,monthly,recurring',
            // F-14 FIX: terms_accepted is required and must be explicitly true — no default.
            'terms_accepted' => 'required|boolean|accepted',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = $request->user();
            $plan = $request->filled('plan_id')
                ? Plan::where('is_active', true)->findOrFail($request->input('plan_id'))
                : Plan::where('is_active', true)->orderBy('display_order')->firstOrFail();

            $order = $this->razorpayService->createOrder(
                $user,
                $plan,
                $request->input('mode', 'auto'),
                // F-14 FIX: terms_accepted is now required:accepted above — always true here.
                true
            );

            return response()->json([
                'success' => true,
                'data' => $order,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Verify payment signature and activate subscription
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|string',
            'payment_id' => 'required|string',
            'signature' => 'required|string',
            'subscription_id' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $user = $request->user();
            $orderId = $request->input('order_id');
            $paymentId = $request->input('payment_id');
            $signature = $request->input('signature');
            $subscriptionId = $request->input('subscription_id');

            $result = $this->razorpayService->verifyPayment($user, $orderId, $paymentId, $signature, $subscriptionId);

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Cancel Subscription
     */
    public function cancel(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscription = \App\Models\Subscription::with('plan')
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'trial', 'past_due', 'cancelled'])
            ->latest('id')
            ->first();

        if (! $subscription || ($subscription->ends_at && $subscription->ends_at->isPast() && $subscription->status !== 'past_due')) {
            return response()->json(['success' => false, 'message' => 'No active subscription found.'], 404);
        }

        if ($subscription->status === 'cancelled') {
            return response()->json([
                'success' => true,
                'message' => 'Subscription is already cancelled. Access remains valid until ' . ($subscription->ends_at?->toFormattedDateString() ?? 'period end'),
                'data' => [
                    'id' => $subscription->id,
                    'status' => $subscription->status,
                    'auto_renew' => (bool) $subscription->auto_renew,
                    'cancelled_at' => $subscription->cancelled_at?->toIso8601String(),
                    'ends_at' => $subscription->ends_at?->toIso8601String(),
                ],
            ]);
        }

        try {
            $this->razorpayService->cancelGatewaySubscription($subscription);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 502);
        }

        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'auto_renew' => false,
        ]);

        $subscription->events()->create([
            'user_id' => $user->id,
            'event_type' => 'cancelled',
            'payload' => ['reason' => $request->input('reason', 'User requested cancellation')],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled. You retain access until ' . ($subscription->ends_at?->toFormattedDateString() ?? 'period end'),
            'data' => [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'auto_renew' => (bool) $subscription->auto_renew,
                'cancelled_at' => $subscription->cancelled_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Payment History
     */
    public function paymentHistory(Request $request): JsonResponse
    {
        $payments = $request->user()->paymentTransactions()
            ->with('plan')
            ->latest()
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $payments]);
    }

    /**
     * Webhook Handler (Supports Razorpay & PhonePe webhooks, CSRF-exempt)
     */
    public function webhook(Request $request): JsonResponse
    {
        $rawPayload = (string) $request->getContent();
        $headers = [
            'razorpay_signature' => (string) $request->header('X-Razorpay-Signature', ''),
            'event_id' => (string) $request->header('X-Razorpay-Event-Id', ''),
            'authorization' => (string) $request->header('Authorization', ''),
            'x_verify' => (string) ($request->header('X-VERIFY') ?: $request->header('X-Verify', '')),
        ];

        // Normalize PhonePe base64 wrapper when no Razorpay signature is present and body is form-encoded or empty
        if ($headers['razorpay_signature'] === '' && ($rawPayload === '' || ! str_starts_with(ltrim($rawPayload), '{'))) {
            if ($request->has('response')) {
                $rawPayload = json_encode(['response' => $request->input('response')]);
            } elseif (! empty($request->all())) {
                $rawPayload = json_encode($request->all());
            }
        }

        try {
            $result = $this->razorpayService->handleWebhookRequest($rawPayload, $headers);
            $httpStatus = (int) ($result['http'] ?? 200);
            unset($result['http']);

            return response()->json($result, $httpStatus);
        } catch (Exception $e) {
            // F-16 FIX: Never return internal error details to callers — log internally only.
            Log::warning('Webhook processing error', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Bad request.'], 400);
        }
    }
}
