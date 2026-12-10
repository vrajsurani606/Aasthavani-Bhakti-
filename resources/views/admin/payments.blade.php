@extends('layouts.admin')

@section('title', __('Payments'))
@section('header_title', __('Payments'))

@section('content')
<div class="glass-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.8rem;">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: white; letter-spacing: -0.015em;">
                {{ __('Payments') }} &amp; Failed Leads CRM
            </h3>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                Razorpay / PhonePe ઓર્ડર્સ, WhatsApp ટેમ્પલેટ ડિલિવરી અને નિષ્ફળ પેમેન્ટ લીડ્સનું સંચાલન
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <a href="{{ route('admin.payments') }}" class="btn-outline-sm" style="font-size: 0.76rem; {{ ($tab ?? 'all') === 'all' ? 'border-color: var(--gold-primary); color: var(--gold-primary);' : '' }}">
                All Orders
            </a>
            <a href="{{ route('admin.payments', ['tab' => 'leads']) }}" class="btn-outline-sm" style="font-size: 0.76rem; {{ ($tab ?? 'all') === 'leads' ? 'border-color: #F59E0B; color: #FCD34D;' : '' }}">
                Failed Leads ({{ $leadCount ?? 0 }})
            </a>
            <a href="{{ route('admin.webhooks') }}" class="btn-outline-sm" style="font-size: 0.76rem;">
                <i class="fa-solid fa-bolt"></i> Webhook Simulator
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>રેફરન્સ (Txn ID)</th>
                    <th>{{ __('Users') }}</th>
                    <th>{{ __('Plans') }}</th>
                    <th>રકમ (Amount)</th>
                    <th>ગેટવે વિગત</th>
                    <th>WhatsApp ટેમ્પલેટ</th>
                    <th>{{ __('Status') }}</th>
                    <th>તારીખ & સમય</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $p)
                    @php
                        $wa = $p->metadata['whatsapp'] ?? null;
                        $waStatus = $wa['status'] ?? null;
                        $source = $p->metadata['source'] ?? 'checkout';
                    @endphp
                    <tr>
                        <td>
                            <strong style="color: var(--gold-primary); font-family: monospace; font-size: 0.8rem;">{{ $p->transaction_reference }}</strong>
                            <div style="font-size: 0.68rem; color: var(--text-muted); margin-top: 0.15rem;">
                                {{ $source === 'webhook' ? 'Webhook Auto-Order' : 'App Checkout' }}
                            </div>
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.88rem; display: block;">{{ $p->user->name ?? 'Devotee' }}</strong>
                            <span style="font-size: 0.72rem; color: var(--text-muted);">{{ $p->user->phone ?? '' }}</span>
                        </td>
                        <td><span style="font-size: 0.8rem; color: var(--text-sub);">{{ $p->plan->name ?? 'Plan' }}</span></td>
                        <td><strong style="font-size: 0.95rem; color: #10B981; font-family: var(--font-heading); letter-spacing: -0.01em;">₹{{ number_format($p->amount, 2) }}</strong></td>
                        <td>
                            <div style="font-size: 0.74rem; color: var(--text-sub);">ગેટવે: {{ strtoupper($p->gateway) }}</div>
                            <div style="font-size: 0.7rem; color: #60A5FA; font-family: monospace;">{{ $p->gateway_order_id }}</div>
                        </td>
                        <td>
                            @if($waStatus === 'sent' || $waStatus === 'logged')
                                <span class="status-pill status-active" style="font-size: 0.68rem;">
                                    <i class="fa-brands fa-whatsapp"></i> {{ $waStatus === 'sent' ? 'Sent' : 'Logged' }}
                                </span>
                                <div style="font-size: 0.68rem; color: #94A3B8; font-family: monospace; margin-top: 0.2rem;">{{ $wa['template_name'] ?? '' }}</div>
                            @elseif($waStatus === 'skipped' || $waStatus === 'failed')
                                <span class="status-pill status-warning" style="font-size: 0.68rem;">{{ ucfirst($waStatus) }}</span>
                                <div style="font-size: 0.68rem; color: #94A3B8; margin-top: 0.2rem;">{{ $wa['reason'] ?? ($wa['error'] ?? '') }}</div>
                            @else
                                <span style="font-size: 0.72rem; color: var(--text-muted);">—</span>
                            @endif
                        </td>
                        <td>
                            @if($p->status === 'completed')
                                <span class="status-pill status-active">સફળ (Paid)</span>
                            @elseif($p->status === 'failed')
                                <span class="status-pill status-warning" style="background: rgba(239,68,68,0.16); color: #FCA5A5;">Lead (Failed)</span>
                                <form method="POST" action="{{ route('admin.payments.follow_up', $p->id) }}" style="margin-top: 0.3rem;">
                                    @csrf
                                    <button type="submit" class="btn-outline-sm" style="font-size: 0.66rem; padding: 0.2rem 0.5rem;">
                                        {{ !empty($p->metadata['follow_up']) ? 'Follow-up Done' : 'Mark Follow-up' }}
                                    </button>
                                </form>
                            @else
                                <span class="status-pill status-warning">પેન્ડિંગ</span>
                            @endif
                        </td>
                        <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $p->created_at->format('d M Y, h:i A') }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 2.5rem 1rem;">
                            <i class="fa-solid fa-receipt" style="font-size: 1.8rem; opacity: 0.35; margin-bottom: 0.5rem; display: block; margin-left: auto; margin-right: auto;"></i>
                            હજુ સુધી કોઈ પેમેન્ટ ટ્રાન્ઝેક્શન નોંધાયેલ નથી
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $payments->links() }}
    </div>
</div>

@isset($webhooks)
<div class="glass-card" style="margin-top: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <div>
            <h4 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: white;">
                Webhook ઓડિટ લૉગ્સ (payment_webhooks)
            </h4>
            <p style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">
                Razorpay / PhonePe માંથી આવેલ દરેક Webhook ની Signature, State અને Auto-Order સ્ટેટસ
            </p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ગેટવે & ઇવેન્ટ</th>
                    <th>Order / Subscription ID</th>
                    <th>Auth</th>
                    <th>Process Note</th>
                    <th>સમય</th>
                </tr>
            </thead>
            <tbody>
                @forelse($webhooks as $wh)
                    <tr>
                        <td>
                            <strong style="color: #93C5FD; font-size: 0.78rem; text-transform: uppercase;">{{ $wh->gateway }}</strong>
                            <div style="font-size: 0.75rem; color: var(--text-sub); font-family: monospace;">{{ $wh->event ?: '—' }}</div>
                        </td>
                        <td>
                            <div style="font-size: 0.76rem; color: var(--gold-primary); font-family: monospace;">{{ $wh->merchant_order_id ?: '—' }}</div>
                            @if($wh->merchant_subscription_id)
                                <div style="font-size: 0.7rem; color: var(--text-muted); font-family: monospace;">{{ $wh->merchant_subscription_id }}</div>
                            @endif
                        </td>
                        <td>
                            @if($wh->auth_ok)
                                <span class="status-pill status-active" style="font-size: 0.68rem;">Verified</span>
                            @else
                                <span class="status-pill status-warning" style="font-size: 0.68rem;">Failed</span>
                            @endif
                        </td>
                        <td>
                            <code style="font-size: 0.74rem; color: #E2E8F0;">{{ $wh->process_note ?: ($wh->processed ? 'handled' : 'pending') }}</code>
                        </td>
                        <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $wh->created_at->format('d M Y, h:i A') }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">હજુ સુધી કોઈ Webhook Hit નોંધાયેલ નથી</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endisset
@endsection
