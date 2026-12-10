# ॐ BHAKTI STREAM — ANDROID API DOCUMENTATION (doc.md)

> This document is also available at [API_DOCUMENTATION.md](file:///c:/xampp/htdocs/bhakti/API_DOCUMENTATION.md).

Please refer to the full specification in [API_DOCUMENTATION.md](file:///c:/xampp/htdocs/bhakti/API_DOCUMENTATION.md) or read the complete copy below:

---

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

#### 3. Delete Account (Google Play Compliance)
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
* **Method:** `GET`
* **Endpoint:** `/home?lang=gu`
* **Headers:** `Authorization: Bearer <TOKEN>` *(Optional)*
* **Success Response (`200 OK`):** Returns banners, continue watching, continue listening, categories, trending videos, and popular audio tracks.

---

#### 2. Get All Categories
* **Method:** `GET`
* **Endpoint:** `/categories`
* **Success Response (`200 OK`):** Full category tree.

---

#### 3. Category Detail View
* **Method:** `GET`
* **Endpoint:** `/categories/{id}`
* **Success Response (`200 OK`):** Paginated series and audio in category.

---

### 4.4 KATHA & VIDEO SERIES (CMS)

#### 1. List Series (Filterable & Paginated)
* **Method:** `GET`
* **Endpoint:** `/series?category_id={id}&is_premium={0|1}&search={term}&page={page}`
* **Success Response (`200 OK`):** Paginated series list.

---

#### 2. Series Detail (With Episodes List)
* **Method:** `GET`
* **Endpoint:** `/series/{id}`
* **Success Response (`200 OK`):** Full series details with seasons and episodes.

---

#### 3. Single Episode Detail
* **Method:** `GET`
* **Endpoint:** `/videos/{id}`
* **Success Response (`200 OK`):** Episode meta, duration, views count, related episodes.

---

### 4.5 AUDIO BHAJANS & AARTI

#### 1. List Audio Tracks
* **Method:** `GET`
* **Endpoint:** `/audio?category_id={id}&album_id={id}&is_premium={0|1}&page={page}`
* **Success Response (`200 OK`):** Paginated audio tracks.

---

#### 2. Audio Track Detail
* **Method:** `GET`
* **Endpoint:** `/audio/{id}`
* **Success Response (`200 OK`):** Audio meta, lyrics, artist/singer, album info.

---

### 4.6 SECURE MEDIA STREAMING & ANTI-PIRACY

#### 1. Request Signed Streaming URL
* **Method:** `GET`
* **Endpoint:** `/stream/{type}/{id}/url` (`type` = `episode` or `audio`)
* **Headers:** `Authorization: Bearer <TOKEN>` *(Mandatory for VIP items)*
* **Success Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "stream_url": "http://10.0.2.2:8085/api/v1/stream/episode/101/play?expires=1793280000&user=14&sig=3fa9b1c7...",
    "expires_in_minutes": 30
  }
}
```
* **VIP Entitlement Blocked (`403 Forbidden`):**
```json
{
  "success": false,
  "message": "Subscription required to stream this premium episode.",
  "error_code": "PREMIUM_REQUIRED"
}
```

---

#### 2. Play Stream (Pass directly to ExoPlayer)
* **Method:** `GET`
* **Endpoint:** `/stream/{type}/{id}/play?expires={ts}&user={id}&sig={hmac}`
* **Behavior:** Streams video/audio with byte-range support or redirects to CDN/HLS manifest.

---

### 4.7 PLAYBACK PROGRESS & CONTINUE WATCHING

#### 1. Save Playback Position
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

---

#### 2. Get Continue Watching (Video Episodes)
* **Method:** `GET`
* **Endpoint:** `/playback/continue-watching`
* **Headers:** `Authorization: Bearer <TOKEN>`

---

#### 3. Get Continue Listening (Audio Bhajans)
* **Method:** `GET`
* **Endpoint:** `/playback/continue-listening`
* **Headers:** `Authorization: Bearer <TOKEN>`

---

### 4.8 FAVORITES & BOOKMARKS

#### 1. Toggle Favorite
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

---

#### 2. List Favorites
* **Method:** `GET`
* **Endpoint:** `/favorites`
* **Headers:** `Authorization: Bearer <TOKEN>`

---

### 4.9 VIP SUBSCRIPTIONS & RAZORPAY PAYMENT

#### 1. Get Subscription Plans
* **Method:** `GET`
* **Endpoint:** `/plans`

---

#### 2. Start 7-Day Free Trial
* **Method:** `POST`
* **Endpoint:** `/subscriptions/trial`
* **Headers:** `Authorization: Bearer <TOKEN>`
* **Request Body:**
```json
{
  "plan_id": 1
}
```

---

#### 3. Checkout Order (Razorpay Order Generation)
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

---

#### 4. Verify Razorpay Payment Signature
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

---

#### 5. Get Current Subscription Status
* **Method:** `GET`
* **Endpoint:** `/subscriptions/current`
* **Headers:** `Authorization: Bearer <TOKEN>`

---

### 4.10 PUSH NOTIFICATIONS & DEVICES

#### 1. Register Device & FCM Push Token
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

#### 2. Get Notifications
* **Method:** `GET`
* **Endpoint:** `/notifications`
* **Headers:** `Authorization: Bearer <TOKEN>`

---

### 4.11 SEARCH & SUPPORT

* **Search:** `GET /search?q={query}`
* **Support Request:** `POST /support` with `subject`, `message`, `phone`, `email`

---

## 5. ANTI-PIRACY & DRM IMPLEMENTATION (ANDROID)

1. **FLAG_SECURE:** Set in Player Activity to block screenshots & screen recording.
2. **Dynamic Watermark:** Overlay semi-transparent text with user mobile number & ID that repositions every 20 seconds.
3. **Single Device Lock:** Enforces user subscription integrity.

---

## 6. ANDROID KOTLIN INTEGRATION CODE

Full Kotlin code implementations for:
- Retrofit API Client with Auto-Auth (`NetworkClient.kt`)
- Api Service Interface (`BhaktiApiService.kt`)
- ExoPlayer Activity with Progress Sync & Anti-Piracy (`PlayerActivity.kt`)
- Razorpay Native Payment Handler (`PaymentActivity.kt`)

*(See complete code snippets above or in [API_DOCUMENTATION.md](file:///c:/xampp/htdocs/bhakti/API_DOCUMENTATION.md)).*

---

## 7. ERROR CODES DICTIONARY

| Error Code | HTTP Code | Meaning | Action for Android Developer |
|:---|:---:|:---|:---|
| `PREMIUM_REQUIRED` | `403` | Content requires active VIP subscription | Open VIP Subscription modal |
| `INVALID_OTP` | `400` | Wrong 6-digit OTP | Show error prompt |
| `OTP_EXPIRED` | `400` | OTP expired (> 5 min) | Show "Resend OTP" button |
| `TRIAL_ALREADY_USED` | `400` | User already used 7-day trial | Show paid plans |
| `STREAM_EXPIRED` | `403` | Signed link expired | Refresh streaming link silently |
| `UNAUTHENTICATED` | `401` | Token invalid or session expired | Clear storage & show OTP Login |
| `VALIDATION_ERROR` | `422` | Invalid request parameters | Highlight invalid field |

---
*Ready to share with your Android development team.*
