@extends('layouts.admin')

@section('title', __('Settings'))
@section('header_title', __('Settings'))

@section('content')
<div style="max-width: 900px; margin: 0 auto;">
    <div class="glass-card" style="padding: 2.2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 1.2rem;">
            <div>
                <h3 style="font-family: var(--font-heading); font-size: 1.35rem; font-weight: 800; color: white; letter-spacing: -0.015em;">
                    {{ __('Settings') }}
                </h3>
                <p style="font-size: 0.85rem; color: var(--text-sub); margin-top: 0.2rem;">
                    ઓનલાઈન સ્ટ્રીમિંગ, સિક્યોરિટી અને પેમેન્ટ ગેટવેનું કેન્દ્રીય સંચાલન.
                </p>
            </div>
            <span class="status-pill status-active">
                <i class="fa-solid fa-shield-halved"></i> સુરક્ષિત રૂપરેખા
            </span>
        </div>

        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf

            <!-- Section 1: General Platform Configuration -->
            <div style="margin-bottom: 2.2rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.2rem;">
                    <i class="fa-solid fa-globe" style="color: var(--gold-primary);"></i>
                    <h4 style="font-size: 0.95rem; font-weight: 800; color: #FDE68A; text-transform: uppercase; letter-spacing: 0.8px;">
                        સામાન્ય પ્લેટફોર્મ વિગતો (General Info)
                    </h4>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">પ્લેટફોર્મ નામ (Platform Title)</label>
                        <input type="text" name="platform_name" value="{{ $settings['platform_name'] ?? 'Aasthavani' }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='rgba(255,255,255,0.12)'">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">હેલ્પલાઇન / સપોર્ટ ઈમેલ</label>
                        <input type="email" name="contact_email" value="{{ $settings['contact_email'] ?? 'support@aasthavani.com' }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='rgba(255,255,255,0.12)'">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">ટોલ-ફ્રી / સપોર્ટ નંબર</label>
                        <input type="text" name="support_phone" value="{{ $settings['support_phone'] ?? '+91 1800 123 4567' }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='rgba(255,255,255,0.12)'">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">સુરક્ષિત સ્ટ્રીમ એક્સપાયરી (મિનિટમાં)</label>
                        <input type="number" name="stream_expiry_minutes" value="{{ $settings['stream_expiry_minutes'] ?? '30' }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='rgba(255,255,255,0.12)'">
                    </div>
                </div>
            </div>

            <!-- Section 2: Security & Payment Configuration -->
            <div style="margin-bottom: 2.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1.8rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.2rem;">
                    <i class="fa-solid fa-credit-card" style="color: #34D399;"></i>
                    <h4 style="font-size: 0.95rem; font-weight: 800; color: #6EE7B7; text-transform: uppercase; letter-spacing: 0.8px;">
                        Razorpay પેમેન્ટ ગેટવે & Webhook કન્ફિગરેશન
                    </h4>
                </div>

                <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(52, 211, 153, 0.25); border-radius: 12px; padding: 0.95rem 1.1rem; margin-bottom: 1.2rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.8rem;">
                    <div>
                        <div style="font-size: 0.78rem; font-weight: 700; color: #6EE7B7; margin-bottom: 0.3rem;">
                            <i class="fa-solid fa-bolt"></i> સક્રિય Webhook Endpoints (CSRF Exempt — Auto User + Order + Plan + WhatsApp)
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
                            <code id="webhookEndpointUrl" style="font-size: 0.8rem; color: #F8FAFC; background: rgba(0,0,0,0.28); padding: 0.25rem 0.55rem; border-radius: 6px; display: inline-block;">{{ url('/api/v1/payments/webhook') }}</code>
                            <code style="font-size: 0.8rem; color: #93C5FD; background: rgba(0,0,0,0.28); padding: 0.25rem 0.55rem; border-radius: 6px; display: inline-block;">{{ url('/payment/api/webhook') }}</code>
                        </div>
                        <div style="font-size: 0.74rem; color: #94A3B8; margin-top: 0.35rem;">
                            Razorpay Events: <span style="color: #CBD5E1;">payment.captured, order.paid, subscription.activated, subscription.charged</span> | PhonePe: <span style="color: #CBD5E1;">order.completed, subscription.setup.order.completed, subscription.redemption.order.completed</span>
                        </div>
                    </div>
                    <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('webhookEndpointUrl').textContent.trim()); this.textContent='કોપી થઈ ગયું ✓';" class="btn-outline-sm" style="font-size: 0.76rem; white-space: nowrap;">
                        <i class="fa-regular fa-copy"></i> URL કોપી કરો
                    </button>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Razorpay Key ID</label>
                        <input type="text" name="razorpay_key_id" value="{{ $settings['razorpay_key_id'] ?? config('services.razorpay.key_id', 'rzp_test_bhakti_dev2026') }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Razorpay Webhook Secret</label>
                        <input type="password" name="razorpay_webhook_secret" value="{{ $settings['razorpay_webhook_secret'] ?? config('services.razorpay.webhook_secret', 'rzp_wh_bhakti_dev2026secret') }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">PhonePe Webhook Username (Authorization SHA256)</label>
                        <input type="text" name="phonepe_webhook_username" value="{{ $settings['phonepe_webhook_username'] ?? config('services.phonepe.webhook_username', '') }}" placeholder="e.g. your_webhook_user" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">PhonePe Webhook Password</label>
                        <input type="password" name="phonepe_webhook_password" value="{{ $settings['phonepe_webhook_password'] ?? config('services.phonepe.webhook_password', '') }}" placeholder="PhonePe Webhook Password" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>
            </div>

            <!-- Section 2B: WhatsApp Order Template Notification -->
            <div style="margin-bottom: 2.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1.8rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.8rem; margin-bottom: 1.2rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-brands fa-whatsapp" style="color: #25D366; font-size: 1.15rem;"></i>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #86EFAC; text-transform: uppercase; letter-spacing: 0.8px;">
                            WhatsApp ઓર્ડર ટેમ્પલેટ નોટિફિકેશન (Webhook Triggered)
                        </h4>
                    </div>

                    <label style="display: inline-flex; align-items: center; gap: 0.55rem; cursor: pointer; font-size: 0.84rem; color: #E2E8F0; font-weight: 600; background: rgba(37, 211, 102, 0.1); border: 1px solid rgba(37, 211, 102, 0.25); padding: 0.45rem 0.85rem; border-radius: 999px;">
                        <input type="checkbox" name="whatsapp_enabled" value="1" {{ ($settings['whatsapp_enabled'] ?? '1') !== '0' ? 'checked' : '' }} style="accent-color: #25D366; width: 16px; height: 16px;">
                        <span>Webhook ઓર્ડર પર WhatsApp ચાલુ રાખો</span>
                    </label>
                </div>

                @php
                    $waProvider = $settings['whatsapp_provider'] ?? config('services.whatsapp.provider', 'auto');
                    $waMode = $settings['whatsapp_gateway_mode'] ?? 'live';
                    $smsMode = $settings['sms_gateway_mode'] ?? 'sandbox';
                    $smsProvider = $settings['sms_gateway_provider'] ?? 'fast2sms';
                @endphp
                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">
                            WhatsApp Template Name <span style="color: #86EFAC;">*</span>
                        </label>
                        <input type="text" name="whatsapp_template_name" value="{{ $settings['whatsapp_template_name'] ?? config('services.whatsapp.template_name', 'bhakti_vip_order_confirmed') }}" placeholder="e.g. order_completed_update or bhakti_vip_order_confirmed" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(37,211,102,0.3); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.92rem; font-family: monospace; outline: none;">
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                            Variables: [1] Customer Name, [2] Plan Name, [3] Expiry Date, [4] Amount (₹), [5] Order Ref.
                        </p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">WhatsApp Provider &amp; Mode</label>
                        <div style="display: grid; grid-template-columns: 1fr 140px; gap: 0.6rem;">
                            <select name="whatsapp_provider" style="width: 100%; background: rgba(15,23,42,0.85); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; outline: none;">
                                <option value="auto" {{ $waProvider === 'auto' ? 'selected' : '' }}>Auto (BrandBaba ટોકન હોય તો BrandBaba, નહીંતર Meta Cloud)</option>
                                <option value="brandbaba" {{ $waProvider === 'brandbaba' ? 'selected' : '' }}>BrandBaba (brandbaba.tech/api/v1/send-hsm)</option>
                                <option value="meta_cloud" {{ $waProvider === 'meta_cloud' ? 'selected' : '' }}>Meta Official Cloud API (graph.facebook.com)</option>
                            </select>
                            <select name="whatsapp_gateway_mode" style="width: 100%; background: rgba(15,23,42,0.85); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 0.75rem; font-size: 0.88rem; outline: none;">
                                <option value="live" {{ $waMode === 'live' ? 'selected' : '' }}>Live Mode</option>
                                <option value="sandbox" {{ $waMode === 'sandbox' ? 'selected' : '' }}>Sandbox (Log Only)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Companion SMS Gateway Settings -->
                <div class="admin-form-row" style="margin-top: 1.2rem; margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">SMS Gateway Mode &amp; Provider</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem;">
                            <select name="sms_gateway_mode" style="width: 100%; background: rgba(15,23,42,0.85); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.72rem 0.9rem; font-size: 0.88rem; outline: none;">
                                <option value="sandbox" {{ $smsMode === 'sandbox' ? 'selected' : '' }}>Sandbox (Log Only)</option>
                                <option value="live" {{ $smsMode === 'live' ? 'selected' : '' }}>Live SMS</option>
                            </select>
                            <select name="sms_gateway_provider" style="width: 100%; background: rgba(15,23,42,0.85); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.72rem 0.9rem; font-size: 0.88rem; outline: none;">
                                <option value="fast2sms" {{ $smsProvider === 'fast2sms' ? 'selected' : '' }}>Fast2SMS</option>
                                <option value="msg91" {{ $smsProvider === 'msg91' ? 'selected' : '' }}>MSG91</option>
                                <option value="local" {{ $smsProvider === 'local' ? 'selected' : '' }}>Local Log</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Fast2SMS / SMS API Key (Optional)</label>
                        <input type="password" name="fast2sms_api_key" value="{{ $settings['fast2sms_api_key'] ?? '' }}" placeholder="Fast2SMS Authorization Key" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">BrandBaba API Token (<code style="color: #86EFAC;">wacrm_...</code>)</label>
                        <input type="password" name="brandbaba_api_token" value="{{ $settings['brandbaba_api_token'] ?? config('services.whatsapp.brandbaba_token', '') }}" placeholder="wacrm_xxxxxxxxxxxx" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Template Language Code</label>
                        <input type="text" name="whatsapp_language" value="{{ $settings['whatsapp_language'] ?? config('services.whatsapp.language', 'en') }}" placeholder="en / en_US / gu / hi" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Meta WhatsApp Phone Number ID (Optional)</label>
                        <input type="text" name="whatsapp_phone_number_id" value="{{ $settings['whatsapp_phone_number_id'] ?? config('services.whatsapp.phone_number_id', '') }}" placeholder="e.g. 123456789012345" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Meta Cloud API Access Token (Optional)</label>
                        <input type="password" name="whatsapp_access_token" value="{{ $settings['whatsapp_access_token'] ?? config('services.whatsapp.access_token', '') }}" placeholder="EAAG..." style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>
            </div>

            <!-- Section 2C: Dynamic SEO & LLM AI Search Configuration -->
            <div style="margin-bottom: 2.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1.8rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.8rem; margin-bottom: 1.2rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-magnifying-glass-chart" style="color: #60A5FA; font-size: 1.1rem;"></i>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #93C5FD; text-transform: uppercase; letter-spacing: 0.8px;">
                            ડાયનેમિક SEO &amp; AI/LLM ઓપ્ટિમાઇઝેશન (llms.txt + Sitemap + Schema)
                        </h4>
                    </div>

                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <a href="{{ url('/sitemap.xml') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.72rem;">sitemap.xml</a>
                        <a href="{{ url('/robots.txt') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.72rem;">robots.txt</a>
                        <a href="{{ url('/llms.txt') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.72rem;">llms.txt</a>
                        <a href="{{ url('/llms-full.txt') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.72rem;">llms-full.txt</a>
                    </div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <label style="display: inline-flex; align-items: center; gap: 0.55rem; cursor: pointer; font-size: 0.84rem; color: #E2E8F0; font-weight: 600; background: rgba(96, 165, 250, 0.1); border: 1px solid rgba(96, 165, 250, 0.25); padding: 0.45rem 0.85rem; border-radius: 999px;">
                        <input type="checkbox" name="seo_allow_ai_bots" value="1" {{ ($settings['seo_allow_ai_bots'] ?? '1') !== '0' ? 'checked' : '' }} style="accent-color: #60A5FA; width: 16px; height: 16px;">
                        <span>AI / LLM Crawlers (GPTBot, ClaudeBot, PerplexityBot, Google-Extended) ચાલુ રાખો</span>
                    </label>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Default Meta Description</label>
                        <input type="text" name="seo_default_description" value="{{ $settings['seo_default_description'] ?? 'Aasthavani — Stream authentic Sanatan bhajans, morning temple aartis, Vedic mantras, katha series, and live temple darshan.' }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.88rem; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Default Meta Keywords</label>
                        <input type="text" name="seo_default_keywords" value="{{ $settings['seo_default_keywords'] ?? 'Aasthavani, bhakti music, bhajan, aarti, mantra, live darshan, katha, Sanatan streaming' }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.88rem; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Google Site Verification Meta Code</label>
                        <input type="text" name="seo_google_verification" value="{{ $settings['seo_google_verification'] ?? '' }}" placeholder="Optional Google Search Console code" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.88rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">Robots Index Policy</label>
                        <input type="text" name="seo_robots_policy" value="{{ $settings['seo_robots_policy'] ?? 'index, follow, max-image-preview:large, max-snippet:-1' }}" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.88rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">LLMs.txt Summary (AI Search Brand Knowledge Description)</label>
                    <textarea name="seo_llms_summary" rows="3" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.75rem 1rem; font-size: 0.86rem; outline: none;">{{ $settings['seo_llms_summary'] ?? 'Aasthavani is a Sanatan devotional audio, video katha, and live temple darshan streaming platform operated by PARTH INFOTECH (GSTIN: 24CTYPJ4058C1ZH) in Gujarat, India.' }}</textarea>
                </div>
            </div>

            <!-- Section 3: Dynamic Legal & Policy Pages (CMS) -->
            <div style="margin-bottom: 2.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1.8rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.2rem; flex-wrap: wrap; gap: 0.8rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-file-contract" style="color: var(--gold-primary);"></i>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #FDE68A; text-transform: uppercase; letter-spacing: 0.8px;">
                            {{ __('Legal & Policies') }} (ડાયનેમિક પોલિસી પૃષ્ઠો)
                        </h4>
                    </div>
                    <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                        <a href="{{ route('client.about') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> About Us જુઓ
                        </a>
                        <a href="{{ route('client.privacy') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> ગોપનીયતા નીતિ જુઓ
                        </a>
                        <a href="{{ route('client.terms') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> User Agreement જુઓ
                        </a>
                        <a href="{{ route('client.refund') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> રિફંડ જુઓ
                        </a>
                    </div>
                </div>

                @php $legalCtrl = app(\App\Http\Controllers\Client\LegalController::class); @endphp

                <!-- 0. About Us -->
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">
                        <i class="fa-solid fa-building" style="color: var(--gold-primary); margin-right: 0.3rem;"></i>
                        અમારા વિશે (About Us — PARTH INFOTECH)
                    </label>
                    <textarea name="about_us" rows="5" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.8rem 1rem; font-size: 0.86rem; line-height: 1.6; outline: none; transition: border-color 0.2s;" placeholder="About Us સામગ્રી દાખલ કરો...">{{ $settings['about_us'] ?? $legalCtrl->defaultAboutUs() }}</textarea>
                </div>

                <!-- 1. Privacy Policy -->
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">
                        <i class="fa-solid fa-user-shield" style="color: var(--gold-primary); margin-right: 0.3rem;"></i>
                        ગોપનીયતા નીતિ (Privacy Policy)
                    </label>
                    <textarea name="privacy_policy" rows="6" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.8rem 1rem; font-size: 0.86rem; line-height: 1.6; outline: none; transition: border-color 0.2s;" placeholder="ગોપનીયતા નીતિની સંપૂર્ણ સામગ્રી દાખલ કરો...">{{ $settings['privacy_policy'] ?? $legalCtrl->defaultPrivacyPolicy() }}</textarea>
                </div>

                <!-- 2. Terms and Conditions / User Agreement -->
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">
                        <i class="fa-solid fa-scale-balanced" style="color: var(--gold-primary); margin-right: 0.3rem;"></i>
                        નિયમો અને શરતો (User Agreement &amp; Terms)
                    </label>
                    <textarea name="terms_conditions" rows="6" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.8rem 1rem; font-size: 0.86rem; line-height: 1.6; outline: none; transition: border-color 0.2s;" placeholder="નિયમો અને શરતોની સંપૂર્ણ સામગ્રી દાખલ કરો...">{{ $settings['terms_conditions'] ?? $legalCtrl->defaultUserAgreement() }}</textarea>
                </div>

                <!-- 3. Refund & Cancellation Policy -->
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">
                        <i class="fa-solid fa-hand-holding-dollar" style="color: #34D399; margin-right: 0.3rem;"></i>
                        રિફંડ અને કેન્સલેશન નીતિ (Refund &amp; Cancellation Policy)
                    </label>
                    <textarea name="refund_policy" rows="6" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.8rem 1rem; font-size: 0.86rem; line-height: 1.6; outline: none; transition: border-color 0.2s;" placeholder="રિફંડ અને કેન્સલેશન નીતિની સંપૂર્ણ સામગ્રી દાખલ કરો...">{{ $settings['refund_policy'] ?? $legalCtrl->defaultRefundPolicy() }}</textarea>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                <button type="submit" class="btn-gold" style="padding: 0.75rem 2rem; font-size: 0.95rem;">
                    <i class="fa-solid fa-floppy-disk"></i> {{ __('Save Settings') }}
                </button>
            </div>
        </form>

        <!-- Standalone Quick Test Forms: WhatsApp Template & SMS Diagnostics -->
        <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-subtle); display: grid; gap: 1.2rem;">
            <form method="POST" action="{{ route('admin.settings.test_whatsapp') }}" style="display: flex; flex-wrap: wrap; align-items: end; gap: 1rem; justify-content: space-between;">
                @csrf
                <div style="flex: 1; min-width: 240px;">
                    <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">
                        <i class="fa-brands fa-whatsapp" style="color: #25D366;"></i> ટેસ્ટ WhatsApp ટેમ્પલેટ મોકલો (Test Phone)
                    </label>
                    <input type="text" name="test_whatsapp_phone" value="{{ old('test_whatsapp_phone', '9876543210') }}" placeholder="10-digit mobile or 91XXXXXXXXXX" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.65rem 1rem; font-size: 0.9rem; outline: none;">
                </div>
                <button type="submit" class="btn-outline-sm" style="padding: 0.7rem 1.4rem; font-size: 0.85rem; border-color: rgba(37, 211, 102, 0.45); color: #86EFAC;">
                    <i class="fa-solid fa-paper-plane"></i> ટેમ્પલેટ ટેસ્ટ કરો
                </button>
            </form>

            <form method="POST" action="{{ route('admin.settings.test_sms') }}" style="display: flex; flex-wrap: wrap; align-items: end; gap: 1rem; justify-content: space-between;">
                @csrf
                <div style="flex: 1; min-width: 240px;">
                    <label style="display: block; font-size: 0.84rem; color: #CBD5E1; margin-bottom: 0.4rem; font-weight: 600;">
                        <i class="fa-solid fa-comment-sms" style="color: #60A5FA;"></i> ટેસ્ટ SMS મોકલો (Test SMS Phone)
                    </label>
                    <input type="text" name="test_sms_phone" value="{{ old('test_sms_phone', '9876543210') }}" placeholder="10-digit mobile number" style="width: 100%; background: rgba(255,255,255,0.035); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: white; padding: 0.65rem 1rem; font-size: 0.9rem; outline: none;">
                </div>
                <button type="submit" class="btn-outline-sm" style="padding: 0.7rem 1.4rem; font-size: 0.85rem; border-color: rgba(96, 165, 250, 0.45); color: #93C5FD;">
                    <i class="fa-solid fa-paper-plane"></i> SMS ટેસ્ટ કરો
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
