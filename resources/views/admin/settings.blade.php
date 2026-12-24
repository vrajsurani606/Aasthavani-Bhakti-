@extends('layouts.admin')

@section('title', __('Settings'))
@section('header_title', __('Settings'))

@section('content')
<div style="width: 100%;">
    <div class="glass-card" style="padding: 2.2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 1.2rem;">
            <div>
                <h3 style="font-family: var(--font-heading); font-size: 1.35rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                    {{ __('Settings') }}
                </h3>
                <p style="font-size: 0.85rem; color: var(--text-sub); margin-top: 0.2rem;">
                    Centralized management for streaming, security, SMS/WhatsApp, SEO, and payment gateways.
                </p>
            </div>
            <span class="status-pill status-active">
                <i class="fa-solid fa-shield-halved"></i> Secure Config
            </span>
        </div>

        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf

            <!-- Section 1: General Platform Configuration -->
            <div style="margin-bottom: 2.2rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.2rem;">
                    <i class="fa-solid fa-globe" style="color: var(--gold-primary);"></i>
                    <h4 style="font-size: 0.95rem; font-weight: 800; color: var(--gold-primary); text-transform: uppercase; letter-spacing: 0.8px;">
                        General Platform Details
                    </h4>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label class="admin-label">Platform Title</label>
                        <input type="text" name="platform_name" value="{{ $settings['platform_name'] ?? 'Aasthavani' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='var(--border-subtle)'">
                    </div>

                    <div>
                        <label class="admin-label">Helpline / Support Email</label>
                        <input type="email" name="contact_email" value="{{ $settings['contact_email'] ?? 'support@aasthavani.com' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='var(--border-subtle)'">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label class="admin-label">Support Phone Number</label>
                        <input type="text" name="support_phone" value="{{ $settings['support_phone'] ?? '+91 97240 85965' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='var(--border-subtle)'">
                    </div>

                    <div>
                        <label class="admin-label">Signed Stream Expiry (Minutes)</label>
                        <input type="number" name="stream_expiry_minutes" value="{{ $settings['stream_expiry_minutes'] ?? '30' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='var(--border-subtle)'">
                    </div>
                </div>

                <div style="margin-top: 1rem;">
                    <label class="admin-label">App / Login Footer Text (Copyright &amp; Company Legal Note)</label>
                    <textarea name="footer_text" rows="3" placeholder="© 2026 Aasthavani&#10;(Aasthavani Technologies Private Limited)" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; outline: none; transition: border-color 0.2s; resize: vertical;" onfocus="this.style.borderColor='var(--gold-primary)'" onblur="this.style.borderColor='var(--border-subtle)'">{{ $settings['footer_text'] ?? '' }}</textarea>
                    <div style="font-size: 0.74rem; color: var(--text-sub); margin-top: 0.3rem;">
                        Served via <code>GET /api/v1/footer</code> for the mobile login screen and app footer.
                    </div>
                </div>
            </div>

            <!-- Section 2: Security & Payment Configuration -->
            <div style="margin-bottom: 2.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1.8rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.2rem;">
                    <i class="fa-solid fa-credit-card" style="color: #059669;"></i>
                    <h4 style="font-size: 0.95rem; font-weight: 800; color: #059669; text-transform: uppercase; letter-spacing: 0.8px;">
                        Razorpay &amp; Payment Gateway Configuration
                    </h4>
                </div>

                <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(52, 211, 153, 0.25); border-radius: 12px; padding: 0.95rem 1.1rem; margin-bottom: 1.2rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.8rem;">
                    <div>
                        <div style="font-size: 0.78rem; font-weight: 700; color: #059669; margin-bottom: 0.3rem;">
                            <i class="fa-solid fa-bolt"></i> Active Webhook Endpoints (CSRF Exempt — Auto User + Order + Plan + WhatsApp)
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
                            <code id="webhookEndpointUrl" style="font-size: 0.8rem; color: var(--text-heading); background: var(--bg-input); border: 1px solid var(--border-subtle); padding: 0.25rem 0.55rem; border-radius: 6px; display: inline-block;">{{ url('/api/v1/payments/webhook') }}</code>
                            <code style="font-size: 0.8rem; color: #2563EB; background: var(--bg-input); border: 1px solid var(--border-subtle); padding: 0.25rem 0.55rem; border-radius: 6px; display: inline-block;">{{ url('/payment/api/webhook') }}</code>
                        </div>
                        <div style="font-size: 0.74rem; color: var(--text-sub); margin-top: 0.35rem;">
                            Razorpay Events: <span style="color: var(--text-heading); font-weight: 600;">payment.captured, order.paid, subscription.activated, subscription.charged</span> | PhonePe: <span style="color: var(--text-heading); font-weight: 600;">order.completed, subscription.setup.order.completed, subscription.redemption.order.completed</span>
                        </div>
                    </div>
                    <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('webhookEndpointUrl').textContent.trim()); this.textContent='Copied ✓';" class="btn-outline-sm" style="font-size: 0.76rem; white-space: nowrap;">
                        <i class="fa-regular fa-copy"></i> Copy URL
                    </button>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Razorpay Key ID</label>
                        <input type="text" name="razorpay_key_id" value="{{ $settings['razorpay_key_id'] ?? config('services.razorpay.key_id', '') }}" placeholder="rzp_live_..." style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Razorpay Key Secret</label>
                        <input type="password" name="razorpay_key_secret" value="" autocomplete="new-password" placeholder="{{ !empty($settings['razorpay_key_secret']) || !empty(config('services.razorpay.key_secret')) ? 'Configured (leave blank to keep existing)' : 'Enter Razorpay Key Secret' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Razorpay Webhook Secret</label>
                        <input type="password" name="razorpay_webhook_secret" value="" autocomplete="new-password" placeholder="{{ !empty($settings['razorpay_webhook_secret']) || !empty(config('services.razorpay.webhook_secret')) ? 'Configured (leave blank to keep existing)' : 'Enter Razorpay Webhook Secret' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">PhonePe Salt Key (API Refunds)</label>
                        <input type="password" name="phonepe_salt_key" value="" autocomplete="new-password" placeholder="{{ !empty($settings['phonepe_salt_key']) || !empty(config('services.phonepe.salt_key')) ? 'Configured (leave blank to keep existing)' : 'Enter PhonePe Salt Key' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">PhonePe Webhook Username (Authorization SHA256)</label>
                        <input type="text" name="phonepe_webhook_username" value="{{ $settings['phonepe_webhook_username'] ?? config('services.phonepe.webhook_username', '') }}" placeholder="e.g. your_webhook_user" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">PhonePe Webhook Password</label>
                        <input type="password" name="phonepe_webhook_password" value="" autocomplete="new-password" placeholder="{{ !empty($settings['phonepe_webhook_password']) || !empty(config('services.phonepe.webhook_password')) ? 'Configured (leave blank to keep existing)' : 'Enter PhonePe Webhook Password' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>
            </div>

            <!-- Section 2B: WhatsApp Order Template Notification -->
            <div style="margin-bottom: 2.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1.8rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.8rem; margin-bottom: 1.2rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-brands fa-whatsapp" style="color: #16A34A; font-size: 1.15rem;"></i>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #16A34A; text-transform: uppercase; letter-spacing: 0.8px;">
                            WhatsApp Order Template Notification (Webhook Triggered)
                        </h4>
                    </div>

                    <label style="display: inline-flex; align-items: center; gap: 0.55rem; cursor: pointer; font-size: 0.84rem; color: var(--text-heading); font-weight: 600; background: rgba(22, 163, 74, 0.08); border: 1px solid rgba(22, 163, 74, 0.25); padding: 0.45rem 0.85rem; border-radius: 999px;">
                        <input type="checkbox" name="whatsapp_enabled" value="1" {{ ($settings['whatsapp_enabled'] ?? '1') !== '0' ? 'checked' : '' }} style="accent-color: #16A34A; width: 16px; height: 16px;">
                        <span>Enable WhatsApp on Webhook Orders</span>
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
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">
                            WhatsApp Template Name <span style="color: #059669;">*</span>
                        </label>
                        <input type="text" name="whatsapp_template_name" value="{{ $settings['whatsapp_template_name'] ?? config('services.whatsapp.template_name', 'bhakti_vip_order_confirmed') }}" placeholder="e.g. order_completed_update or bhakti_vip_order_confirmed" style="width: 100%; background: var(--bg-input); border: 1px solid rgba(37,211,102,0.3); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.92rem; font-family: monospace; outline: none;">
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                            Variables: [1] Customer Name, [2] Plan Name, [3] Expiry Date, [4] Amount (₹), [5] Order Ref.
                        </p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">WhatsApp Provider &amp; Mode</label>
                        <div style="display: grid; grid-template-columns: 1fr 140px; gap: 0.6rem;">
                            <select name="whatsapp_provider" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; outline: none;">
                                <option value="auto" {{ $waProvider === 'auto' ? 'selected' : '' }}>Auto (BrandBaba if token set, else Meta Cloud)</option>
                                <option value="brandbaba" {{ $waProvider === 'brandbaba' ? 'selected' : '' }}>BrandBaba (brandbaba.tech/api/v1/send-hsm)</option>
                                <option value="meta_cloud" {{ $waProvider === 'meta_cloud' ? 'selected' : '' }}>Meta Official Cloud API (graph.facebook.com)</option>
                            </select>
                            <select name="whatsapp_gateway_mode" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 0.75rem; font-size: 0.88rem; outline: none;">
                                <option value="live" {{ $waMode === 'live' ? 'selected' : '' }}>Live Mode</option>
                                <option value="sandbox" {{ $waMode === 'sandbox' ? 'selected' : '' }}>Sandbox (Log Only)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Companion SMS Gateway Settings -->
                <div class="admin-form-row" style="margin-top: 1.2rem; margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">SMS Gateway Mode &amp; Provider</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem;">
                            <select name="sms_gateway_mode" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.72rem 0.9rem; font-size: 0.88rem; outline: none;">
                                <option value="sandbox" {{ $smsMode === 'sandbox' ? 'selected' : '' }}>Sandbox (Log Only)</option>
                                <option value="live" {{ $smsMode === 'live' ? 'selected' : '' }}>Live SMS</option>
                            </select>
                            <select name="sms_gateway_provider" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.72rem 0.9rem; font-size: 0.88rem; outline: none;">
                                <option value="fast2sms" {{ $smsProvider === 'fast2sms' ? 'selected' : '' }}>Fast2SMS</option>
                                <option value="msg91" {{ $smsProvider === 'msg91' ? 'selected' : '' }}>MSG91</option>
                                <option value="local" {{ $smsProvider === 'local' ? 'selected' : '' }}>Local Log</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Fast2SMS / SMS API Key &amp; DLT Template ID</label>
                        <input type="password" name="fast2sms_api_key" value="" autocomplete="new-password" placeholder="{{ !empty($settings['fast2sms_api_key']) ? 'Configured (leave blank to keep existing)' : 'Fast2SMS Authorization Key' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none; margin-bottom: 0.5rem;">
                        <input type="text" name="fast2sms_dlt_template_id" value="{{ $settings['fast2sms_dlt_template_id'] ?? '' }}" placeholder="Fast2SMS DLT Template ID (Optional for live DLT route)" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.65rem 1rem; font-size: 0.85rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">BrandBaba API Token (<code style="color: #059669;">wacrm_...</code>)</label>
                        <input type="password" name="brandbaba_api_token" value="" autocomplete="new-password" placeholder="{{ !empty($settings['brandbaba_api_token']) || !empty(config('services.whatsapp.brandbaba_token')) ? 'Configured (leave blank to keep existing)' : 'wacrm_xxxxxxxxxxxx' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Template Language Code</label>
                        <input type="text" name="whatsapp_language" value="{{ $settings['whatsapp_language'] ?? config('services.whatsapp.language', 'en') }}" placeholder="en / en_US / gu / hi" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Meta WhatsApp Phone Number ID (Optional)</label>
                        <input type="text" name="whatsapp_phone_number_id" value="{{ $settings['whatsapp_phone_number_id'] ?? config('services.whatsapp.phone_number_id', '') }}" placeholder="e.g. 123456789012345" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Meta Cloud API Access Token (Optional)</label>
                        <input type="password" name="whatsapp_access_token" value="" autocomplete="new-password" placeholder="{{ !empty($settings['whatsapp_access_token']) || !empty(config('services.whatsapp.access_token')) ? 'Configured (leave blank to keep existing)' : 'EAAG...' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.9rem; font-family: monospace; outline: none;">
                    </div>
                </div>
            </div>

            <!-- Section 2C: Dynamic SEO & LLM AI Search Configuration -->
            <div style="margin-bottom: 2.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1.8rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.8rem; margin-bottom: 1.2rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-magnifying-glass-chart" style="color: #2563EB; font-size: 1.1rem;"></i>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #2563EB; text-transform: uppercase; letter-spacing: 0.8px;">
                            Dynamic SEO &amp; AI/LLM Optimization (llms.txt + Sitemap + Schema)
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
                    <label style="display: inline-flex; align-items: center; gap: 0.55rem; cursor: pointer; font-size: 0.84rem; color: var(--text-heading); font-weight: 600; background: rgba(37, 99, 235, 0.08); border: 1px solid rgba(37, 99, 235, 0.25); padding: 0.45rem 0.85rem; border-radius: 999px;">
                        <input type="checkbox" name="seo_allow_ai_bots" value="1" {{ ($settings['seo_allow_ai_bots'] ?? '1') !== '0' ? 'checked' : '' }} style="accent-color: #2563EB; width: 16px; height: 16px;">
                        <span>Allow AI / LLM Crawlers (GPTBot, ClaudeBot, PerplexityBot, Google-Extended)</span>
                    </label>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Default Meta Description</label>
                        <input type="text" name="seo_default_description" value="{{ $settings['seo_default_description'] ?? 'Aasthavani — Stream authentic Sanatan bhajans, morning temple aartis, Vedic mantras, katha series, and live temple darshan.' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.88rem; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Default Meta Keywords</label>
                        <input type="text" name="seo_default_keywords" value="{{ $settings['seo_default_keywords'] ?? 'Aasthavani, bhakti music, bhajan, aarti, mantra, live darshan, katha, Sanatan streaming' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.88rem; outline: none;">
                    </div>
                </div>

                <div class="admin-form-row" style="margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Google Site Verification Meta Code</label>
                        <input type="text" name="seo_google_verification" value="{{ $settings['seo_google_verification'] ?? '' }}" placeholder="Optional Google Search Console code" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.88rem; font-family: monospace; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">Robots Index Policy</label>
                        <input type="text" name="seo_robots_policy" value="{{ $settings['seo_robots_policy'] ?? 'index, follow, max-image-preview:large, max-snippet:-1' }}" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.88rem; font-family: monospace; outline: none;">
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 0.84rem; color: var(--text-sub); margin-bottom: 0.4rem; font-weight: 600;">LLMs.txt Summary (AI Search Brand Knowledge Description)</label>
                    <textarea name="seo_llms_summary" rows="3" style="width: 100%; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; color: var(--text-heading); padding: 0.75rem 1rem; font-size: 0.86rem; outline: none;">{{ $settings['seo_llms_summary'] ?? 'Aasthavani is a Sanatan devotional audio, video katha, and live temple darshan streaming platform operated by PARTH INFOTECH (GSTIN: 24CTYPJ4058C1ZH) in Gujarat, India.' }}</textarea>
                </div>
            </div>

            <!-- Section 3: Dynamic Legal & Policy Pages (CMS) -->
            <div style="margin-bottom: 2.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1.8rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.2rem; flex-wrap: wrap; gap: 0.8rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-file-contract" style="color: var(--gold-primary);"></i>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: var(--gold-primary); text-transform: uppercase; letter-spacing: 0.8px;">
                            {{ __('Legal & Policies') }} (Dynamic Policy Pages)
                        </h4>
                    </div>
                    <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                        <a href="{{ route('client.about') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> View About Us
                        </a>
                        <a href="{{ route('client.privacy') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> View Privacy Policy
                        </a>
                        <a href="{{ route('client.terms') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> View User Agreement
                        </a>
                        <a href="{{ route('client.refund') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> View Refund Policy
                        </a>
                        <a href="{{ route('client.cancellation') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Cancellation
                        </a>
                        <a href="{{ route('client.delivery') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Delivery
                        </a>
                        <a href="{{ route('client.subscription_terms') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> AutoPay Terms
                        </a>
                        <a href="{{ route('client.grievance') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Grievance
                        </a>
                    </div>
                </div>

                @php $legalCtrl = app(\App\Http\Controllers\Client\LegalController::class); @endphp

                <!-- 0. About Us -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="admin-label">
                        <i class="fa-solid fa-building" style="color: var(--gold-primary); margin-right: 0.3rem;"></i>
                        About Us — PARTH INFOTECH
                    </label>
                    <textarea name="about_us" rows="5" class="admin-control" placeholder="Enter About Us content...">{{ $settings['about_us'] ?? $legalCtrl->defaultAboutUs() }}</textarea>
                </div>

                <!-- 1. Privacy Policy -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="admin-label">
                        <i class="fa-solid fa-user-shield" style="color: var(--gold-primary); margin-right: 0.3rem;"></i>
                        Privacy Policy
                    </label>
                    <textarea name="privacy_policy" rows="6" class="admin-control" placeholder="Enter full Privacy Policy content...">{{ $settings['privacy_policy'] ?? $legalCtrl->defaultPrivacyPolicy() }}</textarea>
                </div>

                <!-- 2. Terms and Conditions / User Agreement -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="admin-label">
                        <i class="fa-solid fa-scale-balanced" style="color: var(--gold-primary); margin-right: 0.3rem;"></i>
                        User Agreement &amp; Terms
                    </label>
                    <textarea name="terms_conditions" rows="6" class="admin-control" placeholder="Enter full Terms & Conditions content...">{{ $settings['terms_conditions'] ?? $legalCtrl->defaultUserAgreement() }}</textarea>
                </div>

                <!-- 3. Refund & Cancellation Policy -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="admin-label">
                        <i class="fa-solid fa-hand-holding-dollar" style="color: #059669; margin-right: 0.3rem;"></i>
                        Refund Policy
                    </label>
                    <textarea name="refund_policy" rows="6" class="admin-control" placeholder="Enter full Refund Policy content...">{{ $settings['refund_policy'] ?? $legalCtrl->defaultRefundPolicy() }}</textarea>
                </div>

                <!-- 4. Cancellation Policy -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="admin-label">
                        <i class="fa-solid fa-ban" style="color: #DC2626; margin-right: 0.3rem;"></i>
                        Cancellation Policy
                    </label>
                    <textarea name="cancellation_policy" rows="5" class="admin-control" placeholder="Enter Cancellation Policy...">{{ $settings['cancellation_policy'] ?? $legalCtrl->defaultCancellationPolicy() }}</textarea>
                </div>

                <!-- 5. Digital Delivery Policy -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="admin-label">
                        <i class="fa-solid fa-bolt" style="color: #2563EB; margin-right: 0.3rem;"></i>
                        Digital Service Delivery Policy
                    </label>
                    <textarea name="delivery_policy" rows="5" class="admin-control" placeholder="Enter Digital Delivery Policy...">{{ $settings['delivery_policy'] ?? $legalCtrl->defaultDeliveryPolicy() }}</textarea>
                </div>

                <!-- 6. Subscription & AutoPay Terms -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="admin-label">
                        <i class="fa-solid fa-repeat" style="color: var(--gold-primary); margin-right: 0.3rem;"></i>
                        Subscription &amp; AutoPay Terms
                    </label>
                    <textarea name="subscription_terms" rows="5" class="admin-control" placeholder="Enter AutoPay Mandate Terms...">{{ $settings['subscription_terms'] ?? $legalCtrl->defaultSubscriptionTerms() }}</textarea>
                </div>

                <!-- 7. Grievance Redressal -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="admin-label">
                        <i class="fa-solid fa-gavel" style="color: var(--gold-primary); margin-right: 0.3rem;"></i>
                        Grievance Redressal
                    </label>
                    <textarea name="grievance_redressal" rows="5" class="admin-control" placeholder="Enter Grievance Officer & Redressal details...">{{ $settings['grievance_redressal'] ?? $legalCtrl->defaultGrievanceRedressal() }}</textarea>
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
                    <label class="admin-label">
                        <i class="fa-brands fa-whatsapp" style="color: #16A34A;"></i> Send Test WhatsApp Template (Test Phone)
                    </label>
                    <input type="text" name="test_whatsapp_phone" value="{{ old('test_whatsapp_phone') }}" placeholder="Enter 10-digit mobile or 91XXXXXXXXXX" class="admin-control">
                </div>
                <button type="submit" class="btn-outline-sm" style="padding: 0.7rem 1.4rem; font-size: 0.85rem; border-color: rgba(22, 163, 74, 0.45); color: #16A34A;">
                    <i class="fa-solid fa-paper-plane"></i> Test Template
                </button>
            </form>

            <form method="POST" action="{{ route('admin.settings.test_sms') }}" style="display: flex; flex-wrap: wrap; align-items: end; gap: 1rem; justify-content: space-between;">
                @csrf
                <div style="flex: 1; min-width: 240px;">
                    <label class="admin-label">
                        <i class="fa-solid fa-comment-sms" style="color: #2563EB;"></i> Send Test SMS (Test SMS Phone)
                    </label>
                    <input type="text" name="test_sms_phone" value="{{ old('test_sms_phone') }}" placeholder="Enter 10-digit mobile number" class="admin-control">
                </div>
                <button type="submit" class="btn-outline-sm" style="padding: 0.7rem 1.4rem; font-size: 0.85rem; border-color: rgba(37, 99, 235, 0.45); color: #2563EB;">
                    <i class="fa-solid fa-paper-plane"></i> Test SMS
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
