<?php

namespace Tests\Traits;

use App\Models\OtpVerification;
use Illuminate\Support\Facades\Hash;

/**
 * Test helper: insert a real OTP record with a known plain-text OTP.
 * This replaces the removed master-OTP bypass (audit finding F-08).
 * Tests must call sendAndGetOtp() to get the OTP, then pass it to verify-otp.
 */
trait CreatesOtp
{
    /**
     * Seed an active, unexpired OTP record for the given phone number.
     * Returns the plain-text OTP to pass to the verify-otp endpoint.
     */
    protected function seedOtp(string $phone, string $countryCode = '+91', string $otp = '123456'): string
    {
        // Expire any existing unverified OTPs for this phone so the new one is the latest.
        OtpVerification::where('phone', $phone)
            ->where('phone_country_code', $countryCode)
            ->where('is_verified', false)
            ->update(['expires_at' => now()->subSecond()]);

        OtpVerification::create([
            'phone'              => $phone,
            'phone_country_code' => $countryCode,
            'otp_hash'           => Hash::make($otp),
            'attempts'           => 0,
            'is_verified'        => false,
            'expires_at'         => now()->addMinutes(5),
        ]);

        return $otp;
    }

    /**
     * Call send-otp API and immediately seed a known OTP so the test can verify.
     * The send-otp call exercises throttle/rate-limit logic; the seed overrides
     * whatever random OTP was stored so the test can proceed deterministically.
     */
    protected function sendAndSeedOtp(string $phone, string $countryCode = '+91', string $otp = '123456'): string
    {
        $this->postJson('/api/v1/auth/send-otp', [
            'phone'        => $phone,
            'country_code' => $countryCode,
        ])->assertStatus(200);

        return $this->seedOtp($phone, $countryCode, $otp);
    }
}
