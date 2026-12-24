@extends('layouts.app')

@section('title', 'Payment Receipt — ' . __('Bhakti Stream'))

@section('content')
<div class="page-container max-w-3xl">
    <section class="surface-panel p-6 sm:p-8">
        <div class="text-center mb-6">
            @php
                $txStatus = $transaction?->status;
                $isPaid = $txStatus === 'completed';
                $isPending = $txStatus === 'pending';
                $isDisputed = $txStatus === 'disputed';
                $isFailed = in_array($txStatus, ['failed', 'refunded', 'cancelled'], true);
            @endphp
            <div class="w-16 h-16 rounded-2xl grid place-items-center mx-auto mb-4 border {{ $isPaid ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30' : (($isFailed || $isDisputed) ? 'bg-red-500/15 text-red-500 border-red-500/30' : 'bg-amber-500/15 text-amber-500 border-amber-500/30') }}">
                <i data-lucide="{{ $isPaid ? 'check-circle-2' : (($isFailed || $isDisputed) ? 'alert-circle' : 'clock') }}" class="w-9 h-9"></i>
            </div>
            @if($isPaid)
                <span class="badge-soft mb-2">Verified Payment Receipt</span>
                <h1 class="page-title mt-1">Thank You for Your Devotion</h1>
                <p class="text-sm text-ink-2 mt-2">
                    Your Aasthavani VIP order receipt has been verified cleanly and membership access is active.
                </p>
            @elseif($isPending)
                <span class="badge-soft mb-2 !bg-amber-500/15 !text-amber-600">Payment Pending Verification</span>
                <h1 class="page-title mt-1">Awaiting Gateway Confirmation</h1>
                <p class="text-sm text-ink-2 mt-2">
                    Your transaction is still pending confirmation from the payment gateway. Please check again in a moment before retrying.
                </p>
            @elseif($isDisputed)
                <span class="badge-soft mb-2 !bg-red-500/15 !text-red-500">Transaction Disputed</span>
                <h1 class="page-title mt-1">Chargeback / Dispute Under Review</h1>
                <p class="text-sm text-ink-2 mt-2">
                    A payment dispute is currently under review with the issuing bank. Contact Aasthavani support if you need help resolving this order.
                </p>
            @elseif($isFailed)
                <span class="badge-soft mb-2 !bg-red-500/15 !text-red-500">{{ $txStatus === 'refunded' ? 'Order Refunded' : 'Payment Failed — Not Charged' }}</span>
                <h1 class="page-title mt-1">{{ $txStatus === 'refunded' ? 'Refund Processed' : 'Transaction Not Completed' }}</h1>
                <p class="text-sm text-ink-2 mt-2">
                    {{ $txStatus === 'refunded' ? 'This order has been refunded to your original payment method.' : 'This payment could not be completed. No VIP activation occurred.' }}
                </p>
            @elseif(!empty($requiresLogin))
                <span class="badge-soft mb-2">Sign In Required</span>
                <h1 class="page-title mt-1">Login to View Payment Receipt</h1>
                <p class="text-sm text-ink-2 mt-2">
                    For your privacy and security, order receipts are only visible after signing in with your registered mobile number.
                </p>
            @else
                <span class="badge-soft mb-2">Order Receipt Lookup</span>
                <h1 class="page-title mt-1">No Matching Order Found</h1>
                <p class="text-sm text-ink-2 mt-2">
                    We could not locate a completed payment receipt under your account for this reference.
                </p>
            @endif
        </div>

        @if($transaction)
            <div class="surface-elevated p-5 rounded-2xl space-y-3 text-sm mb-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-theme">
                    <div>
                        <span class="text-xs text-ink-muted block">Order Reference</span>
                        <strong id="receiptOrderId" class="font-mono text-base text-accent">{{ $transaction->transaction_reference }}</strong>
                    </div>
                    <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('receiptOrderId').textContent.trim()); this.textContent='Copied'; " class="btn-ghost !py-1.5 !px-3 !text-xs print:hidden">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i> Copy Order ID
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-ink-muted block">Plan</span>
                        <strong class="text-ink text-sm">{{ $transaction->plan?->name ?? 'Aasthavani VIP Membership' }}</strong>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Amount {{ $isPaid ? 'Paid (Incl. GST)' : '' }}</span>
                        <strong class="text-emerald-500 text-sm">₹{{ number_format((float) $transaction->amount, 2) }} ({{ strtoupper($transaction->currency) }})</strong>
                    </div>
                    @if($isPaid)
                        <div>
                            <span class="text-ink-muted block">Tax Invoice Number</span>
                            <strong class="text-ink text-sm">{{ $transaction->invoice_number ?? ('PI-' . $transaction->id) }}</strong>
                        </div>
                        <div>
                            <span class="text-ink-muted block">SAC Code &amp; Taxable Base</span>
                            <strong class="text-ink">{{ $transaction->sac_code ?? '998439' }} · ₹{{ number_format((float) ($transaction->taxable_amount ?? round(((float) $transaction->amount) / 1.18, 2)), 2) }}</strong>
                        </div>
                        <div>
                            <span class="text-ink-muted block">GST Breakup (18% Total)</span>
                            @php
                                $taxableVal = (float) ($transaction->taxable_amount ?? round(((float) $transaction->amount) / 1.18, 2));
                                $totalGst = (float) ($transaction->gst_amount ?? round(((float) $transaction->amount) - $taxableVal, 2));
                                $cgstVal = (float) ($transaction->cgst_amount ?? round($totalGst / 2, 2));
                                $sgstVal = (float) ($transaction->sgst_amount ?? round($totalGst - $cgstVal, 2));
                                $igstVal = (float) ($transaction->igst_amount ?? ($transaction->metadata['igst_amount'] ?? 0));
                            @endphp
                            @if($igstVal > 0)
                                <strong class="text-ink">IGST (18%): ₹{{ number_format($igstVal, 2) }}</strong>
                            @else
                                <strong class="text-ink">CGST (9%): ₹{{ number_format($cgstVal, 2) }} + SGST (9%): ₹{{ number_format($sgstVal, 2) }}</strong>
                            @endif
                        </div>
                        <div>
                            <span class="text-ink-muted block">Billed To &amp; Place of Supply</span>
                            <strong class="text-ink">{{ $transaction->user?->name ?? 'Devotee' }} ({{ $transaction->user?->phone ?? 'Verified Mobile' }}) · {{ $transaction->metadata['billing_state'] ?? 'Gujarat (24)' }}</strong>
                        </div>
                    @endif
                    <div>
                        <span class="text-ink-muted block">Gateway / Mode</span>
                        <strong class="text-ink">{{ strtoupper($transaction->gateway) }} ({{ $transaction->gateway_order_id }})</strong>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Payment Status</span>
                        <strong class="text-ink">{{ strtoupper($transaction->status) }}</strong>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Valid Until</span>
                        <strong class="text-ink">{{ $transaction->subscription?->ends_at?->format('d M Y, h:i A') ?? '—' }}</strong>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Date</span>
                        <strong class="text-ink">{{ ($transaction->paid_at ?? $transaction->created_at)?->format('d M Y, h:i A') }}</strong>
                    </div>
                </div>
            </div>
        @elseif(!empty($requiresLogin))
            <div class="surface-elevated p-5 rounded-2xl text-center text-sm text-ink-2 mb-6">
                <button type="button" onclick="openLoginModal()" class="btn-accent !py-2.5 !px-5">Login with OTP</button>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-center gap-3 print:hidden">
            <a href="{{ route('client.home') }}" class="btn-accent no-underline">
                <i data-lucide="play" class="w-4 h-4"></i> Start Listening &amp; Watching
            </a>
            <button type="button" onclick="window.print()" class="btn-ghost">
                <i data-lucide="printer" class="w-4 h-4"></i> Print Receipt
            </button>
            <a href="https://wa.me/919724085965?text={{ urlencode('Hello Aasthavani Support, Order ID: ' . ($transaction?->transaction_reference ?? $orderRef)) }}" target="_blank" rel="noopener" class="btn-ghost no-underline">
                <i data-lucide="message-circle" class="w-4 h-4"></i> WhatsApp Support
            </a>
        </div>
    </section>

    @include('client.partials.legal-entity-card')
</div>
@endsection
