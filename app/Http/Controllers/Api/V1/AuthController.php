<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AccountDeletionService;
use App\Services\Auth\OtpService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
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

            // If device information provided, register/update device
            if ($request->filled('device_id')) {
                $user = User::find($result['user']['id']);
                if ($user) {
                    $user->devices()->updateOrCreate(
                        ['device_id' => $request->input('device_id')],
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
     * Logout from current device (revoke current token)
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully from this device',
        ]);
    }

    /**
     * Logout from all devices (revoke all tokens)
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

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
