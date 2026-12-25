<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCatalogController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminMediaController;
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
Route::post('/payment/api/webhook', [\App\Http\Controllers\Api\V1\SubscriptionController::class, 'webhook'])->middleware('throttle:120,1')->name('payment.webhook');
Route::post('/payment/webhook', [\App\Http\Controllers\Api\V1\SubscriptionController::class, 'webhook'])->middleware('throttle:120,1')->name('payment.webhook.short');
Route::post('/webhook', [\App\Http\Controllers\Api\V1\SubscriptionController::class, 'webhook'])->middleware('throttle:120,1')->name('webhook.direct');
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
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->middleware('throttle:30,1')->name('seo.sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->middleware('throttle:60,1')->name('seo.robots');
Route::get('/llms.txt', [\App\Http\Controllers\SeoController::class, 'llms'])->middleware('throttle:30,1')->name('seo.llms');
Route::get('/llms-full.txt', [\App\Http\Controllers\SeoController::class, 'llmsFull'])->middleware('throttle:20,1')->name('seo.llms_full');

// --- 1. Root Domain -> Admin Login (or Dashboard if already authenticated) ---
Route::get('/', [AdminAuthController::class, 'showLogin'])->name('client.home');

Route::get('/thank-you', [\App\Http\Controllers\Client\ThankYouController::class, 'show'])->name('client.thank_you');
Route::get('/payment/thank-you', [\App\Http\Controllers\Client\ThankYouController::class, 'show'])->name('payment.thank_you');

// --- 2. Admin Authentication & 2FA Routes ---
Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');

Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,15')->name('admin.login.post');
    Route::get('/2fa', [AdminAuthController::class, 'showTwoFactor'])->name('admin.two_factor');
    Route::post('/2fa', [AdminAuthController::class, 'verifyTwoFactor'])->middleware('throttle:10,5')->name('admin.two_factor.verify');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    // Protected Admin Panel Routes
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/security', [AdminAuthController::class, 'securitySettings'])->name('admin.security');
        Route::post('/security/2fa/enable', [AdminAuthController::class, 'enableTwoFactor'])->name('admin.security.2fa.enable');
        Route::post('/security/2fa/disable', [AdminAuthController::class, 'disableTwoFactor'])->name('admin.security.2fa.disable');

        // User Management (support + finance + super_admin view; toggle restricted to super_admin; plan assignment to super_admin + finance)
        Route::middleware('admin.role:super_admin,support,finance')->group(function () {
            Route::get('/users', [AdminDashboardController::class, 'users'])->name('admin.users');
            Route::get('/users/{id}', [AdminDashboardController::class, 'showUser'])->whereNumber('id')->name('admin.users.show');
        });
        Route::post('/users/{id}/toggle', [AdminDashboardController::class, 'toggleUserStatus'])
            ->whereNumber('id')
            ->middleware('admin.role:super_admin')
            ->name('admin.users.toggle');
        Route::middleware('admin.role:super_admin,finance')->group(function () {
            Route::post('/users/{id}/assign-plan', [AdminDashboardController::class, 'assignUserPlan'])
                ->whereNumber('id')
                ->name('admin.users.assign_plan');
            Route::post('/users/{id}/revoke-plan', [AdminDashboardController::class, 'revokeUserPlan'])
                ->whereNumber('id')
                ->name('admin.users.revoke_plan');
        });

        // Catalog, Content & Streaming Management (super_admin & content_manager only)
        Route::middleware('admin.role:super_admin,content_manager')->group(function () {
            Route::get('/categories', [AdminDashboardController::class, 'categories'])->name('admin.categories');
            Route::post('/categories', [AdminDashboardController::class, 'storeCategory'])->name('admin.categories.store');
            Route::post('/categories/{id}', [AdminDashboardController::class, 'updateCategory'])->name('admin.categories.update');
            Route::delete('/categories/{id}', [AdminDashboardController::class, 'deleteCategory'])->name('admin.categories.delete');

            Route::get('/series', [AdminDashboardController::class, 'series'])->name('admin.series');
            Route::post('/series', [AdminDashboardController::class, 'storeSeries'])->name('admin.series.store');
            Route::post('/series/{id}/toggle-trending', [AdminDashboardController::class, 'toggleSeriesTrending'])->whereNumber('id')->name('admin.series.toggle_trending');
            Route::post('/series/{id}', [AdminDashboardController::class, 'updateSeries'])->name('admin.series.update');
            Route::delete('/series/{id}', [AdminDashboardController::class, 'deleteSeries'])->name('admin.series.delete');
            Route::get('/episodes', [AdminDashboardController::class, 'episodes'])->name('admin.episodes');
            Route::post('/episodes', [AdminDashboardController::class, 'storeEpisode'])->name('admin.episodes.store');
            Route::post('/episodes/{id}', [AdminDashboardController::class, 'updateEpisode'])->name('admin.episodes.update');
            Route::delete('/episodes/{id}', [AdminDashboardController::class, 'deleteEpisode'])->name('admin.episodes.delete');

            Route::get('/audio', [AdminDashboardController::class, 'audio'])->name('admin.audio');
            Route::post('/audio', [AdminDashboardController::class, 'storeAudio'])->name('admin.audio.store');
            Route::post('/audio/{id}/toggle-trending', [AdminDashboardController::class, 'toggleAudioTrending'])->whereNumber('id')->name('admin.audio.toggle_trending');
            Route::post('/audio/{id}', [AdminDashboardController::class, 'updateAudio'])->name('admin.audio.update');
            Route::delete('/audio/{id}', [AdminDashboardController::class, 'deleteAudio'])->name('admin.audio.delete');

            Route::get('/artists', [AdminCatalogController::class, 'artists'])->name('admin.artists');
            Route::post('/artists', [AdminCatalogController::class, 'storeArtist'])->name('admin.artists.store');
            Route::post('/artists/{id}', [AdminCatalogController::class, 'updateArtist'])->name('admin.artists.update');
            Route::delete('/artists/{id}', [AdminCatalogController::class, 'deleteArtist'])->name('admin.artists.delete');

            Route::get('/albums', [AdminCatalogController::class, 'albums'])->name('admin.albums');
            Route::post('/albums', [AdminCatalogController::class, 'storeAlbum'])->name('admin.albums.store');
            Route::post('/albums/{id}', [AdminCatalogController::class, 'updateAlbum'])->whereNumber('id')->name('admin.albums.update');
            Route::delete('/albums/{id}', [AdminCatalogController::class, 'deleteAlbum'])->name('admin.albums.delete');

            Route::get('/playlists', [AdminCatalogController::class, 'playlists'])->name('admin.playlists');
            Route::post('/playlists', [AdminCatalogController::class, 'storePlaylist'])->name('admin.playlists.store');
            Route::post('/playlists/{id}', [AdminCatalogController::class, 'updatePlaylist'])->whereNumber('id')->name('admin.playlists.update');
            Route::delete('/playlists/{id}', [AdminCatalogController::class, 'deletePlaylist'])->name('admin.playlists.delete');

            Route::get('/live-streams', [AdminCatalogController::class, 'liveStreams'])->name('admin.live_streams');
            Route::post('/live-streams', [AdminCatalogController::class, 'storeLiveStream'])->name('admin.live_streams.store');
            Route::get('/live-streams/{id}', [AdminCatalogController::class, 'showLiveStream'])->whereNumber('id')->name('admin.live_streams.show');
            Route::post('/live-streams/{id}', [AdminCatalogController::class, 'updateLiveStream'])->whereNumber('id')->name('admin.live_streams.update');
            Route::delete('/live-streams/{id}', [AdminCatalogController::class, 'deleteLiveStream'])->whereNumber('id')->name('admin.live_streams.delete');
            Route::post('/live-streams/{id}/schedules', [AdminCatalogController::class, 'storeLiveAartiSchedule'])->whereNumber('id')->name('admin.live_streams.schedules.store');
            Route::post('/live-streams/schedules/{scheduleId}', [AdminCatalogController::class, 'updateLiveAartiSchedule'])->whereNumber('scheduleId')->name('admin.live_streams.schedules.update');
            Route::delete('/live-streams/schedules/{scheduleId}', [AdminCatalogController::class, 'deleteLiveAartiSchedule'])->whereNumber('scheduleId')->name('admin.live_streams.schedules.delete');

            // Media Library & Picker
            Route::get('/media', [AdminMediaController::class, 'index'])->name('admin.media');
            Route::get('/media/json', [AdminMediaController::class, 'json'])->name('admin.media.json');
            Route::post('/media', [AdminMediaController::class, 'store'])->name('admin.media.store');
            Route::post('/media/sync-local', [AdminMediaController::class, 'syncLocal'])->name('admin.media.sync');
            Route::delete('/media/{id}', [AdminMediaController::class, 'destroy'])->whereNumber('id')->name('admin.media.delete');

            // Wallpapers & Ringtones
            Route::get('/wallpapers', [AdminCatalogController::class, 'wallpapers'])->name('admin.wallpapers');
            Route::post('/wallpapers/categories', [AdminCatalogController::class, 'storeWallpaperCategory'])->name('admin.wallpapers.categories.store');
            Route::get('/wallpapers/categories/{id}', [AdminCatalogController::class, 'showWallpaperCategory'])->whereNumber('id')->name('admin.wallpapers.categories.show');
            Route::post('/wallpapers/categories/{id}', [AdminCatalogController::class, 'updateWallpaperCategory'])->whereNumber('id')->name('admin.wallpapers.categories.update');
            Route::delete('/wallpapers/categories/{id}', [AdminCatalogController::class, 'deleteWallpaperCategory'])->whereNumber('id')->name('admin.wallpapers.categories.delete');
            Route::post('/wallpapers/categories/{id}/bulk', [AdminCatalogController::class, 'bulkUploadWallpapers'])->whereNumber('id')->name('admin.wallpapers.categories.bulk');
            Route::post('/wallpapers', [AdminCatalogController::class, 'storeWallpaper'])->name('admin.wallpapers.store');
            Route::post('/wallpapers/{id}', [AdminCatalogController::class, 'updateWallpaper'])->whereNumber('id')->name('admin.wallpapers.update');
            Route::delete('/wallpapers/{id}', [AdminCatalogController::class, 'deleteWallpaper'])->whereNumber('id')->name('admin.wallpapers.delete');

            Route::get('/ringtones', [AdminCatalogController::class, 'ringtones'])->name('admin.ringtones');
            Route::post('/ringtones/categories', [AdminCatalogController::class, 'storeRingtoneCategory'])->name('admin.ringtones.categories.store');
            Route::get('/ringtones/categories/{id}', [AdminCatalogController::class, 'showRingtoneCategory'])->whereNumber('id')->name('admin.ringtones.categories.show');
            Route::post('/ringtones/categories/{id}', [AdminCatalogController::class, 'updateRingtoneCategory'])->whereNumber('id')->name('admin.ringtones.categories.update');
            Route::delete('/ringtones/categories/{id}', [AdminCatalogController::class, 'deleteRingtoneCategory'])->whereNumber('id')->name('admin.ringtones.categories.delete');
            Route::post('/ringtones/categories/{id}/bulk', [AdminCatalogController::class, 'bulkUploadRingtones'])->whereNumber('id')->name('admin.ringtones.categories.bulk');
            Route::post('/ringtones', [AdminCatalogController::class, 'storeRingtone'])->name('admin.ringtones.store');
            Route::post('/ringtones/{id}', [AdminCatalogController::class, 'updateRingtone'])->whereNumber('id')->name('admin.ringtones.update');
            Route::delete('/ringtones/{id}', [AdminCatalogController::class, 'deleteRingtone'])->whereNumber('id')->name('admin.ringtones.delete');
        });

        // Plans, Subscriptions, Refunds & Financial Webhooks (super_admin & finance only)
        Route::middleware('admin.role:super_admin,finance')->group(function () {
            Route::get('/plans', [AdminDashboardController::class, 'plans'])->name('admin.plans');
            Route::post('/plans', [AdminDashboardController::class, 'storePlan'])->name('admin.plans.store');
            Route::post('/plans/{id}', [AdminDashboardController::class, 'updatePlan'])->name('admin.plans.update');
            Route::delete('/plans/{id}', [AdminDashboardController::class, 'deletePlan'])->name('admin.plans.delete');
            Route::get('/subscriptions', [AdminDashboardController::class, 'subscriptions'])->name('admin.subscriptions');
            Route::get('/payments', [AdminDashboardController::class, 'payments'])->name('admin.payments');
            Route::post('/payments/{id}/follow-up', [AdminDashboardController::class, 'togglePaymentFollowUp'])->name('admin.payments.follow_up');
            Route::post('/payments/{id}/refund', [AdminDashboardController::class, 'refundPayment'])->name('admin.payments.refund');
            Route::get('/webhooks', [AdminDashboardController::class, 'webhooks'])->name('admin.webhooks');
            Route::post('/webhooks/simulate', [AdminDashboardController::class, 'simulateWebhook'])->name('admin.webhooks.simulate');
        });

        // Support Tickets, Legal Pages, Grievances & Compliance Report (super_admin & support)
        Route::middleware('admin.role:super_admin,support')->group(function () {
            Route::get('/support-tickets', [AdminDashboardController::class, 'supportTickets'])->name('admin.support_tickets');
            Route::post('/support-tickets/{id}', [AdminDashboardController::class, 'updateSupportTicket'])->name('admin.support_tickets.update');

            Route::get('/legal-pages', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'legalPages'])->name('admin.legal_pages');
            Route::get('/legal-pages/{slug}', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'showLegalPage'])->name('admin.legal_pages.show');
            Route::post('/legal-pages/{id}', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'updateLegalPage'])->whereNumber('id')->name('admin.legal_pages.update');
            Route::post('/legal-pages/{id}/toggle', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'toggleLegalPageStatus'])->whereNumber('id')->name('admin.legal_pages.toggle');
            Route::post('/legal-settings', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'updateLegalSettings'])->name('admin.legal_settings.update');

            Route::get('/grievances', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'grievances'])->name('admin.grievances');
            Route::get('/grievances/{id}', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'grievanceDetail'])->whereNumber('id')->name('admin.grievances.show');
            Route::post('/grievances/{id}', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'updateGrievance'])->whereNumber('id')->name('admin.grievances.update');
            Route::get('/grievances/{id}/attachment', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'downloadAttachment'])->whereNumber('id')->name('admin.grievances.attachment');

            Route::get('/compliance-report', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'complianceReport'])->name('admin.compliance_report');
            Route::get('/compliance-report/export-csv', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'exportComplianceCsv'])->name('admin.compliance_report.csv');
            Route::post('/compliance-orders', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'storeComplianceOrder'])->name('admin.compliance_orders.store');
            Route::post('/compliance-orders/{id}', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'updateComplianceOrder'])->whereNumber('id')->name('admin.compliance_orders.update');
            Route::delete('/compliance-orders/{id}', [\App\Http\Controllers\Admin\AdminLegalComplianceController::class, 'deleteComplianceOrder'])->whereNumber('id')->name('admin.compliance_orders.delete');
        });

        // Settings & Audit Logs (super_admin only)
        Route::middleware('admin.role:super_admin')->group(function () {
            Route::get('/settings', [AdminDashboardController::class, 'settings'])->name('admin.settings');
            Route::post('/settings', [AdminDashboardController::class, 'updateSettings'])->name('admin.settings.update');
            Route::post('/settings/test-whatsapp', [AdminDashboardController::class, 'testWhatsApp'])->name('admin.settings.test_whatsapp');
            Route::post('/settings/test-sms', [AdminDashboardController::class, 'testSms'])->name('admin.settings.test_sms');
            Route::get('/audit-logs', [AdminDashboardController::class, 'auditLogs'])->name('admin.audit_logs');
        });
    });
});
