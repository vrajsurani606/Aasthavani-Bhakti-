<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCatalogController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Client\ClientPortalController;
use App\Http\Controllers\Client\LegalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Devotional Client Portal & Admin Management
|--------------------------------------------------------------------------
*/

// --- 0. Locale Switcher Route ---
Route::get('/locale/{lang}', function (string $lang) {
    if (in_array($lang, ['gu', 'hi', 'sa', 'en'], true)) {
        session(['app_locale' => $lang]);
        cookie()->queue(cookie('app_locale', $lang, 60 * 24 * 365));
    }
    return redirect()->back();
})->name('locale.switch');

// --- 0B. Payment Webhook, Health & Redirect Aliases (CSRF Exempt in bootstrap/app.php) ---
Route::post('/payment/api/webhook', [\App\Http\Controllers\Api\V1\SubscriptionController::class, 'webhook'])->name('payment.webhook');
Route::post('/payment/webhook', [\App\Http\Controllers\Api\V1\SubscriptionController::class, 'webhook'])->name('payment.webhook.short');
Route::post('/webhook', [\App\Http\Controllers\Api\V1\SubscriptionController::class, 'webhook'])->name('webhook.direct');
Route::match(['get', 'post'], '/payment/api/redirect', [\App\Http\Controllers\Client\ThankYouController::class, 'show'])->name('payment.redirect');

Route::get('/healthz', function () {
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
})->name('healthz');

Route::get('/payment/api/health', function () {
    return response()->json([
        'status' => 'ok',
        'gateways' => [
            'razorpay_configured' => ! empty(config('services.razorpay.key_id')),
            'phonepe_webhook_configured' => ! empty(config('services.phonepe.webhook_username')) || ! empty(\App\Models\AppSetting::get('phonepe_webhook_username')),
        ],
        'timestamp' => now()->toIso8601String(),
    ]);
})->name('payment.health');

// --- 0C. Dynamic SEO, XML Sitemap & AI/LLM Discovery Feeds ---
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');
Route::get('/llms.txt', [\App\Http\Controllers\SeoController::class, 'llms'])->name('seo.llms');
Route::get('/llms-full.txt', [\App\Http\Controllers\SeoController::class, 'llmsFull'])->name('seo.llms_full');

// --- 1. Client Devotional Streaming Portal ---
Route::get('/', [ClientPortalController::class, 'home'])->name('client.home');
Route::get('/explore', [ClientPortalController::class, 'explore'])->name('client.explore');

Route::get('/bhajans', fn (\Illuminate\Http\Request $r) => app(ClientPortalController::class)->collection($r, 'bhajans'))->name('client.bhajans');
Route::get('/aartis', fn (\Illuminate\Http\Request $r) => app(ClientPortalController::class)->collection($r, 'aartis'))->name('client.aartis');
Route::get('/mantras', fn (\Illuminate\Http\Request $r) => app(ClientPortalController::class)->collection($r, 'mantras'))->name('client.mantras');
Route::get('/stotras', fn (\Illuminate\Http\Request $r) => app(ClientPortalController::class)->collection($r, 'stotras'))->name('client.stotras');
Route::get('/chalisa', fn (\Illuminate\Http\Request $r) => app(ClientPortalController::class)->collection($r, 'chalisa'))->name('client.chalisa');

Route::get('/live', [ClientPortalController::class, 'live'])->name('client.live');
Route::get('/videos', [ClientPortalController::class, 'videos'])->name('client.videos');
Route::get('/series/{id}', [ClientPortalController::class, 'seriesDetail'])->name('client.series');
Route::get('/watch/{id}', [ClientPortalController::class, 'watch'])->name('client.watch');

Route::get('/artists', [ClientPortalController::class, 'artists'])->name('client.artists');
Route::get('/artists/{slug}', [ClientPortalController::class, 'artistDetail'])->name('client.artists.show');
Route::post('/artists/{id}/follow', [ClientPortalController::class, 'toggleFollowArtist'])->name('client.artists.follow');

Route::get('/albums', [ClientPortalController::class, 'albums'])->name('client.albums');
Route::get('/albums/{slug}', [ClientPortalController::class, 'albumDetail'])->name('client.albums.show');
Route::get('/audio-stream', [ClientPortalController::class, 'albums'])->name('client.audio');

Route::get('/playlists', [ClientPortalController::class, 'playlists'])->name('client.playlists');
Route::get('/playlists/{slug}', [ClientPortalController::class, 'playlistDetail'])->name('client.playlists.show');
Route::post('/playlists', [ClientPortalController::class, 'storePlaylist'])->name('client.playlists.store');
Route::put('/playlists/{id}', [ClientPortalController::class, 'updatePlaylist'])->name('client.playlists.update');
Route::delete('/playlists/{id}', [ClientPortalController::class, 'deletePlaylist'])->name('client.playlists.delete');
Route::post('/playlists/{id}/tracks', [ClientPortalController::class, 'addTrackToPlaylist'])->name('client.playlists.add_track');
Route::delete('/playlists/{id}/tracks/{trackId}', [ClientPortalController::class, 'removeTrackFromPlaylist'])->name('client.playlists.remove_track');

Route::get('/library', [ClientPortalController::class, 'library'])->name('client.library');
Route::get('/search', [ClientPortalController::class, 'search'])->name('client.search');
Route::get('/search/suggest', [ClientPortalController::class, 'searchSuggest'])->name('client.search.suggest');

Route::get('/profile', [ClientPortalController::class, 'profile'])->name('client.profile');
Route::post('/profile', [ClientPortalController::class, 'updateProfile'])->name('client.profile.update');
Route::delete('/profile', [ClientPortalController::class, 'deleteAccount'])->name('client.profile.destroy');
Route::post('/profile/delete-account', [ClientPortalController::class, 'deleteAccount'])->name('client.profile.delete_account');
Route::get('/plans-pricing', [ClientPortalController::class, 'pricing'])->name('client.pricing');
Route::post('/plans-pricing/checkout', [ClientPortalController::class, 'pricingCheckout'])->name('client.pricing.checkout');
Route::post('/plans-pricing/verify', [ClientPortalController::class, 'pricingVerify'])->name('client.pricing.verify');
Route::post('/plans-pricing/cancel', [ClientPortalController::class, 'pricingCancel'])->name('client.pricing.cancel');
Route::get('/thank-you', [\App\Http\Controllers\Client\ThankYouController::class, 'show'])->name('client.thank_you');
Route::get('/payment/thank-you', [\App\Http\Controllers\Client\ThankYouController::class, 'show'])->name('payment.thank_you');

Route::post('/web/playback/progress', [ClientPortalController::class, 'saveWebProgress'])->name('web.playback.progress');
Route::post('/web/favorites/toggle', [ClientPortalController::class, 'toggleWebFavorite'])->name('web.favorites.toggle');

// --- Dynamic Legal & Policies Pages (Admin Managed) ---
Route::get('/about', [LegalController::class, 'about'])->name('client.about.short');
Route::get('/about-us', [LegalController::class, 'about'])->name('client.about');
Route::get('/privacy-policy', [LegalController::class, 'privacy'])->name('client.privacy');
Route::get('/terms', [LegalController::class, 'terms'])->name('client.terms.short');
Route::get('/terms-and-conditions', [LegalController::class, 'terms'])->name('client.terms');
Route::get('/user-agreement', [LegalController::class, 'terms'])->name('client.user_agreement');
Route::get('/refund-policy', [LegalController::class, 'refund'])->name('client.refund');

// --- Web Client OTP Authentication (Session-backed) ---
Route::prefix('auth')->group(function () {
    Route::post('/send-otp', [\App\Http\Controllers\Api\V1\AuthController::class, 'sendOtp'])
        ->middleware('throttle:10,1')
        ->name('web.auth.send_otp');

    Route::post('/verify-otp', function (\Illuminate\Http\Request $request, \App\Http\Controllers\Api\V1\AuthController $authController) {
        $response = $authController->verifyOtp($request);

        if ($response->getStatusCode() === 200) {
            $payload = $response->getData(true);
            $userId = $payload['user']['id'] ?? null;
            if ($userId) {
                \Illuminate\Support\Facades\Auth::loginUsingId($userId, true);
                $request->session()->regenerate();
            }
        }

        return $response;
    })->middleware('throttle:15,1')->name('web.auth.verify_otp');

    Route::post('/logout', function (\Illuminate\Http\Request $request) {
        \Illuminate\Support\Facades\Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('client.home');
    })->name('web.auth.logout');
});

// --- 2. Admin Authentication Routes ---
Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');

Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.post');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    // Protected Admin Panel Routes
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        // User Management
        Route::get('/users', [AdminDashboardController::class, 'users'])->name('admin.users');
        Route::post('/users/{id}/toggle', [AdminDashboardController::class, 'toggleUserStatus'])->name('admin.users.toggle');

        // Category Management
        Route::get('/categories', [AdminDashboardController::class, 'categories'])->name('admin.categories');
        Route::post('/categories', [AdminDashboardController::class, 'storeCategory'])->name('admin.categories.store');
        Route::post('/categories/{id}', [AdminDashboardController::class, 'updateCategory'])->name('admin.categories.update');
        Route::delete('/categories/{id}', [AdminDashboardController::class, 'deleteCategory'])->name('admin.categories.delete');

        // Series & Video Management
        Route::get('/series', [AdminDashboardController::class, 'series'])->name('admin.series');
        Route::post('/series', [AdminDashboardController::class, 'storeSeries'])->name('admin.series.store');
        Route::post('/series/{id}', [AdminDashboardController::class, 'updateSeries'])->name('admin.series.update');
        Route::delete('/series/{id}', [AdminDashboardController::class, 'deleteSeries'])->name('admin.series.delete');
        Route::get('/episodes', [AdminDashboardController::class, 'episodes'])->name('admin.episodes');
        Route::post('/episodes', [AdminDashboardController::class, 'storeEpisode'])->name('admin.episodes.store');
        Route::post('/episodes/{id}', [AdminDashboardController::class, 'updateEpisode'])->name('admin.episodes.update');
        Route::delete('/episodes/{id}', [AdminDashboardController::class, 'deleteEpisode'])->name('admin.episodes.delete');

        // Audio Management
        Route::get('/audio', [AdminDashboardController::class, 'audio'])->name('admin.audio');
        Route::post('/audio', [AdminDashboardController::class, 'storeAudio'])->name('admin.audio.store');
        Route::post('/audio/{id}', [AdminDashboardController::class, 'updateAudio'])->name('admin.audio.update');
        Route::delete('/audio/{id}', [AdminDashboardController::class, 'deleteAudio'])->name('admin.audio.delete');

        // Artists, Albums, Playlists, Live Streams & Home Sections
        Route::get('/artists', [AdminCatalogController::class, 'artists'])->name('admin.artists');
        Route::post('/artists', [AdminCatalogController::class, 'storeArtist'])->name('admin.artists.store');
        Route::post('/artists/{id}', [AdminCatalogController::class, 'updateArtist'])->name('admin.artists.update');
        Route::delete('/artists/{id}', [AdminCatalogController::class, 'deleteArtist'])->name('admin.artists.delete');

        Route::get('/albums', [AdminCatalogController::class, 'albums'])->name('admin.albums');
        Route::post('/albums', [AdminCatalogController::class, 'storeAlbum'])->name('admin.albums.store');
        Route::delete('/albums/{id}', [AdminCatalogController::class, 'deleteAlbum'])->name('admin.albums.delete');

        Route::get('/playlists', [AdminCatalogController::class, 'playlists'])->name('admin.playlists');
        Route::post('/playlists', [AdminCatalogController::class, 'storePlaylist'])->name('admin.playlists.store');
        Route::delete('/playlists/{id}', [AdminCatalogController::class, 'deletePlaylist'])->name('admin.playlists.delete');

        Route::get('/live-streams', [AdminCatalogController::class, 'liveStreams'])->name('admin.live_streams');
        Route::post('/live-streams', [AdminCatalogController::class, 'storeLiveStream'])->name('admin.live_streams.store');
        Route::post('/live-streams/{id}', [AdminCatalogController::class, 'updateLiveStream'])->name('admin.live_streams.update');
        Route::delete('/live-streams/{id}', [AdminCatalogController::class, 'deleteLiveStream'])->name('admin.live_streams.delete');

        Route::get('/home-sections', [AdminCatalogController::class, 'homeSections'])->name('admin.home_sections');
        Route::post('/home-sections/{id}', [AdminCatalogController::class, 'updateHomeSection'])->name('admin.home_sections.update');

        // Plans & Subscriptions
        Route::get('/plans', [AdminDashboardController::class, 'plans'])->name('admin.plans');
        Route::post('/plans', [AdminDashboardController::class, 'storePlan'])->name('admin.plans.store');
        Route::post('/plans/{id}', [AdminDashboardController::class, 'updatePlan'])->name('admin.plans.update');
        Route::delete('/plans/{id}', [AdminDashboardController::class, 'deletePlan'])->name('admin.plans.delete');
        Route::get('/subscriptions', [AdminDashboardController::class, 'subscriptions'])->name('admin.subscriptions');
        Route::get('/payments', [AdminDashboardController::class, 'payments'])->name('admin.payments');
        Route::post('/payments/{id}/follow-up', [AdminDashboardController::class, 'togglePaymentFollowUp'])->name('admin.payments.follow_up');

        // Webhook Monitor & Simulator
        Route::get('/webhooks', [AdminDashboardController::class, 'webhooks'])->name('admin.webhooks');
        Route::post('/webhooks/simulate', [AdminDashboardController::class, 'simulateWebhook'])->name('admin.webhooks.simulate');

        // Settings & Audit Logs
        Route::get('/settings', [AdminDashboardController::class, 'settings'])->name('admin.settings');
        Route::post('/settings', [AdminDashboardController::class, 'updateSettings'])->name('admin.settings.update');
        Route::post('/settings/test-whatsapp', [AdminDashboardController::class, 'testWhatsApp'])->name('admin.settings.test_whatsapp');
        Route::post('/settings/test-sms', [AdminDashboardController::class, 'testSms'])->name('admin.settings.test_sms');
        Route::get('/audit-logs', [AdminDashboardController::class, 'auditLogs'])->name('admin.audit_logs');
    });
});
