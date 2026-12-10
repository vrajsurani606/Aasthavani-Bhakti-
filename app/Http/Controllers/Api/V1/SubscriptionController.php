<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Payment\RazorpayService;
use App\Services\Subscription\EntitlementService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
    public function plans(): JsonResponse
    {
        $plans = Plan::where('is_active', true)
            ->orderBy('display_order')
            ->get();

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
                ? Plan::findOrFail($request->input('plan_id'))
                : Plan::where('is_active', true)->orderBy('display_order')->firstOrFail();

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
     * Initiate checkout order for the VIP Membership plan (₹5 1-day trial -> ₹599/month)
     */
    public function checkout(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'nullable|exists:plans,id',
            'mode' => 'nullable|in:auto,trial,monthly',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $user = $request->user();
            $plan = $request->filled('plan_id')
                ? Plan::findOrFail($request->input('plan_id'))
                : Plan::where('is_active', true)->orderBy('display_order')->firstOrFail();

            $order = $this->razorpayService->createOrder($user, $plan, $request->input('mode', 'auto'));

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
        $subscription = $this->entitlementService->getActiveSubscription($user);

        if (!$subscription) {
            return response()->json(['success' => false, 'message' => 'No active subscription found.'], 404);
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
            'message' => 'Subscription cancelled. You retain access until ' . $subscription->ends_at->toFormattedDateString(),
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
        $rawPayload = $request->getContent();
        if ($rawPayload === '' || ! str_starts_with(trim($rawPayload), '{')) {
            if ($request->has('response')) {
                $rawPayload = json_encode(['response' => $request->input('response')]);
            } elseif (! empty($request->all())) {
                $rawPayload = json_encode($request->all());
            }
        }

        $headers = [
            'razorpay_signature' => (string) $request->header('X-Razorpay-Signature', ''),
            'authorization' => (string) $request->header('Authorization', ''),
            'x_verify' => (string) ($request->header('X-VERIFY') ?: $request->header('X-Verify', '')),
        ];

        try {
            $result = $this->razorpayService->handleWebhookRequest($rawPayload, $headers);
            $httpStatus = (int) ($result['http'] ?? 200);
            unset($result['http']);

            return response()->json($result, $httpStatus);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }
}
