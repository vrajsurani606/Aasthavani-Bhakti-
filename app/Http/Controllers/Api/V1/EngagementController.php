<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppFeedback;
use App\Models\Plan;
use App\Models\Referral;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class EngagementController extends Controller
{
    private const BONUS_DAYS_PER_REFERRAL = 7;

    /**
     * GET /api/v1/referral/code
     */
    public function referralCode(Request $request): JsonResponse
    {
        $user = $request->user();
        $code = $this->ensureReferralCode($user);

        $invitesCount = Referral::where('referrer_user_id', $user->id)->count();
        $totalBonusDays = (int) Referral::where('referrer_user_id', $user->id)->sum('bonus_days');

        return response()->json([
            'success' => true,
            'data' => [
                'referral_code' => $code,
                'reward_days_per_invite' => self::BONUS_DAYS_PER_REFERRAL,
                'total_invites' => $invitesCount,
                'total_bonus_days_earned' => $totalBonusDays,
                'already_redeemed' => $user->referred_by_user_id !== null,
            ],
        ]);
    }

    /**
     * POST /api/v1/referral/redeem
     */
    public function redeemReferral(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|min:4|max:12',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid referral code.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        $code = strtoupper(trim((string) $request->input('code')));

        if ($user->referred_by_user_id !== null || Referral::where('referred_user_id', $user->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'You have already redeemed a Bhakti Gift referral code.',
            ], 409);
        }

        $referrer = User::where('referral_code', $code)->first();
        if (! $referrer) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid referral code. Please check and try again.',
            ], 404);
        }

        if ($referrer->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot redeem your own referral code.',
            ], 422);
        }

        $bonusDays = self::BONUS_DAYS_PER_REFERRAL;

        $redeemerSub = DB::transaction(function () use ($user, $referrer, $code, $bonusDays) {
            Referral::create([
                'referrer_user_id' => $referrer->id,
                'referred_user_id' => $user->id,
                'code_used' => $code,
                'bonus_days' => $bonusDays,
                'status' => 'completed',
            ]);

            $user->forceFill(['referred_by_user_id' => $referrer->id])->save();

            // Grant VIP bonus days to BOTH referrer and redeeming user
            $this->grantBonusVipDays($referrer, $bonusDays, 'referral_reward_' . $user->id);
            return $this->grantBonusVipDays($user, $bonusDays, 'referral_redeem_' . $referrer->id);
        });

        return response()->json([
            'success' => true,
            'message' => "Bhakti Gift redeemed! {$bonusDays} days of VIP access added to your account.",
            'data' => [
                'bonus_days' => $bonusDays,
                'subscription_ends_at' => $redeemerSub?->ends_at?->toIso8601String(),
                'has_active_subscription' => true,
            ],
        ]);
    }

    /**
     * GET /api/v1/referral/invites
     */
    public function referralInvites(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->ensureReferralCode($user);

        $referrals = Referral::where('referrer_user_id', $user->id)
            ->with('referredUser:id,name,phone,created_at')
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'referral_code' => $user->referral_code,
                'total_invites' => $referrals->count(),
                'total_bonus_days_earned' => (int) $referrals->sum('bonus_days'),
                'invites' => $referrals->map(fn (Referral $ref) => [
                    'id' => $ref->id,
                    'name' => $ref->referredUser?->name ?: 'Devotee',
                    'status' => $ref->status,
                    'bonus_days' => (int) $ref->bonus_days,
                    'joined_at' => $ref->created_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    /**
     * POST /api/v1/feedback  &  POST /api/v1/app-rating
     */
    public function submitFeedback(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'category' => 'nullable|string|max:60',
            'message' => 'nullable|string|max:2000',
            'app_version' => 'nullable|string|max:30',
            'platform' => 'nullable|string|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user('sanctum');

        $feedback = AppFeedback::create([
            'user_id' => $user?->id,
            'rating' => (int) $request->input('rating'),
            'category' => $request->input('category'),
            'message' => $request->input('message'),
            'app_version' => $request->input('app_version'),
            'platform' => $request->input('platform'),
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Thank you for your valuable feedback!',
            'data' => [
                'id' => $feedback->id,
                'rating' => $feedback->rating,
                'created_at' => $feedback->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    private function ensureReferralCode(User $user): string
    {
        if (! empty($user->referral_code)) {
            return $user->referral_code;
        }

        do {
            $code = strtoupper(Str::random(6));
        } while (User::where('referral_code', $code)->exists());

        $user->forceFill(['referral_code' => $code])->save();
        return $code;
    }

    private function grantBonusVipDays(User $user, int $days, string $refTag): ?Subscription
    {
        $activeSub = Subscription::where('user_id', $user->id)
            ->whereIn('status', ['active', 'trial'])
            ->where('ends_at', '>', now())
            ->latest('id')
            ->first();

        if ($activeSub) {
            $activeSub->forceFill([
                'ends_at' => $activeSub->ends_at->copy()->addDays($days),
            ])->save();
            return $activeSub;
        }

        $plan = Plan::where('is_active', true)->orderBy('price')->first() ?? Plan::first();
        if (! $plan) {
            return null;
        }

        return Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addDays($days),
            'auto_renew' => false,
            'gateway_subscription_id' => $refTag . '_' . Str::lower(Str::random(4)),
        ]);
    }
}
