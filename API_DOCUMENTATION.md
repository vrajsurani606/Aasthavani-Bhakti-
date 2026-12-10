# ॐ BHAKTI STREAM (ભક્તિ સ્ટ્રીમ પ્રો) — ANDROID DEVELOPER API SPECIFICATION & INTEGRATION GUIDE

> **Version:** `v1.0.0 Enterprise`  
> **Target Audience:** Android App Developers (Kotlin / Java) & Cross-Platform (Flutter / React Native)  
> **Protocol:** HTTPS / RESTful JSON  
> **Authentication:** Bearer Token via Laravel Sanctum  
> **Security Features:** HMAC cryptographic signed streaming, dynamic mobile watermark, single-device session sync, Razorpay native gateway.

---

## 📑 TABLE OF CONTENTS

1. [Environment & Base URLs](#1-environment--base-urls)
2. [Global Headers & Conventions](#2-global-headers--conventions)
3. [Standard Response Structures](#3-standard-response-structures)
4. [API Endpoints Catalog](#4-api-endpoints-catalog)
   - [4.1 Authentication & Session (OTP Login)](#41-authentication--session-otp-login)
   - [4.2 Devotee Profile & Account Deletion](#42-devotee-profile--account-deletion)
   - [4.3 Home Discovery & Categories](#43-home-discovery--categories)
   - [4.4 Katha & Video Series (CMS)](#44-katha--video-series-cms)
   - [4.5 Audio Bhajans & Aarti](#45-audio-bhajans--aarti)
   - [4.6 Secure Media Streaming & Anti-Piracy](#46-secure-media-streaming--anti-piracy)
   - [4.7 Playback Progress & Continue Watching](#47-playback-progress--continue-watching)
   - [4.8 Favorites & Bookmarks](#48-favorites--bookmarks)
   - [4.9 VIP Subscriptions & Razorpay Payment](#49-vip-subscriptions--razorpay-payment)
   - [4.10 Push Notifications & Devices](#410-push-notifications--devices)
   - [4.11 Search & Support](#411-search--support)
5. [Anti-Piracy & DRM Implementation (Android)](#5-anti-piracy--drm-implementation-android)
6. [Android Kotlin Integration Code (Retrofit + ExoPlayer + Razorpay)](#6-android-kotlin-integration-code)
7. [Error Codes Dictionary](#7-error-codes-dictionary)

---

## 1. ENVIRONMENT & BASE URLS

| Environment | Base URL | Notes |
|:---|:---|:---|
| **Local Emulator** | `http://10.0.2.2:8085/api/v1` | Standard Android Emulator loopback to host PC |
| **Local Device (Wi-Fi)** | `http://<YOUR_PC_LAN_IP>:8085/api/v1` | e.g. `http://192.168.1.15:8085/api/v1` |
| **Production Server** | `https://api.bhaktistream.com/api/v1` | Production domain with SSL (HTTPS) |

> ⚠️ **Android Cleartext Notice (Local Testing Only):**  
> If testing over HTTP on local networks, ensure your `AndroidManifest.xml` includes:  
> `android:usesCleartextTraffic="true"` or configure `network_security_config.xml`.

---

## 2. GLOBAL HEADERS & CONVENTIONS

### Required Headers on Every Request:
```http
Accept: application/json
Content-Type: application/json
X-Device-Id: <UNIQUE_DEVICE_UUID>
X-Device-Type: android
```

### Authenticated Endpoints:
```http
Authorization: Bearer <ACCESS_TOKEN>
```

---

## 3. STANDARD RESPONSE STRUCTURES

### Success Response (`200 OK`, `201 Created`):
```json
{
  "success": true,
  "message": "Data retrieved successfully",
  "data": { ... }
}
```

### Error Response (`400 Bad Request`, `401 Unauthorized`, `403 Forbidden`, `422 Validation`):
```json
{
  "success": false,
  "message": "Subscription required to stream this premium episode.",
  "error_code": "PREMIUM_REQUIRED",
  "errors": {
    "field_name": [
      "The field_name is required."
    ]
  }
}
```

---

## 4. API ENDPOINTS CATALOG

---

### 4.1 AUTHENTICATION & SESSION (OTP LOGIN)

#### 1. Send OTP
Sends a 6-digit OTP via SMS to the devotee's phone number.
* **Method:** `POST`
* **Endpoint:** `/auth/send-otp`
* **Rate Limit:** 10 requests / minute per IP
* **Request Body:**
```json
{
  "phone": "9876543210",
  "country_code": "+91"
}
```
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "message": "OTP sent successfully",
  "data": {
    "phone": "9876543210",
    "expires_in_seconds": 300
  }
}
```

---

#### 2. Verify OTP & Obtain Token
Verifies the 6-digit OTP, registers the user if new, creates a Sanctum Bearer token, and links device info.
* **Method:** `POST`
* **Endpoint:** `/auth/verify-otp`
* **Rate Limit:** 15 requests / minute
* **Request Body:**
```json
{
  "phone": "9876543210",
  "country_code": "+91",
  "otp": "123456",
  "device_id": "4b5d2e3a-9f1c-4b8a-bb33-0192837465ab",
  "device_name": "Samsung Galaxy S24 Ultra",
  "device_type": "android"
}
```
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Login successful",
  "token": "1|qX8yA0vK1LpQ3mN6rT9wZ...",
  "user": {
    "id": 14,
    "name": "Bhakti Premi",
    "phone": "9876543210",
    "phone_country_code": "+91",
    "email": "devotee@bhaktistream.com",
    "country": "IN",
    "language_preference": "gu",
    "has_active_subscription": true
  }
}
```

---

#### 3. Logout (Current Device)
Revokes the token for the current device session.
* **Method:** `POST`
* **Endpoint:** `/auth/logout`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Logged out successfully from this device"
}
```

---

#### 4. Logout All Devices
Revokes all tokens issued to the user across all devices.
* **Method:** `POST`
* **Endpoint:** `/auth/logout-all`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Logged out successfully from all devices"
}
```

---

### 4.2 DEVOTEE PROFILE & ACCOUNT DELETION

#### 1. Get Profile Details
* **Method:** `GET`
* **Endpoint:** `/profile`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "id": 14,
    "name": "Bhakti Premi",
    "phone": "9876543210",
    "phone_country_code": "+91",
    "email": "devotee@bhaktistream.com",
    "email_verified": true,
    "gender": "male",
    "country": "IN",
    "language_preference": "gu",
    "avatar": "https://images.unsplash.com/photo-1544717305-2782549b5136?w=160",
    "role": "user",
    "has_active_subscription": true,
    "subscription": {
      "id": 5,
      "plan_name": "વાર્ષિક ભક્તિ પાવન પાસ (Annual VIP)",
      "status": "active",
      "starts_at": "2026-10-28T10:00:00Z",
      "ends_at": "2027-10-28T10:00:00Z",
      "trial_ends_at": null,
      "auto_renew": true
    }
  }
}
```

---

#### 2. Update Profile
* **Method:** `PUT`
* **Endpoint:** `/profile`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Request Body:**
```json
{
  "name": "Ramesh Patel",
  "email": "ramesh.patel@gmail.com",
  "gender": "male",
  "country": "IN",
  "language_preference": "gu"
}
```
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Profile updated successfully",
  "data": { ... }
}
```

---

#### 3. Delete Account (Google Play & Privacy Compliance)
Permanently soft-deletes the user's account, revokes all tokens, and unregisters devices.
* **Method:** `DELETE`
* **Endpoint:** `/profile`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Account deleted successfully in accordance with privacy guidelines."
}
```

---

### 4.3 HOME DISCOVERY & CATEGORIES

#### 1. Dynamic Home Screen Feed
Aggregates banners, continue watching items, continue listening items, deity categories, trending videos, and popular audio tracks in a single call.
* **Method:** `GET`
* **Endpoint:** `/home?lang=gu`
* **Headers:** `Authorization: Bearer <TOKEN>` *(Optional, but returns personal continue watching/listening if passed)*
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "banners": [
      {
        "id": 1,
        "title": "શ્રી રામચરિતમાનસ સંપૂર્ણ કથા",
        "artist_narrator": "પૂજ્ય સંત ગણ",
        "banner_url": "https://images.unsplash.com/photo-1544717305-2782549b5136?w=1200",
        "thumbnail": "https://images.unsplash.com/photo-1544717305-2782549b5136?w=600",
        "is_premium": false,
        "category": { "id": 1, "name": "રામ કથા" }
      }
    ],
    "continue_watching": [
      {
        "id": 12,
        "media_type": "episode",
        "media_id": 4,
        "position_seconds": 920,
        "total_seconds": 2100,
        "episode": {
          "id": 4,
          "title": "બાલકાંડ - શ્રી રામ જન્મ ઉત્સવ",
          "series": { "title": "શ્રી રામચરિતમાનસ" }
        }
      }
    ],
    "continue_listening": [],
    "categories": [
      {
        "id": 1,
        "name": "રામ કથા",
        "slug": "ram-katha",
        "icon_url": "https://...",
        "thumbnail": "https://..."
      }
    ],
    "trending_videos": [
      {
        "id": 1,
        "title": "અર્જુન વિષાદ યોગ — ગીતા સાર",
        "thumbnail": "https://...",
        "duration_seconds": 1800,
        "views_count": 14250,
        "is_premium": false
      }
    ],
    "popular_audio": [
      {
        "id": 3,
        "title": "શ્રી હનુમાન ચાલીસા (દિવ્ય ધૂન)",
        "artist_narrator": "હરિહરન",
        "duration_seconds": 580,
        "plays_count": 35400,
        "is_premium": false
      }
    ],
    "darshan_gallery": [
      {
        "id": 1,
        "temple": "શ્રી સોમનાથ જ્યોતિર્લિંગ",
        "location": "પ્રભાસ પાટણ, ગુજરાત",
        "darshan": "પ્રભાત મહાપૂજા & સ્વર્ણ શૃંગાર દર્શન",
        "image": "https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=1200",
        "tag": "જ્યોતિર્લિંગ"
      }
    ],
    "top_artists": [
      {
        "name": "અનૂપ જલોટા",
        "title": "ભજન સમ્રાટ",
        "tracks_count": "૨૫૦+ ભજન",
        "image": "https://images.unsplash.com/photo-1544717305-2782549b5136?w=400"
      }
    ],
    "live_tickers": [
      {
        "title": "શ્રી સોમનાથ જ્યોતિર્લિંગ — પ્રભાત મહાપૂજા લાઈવ દર્શન",
        "location": "સોમનાથ"
      }
    ],
    "vip_plans": [
      {
        "id": 1,
        "name": "માસિક VIP સભ્યપદ",
        "price": 199.00,
        "duration_days": 30,
        "trial_duration_days": 7
      }
    ]
  }
}
```

---

#### 2. Get All Categories
* **Method:** `GET`
* **Endpoint:** `/categories`
* **Success Response (`200 OK`):** List of categories with child subcategories.

---

#### 3. Category Detail View
* **Method:** `GET`
* **Endpoint:** `/categories/{id}`
* **Success Response (`200 OK`):** Contains category meta, associated series (paginated), and audio tracks (paginated).

---

### 4.4 KATHA & VIDEO SERIES (CMS)

#### 1. List Series (Filterable & Paginated)
* **Method:** `GET`
* **Endpoint:** `/series?category_id={id}&is_premium={0|1}&search={term}&page={page}`
* **Query Parameters:**
  - `category_id` *(optional)*: Filter by Category ID
  - `is_premium` *(optional)*: `1` for VIP only, `0` for free
  - `search` *(optional)*: Search query string
  - `page` *(optional)*: Page number (Default: `1`)
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "title": "શ્રીમદ્ ભગવદ્ ગીતા રહસ્ય",
        "slug": "shrimad-bhagavad-gita",
        "artist_narrator": "સ્વામી ચિન્મયાનંદ સરસ્વતી",
        "thumbnail": "https://...",
        "banner": "https://...",
        "is_premium": true,
        "episodes_count": 18,
        "category": { "name": "શ્રી કૃષ્ણ લીલા" }
      }
    ],
    "last_page": 3,
    "total": 35
  }
}
```

---

#### 2. Series Detail (With Seasons & Episode List)
* **Method:** `GET`
* **Endpoint:** `/series/{id}`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "title": "શ્રીમદ્ ભગવદ્ ગીતા રહસ્ય",
    "description": "માનવ જીવનની તમામ સમસ્યાઓનું દિવ્ય માર્ગદર્શન.",
    "artist_narrator": "સ્વામી ચિન્મયાનંદ સરસ્વતી",
    "thumbnail": "https://...",
    "banner": "https://...",
    "is_premium": true,
    "episodes": [
      {
        "id": 101,
        "episode_number": 1,
        "title": "પ્રથમ અધ્યાય: અર્જુન વિષાદ યોગ",
        "duration_seconds": 2400,
        "thumbnail": "https://...",
        "is_premium": true
      },
      {
        "id": 102,
        "episode_number": 2,
        "title": "દ્વિતીય અધ્યાય: સાંખ્ય યોગ",
        "duration_seconds": 2150,
        "thumbnail": "https://...",
        "is_premium": true
      }
    ]
  }
}
```

---

#### 3. Single Episode Detail
* **Method:** `GET`
* **Endpoint:** `/videos/{id}`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "episode": {
      "id": 101,
      "series_id": 1,
      "title": "પ્રથમ અધ્યાય: અર્જુન વિષાદ યોગ",
      "description": "કુરુક્ષેત્રના મેદાનમાં અર્જુનનો મોહ...",
      "duration_seconds": 2400,
      "views_count": 5210,
      "is_premium": true,
      "series": {
        "id": 1,
        "title": "શ્રીમદ્ ભગવદ્ ગીતા રહસ્ય"
      }
    },
    "related_episodes": [ ... ]
  }
}
```

---

### 4.5 AUDIO BHAJANS & AARTI

#### 1. List Audio Tracks
* **Method:** `GET`
* **Endpoint:** `/audio?category_id={id}&album_id={id}&is_premium={0|1}&page={page}`
* **Success Response (`200 OK`):** Paginated list of audio tracks.

---

#### 2. Audio Track Detail
* **Method:** `GET`
* **Endpoint:** `/audio/{id}`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "id": 7,
    "title": "શ્રી હનુમાન ચાલીસા",
    "artist_narrator": "હરિહરન",
    "lyrics": "દોહા: શ્રી ગુરુ ચરણ સરોજ રજ...",
    "duration_seconds": 580,
    "thumbnail": "https://...",
    "plays_count": 35401,
    "is_premium": false,
    "album": { "title": "દિવ્ય હનુમાન સ્તુતિ" }
  }
}
```

---

### 4.6 SECURE MEDIA STREAMING & ANTI-PIRACY

> 🔒 **Security Guarantee:**  
> Direct MP4 / M3U8 video URLs are **never exposed** in plain public APIs.  
> The Android client requests a short-lived cryptographic signed URL. The server verifies entitlement (VIP subscription / trial) first, then issues a token valid for 30 minutes.

#### 1. Request Signed Streaming URL
* **Method:** `GET`
* **Endpoint:** `/stream/{type}/{id}/url`
  - `{type}`: `episode` or `audio`
  - `{id}`: Episode ID or Audio Track ID
* **Headers:** `Authorization: Bearer <TOKEN>` *(Mandatory if item is VIP)*
* **Possible Responses:**
  - **Success (`200 OK`):**
  ```json
  {
    "success": true,
    "data": {
      "stream_url": "http://10.0.2.2:8085/api/v1/stream/episode/101/play?expires=1793280000&user=14&sig=3fa9b1c7...",
      "expires_in_minutes": 30
    }
  }
  ```
  - **VIP Entitlement Blocked (`403 Forbidden`):**
  ```json
  {
    "success": false,
    "message": "Subscription required to stream this premium episode.",
    "error_code": "PREMIUM_REQUIRED"
  }
  ```
  *(Action for Android: Prompt devotee to open VIP Plans bottom sheet).*

---

#### 2. Play Stream (ExoPlayer Destination)
* **Method:** `GET`
* **Endpoint:** `/stream/{type}/{id}/play?expires={ts}&user={id}&sig={hmac}`
* **Behavior:**  
  The endpoint verifies the HMAC signature. If valid, it returns HTTP 206 Partial Content byte ranges (for `.mp4`) or redirects to the secure CDN / HLS manifest (`.m3u8`). Pass this URL directly to ExoPlayer!

---

### 4.7 PLAYBACK PROGRESS & CONTINUE WATCHING

#### 1. Save Playback Position
Send periodic pings from ExoPlayer (e.g. every 10–15 seconds or on Pause/Exit).
* **Method:** `POST`
* **Endpoint:** `/playback/progress`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Request Body:**
```json
{
  "media_type": "episode",
  "media_id": 101,
  "position_seconds": 645,
  "total_seconds": 2400
}
```
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "position_seconds": 645,
    "total_seconds": 2400,
    "is_completed": false
  }
}
```
*(Note: If position / total >= 92%, `is_completed` is automatically set to `true`).*

---

#### 2. Get Continue Watching (Video Episodes)
* **Method:** `GET`
* **Endpoint:** `/playback/continue-watching`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):** Paginated in-progress episodes.

---

#### 3. Get Continue Listening (Audio Bhajans)
* **Method:** `GET`
* **Endpoint:** `/playback/continue-listening`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):** Paginated in-progress audio tracks.

---

### 4.8 FAVORITES & BOOKMARKS

#### 1. Toggle Favorite (Add / Remove)
* **Method:** `POST`
* **Endpoint:** `/favorites/toggle`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Request Body:**
```json
{
  "favoritable_type": "series",
  "favoritable_id": 1
}
```
*(Valid `favoritable_type` options: `series`, `episode`, `audio_track`, `audio_album`)*
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "is_favorite": true,
  "message": "Added to favorites"
}
```

---

#### 2. Get User's Favorites
* **Method:** `GET`
* **Endpoint:** `/favorites`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):** Paginated favorites list.

---

### 4.9 VIP SUBSCRIPTIONS & RAZORPAY PAYMENT

#### 1. Get Subscription Plans
* **Method:** `GET`
* **Endpoint:** `/plans`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "માસિક ભક્તિ પાસ (Monthly VIP)",
      "slug": "monthly-pass",
      "price": "99.00",
      "duration_days": 30,
      "trial_duration_days": 7,
      "badge": "૭-દિવસ ફ્રી ટ્રાયલ",
      "features": ["સંપૂર્ણ HD કથા એક્સેસ", "ઓડિયો ડાઉનલોડ", "વિના જાહેરાત"]
    },
    {
      "id": 2,
      "name": "વાર્ષિક ભક્તિ પાવન પાસ (Annual VIP)",
      "slug": "annual-pass",
      "price": "799.00",
      "duration_days": 365,
      "trial_duration_days": 7,
      "badge": "સૌથી લોકપ્રિય (Best Value)",
      "features": ["સંપૂર્ણ VIP એક્સેસ", "૧૨ મહિના અખંડ ભક્તિ", "પ્રાથમિક ગ્રાહક સહાય"]
    }
  ]
}
```

---

#### 2. Start 7-Day Free Trial
Activates instant VIP trial for eligible devotees without requiring credit/debit card upfront.
* **Method:** `POST`
* **Endpoint:** `/subscriptions/trial`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Request Body:**
```json
{
  "plan_id": 1
}
```
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Free trial activated successfully!",
  "data": {
    "status": "trial",
    "trial_ends_at": "2026-11-04T10:00:00Z"
  }
}
```

---

#### 3. Checkout Order (Generate Razorpay Order)
* **Method:** `POST`
* **Endpoint:** `/subscriptions/checkout`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Request Body:**
```json
{
  "plan_id": 2
}
```
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "order_id": "order_ODZ19827364",
    "amount": 79900,
    "currency": "INR",
    "key_id": "rzp_test_bhakti_dev2026",
    "plan_name": "વાર્ષિક ભક્તિ પાવન પાસ (Annual VIP)",
    "user": {
      "name": "Bhakti Premi",
      "phone": "9876543210",
      "email": "devotee@bhaktistream.com"
    }
  }
}
```
*(Pass `order_id`, `amount`, and `key_id` directly to Razorpay Android SDK).*

---

#### 4. Verify Razorpay Payment Signature
Call this endpoint from `PaymentResultWithDataListener.onPaymentSuccess` in Android.
* **Method:** `POST`
* **Endpoint:** `/subscriptions/verify-payment`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Request Body:**
```json
{
  "order_id": "order_ODZ19827364",
  "payment_id": "pay_OEZ49821736",
  "signature": "9b12a87c53d10f92b7c..."
}
```
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Payment verified and VIP subscription activated successfully!",
  "data": {
    "subscription_id": 18,
    "status": "active",
    "ends_at": "2027-10-28T10:00:00Z"
  }
}
```

---

#### 5. Get Current Subscription Status
* **Method:** `GET`
* **Endpoint:** `/subscriptions/current`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):** Returns active plan, expiry date, and trial state.

---

### 4.10 PUSH NOTIFICATIONS & DEVICES

#### 1. Register Device & FCM Push Token
Call whenever FCM generates or refreshes the device token (`FirebaseMessaging.getInstance().token`).
* **Method:** `POST`
* **Endpoint:** `/devices/register`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Request Body:**
```json
{
  "device_id": "4b5d2e3a-9f1c-4b8a-bb33-0192837465ab",
  "device_name": "OnePlus 11 5G",
  "device_type": "android",
  "push_token": "fXk8-1mK7Lp:APA91bF2Q..."
}
```

---

#### 2. Get User Notifications List
* **Method:** `GET`
* **Endpoint:** `/notifications`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Success Response (`200 OK`):** Paginated notifications with title, body, payload, and read status.

---

### 4.11 SEARCH & SUPPORT

#### 1. Global Instant Search
* **Method:** `GET`
* **Endpoint:** `/search?q={query}`
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "series": [ ... ],
    "episodes": [ ... ],
    "audio": [ ... ]
  }
}
```

---

#### 2. Submit Devotee Support Query / Grievance
* **Method:** `POST`
* **Endpoint:** `/support`
* **Request Body:**
```json
{
  "subject": "Audio playback query",
  "message": "Aarti audio stops when screen is locked.",
  "email": "user@example.com",
  "phone": "9876543210"
}
```

---

## 5. ANTI-PIRACY & DRM IMPLEMENTATION (ANDROID)

To safeguard sacred spiritual content against unauthorized copying, Android developers must adhere to the following **3 anti-piracy rules**:

### 1. Screen Capture & Recording Prevention
In all Activities containing video playback (e.g. `PlayerActivity.kt`), block screenshots and screen recorders:
```kotlin
override fun onCreate(savedInstanceState: Bundle?) {
    super.onCreate(savedInstanceState)
    // Anti-Piracy: Block screenshots, screen recording & Chromecast mirroring
    window.setFlags(
        WindowManager.LayoutParams.FLAG_SECURE,
        WindowManager.LayoutParams.FLAG_SECURE
    )
    setContentView(R.layout.activity_player)
}
```

### 2. Floating Devotee Watermark (Dynamic Deterrent)
Overlay a subtle, semi-transparent TextView across the ExoPlayer surface showing:
```
Bhakti Stream | +91 9876543210 | ID: 14
```
Shift its position randomly every 20 seconds. If someone records the physical screen with an external phone camera, the leak can be traced back to the exact user account immediately.

### 3. Single Active Device Policy
Each account is bound to their active registered device ID. If a user logs in on Device B, Device A's token can be invalidated to protect against subscription sharing.

---

## 6. ANDROID KOTLIN INTEGRATION CODE

### 1. Retrofit API Client with Auto-Auth & Header Injection

```kotlin
// NetworkClient.kt
package com.bhaktistream.app.network

import android.content.Context
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

object NetworkClient {

    private const val BASE_URL = "http://10.0.2.2:8085/api/v1/" // Emulator loopback

    fun create(context: Context, tokenProvider: () -> String?): BhaktiApiService {
        val authInterceptor = Interceptor { chain ->
            val original = chain.request()
            val builder = original.newBuilder()
                .header("Accept", "application/json")
                .header("Content-Type", "application/json")
                .header("X-Device-Id", DeviceUtils.getDeviceId(context))
                .header("X-Device-Type", "android")

            val token = tokenProvider()
            if (!token.isNullOrEmpty()) {
                builder.header("Authorization", "Bearer $token")
            }

            chain.proceed(builder.build())
        }

        val logging = HttpLoggingInterceptor().apply {
            level = HttpLoggingInterceptor.Level.BODY
        }

        val client = OkHttpClient.Builder()
            .addInterceptor(authInterceptor)
            .addInterceptor(logging)
            .connectTimeout(30, TimeUnit.SECONDS)
            .readTimeout(30, TimeUnit.SECONDS)
            .build()

        return Retrofit.Builder()
            .baseUrl(BASE_URL)
            .client(client)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(BhaktiApiService::class.java)
    }
}
```

---

### 2. Retrofit Interface Declaration (`BhaktiApiService.kt`)

```kotlin
package com.bhaktistream.app.network

import retrofit2.Response
import retrofit2.http.*

interface BhaktiApiService {

    // Auth
    @POST("auth/send-otp")
    suspend fun sendOtp(@Body request: SendOtpRequest): Response<ApiResponse<OtpSentData>>

    @POST("auth/verify-otp")
    suspend fun verifyOtp(@Body request: VerifyOtpRequest): Response<AuthResponse>

    @POST("auth/logout")
    suspend fun logout(): Response<ApiResponse<Unit>>

    // Profile
    @GET("profile")
    suspend fun getProfile(): Response<ApiResponse<UserProfile>>

    // Home & Discovery
    @GET("home")
    suspend fun getHomeFeed(@Query("lang") lang: String = "gu"): Response<ApiResponse<HomeFeed>>

    @GET("series")
    suspend fun getSeries(
        @Query("category_id") categoryId: Int? = null,
        @Query("is_premium") isPremium: Int? = null,
        @Query("page") page: Int = 1
    ): Response<ApiResponse<PaginatedList<SeriesItem>>>

    @GET("series/{id}")
    suspend fun getSeriesDetail(@Path("id") id: Int): Response<ApiResponse<SeriesDetail>>

    // Streaming
    @GET("stream/{type}/{id}/url")
    suspend fun getStreamUrl(
        @Path("type") type: String, // "episode" or "audio"
        @Path("id") id: Int
    ): Response<ApiResponse<StreamUrlData>>

    // Playback Sync
    @POST("playback/progress")
    suspend fun syncPlaybackProgress(@Body request: PlaybackProgressRequest): Response<ApiResponse<Unit>>

    // Subscriptions
    @GET("plans")
    suspend fun getPlans(): Response<ApiResponse<List<PlanItem>>>

    @POST("subscriptions/trial")
    suspend fun startTrial(@Body request: PlanActionRequest): Response<ApiResponse<SubscriptionStatus>>

    @POST("subscriptions/checkout")
    suspend fun checkout(@Body request: PlanActionRequest): Response<ApiResponse<RazorpayOrderData>>

    @POST("subscriptions/verify-payment")
    suspend fun verifyPayment(@Body request: PaymentVerificationRequest): Response<ApiResponse<SubscriptionStatus>>
}
```

---

### 3. ExoPlayer HLS & MP4 Playback Implementation (`PlayerActivity.kt`)

```kotlin
package com.bhaktistream.app.ui

import android.os.Bundle
import android.view.WindowManager
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.media3.common.MediaItem
import androidx.media3.exoplayer.ExoPlayer
import com.bhaktistream.app.databinding.ActivityPlayerBinding
import com.bhaktistream.app.network.NetworkClient
import com.bhaktistream.app.network.PlaybackProgressRequest
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch

class PlayerActivity : AppCompatActivity() {

    private lateinit var binding: ActivityPlayerBinding
    private var exoPlayer: ExoPlayer? = null
    private var syncJob: Job? = null
    private var episodeId: Int = 0

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        
        // 1. Prevent Screenshots & Screen Recording
        window.setFlags(
            WindowManager.LayoutParams.FLAG_SECURE,
            WindowManager.LayoutParams.FLAG_SECURE
        )

        binding = ActivityPlayerBinding.inflate(layoutInflater)
        setContentView(binding.root)

        episodeId = intent.getIntExtra("EXTRA_EPISODE_ID", 0)
        initPlayerAndFetchStream()
    }

    private fun initPlayerAndFetchStream() {
        lifecycleScope.launch {
            try {
                // Request Signed Time-Limited Streaming URL
                val api = NetworkClient.create(this@PlayerActivity) { SessionManager.getToken() }
                val response = api.getStreamUrl("episode", episodeId)

                if (response.isSuccessful && response.body()?.data != null) {
                    val streamUrl = response.body()!!.data.streamUrl

                    exoPlayer = ExoPlayer.Builder(this@PlayerActivity).build().apply {
                        binding.playerView.player = this
                        setMediaItem(MediaItem.fromUri(streamUrl))
                        prepare()
                        playWhenReady = true
                    }

                    // Start periodic playback progress sync (every 10s)
                    startProgressReporting()
                } else if (response.code() == 403) {
                    // VIP subscription required
                    showUpgradeSubscriptionModal()
                }
            } catch (e: Exception) {
                e.printStackTrace()
            }
        }
    }

    private fun startProgressReporting() {
        syncJob = lifecycleScope.launch {
            while (isActive) {
                delay(10_000) // 10 seconds
                exoPlayer?.let { player ->
                    if (player.isPlaying) {
                        val currentSeconds = (player.currentPosition / 1000).toInt()
                        val totalSeconds = (player.duration / 1000).toInt()

                        if (totalSeconds > 0) {
                            val api = NetworkClient.create(this@PlayerActivity) { SessionManager.getToken() }
                            api.syncPlaybackProgress(
                                PlaybackProgressRequest("episode", episodeId, currentSeconds, totalSeconds)
                            )
                        }
                    }
                }
            }
        }
    }

    override fun onDestroy() {
        super.onDestroy()
        syncJob?.cancel()
        exoPlayer?.release()
        exoPlayer = null
    }
}
```

---

### 4. Razorpay Native Android SDK Payment Flow

```kotlin
// PaymentActivity.kt
package com.bhaktistream.app.ui

import android.os.Bundle
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.bhaktistream.app.network.NetworkClient
import com.bhaktistream.app.network.PaymentVerificationRequest
import com.bhaktistream.app.network.PlanActionRequest
import com.razorpay.Checkout
import com.razorpay.PaymentData
import com.razorpay.PaymentResultWithDataListener
import kotlinx.coroutines.launch
import org.json.JSONObject

class PaymentActivity : AppCompatActivity(), PaymentResultWithDataListener {

    private var currentOrderId: String? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        Checkout.preload(applicationContext)
    }

    fun initiatePlanPurchase(planId: Int) {
        lifecycleScope.launch {
            val api = NetworkClient.create(this@PaymentActivity) { SessionManager.getToken() }
            val response = api.checkout(PlanActionRequest(planId))

            if (response.isSuccessful && response.body()?.data != null) {
                val order = response.body()!!.data
                currentOrderId = order.orderId

                // Launch Razorpay standard checkout dialog
                val checkout = Checkout()
                checkout.setKeyID(order.keyId)

                val options = JSONObject().apply {
                    put("name", "Bhakti Stream")
                    put("description", order.planName)
                    put("order_id", order.orderId)
                    put("currency", "INR")
                    put("amount", order.amount) // In Paise
                    put("prefill.contact", order.user.phone)
                    put("prefill.email", order.user.email)
                    put("theme.color", "#F59E0B") // Temple Golden saffron theme
                }

                checkout.open(this@PaymentActivity, options)
            }
        }
    }

    override fun onPaymentSuccess(razorpayPaymentId: String?, paymentData: PaymentData?) {
        val paymentId = razorpayPaymentId ?: paymentData?.paymentId ?: return
        val signature = paymentData?.signature ?: return
        val orderId = currentOrderId ?: return

        lifecycleScope.launch {
            val api = NetworkClient.create(this@PaymentActivity) { SessionManager.getToken() }
            val response = api.verifyPayment(
                PaymentVerificationRequest(orderId, paymentId, signature)
            )

            if (response.isSuccessful) {
                Toast.makeText(this@PaymentActivity, "જય શ્રી કૃષ્ણ! VIP પ્લાન સક્રિય થઈ ગયો છે.", Toast.LENGTH_LONG).show()
                finish()
            }
        }
    }

    override fun onPaymentError(errorCode: Int, response: String?, paymentData: PaymentData?) {
        Toast.makeText(this, "પેમેન્ટ નિષ્ફળ થયું: $response", Toast.LENGTH_LONG).show()
    }
}
```

---

## 7. ERROR CODES DICTIONARY

When an API call returns HTTP 4xx, inspect the `error_code` string in the JSON payload to trigger appropriate UI dialogs in Android:

| Error Code | HTTP Code | Meaning | Recommended Android Action |
|:---|:---:|:---|:---|
| `PREMIUM_REQUIRED` | `403` | Content requires active VIP subscription | Open VIP Subscription BottomSheet modal |
| `INVALID_OTP` | `400` | Wrong 6-digit OTP entered | Show inline error: "અમાન્ય OTP, કૃપા કરીને ફરી પ્રયાસ કરો" |
| `OTP_EXPIRED` | `400` | OTP expired (> 5 minutes) | Request user to click "Resend OTP" |
| `TRIAL_ALREADY_USED` | `400` | User already redeemed 7-day trial | Show dialog: "તમે અગાઉ ફ્રી ટ્રાયલ મેળવી ચૂક્યા છો" |
| `STREAM_EXPIRED` | `403` | Signed temporal link expired | Silently call `/stream/{type}/{id}/url` to refresh link |
| `UNAUTHENTICATED` | `401` | Token invalid or revoked | Clear local SharedPreferences & redirect to OTP Login |
| `VALIDATION_ERROR` | `422` | Invalid input payload | Display validation errors under respective form fields |

---

## 8. QUICK START SUMMARY FOR THE ANDROID TEAM

1. **Base URL:** `http://10.0.2.2:8085/api/v1` for Android Emulator or `http://<YOUR_IP>:8085/api/v1` for real devices.
2. **Auth Flow:** Call `/auth/send-otp` ➡️ User inputs SMS OTP ➡️ Call `/auth/verify-otp` ➡️ Store `token` in Android EncryptedSharedPreferences.
3. **Playback:** Call `/stream/{type}/{id}/url` with Bearer token ➡️ Server returns signed `.m3u8` or `.mp4` ➡️ Feed to ExoPlayer.
4. **Anti-Piracy:** Add `FLAG_SECURE` in Activity `onCreate` and overlay floating mobile number watermark.
5. **Sync Progress:** Post current playback time to `/playback/progress` every 10 seconds.
6. **Payments:** Call `/subscriptions/checkout` ➡️ Launch Razorpay Standard Checkout ➡️ On success, call `/subscriptions/verify-payment`.

---
*Documented with ❤️ by the Bhakti Stream Engineering Team. For questions or backend schema queries, contact backend administrator.*
