<?php

namespace App\Services\Subscription;

use App\Models\AudioTrack;
use App\Models\Episode;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Exception;

class EntitlementService
{
    /**
     * Check if user is entitled to stream a video episode
     */
    public function canAccessEpisode(?User $user, Episode $episode): bool
    {
        // Free episode is accessible to all
        if (!$episode->is_premium) {
            return true;
        }

        // Premium episode requires logged-in user with active subscription or staff role
        if (!$user) {
            return false;
        }

        if (in_array($user->role, ['super_admin', 'content_manager'])) {
            return true;
        }

        $subscription = $this->getActiveSubscription($user);
        if (!$subscription) {
            return false;
        }

        // Verify that plan grants video access
        return (bool) $subscription->plan->has_video_access;
    }

    /**
     * Check if user is entitled to stream an audio track
     */
    public function canAccessAudio(?User $user, AudioTrack $track): bool
    {
        // Free audio track is accessible to all
        if (!$track->is_premium) {
            return true;
        }

        if (!$user) {
            return false;
        }

        if (in_array($user->role, ['super_admin', 'content_manager'])) {
            return true;
        }

        $subscription = $this->getActiveSubscription($user);
        if (!$subscription) {
            return false;
        }

        return (bool) $subscription->plan->has_audio_access;
    }

    /**
     * Get valid active or trial subscription, auto-expiring past subscriptions
     */
    public function getActiveSubscription(User $user): ?Subscription
    {
        $sub = Subscription::with('plan')
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'trial'])
            ->latest()
            ->first();

        if (!$sub) {
            return null;
        }

        // Check if subscription has expired
        if ($sub->ends_at && $sub->ends_at->isPast()) {
            $sub->update(['status' => 'expired']);
            return null;
        }

        return $sub;
    }

    /**
     * Check whether the user is eligible for the introductory ₹5 1-day trial.
     */
    public function isEligibleForIntroTrial(User $user): bool
    {
        return !Subscription::where('user_id', $user->id)->exists();
    }

    /**
     * Activate a free/intro trial for an eligible user (one trial per account)
     */
    public function activateFreeTrial(User $user, Plan $plan, ?string $gatewaySubId = null): Subscription
    {
        if (!$this->isEligibleForIntroTrial($user)) {
            throw new Exception("Trial has already been used on this account.");
        }

        if ($plan->trial_duration_days <= 0) {
            throw new Exception("This plan does not offer a trial.");
        }

        $now = now();
        $trialEnd = $now->copy()->addDays($plan->trial_duration_days);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'trial',
            'trial_ends_at' => $trialEnd,
            'starts_at' => $now,
            'ends_at' => $trialEnd,
            'auto_renew' => true,
            'gateway_subscription_id' => $gatewaySubId,
        ]);

        $subscription->events()->create([
            'user_id' => $user->id,
            'event_type' => 'trial_started',
            'payload' => [
                'plan_id' => $plan->id,
                'duration_days' => $plan->trial_duration_days,
                'trial_price' => $plan->trial_price,
            ],
            'ip_address' => request()->ip(),
        ]);

        return $subscription;
    }

    /**
     * Activate paid subscription after verified payment or webhook.
     */
    public function activatePaidSubscription(User $user, Plan $plan, ?string $gatewaySubId = null, string $checkoutType = 'monthly'): Subscription
    {
        $now = now();

        if ($checkoutType === 'trial' && $plan->trial_duration_days > 0) {
            $trialEnd = $now->copy()->addDays($plan->trial_duration_days);

            Subscription::where('user_id', $user->id)
                ->whereIn('status', ['active', 'trial'])
                ->update(['status' => 'cancelled', 'cancelled_at' => $now]);

            $subscription = Subscription::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'status' => 'trial',
                'trial_ends_at' => $trialEnd,
                'starts_at' => $now,
                'ends_at' => $trialEnd,
                'auto_renew' => true,
                'gateway_subscription_id' => $gatewaySubId,
            ]);

            $subscription->events()->create([
                'user_id' => $user->id,
                'event_type' => 'trial_started',
                'payload' => [
                    'plan_id' => $plan->id,
                    'trial_price' => $plan->trial_price,
                    'duration_days' => $plan->trial_duration_days,
                ],
                'ip_address' => request()->ip(),
            ]);

            return $subscription;
        }

        $endDate = $now->copy()->addDays($plan->duration_days);

        // Cancel existing active subscriptions
        Subscription::where('user_id', $user->id)
            ->whereIn('status', ['active', 'trial'])
            ->update(['status' => 'cancelled', 'cancelled_at' => $now]);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => $now,
            'ends_at' => $endDate,
            'auto_renew' => true,
            'gateway_subscription_id' => $gatewaySubId,
        ]);

        $subscription->events()->create([
            'user_id' => $user->id,
            'event_type' => 'activated',
            'payload' => ['plan_id' => $plan->id, 'price' => $plan->price, 'currency' => $plan->currency],
            'ip_address' => request()->ip(),
        ]);

        return $subscription;
    }

    /**
     * Extend/renew subscription period on recurring Razorpay charge webhook.
     */
    public function renewSubscription(Subscription $subscription, Plan $plan, ?string $paymentId = null): Subscription
    {
        $base = $subscription->ends_at && $subscription->ends_at->isFuture()
            ? $subscription->ends_at->copy()
            : now();

        $subscription->update([
            'status' => 'active',
            'ends_at' => $base->addDays($plan->duration_days),
            'auto_renew' => true,
            'cancelled_at' => null,
        ]);

        $subscription->events()->create([
            'user_id' => $subscription->user_id,
            'event_type' => 'renewed',
            'payload' => [
                'plan_id' => $plan->id,
                'payment_id' => $paymentId,
                'new_ends_at' => $subscription->ends_at?->toIso8601String(),
            ],
            'ip_address' => request()->ip(),
        ]);

        return $subscription;
    }

    public function cancelFromWebhook(Subscription $subscription, array $payload = []): void
    {
        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'auto_renew' => false,
        ]);

        $subscription->events()->create([
            'user_id' => $subscription->user_id,
            'event_type' => 'cancelled',
            'payload' => $payload,
            'ip_address' => request()->ip(),
        ]);
    }

    public function markPastDueFromWebhook(Subscription $subscription, array $payload = []): void
    {
        $subscription->update(['status' => 'past_due']);

        $subscription->events()->create([
            'user_id' => $subscription->user_id,
            'event_type' => 'payment_failed',
            'payload' => $payload,
            'ip_address' => request()->ip(),
        ]);
    }
}
