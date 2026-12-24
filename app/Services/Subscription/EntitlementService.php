<?php

namespace App\Services\Subscription;

use App\Models\AudioTrack;
use App\Models\Episode;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\TrialClaim;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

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

        // Premium episode requires active logged-in user with active subscription or staff role
        if (! $user || ! $user->is_active) {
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

        if (! $user || ! $user->is_active) {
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
     * Get valid active, trial, or still-unexpired cancelled subscription, auto-expiring past active/trial rows.
     */
    public function getActiveSubscription(User $user): ?Subscription
    {
        $sub = Subscription::with('plan')
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'trial', 'cancelled'])
            ->latest('id')
            ->first();

        if (! $sub) {
            return null;
        }

        // Check if subscription period has ended
        if ($sub->ends_at && $sub->ends_at->isPast()) {
            if (in_array($sub->status, ['active', 'trial'], true)) {
                $sub->update(['status' => 'expired']);
            }
            return null;
        }

        return $sub;
    }

    /**
     * Check whether the user/phone is eligible for the introductory ₹3 1-day trial.
     */
    public function isEligibleForIntroTrial(User $user): bool
    {
        if (Subscription::where('user_id', $user->id)->exists()) {
            return false;
        }

        $phoneHash = TrialClaim::hashPhone($user->phone_country_code, $user->phone);
        if ($phoneHash && TrialClaim::where('phone_hash', $phoneHash)->exists()) {
            return false;
        }

        return true;
    }

    public function recordTrialClaim(User $user, Plan $plan): void
    {
        $phoneHash = TrialClaim::hashPhone($user->phone_country_code, $user->phone);
        if (! $phoneHash) {
            return;
        }

        TrialClaim::firstOrCreate(
            ['phone_hash' => $phoneHash],
            [
                'first_user_id' => $user->id,
                'plan_id' => $plan->id,
                'claimed_at' => now(),
            ]
        );
    }

    /**
     * Activate a genuine ₹0 free trial for an eligible user (one trial per account/phone).
     */
    public function activateFreeTrial(User $user, Plan $plan, ?string $gatewaySubId = null): Subscription
    {
        return DB::transaction(function () use ($user, $plan, $gatewaySubId) {
            if ((float) $plan->trial_price > 0) {
                throw new Exception('Introductory trial requires payment verification through checkout.');
            }

            if (! $this->isEligibleForIntroTrial($user)) {
                throw new Exception('Trial has already been used on this account.');
            }

            if ($plan->trial_duration_days <= 0) {
                throw new Exception('This plan does not offer a trial.');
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

            $this->recordTrialClaim($user, $plan);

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
        });
    }

    /**
     * Activate paid subscription after verified payment or webhook.
     */
    public function activatePaidSubscription(User $user, Plan $plan, ?string $gatewaySubId = null, string $checkoutType = 'quarterly'): Subscription
    {
        return DB::transaction(function () use ($user, $plan, $gatewaySubId, $checkoutType) {
            $now = now();

            if ($checkoutType === 'trial' && $plan->trial_duration_days > 0) {
                if (! $this->isEligibleForIntroTrial($user)) {
                    throw new Exception('Introductory trial has already been used on this account or mobile number.');
                }

                $trialEnd = $now->copy()->addDays($plan->trial_duration_days);

                Subscription::where('user_id', $user->id)
                    ->whereIn('status', ['active', 'trial'])
                    ->update(['status' => 'cancelled', 'auto_renew' => false, 'cancelled_at' => $now, 'ends_at' => $now]);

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

                $this->recordTrialClaim($user, $plan);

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

            // Preserve any unused remaining paid period on an unexpired cancelled subscription
            $existingRemaining = Subscription::where('user_id', $user->id)
                ->where('status', 'cancelled')
                ->where('ends_at', '>', $now)
                ->latest('id')
                ->first();

            $baseStart = $existingRemaining && $existingRemaining->ends_at ? $existingRemaining->ends_at->copy() : $now;
            $endDate = $baseStart->copy()->addDays($plan->duration_days);

            Subscription::where('user_id', $user->id)
                ->whereIn('status', ['active', 'trial'])
                ->update(['status' => 'cancelled', 'auto_renew' => false, 'cancelled_at' => $now, 'ends_at' => $now]);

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
        });
    }

    /**
     * Extend/renew subscription period on recurring Razorpay charge webhook.
     */
    public function renewSubscription(Subscription $subscription, Plan $plan, ?string $paymentId = null): Subscription
    {
        if ($subscription->status === 'refunded' || ($subscription->status === 'cancelled' && ! $subscription->auto_renew)) {
            return $subscription;
        }

        $base = $subscription->ends_at && $subscription->ends_at->isFuture()
            ? $subscription->ends_at->copy()
            : now();

        $durationDays = (int) ($plan->duration_days ?: 90);

        $subscription->update([
            'status' => 'active',
            'ends_at' => $base->addDays($durationDays),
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
