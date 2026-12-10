<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\DeviceNotificationController;
use App\Http\Controllers\Api\V1\PlaybackController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\StreamController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // 1. Authentication Routes (with strict throttling)
    Route::prefix('auth')->group(function () {
        Route::post('/send-otp', [AuthController::class, 'sendOtp'])->middleware('throttle:10,1');
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:15,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/logout-all', [AuthController::class, 'logoutAll']);
            Route::delete('/delete-account', [AuthController::class, 'deleteAccount']);
            Route::post('/delete-account', [AuthController::class, 'deleteAccount']);
        });
    });

    // 2. Profile Routes (Authenticated)
    Route::middleware('auth:sanctum')->prefix('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'show']);
        Route::put('/', [ProfileController::class, 'update']);
        Route::delete('/', [ProfileController::class, 'destroy']);
    });

    // 3. Discovery and Content (Public)
    Route::get('/home', [ContentController::class, 'home']);
    Route::get('/categories', [ContentController::class, 'categories']);
    Route::get('/categories/{id}', [ContentController::class, 'categoryDetail']);
    Route::get('/series', [ContentController::class, 'series']);
    Route::get('/series/{id}', [ContentController::class, 'seriesDetail']);
    Route::get('/videos/{id}', [ContentController::class, 'episodeDetail']);
    Route::get('/audio', [ContentController::class, 'audio']);
    Route::get('/audio/{id}', [ContentController::class, 'audioDetail']);
    Route::get('/search', [ContentController::class, 'search']);
    Route::get('/languages', [ContentController::class, 'languages']);
    Route::get('/cms/{slug}', [ContentController::class, 'cmsPage']);
    Route::post('/support', [DeviceNotificationController::class, 'submitSupport']);

    // 4. Secure Media Streaming
    Route::prefix('stream')->group(function () {
        // Obtains signed temporal stream URL (enforces entitlement on premium items)
        Route::get('/{type}/{id}/url', [StreamController::class, 'getStreamUrl'])
            ->whereIn('type', ['episode', 'audio'])
            ->middleware('entitlement');

        // Signed temporal playback route (cryptographically verified)
        Route::get('/{type}/{id}/play', [StreamController::class, 'play'])
            ->whereIn('type', ['episode', 'audio'])
            ->name('api.v1.stream.play')
            ->middleware('signed.stream');
    });

    // 5. Playback Sync and Library (Authenticated)
    Route::middleware('auth:sanctum')->group(function () {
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

    Route::middleware('auth:sanctum')->prefix('subscriptions')->group(function () {
        Route::get('/current', [SubscriptionController::class, 'current']);
        Route::post('/trial', [SubscriptionController::class, 'startTrial']);
        Route::post('/checkout', [SubscriptionController::class, 'checkout']);
        Route::post('/verify-payment', [SubscriptionController::class, 'verifyPayment']);
        Route::post('/cancel', [SubscriptionController::class, 'cancel']);
    });

    Route::middleware('auth:sanctum')->get('/payments/history', [SubscriptionController::class, 'paymentHistory']);
    Route::post('/payments/webhook', [SubscriptionController::class, 'webhook']);
    Route::post('/webhooks/plan-activation', [SubscriptionController::class, 'webhook']);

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
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/devices/register', [DeviceNotificationController::class, 'registerDevice']);
        Route::delete('/devices/{id}', [DeviceNotificationController::class, 'deleteDevice']);
        Route::get('/notifications', [DeviceNotificationController::class, 'notifications']);
    });
});
