<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AccountDeletionService;
use App\Services\Auth\OtpService;
use App\Services\Subscription\EntitlementService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class AuthController extends Controller
{
    protected OtpService $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Resolve country code from either `country_code` or `phone_country_code`.
     */
    protected function resolveCountryCode(Request $request): string
    {
        $code = $request->input('country_code') ?? $request->input('phone_country_code');

        return is_string($code) && trim($code) !== '' ? trim($code) : '+91';
    }

    /**
     * Send OTP to user's mobile number
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|min:7|max:20',
            'country_code' => 'nullable|string|max:6',
            'phone_country_code' => 'nullable|string|max:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $phone = $request->input('phone');
            $countryCode = $this->resolveCountryCode($request);

            $result = $this->otpService->sendOtp($phone, $countryCode);

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Verify OTP and return Sanctum Bearer token
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|min:7|max:20',
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
            'country_code' => 'nullable|string|max:6',
            'phone_country_code' => 'nullable|string|max:6',
            'device_id' => 'nullable|string',
            'device_name' => 'nullable|string',
            'device_type' => 'nullable|in:android,ios,web',
        ], [
            'otp.regex' => 'OTP must be a valid 6-digit number.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $phone = $request->input('phone');
            $otp = $request->input('otp');
            $countryCode = $this->resolveCountryCode($request);

            $result = $this->otpService->verifyOtp($phone, $countryCode, $otp);

            // If device information provided, enforce plan max_devices before registering/updating device
            if ($request->filled('device_id')) {
                $user = User::find($result['user']['id']);
                if ($user) {
                    $deviceId = trim((string) $request->input('device_id'));
                    $exists = $user->devices()->where('device_id', $deviceId)->exists();
                    if (! $exists && ! $user->isStaff()) {
                        $sub = app(EntitlementService::class)->getActiveSubscription($user);
                        $maxDevices = max(1, (int) ($sub?->plan?->max_devices ?? 4));
                        if ($user->devices()->count() >= $maxDevices) {
                            $rawToken = (string) ($result['token'] ?? '');
                            if ($rawToken !== '' && str_contains($rawToken, '|')) {
                                $tokenId = (int) explode('|', $rawToken, 2)[0];
                                $user->tokens()->where('id', $tokenId)->delete();
                            }

                            $mgmtToken = Str::random(48);
                            Cache::put('device_mgmt_' . $mgmtToken, $user->id, now()->addMinutes(10));
                            $devices = $user->devices()
                                ->orderByDesc('last_active_at')
                                ->get(['id', 'device_id', 'device_name', 'device_type', 'ip_address', 'last_active_at']);

                            return response()->json([
                                'success' => false,
                                'message' => "Maximum device limit ({$maxDevices}) reached. Please remove an older device.",
                                'error_code' => 'DEVICE_LIMIT_EXCEEDED',
                                'max_devices' => $maxDevices,
                                'device_management_token' => $mgmtToken,
                                'devices' => $devices,
                            ], 403);
                        }
                    }

                    $user->devices()->updateOrCreate(
                        ['device_id' => $deviceId],
                        [
                            'device_name' => $request->input('device_name'),
                            'device_type' => $request->input('device_type', 'android'),
                            'ip_address' => $request->ip(),
                            'last_active_at' => now(),
                        ]
                    );
                }
            }

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Remove an older registered device when login hits DEVICE_LIMIT_EXCEEDED and optionally complete login.
     */
    public function logoutDevice(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'device_management_token' => 'required|string',
            'device_record_id' => 'nullable|integer',
            'logout_all' => 'nullable|boolean',
            'device_id' => 'nullable|string',
            'device_name' => 'nullable|string',
            'device_type' => 'nullable|in:android,ios,web',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $mgmtToken = trim((string) $request->input('device_management_token'));
        $userId = Cache::get('device_mgmt_' . $mgmtToken);
        if (! $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Device management session expired. Please verify OTP again.',
            ], 401);
        }

        $user = User::find($userId);
        if (! $user || ! $user->is_active) {
            return response()->json(['success' => false, 'message' => 'Account unavailable.'], 403);
        }

        if ($request->boolean('logout_all')) {
            $user->devices()->delete();
            $user->tokens()->delete();
            $user->forceFill(['remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } else {
            $recordId = (int) $request->input('device_record_id');
            if (! $recordId) {
                return response()->json(['success' => false, 'message' => 'Please select a device to log out.'], 422);
            }
            $deleted = $user->devices()->where('id', $recordId)->delete();
            if (! $deleted) {
                return response()->json(['success' => false, 'message' => 'Selected device was not found.'], 404);
            }
        }

        Cache::forget('device_mgmt_' . $mgmtToken);

        $sub = app(EntitlementService::class)->getActiveSubscription($user);
        $maxDevices = max(1, (int) ($sub?->plan?->max_devices ?? 4));
        $canCompleteLogin = $request->filled('device_id')
            && ($user->isStaff() || $user->devices()->count() < $maxDevices);

        if ($canCompleteLogin) {
            $newDeviceId = trim((string) $request->input('device_id'));
            $user->devices()->updateOrCreate(
                ['device_id' => $newDeviceId],
                [
                    'device_name' => $request->input('device_name'),
                    'device_type' => $request->input('device_type', 'android'),
                    'ip_address' => $request->ip(),
                    'last_active_at' => now(),
                ]
            );

            $token = $user->createToken('mobile_app_auth')->plainTextToken;
            $trialEligible = app(EntitlementService::class)->isEligibleForIntroTrial($user);

            return response()->json([
                'success' => true,
                'message' => 'Older device logged out and signed in successfully.',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'phone_country_code' => $user->phone_country_code,
                    'email' => $user->email,
                    'gender' => $user->gender,
                    'country' => $user->country,
                    'language_preference' => $user->language_preference,
                    'role' => $user->role,
                    'has_active_subscription' => $user->hasActiveSubscription(),
                    'trial_eligible' => $trialEligible,
                ],
                'devices' => $user->devices()->orderByDesc('last_active_at')->get(['id', 'device_id', 'device_name', 'device_type', 'last_active_at']),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Device logged out successfully.',
            'devices' => $user->devices()->orderByDesc('last_active_at')->get(['id', 'device_id', 'device_name', 'device_type', 'last_active_at']),
        ]);
    }

    /**
     * Logout from current device (revoke current token & web session if present)
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully from this device',
        ]);
    }

    /**
     * Logout from all devices (revoke all tokens, web sessions & remember tokens)
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->forceFill(['remember_token' => null])->save();
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully from all devices',
        ]);
    }

    /**
     * Permanently delete the authenticated user's account and revoke all tokens.
     */
    public function deleteAccount(Request $request, AccountDeletionService $deletionService): JsonResponse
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
