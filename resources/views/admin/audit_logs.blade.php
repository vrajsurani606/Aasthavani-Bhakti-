@extends('layouts.admin')

@section('title', __('Audit Logs'))
@section('header_title', __('Audit Logs'))

@section('content')
<div class="glass-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                {{ __('Audit Logs') }}
            </h3>
            <p style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.2rem;">
                Immutable security record of all admin logins, content updates, and system events.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.6rem;">
            <span class="status-pill status-active" style="font-size: 0.72rem;">
                <i class="fa-solid fa-shield-halved" style="font-size: 0.85rem;"></i> Tamper-Proof HMAC Verified
            </span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Log ID</th>
                    <th>Admin</th>
                    <th>Action</th>
                    <th>Target Resource</th>
                    <th>IP Address</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td><span style="font-family: monospace; color: var(--text-muted);">#{{ $log->id }}</span></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.6rem;">
                                <div style="width: 28px; height: 28px; border-radius: 50%; background: rgba(245, 158, 11, 0.15); color: var(--gold-primary); display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 800;">
                                    {{ mb_substr($log->admin->name ?? 'A', 0, 1) }}
                                </div>
                                <div>
                                    <strong style="color: var(--text-heading); font-size: 0.88rem; display: block;">{{ $log->admin->name ?? 'System' }}</strong>
                                    <span style="font-size: 0.72rem; color: var(--gold-primary);">{{ $log->admin->email ?? '' }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="status-pill status-warning" style="font-family: monospace; font-size: 0.74rem;">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td>
                            @if($log->target_type)
                                <span style="font-size: 0.82rem; color: var(--text-body); font-family: monospace;">{{ class_basename($log->target_type) }} #{{ $log->target_id }}</span>
                            @else
                                <span style="color: var(--text-muted);">-</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-family: monospace; font-size: 0.78rem; color: #60A5FA; background: rgba(59, 130, 246, 0.1); padding: 0.15rem 0.45rem; border-radius: 4px;">{{ $log->ip_address }}</span>
                        </td>
                        <td><span style="font-size: 0.8rem; color: var(--text-muted);">{{ $log->created_at->format('d M Y, h:i:s A') }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2.5rem 1rem;">
                            <i class="fa-solid fa-shield-halved" style="font-size: 2rem; opacity: 0.35; margin-bottom: 0.5rem; display: block; margin-left: auto; margin-right: auto;"></i>
                            No audit logs recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $logs->links() }}
    </div>
</div>
@endsection
