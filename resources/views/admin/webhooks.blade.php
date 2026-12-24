@extends('layouts.admin')

@section('title', 'Webhook Monitor & Simulator — Aasthavani')
@section('header_title', 'Webhook Monitor & Simulator')

@section('content')
@if(app()->environment(['local', 'testing']))
<div class="glass-card" style="margin-bottom: 1.5rem;">
    <h3 style="font-family: var(--font-heading); font-size: 1.15rem; font-weight: 800; color: var(--text-heading); margin-bottom: 0.4rem;">
        <i class="fa-solid fa-bolt" style="color: #34D399;"></i> 1-Click Payment Webhook Simulator
    </h3>
    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
        Directly test Auto-User + Order + VIP Subscription + WhatsApp Template dispatch using the simulator form below.
    </p>

    <form method="POST" action="{{ route('admin.webhooks.simulate') }}" class="admin-form-row" style="align-items: end;">
        @csrf
        <div>
            <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Webhook Event</label>
            <select name="event" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.68rem 1rem; font-size: 0.88rem; outline: none;">
                <option value="subscription.setup.order.completed">subscription.setup.order.completed (Trial Setup)</option>
                <option value="order.completed">order.completed (Quarterly Renewal Order)</option>
                <option value="order.failed">order.failed (Failed Lead CRM)</option>
            </select>
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Customer Mobile</label>
            <input type="text" name="phone" value="" placeholder="Enter 10-digit mobile" required style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.68rem 1rem; font-size: 0.88rem; outline: none;">
        </div>
        <div>
            <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Customer Name</label>
            <input type="text" name="name" value="Simulator Devotee" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.68rem 1rem; font-size: 0.88rem; outline: none;">
        </div>
        <div>
            <button type="submit" class="btn-gold" style="padding: 0.72rem 1.4rem; font-size: 0.86rem;">
                <i class="fa-solid fa-play"></i> Simulate Webhook
            </button>
        </div>
    </form>
</div>
@endif

<div class="glass-card" style="margin-bottom: 1.5rem;">
    <h4 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: var(--text-heading); margin-bottom: 1rem;">
        Incoming Webhooks (`payment_webhooks`)
    </h4>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID / Gateway</th>
                    <th>Event &amp; Status</th>
                    <th>Order / Sub ID</th>
                    <th>Auth</th>
                    <th>Process Note</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                @forelse($webhooks as $wh)
                    <tr>
                        <td>
                            <strong>#{{ $wh->id }}</strong>
                            <span style="font-size: 0.72rem; color: #2563EB; text-transform: uppercase; margin-left: 0.35rem;">{{ $wh->gateway }}</span>
                        </td>
                        <td>
                            <div style="font-size: 0.78rem; font-family: monospace; color: var(--text-heading);">{{ $wh->event ?: '—' }}</div>
                            <div style="font-size: 0.7rem; color: var(--text-muted);">{{ $wh->status ?: '' }}</div>
                        </td>
                        <td>
                            <div style="font-size: 0.76rem; color: var(--gold-primary); font-family: monospace;">{{ $wh->merchant_order_id ?: '—' }}</div>
                            <div style="font-size: 0.7rem; color: var(--text-muted); font-family: monospace;">{{ $wh->merchant_subscription_id ?: '' }}</div>
                        </td>
                        <td>
                            <span class="status-pill {{ $wh->auth_ok ? 'status-active' : 'status-warning' }}" style="font-size: 0.68rem;">
                                {{ $wh->auth_ok ? 'Verified' : 'Failed' }}
                            </span>
                        </td>
                        <td><code style="font-size: 0.74rem; color: var(--text-heading);">{{ $wh->process_note ?: 'handled' }}</code></td>
                        <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $wh->created_at->format('d M Y, h:i A') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No webhook hits recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top: 1rem;">{{ $webhooks->links() }}</div>
</div>

<div class="glass-card">
    <h4 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: var(--text-heading); margin-bottom: 1rem;">
        Notification Dispatch Audit (`notification_logs`)
    </h4>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Channel / Provider</th>
                    <th>Recipient</th>
                    <th>Template</th>
                    <th>Status</th>
                    <th>Sent At</th>
                </tr>
            </thead>
            <tbody>
                @forelse($notifications as $log)
                    <tr>
                        <td>
                            <strong style="text-transform: uppercase; font-size: 0.76rem; color: #059669;">{{ $log->channel }}</strong>
                            <span style="font-size: 0.72rem; color: var(--text-muted);">({{ $log->provider }})</span>
                        </td>
                        <td><code style="font-size: 0.78rem;">{{ $log->recipient }}</code></td>
                        <td><code style="font-size: 0.76rem; color: var(--gold-primary);">{{ $log->template_name ?: '—' }}</code></td>
                        <td><span class="status-pill {{ in_array($log->status, ['sent','logged'], true) ? 'status-active' : 'status-warning' }}" style="font-size: 0.68rem;">{{ ucfirst($log->status) }}</span></td>
                        <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $log->created_at->format('d M Y, h:i A') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No WhatsApp or SMS notification logs recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
