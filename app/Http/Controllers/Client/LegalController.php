<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\CmsPage;
use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class LegalController extends Controller
{
    public function contact()
    {
        $supportEmail = (string) (AppSetting::get('support_email') ?: AppSetting::get('contact_email') ?: 'support@aasthavani.com');
        $supportPhone = (string) (AppSetting::get('support_phone') ?: '+91 97240 85965');
        $supportHours = (string) (AppSetting::get('support_hours') ?: '10:00 AM – 7:00 PM IST (Monday – Saturday)');

        return view('client.contact', compact('supportEmail', 'supportPhone', 'supportHours'));
    }

    public function submitContact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|min:10|max:4000',
        ]);

        $user = Auth::user();
        $ticketRef = 'SUP-' . strtoupper(Str::random(8));

        SupportRequest::create([
            'ticket_reference' => $ticketRef,
            'user_id' => $user?->id,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? $user?->phone,
            'email' => $data['email'] ?? $user?->email,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        return back()->with('success', "Thank you! Your support ticket {$ticketRef} has been created. We will respond within 24 hours.");
    }

    /**
     * About Us Page
     */
    protected function planTrialPrice(): string   { return (string) (\App\Models\Plan::where('slug','bhakti-vip')->value('trial_price') ?? '5'); }
    protected function planRecurringPrice(): string { return (string) (\App\Models\Plan::where('slug','bhakti-vip')->value('price') ?? '599'); }
    protected function planTrialDays(): string     { return (string) (\App\Models\Plan::where('slug','bhakti-vip')->value('trial_duration_days') ?? '1'); }
    protected function planInterval(): string      { return (string) (\App\Models\Plan::where('slug','bhakti-vip')->value('billing_interval') ?? 'monthly'); }
    protected function planDurationDays(): string  { return (string) (\App\Models\Plan::where('slug','bhakti-vip')->value('duration_days') ?? '30'); }

    public function about()
    {
        return $this->renderLegalView(
            'about_us',
            'about-us',
            __('About Us'),
            'about',
            $this->defaultAboutUs()
        );
    }

    /**
     * Privacy Policy Page
     */
    public function privacy()
    {
        return $this->renderLegalView(
            'privacy_policy',
            'privacy-policy',
            __('Privacy Policy'),
            'privacy',
            $this->defaultPrivacyPolicy()
        );
    }

    /**
     * User Agreement / Terms & Conditions Page
     */
    public function terms()
    {
        return $this->renderLegalView(
            'terms_conditions',
            'terms-conditions',
            __('Terms & Conditions') . ' (User Agreement)',
            'terms',
            $this->defaultUserAgreement()
        );
    }

    /**
     * Refund Policy Page
     */
    public function refund()
    {
        return $this->renderLegalView(
            'refund_policy',
            'refund-policy',
            __('Refund Policy'),
            'refund',
            $this->defaultRefundPolicy()
        );
    }

    /**
     * Dedicated Cancellation Policy Page
     */
    public function cancellation()
    {
        return $this->renderLegalView(
            'cancellation_policy',
            'cancellation-policy',
            'Cancellation Policy',
            'cancellation',
            $this->defaultCancellationPolicy()
        );
    }

    /**
     * Digital Service Delivery Policy Page
     */
    public function delivery()
    {
        return $this->renderLegalView(
            'delivery_policy',
            'delivery-policy',
            'Digital Service Delivery Policy',
            'delivery',
            $this->defaultDeliveryPolicy()
        );
    }

    /**
     * Subscription & Recurring AutoPay Mandate Terms Page
     */
    public function subscriptionTerms()
    {
        return $this->renderLegalView(
            'subscription_terms',
            'subscription-terms',
            'Subscription & AutoPay Terms',
            'subscription-terms',
            $this->defaultSubscriptionTerms()
        );
    }

    /**
     * Grievance Redressal Officer Page (IT Rules / DPDP / RBI Compliance)
     */
    public function grievance()
    {
        return $this->renderLegalView(
            'grievance_redressal',
            'grievance-redressal',
            'Grievance Redressal',
            'grievance',
            $this->defaultGrievanceRedressal()
        );
    }

    /**
     * Resolve content dynamically from Admin AppSettings -> CmsPage -> Structured Default.
     */
    protected function renderLegalView(
        string $settingKey,
        string $slug,
        string $defaultTitle,
        string $activeTab,
        string $defaultContent
    ) {
        $page = CmsPage::where('slug', $slug)->first();
        $customContent = trim((string) AppSetting::get($settingKey));
        $cmsContent = $page ? trim((string) $page->content) : '';

        $rawContent = $customContent !== ''
            ? $customContent
            : ($cmsContent !== '' ? $cmsContent : $defaultContent);

        $title = ($page && trim((string) $page->title) !== '') ? $page->title : $defaultTitle;
        $content = $this->formatLegalHtml($rawContent);

        return view('client.legal', compact('title', 'content', 'activeTab'));
    }

    /**
     * Convert plain markdown entered in Admin Settings into clean HTML while leaving structured HTML untouched.
     */
    protected function formatLegalHtml(string $raw): string
    {
        if ($raw === strip_tags($raw)) {
            $lines = preg_split('/\r?\n/', $raw) ?: [];
            $html = [];
            $inList = false;

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '') {
                    if ($inList) {
                        $html[] = '</ul>';
                        $inList = false;
                    }
                    continue;
                }
                if (str_starts_with($trimmed, '### ')) {
                    if ($inList) {
                        $html[] = '</ul>';
                        $inList = false;
                    }
                    $html[] = '<h3>' . e(substr($trimmed, 4)) . '</h3>';
                } elseif (str_starts_with($trimmed, '- ')) {
                    if (! $inList) {
                        $html[] = '<ul>';
                        $inList = true;
                    }
                    $bullet = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e(substr($trimmed, 2)));
                    $html[] = '<li>' . $bullet . '</li>';
                } else {
                    if ($inList) {
                        $html[] = '</ul>';
                        $inList = false;
                    }
                    $para = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($trimmed));
                    $html[] = '<p>' . $para . '</p>';
                }
            }
            if ($inList) {
                $html[] = '</ul>';
            }
            return implode("\n", $html);
        }

        // Strict DOMDocument allowlist sanitization (immune to unquoted attrs, entity obfuscation, /onclick)
        $allowedTags = ['p', 'br', 'a', 'strong', 'em', 'b', 'i', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'span', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
        $allowedAttrs = ['href', 'class', 'target', 'rel'];

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__san_root">' . $raw . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $dom->getElementById('__san_root');
        if (! $root) {
            return e(strip_tags($raw));
        }

        $sanitizeNode = function (\DOMNode $node) use (&$sanitizeNode, $allowedTags, $allowedAttrs) {
            $children = [];
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }
            foreach ($children as $child) {
                if ($child instanceof \DOMElement) {
                    $tag = strtolower($child->tagName);
                    if (! in_array($tag, $allowedTags, true)) {
                        $child->parentNode?->removeChild($child);
                        continue;
                    }
                    $attrNames = [];
                    foreach ($child->attributes as $attr) {
                        $attrNames[] = $attr->name;
                    }
                    foreach ($attrNames as $name) {
                        $lower = strtolower($name);
                        if (! in_array($lower, $allowedAttrs, true)) {
                            $child->removeAttribute($name);
                            continue;
                        }
                        if ($lower === 'href') {
                            $val = html_entity_decode(trim($child->getAttribute($name)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            $valNoCtrl = preg_replace('/[\x00-\x20\x7f]+/', '', $val) ?? '';
                            if (! preg_match('~^(https?://|mailto:|/|#)~i', $valNoCtrl)) {
                                $child->setAttribute($name, '#');
                            }
                        }
                    }
                    $sanitizeNode($child);
                } elseif ($child instanceof \DOMComment) {
                    $child->parentNode?->removeChild($child);
                }
            }
        };

        $sanitizeNode($root);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }

    public function defaultAboutUs(): string
    {
        $supportEmail  = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone  = e(AppSetting::get('support_phone') ?: '+91 97240 85965');
        // F-07 FIX: pricing pulled dynamically from plans table — no hardcoded amounts.
        $trialPrice    = $this->planTrialPrice();
        $trialDays     = $this->planTrialDays();
        $recurringPrice = $this->planRecurringPrice();
        $interval      = $this->planInterval();

        return <<<HTML
<p class="text-xs uppercase tracking-widest text-accent font-semibold mb-2">Aasthavani by PARTH INFOTECH</p>
<h2>1. Who We Are</h2>
<p><strong>Aasthavani</strong> is a dedicated digital devotional audio, video, and live temple darshan streaming platform operated by <strong>PARTH INFOTECH</strong> (Proprietor: <strong>PARTHKUMAR AMARATBHAI JOSHI</strong>, GSTIN: <strong>24CTYPJ4058C1ZH</strong>), Gujarat, India.</p>
<p>We bring authentic Sanatan devotional bhajans, morning &amp; evening temple aartis, sacred mantras, chalisa, stotras, spiritual kathas, and live darshan streams into a single, distraction-free experience for families and devotees worldwide.</p>

<h2>2. What Makes Aasthavani Special</h2>
<ul>
    <li><strong>Curated Bhajans, Aartis &amp; Kathas:</strong> Handpicked audio albums and video series featuring renowned devotional singers, saints, and temple traditions.</li>
    <li><strong>Live Temple Aarti &amp; Darshan:</strong> Real-time temple broadcast schedules and HD live darshan feeds.</li>
    <li><strong>Multi-Language Experience:</strong> Gujarati, Hindi, Sanskrit, and English interfaces.</li>
    <li><strong>Simple VIP Membership:</strong> Start with our <strong>&#8377;{$trialPrice} {$trialDays}-Day VIP Trial</strong>, then &#8377;{$recurringPrice}/{$interval} (GST inclusive, cancel anytime) for full ad-free access across 4 devices.</li>
</ul>

<h2>3. Frequently Asked Questions</h2>
<ul>
    <li><strong>Who operates Aasthavani?</strong> <strong>PARTH INFOTECH</strong> (Registered Proprietorship in Deodar, District Vav Tharad, Gujarat — GSTIN: <strong>24CTYPJ4058C1ZH</strong>).</li>
    <li><strong>What is the VIP plan price?</strong> &#8377;{$trialPrice} for {$trialDays}-day trial, then &#8377;{$recurringPrice}/{$interval} recurring, inclusive of 18% GST.</li>
    <li><strong>How can I contact support?</strong> Email <a href="mailto:{$supportEmail}">{$supportEmail}</a> or call <strong>{$supportPhone}</strong>.</li>
</ul>
HTML;
    }

    public function defaultPrivacyPolicy(): string
    {
        $supportEmail = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone = e(AppSetting::get('support_phone') ?: '+91 97240 85965');

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>Effective Date:</strong> 18th November 2026 &nbsp;|&nbsp; <strong>Version:</strong> v1.1 (Updated 11th December 2026) &nbsp;|&nbsp; <strong>Entity:</strong> PARTH INFOTECH (Aasthavani)</p>

<h3>1. Introduction</h3>
<p>Welcome to <strong>Aasthavani</strong>, operated by <strong>PARTH INFOTECH</strong> (Proprietor: <strong>PARTHKUMAR AMARATBHAI JOSHI</strong>). We value your privacy and are committed to protecting your personal information in accordance with the Digital Personal Data Protection Act, 2023 (India). This Privacy Policy outlines how we collect, use, retain, disclose, and safeguard your data.</p>

<h3>2. Information We Collect</h3>
<ul>
    <li><strong>Personal Information:</strong> Name, 10-digit mobile number (used for OTP authentication &amp; WhatsApp order confirmations), email address (optional), and language preferences.</li>
    <li><strong>Payment Information:</strong> Subscription and trial checkout transactions (&#8377;3 1-Day VIP Trial and &#8377;699 every 3 months / 90 days renewals) processed securely via PCI-DSS compliant third-party payment gateways (Razorpay / PhonePe). Card numbers and UPI PINs are never stored on our servers.</li>
    <li><strong>Device Information:</strong> IP address, browser/device type, operating system, and active device identifiers to enforce plan device limits and optimize playback security.</li>
    <li><strong>Usage Data:</strong> Recently played tracks, saved playlists, favorites, and playback progress synced to your account.</li>
</ul>

<h3>3. How We Use Your Information</h3>
<ul>
    <li>Account authentication via SMS/OTP and single-click profile access.</li>
    <li>Processing VIP subscription orders, recurring mandates, refunds, and instant WhatsApp order template confirmations.</li>
    <li>Personalized devotional recommendations, playlists, and daily live aarti reminders.</li>
    <li>Platform performance analytics, fraud prevention, and customer support resolution.</li>
</ul>

<h3>4. Sub-Processors &amp; Data Sharing</h3>
<ul>
    <li><strong>Payment Gateways:</strong> Razorpay Software Pvt Ltd and PhonePe Pvt Ltd (for checkout, AutoPay e-mandates, and refunds).</li>
    <li><strong>Messaging &amp; OTP Delivery:</strong> Fast2SMS (SMS OTP alerts), Meta WhatsApp Cloud API &amp; BrandBaba (transactional order/renewal notifications when enabled).</li>
    <li><strong>UI Fonts &amp; Infrastructure:</strong> Cloud hosting providers and locally bundled / system Google Fonts typography.</li>
    <li><strong>Legal Obligations:</strong> Disclosed only when strictly required by applicable Indian law or lawful government/regulatory request.</li>
</ul>
<p>We <strong>never sell</strong> devotee personal data to third-party advertisers.</p>

<h3>5. Data Security &amp; Retention</h3>
<p>All communications are encrypted using industry-standard HTTPS/TLS transport encryption, hashed OTP/trial claims, and HMAC-signed streaming URLs. Active account data is retained while your account remains active; accounting &amp; GST payment records are retained up to 8 years as required by Indian tax law; playback history is cleared immediately upon self-service account deletion.</p>

<h3>6. Cookies and Tracking</h3>
<p>Essential session and preference cookies are used to remember your selected language, theme mode, and active playback queue. You may manage cookie preferences anytime through your browser settings.</p>

<h3>7. Your Rights, Data Export &amp; Account Deletion</h3>
<ul>
    <li>Access, review, or update your profile details directly inside your Profile settings.</li>
    <li>Export a machine-readable JSON copy of your personal data anytime via <a href="/profile/export-data">Download My Data</a> inside your Profile.</li>
    <li>Permanently delete your account, active subscriptions, and personal profile data at any time via the <strong>Delete Account</strong> option in your Profile or Mobile App, or by contacting our Grievance Officer.</li>
    <li>Opt out of optional promotional notifications in app settings.</li>
</ul>

<h3>8. Third-Party Links</h3>
<p>Our platform may reference external payment portals or third-party links. We are not responsible for the independent privacy practices of external websites.</p>

<h3>9. Children's Privacy</h3>
<p>Account registration and paid VIP subscriptions are intended for adults (18 years and older) or minors using the devotional streaming service under parental/guardian supervision. We do not knowingly collect personal registration data from children without guardian consent.</p>

<h3>10. Changes to This Privacy Policy</h3>
<p>We may update this Privacy Policy periodically to reflect legal or service updates. The latest effective version is always published on this page.</p>

<h3>11. Contact Us</h3>
<p>For privacy inquiries or data requests, contact <strong>PARTH INFOTECH</strong>:<br>
Email: <a href="mailto:{$supportEmail}">{$supportEmail}</a> &nbsp;|&nbsp; Phone: <strong>{$supportPhone}</strong><br>
Address: First Floor, Shop No 3G &amp; 3F, M H Desai Complex, Deodar Road, Deodar, District: Vav Tharad, Gujarat - 385330, India.</p>
HTML;
    }

    public function defaultUserAgreement(): string
    {
        $supportEmail = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone = e(AppSetting::get('support_phone') ?: '+91 97240 85965');

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>User Agreement &amp; Terms of Service (નિયમો અને શરતો)</strong> &nbsp;|&nbsp; <strong>Version:</strong> v1.1 (Updated 11th December 2026) &nbsp;|&nbsp; <strong>Operator:</strong> PARTH INFOTECH</p>
<p>Welcome to <strong>Aasthavani</strong>! By accessing or using our mobile application and website operated by <strong>PARTH INFOTECH</strong> (Proprietor: <strong>PARTHKUMAR AMARATBHAI JOSHI</strong>), you agree to be legally bound by the terms set out in this User Agreement. If you disagree with any part of these terms, you must not use our services.</p>

<h3>1. Acceptance of Terms</h3>
<p>Your registration or continued use of Aasthavani confirms that you have read, understood, and agreed to comply with this User Agreement, our <a href="/privacy-policy">Privacy Policy</a>, and our <a href="/refund-policy">Refund Policy</a>.</p>

<h3>2. Account Registration</h3>
<ul>
    <li>To access personalized features and VIP Membership, you must register and maintain an active account using a valid mobile number.</li>
    <li>You are responsible for maintaining accurate account information and safeguarding your session access.</li>
    <li>Paid membership registration and billing authorization require you to be at least 18 years of age.</li>
</ul>

<h3>3. User Conduct</h3>
<ul>
    <li>All devotional audio, bhajans, aartis, kathas, and live streams are licensed strictly for personal, non-commercial spiritual listening and viewing.</li>
    <li>Do not upload, post, or transmit content that is hateful, violent, obscene, defamatory, or offensive to religious sentiments.</li>
    <li>Do not impersonate any individual, saint, temple authority, or entity.</li>
    <li>Do not use automated bots, scrapers, scripts, or stream-ripping tools to download, redistribute, or rebroadcast platform content.</li>
    <li>Do not interfere with servers, signed streaming URLs, payment webhooks, or platform security controls.</li>
</ul>

<h3>4. Subscription and Billing</h3>
<ul>
    <li>Aasthavani offers select free devotional tracks alongside our single paid <strong>Aasthavani VIP Membership</strong>.</li>
    <li>Eligible first-time devotees may activate a <strong>&#8377;3 1-Day VIP Introductory Trial</strong>, which transitions to <strong>&#8377;699 every 3 months (90 days, quarterly recurring billing inclusive of applicable GST)</strong> unless cancelled prior to renewal.</li>
    <li>By initiating checkout or AutoPay mandate authorization, you agree to the displayed plan charges and GST-compliant billing terms.</li>
    <li>You may cancel future recurring renewals anytime from your Profile or Pricing page.</li>
</ul>

<h3>5. Intellectual Property</h3>
<p>All software code, UI designs, audio/video streams, artwork, playlists, and brand trademarks on Aasthavani are the intellectual property of <strong>PARTH INFOTECH</strong> or its content licensors. Unauthorized copying, commercial exhibition, or redistribution is strictly prohibited.</p>

<h3>6. Termination</h3>
<p><strong>PARTH INFOTECH</strong> reserves the right to suspend or terminate accounts that violate this User Agreement or engage in payment fraud/content piracy. You may permanently delete your own account at any time via Profile settings.</p>

<h3>7. Limitation of Liability</h3>
<p>Aasthavani services are provided on an "as-is" and "as-available" basis. To the fullest extent permitted by law, <strong>PARTH INFOTECH</strong> is not liable for indirect, incidental, or network-related service interruptions.</p>

<h3>8. Governing Law &amp; Jurisdiction</h3>
<p>This User Agreement shall be governed by and construed in accordance with the laws of <strong>India</strong>. All disputes shall be subject to the exclusive jurisdiction of the competent courts in <strong>Deodar / District Vav Tharad (Banaskantha Region), Gujarat, India</strong>.</p>

<h3>9. Contact Us</h3>
<p>For legal or agreement queries, email <a href="mailto:{$supportEmail}">{$supportEmail}</a> or call <strong>{$supportPhone}</strong>.<br>
<strong>PARTH INFOTECH</strong> (GSTIN: <strong>24CTYPJ4058C1ZH</strong>) — First Floor, Shop No 3G &amp; 3F, M H Desai Complex, Deodar, District: Vav Tharad, Gujarat - 385330.</p>
HTML;
    }

    public function defaultRefundPolicy(): string
    {
        $supportEmail   = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone   = e(AppSetting::get('support_phone') ?: '+91 97240 85965');
        $trialPrice     = $this->planTrialPrice();
        $recurringPrice = $this->planRecurringPrice();
        $interval       = $this->planInterval();

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>Refund Policy</strong> &nbsp;|&nbsp; <strong>Version:</strong> v1.2 &nbsp;|&nbsp; <strong>Entity:</strong> PARTH INFOTECH</p>
<p><strong>Aasthavani</strong> (operated by <strong>PARTH INFOTECH</strong>, GSTIN: <strong>24CTYPJ4058C1ZH</strong>) is a digital devotional streaming subscription platform. Users can start with our low-cost <strong>&#8377;{$trialPrice} 1-Day VIP Trial</strong> to evaluate all premium features before the recurring <strong>&#8377;{$recurringPrice}/{$interval}</strong> billing begins.</p>

<h3>1. Refunds</h3>
<ul>
    <li>Because digital VIP access is provisioned immediately upon payment confirmation, completed subscription charges are generally <strong>non-refundable</strong>.</li>
    <li><strong>Duplicate Debit / Technical Error:</strong> Contact support within <strong>3 working days</strong> with your Order Reference ID. Verified duplicate charges are refunded within <strong>5–7 working days</strong>.</li>
</ul>

<h3>2. Cancellations</h3>
<ul>
    <li>Cancel anytime from <strong>Account Profile</strong> or the <strong>VIP Pricing</strong> page.</li>
    <li>Cancellation stops all future &#8377;{$recurringPrice}/{$interval} debits immediately.</li>
    <li>VIP access remains active until the end of the current paid period — no partial refunds for remaining days.</li>
</ul>

<h3>3. Support</h3>
<p>Email: <a href="mailto:{$supportEmail}">{$supportEmail}</a> &nbsp;|&nbsp; Phone: <strong>{$supportPhone}</strong> (Mon–Sat, 10:00 AM – 7:00 PM IST)<br>
Address: First Floor, Shop No 3G &amp; 3F, M H Desai Complex, Deodar Road, Deodar, District: Vav Tharad, Gujarat - 385330, India.</p>
HTML;
    }

    public function defaultCancellationPolicy(): string
    {
        $supportEmail   = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone   = e(AppSetting::get('support_phone') ?: '+91 97240 85965');
        $recurringPrice = $this->planRecurringPrice();
        $interval       = $this->planInterval();
        $trialDays      = $this->planTrialDays();
        $trialPrice     = $this->planTrialPrice();

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>Cancellation Policy</strong> &nbsp;|&nbsp; <strong>Version:</strong> v1.2 &nbsp;|&nbsp; <strong>Entity:</strong> PARTH INFOTECH</p>
<h3>1. How to Cancel</h3>
<ul>
    <li><strong>Self-Service:</strong> Log in to <a href="/plans-pricing">VIP Pricing</a> or <a href="/profile">Account Profile</a> and click <strong>Cancel Membership</strong>. AutoPay mandate is cancelled immediately.</li>
    <li><strong>Support Assisted:</strong> Email <a href="mailto:{$supportEmail}">{$supportEmail}</a> or call <strong>{$supportPhone}</strong> at least 24 hours before your renewal date.</li>
</ul>
<h3>2. Effect of Cancellation</h3>
<ul>
    <li>No further charges of <strong>&#8377;{$recurringPrice}/{$interval}</strong> will be debited after cancellation.</li>
    <li>You retain VIP access until the end of your current paid period (either end of your &#8377;{$trialPrice} {$trialDays}-day trial or current billing cycle).</li>
    <li>You may re-subscribe at the standard &#8377;{$recurringPrice}/{$interval} rate at any time.</li>
</ul>
HTML;
    }

    public function defaultDeliveryPolicy(): string
    {
        $supportEmail   = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $trialPrice     = $this->planTrialPrice();
        $recurringPrice = $this->planRecurringPrice();
        $interval       = $this->planInterval();

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>Digital Service Delivery Policy</strong> &nbsp;|&nbsp; <strong>Version:</strong> v1.2 &nbsp;|&nbsp; <strong>Entity:</strong> PARTH INFOTECH</p>
<h3>1. Instant Digital Provisioning</h3>
<p><strong>Aasthavani</strong> delivers 100% digital streaming (devotional audio, 4K katha videos, and live temple darshan). No physical shipping.</p>
<ul>
    <li>Upon verified payment of your <strong>&#8377;{$trialPrice} 1-Day Trial</strong> or <strong>&#8377;{$recurringPrice}/{$interval}</strong>, VIP access is activated instantly (typically under 3 seconds).</li>
    <li>A digital Order Receipt is immediately accessible on the Thank-You screen, inside Account Profile, and via WhatsApp when enabled.</li>
</ul>
<h3>2. Activation Delays</h3>
<p>If bank confirmation takes longer, our Razorpay/PhonePe webhooks automatically reconcile and activate your account upon settlement. Write to <a href="mailto:{$supportEmail}">{$supportEmail}</a> with your Order Reference ID for assistance.</p>
HTML;
    }

    public function defaultSubscriptionTerms(): string
    {
        $trialPrice     = $this->planTrialPrice();
        $trialDays      = $this->planTrialDays();
        $recurringPrice = $this->planRecurringPrice();
        $interval       = $this->planInterval();
        $durationDays   = $this->planDurationDays();

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>Subscription &amp; AutoPay Mandate Terms</strong> &nbsp;|&nbsp; <strong>Version:</strong> v1.2 &nbsp;|&nbsp; <strong>Entity:</strong> PARTH INFOTECH</p>
<h3>1. Plan Structure</h3>
<ul>
    <li><strong>Single All-Access Plan:</strong> Aasthavani VIP Membership.</li>
    <li><strong>Introductory Trial:</strong> <strong>&#8377;{$trialPrice} for {$trialDays} day</strong>, eligible once per user account and unique mobile number.</li>
    <li><strong>Recurring Billing:</strong> Automatically transitions to <strong>&#8377;{$recurringPrice} every {$durationDays} days ({$interval})</strong> unless cancelled before the trial ends.</li>
    <li><strong>Tax Disclosure:</strong> Displayed prices are inclusive of applicable 18% GST under GSTIN <strong>24CTYPJ4058C1ZH</strong>.</li>
    <li><strong>Device Allowance:</strong> Up to <strong>4 registered devices</strong> under one household account.</li>
</ul>
<h3>2. RBI E-Mandate Compliance</h3>
<p>When authorizing UPI AutoPay or Card Recurring Mandate through Razorpay/PhonePe, pre-debit notifications are sent per RBI guidelines. You retain 1-tap self-cancellation inside <a href="/profile">Account Profile</a> and <a href="/plans-pricing">Plans &amp; Pricing</a>.</p>
HTML;
    }

    public function defaultGrievanceRedressal(): string
    {
        $supportEmail = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone = e(AppSetting::get('support_phone') ?: '+91 97240 85965');

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>Grievance Redressal Officer &amp; Customer Escalation</strong> &nbsp;|&nbsp; <strong>Version:</strong> v1.1</p>
<p>In compliance with the Information Technology (Intermediary Guidelines and Digital Media Ethics Code) Rules, 2021, Digital Personal Data Protection Act, and RBI Payment Intermediary guidelines, PARTH INFOTECH has designated the following Grievance Officer for Aasthavani:</p>
<ul>
    <li><strong>Grievance Officer:</strong> Parthkumar Amaratbhai Joshi (Proprietor, PARTH INFOTECH)</li>
    <li><strong>Email:</strong> <a href="mailto:{$supportEmail}">{$supportEmail}</a></li>
    <li><strong>Phone / Helpline:</strong> <strong>{$supportPhone}</strong> (Monday – Saturday, 10:00 AM – 7:00 PM IST)</li>
    <li><strong>Registered Office:</strong> First Floor, Shop No 3G &amp; 3F, M H Desai Complex, Deodar Road, Deodar, District: Vav Tharad, Gujarat - 385330, India</li>
</ul>
<h3>Service Level Commitments</h3>
<ul>
    <li><strong>Acknowledgement:</strong> Within 24 hours with a tracked ticket reference (<code>SUP-...</code>) via our <a href="/contact-us">Contact Us</a> desk or email.</li>
    <li><strong>Resolution SLA:</strong> Within 15 business days from receipt (duplicate payment &amp; refund cases prioritized within 5–7 working days).</li>
</ul>
HTML;
    }
}
