<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AccountDeletionService
{
    /**
     * Soft-delete a user account, revoke active tokens, clean personal data,
     * and release unique identifiers so the phone/email can re-register later.
     */
    public function deleteAccount(User $user): void
    {
        if ($user->isSuperAdmin()) {
            throw new RuntimeException('Super administrator accounts cannot be deleted via self-service.');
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
