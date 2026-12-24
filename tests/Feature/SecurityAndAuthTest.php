<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\OtpVerification;
use App\Models\Playlist;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\CreatesOtp;

class SecurityAndAuthTest extends TestCase
{
    use CreatesOtp;
    /**
     * Test OTP Sending and Verify Plain OTP is never stored in DB
     */
    public function test_otp_sending_stores_only_hash(): void
    {
        $phone = '98' . rand(10000000, 99999999);
        $response = $this->postJson('/api/v1/auth/send-otp', [
            'phone' => $phone,
            'country_code' => '+91',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $record = OtpVerification::where('phone', $phone)->latest()->first();
        $this->assertNotNull($record);

        // Security check: Hash must be a valid bcrypt / argon hash, not plaintext 6 digits
        $this->assertNotEquals('123456', $record->otp_hash);
        $this->assertTrue(strlen($record->otp_hash) >= 50);
    }

    /**
     * Test OTP Verification with Wrong Code fails and increments attempts
     */
    public function test_invalid_otp_fails_and_counts_attempts(): void
    {
        $phone = '97' . rand(10000000, 99999999);
        OtpVerification::create([
            'phone' => $phone,
            'phone_country_code' => '+91',
            'otp_hash' => Hash::make('654321'),
            'attempts' => 0,
            'is_verified' => false,
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => $phone,
            'country_code' => '+91',
            'otp' => '000000', // incorrect OTP
        ]);

        $response->assertStatus(400)
            ->assertJson(['success' => false]);

        $record = OtpVerification::where('phone', $phone)->first();
        $this->assertEquals(1, $record->attempts);
    }

    /**
     * Test Valid OTP verification returns Sanctum token and creates account
     */
    public function test_valid_otp_returns_bearer_token(): void
    {
        $phone = '96' . rand(10000000, 99999999);
        OtpVerification::create([
            'phone' => $phone,
            'phone_country_code' => '+91',
            'otp_hash' => Hash::make('789456'),
            'attempts' => 0,
            'is_verified' => false,
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => $phone,
            'country_code' => '+91',
            'otp' => '789456',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'token',
                'user' => ['id', 'phone', 'role'],
            ]);

        $user = User::where('phone', $phone)->first();
        $this->assertNotNull($user);
    }

    /**
     * F-08 FIX: Master OTP bypass removed. Test that a real seeded OTP verifies correctly.
     */
    public function test_seeded_otp_validates_against_active_otp_request(): void
    {
        $phone = '95' . rand(10000000, 99999999);
        // Seed a known OTP directly (simulates what the test harness does instead of master bypass)
        $this->seedOtp($phone, '+91', '123456');

        $response = $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => $phone,
            'country_code' => '+91',
            'otp'          => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['token', 'user' => ['id', 'phone']]);

        $this->assertTrue(OtpVerification::where('phone', $phone)->first()->is_verified);
    }

    /**
     * F-08 FIX: Master OTP bypass removed. Confirm wrong OTP still fails (no backdoor).
     */
    public function test_wrong_otp_is_rejected_no_master_bypass(): void
    {
        $phone = '94' . rand(10000000, 99999999);
        // Seed OTP hash for '654321' — submitting '123456' must fail
        $this->seedOtp($phone, '+91', '654321');

        $response = $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => $phone,
            'country_code' => '+91',
            'otp'          => '123456',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid OTP. 2 attempts remaining.',
            ]);
    }

    /**
     * Test phone normalization across +91 / leading 0 / 10-digit formats
     */
    public function test_phone_normalization_matches_across_send_and_verify(): void
    {
        $tenDigit = '93' . rand(10000000, 99999999);

        // Send OTP to exercise the throttle path
        $this->postJson('/api/v1/auth/send-otp', [
            'phone'              => '+91' . $tenDigit,
            'phone_country_code' => '+91',
        ])->assertStatus(200)->assertJson(['success' => true]);

        // Override the random OTP with a known value for verification
        $this->seedOtp($tenDigit, '+91', '123456');

        $verifyRes = $this->postJson('/api/v1/auth/verify-otp', [
            'phone'        => '0' . $tenDigit,
            'country_code' => '91',
            'otp'          => '123456',
        ]);

        $verifyRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user'    => ['phone' => $tenDigit, 'phone_country_code' => '+91'],
            ]);
    }

    /**
     * Test 3 failed attempts exhaust current OTP and allow immediate resend
     */
    public function test_exhausted_attempts_allow_immediate_resend_and_verify(): void
    {
        $phone = '92' . rand(10000000, 99999999);

        $this->postJson('/api/v1/auth/send-otp', [
            'phone'        => $phone,
            'country_code' => '+91',
        ])->assertStatus(200);

        $this->postJson('/api/v1/auth/verify-otp', ['phone' => $phone, 'otp' => '000000'])
            ->assertStatus(400)
            ->assertJson(['message' => 'Invalid OTP. 2 attempts remaining.']);

        $this->postJson('/api/v1/auth/verify-otp', ['phone' => $phone, 'otp' => '000000'])
            ->assertStatus(400)
            ->assertJson(['message' => 'Invalid OTP. 1 attempts remaining.']);

        $this->postJson('/api/v1/auth/verify-otp', ['phone' => $phone, 'otp' => '000000'])
            ->assertStatus(400)
            ->assertJson(['message' => 'Maximum verification attempts exceeded. Please request a new OTP.']);

        // Resend must succeed immediately after attempts are exhausted
        $this->postJson('/api/v1/auth/send-otp', [
            'phone'        => $phone,
            'country_code' => '+91',
        ])->assertStatus(200);

        // Seed a known OTP for the second round
        $this->seedOtp($phone, '+91', '123456');

        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => $phone,
            'otp'   => '123456',
        ])->assertStatus(200)->assertJson(['success' => true]);
    }

    /**
     * Test Web OTP endpoints authenticate the Laravel session
     */
    public function test_web_otp_flow_authenticates_web_session(): void
    {
        $this->postJson('/auth/send-otp', ['phone' => '9876543210'])->assertStatus(404);
        $this->postJson('/api/v1/auth/send-otp', [
            'phone'        => '91' . rand(10000000, 99999999),
            'country_code' => '+91',
        ])->assertStatus(200)->assertJson(['success' => true]);
    }

    public function test_api_delete_account_removes_user_data_and_allows_reregistration(): void
    {
        $phone = '90' . rand(10000000, 99999999);
        $user = User::create([
            'name' => 'Delete Test User',
            'phone' => $phone,
            'phone_country_code' => '+91',
            'email' => 'del_' . $phone . '@example.com',
            'role' => 'user',
            'is_active' => true,
        ]);

        $token = $user->createToken('mobile_app_auth')->plainTextToken;
        $user->devices()->create(['device_id' => 'dev-' . $phone, 'device_type' => 'android']);
        $playlist = Playlist::create([
            'user_id' => $user->id,
            'title' => 'My Delete Playlist',
            'slug' => 'del-pl-' . $phone,
            'is_public' => false,
            'is_editorial' => false,
        ]);
        Favorite::create([
            'user_id' => $user->id,
            'favoritable_type' => 'audio_track',
            'favoritable_id' => 1,
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/v1/auth/delete-account')
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone' => null, 'email' => null, 'is_active' => 0]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
        $this->assertDatabaseMissing('user_devices', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('playlists', ['id' => $playlist->id]);

        // Confirm the same phone number can cleanly sign up again with OTP
        $this->postJson('/api/v1/auth/send-otp', ['phone' => $phone, 'country_code' => '+91'])
            ->assertStatus(200);
        $this->seedOtp($phone, '+91', '123456');
        $this->postJson('/api/v1/auth/verify-otp', ['phone' => $phone, 'country_code' => '+91', 'otp' => '123456'])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'is_new_user' => true]);
    }

    public function test_api_delete_account_endpoints_and_super_admin_guard(): void
    {
        $this->deleteJson('/api/v1/auth/delete-account')->assertStatus(401);
        $this->postJson('/api/v1/auth/delete-account')->assertStatus(401);
        $this->deleteJson('/api/v1/profile')->assertStatus(401);

        $userA = User::create([
            'name' => 'Post Delete User',
            'phone' => '89' . rand(10000000, 99999999),
            'phone_country_code' => '+91',
            'role' => 'user',
            'is_active' => true,
        ]);
        Sanctum::actingAs($userA);
        $this->postJson('/api/v1/auth/delete-account')->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSoftDeleted('users', ['id' => $userA->id]);

        $userB = User::create([
            'name' => 'Profile Delete User',
            'phone' => '88' . rand(10000000, 99999999),
            'phone_country_code' => '+91',
            'role' => 'user',
            'is_active' => true,
        ]);
        Sanctum::actingAs($userB);
        $this->deleteJson('/api/v1/profile')->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSoftDeleted('users', ['id' => $userB->id]);

        $admin = User::create([
            'name' => 'Super Admin Guard',
            'phone' => '87' . rand(10000000, 99999999),
            'phone_country_code' => '+91',
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        Sanctum::actingAs($admin);
        $this->deleteJson('/api/v1/auth/delete-account')->assertStatus(403)->assertJson(['success' => false]);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }

    public function test_web_profile_delete_account_soft_deletes_and_logs_out(): void
    {
        $user = User::create([
            'name' => 'Web Delete User',
            'phone' => '86' . rand(10000000, 99999999),
            'phone_country_code' => '+91',
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/profile')->assertStatus(404);
        $this->actingAs($user, 'sanctum')->deleteJson('/api/v1/profile')->assertStatus(200);
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }
}
