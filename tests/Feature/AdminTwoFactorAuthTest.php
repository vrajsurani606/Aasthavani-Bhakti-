<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\TotpService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTwoFactorAuthTest extends TestCase
{
    use DatabaseTransactions;

    public function test_root_redirects_to_admin_login_and_client_frontend_routes_are_removed(): void
    {
        $this->get('/')->assertRedirect(route('admin.login'));

        foreach (['/explore', '/bhajans', '/aartis', '/live', '/videos', '/artists', '/albums', '/playlists', '/library', '/plans-pricing', '/profile'] as $removed) {
            $this->get($removed)->assertStatus(404);
        }

        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_enable_verify_and_disable_totp_2fa_with_recovery_code(): void
    {
        $totp = app(TotpService::class);
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'email' => '2fa-admin@aasthavani.test',
            'password' => Hash::make('Admin@123'),
            'is_active' => true,
            'two_factor_enabled' => false,
        ]);

        // 1. Open 2FA Security page to initialize pending secret
        $this->actingAs($admin)->get('/admin/security')
            ->assertStatus(200)
            ->assertSee('Two-Factor Authentication');

        $pendingSecret = session('admin_2fa_pending_secret');
        $this->assertNotEmpty($pendingSecret);

        // 2. Reject invalid 6-digit code
        $this->actingAs($admin)->post('/admin/security/2fa/enable', [
            'code' => '000000',
        ])->assertSessionHas('error');

        $admin->refresh();
        $this->assertFalse($admin->two_factor_enabled);

        // 3. Enable 2FA with valid TOTP code
        $validCode = $totp->getCodeAtTimeSlice($pendingSecret, (int) floor(time() / 30));
        $this->actingAs($admin)->post('/admin/security/2fa/enable', [
            'code' => $validCode,
        ])->assertRedirect('/admin/security');

        $admin->refresh();
        $this->assertTrue($admin->two_factor_enabled);
        $this->assertNotEmpty($admin->two_factor_secret);
        $this->assertCount(8, $admin->two_factor_recovery_codes);

        // Logout first
        $this->actingAs($admin)->post('/admin/logout')->assertRedirect('/admin/login');

        // 4. Password login redirects to /admin/2fa challenge (not logged in yet)
        $this->post('/admin/login', [
            'email_or_phone' => '2fa-admin@aasthavani.test',
            'password' => 'Admin@123',
        ])->assertRedirect('/admin/2fa');
        $this->assertGuest();

        // 5. Wrong 2FA code fails
        $this->post('/admin/2fa', ['code' => '999999'])->assertSessionHas('error');
        $this->assertGuest();

        // 6. Valid TOTP code completes login
        $loginCode = $totp->getCodeAtTimeSlice((string) $admin->two_factor_secret, (int) floor(time() / 30));
        $this->post('/admin/2fa', ['code' => $loginCode])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);

        // 7. Recovery code works once and is consumed
        $recovery = $admin->two_factor_recovery_codes[0];
        $this->post('/admin/logout');
        $this->post('/admin/login', [
            'email_or_phone' => '2fa-admin@aasthavani.test',
            'password' => 'Admin@123',
        ])->assertRedirect('/admin/2fa');

        $this->post('/admin/2fa', ['code' => $recovery])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);

        $admin->refresh();
        $this->assertCount(7, $admin->two_factor_recovery_codes);

        // 8. Disable 2FA requires valid current password
        $this->post('/admin/security/2fa/disable', ['current_password' => 'WrongPass'])
            ->assertSessionHas('error');
        $this->post('/admin/security/2fa/disable', ['current_password' => 'Admin@123'])
            ->assertRedirect('/admin/security');

        $admin->refresh();
        $this->assertFalse($admin->two_factor_enabled);
        $this->assertNull($admin->two_factor_secret);
    }
}
