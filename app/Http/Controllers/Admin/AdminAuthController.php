<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\Auth\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && in_array(Auth::user()->role, ['super_admin', 'content_manager', 'support', 'finance'], true)) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email_or_phone' => 'required',
            'password'       => 'required',
        ]);

        // F-09 FIX: Custom per-IP brute-force lockout (5 attempts, 15-minute decay).
        $throttleKey = 'admin-login:' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->with('error', "Too many login attempts. Please try again in {$seconds} seconds.");
        }

        $input     = trim((string) $request->input('email_or_phone'));
        $cleanPhone = preg_replace('/[^0-9]/', '', $input);
        $user = User::where('email', $input)
            ->when($cleanPhone !== '', fn ($q) => $q->orWhere('phone', $cleanPhone))
            ->first();

        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 900); // 15-minute window
            AdminAuditLog::record('admin_login_failed', 'users', $user?->id, [
                'identifier' => $input,
                'ip'         => $request->ip(),
            ], $user?->id);
            return back()->with('error', 'Invalid admin credentials entered.');
        }

        if (!in_array($user->role, ['super_admin', 'content_manager', 'support', 'finance'], true)) {
            RateLimiter::hit($throttleKey, 900);
            AdminAuditLog::record('admin_login_denied_role', 'users', $user->id, ['ip' => $request->ip()], $user->id);
            return back()->with('error', 'Access denied. You do not have administrative privileges.');
        }

        if (!$user->is_active) {
            RateLimiter::hit($throttleKey, 900);
            AdminAuditLog::record('admin_login_denied_inactive', 'users', $user->id, ['ip' => $request->ip()], $user->id);
            return back()->with('error', 'Your administrative account has been deactivated.');
        }

        // Successful password check — clear rate limiter
        RateLimiter::clear($throttleKey);

        // If 2FA is enabled on this admin account, require TOTP / Recovery verification first
        if ($user->two_factor_enabled && filled($user->two_factor_secret)) {
            $request->session()->put([
                'admin_2fa_user_id'    => $user->id,
                'admin_2fa_remember'   => $request->boolean('remember'),
                'admin_2fa_expires_at' => now()->addMinutes(10)->timestamp,
            ]);

            return redirect()->route('admin.two_factor');
        }

        Auth::login($user, $request->boolean('remember'));
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        AdminAuditLog::record('admin_login', 'users', $user->id, ['ip' => $request->ip()], $user->id);

        return redirect()->route('admin.dashboard')->with('success', 'Welcome back, ' . $user->name);
    }

    public function showTwoFactor(Request $request)
    {
        $pendingId = (int) $request->session()->get('admin_2fa_user_id', 0);
        $expiresAt = (int) $request->session()->get('admin_2fa_expires_at', 0);

        if ($pendingId <= 0 || $expiresAt < now()->timestamp) {
            $request->session()->forget(['admin_2fa_user_id', 'admin_2fa_remember', 'admin_2fa_expires_at']);
            return redirect()->route('admin.login')->with('error', '2FA session expired. Please sign in again.');
        }

        $user = User::find($pendingId);
        if (!$user || !$user->is_active) {
            $request->session()->forget(['admin_2fa_user_id', 'admin_2fa_remember', 'admin_2fa_expires_at']);
            return redirect()->route('admin.login')->with('error', 'Invalid admin session.');
        }

        return view('admin.two_factor', [
            'maskedEmail' => $user->email ?: ('+' . ($user->phone_country_code ?: '91') . ' ' . $user->phone),
        ]);
    }

    public function verifyTwoFactor(Request $request, TotpService $totp)
    {
        $request->validate([
            'code' => 'required|string|max:24',
        ]);

        $pendingId = (int) $request->session()->get('admin_2fa_user_id', 0);
        $expiresAt = (int) $request->session()->get('admin_2fa_expires_at', 0);
        $remember  = (bool) $request->session()->get('admin_2fa_remember', false);

        if ($pendingId <= 0 || $expiresAt < now()->timestamp) {
            $request->session()->forget(['admin_2fa_user_id', 'admin_2fa_remember', 'admin_2fa_expires_at']);
            return redirect()->route('admin.login')->with('error', '2FA session expired. Please sign in again.');
        }

        $throttleKey = 'admin-2fa:' . $pendingId . ':' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->with('error', "Too many 2FA attempts. Please wait {$seconds} seconds.");
        }

        $user = User::find($pendingId);
        if (!$user || !$user->is_active || !$user->two_factor_enabled || !filled($user->two_factor_secret)) {
            $request->session()->forget(['admin_2fa_user_id', 'admin_2fa_remember', 'admin_2fa_expires_at']);
            return redirect()->route('admin.login')->with('error', '2FA is not active for this account.');
        }

        $code = trim((string) $request->input('code'));
        $verified = $totp->verifyCode((string) $user->two_factor_secret, $code);
        $usedRecovery = false;

        if (!$verified) {
            $recoveryCodes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
            $normalized = strtoupper($code);
            $idx = array_search($normalized, $recoveryCodes, true);
            if ($idx !== false) {
                unset($recoveryCodes[$idx]);
                $user->two_factor_recovery_codes = array_values($recoveryCodes);
                $user->save();
                $verified = true;
                $usedRecovery = true;
            }
        }

        if (!$verified) {
            RateLimiter::hit($throttleKey, 300);
            AdminAuditLog::record('admin_2fa_failed', 'users', $user->id, ['ip' => $request->ip()], $user->id);
            return back()->with('error', 'Invalid 6-digit authenticator or recovery code.');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->forget(['admin_2fa_user_id', 'admin_2fa_remember', 'admin_2fa_expires_at']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        AdminAuditLog::record('admin_login_2fa', 'users', $user->id, [
            'ip' => $request->ip(),
            'used_recovery_code' => $usedRecovery,
        ], $user->id);

        return redirect()->route('admin.dashboard')->with('success', 'Welcome back, ' . $user->name);
    }

    public function securitySettings(Request $request, TotpService $totp)
    {
        $user = Auth::user();
        $pendingSecret = null;
        $otpAuthUri = null;

        if (!$user->two_factor_enabled) {
            $pendingSecret = $request->session()->get('admin_2fa_pending_secret');
            if (!$pendingSecret) {
                $pendingSecret = $totp->generateSecret();
                $request->session()->put('admin_2fa_pending_secret', $pendingSecret);
            }
            $label = $user->email ?: ($user->phone ?: 'admin');
            $otpAuthUri = $totp->getOtpAuthUri('Aasthavani Admin', $label, $pendingSecret);
        }

        return view('admin.security', [
            'user'          => $user,
            'pendingSecret' => $pendingSecret,
            'otpAuthUri'    => $otpAuthUri,
            'recoveryCodes' => $request->session()->get('admin_2fa_fresh_recovery_codes'),
        ]);
    }

    public function enableTwoFactor(Request $request, TotpService $totp)
    {
        $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $user = Auth::user();
        $pendingSecret = (string) $request->session()->get('admin_2fa_pending_secret', '');
        if ($pendingSecret === '') {
            return back()->with('error', 'Setup session expired. Please refresh the page and scan again.');
        }

        if (!$totp->verifyCode($pendingSecret, (string) $request->input('code'))) {
            return back()->with('error', 'Invalid 6-digit verification code. Make sure your device clock is synced.');
        }

        $recoveryCodes = $totp->generateRecoveryCodes(8);

        $user->update([
            'two_factor_enabled'        => true,
            'two_factor_secret'         => $pendingSecret,
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at'   => now(),
        ]);

        $request->session()->forget('admin_2fa_pending_secret');
        $request->session()->flash('admin_2fa_fresh_recovery_codes', $recoveryCodes);

        AdminAuditLog::record('enable_admin_2fa', 'users', $user->id);

        return redirect()->route('admin.security')->with('success', 'Two-Factor Authentication (2FA) enabled! Save your recovery codes below.');
    }

    public function disableTwoFactor(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
        ]);

        $user = Auth::user();
        if (!Hash::check((string) $request->input('current_password'), $user->password)) {
            return back()->with('error', 'Current password is incorrect.');
        }

        $user->update([
            'two_factor_enabled'        => false,
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
        ]);

        AdminAuditLog::record('disable_admin_2fa', 'users', $user->id);

        return redirect()->route('admin.security')->with('success', 'Two-Factor Authentication (2FA) disabled.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AdminAuditLog::record('admin_logout', 'users', Auth::id());
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Logged out successfully.');
    }
}
