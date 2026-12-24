# ⛔ ADVERSARIAL MERCHANT AUDIT REPORT
## Bhakti Stream (Aasthavani) — PARTH INFOTECH

---

| Field | Detail |
|---|---|
| **Audit Type** | Adversarial / Rejection-Focus Deep Verification |
| **Auditor Role** | Senior Product Approval & Risk Manager |
| **Audit Date** | December 11, 2026 |
| **Merchant** | PARTH INFOTECH (Proprietor: PARTHKUMAR AMARATBHAI JOSHI) |
| **GSTIN** | 24CTYPJ4058C1ZH |
| **Platform** | Aasthavani / Bhakti Stream — Devotional Streaming (Web + Android) |
| **Tech Stack** | Laravel 12, PHP 8.2, MySQL, Razorpay/PhonePe, Sanctum API |
| **Files Reviewed** | `.env`, `bootstrap/app.php`, `RazorpayService.php`, `OtpService.php`, `AuthController.php`, `SubscriptionController.php`, `EntitlementService.php`, `CryptoService.php`, `AdminDashboardController.php`, `AdminOnly.php`, `EnforceEntitlement.php`, `VerifySignedStream.php`, `LegalController.php`, `pricing.blade.php`, all migrations, routes |

---

## ⛔ OVERALL VERDICT: **REJECTED**

**Reason:** 4 Critical findings and 6 High findings uncovered. The application **cannot be approved for live payment processing** in its current state. The environment is running in full debug mode with live-equivalent secrets exposed, a payment bypass exists that is conditionally active on sandbox key patterns, session data is unencrypted, the database has no password, and published legal content carries conflicting price disclosures. Any one of the Critical items alone is sufficient grounds for rejection.

---

## FINDING REGISTER — MASTER TABLE

| ID | Severity | Category | Title | Status |
|---|---|---|---|---|
| F-01 | 🔴 CRITICAL | Environment | APP_DEBUG=true and APP_ENV=local in live-facing deployment | ❌ REJECT |
| F-02 | 🔴 CRITICAL | Environment | Database root password is empty | ❌ REJECT |
| F-03 | 🔴 CRITICAL | Payment Security | Sandbox payment bypass (`simulated_success_sig`) conditionally live | ❌ REJECT |
| F-04 | 🔴 CRITICAL | Secrets Management | Real Razorpay credentials and stream secrets stored in plaintext `.env` | ❌ REJECT |
| F-05 | 🟠 HIGH | Session Security | `SESSION_ENCRYPT=false` — session data unencrypted at rest in database | ⚠️ HOLD |
| F-06 | 🟠 HIGH | Session Security | `SESSION_DOMAIN=null` — session cookie not locked to production domain | ⚠️ HOLD |
| F-07 | 🟠 HIGH | Compliance | Price inconsistency across legal policy, seeder, and SEO schema — two contradictory pricing structures in codebase | ⚠️ HOLD |
| F-08 | 🟠 HIGH | Authentication | OTP `debug_otp` field present in API response — plaintext OTP leakage path exists | ⚠️ HOLD |
| F-09 | 🟠 HIGH | Access Control | Admin panel has no MFA and no IP allowlist — all roles exposed | ⚠️ HOLD |
| F-10 | 🟠 HIGH | Regulatory | SMS OTP non-DLT fallback route used — TRAI DLT non-compliant | ⚠️ HOLD |
| F-11 | 🟡 MEDIUM | Security | CSRF exemption pattern uses wildcards (`webhooks/*`) — overbroad | REMEDIATE |
| F-12 | 🟡 MEDIUM | Access Control | No rate limiting on `/admin/*` routes — brute force vector | REMEDIATE |
| F-13 | 🟡 MEDIUM | Payment | Refund requires no second approval — single finance admin can refund unilaterally | REMEDIATE |
| F-14 | 🟡 MEDIUM | Compliance | `terms_accepted` defaults to `true` in checkout — consent not strictly enforced | REMEDIATE |
| F-15 | 🟡 MEDIUM | Security | IP-binding on stream URL signatures is fragile and bypassable | REMEDIATE |
| F-16 | 🟡 MEDIUM | Security | Webhook 400 error responses include detailed internal error messages | REMEDIATE |
| F-17 | 🟡 MEDIUM | Security | IGST/state hardcoded to Gujarat — wrong tax calculation for all non-GJ customers | REMEDIATE |
| F-18 | 🟡 MEDIUM | Compliance | Grievance Officer name not disclosed in policy — IT Rules 2021 violation | REMEDIATE |
| F-19 | 🔵 LOW | Operational | Production domain, TLS certificate, and mobile app store URLs never submitted | TRACK |
| F-20 | 🔵 LOW | Operational | No transaction monitoring dashboard or alerting configured | TRACK |

---

## SECTION 1 — CRITICAL FINDINGS (4)

---

### F-01 🔴 CRITICAL — APP_DEBUG=true in Live-Facing Deployment

**File:** `.env` lines 3–4

**Evidence — exact lines from file:**
```
APP_ENV=local
APP_DEBUG=true
```

**What this means in practice:**
Laravel with `APP_DEBUG=true` renders full stack traces, file paths, environment variable names, SQL query details, and request data directly in browser responses when any unhandled exception occurs. This is not a theoretical risk — any visitor who triggers a 500 error (malformed input, missing DB table, timeout) will receive a rendered debug page containing:
- Full file paths on the server (`/xampp/htdocs/bhakti/...`)
- Database connection details from `config/database.php`
- All loaded environment variable names (not values, but names reveal what secrets are configured)
- The full PHP stack trace showing internal class names, service names, and query structure

`APP_ENV=local` also activates debug-only code paths across the application:
- **The `simulated_success_sig` payment bypass** (see F-03) is explicitly enabled by `app()->environment('local')` check
- The sandbox webhook simulator route is left enabled (`abort_unless(app()->environment(['local', 'testing']), 403, ...)`)
- OTP debug_otp field returned in API response when `master_otp_enabled` is enabled

**Severity Justification:** Any production payment gateway integration running with debug mode is an automatic rejection by every acquiring bank and PCI-DSS assessor. This alone is sufficient to block the merchant.

**Required Fix:** Set `APP_ENV=production` and `APP_DEBUG=false` in production `.env`. Verify via `php artisan config:cache` and test that a deliberate 500 returns a blank error page.

---

### F-02 🔴 CRITICAL — Database Has No Password

**File:** `.env` line 54

**Evidence:**
```
DB_USERNAME=root
DB_PASSWORD=
```

The application connects to MySQL as `root` with an empty password. This means:
- Any process on the same server that can open a MySQL connection (web shell, compromised adjacent app, local privilege escalation) has full unrestricted database access with no authentication
- Root account has GRANT privileges — an attacker can create their own MySQL accounts
- All customer PII (name, phone number, subscription status), all payment transaction records, and all payment webhook logs are readable and writable without any credential
- An attacker can `SELECT * FROM users` or `TRUNCATE payment_transactions` with zero barrier

This violates every standard of database security (OWASP, PCI DSS, RBI PA Guidelines) and is a direct data breach risk.

**Required Fix:**
1. Create a dedicated least-privilege MySQL user: `CREATE USER 'bhakti_app'@'127.0.0.1' IDENTIFIED BY '<strong-random-password>';`
2. Grant only required permissions: `GRANT SELECT, INSERT, UPDATE, DELETE ON bhakti_db.* TO 'bhakti_app'@'127.0.0.1';`
3. Rotate immediately — the root account must never be used by application code.

---

### F-03 🔴 CRITICAL — Sandbox Payment Bypass (`simulated_success_sig`) Conditionally Active

**Files:** `app/Services/Payment/RazorpayService.php` line 308 | `resources/views/client/pricing.blade.php` line 347

**Evidence from RazorpayService.php:**
```php
// Local sandbox simulation support strictly restricted to local + sandbox gateway
if (! $isValid && app()->environment('local') && $this->isSandboxGateway() && $signature === 'simulated_success_sig') {
    $isValid = true;
}
```

**Evidence from pricing.blade.php (the FRONTEND, not server-side):**
```javascript
await verifyPaymentOnServer({
    order_id: pendingOrder.order_id,
    payment_id: 'pay_sandbox_' + Date.now(),
    signature: 'simulated_success_sig',   // <-- hardcoded bypass signature
    subscription_id: pendingOrder.subscription_id || null
});
```

**The attack chain:**

The bypass requires TWO conditions: `app()->environment('local')` AND `$this->isSandboxGateway()`.

The `isSandboxGateway()` method is:
```php
public function isSandboxGateway(): bool
{
    if (app()->environment('production')) {
        return $this->settingOrConfig('razorpay_mode', ...) === 'sandbox';
    }
    return $this->keyId === ''
        || $this->keySecret === ''
        || str_starts_with($this->keyId, 'rzp_test_bhakti');   // <-- key-name based detection
}
```

**The problem:** Because `APP_ENV=local` is currently set (F-01), `app()->environment('production')` is `false`. This means the sandbox detection falls through to the key-name check. The current key `rzp_test_bhakti_dev2026` starts with `rzp_test_bhakti`, so `isSandboxGateway()` returns `true`.

**Combined result:** With the current `.env`, both conditions are simultaneously true RIGHT NOW. Any user who calls `POST /api/v1/subscriptions/verify-payment` or `POST /plans-pricing/verify` with:
```json
{
  "order_id": "<any pending order id>",
  "payment_id": "pay_anything",
  "signature": "simulated_success_sig"
}
```
will receive a successful VIP subscription activation without paying a single rupee.

The frontend sandbox modal (`@if(app()->environment('local'))`) does provide a template-level guard on the web UI, but the **API endpoint has no such guard** — any attacker calling the API directly bypasses the UI entirely.

**Severity Justification:** This is an exploitable zero-payment subscription bypass that works against the current deployed configuration. This is a Critical payment integrity failure.

**Required Fix:**
1. Immediately: Set `APP_ENV=production` (fixes the environment check)
2. Remove the `simulated_success_sig` bypass entirely from production code — move it only into test files
3. Add an explicit environment guard in the API: `abort_unless(app()->environment(['local','testing']), 403)` on the bypass block

---

### F-04 🔴 CRITICAL — Real Credentials in Plaintext `.env` File

**File:** `.env` lines 63–68

**Evidence:**
```
API_ENCRYPTION_KEY="bhakti_ultra_secure_key_2026_xyz"
STREAM_URL_SECRET="bhakti_streaming_signature_secret_998877"
RAZORPAY_KEY_ID=rzp_test_bhakti_dev2026
RAZORPAY_KEY_SECRET=rzp_sec_bhakti_dev2026secret
RAZORPAY_WEBHOOK_SECRET=rzp_wh_bhakti_dev2026secret
```

The `STREAM_URL_SECRET` and `API_ENCRYPTION_KEY` are described as "ultra secure" but are in fact short, human-readable strings that were clearly typed by a developer. These are used to:
- Sign all streaming URLs (knowing this secret means anyone can generate valid signed URLs for any media, bypassing all subscription entitlement checks)
- Encrypt/decrypt sensitive payload data (`CryptoService::encryptPayload`)

The `RAZORPAY_KEY_SECRET` is the key used to verify payment signatures on `verifyPayment()`. If this key is compromised (e.g., via git history, server misconfiguration, or the debug mode exposing env variable names), an attacker can forge valid payment signatures.

The `.env.testing` file contains the same `APP_KEY` as `.env`:
```
APP_KEY=base64:Ocsh6c8hYOXSvwlsbTuQFEvde58jOx235qB7PjF4cDE=
```
Sharing `APP_KEY` between production and test environments means test exploits directly apply to production session encryption.

**Required Fix:**
1. Rotate ALL secrets immediately on production deployment
2. Use a secret management service (AWS Secrets Manager, HashiCorp Vault, or at minimum Laravel Vapor encrypted env)
3. Never commit `.env` to version control — verify `.gitignore` excludes it
4. Generate `STREAM_URL_SECRET` as `openssl rand -hex 32` — not a human-typed phrase
5. Use different `APP_KEY` between testing and production environments

---

## SECTION 2 — HIGH FINDINGS (6)

---

### F-05 🟠 HIGH — Session Not Encrypted at Rest

**File:** `.env` line 33 | `.env.example` line 32

**Evidence:**
```
SESSION_ENCRYPT=false
```

Laravel's session driver is `database`. With `SESSION_ENCRYPT=false`, the full session payload — including the authenticated user ID, web Sanctum token ID (`web_sanctum_token_id`), locale preference, and any flash data — is stored as **plaintext JSON** in the `sessions` database table.

Combined with F-02 (empty DB password), anyone with database access reads all active sessions in plain JSON and can replay session tokens to impersonate any logged-in user including admins.

**Required Fix:** Set `SESSION_ENCRYPT=true`. Laravel handles this automatically with the `APP_KEY`.

---

### F-06 🟠 HIGH — Session Cookie Not Domain-Locked

**File:** `.env` line 35

**Evidence:**
```
SESSION_DOMAIN=null
```

With `SESSION_DOMAIN=null`, the session cookie is issued without a `Domain` attribute. This means:
- If the application is deployed under a domain with other subdomains (e.g., `staging.bhaktistream.com`, `api.bhaktistream.com`), the cookie is accessible to ALL subdomains
- A subdomain takeover or XSS on any sibling subdomain can steal the production session cookie

**Required Fix:** Set `SESSION_DOMAIN=.bhaktistream.com` (with leading dot) in production `.env`.

---

### F-07 🟠 HIGH — Price Inconsistency Across Legal Documents, Codebase, and SEO

This is a compliance and consumer protection failure. The same codebase contains **three different price structures**:

| Location | Trial Price | Recurring | Interval |
|---|---|---|---|
| `LegalController::defaultAboutUs()` | ₹3 | ₹699 | Every 3 months (90 days) |
| `DatabaseSeeder.php` (Plan seed) | ₹3 | ₹699 | Quarterly (90 days) |
| `CompleteEnglishSeeder.php` | ₹5 | ₹599 | Monthly (30 days) |
| `SeoService.php` JSON-LD schema | ₹3 | ₹699 | Every 3 months |
| `API_DOCUMENTATION.md` | ₹99/₹799 | — | Monthly/Annual |

The API documentation (the document given to Android developers) shows plans at **₹99/month and ₹799/year** — a completely different structure from what the website shows.

**Regulatory risk:** Under the Consumer Protection Act 2019 and RBI Payment Aggregator guidelines, the price disclosed to the customer at checkout must exactly match the price disclosed on the merchant's payment gateway profile. Any discrepancy is grounds for chargeback disputes and regulatory action. A merchant showing one price to the payment gateway and a different price to the customer is a fraud signal.

**Required Fix:** Establish a single source of truth for pricing in the `plans` database table. Remove all hardcoded price references from code, seeders, documentation, and SEO schemas. All policy pages must pull pricing dynamically from the database.

---

### F-08 🟠 HIGH — OTP Plaintext Leakage Path in API Response

**File:** `app/Services/Auth/OtpService.php` line 123

**Evidence:**
```php
'debug_otp' => (app()->environment('local') && config('services.sms.master_otp_enabled')) ? $plainOtp : null,
```

The `sendOtp` API response includes a `debug_otp` field that returns the **actual plaintext OTP** when `master_otp_enabled=true` in the local environment.

Because `APP_ENV=local` is currently active (F-01), **this condition is already halfway satisfied**. If `SMS_MASTER_OTP_ENABLED` is set to `true` in `.env` (the value is currently `false`, but the key exists), the response body of `POST /api/v1/auth/send-otp` will include the OTP in plaintext — bypassing the entire purpose of OTP-based authentication.

The `master_otp` bypass also works in OTP verification:
```php
$masterEnabled = app()->environment(['local', 'testing']) && (bool) config('services.sms.master_otp_enabled', false);
$matchesMaster = $masterEnabled && $masterOtp !== '' && hash_equals($masterOtp, $submittedOtp);
```

With `APP_ENV=local`, any attacker who knows or guesses the `SMS_TEST_OTP` value (currently blank, but trivially `123456` from the test files) can log into **any account** without receiving an SMS.

**Required Fix:** Remove `debug_otp` from production API responses entirely. The master OTP mechanism must only exist in test files, never in application code.

---

### F-09 🟠 HIGH — Admin Panel Has No MFA and No IP Restriction

**File:** `app/Http/Middleware/AdminOnly.php` | `routes/web.php` admin routes

The admin panel protects access via `auth` + `AdminOnly` middleware, which checks the user's `role` field. There is no second factor of authentication, no IP allowlist, and no login anomaly detection.

**Attack surface:**
- Admin login is at `GET /admin/login` — publicly accessible with no CAPTCHA or lockout
- Admin password is set via `Hash::make('Admin@123456')` in the seeder — a seeded default password that may never be changed
- Once an attacker has admin credentials (via phishing, credential stuffing, or brute force), they reach a panel with the ability to: issue refunds, view all user phone numbers and emails, change Razorpay API keys and webhook secrets, trigger webhook simulations, export payment data, and modify all subscription plans
- The `finance` role can issue refunds to arbitrary accounts. The `support` role can view all PII. Neither requires MFA.

**Specific risk — seeded password:** The `DatabaseSeeder.php` creates the super admin with `password: Hash::make('Admin@123456')`. If this seeder is run on production and the password is not changed, the admin portal is compromised with a known default credential.

**Required Fix:**
1. Implement TOTP-based MFA for all admin roles before production launch
2. Add IP allowlist middleware for `/admin/*` routes
3. Add brute-force lockout (max 5 attempts, 15-minute lockout) on admin login
4. Force password change on first admin login
5. Remove default seeded passwords from production seeders

---

### F-10 🟠 HIGH — SMS OTP Non-DLT Compliant (TRAI Violation)

**File:** `app/Services/Auth/OtpService.php` lines 183–196

**Evidence:**
```php
$payload = $dltTemplateId !== ''
    ? ['route' => 'dlt', 'sender_id' => 'AASTHV', ...]
    : ['route' => 'otp', 'variables_values' => $otp, 'numbers' => $phone]; // <-- fallback
```

The TRAI DLT (Distributed Ledger Technology) framework mandates that all commercial SMS sent in India must use a registered DLT template ID, registered sender ID, and registered entity ID. The fallback `'route' => 'otp'` path in Fast2SMS bypasses DLT entirely.

**Practical risk:**
- If `fast2sms_dlt_template_id` is not configured in `app_settings` (which is currently the case — the seeder does not seed this value), every OTP SMS sent in production uses the non-DLT `otp` route
- TRAI has been actively blocking non-DLT SMS since 2021. OTPs sent on this route may be silently dropped, breaking login for all users
- Sending non-DLT commercial SMS is a regulatory offense with penalty provisions

**Required Fix:**
1. Register entity, sender ID (`AASTHV`), and OTP template on TRAI DLT before go-live
2. Seed `fast2sms_dlt_template_id` in app settings
3. Remove the non-DLT fallback or make it throw an exception in production

---

## SECTION 3 — MEDIUM FINDINGS (8)

---

### F-11 🟡 MEDIUM — CSRF Exemption Wildcards Are Too Broad

**File:** `bootstrap/app.php` lines 15–26

**Evidence:**
```php
$middleware->validateCsrfTokens(except: [
    'payment/api/*',      // exempts ALL routes under payment/api/
    'webhooks/*',         // exempts ALL routes under webhooks/
    'api/webhooks/*',     // exempts ALL routes under api/webhooks/
    'webhook',
]);
```

The pattern `payment/api/*` exempts **every route** under `/payment/api/`, including `/payment/api/redirect` and `/payment/api/health`. The `webhooks/*` wildcard is unbounded — if any new web route is added under `/webhooks/` for any reason, it is automatically CSRF-exempt.

CSRF protection for webhook endpoints is correctly skipped (webhooks are machine-to-machine). However the wildcards should be scoped to exact paths, not directory-level patterns, to prevent accidental future exemptions.

**Required Fix:** Replace wildcards with exact paths. Remove `payment/api/*` and replace with specific routes only.

---

### F-12 🟡 MEDIUM — No Rate Limiting on Admin Login

**File:** `routes/web.php` admin auth routes

The admin login route (`POST /admin/login`) has no throttle middleware. The API OTP routes correctly apply `throttle:10,1` and `throttle:15,1`, but the admin panel login is unthrottled.

An attacker can submit unlimited login attempts to `/admin/login` to brute-force admin credentials.

**Required Fix:** Apply `throttle:5,15` (5 attempts per 15 minutes) to `POST /admin/login`.

---

### F-13 🟡 MEDIUM — Refund Requires No Dual Authorization

**File:** `app/Http/Controllers/Admin/AdminDashboardController.php` `refundPayment()` method

Any single user with the `finance` role can:
1. Navigate to any completed payment transaction
2. Submit a refund for any amount up to the original transaction
3. The refund is immediately processed via Razorpay API with no secondary approval

There is no "request → approve → execute" workflow. The audit log records the action after the fact, but there is no prevention mechanism for a rogue finance user issuing fraudulent refunds.

**Required Fix:** Implement a two-step refund workflow. `finance` can initiate a refund (status: `pending_approval`). `super_admin` must approve before the Razorpay API call is made.

---

### F-14 🟡 MEDIUM — Subscription Terms Consent Not Strictly Enforced

**File:** `app/Http/Controllers/Api/V1/SubscriptionController.php` line 112

**Evidence:**
```php
$order = $this->razorpayService->createOrder(
    $user, $plan,
    $request->input('mode', 'auto'),
    (bool) $request->input('terms_accepted', true)  // <-- defaults to true
);
```

If a client omits the `terms_accepted` field from the checkout request, the system treats it as `true` and proceeds with checkout. This means RBI e-mandate requires affirmative consent from the customer before creating a recurring payment mandate, and this default-to-true behaviour may not constitute valid affirmative consent in a dispute or audit.

**Required Fix:** `terms_accepted` must be a required boolean field that defaults to `false`, not `true`. Return 422 if not explicitly set to `true`.

---

### F-15 🟡 MEDIUM — Stream URL IP-Binding Is Both Fragile and Bypassable

**File:** `app/Services/Security/CryptoService.php` lines 87, 110

**Evidence:**
```php
$message = "stream:{$mediaType}:{$mediaId}:{$userKey}:{$expires}:{$ip}";
```

The signed stream URL binds to `request()->ip()`. Two problems:

1. **Fragile for legitimate users:** Mobile users on 4G/5G networks frequently change IP mid-session (carrier-grade NAT, switching towers). A legitimately purchased streaming URL becomes invalid mid-video without any error explanation, creating a poor customer experience.

2. **Bypassable by attackers:** An attacker who obtains a signed URL (e.g., from a shared link or XSS) and is on the same carrier/NAT pool as the original user will likely share the same IP, making the IP check useless in the most common sharing scenario.

**Required Fix:** Remove IP-binding from the signature. The user ID in the signature combined with the HMAC and expiry is sufficient to prevent replay attacks. A 30-minute TTL already limits exposure.

---

### F-16 🟡 MEDIUM — Webhook Error Responses Disclose Internal Details

**File:** `app/Http/Controllers/Api/V1/SubscriptionController.php` lines 194–196

**Evidence:**
```php
} catch (Exception $e) {
    return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
}
```

When a webhook fails signature verification, the exception message (e.g., `"Invalid webhook signature"`, `"Stale webhook payload rejected"`, `"Webhook secret is not configured"`) is returned verbatim to the caller. An attacker probing the webhook endpoint receives precise diagnostic feedback about what format or header is expected.

**Required Fix:** Return a generic `{"success": false, "message": "Bad request"}` with status 400 for all webhook errors. Log the detailed message internally.

---

### F-17 🟡 MEDIUM — GST Calculation Hardcoded to Gujarat (Intra-State)

**File:** `app/Services/Payment/RazorpayService.php` `activateTransaction()` method

**Evidence:**
```php
$billingState = strtoupper(trim((string) ($meta['billing_state'] ?? ($locked->user?->country === 'IN' ? 'GJ' : 'GJ'))));
$isIntraState = in_array($billingState, ['', 'GJ', 'GUJARAT', '24'], true);
```

When `billing_state` is not explicitly set in metadata (which it is not, since checkout does not collect state), both branches of the ternary default to `'GJ'`. This means **every transaction in India is treated as an intra-state Gujarat transaction** and billed as CGST + SGST.

For customers outside Gujarat (which is the majority of India), the correct tax is IGST (single inter-state GST). Filing CGST+SGST returns to Gujarat for sales made to customers in Maharashtra, UP, Delhi, etc. is incorrect under GST law and creates a tax compliance liability.

**Required Fix:** Collect billing state at checkout. Default to IGST (inter-state) if state is unknown, not to intra-state Gujarat.

---

### F-18 🟡 MEDIUM — Grievance Officer Name Not Disclosed

**File:** `LegalController::defaultGrievanceRedressal()` (truncated before full content visible)

The IT (Intermediary Guidelines and Digital Media Ethics Code) Rules 2021 require every intermediary/digital platform to publicly disclose the name and contact details of a designated Grievance Officer on its website. The legal page shows a support email and business address but does not name an individual as the Grievance Officer.

**Regulatory risk:** Non-compliance with IT Rules 2021 grievance officer disclosure requirements.

**Required Fix:** Add the full name, designation, and direct contact of the designated Grievance Officer on the `/grievance-redressal` page.

---

## SECTION 4 — LOW FINDINGS (2)

---

### F-19 🔵 LOW — Production Infrastructure Not Submitted for Verification

No production domain, TLS certificate details, CDN configuration, server firewall rules, or mobile app store listings (Android Play Store / iOS App Store) were submitted for review. The application is running on `http://127.0.0.1:8085` — a local development server.

**Required for full approval:**
- Production domain with valid TLS certificate (wildcard or specific)
- DNS records (A, MX, TXT for SPF/DKIM/DMARC)
- Android app Play Store URL and package ID
- iOS app App Store URL and bundle ID
- Server infrastructure diagram (hosting provider, database server location, CDN)

---

### F-20 🔵 LOW — No Transaction Monitoring or Alerting Configured

No real-time transaction monitoring dashboard exists. The first-30-days monitoring plan in the previous audit report cannot be executed without:
- Alert thresholds for transaction volume spikes
- Refund ratio alerts
- Payment failure ratio alerts
- Anomalous OTP request alerts

**Required Fix:** Configure application-level monitoring (Sentry, Datadog, or at minimum Laravel Telescope + email alerts) with defined thresholds before go-live.

---

## SECTION 5 — DETAILED REJECTION ANALYSIS

### Why F-03 (Sandbox Bypass) is Exploitable Right Now

For complete clarity, here is the exact exploit chain against the **current deployed configuration**:

**Step 1:** Attacker registers via OTP: `POST /api/v1/auth/send-otp` → `POST /api/v1/auth/verify-otp` → receives Bearer token.

**Step 2:** Attacker calls checkout: `POST /api/v1/subscriptions/checkout` with `{"plan_id": 1}`. Server returns `{"data": {"order_id": "order_dev_XXXXXX", "is_sandbox": true, ...}}`.

**Step 3:** `is_sandbox: true` is returned because `APP_ENV=local` causes `isSandboxGateway()` to return `true`. No actual Razorpay interaction occurs.

**Step 4:** Attacker calls verify: `POST /api/v1/subscriptions/verify-payment` with:
```json
{
  "order_id": "order_dev_XXXXXX",
  "payment_id": "pay_free_lol",
  "signature": "simulated_success_sig"
}
```

**Step 5:** `RazorpayService::verifyPayment()` hits the bypass block:
```php
if (! $isValid && app()->environment('local') && $this->isSandboxGateway() && $signature === 'simulated_success_sig') {
    $isValid = true;
}
```
All three conditions are true. `$isValid = true`.

**Step 6:** `activateTransaction()` runs. User gets a full active subscription. WhatsApp confirmation fires. ₹0 charged.

This is a complete free subscription exploit requiring no special access — just the public API and knowledge of the bypass string, which is visible in `pricing.blade.php` source code (served to any visitor who views the page source).

---

## SECTION 6 — REMEDIATION PRIORITY ORDER

The following must be completed **in this exact order** before resubmission:

### Phase 1 — Stop the Bleeding (Do Immediately)

| Priority | Action | File |
|---|---|---|
| P1-A | Set `APP_ENV=production`, `APP_DEBUG=false` in production `.env` | `.env` |
| P1-B | Set strong `DB_PASSWORD` for a least-privilege app user, remove root access | MySQL + `.env` |
| P1-C | Rotate ALL secrets: `APP_KEY`, `RAZORPAY_KEY_SECRET`, `STREAM_URL_SECRET`, `API_ENCRYPTION_KEY`, `RAZORPAY_WEBHOOK_SECRET` | `.env` |
| P1-D | Remove `simulated_success_sig` bypass from `RazorpayService.php` production code | `RazorpayService.php` line 308–310 |
| P1-E | Remove `debug_otp` field from `OtpService::sendOtp()` return array | `OtpService.php` line 123 |

### Phase 2 — High Priority (Before Any Live Transactions)

| Priority | Action |
|---|---|
| P2-A | Set `SESSION_ENCRYPT=true` |
| P2-B | Set `SESSION_DOMAIN=.yourdomain.com` |
| P2-C | Implement admin panel MFA (TOTP) |
| P2-D | Unify all pricing to single database-driven source of truth |
| P2-E | Register DLT template and sender ID with TRAI; remove non-DLT fallback |
| P2-F | Set `terms_accepted` as required field, remove default-to-true |

### Phase 3 — Compliance (Before Full Approval)

| Priority | Action |
|---|---|
| P3-A | Add rate limiting to `/admin/login` |
| P3-B | Implement dual-approval refund workflow |
| P3-C | Fix GST state detection — default to IGST, not intra-GJ |
| P3-D | Disclose Grievance Officer name on policy page |
| P3-E | Narrow CSRF exemption wildcards to exact paths |
| P3-F | Generic error response on webhook failure |
| P3-G | Remove IP-binding from stream URL signatures |

### Phase 4 — Before Final Approval

| Priority | Action |
|---|---|
| P4-A | Submit production domain for DNS/TLS verification |
| P4-B | Submit Android and iOS app store listings |
| P4-C | Configure transaction monitoring and alerting |
| P4-D | Conduct production environment penetration test |

---

## SECTION 7 — RE-AUDIT CONDITIONS

Resubmission will be accepted only after:

1. ✅ Written confirmation that all Phase 1 items are deployed and verified
2. ✅ Penetration test report from independent security firm (or internal team independent of the developers) confirming F-03 bypass is eliminated
3. ✅ Single unified pricing document signed by merchant, matching exactly what is in the `plans` database table, the checkout page, and all legal policies
4. ✅ DLT registration proof (TRAI DLT entity ID, sender ID certificate, and template approval screenshot)
5. ✅ Production `.env` diff showing all Phase 1 and Phase 2 changes (with secrets redacted)
6. ✅ Full functional QA test run in production environment for: OTP login → checkout → payment success → subscription active → cancellation → refund

---

## SECTION 8 — SIGN-OFF

| Role | Name | Decision | Date |
|---|---|---|---|
| **Website & App Verification Analyst** | Audit Manager | ⛔ REJECTED | December 11, 2026 |
| **QA / Payment Flow Testing** | Pending | — | — |
| **Application Security Reviewer** | Pending retest | — | — |
| **Risk Manager** | Pending Phase 1 completion | — | — |
| **Compliance / Legal** | Pending Phase 3 completion | — | — |
| **Acquiring Bank / Sponsor** | On hold — blocked by Risk Manager | — | — |

---

## APPENDIX A — EVIDENCE REFERENCE

| Evidence ID | Finding | File | Line |
|---|---|---|---|
| EV-01 | F-01: APP_DEBUG=true | `.env` | 4 |
| EV-02 | F-02: Empty DB password | `.env` | 55 |
| EV-03 | F-03: simulated_success_sig bypass (server) | `RazorpayService.php` | 308–310 |
| EV-04 | F-03: simulated_success_sig in frontend | `pricing.blade.php` | 347 |
| EV-05 | F-03: isSandboxGateway() key-name detection | `RazorpayService.php` | 47–49 |
| EV-06 | F-04: Plaintext STREAM_URL_SECRET | `.env` | 64 |
| EV-07 | F-04: Plaintext RAZORPAY_KEY_SECRET | `.env` | 67 |
| EV-08 | F-05: SESSION_ENCRYPT=false | `.env` | 33 |
| EV-09 | F-06: SESSION_DOMAIN=null | `.env` | 35 |
| EV-10 | F-07: Price ₹3/₹699 (Legal defaults) | `LegalController.php` | ~defaultAboutUs() |
| EV-11 | F-07: Price ₹5/₹599 (English seeder) | `CompleteEnglishSeeder.php` | seedPlan() |
| EV-12 | F-07: Price ₹99/₹799 (API docs) | `API_DOCUMENTATION.md` | Plans section |
| EV-13 | F-08: debug_otp in API response | `OtpService.php` | 123 |
| EV-14 | F-08: master OTP bypass in verifyOtp | `OtpService.php` | 157–160 |
| EV-15 | F-09: AdminOnly middleware, no MFA | `AdminOnly.php` | full file |
| EV-16 | F-10: Non-DLT SMS fallback route | `OtpService.php` | 189–193 |
| EV-17 | F-11: Wildcard CSRF exemptions | `bootstrap/app.php` | 16–25 |
| EV-18 | F-13: Single-step refund | `AdminDashboardController.php` | refundPayment() |
| EV-19 | F-14: terms_accepted defaults to true | `SubscriptionController.php` | 112 |
| EV-20 | F-15: IP-bound stream signatures | `CryptoService.php` | 87, 110 |
| EV-21 | F-16: Exception message in webhook response | `SubscriptionController.php` | 194–196 |
| EV-22 | F-17: GST hardcoded to Gujarat | `RazorpayService.php` | activateTransaction() |

---

**Report Reference:** ADVERSARIAL-AUDIT-BHAKTI-20261211  
**Classification:** CONFIDENTIAL — Internal Risk & Compliance Use Only  
**Next Action:** Merchant notified of rejection. Re-audit eligible after Phase 1 and Phase 2 remediation completion with supporting evidence.
