@extends('layouts.app')

@section('title', __('VIP Membership') . ' — ' . __('Bhakti Stream'))

@section('content')
@php
    $trialPrice = (int) round((float) ($plan?->trial_price ?? 5));
    $trialDays = (int) ($plan?->trial_duration_days ?? 1);
    $monthlyPrice = (int) round((float) ($plan?->price ?? 599));
    $maxDevices = (int) ($plan?->max_devices ?? 4);
@endphp
<div class="page-container">
    @if(session('success'))
        <div class="mb-6 rounded-2xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-700 dark:text-emerald-300 px-5 py-3.5 text-sm font-semibold text-center">
            {{ session('success') }}
        </div>
    @endif

    <div class="vip-hero-grid">
        <!-- Left Column: Editorial Sanctuary Highlights -->
        <div class="space-y-6">
            <div>
                <div class="inline-flex items-center gap-3 mb-4">
                    <img src="{{ asset('images/brand/aasthavani-logo-3d.jpg') }}" alt="Aasthavani VIP" class="h-11 w-auto rounded-xl object-cover border border-amber-500/35 shadow-sm">
                    <span class="badge-soft"><i data-lucide="crown" class="w-3.5 h-3.5"></i> {{ __('VIP Membership') }}</span>
                </div>
                <h1 class="page-title">
                    {{ $eligibleForTrial ? "Start Your {$trialDays}-Day VIP Trial for Just ₹{$trialPrice}" : 'Unlock Unlimited Bhakti VIP Access' }}
                </h1>
                <p class="text-base text-ink-2 mt-3 leading-relaxed max-w-2xl">
                    Immerse yourself in uninterrupted 4K Kathas, Sacred Bhajans, Vedic Mantras, and Live Temple Darshan across your phone, desktop, and smart TV.
                </p>
            </div>

            <div class="vip-benefit-grid">
                <div class="vip-benefit-card">
                    <div class="vip-benefit-icon"><i data-lucide="tv" class="w-5 h-5"></i></div>
                    <div>
                        <h3 class="font-display text-sm font-extrabold text-ink">Ad-Free 4K Kathas</h3>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">Complete Ramayana, Bhagavad Gita & spiritual discourses in HD/4K.</p>
                    </div>
                </div>
                <div class="vip-benefit-card">
                    <div class="vip-benefit-icon"><i data-lucide="music" class="w-5 h-5"></i></div>
                    <div>
                        <h3 class="font-display text-sm font-extrabold text-ink">Pure Lossless Audio</h3>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">Morning Aartis, Chalisa, Stotras & 24x7 Akhand Bhakti Radio.</p>
                    </div>
                </div>
                <div class="vip-benefit-card">
                    <div class="vip-benefit-icon"><i data-lucide="radio" class="w-5 h-5"></i></div>
                    <div>
                        <h3 class="font-display text-sm font-extrabold text-ink">Temple Live Darshan</h3>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">Daily Somnath, Ayodhya, Dwarkadhish & Kashi Aarti schedules.</p>
                    </div>
                </div>
                <div class="vip-benefit-card">
                    <div class="vip-benefit-icon"><i data-lucide="smartphone" class="w-5 h-5"></i></div>
                    <div>
                        <h3 class="font-display text-sm font-extrabold text-ink">Up to {{ $maxDevices }} Devices</h3>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">Share one VIP pass seamlessly across family devices.</p>
                    </div>
                </div>
            </div>

            <div class="surface-elevated px-4 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs text-ink-2">
                <span class="inline-flex items-center gap-2 font-semibold">
                    <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i> Razorpay Secured Checkout (UPI, Cards, Netbanking)
                </span>
                <span class="inline-flex items-center gap-2 font-semibold">
                    <i data-lucide="refresh-cw" class="w-4 h-4 text-accent"></i> Cancel anytime in 1 tap
                </span>
            </div>
        </div>

        <!-- Right Column: Single Focused ₹5 Trial Membership Card -->
        <div>
            @if($plan)
                <article class="vip-checkout-card">
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                        <div>
                            <span class="text-xs font-extrabold uppercase tracking-widest text-accent">Single All-Access Plan</span>
                            <h2 class="font-display text-2xl font-extrabold text-ink mt-1">{{ $plan->name }}</h2>
                        </div>
                        @if($activeSubscription)
                            <span class="badge-vip">
                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                {{ $activeSubscription->status === 'trial' ? 'Trial Active' : 'VIP Active' }}
                            </span>
                        @elseif($eligibleForTrial)
                            <span class="badge-vip">₹{{ $trialPrice }} • {{ $trialDays }}-Day Trial</span>
                        @endif
                    </div>

                    @if($eligibleForTrial && !$activeSubscription)
                        <div class="vip-price-box">
                            <div class="flex flex-wrap items-baseline gap-3">
                                <span class="vip-big-price">₹{{ $trialPrice }}</span>
                                <span class="text-sm font-extrabold text-accent">/ {{ $trialDays }}-Day VIP Trial</span>
                            </div>
                            <p class="text-xs sm:text-sm text-ink-2 mt-2 leading-relaxed">
                                Unlock everything for 24 hours at ₹{{ $trialPrice }}. Continues at ₹{{ $monthlyPrice }}/month afterwards — cancel anytime.
                            </p>
                        </div>
                    @else
                        <div class="vip-price-box">
                            <div class="flex flex-wrap items-baseline gap-2.5">
                                <span class="vip-big-price">₹{{ $monthlyPrice }}</span>
                                <span class="text-sm font-bold text-ink-muted">/ month</span>
                            </div>
                            <p class="text-xs sm:text-sm text-ink-2 mt-2">
                                Full VIP access across up to {{ $maxDevices }} family devices · Cancel anytime.
                            </p>
                        </div>
                    @endif

                    <ul class="vip-check-list">
                        <li class="vip-check-item"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i> Unlimited Bhajans & Aartis</li>
                        <li class="vip-check-item"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i> All 4K Katha Series</li>
                        <li class="vip-check-item"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i> Live Temple Darshan</li>
                        <li class="vip-check-item"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i> {{ $maxDevices }} Devices Included</li>
                        <li class="vip-check-item"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i> Instant UPI / Card Access</li>
                        <li class="vip-check-item"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i> Zero Lock-in · Cancel Anytime</li>
                    </ul>

                    @if($activeSubscription)
                        <div class="surface-elevated p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="text-sm font-bold text-ink">
                                    {{ $activeSubscription->status === 'trial' ? '1-Day VIP Trial Active' : 'VIP Membership Active' }}
                                </div>
                                <div class="text-xs text-ink-muted mt-0.5">
                                    Valid until {{ $activeSubscription->ends_at?->format('d M Y, h:i A') }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('client.pricing.cancel') }}" onsubmit="return confirm('Cancel your VIP membership?');">
                                @csrf
                                <button type="submit" class="btn-ghost !text-xs !border-red-500/40 !text-red-600">Cancel Membership</button>
                            </form>
                        </div>
                    @elseif(Auth::check())
                        <button type="button" id="vipCheckoutBtn" onclick="startVipCheckout({{ $plan->id }})" class="btn-accent w-full !py-3.5 !text-base shadow-lg">
                            <i data-lucide="sparkles" class="w-5 h-5"></i>
                            <span>{{ $eligibleForTrial ? "Start {$trialDays}-Day VIP Trial for ₹{$trialPrice}" : "Activate VIP for ₹{$monthlyPrice}/month" }}</span>
                        </button>
                        <p class="text-center text-xs text-ink-muted mt-3">
                            {{ $eligibleForTrial ? "₹{$trialPrice} today · ₹{$monthlyPrice}/month after trial · Instant activation" : "₹{$monthlyPrice}/month · Instant activation via Razorpay" }}
                        </p>
                    @else
                        <button type="button" onclick="openLoginModal()" class="btn-accent w-full !py-3.5 !text-base shadow-lg">
                            <i data-lucide="log-in" class="w-5 h-5"></i>
                            <span>{{ $eligibleForTrial ? "Login & Start ₹{$trialPrice} VIP Trial" : "Login to Subscribe" }}</span>
                        </button>
                        <p class="text-center text-xs text-ink-muted mt-3">
                            ₹{{ $trialPrice }} for {{ $trialDays }}-day trial · ₹{{ $monthlyPrice }}/month afterwards
                        </p>
                    @endif
                </article>
            @else
                <div class="surface-panel p-10 text-center text-sm text-ink-muted">No active membership plan configured right now.</div>
            @endif
        </div>
    </div>

    <!-- Clean 3-Card FAQ Assurance Row -->
    <section class="vip-faq-grid" aria-label="VIP Questions">
        <div class="vip-faq-card">
            <h3 class="font-display text-sm font-extrabold text-ink">How does the ₹{{ $trialPrice }} 1-Day Trial work?</h3>
            <p class="text-xs text-ink-muted mt-1.5 leading-relaxed">
                Pay just ₹{{ $trialPrice }} once via UPI, Card, or Netbanking to unlock all premium bhajans, 4K katha episodes, and live streams immediately for 24 hours.
            </p>
        </div>
        <div class="vip-faq-card">
            <h3 class="font-display text-sm font-extrabold text-ink">What happens after the 1-day trial?</h3>
            <p class="text-xs text-ink-muted mt-1.5 leading-relaxed">
                Your VIP access continues smoothly at ₹{{ $monthlyPrice }}/month so your daily devotion stays uninterrupted, or cancel anytime in 1 tap from Profile.
            </p>
        </div>
        <div class="vip-faq-card">
            <h3 class="font-display text-sm font-extrabold text-ink">Is payment instant and secure?</h3>
            <p class="text-xs text-ink-muted mt-1.5 leading-relaxed">
                Every transaction is cryptographically verified through Razorpay orders and webhooks, activating your membership in real time across web and mobile.
            </p>
        </div>
    </section>
</div>

<!-- Local Sandbox Razorpay Confirmation Sheet (when running on local dev keys) -->
<div id="sandboxPayModal" class="bhakti-modal-backdrop" onclick="if(event.target===this) closeSandboxPay()">
    <div class="bhakti-modal-card max-w-md">
        <button type="button" onclick="closeSandboxPay()" class="player-icon-btn !absolute top-4 right-4"><i data-lucide="x" class="w-5 h-5"></i></button>
        <div class="text-center mb-5">
            <img src="{{ asset('images/brand/aasthavani-logo-3d.jpg') }}" alt="Aasthavani VIP" class="h-14 w-auto mx-auto rounded-xl object-cover mb-3 border border-amber-500/30">
            <h3 class="font-display text-xl font-extrabold text-ink">Complete VIP Checkout</h3>
            <p id="sandboxPaySubtitle" class="text-xs text-ink-muted mt-1"></p>
        </div>
        <div class="surface-elevated p-4 mb-5 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-ink-muted">Amount Payable Today</div>
                <div id="sandboxPayAmount" class="font-display text-2xl font-extrabold text-accent mt-0.5">₹5</div>
            </div>
            <span class="badge-soft">Razorpay Test Mode</span>
        </div>
        <button type="button" id="sandboxConfirmBtn" onclick="confirmSandboxPayment()" class="btn-accent w-full !py-3">
            Pay & Activate VIP Instantly
        </button>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
<script>
    let pendingOrder = null;

    function closeSandboxPay() {
        document.getElementById('sandboxPayModal')?.classList.remove('is-open');
    }

    async function startVipCheckout(planId) {
        const btn = document.getElementById('vipCheckoutBtn');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(@json(route('client.pricing.checkout')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ plan_id: planId })
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                window.showBhaktiToast?.(json.message || 'Unable to start checkout.', 'error');
                return;
            }

            pendingOrder = json.data;
            if (pendingOrder.is_sandbox || typeof window.Razorpay === 'undefined') {
                document.getElementById('sandboxPayAmount').textContent = '₹' + pendingOrder.display_amount;
                document.getElementById('sandboxPaySubtitle').textContent = pendingOrder.checkout_type === 'trial'
                    ? `1-Day VIP Trial (₹${pendingOrder.display_amount}) · Order ${pendingOrder.order_id}`
                    : `Monthly VIP Pass (₹${pendingOrder.display_amount}) · Order ${pendingOrder.order_id}`;
                document.getElementById('sandboxPayModal')?.classList.add('is-open');
                return;
            }

            const options = {
                key: pendingOrder.key,
                amount: pendingOrder.amount,
                currency: pendingOrder.currency,
                name: 'Aasthavani VIP',
                description: pendingOrder.checkout_type === 'trial' ? '1-Day VIP Trial Access' : 'Monthly VIP Membership',
                order_id: pendingOrder.subscription_id ? undefined : pendingOrder.order_id,
                subscription_id: pendingOrder.subscription_id || undefined,
                prefill: pendingOrder.prefill || {},
                theme: { color: '#C2410C' },
                handler: async function (response) {
                    await verifyPaymentOnServer({
                        order_id: pendingOrder.order_id,
                        payment_id: response.razorpay_payment_id,
                        signature: response.razorpay_signature,
                        subscription_id: response.razorpay_subscription_id || pendingOrder.subscription_id || null
                    });
                }
            };
            const rzp = new window.Razorpay(options);
            rzp.open();
        } catch (err) {
            window.showBhaktiToast?.('Network error initiating checkout.', 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function confirmSandboxPayment() {
        if (!pendingOrder) return;
        const btn = document.getElementById('sandboxConfirmBtn');
        if (btn) btn.disabled = true;

        await verifyPaymentOnServer({
            order_id: pendingOrder.order_id,
            payment_id: 'pay_sandbox_' + Date.now(),
            signature: 'simulated_success_sig',
            subscription_id: pendingOrder.subscription_id || null
        });

        if (btn) btn.disabled = false;
    }

    async function verifyPaymentOnServer(payload) {
        try {
            const res = await fetch(@json(route('client.pricing.verify')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closeSandboxPay();
                window.showBhaktiToast?.(data.message || 'VIP activated!', 'success');
                setTimeout(() => {
                    window.location.href = data.redirect_url || window.location.href;
                }, 700);
            } else {
                window.showBhaktiToast?.(data.message || 'Payment verification failed.', 'error');
            }
        } catch {
            window.showBhaktiToast?.('Unable to verify payment.', 'error');
        }
    }
</script>
@endsection
