<?php

namespace App\Services\Auth;

use App\Models\OtpVerification;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OtpService
{
    protected int $otpExpiryMinutes = 5;
    protected int $maxAttempts = 3;
    protected int $resendCooldownSeconds = 60;

    /**
     * Normalize country code into "+<digits>" format (defaults to +91).
     */
    public function normalizeCountryCode(?string $countryCode): string
    {
        $digits = ltrim(preg_replace('/[^0-9]/', '', (string) $countryCode), '0');

        return $digits !== '' ? '+' . $digits : '+91';
    }

    /**
     * Normalize mobile number by stripping formatting and redundant leading zeros / country prefixes.
     */
    public function normalizePhone(string $phone, string $countryCode = '+91'): string
    {
        $digits = ltrim(preg_replace('/[^0-9]/', '', $phone), '0');
        $countryDigits = ltrim($countryCode, '+');

        if ($countryDigits !== '' && strlen($digits) > 10 && str_starts_with($digits, $countryDigits)) {
            $stripped = substr($digits, strlen($countryDigits));
            if (strlen($stripped) >= 7) {
                $digits = ltrim($stripped, '0');
            }
        }

        if (strlen($digits) < 7 || strlen($digits) > 15) {
            throw new Exception("Please enter a valid mobile number.");
        }

        return $digits;
    }

    /**
     * Generate and dispatch a secure OTP for mobile number
     */
    public function sendOtp(string $phone, string $countryCode = '+91'): array
    {
        $countryCode = $this->normalizeCountryCode($countryCode);
        $cleanPhone = $this->normalizePhone($phone, $countryCode);
        $ip = request()->ip();

        // 1. Check rate limit per normalized phone across country code variants (max 5 requests per 10 mins)
        $recentCount = OtpVerification::where('phone', $cleanPhone)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->count();

        if ($recentCount >= 5) {
            throw new Exception("Too many OTP requests. Please wait 10 minutes before trying again.");
        }

        // Check if recent active OTP exists within resend cooldown (60 seconds),
        // unless the user already exhausted all verification attempts on it.
        $latest = OtpVerification::where('phone', $cleanPhone)
            ->where('phone_country_code', $countryCode)
            ->where('is_verified', false)
            ->latest('id')
            ->first();

        // Cooldown applies to active unexpired requests unless all verification attempts are genuinely exhausted
        if ($latest && ! $latest->isExpired() && $latest->attempts < $this->maxAttempts) {
            $elapsed = $latest->created_at->diffInSeconds(now());
            if ($elapsed < $this->resendCooldownSeconds) {
                $waitSeconds = (int) ceil($this->resendCooldownSeconds - $elapsed);
                throw new Exception("Please wait {$waitSeconds} seconds before requesting a new OTP.");
            }
        }

        // Invalidate any prior unverified OTPs so only the latest OTP remains valid
        OtpVerification::where('phone', $cleanPhone)
            ->where('phone_country_code', $countryCode)
            ->where('is_verified', false)
            ->where('expires_at', '>', now())
            ->update(['expires_at' => now()->subSecond()]);

        // 2. Generate random cryptographically secure 6-digit OTP
        $plainOtp = (string) random_int(100000, 999999);

        // F-08 FIX: Static/master test OTP override permanently removed.
        // All environments must receive a real random OTP.

        // 3. Hash OTP before saving to database (never store plaintext)
        $otpHash = Hash::make($plainOtp);

        OtpVerification::create([
            'phone' => $cleanPhone,
            'phone_country_code' => $countryCode,
            'otp_hash' => $otpHash,
            'attempts' => 0,
            'is_verified' => false,
            'ip_address' => $ip,
            'expires_at' => now()->addMinutes($this->otpExpiryMinutes),
        ]);

        // 4. Dispatch SMS
        $this->dispatchSms($cleanPhone, $countryCode, $plainOtp);

        return [
            'success' => true,
            'message' => 'OTP sent successfully',
            'expires_in_seconds' => $this->otpExpiryMinutes * 60,
            'resend_in_seconds' => $this->resendCooldownSeconds,
            // F-08 FIX: debug_otp field permanently removed — OTP never returned in API response.
        ];
    }

    /**
     * Verify submitted OTP against hashed record (or configured master OTP)
     */
    public function verifyOtp(string $phone, string $countryCode, string $submittedOtp): array
    {
        $countryCode = $this->normalizeCountryCode($countryCode);
        $cleanPhone = $this->normalizePhone($phone, $countryCode);
        $submittedOtp = trim($submittedOtp);

        $outcome = \Illuminate\Support\Facades\DB::transaction(function () use ($cleanPhone, $countryCode, $submittedOtp) {
            $row = OtpVerification::where('phone', $cleanPhone)
                ->where('phone_country_code', $countryCode)
                ->where('is_verified', false)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $row) {
                return ['status' => 'error', 'message' => 'No active OTP request found for this mobile number.'];
            }

            if ($row->isExpired()) {
                return ['status' => 'error', 'message' => 'OTP has expired. Please request a new one.'];
            }

            if ($row->attempts >= $this->maxAttempts) {
                return ['status' => 'error', 'message' => 'Maximum verification attempts exceeded. Please request a new OTP.'];
            }

            $matchesHash = Hash::check($submittedOtp, $row->otp_hash);
            // F-08 FIX: master OTP bypass permanently removed — only real hash check allowed.

            if (! $matchesHash) {
                $row->increment('attempts');
                $remaining = max(0, $this->maxAttempts - $row->attempts);
                $msg = $remaining === 0
                    ? 'Maximum verification attempts exceeded. Please request a new OTP.'
                    : "Invalid OTP. {$remaining} attempts remaining.";
                return ['status' => 'error', 'message' => $msg];
            }

            // Atomically consume single-use OTP inside row lock so parallel requests cannot replay it
            $row->update(['is_verified' => true]);
            return ['status' => 'ok', 'record' => $row];
        });

        if ($outcome['status'] !== 'ok') {
            throw new Exception($outcome['message']);
        }

        // Block staff/admin portal accounts from bypassing password login via phone OTP
        $existingUser = User::where('phone', $cleanPhone)
            ->where('phone_country_code', $countryCode)
            ->first();

        if ($existingUser && $existingUser->isStaff()) {
            throw new Exception('Administrative accounts must sign in using credentials on the Admin Portal.');
        }

        // Find or create User atomically (protects concurrent first-time signups)
        $user = $existingUser ?? User::firstOrCreate(
            ['phone' => $cleanPhone, 'phone_country_code' => $countryCode],
            [
                'name' => 'Devotee ' . substr($cleanPhone, -4),
                'language_preference' => 'en',
                'country' => 'IN',
                'role' => 'user',
                'is_active' => true,
            ]
        );

        if (!$user->is_active) {
            throw new Exception("This account has been deactivated. Please contact support.");
        }

        $token = $user->createToken('mobile_app_auth')->plainTextToken;
        $trialEligible = app(\App\Services\Subscription\EntitlementService::class)->isEligibleForIntroTrial($user);

        return [
            'success' => true,
            'message' => 'OTP verified successfully',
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
            'is_new_user' => $user->wasRecentlyCreated,
        ];
    }

    /**
     * Dispatch SMS through configured SMS provider / DLT route
     */
    protected function dispatchSms(string $phone, string $countryCode, string $otp): void
    {
        $mode = strtolower(trim((string) (\App\Models\AppSetting::get('sms_gateway_mode') ?: (config('services.sms.provider', 'local') === 'local' ? 'sandbox' : 'live'))));
        $provider = strtolower(trim((string) (\App\Models\AppSetting::get('sms_gateway_provider') ?: config('services.sms.provider', 'local'))));
        $maskedPhone = str_repeat('*', max(0, strlen($phone) - 4)) . substr($phone, -4);

        Log::info("Dispatching OTP via [{$provider}/{$mode}] to [{$countryCode}{$maskedPhone}]");

        if ($mode === 'live' && $provider === 'fast2sms') {
            $apiKey = trim((string) (\App\Models\AppSetting::get('fast2sms_api_key') ?: config('services.sms.fast2sms_key', '')));
            $dltTemplateId = trim((string) (\App\Models\AppSetting::get('fast2sms_dlt_template_id') ?: config('services.sms.fast2sms_template_id', '')));
            $senderId = trim((string) (\App\Models\AppSetting::get('fast2sms_sender_id') ?: config('services.sms.fast2sms_sender_id', 'BRDBBA')));

            // F-10 FIX: Reject dispatch in live mode if DLT template is not configured.
            // TRAI mandates all commercial SMS in India use a registered DLT template.
            if ($apiKey === '') {
                Log::error('Fast2SMS OTP: API key not configured for live mode.');
                throw new Exception('SMS gateway is not configured. Please contact support.');
            }
            if ($dltTemplateId === '') {
                Log::error('Fast2SMS OTP: DLT template ID not configured — cannot send TRAI-compliant OTP.');
                throw new Exception('SMS OTP service is temporarily unavailable. Please try again later or contact support.');
            }

            if ($apiKey !== '') {
                try {
                    $payload = [
                        'route' => 'dlt',
                        'sender_id' => $senderId ?: 'BRDBBA',
                        'message' => $dltTemplateId,
                        'variables_values' => $otp,
                        'flash' => 0,
                        'numbers' => $phone,
                    ];

                    $resp = \Illuminate\Support\Facades\Http::withHeaders(['authorization' => $apiKey])
                        ->timeout(8)
                        ->post('https://www.fast2sms.com/dev/bulkV2', $payload);

                    if (! $resp->successful()) {
                        Log::warning('Fast2SMS OTP non-200 response', ['status' => $resp->status()]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Fast2SMS OTP dispatch failed: ' . $e->getMessage());
                }
            }
        }
    }
}
