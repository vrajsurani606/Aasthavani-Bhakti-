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
        $digits = preg_replace('/[^0-9]/', '', (string) $countryCode);

        return $digits !== '' ? '+' . $digits : '+91';
    }

    /**
     * Normalize mobile number by stripping formatting and redundant country/trunk prefixes.
     */
    public function normalizePhone(string $phone, string $countryCode = '+91'): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        $countryDigits = ltrim($countryCode, '+');

        if ($countryDigits !== '' && strlen($digits) > 10 && str_starts_with($digits, $countryDigits)) {
            $stripped = substr($digits, strlen($countryDigits));
            if (strlen($stripped) >= 7) {
                $digits = $stripped;
            }
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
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

        // 1. Check rate limit: max 5 requests in the last 10 minutes for this phone
        $recentCount = OtpVerification::where('phone', $cleanPhone)
            ->where('phone_country_code', $countryCode)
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

        if ($latest && !$latest->isExpired() && $latest->attempts < $this->maxAttempts) {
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

        // In local SMS provider mode, use configured test OTP if provided
        $smsProvider = (string) config('services.sms.provider', 'local');
        $testOtp = (string) config('services.sms.test_otp', '');
        if ($smsProvider === 'local' && $testOtp !== '') {
            $plainOtp = $testOtp;
        }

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
            // In local environment, provide debug info for testing without real SMS
            'debug_otp' => app()->environment('local') ? $plainOtp : null,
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

        $record = OtpVerification::where('phone', $cleanPhone)
            ->where('phone_country_code', $countryCode)
            ->where('is_verified', false)
            ->latest('id')
            ->first();

        if (!$record) {
            throw new Exception("No active OTP request found for this mobile number.");
        }

        if ($record->isExpired()) {
            throw new Exception("OTP has expired. Please request a new one.");
        }

        if ($record->attempts >= $this->maxAttempts) {
            throw new Exception("Maximum verification attempts exceeded. Please request a new OTP.");
        }

        // Increment attempt before checking to prevent race-condition brute force
        $record->increment('attempts');

        $matchesHash = Hash::check($submittedOtp, $record->otp_hash);
        $masterEnabled = (bool) config('services.sms.master_otp_enabled', false);
        $masterOtp = (string) config('services.sms.test_otp', '');
        $matchesMaster = $masterEnabled && $masterOtp !== '' && hash_equals($masterOtp, $submittedOtp);

        if (!$matchesHash && !$matchesMaster) {
            $remaining = max(0, $this->maxAttempts - $record->attempts);
            if ($remaining === 0) {
                throw new Exception("Maximum verification attempts exceeded. Please request a new OTP.");
            }
            throw new Exception("Invalid OTP. {$remaining} attempts remaining.");
        }

        // Mark verified
        $record->update(['is_verified' => true]);

        // Find or create User
        $user = User::firstOrCreate(
            ['phone' => $cleanPhone, 'phone_country_code' => $countryCode],
            [
                'name' => 'Devotee ' . substr($cleanPhone, -4),
                'language_preference' => 'hi',
                'country' => 'IN',
                'role' => 'user',
                'is_active' => true,
            ]
        );

        if (!$user->is_active) {
            throw new Exception("This account has been deactivated. Please contact support.");
        }

        // Generate Sanctum Access Token
        $token = $user->createToken('mobile_app_auth')->plainTextToken;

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
            ],
            'is_new_user' => $user->wasRecentlyCreated,
        ];
    }

    /**
     * Dispatch SMS through configured SMS provider
     */
    protected function dispatchSms(string $phone, string $countryCode, string $otp): void
    {
        $provider = (string) config('services.sms.provider', 'local');

        Log::info("Dispatching OTP [{$otp}] via [{$provider}] to [{$countryCode}{$phone}]");

        switch ($provider) {
            case 'fast2sms':
                // Fast2SMS API integration
                break;
            case 'twilio':
                // Twilio SMS API integration
                break;
            case 'local':
            default:
                // Logged for testing / development
                break;
        }
    }
}
