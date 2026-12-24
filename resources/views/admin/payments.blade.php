@extends('layouts.admin')

@section('title', __('Payments'))
@section('header_title', __('Payments'))

@section('content')
<div class="glass-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.8rem;">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                {{ __('Payments') }} &amp; Failed Leads CRM
            </h3>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                Manage Razorpay / PhonePe orders, WhatsApp template delivery, and failed payment leads.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="{{ route('admin.payments') }}" class="btn-outline-sm" style="font-size: 0.76rem; {{ ($tab ?? 'all') === 'all' ? 'border-color: var(--gold-primary); color: var(--gold-primary);' : '' }}">
                All Orders
            </a>
            <a href="{{ route('admin.payments', ['tab' => 'completed']) }}" class="btn-outline-sm" style="font-size: 0.76rem; {{ ($tab ?? 'all') === 'completed' ? 'border-color: #10B981; color: #34D399;' : '' }}">
                Paid / Partial Refund
            </a>
            <a href="{{ route('admin.payments', ['tab' => 'refunded']) }}" class="btn-outline-sm" style="font-size: 0.76rem; {{ ($tab ?? 'all') === 'refunded' ? 'border-color: #94A3B8; color: var(--text-heading);' : '' }}">
                Refunded
            </a>
            <a href="{{ route('admin.payments', ['tab' => 'disputed']) }}" class="btn-outline-sm" style="font-size: 0.76rem; {{ ($tab ?? 'all') === 'disputed' ? 'border-color: #EF4444; color: #FCA5A5;' : '' }}">
                Disputed
            </a>
            <a href="{{ route('admin.payments', ['tab' => 'leads']) }}" class="btn-outline-sm" style="font-size: 0.76rem; {{ ($tab ?? 'all') === 'leads' ? 'border-color: #F59E0B; color: #D97706;' : '' }}">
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
                    <th>Reference / Tax Invoice</th>
                    <th>{{ __('Users') }}</th>
                    <th>{{ __('Plans') }}</th>
                    <th>Amount &amp; GST (18%)</th>
                    <th>Gateway Details</th>
                    <th>WhatsApp Template</th>
                    <th>{{ __('Status') }}</th>
                    <th>Date &amp; Time</th>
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
                            @if($p->invoice_number)
                                <div style="font-size: 0.68rem; color: #34D399; font-family: monospace; margin-top: 0.12rem;">{{ $p->invoice_number }}</div>
                            @endif
                            <div style="font-size: 0.68rem; color: var(--text-muted); margin-top: 0.12rem;">
                                {{ $source === 'webhook' ? 'Webhook Auto-Order' : 'App Checkout' }}
                            </div>
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.88rem; display: block;">{{ $p->user->name ?? 'Devotee' }}</strong>
                            <span style="font-size: 0.72rem; color: var(--text-muted);">{{ $p->user->phone ?? '' }}</span>
                        </td>
                        <td><span style="font-size: 0.8rem; color: var(--text-sub);">{{ $p->plan->name ?? 'Plan' }}</span></td>
                        <td>
                            <strong style="font-size: 0.95rem; color: #10B981; font-family: var(--font-heading); letter-spacing: -0.01em;">₹{{ number_format($p->amount, 2) }}</strong>
                            @if($p->gst_amount !== null)
                                <div style="font-size: 0.66rem; color: var(--text-muted); margin-top: 0.15rem;">
                                    Taxable: ₹{{ number_format((float) $p->taxable_amount, 2) }}
                                    @if((float) ($p->igst_amount ?? ($p->metadata['igst_amount'] ?? 0)) > 0)
                                        · IGST: ₹{{ number_format((float) ($p->igst_amount ?? $p->metadata['igst_amount']), 2) }}
                                    @else
                                        · CGST+SGST: ₹{{ number_format((float) $p->gst_amount, 2) }}
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            <div style="font-size: 0.74rem; color: var(--text-sub);">Gateway: {{ strtoupper($p->gateway) }}</div>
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
                                @php $remainingRefund = max(0, (float) $p->amount - (float) ($p->refunded_amount ?? 0)); @endphp
                                <span class="status-pill status-active">Paid</span>
                                @if((float) ($p->refunded_amount ?? 0) > 0)
                                    <div style="font-size: 0.66rem; color: #D97706; margin-top: 0.2rem;">Partial Refund: ₹{{ number_format((float) $p->refunded_amount, 2) }}</div>
                                @endif
                                @if($remainingRefund > 0)
                                    <form method="POST" action="{{ route('admin.payments.refund', $p->id) }}" style="margin-top: 0.35rem; display: flex; gap: 0.25rem; align-items: center;" onsubmit="return confirm('Issue refund and update ledger? Full refund revokes active VIP period.');">
                                        @csrf
                                        <input type="number" step="0.01" min="0.01" max="{{ number_format($remainingRefund, 2, '.', '') }}" name="amount" value="{{ number_format($remainingRefund, 2, '.', '') }}" style="width: 72px; font-size: 0.68rem; padding: 0.18rem 0.35rem;">
                                        <input type="hidden" name="reason" value="Refunded by Admin CRM">
                                        <button type="submit" class="btn-outline-sm" style="font-size: 0.66rem; padding: 0.2rem 0.5rem; border-color: rgba(239,68,68,0.45); color: #FCA5A5;">
                                            Refund
                                        </button>
                                    </form>
                                @endif
                            @elseif($p->status === 'refunded')
                                <span class="status-pill status-warning">Refunded</span>
                                @if($p->refund_reference)
                                    <div style="font-size: 0.66rem; color: var(--text-muted); font-family: monospace; margin-top: 0.2rem;">{{ $p->refund_reference }}</div>
                                @endif
                            @elseif($p->status === 'disputed')
                                <span class="status-pill status-danger">Chargeback / Disputed</span>
                            @elseif($p->status === 'failed')
                                <span class="status-pill status-warning" style="background: rgba(239,68,68,0.16); color: #FCA5A5;">Lead (Failed)</span>
                                <form method="POST" action="{{ route('admin.payments.follow_up', $p->id) }}" style="margin-top: 0.3rem;">
                                    @csrf
                                    <button type="submit" class="btn-outline-sm" style="font-size: 0.66rem; padding: 0.2rem 0.5rem;">
                                        {{ !empty($p->metadata['follow_up']) ? 'Follow-up Done' : 'Mark Follow-up' }}
                                    </button>
                                </form>
                            @else
                                <span class="status-pill status-warning">Pending</span>
                            @endif
                        </td>
                        <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $p->created_at->format('d M Y, h:i A') }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 2.5rem 1rem;">
                            <i class="fa-solid fa-receipt" style="font-size: 1.8rem; opacity: 0.35; margin-bottom: 0.5rem; display: block; margin-left: auto; margin-right: auto;"></i>
                            No payment transactions recorded yet.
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
            <h4 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: var(--text-heading);">
                Webhook Audit Logs (payment_webhooks)
            </h4>
            <p style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">
                Signature, processing state, and auto-order status for every incoming Razorpay / PhonePe webhook.
            </p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Gateway &amp; Event</th>
                    <th>Order / Subscription ID</th>
                    <th>Auth</th>
                    <th>Process Note</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                @forelse($webhooks as $wh)
                    <tr>
                        <td>
                            <strong style="color: #2563EB; font-size: 0.78rem; text-transform: uppercase;">{{ $wh->gateway }}</strong>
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
                            <code style="font-size: 0.74rem; color: var(--text-heading);">{{ $wh->process_note ?: ($wh->processed ? 'handled' : 'pending') }}</code>
                        </td>
                        <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $wh->created_at->format('d M Y, h:i A') }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No webhook hits recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endisset
@endsection
