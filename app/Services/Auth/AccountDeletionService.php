<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\Payment\RazorpayService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class AccountDeletionService
{
    /**
     * Soft-delete a user account, revoke active tokens & AutoPay mandates, clean personal data,
     * and release unique identifiers so the phone/email can re-register later.
     */
    public function deleteAccount(User $user): void
    {
        if ($user->isStaff()) {
            throw new RuntimeException('Administrative and staff accounts cannot be deleted via self-service.');
        }

        // Cancel gateway AutoPay mandates first so deleted users are never billed again
        $activeMandates = $user->subscriptions()
            ->whereIn('status', ['active', 'trial', 'past_due', 'cancelled'])
            ->where('auto_renew', true)
            ->whereNotNull('gateway_subscription_id')
            ->get();

        if ($activeMandates->isNotEmpty()) {
            $razorpay = app(RazorpayService::class);
            foreach ($activeMandates as $sub) {
                try {
                    $razorpay->cancelGatewaySubscription($sub);
                } catch (Throwable $e) {
                    Log::warning('Gateway mandate cancellation deferred during account deletion', [
                        'user_id' => $user->id,
                        'subscription_id' => $sub->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        DB::transaction(function () use ($user) {
            // Revoke all Sanctum API tokens
            $user->tokens()->delete();

            // Cancel any active or trial subscriptions
            $user->subscriptions()
                ->whereIn('status', ['active', 'trial'])
                ->update([
                    'status' => 'cancelled',
                    'auto_renew' => false,
                    'ends_at' => now(),
                ]);

            // Remove personal library, devices, playback state, follows, and search history
            $user->devices()->delete();
            $user->favorites()->delete();
            $user->playbackProgress()->delete();
            $user->playbackHistory()->delete();
            $user->artistFollows()->delete();
            $user->searchHistories()->delete();
            $user->playlists()->each(function ($playlist) {
                $playlist->tracks()->detach();
                $playlist->delete();
            });

            // Release unique columns before soft-deleting so the user can re-signup cleanly
            $user->forceFill([
                'phone' => null,
                'email' => null,
                'avatar' => null,
                'remember_token' => null,
                'is_active' => false,
            ])->save();

            $user->delete();
        });
    }
}
