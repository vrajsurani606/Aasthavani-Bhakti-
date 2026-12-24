@extends('layouts.admin')

@section('title', '2FA Security — Aasthavani Admin')
@section('header_title', 'Two-Factor Authentication (2FA)')

@section('content')
<div class="glass-card" style="max-width: 820px;">
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 class="page-title-lg">Admin Two-Factor Authentication</h3>
                <span class="status-pill {{ $user->two_factor_enabled ? 'status-active' : 'status-warning' }}">
                    {{ $user->two_factor_enabled ? 'Enabled' : 'Not Enabled' }}
                </span>
            </div>
            <p class="page-subtitle">
                Protect your Aasthavani Control Center account with Google Authenticator, Microsoft Authenticator, or Authy (TOTP 6-digit codes).
            </p>
        </div>
    </div>

    @if(!empty($recoveryCodes))
        <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 12px; padding: 1.15rem; margin-bottom: 1.5rem;">
            <strong style="color: #92400E; display: block; margin-bottom: 0.4rem;">
                <i class="fa-solid fa-key"></i> Save Your One-Time Recovery Codes
            </strong>
            <p style="font-size: 0.82rem; color: #78350F; margin-bottom: 0.75rem;">
                Store these codes in a safe place. Each code can be used once if you lose access to your authenticator device.
            </p>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 0.5rem;">
                @foreach($recoveryCodes as $rc)
                    <code style="background: #FFFFFF; border: 1px solid #FDE68A; padding: 0.45rem 0.65rem; border-radius: 8px; text-align: center; font-weight: 700; color: #0F172A;">{{ $rc }}</code>
                @endforeach
            </div>
        </div>
    @endif

    @if($user->two_factor_enabled)
        <div style="display: grid; gap: 1.25rem;">
            <div style="padding: 1.15rem; border-radius: 12px; background: var(--bg-subtle); border: 1px solid var(--border-subtle);">
                <div style="font-weight: 700; color: var(--text-heading); margin-bottom: 0.25rem;">
                    <i class="fa-solid fa-circle-check" style="color: #10B981;"></i> Two-Factor Authentication is Active
                </div>
                <div style="font-size: 0.83rem; color: var(--text-muted);">
                    Confirmed on {{ $user->two_factor_confirmed_at?->format('d M Y, h:i A') ?? '—' }} &middot;
                    Remaining recovery codes: <strong>{{ is_array($user->two_factor_recovery_codes) ? count($user->two_factor_recovery_codes) : 0 }}</strong>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.security.2fa.disable') }}" onsubmit="return confirm('Disable 2FA on your admin account?');" style="max-width: 420px;">
                @csrf
                <div class="admin-form-group">
                    <label class="admin-label">Confirm Current Password to Disable 2FA *</label>
                    <input type="password" name="current_password" required class="admin-control" placeholder="Enter your password">
                </div>
                <button type="submit" class="btn-outline" style="color: #DC2626; border-color: #FCA5A5;">
                    <i class="fa-solid fa-shield-slash"></i> Disable 2FA
                </button>
            </form>
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem; align-items: start;">
            <div style="padding: 1.25rem; border-radius: 14px; background: var(--bg-subtle); border: 1px solid var(--border-subtle); text-align: center;">
                <div style="font-weight: 700; font-size: 0.9rem; color: var(--text-heading); margin-bottom: 0.75rem;">
                    1. Scan QR Code in Authenticator App
                </div>
                <div style="display: inline-block; padding: 0.75rem; background: #FFFFFF; border-radius: 12px; border: 1px solid var(--border-subtle); margin-bottom: 0.85rem;">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($otpAuthUri) }}"
                         alt="2FA QR Code" width="180" height="180" style="display: block;">
                </div>
                <div style="font-size: 0.76rem; color: var(--text-muted); margin-bottom: 0.35rem;">Or enter setup key manually:</div>
                <code style="display: block; background: #FFFFFF; border: 1px solid var(--border-subtle); padding: 0.5rem 0.75rem; border-radius: 8px; font-size: 0.82rem; font-weight: 700; color: var(--text-heading); word-break: break-all;">{{ $pendingSecret }}</code>
            </div>

            <form method="POST" action="{{ route('admin.security.2fa.enable') }}" style="padding: 1.25rem; border-radius: 14px; background: var(--bg-subtle); border: 1px solid var(--border-subtle);">
                @csrf
                <div style="font-weight: 700; font-size: 0.9rem; color: var(--text-heading); margin-bottom: 0.75rem;">
                    2. Enter 6-Digit Code to Activate
                </div>
                <p style="font-size: 0.82rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1rem;">
                    After scanning the QR code, type the 6-digit code shown in your Authenticator app to activate 2FA on your account.
                </p>
                <div class="admin-form-group">
                    <label class="admin-label">6-Digit Verification Code *</label>
                    <input type="text" name="code" required maxlength="6" pattern="\d{6}" class="admin-control" placeholder="123456" style="font-size: 1.1rem; font-weight: 700; letter-spacing: 0.2em; text-align: center;">
                </div>
                <button type="submit" class="btn-gold" style="width: 100%; justify-content: center;">
                    <i class="fa-solid fa-shield-halved"></i> Enable Two-Factor Auth
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
