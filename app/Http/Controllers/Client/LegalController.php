<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\CmsPage;

class LegalController extends Controller
{
    /**
     * About Us Page
     */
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
     * Refund & Cancellation Policy Page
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
        if ($raw !== strip_tags($raw)) {
            return $raw;
        }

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

    public function defaultAboutUs(): string
    {
        $supportEmail = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone = e(AppSetting::get('support_phone') ?: '+91 97240 85965');

        return <<<HTML
<p class="text-xs uppercase tracking-widest text-accent font-semibold mb-2">Dream It. Experience Devotion. Aasthavani by PARTH INFOTECH</p>
<h2>1. Who We Are</h2>
<p><strong>Aasthavani</strong> is a dedicated digital devotional audio, video, and live temple darshan streaming platform operated by <strong>PARTH INFOTECH</strong> (Proprietor: <strong>PARTHKUMAR AMARATBHAI JOSHI</strong>, GSTIN: <strong>24CTYPJ4058C1ZH</strong>), operating under the IT &amp; Digital Software Services industry from Gujarat, India.</p>
<p>We bring authentic Sanatan devotional bhajans, morning &amp; evening temple aartis, sacred mantras, chalisa, stotras, spiritual kathas, and live darshan streams into a single, distraction-free experience for families and devotees worldwide.</p>

<h2>2. What Makes Aasthavani Special</h2>
<p>No complex setup or scattered playlists — start listening or watching sacred content on mobile app or web in seconds:</p>
<ul>
    <li><strong>Curated Bhajans, Aartis &amp; Kathas:</strong> Handpicked audio albums and video series featuring renowned devotional singers, saints, and temple traditions.</li>
    <li><strong>Live Temple Aarti &amp; Darshan:</strong> Real-time temple broadcast schedules and high-definition live darshan feeds so you never miss daily darshan.</li>
    <li><strong>Multi-Language Experience:</strong> Seamlessly switch between Gujarati, Hindi, Sanskrit, and English interfaces.</li>
    <li><strong>Simple Single VIP Membership:</strong> Start with our accessible <strong>&#8377;5 for 1-Day VIP Trial</strong> (auto-renews at &#8377;599/month, cancel anytime) for full ad-free access across HD video &amp; studio-quality audio.</li>
</ul>

<h2>3. Frequently Asked Questions (FAQs)</h2>
<ul>
    <li><strong>What is the purpose of Aasthavani?</strong> Aasthavani enables devotees and households to stream verified bhajans, aartis, mantras, kathas, and live temple darshan seamlessly across Web and Mobile.</li>
    <li><strong>Who operates Aasthavani?</strong> The platform, software infrastructure, and billing are officially operated by <strong>PARTH INFOTECH</strong> (Registered Proprietorship in Deodar, District Vav Tharad, Gujarat — GSTIN: <strong>24CTYPJ4058C1ZH</strong>).</li>
    <li><strong>How can I contact support?</strong> You can reach our support desk at <a href="mailto:{$supportEmail}">{$supportEmail}</a> or call <strong>{$supportPhone}</strong>.</li>
</ul>
HTML;
    }

    public function defaultPrivacyPolicy(): string
    {
        $supportEmail = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone = e(AppSetting::get('support_phone') ?: '+91 97240 85965');

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>Effective Date:</strong> 18th November 2026 &nbsp;|&nbsp; <strong>Entity:</strong> PARTH INFOTECH (Aasthavani)</p>

<h3>1. Introduction</h3>
<p>Welcome to <strong>Aasthavani</strong>, operated by <strong>PARTH INFOTECH</strong> (Proprietor: <strong>PARTHKUMAR AMARATBHAI JOSHI</strong>). We value your privacy and are committed to protecting your personal information. This Privacy Policy outlines how we collect, use, store, and safeguard your data when you use our mobile application and website.</p>

<h3>2. Information We Collect</h3>
<ul>
    <li><strong>Personal Information:</strong> Name, 10-digit mobile number (used for OTP authentication &amp; WhatsApp order confirmations), email address (optional), and language preferences.</li>
    <li><strong>Payment Information:</strong> Subscription and trial checkout transactions (&#8377;5 introductory VIP trial and &#8377;599/month renewals) processed securely via PCI-DSS compliant third-party payment gateways (Razorpay / PhonePe). Card numbers and UPI PINs are never stored on our servers.</li>
    <li><strong>Device Information:</strong> IP address, browser/device type, operating system, and active device identifiers to optimize HD/Audio playback and session security.</li>
    <li><strong>Usage Data:</strong> Recently played tracks, saved playlists, favorites, and playback progress synced to your account.</li>
</ul>

<h3>3. How We Use Your Information</h3>
<ul>
    <li>Account authentication via SMS/OTP and single-click profile access.</li>
    <li>Processing VIP subscription orders, recurring mandates, and instant WhatsApp order template confirmations.</li>
    <li>Personalized devotional recommendations, playlists, and daily live aarti reminders.</li>
    <li>Platform performance analytics, fraud prevention, and customer support resolution.</li>
</ul>

<h3>4. Sharing Your Information</h3>
<ul>
    <li><strong>Trusted Service Providers:</strong> Cloud hosting, payment processors (Razorpay / PhonePe), SMS OTP providers, and WhatsApp Business API messaging gateways solely to deliver platform functionality.</li>
    <li><strong>Legal Obligations:</strong> Disclosed only when strictly required by applicable Indian law or lawful government/regulatory request.</li>
</ul>
<p>We <strong>never sell</strong> devotee personal data to third-party advertisers.</p>

<h3>5. Data Security</h3>
<p>All communications are encrypted using industry-standard HTTPS/TLS transport encryption, password/OTP hashes, and signed streaming URLs to protect user accounts and media integrity.</p>

<h3>6. Cookies and Tracking</h3>
<p>Essential session and preference cookies are used to remember your selected language, theme mode, and active playback queue. You may manage cookie preferences anytime through your browser settings.</p>

<h3>7. Your Rights &amp; Account Deletion</h3>
<ul>
    <li>Access, review, or update your profile details directly inside your Profile settings.</li>
    <li>Permanently delete your account, active subscriptions, and personal profile data at any time via the <strong>Delete Account</strong> option in your Profile or Mobile App, or by writing to support.</li>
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
<p class="text-xs text-ink-muted mb-4"><strong>User Agreement &amp; Terms of Service (નિયમો અને શરતો)</strong> &nbsp;|&nbsp; <strong>Operator:</strong> PARTH INFOTECH</p>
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
    <li>Aasthavani offers select free devotional tracks alongside our paid <strong>Aasthavani VIP Membership</strong>.</li>
    <li>Eligible first-time devotees may activate a <strong>&#8377;5 1-Day VIP Introductory Trial</strong>, which transitions to <strong>&#8377;599/month recurring billing</strong> unless cancelled prior to renewal.</li>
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
        $supportEmail = e(AppSetting::get('support_email') ?: 'support@aasthavani.com');
        $supportPhone = e(AppSetting::get('support_phone') ?: '+91 97240 85965');

        return <<<HTML
<p class="text-xs text-ink-muted mb-4"><strong>રિફંડ નીતિ (Refund &amp; Cancellation Policy)</strong> &nbsp;|&nbsp; <strong>Entity:</strong> PARTH INFOTECH</p>
<p><strong>Aasthavani</strong> (operated by <strong>PARTH INFOTECH</strong>, GSTIN: <strong>24CTYPJ4058C1ZH</strong>) is a digital devotional streaming subscription platform. Users can start with our low-cost <strong>&#8377;5 1-Day VIP Trial</strong> to evaluate all premium features before recurring <strong>&#8377;599/month</strong> billing begins.</p>
<p>Please review the plan details carefully prior to authorizing checkout. By completing any payment or AutoPay mandate on Aasthavani, you agree to our User Agreement and this Refund Policy.</p>

<h3>1. Refunds</h3>
<ul>
    <li>Because digital VIP access, ad-free HD video streaming, and premium audio libraries are provisioned immediately upon payment confirmation, completed subscription charges (including partially unused billing periods) are generally <strong>non-refundable</strong>.</li>
    <li>Refunds will not be issued for subjective dissatisfaction after using VIP features, except as required under applicable Indian consumer law.</li>
    <li><strong>Duplicate Debit / Technical Error:</strong> In the rare event of a duplicate transaction or failed activation where your account was debited twice, contact our support team within <strong>3 working days</strong> with your Order Reference ID / UPI or Razorpay/PhonePe payment proof. Verified duplicate charges are refunded to the original payment source within <strong>5 to 7 working days</strong>.</li>
</ul>

<h3>2. Cancellations (Recurring AutoPay / Monthly Plan)</h3>
<ul>
    <li>You may cancel your VIP subscription or recurring AutoPay renewal at any time from your <strong>Account Profile</strong> or <strong>VIP Pricing</strong> page.</li>
    <li>Cancellation stops all future monthly debits (&#8377;599/month) immediately.</li>
    <li>Upon cancellation, your VIP streaming access remains active until the end of your current paid period; no partial refunds are issued for remaining days.</li>
</ul>

<h3>3. Support &amp; Payment Assistance</h3>
<p>For refund inquiries, duplicate debit verification, or billing support, contact <strong>PARTH INFOTECH</strong>:<br>
Email: <a href="mailto:{$supportEmail}">{$supportEmail}</a> &nbsp;|&nbsp; Phone: <strong>{$supportPhone}</strong><br>
Address: First Floor, Shop No 3G &amp; 3F, M H Desai Complex, Deodar Road, Deodar, District: Vav Tharad, Gujarat - 385330, India.</p>
HTML;
    }
}
