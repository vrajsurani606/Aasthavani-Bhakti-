@extends('layouts.app')

@section('title', 'Contact Us & Support — ' . __('Bhakti Stream'))

@section('content')
<div class="page-container max-w-5xl">
    <div class="text-center mb-8">
        <span class="badge-soft mb-3"><i data-lucide="life-buoy" class="w-3.5 h-3.5"></i> Support &amp; Grievance Desk</span>
        <h1 class="page-title">Contact Us — Aasthavani</h1>
        <p class="text-sm text-ink-2 mt-2 max-w-2xl mx-auto">
            Need assistance with your VIP membership, billing, AutoPay mandate, or devotional content? Reach PARTH INFOTECH support directly below.
        </p>
    </div>

    @if(session('success'))
        <div class="mb-6 rounded-2xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-700 dark:text-emerald-300 px-5 py-3.5 text-sm font-semibold text-center">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
        <section class="lg:col-span-2 space-y-4">
            <div class="surface-panel p-5 space-y-4 text-sm">
                <h2 class="font-display text-lg font-extrabold text-ink">Official Helpline</h2>
                <div class="space-y-3 text-xs text-ink-2">
                    <div>
                        <span class="text-ink-muted block">Support Email</span>
                        <a href="mailto:{{ $supportEmail }}" class="font-bold text-accent text-sm">{{ $supportEmail }}</a>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Phone / WhatsApp Helpline</span>
                        <strong class="text-ink text-sm">{{ $supportPhone }}</strong>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Support Hours</span>
                        <strong class="text-ink">{{ $supportHours }}</strong>
                    </div>
                    <div>
                        <span class="text-ink-muted block">Response SLA</span>
                        <strong class="text-ink">24-hour acknowledgement · 5–7 days refund SLA</strong>
                    </div>
                </div>
                <div class="pt-3 border-t border-theme flex flex-wrap gap-2">
                    @php $waDigits = preg_replace('/\D+/', '', $supportPhone); @endphp
                    <a href="https://wa.me/{{ strlen($waDigits) === 10 ? ('91' . $waDigits) : $waDigits }}?text={{ urlencode('Hello Aasthavani Support, I need help with my account.') }}" target="_blank" rel="noopener" class="btn-accent !text-xs no-underline">
                        <i data-lucide="message-circle" class="w-4 h-4"></i> WhatsApp Support
                    </a>
                    <a href="{{ route('client.grievance') }}" class="btn-ghost !text-xs no-underline">
                        Grievance Officer
                    </a>
                </div>
            </div>

            @include('client.partials.legal-entity-card')
        </section>

        <section class="lg:col-span-3 surface-panel p-6 sm:p-7">
            <h2 class="font-display text-xl font-extrabold text-ink mb-1">Submit a Support Ticket</h2>
            <p class="text-xs text-ink-muted mb-5">Every ticket receives an instant <code>SUP-...</code> tracking reference in our support queue.</p>

            <form method="POST" action="{{ route('client.contact.submit') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink-muted mb-1.5">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', Auth::user()?->name) }}" required class="field-input" placeholder="Your name">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-muted mb-1.5">Registered Mobile Number</label>
                        <input type="text" name="phone" value="{{ old('phone', Auth::user()?->phone) }}" class="field-input" placeholder="+91 9XXXXXXXXX">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1.5">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', Auth::user()?->email) }}" class="field-input" placeholder="you@example.com">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1.5">Subject *</label>
                    <input type="text" name="subject" value="{{ old('subject') }}" required class="field-input" placeholder="Billing / Cancellation / Technical help">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1.5">Message / Order ID *</label>
                    <textarea name="message" rows="4" required class="field-input" placeholder="Please share details and your TXN_... reference if billing related.">{{ old('message') }}</textarea>
                </div>
                @if($errors->any())
                    <div class="rounded-xl bg-red-500/10 border border-red-500/35 text-red-600 px-4 py-2.5 text-xs font-semibold">
                        {{ $errors->first() }}
                    </div>
                @endif
                <button type="submit" class="btn-accent !px-6 !py-3">
                    <i data-lucide="send" class="w-4 h-4"></i> Submit Ticket
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
