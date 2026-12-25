<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\CmsPage;
use Illuminate\Database\Seeder;

class LegalComplianceSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'platform_name' => ['Aasthavani', 'general'],
            'company_legal_name' => ['PARTH INFOTECH', 'general'],
            'registered_office_address' => ['First Floor, Shop Plot No.2, Shop No.2F, M.H.Desai Complex, Deodar, District: Vav Tharad, Gujarat - 385330', 'general'],
            'contact_email' => ['help@aasthavani.com', 'general'],
            'support_email' => ['help@aasthavani.com', 'general'],
            'support_phone' => ['+91 97240 85965', 'general'],
            'support_hours' => ['9:00 AM to 6:00 PM (Monday – Saturday)', 'general'],
            'grievance_officer_name' => ['Parthkumar Joshi', 'general'],
            'grievance_officer_designation' => ['Grievance Officer', 'general'],
            'grievance_review_officer' => ['Parthkumar Joshi', 'general'],
            'grievance_email' => ['grievance@aasthavani.com', 'general'],
            'grievance_phone' => ['9909828644', 'general'],
            'grievance_working_days' => ['Monday – Saturday', 'general'],
            'grievance_working_hours' => ['9:00 AM to 6:00 PM', 'general'],
            'business_timezone' => ['Asia/Kolkata', 'general'],
        ];

        foreach ($defaults as $key => [$val, $group]) {
            if (AppSetting::get($key) === null || trim((string) AppSetting::get($key)) === '') {
                AppSetting::set($key, $val, $group);
            }
        }

        $company = AppSetting::get('company_legal_name') ?: 'PARTH INFOTECH';
        $address = AppSetting::get('registered_office_address') ?: 'First Floor, Shop Plot No.2, Shop No.2F, M.H.Desai Complex, Deodar, District: Vav Tharad, Gujarat - 385330';
        $supportEmail = AppSetting::get('support_email') ?: 'help@aasthavani.com';
        $grievanceEmail = AppSetting::get('grievance_email') ?: 'grievance@aasthavani.com';
        $grievancePhone = AppSetting::get('grievance_phone') ?: '9909828644';
        $officerName = AppSetting::get('grievance_officer_name') ?: 'Parthkumar Joshi';
        $workingDays = AppSetting::get('grievance_working_days') ?: 'Monday – Saturday';
        $workingHours = AppSetting::get('grievance_working_hours') ?: '9:00 AM to 6:00 PM';
        $effectiveDate = '2026-12-24';

        $pages = [
            'about-us' => [
                'title' => 'About Us',
                'seo_title' => 'About Us — Aasthavani',
                'seo_description' => 'Learn about Aasthavani digital devotional streaming platform operated by PARTH INFOTECH.',
                'content' => "<h2>About Aasthavani</h2><p><strong>Aasthavani</strong> is a digital devotional content platform operated by <strong>{$company}</strong>, offering curated bhajans, aartis, mantras, stotras, spiritual series, live temple darshan streams, devotional wallpapers, and ringtones.</p><p>All content on Aasthavani is curated and published by our editorial team for peaceful, distraction-free spiritual listening and viewing.</p><p><strong>Registered Office:</strong> {$address}</p>",
            ],
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'seo_title' => 'Privacy Policy — Aasthavani',
                'seo_description' => 'How Aasthavani and PARTH INFOTECH collect, process, and protect personal data.',
                'content' => "<h2>Privacy Policy</h2><p>This Privacy Policy explains how <strong>{$company}</strong> collects, uses, and protects your information when you use <strong>Aasthavani</strong>.</p><h3>1. Information We Collect</h3><ul><li>Account details such as your mobile number, name, and optional email address.</li><li>Device and playback preferences required to deliver streaming and manage device limits.</li><li>Subscription and payment transaction references processed via authorized payment gateways (Razorpay / PhonePe). We do not store full card numbers, CVV, UPI PINs, or OTPs.</li></ul><h3>2. Your Rights</h3><p>You may request correction or deletion of your personal data by contacting <a href=\"mailto:{$supportEmail}\">{$supportEmail}</a> or using the in-app account deletion option.</p>",
            ],
            'terms-conditions' => [
                'title' => 'Terms & Conditions',
                'seo_title' => 'Terms & Conditions — Aasthavani',
                'seo_description' => 'Terms of Service governing access to Aasthavani digital devotional services.',
                'content' => "<h2>Terms &amp; Conditions</h2><p>By accessing or using <strong>Aasthavani</strong>, operated by <strong>{$company}</strong>, you agree to these Terms &amp; Conditions.</p><ul><li>Aasthavani provides digital devotional audio, video, wallpapers, and ringtones for personal, non-commercial use.</li><li>Users may not redistribute, resell, or scrape platform media assets.</li><li>Governing Law: Laws of India. Registered Office: {$address}.</li></ul>",
            ],
            'refund-policy' => [
                'title' => 'Refund Policy',
                'seo_title' => 'Refund Policy — Aasthavani',
                'seo_description' => 'Refund rules for Aasthavani digital subscriptions.',
                'content' => "<h2>Refund Policy</h2><p>Aasthavani provides instant-access digital devotional services. Subscription fees are generally non-refundable once digital access is activated, except in verified cases of duplicate charges or failed/erroneous debits.</p><p>Approved refunds are processed back to the original payment method. For assistance, write to <a href=\"mailto:{$supportEmail}\">{$supportEmail}</a> with your transaction reference.</p>",
            ],
            'cancellation-policy' => [
                'title' => 'Cancellation Policy',
                'seo_title' => 'Cancellation Policy — Aasthavani',
                'seo_description' => 'How to cancel Monthly AutoPay and Yearly plans on Aasthavani.',
                'content' => "<h2>Cancellation Policy</h2><ul><li><strong>Monthly AutoPay Subscriptions:</strong> You may cancel your recurring AutoPay mandate at any time before the next billing date from the app or your UPI/payment app.</li><li><strong>Yearly One-Time Plans:</strong> Yearly plans are one-time purchases and do not auto-renew.</li><li>After cancellation, your VIP access continues until the end of the current paid period.</li></ul>",
            ],
            'delivery-policy' => [
                'title' => 'Delivery Policy',
                'seo_title' => 'Digital Delivery Policy — Aasthavani',
                'seo_description' => 'Instant digital delivery policy for Aasthavani services.',
                'content' => "<h2>Digital Service Delivery Policy</h2><p>Aasthavani offers exclusively <strong>digital products and services</strong>. No physical goods are shipped.</p><p>Upon successful payment confirmation, VIP subscription entitlements and digital access are activated immediately inside your Aasthavani account.</p>",
            ],
            'subscription-terms' => [
                'title' => 'Subscription Terms',
                'seo_title' => 'Subscription Terms — Aasthavani',
                'seo_description' => 'Monthly AutoPay and Yearly One-Time subscription terms on Aasthavani.',
                'content' => "<h2>Subscription Terms</h2><ul><li><strong>Monthly AutoPay Plan:</strong> Recurring monthly billing via authorized payment mandate until cancelled.</li><li><strong>Yearly One-Time Plan:</strong> Single upfront payment for annual access with no automatic renewal.</li><li>Introductory trial offers (where applicable) apply once per user/account.</li></ul>",
            ],
            'grievance-redressal' => [
                'title' => 'Grievance Redressal',
                'seo_title' => 'Grievance Redressal Policy — Aasthavani',
                'seo_description' => 'Grievance Officer details and complaint redressal workflow for Aasthavani.',
                'content' => "<h2>Grievance Redressal Policy</h2><h3>1. Grievance Officer</h3><ul><li><strong>Name:</strong> {$officerName}</li><li><strong>Designation:</strong> Grievance Officer</li><li><strong>Company:</strong> {$company}</li><li><strong>Email:</strong> <a href=\"mailto:{$grievanceEmail}\">{$grievanceEmail}</a></li><li><strong>Phone:</strong> {$grievancePhone}</li><li><strong>Address:</strong> {$address}</li><li><strong>Working Hours:</strong> {$workingHours} ({$workingDays})</li></ul><h3>2. What You Can Complain About</h3><ul><li>Failed, duplicate, or incorrect payments</li><li>Refunds and cancellations</li><li>AutoPay debits or AutoPay mandate cancellation</li><li>Service, delivery, login, or account problems</li><li>Misleading information on the platform</li><li>Use, correction, or deletion of personal data</li><li>Copyright or content-related concerns</li></ul><h3>3. How to Complain</h3><p>Submit a grievance in-app or email <a href=\"mailto:{$grievanceEmail}\">{$grievanceEmail}</a> with subject <strong>\"Grievance\"</strong>, including your name, registered mobile/email, problem description, and transaction ID/date/amount (for payment issues). <strong>Security Warning:</strong> Never share your OTP, UPI PIN, password, CVV, or full card number.</p><h3>4. Response Targets</h3><p>We aim to acknowledge complaints within 24 hours, provide a first reply within 5 business days, and resolve grievances within 1 month of receipt.</p><h3>5. Review Process</h3><p>If you are not satisfied with the resolution, you may request a review citing your complaint reference number. Reviews are handled by <strong>{$officerName}</strong>.</p>",
            ],
            'contact-us' => [
                'title' => 'Contact Us',
                'seo_title' => 'Contact Us — Aasthavani',
                'seo_description' => 'Contact Aasthavani support and PARTH INFOTECH registered office.',
                'content' => "<h2>Contact Us</h2><ul><li><strong>Company:</strong> {$company}</li><li><strong>Support Email:</strong> <a href=\"mailto:{$supportEmail}\">{$supportEmail}</a></li><li><strong>Grievance Email:</strong> <a href=\"mailto:{$grievanceEmail}\">{$grievanceEmail}</a></li><li><strong>Support Hours:</strong> {$workingHours} ({$workingDays})</li><li><strong>Registered Office:</strong> {$address}</li></ul>",
            ],
            'cookie-policy' => [
                'title' => 'Cookie Policy',
                'seo_title' => 'Cookie Policy — Aasthavani',
                'seo_description' => 'How Aasthavani and PARTH INFOTECH use essential and preference cookies.',
                'content' => "<h2>Cookie Policy</h2><p>This Cookie Policy explains how <strong>{$company}</strong> uses cookies and similar browser storage technologies on <strong>Aasthavani</strong>.</p><h3>1. Types of Cookies We Use</h3><ul><li><strong>Essential &amp; Security Cookies:</strong> Required for secure authentication, CSRF protection, and session integrity.</li><li><strong>Preference Cookies:</strong> Remember your selected language (<code>app_locale</code>) and basic playback/display preferences.</li><li><strong>Payment Gateway Cookies:</strong> Set by authorized payment partners (such as Razorpay / PhonePe) only during checkout to prevent fraud and verify transactions.</li></ul><h3>2. Managing Cookies</h3><p>You can control or clear cookies from your browser settings. Disabling essential cookies may affect login, checkout, or security features.</p><p>For questions about this Cookie Policy, contact <a href=\"mailto:{$supportEmail}\">{$supportEmail}</a>.</p>",
            ],
        ];

        foreach ($pages as $slug => $meta) {
            CmsPage::firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $meta['title'],
                    'content' => $meta['content'],
                    'seo_title' => $meta['seo_title'],
                    'seo_description' => $meta['seo_description'],
                    'is_published' => true,
                    'is_system_page' => true,
                    'effective_at' => $effectiveDate,
                    'published_at' => now(),
                ]
            );
        }
    }
}
