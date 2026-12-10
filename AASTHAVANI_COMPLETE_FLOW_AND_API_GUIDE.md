# Aasthavani (આસ્થાવાણી) — Complete System Flow, Architecture & API Guide

> **Operator / Registered Business:** **PARTH INFOTECH** (`Proprietorship` — Legal Name: **PARTHKUMAR AMARATBHAI JOSHI**)  
> **GSTIN (Form GST REG-06):** `24CTYPJ4058C1ZH` *(Regular Registration • Effective: 18/11/2026)*  
> **Registered Office:** First Floor, Shop No 3G, 3F, M H Desai Complex, Deodar Road, Deodar, District: Vav Tharad, Gujarat - 385330, India  
> **Tech Stack:** Laravel 12 (`PHP 8.2+`), MySQL, Blade + Vite + Tailwind CSS + Vanilla JS Audio/Video Player, Laravel Sanctum (`API v1`)

---

## 1. End-to-End Platform Architecture

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│                     CLIENTS (Web Portal + Mobile App)                        │
│  • Web Portal (Blade SPA-feel navigation + Persistent Floating Player)       │
│  • Flutter / Mobile App (/api/v1/* via Laravel Sanctum Bearer Token)         │
└───────────────────────────────┬────────────────────────┬─────────────────────┘
                                │                        │
                 Web Routes (routes/web.php)      REST API (routes/api.php)
                                │                        │
┌───────────────────────────────▼────────────────────────▼─────────────────────┐
│                          CORE APPLICATION SERVICES                           │
│  • OtpService & AccountDeletionService (app/Services/Auth/)                  │
│  • EntitlementService (app/Services/Subscription/)                           │
│  • CryptoService (app/Services/Security/ — Signed Streaming URLs)            │
│  • RazorpayService (app/Services/Payment/ — Razorpay + PhonePe Webhooks)     │
│  • WhatsAppService & SmsService (app/Services/Notification/)                 │
│  • SeoService (app/Services/Seo/ — Dynamic Meta, JSON-LD, Sitemap, llms.txt) │
└───────────────────────────────┬────────────────────────┬─────────────────────┘
                                │                        │
           MySQL Database       │                        │   External Gateways
   • users, otp_verifications   │                        │  • Razorpay / PhonePe
   • plans, subscriptions       │                        │  • BrandBaba (send-hsm)
   • payment_transactions       │                        │  • Meta WhatsApp Cloud API
   • payment_webhooks           │                        │  • Fast2SMS / MSG91
   • notification_logs          │                        │
   • app_settings, cms_pages    │                        │
   • categories, series,        │                        │
     episodes, audio_tracks,    │                        │
     artists, albums,           │                        │
     playlists, live_streams    │                        │
```

---

## 2. How the Entire Web Portal Works (`routes/web.php`)

### A) Public Discovery & Streaming Pages
Handled by `App\Http\Controllers\Client\ClientPortalController`:
- **Homepage** (`GET /` → `client.home`): Renders editorial spotlight hero carousel, live darshan showcase, category pills, devotion shelves (Bhajans, Aartis, Mantras, Kathas), Radio streams, and Sad-Vichar quote strip.
- **Catalog & Collections**:
  - `GET /explore` (`client.explore`) — Filterable video/audio series catalog (`?category=`, `?q=`)
  - `GET /bhajans` (`client.bhajans`), `GET /aartis` (`client.aartis`), `GET /mantras` (`client.mantras`), `GET /stotras` (`client.stotras`), `GET /chalisa` (`client.chalisa`)
  - `GET /videos` (`client.videos`), `GET /series/{id}` (`client.series`), `GET /watch/{id}` (`client.watch`)
  - `GET /live` (`client.live`) — Verified live temple darshan streams & daily aarti schedules
  - `GET /artists` (`client.artists`), `GET /artists/{slug}` (`client.artists.show`), `POST /artists/{id}/follow` (`client.artists.follow`)
  - `GET /albums` & `GET /audio-stream` (`client.albums`), `GET /albums/{slug}` (`client.albums.show`)
  - `GET /playlists` (`client.playlists`), `GET /playlists/{slug}` (`client.playlists.show`)
  - `GET /library` (`client.library`) — Personal sanctuary (playlists, favorites, continue listening/watching, saved albums, followed artists, history, plus editorial starter shelves for guests)
  - `GET /search` (`client.search`) & `GET /search/suggest` (`client.search.suggest`)
- **Persistent Global Player (`resources/views/layouts/app.blade.php`)**:
  - Single floating audio/video player dock across client views; supports queue management (`Play All`, `Shuffle`, Next/Prev, Sleep Timer, Playback Speed `0.5x–2x`), Mini-PiP video/live playback, and Lyrics/Queue drawers.
- **Tri-Lingual & Multi-Locale Support**:
  - `GET /locale/{lang}` (`gu`, `hi`, `sa`, `en`) stores language in Session & `app_locale` Cookie via `App\Http\Middleware\SetLocale`, loading `lang/*.json`.

### B) Client Web Authentication & Profile
- **Session OTP Flow**:
  - `POST /auth/send-otp` (`web.auth.send_otp`, throttled `10/min`) → delegates to `AuthController::sendOtp()`
  - `POST /auth/verify-otp` (`web.auth.verify_otp`, throttled `15/min`) → verifies 6-digit OTP via `OtpService`, logs web user into Laravel session
  - `POST /auth/logout` (`web.auth.logout`)
- **Profile & Account Deletion**:
  - `GET /profile` (`client.profile`), `POST /profile` (`client.profile.update`)
  - `DELETE /profile` (`client.profile.destroy`) & `POST /profile/delete-account` (`client.profile.delete_account`) → uses `AccountDeletionService::deleteAccount()` to revoke tokens, cancel active/trial subscriptions, scrub PII (`phone`/`email`), and soft-delete the user while blocking `super_admin` deletion.

### C) Playlist & Playback Sync (Web)
- `POST /playlists` (`client.playlists.store`), `PUT /playlists/{id}`, `DELETE /playlists/{id}`
- `POST /playlists/{id}/tracks` (`client.playlists.add_track`), `DELETE /playlists/{id}/tracks/{trackId}`
- `POST /web/playback/progress` (`web.playback.progress`)
- `POST /web/favorites/toggle` (`web.favorites.toggle`)

### D) Single VIP Membership, Checkout & Receipt Flow
- **VIP Plan Page**: `GET /plans-pricing` (`client.pricing`) displays the unified VIP plan (`slug: bhakti-vip`): **₹5 for 1-Day VIP Trial → ₹599/month recurring**, driven dynamically from `plans` table (`trial_price`, `trial_duration_days`, `price`, `duration_days`).
- **Checkout & Verification**:
  - `POST /plans-pricing/checkout` (`client.pricing.checkout`) → creates pending `PaymentTransaction` order (`TXN_...`) via `RazorpayService::createOrder()`.
  - `POST /plans-pricing/verify` (`client.pricing.verify`) → verifies HMAC-SHA256 payment signature (or `simulated_success_sig` in local sandbox), completes `PaymentTransaction`, activates `Subscription`, triggers WhatsApp template once, and returns `redirect_url` pointing to `/thank-you?order_id=...`.
  - `POST /plans-pricing/cancel` (`client.pricing.cancel`) → cancels auto-renewal cleanly.
- **Dynamic Thank-You Receipt**:
  - `GET /thank-you` (`client.thank_you`), `GET /payment/thank-you` (`payment.thank_you`), and `GET|POST /payment/api/redirect` (`payment.redirect`) via `App\Http\Controllers\Client\ThankYouController` → displays Order ID, Plan details, Amount, Status, Expiry Date, Copy Order ID, Print Receipt, WhatsApp Support link, and Registered GST Entity card (`legal-entity-card.blade.php`).

### E) Dynamic SEO, XML Sitemap, Robots & AI/LLM Endpoints
Handled by `App\Http\Controllers\SeoController` & `App\Services\Seo\SeoService` and rendered in `<head>` of `layouts/app.blade.php`:
- Every page dynamically resolves `<title>`, `<meta name="description">`, `<meta name="keywords">`, `<link rel="canonical">`, `<meta name="robots">`, Open Graph tags, Twitter Cards, Google Site Verification, `<link rel="alternate" type="text/plain" title="LLMs Context" href=".../llms.txt">`, and Schema.org JSON-LD (`Organization` with `PARTH INFOTECH` & `taxID: 24CTYPJ4058C1ZH`, `WebSite` with `SearchAction`, plus `Product` offer on pricing).
- **SEO / LLM Routes**:
  - `GET /sitemap.xml` (`seo.sitemap`) — Dynamic XML Sitemap covering Home, Collections, Legal pages, published Series, Artists, Playlists, and Episodes.
  - `GET /robots.txt` (`seo.robots`) — Dynamic crawler rules (`Allow: /`, `Disallow: /admin/`, `GPTBot`, `ClaudeBot`, `PerplexityBot`, `Google-Extended`, `Sitemap:` URL).
  - `GET /llms.txt` (`seo.llms`) & `GET /llms-full.txt` (`seo.llms_full`) — `llmstxt.org`-format structured Markdown index & expanded catalog for AI assistants.

### F) GST-Compliant Brandbaba-Style Legal & About Pages
Handled by `App\Http\Controllers\Client\LegalController` (`CmsPage` + `AppSetting` CMS overrides):
- `GET /about` & `GET /about-us` (`client.about`)
- `GET /privacy-policy` (`client.privacy`)
- `GET /terms`, `GET /terms-and-conditions`, & `GET /user-agreement` (`client.terms`, `client.user_agreement`)
- `GET /refund-policy` (`client.refund`)

---

## 3. Payment Webhook → Auto Order → WhatsApp/SMS Flow

```text
[Razorpay / PhonePe Gateway]
        │  POST (CSRF Exempt)
        │  /api/v1/payments/webhook  |  /api/v1/webhooks/plan-activation
        │  /payment/api/webhook      |  /payment/webhook      |  /webhook
        ▼
[SubscriptionController::webhook()]
        │  Reads raw JSON (and unwraps base64 `response` if Classic PhonePe)
        ▼
[RazorpayService::handleWebhookRequest()]
   1. Record incoming hit in `payment_webhooks` (`auth_ok`, `payload_json`, `event`, `status`)
   2. Verify signature:
      • Razorpay: `X-Razorpay-Signature` = HMAC-SHA256(rawPayload, razorpay_webhook_secret)
      • PhonePe: `Authorization` = SHA256("username:password") OR `X-VERIFY`
   3. Idempotency check on `gateway_order_id` / `gateway_payment_id`
      • If already `completed` → update log (`duplicate_ignored`), return HTTP 200
   4. Failure / Failed State (`payment.failed`, `FAILED`, `DECLINED`, etc.)
      • Mark order `status = 'failed'`, `metadata['is_lead'] = true` for Admin Leads CRM
   5. Success Events (`payment.captured`, `order.paid`, `subscription.activated`,
      `subscription.charged`, `invoice.paid`, `order.completed`,
      `subscription.setup.order.completed`, `subscription.redemption.order.completed`):
      • Resolve user from `notes.user_id` / `udf1`, `contact` / `udf3` mobile, or email
      • If user does not exist yet & mobile exists → **Auto-create User account**
      • Resolve active Plan (`notes.plan_id` / `udf4` → fallback active `bhakti-vip`)
      • Inside `DB::transaction`: create/complete `PaymentTransaction` + activate/renew `Subscription`
   6. Dispatch Order Confirmation WhatsApp Template (`WhatsAppService::sendOrderConfirmation`):
      • Reads `whatsapp_enabled`, `whatsapp_gateway_mode` (`sandbox`/`live`), `whatsapp_provider` (`auto`/`brandbaba`/`meta_cloud`),
        `whatsapp_template_name` (or `whatsapp_plan_template_name`), `whatsapp_language`,
        `brandbaba_api_token`, `whatsapp_phone_number_id`, `whatsapp_access_token` from `app_settings`
      • 60-second Cache deduplication lock (`wa_plan_notif_{ref}`) + `metadata['whatsapp']['sent_at']` guard
      • Parameters: `[Customer Name, Plan Name, Expiry Date, ₹Amount, Order Reference]`
      • BrandBaba (`https://brandbaba.tech/api/v1/send-hsm`) includes 10-digit mobile fallback retry
      • Records every dispatch in `notification_logs` (`NotificationLog`)
        ▼
   Returns HTTP 200 JSON (`{ "success": true, "order_created": true, ... }`)
```

### Scheduled Background Commands (`routes/console.php`)
- `php artisan autopay:process-recurring` (`dailyAt('04:00')`) — `App\Console\Commands\ProcessAutoPayRecurringDebitsCommand`
- `php artisan payment:expire-stale-orders` (`everyThirtyMinutes()`) — `App\Console\Commands\ExpireStaleOrdersCommand` (marks pending orders older than 30 minutes as `failed` leads)

---

## 4. Complete REST API Reference (`/api/v1/*`)

Base URL: `/api/v1` (defined in `routes/api.php`)

### A) Health Checks (Public)
| Method | Endpoint | Purpose |
|---|---|---|
| `GET` | `/api/v1/health` | Returns `status` (`ok`/`degraded`), `app`, `database` check, `timestamp` |
| `GET` | `/healthz` | Root Web health probe (DB connection status) |
| `GET` | `/payment/api/health` | Checks Razorpay & PhonePe webhook credential readiness |

### B) Authentication & Account Lifecycle (`AuthController`)
| Method | Endpoint | Auth | Throttle / Notes |
|---|---|---|---|
| `POST` | `/api/v1/auth/send-otp` | Public | `10/min` • Body: `phone`, `phone_country_code` (default `+91`) |
| `POST` | `/api/v1/auth/verify-otp` | Public | `15/min` • Body: `phone`, `phone_country_code`, `otp` • Returns Sanctum Bearer `token` & `user` |
| `POST` | `/api/v1/auth/logout` | `auth:sanctum` | Revokes current access token |
| `POST` | `/api/v1/auth/logout-all` | `auth:sanctum` | Revokes all active device tokens |
| `DELETE` / `POST` | `/api/v1/auth/delete-account` | `auth:sanctum` | Permanently deletes devotee account via `AccountDeletionService` (blocks `super_admin`) |

### C) Profile (`ProfileController` — `auth:sanctum`)
| Method | Endpoint | Purpose |
|---|---|---|
| `GET` | `/api/v1/profile` | Fetch authenticated user profile & subscription state |
| `PUT` | `/api/v1/profile` | Update user name, email, language preference, avatar, etc. |
| `DELETE` | `/api/v1/profile` | Delete authenticated user account |

### D) Content Discovery & CMS (`ContentController`, `DeviceNotificationController` — Public)
| Method | Endpoint | Purpose |
|---|---|---|
| `GET` | `/api/v1/home` | Home feed shelves, featured sliders, and categories |
| `GET` | `/api/v1/categories` | Active devotional categories |
| `GET` | `/api/v1/categories/{id}` | Category details & series/tracks |
| `GET` | `/api/v1/series` | List published devotional series |
| `GET` | `/api/v1/series/{id}` | Series details & episodes list |
| `GET` | `/api/v1/videos/{id}` | Video episode metadata |
| `GET` | `/api/v1/audio` | List published devotional audio tracks |
| `GET` | `/api/v1/audio/{id}` | Audio track metadata |
| `GET` | `/api/v1/search` | Search series, episodes, audio tracks (`?q=`) |
| `GET` | `/api/v1/languages` | Available languages (`gu`, `hi`, `sa`, `en`) |
| `GET` | `/api/v1/cms/{slug}` | Fetch dynamic CMS legal/policy content (`about-us`, `privacy-policy`, `terms-conditions`, `refund-policy`) |
| `POST` | `/api/v1/support` | Submit customer support ticket/request |

### E) Secure Signed Streaming (`StreamController`)
| Method | Endpoint | Middleware | Purpose |
|---|---|---|---|
| `GET` | `/api/v1/stream/{type}/{id}/url` | `entitlement` | (`type`: `episode` or `audio`) Verifies free access or active VIP subscription, returns time-limited HMAC signed playback URL |
| `GET` | `/api/v1/stream/{type}/{id}/play` | `signed.stream` | Named `api.v1.stream.play` • Validates signature/expiry & streams media |

### F) Playback Sync & Favorites (`PlaybackController` — `auth:sanctum`)
| Method | Endpoint | Purpose |
|---|---|---|
| `POST` | `/api/v1/playback/progress` | Save playback timestamp (`media_type`, `media_id`, `progress_seconds`, `is_completed`) |
| `GET` | `/api/v1/playback/continue-watching` | Resume list for video episodes |
| `GET` | `/api/v1/playback/continue-listening` | Resume list for audio tracks |
| `GET` | `/api/v1/playback/history` | Recent playback history |
| `GET` | `/api/v1/favorites` | List saved favorite tracks/albums |
| `POST` | `/api/v1/favorites/toggle` | Toggle favorite (`favoritable_type`, `favoritable_id`) |

### G) Subscriptions, Payments & Webhooks (`SubscriptionController`)
| Method | Endpoint | Auth | Purpose |
|---|---|---|---|
| `GET` | `/api/v1/plans` | Public | Returns active VIP plan (`bhakti-vip`: `₹5` 1-day trial / `₹599` monthly) |
| `GET` | `/api/v1/subscriptions/current` | `auth:sanctum` | Current subscription status & VIP entitlement check |
| `POST` | `/api/v1/subscriptions/trial` | `auth:sanctum` | Trial eligibility initiation |
| `POST` | `/api/v1/subscriptions/checkout` | `auth:sanctum` | Create payment order / subscription mandate |
| `POST` | `/api/v1/subscriptions/verify-payment` | `auth:sanctum` | Server-side signature verification & VIP activation |
| `POST` | `/api/v1/subscriptions/cancel` | `auth:sanctum` | Cancel active auto-renew subscription |
| `GET` | `/api/v1/payments/history` | `auth:sanctum` | Paginated user order history |
| `POST` | `/api/v1/payments/webhook` | Signature | Gateway webhook receiver (CSRF-exempt) |
| `POST` | `/api/v1/webhooks/plan-activation` | Signature | Gateway webhook receiver alias (CSRF-exempt) |

### H) Device Push Tokens & Notifications (`DeviceNotificationController` — `auth:sanctum`)
| Method | Endpoint | Purpose |
|---|---|---|
| `POST` | `/api/v1/devices/register` | Register device push token (`fcm_token`, `device_type`) |
| `DELETE` | `/api/v1/devices/{id}` | Remove device registration |
| `GET` | `/api/v1/notifications` | Fetch user push notifications |

---

## 5. Admin Panel Flow (`/admin/*` — `auth` + `admin` Middleware)

Handled by `AdminAuthController`, `AdminDashboardController`, and `AdminCatalogController`:
- **Auth**: `GET/POST /admin/login`, `POST /admin/logout`
- **Dashboard & Users**: `GET /admin` (`admin.dashboard`), `GET /admin/users`, `POST /admin/users/{id}/toggle`
- **Catalog CRUD**:
  - Categories (`/admin/categories`), Series (`/admin/series`), Episodes (`/admin/episodes`), Audio (`/admin/audio`)
  - Artists (`/admin/artists`), Albums (`/admin/albums`), Playlists (`/admin/playlists`), Live Streams (`/admin/live-streams`), Home Sections (`/admin/home-sections`)
- **Plans, Subscriptions & Failed Lead CRM**:
  - `GET /admin/plans` (+ store/update/delete), `GET /admin/subscriptions`
  - `GET /admin/payments` (`?tab=all` or `?tab=leads` for failed/abandoned orders)
  - `POST /admin/payments/{id}/follow-up` (toggle lead follow-up status)
- **Webhook Monitor & 1-Click Simulator (`/admin/webhooks`)**:
  - `GET /admin/webhooks` displays raw `payment_webhooks` logs & `notification_logs` audit history
  - `POST /admin/webhooks/simulate` triggers live `subscription.setup.order.completed`, `order.completed`, or `order.failed` simulation end-to-end
- **Settings, WhatsApp/SMS Diagnostics, SEO & CMS (`/admin/settings`)**:
  - Manage General info, Razorpay & PhonePe webhook credentials, WhatsApp (`whatsapp_enabled`, `whatsapp_gateway_mode`, `whatsapp_provider`, `whatsapp_template_name`, `brandbaba_api_token`, `whatsapp_language`, Meta Cloud IDs), SMS (`sms_gateway_mode`, `sms_gateway_provider`, `fast2sms_api_key`), SEO & LLM settings (`seo_default_description`, `seo_default_keywords`, `seo_google_verification`, `seo_robots_policy`, `seo_llms_summary`, `seo_allow_ai_bots`), and dynamic CMS pages (`about_us`, `privacy_policy`, `terms_conditions`, `refund_policy`).
  - Diagnostics: `POST /admin/settings/test-whatsapp` and `POST /admin/settings/test-sms`
  - Audit Trail: `GET /admin/audit-logs`
