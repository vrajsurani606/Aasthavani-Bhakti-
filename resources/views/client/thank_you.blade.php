@extends('layouts.app')

@section('title', 'Payment Receipt — ' . __('Bhakti Stream'))

@section('content')
<div class="page-container max-w-3xl">
    <section class="surface-panel p-6 sm:p-8">
        <div class="text-center mb-6">
            <div class="w-16 h-16 rounded-2xl bg-emerald-500/15 text-emerald-500 grid place-items-center mx-auto mb-4 border border-emerald-500/30">
                <i data-lucide="check-circle-2" class="w-9 h-9"></i>
            </div>
            <span class="badge-soft mb-2">Verified Payment Receipt</span>
            <h1 class="page-title mt-1">Thank You for Your Devotion</h1>
            <p class="text-sm text-ink-2 mt-2">
                Your Aasthavani VIP order receipt has been generated cleanly and an order confirmation is sent to your registered mobile number.
            </p>
        </div>

        @if($transaction)
            <div class="surface-elevated p-5 rounded-2xl space-y-3 text-sm mb-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-theme">
                    <div>
                        <span class="text-xs text-ink-muted block">Order Reference</span>
                        <strong id="receiptOrderId" class="font-mono text-base text-accent">{{ $transaction->transaction_reference }}</strong>
                    </div>
                    <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('receiptOrderId').textContent.trim()); this.textContent='Copied'; " class="btn-ghost !py-1.5 !px-3 !text-xs">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i> Copy Order ID
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-ink-muted block">Plan</span>
                        <strong class="text-ink text-sm">{{ $transaction->plan?->name ?? 'Aasthavani VIP Membership' }}</strong>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Amount Paid</span>
                        <strong class="text-emerald-500 text-sm">₹{{ number_format((float) $transaction->amount, 2) }} ({{ strtoupper($transaction->currency) }})</strong>
                    </div>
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
                        <strong class="text-ink">{{ $transaction->subscription?->ends_at?->format('d M Y, h:i A') ?? now()->addDay()->format('d M Y') }}</strong>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Date</span>
                        <strong class="text-ink">{{ ($transaction->paid_at ?? $transaction->created_at)?->format('d M Y, h:i A') }}</strong>
                    </div>
                </div>
            </div>
        @else
            <div class="surface-elevated p-5 rounded-2xl text-center text-sm text-ink-2 mb-6">
                Order Reference: <strong class="font-mono text-ink">{{ $orderRef ?: 'Confirmed' }}</strong> — Thank you for subscribing to Aasthavani VIP!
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
