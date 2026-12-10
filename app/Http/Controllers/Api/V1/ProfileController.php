<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Auth\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class ProfileController extends Controller
{
    /**
     * Get current user profile and subscription status
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $sub = $user->activeSubscription()->with('plan')->first();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'phone_country_code' => $user->phone_country_code,
                'email' => $user->email,
                'email_verified' => (bool) $user->email_verified_at,
                'gender' => $user->gender,
                'country' => $user->country,
                'language_preference' => $user->language_preference,
                'avatar' => $user->avatar,
                'role' => $user->role,
                'subscription' => $sub ? [
                    'id' => $sub->id,
                    'plan_name' => $sub->plan->name,
                    'status' => $sub->status,
                    'starts_at' => $sub->starts_at?->toIso8601String(),
                    'ends_at' => $sub->ends_at?->toIso8601String(),
                    'trial_ends_at' => $sub->trial_ends_at?->toIso8601String(),
                    'auto_renew' => $sub->auto_renew,
                ] : null,
                'has_active_subscription' => $user->hasActiveSubscription(),
            ],
        ]);
    }

    /**
     * Update user profile fields
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:150|unique:users,email,' . $user->id,
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'country' => 'nullable|string|max:10',
            'language_preference' => 'nullable|string|max:10',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $emailChanged = $request->filled('email') && $request->input('email') !== $user->email;

        $user->update([
            'name' => $request->input('name', $user->name),
            'email' => $request->input('email', $user->email),
            'gender' => $request->input('gender', $user->gender),
            'country' => $request->input('country', $user->country),
            'language_preference' => $request->input('language_preference', $user->language_preference),
            'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => $user,
        ]);
    }

    /**
     * Request Account Deletion (GDPR / store compliance)
     */
    public function destroy(Request $request, AccountDeletionService $deletionService): JsonResponse
    {
        try {
            $deletionService->deleteAccount($request->user());

            return response()->json([
                'success' => true,
                'message' => 'Account deleted successfully in accordance with privacy guidelines.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        }
    }
}
