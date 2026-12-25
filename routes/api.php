<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\DeviceNotificationController;
use App\Http\Controllers\Api\V1\EngagementController;
use App\Http\Controllers\Api\V1\ExploreController;
use App\Http\Controllers\Api\V1\JyotishiProxyController;
use App\Http\Controllers\Api\V1\LegalComplianceController;
use App\Http\Controllers\Api\V1\PanchangController;
use App\Http\Controllers\Api\V1\PlaybackController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\StreamController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\WallpaperRingtoneController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // 1. Authentication Routes (with strict throttling)
    Route::prefix('auth')->group(function () {
        Route::post('/send-otp', [AuthController::class, 'sendOtp'])->middleware('throttle:10,1');
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:15,1');
        Route::post('/logout-device', [AuthController::class, 'logoutDevice'])->middleware('throttle:15,1');

        Route::middleware(['auth:sanctum', 'throttle:20,1'])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/logout-all', [AuthController::class, 'logoutAll']);
            Route::delete('/delete-account', [AuthController::class, 'deleteAccount']);
            Route::post('/delete-account', [AuthController::class, 'deleteAccount']);
        });
    });

    // 2. Profile Routes (Authenticated)
    Route::middleware(['auth:sanctum', 'throttle:20,1'])->prefix('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'show']);
        Route::put('/', [ProfileController::class, 'update']);
        Route::delete('/', [ProfileController::class, 'destroy']);
    });

    // 3. Discovery and Content (Public)
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/home', [ContentController::class, 'home']);
        Route::get('/home/feed', [ContentController::class, 'homeFeed']);
        Route::get('/categories', [ContentController::class, 'categories']);
        Route::get('/categories/{id}', [ContentController::class, 'categoryDetail']);
        Route::get('/series', [ContentController::class, 'series']);
        Route::get('/series/trending', [ContentController::class, 'trendingSeries']);
        Route::get('/series/{id}', [ContentController::class, 'seriesDetail'])->whereNumber('id');
        Route::get('/videos/{id}', [ContentController::class, 'episodeDetail']);
        Route::get('/audio', [ContentController::class, 'audio']);
        Route::get('/audio/trending', [ContentController::class, 'trendingAudio']);
        Route::get('/audio/{id}', [ContentController::class, 'audioDetail'])->whereNumber('id');
        Route::get('/artists', [ContentController::class, 'artists']);
        Route::get('/artists/{idOrSlug}', [ContentController::class, 'artistDetail']);
        Route::get('/playlists', [ContentController::class, 'playlists']);
        Route::get('/playlists/{idOrSlug}', [ContentController::class, 'playlistDetail']);
        Route::get('/languages', [ContentController::class, 'languages']);
        Route::get('/cms/{slug}', [ContentController::class, 'cmsPage']);

        // Explore, Panchang, Deities, Wallpapers & Ringtones
        Route::get('/explore', [ExploreController::class, 'explore']);
        Route::get('/explore/topics/{slug}', [ExploreController::class, 'topicDetail']);
        Route::get('/deities', [ExploreController::class, 'deities']);
        Route::get('/deities/{slug}', [ExploreController::class, 'deityDetail']);
        Route::get('/wallpapers/categories', [WallpaperRingtoneController::class, 'wallpaperCategories']);
        Route::get('/wallpapers', [WallpaperRingtoneController::class, 'wallpapers']);
        Route::get('/ringtones/categories', [WallpaperRingtoneController::class, 'ringtoneCategories']);
        Route::get('/ringtones/name-templates', [WallpaperRingtoneController::class, 'nameRingtoneTemplates']);
        Route::get('/ringtones', [WallpaperRingtoneController::class, 'ringtones']);
        Route::get('/panchang', [PanchangController::class, 'index']);
        Route::get('/panchang/today', [PanchangController::class, 'today']);

        // Jyotishi Kaka Transparent Reverse Proxy (Public Astrology & Astrologers)
        Route::post('/astrology/panchang', [JyotishiProxyController::class, 'panchang']);
        Route::get('/astrology/horoscope/daily', [JyotishiProxyController::class, 'dailyHoroscope']);
        Route::post('/astrology/kundli', [JyotishiProxyController::class, 'kundli']);
        Route::get('/astrologers', [JyotishiProxyController::class, 'astrologers']);

        // Live Aarti / Temple Darshan Streams
        Route::get('/live-aarti', [ContentController::class, 'liveAarti']);
        Route::get('/live-aarti/{id}', [ContentController::class, 'liveAartiDetail'])->whereNumber('id');
        Route::get('/live-streams', [ContentController::class, 'liveAarti']);
        Route::get('/live-streams/{id}', [ContentController::class, 'liveAartiDetail'])->whereNumber('id');
    });
    Route::middleware(['auth:sanctum', 'throttle:20,1'])->group(function () {
        Route::post('/live-aarti/{id}/remind', [ContentController::class, 'remindLiveAarti'])->whereNumber('id');
        Route::post('/live-streams/{id}/remind', [ContentController::class, 'remindLiveAarti'])->whereNumber('id');
        Route::post('/ai-astrology/ask', [JyotishiProxyController::class, 'askAi']);
    });
    Route::get('/search', [ContentController::class, 'search'])->middleware('throttle:40,1');
    Route::get('/footer', [DeviceNotificationController::class, 'footerInfo'])->middleware('throttle:60,1');
    Route::get('/support', [DeviceNotificationController::class, 'supportInfo'])->middleware('throttle:60,1');
    Route::post('/support', [DeviceNotificationController::class, 'submitSupport'])->middleware('throttle:10,1');

    // Legal Pages & Grievance Info (Public)
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/legal-pages', [LegalComplianceController::class, 'pages']);
        Route::get('/legal-pages/{slug}', [LegalComplianceController::class, 'page']);
        Route::get('/grievance-info', [LegalComplianceController::class, 'grievanceInfo']);
    });

    // Grievance Redressal & Admin Compliance Report (Authenticated)
    Route::middleware(['auth:sanctum', 'throttle:20,1'])->group(function () {
        Route::post('/grievances', [LegalComplianceController::class, 'submitGrievance']);
        Route::get('/grievances', [LegalComplianceController::class, 'myGrievances']);
        Route::get('/grievances/{reference}', [LegalComplianceController::class, 'grievanceDetail']);
        Route::post('/grievances/{reference}/reply', [LegalComplianceController::class, 'replyGrievance']);
        Route::post('/grievances/{reference}/review', [LegalComplianceController::class, 'requestReview']);
        Route::get('/grievances/{reference}/attachment', [LegalComplianceController::class, 'downloadAttachment']);
        Route::get('/admin/compliance-report', [LegalComplianceController::class, 'complianceReport']);
    });
    Route::post('/feedback', [EngagementController::class, 'submitFeedback'])->middleware('throttle:15,1');
    Route::post('/app-rating', [EngagementController::class, 'submitFeedback'])->middleware('throttle:15,1');

    // Bhakti Gift / Referral (Authenticated)
    Route::middleware(['auth:sanctum', 'throttle:20,1'])->prefix('referral')->group(function () {
        Route::get('/code', [EngagementController::class, 'referralCode']);
        Route::post('/redeem', [EngagementController::class, 'redeemReferral']);
        Route::get('/invites', [EngagementController::class, 'referralInvites']);
    });

    // 4. Secure Media Streaming
    Route::prefix('stream')->group(function () {
        // Obtains signed temporal stream URL (enforces entitlement on premium items)
        Route::get('/{type}/{id}/url', [StreamController::class, 'getStreamUrl'])
            ->whereIn('type', ['episode', 'audio'])
            ->middleware(['entitlement', 'throttle:40,1']);

        // Signed temporal playback route (cryptographically verified)
        Route::get('/{type}/{id}/play', [StreamController::class, 'play'])
            ->whereIn('type', ['episode', 'audio'])
            ->name('api.v1.stream.play')
            ->middleware(['signed.stream', 'throttle:60,1']);
    });

    // 5. Playback Sync and Library (Authenticated)
    Route::middleware(['auth:sanctum', 'throttle:40,1'])->group(function () {
        Route::prefix('playback')->group(function () {
            Route::post('/progress', [PlaybackController::class, 'saveProgress']);
            Route::get('/continue-watching', [PlaybackController::class, 'continueWatching']);
            Route::get('/continue-listening', [PlaybackController::class, 'continueListening']);
            Route::get('/history', [PlaybackController::class, 'history']);
        });

        Route::prefix('favorites')->group(function () {
            Route::get('/', [PlaybackController::class, 'favorites']);
            Route::post('/toggle', [PlaybackController::class, 'toggleFavorite']);
        });
    });

    // 6. Subscriptions & Payments
    Route::prefix('plans')->group(function () {
        Route::get('/', [SubscriptionController::class, 'plans']);
    });

    Route::middleware(['auth:sanctum', 'throttle:15,1'])->prefix('subscriptions')->group(function () {
        Route::get('/current', [SubscriptionController::class, 'current']);
        Route::post('/trial', [SubscriptionController::class, 'startTrial']);
        Route::post('/checkout', [SubscriptionController::class, 'checkout']);
        Route::post('/verify-payment', [SubscriptionController::class, 'verifyPayment']);
        Route::post('/cancel', [SubscriptionController::class, 'cancel']);
    });

    Route::middleware(['auth:sanctum', 'throttle:30,1'])->get('/payments/history', [SubscriptionController::class, 'paymentHistory']);
    Route::post('/payments/webhook', [SubscriptionController::class, 'webhook'])->middleware('throttle:120,1');
    Route::post('/webhooks/plan-activation', [SubscriptionController::class, 'webhook'])->middleware('throttle:120,1');

    Route::get('/health', function () {
        $dbOk = false;
        try {
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            $dbOk = true;
        } catch (\Throwable) {
        }
        return response()->json([
            'status' => $dbOk ? 'ok' : 'degraded',
            'app' => config('app.name', 'Aasthavani'),
            'database' => $dbOk ? 'connected' : 'error',
            'timestamp' => now()->toIso8601String(),
        ], $dbOk ? 200 : 503);
    });

    // 7. Device Token & Notifications (Authenticated)
    Route::middleware(['auth:sanctum', 'throttle:20,1'])->group(function () {
        Route::post('/devices/register', [DeviceNotificationController::class, 'registerDevice']);
        Route::delete('/devices/{id}', [DeviceNotificationController::class, 'deleteDevice']);
        Route::get('/notifications', [DeviceNotificationController::class, 'notifications']);
    });
});
