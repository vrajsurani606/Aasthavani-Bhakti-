<?php

namespace Tests\Feature;

use App\Models\AudioTrack;
use App\Models\CmsPage;
use App\Models\Episode;
use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\Subscription;
use App\Models\SupportRequest;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Tests\Traits\CreatesOtp;

class AuditRemediationTest extends TestCase
{
    use DatabaseTransactions, CreatesOtp;

    public function test_rbac_empty_phone_admin_login_and_deactivated_admin_enforcement(): void
    {
        // Admin with empty phone must not match blank phone login attempt
        $blankPhoneAdmin = User::factory()->create([
            'email' => 'blank_admin@aasthavani.com',
            'phone' => '',
            'role' => 'super_admin',
            'is_active' => true,
            'password' => Hash::make('Secret@123'),
        ]);
        $this->post('/admin/login', [
            'email_or_phone' => '---',
            'password' => 'Secret@123',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertGuest();

        // Role segregation: support role accesses support-tickets, blocked from finance & settings
        $supportAdmin = User::factory()->create(['role' => 'support', 'is_active' => true]);
        $this->actingAs($supportAdmin)->get('/admin/support-tickets')->assertStatus(200);
        $this->actingAs($supportAdmin)->get('/admin/payments')->assertStatus(403);
        $this->actingAs($supportAdmin)->get('/admin/settings')->assertStatus(403);

        // Role segregation: finance accesses payments, blocked from settings
        $financeAdmin = User::factory()->create(['role' => 'finance', 'is_active' => true]);
        $this->actingAs($financeAdmin)->get('/admin/payments')->assertStatus(200);
        $this->actingAs($financeAdmin)->get('/admin/settings')->assertStatus(403);

        // Deactivated admin must be logged out cleanly
        $blankPhoneAdmin->update(['is_active' => false]);
        $this->actingAs($blankPhoneAdmin)->get('/admin')->assertRedirect('/admin/login');
        $this->assertSame(43200, (int) config('sanctum.expiration'));
    }

    public function test_unauthenticated_playlist_mutation_blocked_and_thank_you_idor_closed(): void
    {
        $editorial = Playlist::where('is_editorial', true)->first();
        if ($editorial) {
            $this->deleteJson("/playlists/{$editorial->id}")->assertStatus(404);
        }

        $owner = User::factory()->create(['role' => 'user']);
        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();
        PaymentTransaction::create([
            'user_id' => $owner->id,
            'plan_id' => $plan->id,
            'transaction_reference' => 'PRIV_RCPT_9001',
            'amount' => 3.00,
            'currency' => 'INR',
            'status' => 'completed',
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_priv_9001',
            'paid_at' => now(),
        ]);

        // Unauthenticated visitor probing someone else's order_id must NOT see receipt data
        $this->get('/thank-you?order_id=PRIV_RCPT_9001')
            ->assertStatus(200)
            ->assertDontSee('order_priv_9001')
            ->assertSee('Login to View Payment Receipt');

        // Different logged-in user probing someone else's order_id must NOT see receipt data
        $otherUser = User::factory()->create(['role' => 'user']);
        $this->actingAs($otherUser)
            ->get('/thank-you?order_id=PRIV_RCPT_9001')
            ->assertStatus(200)
            ->assertDontSee('order_priv_9001')
            ->assertSee('No Matching Order Found');
    }

    public function test_simulated_signature_blocked_outside_local_and_refund_revokes_access(): void
    {
        $user = User::factory()->create(['phone' => '9999977111', 'role' => 'user']);

        // API checkout requires explicit consent checkbox
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/subscriptions/checkout', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['terms_accepted']);

        $orderRes = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/subscriptions/checkout', ['terms_accepted' => true])
            ->assertStatus(200);
        $orderId = $orderRes->json('data.order_id');

        // Simulated signature rejected in testing env
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id'   => $orderId,
            'payment_id' => 'pay_sim_block',
            'signature'  => 'simulated_success_sig',
        ])->assertStatus(400);

        // Fresh checkout completed with valid HMAC signature
        $orderRes2 = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/subscriptions/checkout', ['terms_accepted' => true])
            ->assertStatus(200);
        $orderId2 = $orderRes2->json('data.order_id');
        $paymentId = 'pay_live_refund_01';
        $sig = hash_hmac('sha256', $orderId2 . '|' . $paymentId, (string) config('services.razorpay.key_secret'));

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id' => $orderId2,
            'payment_id' => $paymentId,
            'signature' => $sig,
        ])->assertStatus(200);

        $this->assertTrue($user->fresh()->isVip());

        // F-13 Dual-approval refund: finance requests → super_admin approves & executes
        $finance = User::factory()->create(['role' => 'finance', 'is_active' => true]);
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $tx = PaymentTransaction::where('gateway_order_id', $orderId2)->firstOrFail();

        // Step 1: finance submits refund request
        $this->actingAs($finance)
            ->post("/admin/payments/{$tx->id}/refund", ['reason' => 'Duplicate debit verified'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tx->refresh();
        $this->assertSame('pending_refund_approval', $tx->status);

        // Step 2: super_admin approves and executes refund
        $this->actingAs($superAdmin)
            ->post("/admin/payments/{$tx->id}/refund", ['reason' => 'Approved by super admin'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tx->refresh();
        $this->assertSame('refunded', $tx->status);
        $this->assertNotNull($tx->refund_reference);
        $this->assertFalse($user->fresh()->isVip());

        // Cannot resurrect refunded order
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id'   => $orderId2,
            'payment_id' => $paymentId,
            'signature'  => $sig,
        ])->assertStatus(400);
    }

    public function test_public_media_apis_mask_premium_urls_and_entitlement_supports_sanctum_and_device_limits(): void
    {
        $premiumTrack = AudioTrack::where('is_premium', true)->where('status', 'published')->first();
        $premiumEpisode = Episode::where('is_premium', true)->where('status', 'published')->first();
        if (! $premiumTrack || ! $premiumEpisode) {
            $this->markTestSkipped('Requires seeded premium track and episode.');
        }

        // Public API must NOT expose raw media URL for unsubscribed caller
        $this->getJson("/api/v1/audio/{$premiumTrack->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.is_locked', true)
            ->assertJsonPath('data.audio_url', null);

        $this->getJson("/api/v1/videos/{$premiumEpisode->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.episode.is_locked', true)
            ->assertJsonPath('data.episode.video_url', null);

        // VIP user gets signed URL cleanly via Sanctum
        $vipUser = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();
        Subscription::create([
            'user_id' => $vipUser->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addDays(90),
            'auto_renew' => true,
        ]);

        $streamRes = $this->actingAs($vipUser, 'sanctum')
            ->getJson("/api/v1/stream/audio/{$premiumTrack->id}/url")
            ->assertStatus(200)
            ->assertJsonStructure(['success', 'data' => ['stream_url', 'expires_in_minutes']]);

        $this->assertStringContainsString('/api/v1/stream/audio/', $streamRes->json('data.stream_url'));

        // Exceeding plan max_devices (4) blocks new device stream issuance
        for ($i = 1; $i <= 5; $i++) {
            UserDevice::create([
                'user_id' => $vipUser->id,
                'device_id' => 'dev_limit_' . $i,
                'device_type' => 'android',
            ]);
        }
        $this->actingAs($vipUser, 'sanctum')
            ->withHeader('X-Device-Id', 'dev_unknown_extra')
            ->getJson("/api/v1/stream/audio/{$premiumTrack->id}/url")
            ->assertStatus(403)
            ->assertJson(['error_code' => 'DEVICE_LIMIT_EXCEEDED']);
    }

    public function test_stale_webhook_and_unauthenticated_phonepe_webhook_rejected(): void
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        $stalePayload = json_encode([
            'event' => 'payment.captured',
            'created_at' => now()->subHours(25)->timestamp,
            'payload' => ['payment' => ['entity' => ['id' => 'pay_stale_1', 'order_id' => 'ord_stale_1']]],
        ]);
        $sig = hash_hmac('sha256', $stalePayload, $secret);

        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $stalePayload)->assertStatus(400);

        // PhonePe webhook with missing/invalid credentials ALWAYS fails closed 401
        $ppPayload = json_encode([
            'event' => 'order.completed',
            'payload' => ['merchantOrderId' => 'PP_UNAUTH_01', 'amount' => 300, 'state' => 'COMPLETED'],
        ]);
        $this->call('POST', '/payment/api/webhook', [], [], [], [
            'HTTP_AUTHORIZATION' => 'invalid_token',
            'CONTENT_TYPE' => 'application/json',
        ], $ppPayload)->assertStatus(401);
    }

    public function test_all_compliance_pages_xss_sanitization_support_queue_and_dsar_export(): void
    {
        foreach (['/contact-us', '/cancellation-policy', '/delivery-policy', '/subscription-terms', '/grievance-redressal'] as $uri) {
            $this->get($uri)
                ->assertStatus(200)
                ->assertSee('PARTH INFOTECH')
                ->assertSee('24CTYPJ4058C1ZH');
        }

        // Verify XSS inside CMS legal page is stripped cleanly
        CmsPage::updateOrCreate(
            ['slug' => 'cancellation-policy'],
            [
                'title' => 'Cancellation Policy',
                'content' => '<p>Cancel anytime</p><script>alert("xss")</script><a href="javascript:alert(1)" onload="hack()">link</a>',
                'is_published' => true,
            ]
        );
        $this->get('/cancellation-policy')
            ->assertStatus(200)
            ->assertSee('Cancel anytime')
            ->assertDontSee('alert("xss")', false)
            ->assertDontSee('javascript:', false)
            ->assertDontSee('onload=', false);

        // Support ticket creation (Web + API) and Admin Queue handling
        $this->post('/contact-us', [
            'name' => 'Aarti Devotee',
            'phone' => '9898989898',
            'email' => 'devotee@example.com',
            'subject' => 'Billing receipt verification',
            'message' => 'Please verify transaction TXN_TEST_01.',
        ])->assertRedirect()->assertSessionHas('success');

        $apiSup = $this->postJson('/api/v1/support', [
            'name' => 'Mobile User',
            'subject' => 'Audio playback question',
            'message' => 'Checking offline playlist availability.',
        ])->assertStatus(200)->assertJsonStructure(['success', 'ticket_reference', 'data']);

        $ticketRef = $apiSup->json('ticket_reference');
        $this->assertStringStartsWith('SUP-', $ticketRef);

        $supportAdmin = User::factory()->create(['role' => 'support', 'is_active' => true]);
        $ticket = SupportRequest::where('ticket_reference', $ticketRef)->firstOrFail();

        $this->actingAs($supportAdmin)->get('/admin/support-tickets')->assertStatus(200)->assertSee($ticketRef);
        $this->actingAs($supportAdmin)->post("/admin/support-tickets/{$ticket->id}", [
            'status' => 'resolved',
            'admin_notes' => 'Answered user inquiry.',
        ])->assertRedirect();
        $this->assertSame('resolved', $ticket->fresh()->status);

        // DSAR Export web route removed with client web frontend
        \Illuminate\Support\Facades\Auth::logout();
        $this->getJson('/profile/export-data')->assertStatus(404);
    }

    public function test_admin_phone_otp_blocked_and_staff_self_delete_blocked(): void
    {
        $staff = User::factory()->create([
            'phone' => '9988776655',
            'role' => 'support',
            'is_active' => true,
        ]);

        // Pre-seed valid OTP hash directly in otp_verifications so verifyOtp runs against it
        \App\Models\OtpVerification::create([
            'phone' => '9988776655',
            'phone_country_code' => '+91',
            'otp_hash' => Hash::make('654321'),
            'expires_at' => now()->addMinutes(5),
            'is_verified' => false,
            'attempts' => 0,
        ]);

        // Staff account must NEVER authenticate via phone OTP bypass
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => '9988776655',
            'country_code' => '+91',
            'otp' => '654321',
        ])->assertStatus(400);

        // Staff account must not self-delete via /api/v1/auth/delete-account
        $this->actingAs($staff, 'sanctum')
            ->deleteJson('/api/v1/auth/delete-account')
            ->assertStatus(403);
    }

    public function test_stream_path_traversal_blocked_and_device_limit_exact_boundary(): void
    {
        $vipUser = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();
        Subscription::create([
            'user_id' => $vipUser->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addDays(90),
            'auto_renew' => true,
        ]);

        // Exact boundary: 4 existing devices -> 5th unknown device is blocked
        for ($i = 1; $i <= 4; $i++) {
            UserDevice::create([
                'user_id' => $vipUser->id,
                'device_id' => 'bound_dev_' . $i,
                'device_type' => 'android',
            ]);
        }

        $track = AudioTrack::where('status', 'published')->first();
        if ($track) {
            $this->actingAs($vipUser, 'sanctum')
                ->withHeader('X-Device-Id', 'bound_dev_5')
                ->getJson("/api/v1/stream/audio/{$track->id}/url")
                ->assertStatus(403)
                ->assertJson(['error_code' => 'DEVICE_LIMIT_EXCEEDED']);
        }

        // Local path traversal payload must return 403/404 and never leak .env
        $travTrack = AudioTrack::create([
            'title' => 'Traversal Probe Track',
            'slug' => 'traversal-probe-track',
            'audio_url' => '../../.env',
            'duration_seconds' => 100,
            'is_premium' => false,
            'status' => 'published',
        ]);
        $signedUrl = app(\App\Services\Security\CryptoService::class)
            ->generateSignedStreamUrl('audio', $travTrack->id, $vipUser->id, 10);
        $parsed = parse_url($signedUrl);
        $pathWithQuery = ($parsed['path'] ?? '') . '?' . ($parsed['query'] ?? '');

        $res = $this->get($pathWithQuery);
        $this->assertContains($res->getStatusCode(), [403, 404]);
        $this->assertStringNotContainsString('APP_KEY=', (string) $res->getContent());
    }

    public function test_payment_replay_and_subscription_id_mismatch_blocked_with_gst_invoice(): void
    {
        $user = User::factory()->create(['phone' => '9988112233', 'role' => 'user']);
        $checkout = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/subscriptions/checkout', ['terms_accepted' => true])
            ->assertStatus(200);
        $orderId = $checkout->json('data.order_id');
        $paymentId = 'pay_gst_inv_01';
        $sig = hash_hmac('sha256', $orderId . '|' . $paymentId, (string) config('services.razorpay.key_secret'));

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id' => $orderId,
            'payment_id' => $paymentId,
            'signature' => $sig,
        ])->assertStatus(200);

        $tx = PaymentTransaction::where('gateway_order_id', $orderId)->firstOrFail();
        $this->assertStringStartsWith('INV-PI-', (string) $tx->invoice_number);
        $this->assertSame('998439', (string) $tx->sac_code);
        $this->assertEqualsWithDelta(5.00, (float) $tx->taxable_amount + (float) $tx->gst_amount, 0.02);

        // Payment ID reuse across a second order must be blocked
        $user2 = User::factory()->create(['phone' => '9988112244', 'role' => 'user']);
        $checkout2 = $this->actingAs($user2, 'sanctum')
            ->postJson('/api/v1/subscriptions/checkout', ['terms_accepted' => true])
            ->assertStatus(200);
        $orderId2 = $checkout2->json('data.order_id');
        $sig2 = hash_hmac('sha256', $orderId2 . '|' . $paymentId, (string) config('services.razorpay.key_secret'));

        $this->actingAs($user2, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id' => $orderId2,
            'payment_id' => $paymentId,
            'signature' => $sig2,
        ])->assertStatus(400);

        // Unauthenticated or mismatched subscription_id must be rejected
        $tx2 = PaymentTransaction::where('gateway_order_id', $orderId2)->firstOrFail();
        $tx2->update(['gateway_subscription_id' => 'sub_expected_123']);
        $sig3 = hash_hmac('sha256', 'pay_sub_mismatch_1|sub_wrong_999', (string) config('services.razorpay.key_secret'));
        $this->actingAs($user2, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id' => $orderId2,
            'payment_id' => 'pay_sub_mismatch_1',
            'subscription_id' => 'sub_wrong_999',
            'signature' => $sig3,
        ])->assertStatus(400);
    }

    public function test_all_cms_api_slugs_dom_xss_sanitizer_seo_routes_and_live_reminder(): void
    {
        foreach ([
            'about-us', 'privacy-policy', 'terms-conditions', 'refund-policy',
            'cancellation-policy', 'delivery-policy', 'subscription-terms', 'grievance-redressal', 'faq',
        ] as $slug) {
            $this->getJson("/api/v1/cms/{$slug}")
                ->assertStatus(200)
                ->assertJsonPath('success', true);
        }

        // Unquoted event handler & data: URI XSS must be stripped by DOMDocument sanitizer
        CmsPage::updateOrCreate(
            ['slug' => 'delivery-policy'],
            [
                'title' => 'Digital Service Delivery Policy',
                'content' => '<p>Instant</p><a href="data:text/html,<script>alert(1)</script>" onmouseover=alert(1)>bad</a>',
                'is_published' => true,
            ]
        );
        $this->get('/delivery-policy')
            ->assertStatus(200)
            ->assertSee('Instant')
            ->assertDontSee('onmouseover', false)
            ->assertDontSee('data:text/html', false);

        // SEO feeds must not contain broken /artist/ or slugified /series/{slug} or /month copy
        $llmsFull = $this->get('/llms-full.txt')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('/artist/', $llmsFull);
        $this->assertStringNotContainsString('/month', $llmsFull);
        $sitemap = $this->get('/sitemap.xml')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('/artist/', $sitemap);

        // Live reminder API endpoint requires authentication and persists reminder cleanly
        $live = \App\Models\LiveStream::where('is_active', true)->first();
        if ($live) {
            \Illuminate\Support\Facades\Auth::logout();
            $this->postJson("/api/v1/live-aarti/{$live->id}/remind")->assertStatus(401);

            $devotee = User::factory()->create(['role' => 'user', 'is_active' => true]);
            $this->actingAs($devotee, 'sanctum')
                ->postJson("/api/v1/live-aarti/{$live->id}/remind")
                ->assertStatus(200)
                ->assertJsonPath('success', true);

            $this->assertDatabaseHas('live_reminders', [
                'user_id' => $devotee->id,
                'live_stream_id' => $live->id,
            ]);
        }
    }

    public function test_v2_reaudit_security_payment_webhook_playlist_and_robots_fixes(): void
    {
        $freeUser = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $premiumTrack = AudioTrack::where('is_premium', true)->where('status', 'published')->first();
        if ($premiumTrack) {
            // Free user must be blocked from recording progress or receiving premium URL via continue-listening
            $this->actingAs($freeUser, 'sanctum')
                ->postJson('/api/v1/playback/progress', [
                    'media_type' => 'audio',
                    'media_id' => $premiumTrack->id,
                    'position_seconds' => 10,
                    'total_seconds' => 100,
                ])->assertStatus(403);
        }

        // Web playlist routes removed with client frontend
        $this->get('/playlists')->assertStatus(404);

        // Suspended VIP user must fail entitlement check even if active subscription row exists
        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();
        $suspendedUser = User::factory()->create(['role' => 'user', 'is_active' => false]);
        Subscription::create([
            'user_id' => $suspendedUser->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addDays(90),
        ]);
        $this->assertFalse($suspendedUser->hasActiveSubscription());

        // Webhook capture underpayment & duplicate refund.processed idempotency
        $payer = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $co = $this->actingAs($payer, 'sanctum')->postJson('/api/v1/subscriptions/checkout', ['terms_accepted' => true])->assertStatus(200);
        $ordId = $co->json('data.order_id');
        $secret = (string) config('services.razorpay.webhook_secret');

        // Underpayment (100 paise vs 300 paise) must be rejected by handlePaymentCaptured
        $underpay = json_encode([
            'event' => 'payment.captured',
            'created_at' => now()->timestamp,
            'payload' => ['payment' => ['entity' => ['id' => 'pay_under_1', 'order_id' => $ordId, 'amount' => 100, 'currency' => 'INR']]],
        ]);
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $underpay, $secret),
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_under_1',
            'CONTENT_TYPE' => 'application/json',
        ], $underpay)->assertStatus(200)->assertJsonPath('process_note', 'amount_mismatch');
        $this->assertFalse($payer->fresh()->isVip());

        // Full valid payment then partial admin refund + matching refund.processed webhook must not double-count
        $payId = 'pay_partial_rfd_01';
        $sig = hash_hmac('sha256', $ordId . '|' . $payId, (string) config('services.razorpay.key_secret'));
        $this->actingAs($payer, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id' => $ordId,
            'payment_id' => $payId,
            'signature' => $sig,
        ])->assertStatus(200);

        $tx = PaymentTransaction::where('gateway_order_id', $ordId)->firstOrFail();
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        // F-13: super_admin directly executes the partial refund
        $this->actingAs($superAdmin)->post("/admin/payments/{$tx->id}/refund", ['amount' => 1.50, 'reason' => 'Goodwill'])->assertRedirect();
        $tx->refresh();
        $this->assertEqualsWithDelta(1.50, (float) $tx->refunded_amount, 0.01);

        $rfdHook = json_encode([
            'event' => 'refund.processed',
            'created_at' => now()->timestamp,
            'payload' => ['refund' => ['entity' => ['id' => $tx->refund_reference, 'payment_id' => $payId, 'amount' => 150]], 'payment' => ['entity' => ['id' => $payId]]],
        ]);
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $rfdHook, $secret),
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_rfd_dup_01',
            'CONTENT_TYPE' => 'application/json',
        ], $rfdHook)->assertStatus(200)->assertJsonPath('process_note', 'refund_already_recorded');
        $this->assertEqualsWithDelta(1.50, (float) $tx->fresh()->refunded_amount, 0.01);

        // Account deletion cancels AutoPay mandate locally & safely handles gateway call
        $this->actingAs($payer, 'sanctum')->deleteJson('/api/v1/auth/delete-account')->assertStatus(200);

        // robots.txt disallows /library instead of broken /my-library
        $robots = $this->get('/robots.txt')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Disallow: /library', $robots);
        $this->assertStringNotContainsString('/my-library', $robots);
    }

    public function test_round3_audit_fixes_regression(): void
    {
        // 1. V3-C02: morphMap supports 'audio_track' & 'episode' on /api/v1/favorites
        $user = User::factory()->create(['is_active' => true, 'role' => 'user']);
        $track = AudioTrack::where('status', 'published')->first();
        if (! $track) {
            $track = AudioTrack::create([
                'title' => 'Round3 Favorite Track',
                'audio_url' => 'https://cdn.example.com/audio/r3.mp3',
                'duration_seconds' => 120,
                'status' => 'published',
                'is_premium' => false,
            ]);
        }
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/favorites/toggle', [
            'favoritable_type' => 'audio_track',
            'favoritable_id' => $track->id,
        ])->assertStatus(200);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/favorites')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // 2. V3-C04: Draft episode cannot be requested via /stream/{type}/{id}/url or /watch/{id}
        $cat = \App\Models\Category::firstOrCreate(['slug' => 'r3-cat'], ['name' => 'R3 Cat', 'is_active' => true]);
        $series = \App\Models\Series::firstOrCreate(
            ['slug' => 'r3-draft-series'],
            ['title' => 'R3 Series', 'category_id' => $cat->id, 'status' => 'published', 'is_premium' => false]
        );
        $draftEp = Episode::create([
            'series_id' => $series->id,
            'title' => 'Unpublished Draft Katha',
            'slug' => 'unpublished-draft-katha',
            'video_url' => 'https://cdn.example.com/video/draft.mp4',
            'episode_number' => 99,
            'duration_seconds' => 240,
            'is_premium' => false,
            'status' => 'draft',
        ]);
        $this->getJson("/api/v1/stream/episode/{$draftEp->id}/url")->assertStatus(404);
        $this->get("/watch/{$draftEp->id}")->assertStatus(404);

        // 3. V3-C05: Suspended user API access blocked; logoutAll revokes remember_token
        $user->forceFill(['is_active' => true, 'remember_token' => 'tok456'])->save();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/auth/logout-all')->assertStatus(200);
        $this->assertNull($user->fresh()->remember_token);

        // 4. V3-C01: X-Forwarded-For does not spoof client IP when TRUSTED_PROXIES is empty
        $req = \Illuminate\Http\Request::create('/api/v1/plans', 'GET', [], [], [], [
            'REMOTE_ADDR' => '198.51.100.10',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.99',
        ]);
        $this->assertSame('198.51.100.10', $req->ip());

        // 5. V3-C06 & V3-H01: IGST calculation + unique monotonic invoice numbers + dispute.won restoration
        config()->set('services.razorpay.key_id', 'rzp_test_bhakti_key');
        config()->set('services.razorpay.key_secret', 'test_rzp_secret_123456');
        config()->set('services.razorpay.webhook_secret', 'wh_secret_123456');
        $vip = Plan::where('slug', 'bhakti-vip')->firstOrFail();
        $buyer = User::factory()->create(['is_active' => true, 'phone' => '9811112222']);
        $txMh = PaymentTransaction::create([
            'user_id'               => $buyer->id,
            'plan_id'               => $vip->id,
            'transaction_reference' => 'TXN_R3_IGST_01',
            'amount'                => 599.00,
            'currency'              => 'INR',
            'status'                => 'pending',
            'gateway'               => 'razorpay',
            'gateway_order_id'      => 'order_r3_igst_01',
            'metadata'              => ['checkout_type' => 'monthly', 'billing_state' => 'MH'],
        ]);
        $svc = app(\App\Services\Payment\RazorpayService::class);
        $sig = hash_hmac('sha256', 'order_r3_igst_01|pay_r3_igst_01', 'test_rzp_secret_123456');
        $svc->verifyPayment($buyer, 'order_r3_igst_01', 'pay_r3_igst_01', $sig);
        $txMh->refresh();
        $this->assertSame('IGST', $txMh->tax_type);
        $this->assertEqualsWithDelta(91.37, (float) $txMh->igst_amount, 0.05);
        $this->assertEquals(0.0, (float) $txMh->cgst_amount);

        // Second checkout gets a distinct sequential invoice_number
        $buyer2 = User::factory()->create(['is_active' => true, 'phone' => '9811112233']);
        $txGj = PaymentTransaction::create([
            'user_id'               => $buyer2->id,
            'plan_id'               => $vip->id,
            'transaction_reference' => 'TXN_R3_CGST_02',
            'amount'                => 599.00,
            'currency'              => 'INR',
            'status'                => 'pending',
            'gateway'               => 'razorpay',
            'gateway_order_id'      => 'order_r3_cgst_02',
            'metadata'              => ['checkout_type' => 'monthly', 'billing_state' => 'GJ'],
        ]);
        $sig2 = hash_hmac('sha256', 'order_r3_cgst_02|pay_r3_cgst_02', 'test_rzp_secret_123456');
        $svc->verifyPayment($buyer2, 'order_r3_cgst_02', 'pay_r3_cgst_02', $sig2);
        $txGj->refresh();
        $this->assertSame('CGST+SGST', $txGj->tax_type);
        $this->assertNotSame($txMh->invoice_number, $txGj->invoice_number);

        // dispute.created -> past_due, then dispute.won -> completed & active
        $dispCreated = json_encode([
            'event' => 'payment.dispute.created',
            'payload' => ['dispute' => ['entity' => ['id' => 'disp_1', 'payment_id' => 'pay_r3_igst_01']]],
        ]);
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $dispCreated, 'wh_secret_123456'),
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_r3_disp_create',
            'CONTENT_TYPE' => 'application/json',
        ], $dispCreated)->assertStatus(200);
        $this->assertSame('disputed', $txMh->fresh()->status);

        $dispWon = json_encode([
            'event' => 'payment.dispute.won',
            'payload' => ['dispute' => ['entity' => ['id' => 'disp_1', 'payment_id' => 'pay_r3_igst_01']]],
        ]);
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $dispWon, 'wh_secret_123456'),
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_r3_disp_won',
            'CONTENT_TYPE' => 'application/json',
        ], $dispWon)->assertStatus(200);
        $this->assertSame('completed', $txMh->fresh()->status);
        $this->assertSame('active', Subscription::find($txMh->subscription_id)->status);

        // 6. V3-H05: OTP verification marks token consumed & blocks second replay with same OTP
        $otpPhone = '9876500111';
        $this->postJson('/api/v1/auth/send-otp', ['phone' => $otpPhone, 'country_code' => '+91'])->assertStatus(200);
        $this->seedOtp($otpPhone, '+91', '123456');
        $this->postJson('/api/v1/auth/verify-otp', ['phone' => $otpPhone, 'country_code' => '+91', 'otp' => '123456'])->assertStatus(200);
        // Second use of the same OTP must be rejected (token consumed)
        $this->postJson('/api/v1/auth/verify-otp', ['phone' => $otpPhone, 'country_code' => '+91', 'otp' => '123456'])->assertStatus(400);

        // 7. V3-H11 & V3-H12: SeoService metadata + Explore English label
        $seo = app(\App\Services\Seo\SeoService::class);
        $privacyReq = \Illuminate\Http\Request::create('/privacy-policy', 'GET');
        $privacyReq->setRouteResolver(fn () => \Illuminate\Support\Facades\Route::getRoutes()->match($privacyReq));
        $privacyMeta = $seo->resolveForRequest($privacyReq);
        $this->assertNotEmpty($privacyMeta['og_type']);
        $tyReq = \Illuminate\Http\Request::create('/thank-you', 'GET');
        $tyReq->setRouteResolver(fn () => \Illuminate\Support\Facades\Route::getRoutes()->match($tyReq));
        $tyMeta = $seo->resolveForRequest($tyReq);
        $this->assertSame('noindex, follow', $tyMeta['robots']);
        app()->setLocale('en');
        $this->assertSame('Explore', __('Explore'));

        // 8. Cancel Subscription API stops AutoPay for next cycle while preserving current access until ends_at
        $subBuyer = User::factory()->create(['is_active' => true, 'phone' => '9822334455']);
        $activeSub = Subscription::create([
            'user_id' => $subBuyer->id,
            'plan_id' => $vip->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addDays(30),
            'auto_renew' => true,
            'gateway_subscription_id' => 'sub_live_cancel_01',
        ]);
        \Illuminate\Support\Facades\Http::fake([
            'https://api.razorpay.com/v1/subscriptions/sub_live_cancel_01/cancel' => \Illuminate\Support\Facades\Http::response(['id' => 'sub_live_cancel_01', 'status' => 'cancelled'], 200),
        ]);
        $this->actingAs($subBuyer, 'sanctum')->postJson('/api/v1/subscriptions/cancel', ['reason' => 'No longer needed'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.auto_renew', false);
        $this->assertTrue($subBuyer->fresh()->isVip());

        // Subsequent recurring charge webhook is ignored after user cancellation
        $renewPayload = json_encode([
            'event' => 'subscription.charged',
            'payload' => [
                'subscription' => ['entity' => ['id' => 'sub_live_cancel_01']],
                'payment' => ['entity' => ['id' => 'pay_after_cancel_01', 'amount' => (int) round((float) $vip->price * 100), 'currency' => 'INR']],
            ],
        ]);
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $renewPayload, 'wh_secret_123456'),
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_after_cancel_01',
            'CONTENT_TYPE' => 'application/json',
        ], $renewPayload)->assertStatus(200)->assertJsonPath('process_note', 'ignored_inactive_subscription');
    }

    public function test_device_limit_exceeded_returns_devices_and_allows_remote_logout(): void
    {
        $user = User::factory()->create([
            'phone' => '9811223344',
            'phone_country_code' => '+91',
            'is_active' => true,
        ]);

        $devices = [];
        for ($i = 1; $i <= 4; $i++) {
            $devices[] = UserDevice::create([
                'user_id' => $user->id,
                'device_id' => "old_device_{$i}",
                'device_name' => "Old Phone {$i}",
                'device_type' => 'android',
                'ip_address' => "10.0.0.{$i}",
                'last_active_at' => now()->subHours($i),
            ]);
        }

        $otp = $this->seedOtp('9811223344', '+91', '654321');

        $verifyRes = $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => '9811223344',
            'phone_country_code' => '+91',
            'otp' => $otp,
            'device_id' => 'new_device_5',
            'device_name' => 'New Phone 5',
            'device_type' => 'ios',
        ]);

        $verifyRes->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'DEVICE_LIMIT_EXCEEDED')
            ->assertJsonCount(4, 'devices');

        $mgmtToken = $verifyRes->json('device_management_token');
        $this->assertNotEmpty($mgmtToken);
        $this->assertSame(0, $user->tokens()->count(), 'No orphaned Sanctum token should remain on 403');

        $logoutRes = $this->postJson('/api/v1/auth/logout-device', [
            'device_management_token' => $mgmtToken,
            'device_record_id' => $devices[0]->id,
            'device_id' => 'new_device_5',
            'device_name' => 'New Phone 5',
            'device_type' => 'ios',
        ]);

        $logoutRes->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertNotEmpty($logoutRes->json('token'));

        $this->assertDatabaseMissing('user_devices', ['id' => $devices[0]->id]);
        $this->assertDatabaseHas('user_devices', [
            'user_id' => $user->id,
            'device_id' => 'new_device_5',
        ]);
        $this->assertSame(4, UserDevice::where('user_id', $user->id)->count());
    }

    public function test_admin_user_view_and_manual_plan_assignment(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $contentMgr = User::factory()->create(['role' => 'content_manager', 'is_active' => true]);
        $devotee = User::factory()->create(['name' => 'Test Devotee', 'phone' => '9877665544', 'role' => 'user', 'is_active' => true]);

        $plan = Plan::firstOrCreate(
            ['slug' => 'quarterly-vip-test'],
            [
                'name' => 'Quarterly VIP Test',
                'price' => 699,
                'trial_price' => 5,
                'trial_days' => 1,
                'duration_days' => 90,
                'max_devices' => 4,
                'has_video_access' => true,
                'has_audio_access' => true,
                'is_active' => true,
            ]
        );

        // Unauthorized staff role cannot view user or assign plan
        $this->actingAs($contentMgr)->get('/admin/users/' . $devotee->id)->assertStatus(403);
        $this->actingAs($contentMgr)->post('/admin/users/' . $devotee->id . '/assign-plan', [
            'plan_id' => $plan->id,
            'status' => 'active',
        ])->assertStatus(403);

        // Super admin can view users list and user detail page
        $this->actingAs($superAdmin)->get('/admin/users')->assertStatus(200)->assertSee('Test Devotee');
        $this->actingAs($superAdmin)->get('/admin/users/' . $devotee->id)
            ->assertStatus(200)
            ->assertSee('Assign / Change Subscription Plan')
            ->assertSee($plan->name);

        // Assign plan from user view
        $this->actingAs($superAdmin)->post('/admin/users/' . $devotee->id . '/assign-plan', [
            'plan_id' => $plan->id,
            'status' => 'active',
            'duration_days' => 45,
            'notes' => 'VIP manual grant for support ticket',
        ])->assertRedirect(route('admin.users.show', $devotee->id));

        $this->assertTrue($devotee->fresh()->isVip());
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $devotee->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'auto_renew' => false,
        ]);
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'admin_assign_plan',
        ]);

        // Revoke active plan
        $this->actingAs($superAdmin)->post('/admin/users/' . $devotee->id . '/revoke-plan')
            ->assertRedirect(route('admin.users.show', $devotee->id));

        $this->assertFalse($devotee->fresh()->isVip());
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'admin_revoke_plan',
        ]);
    }

    public function test_admin_media_library_upload_listing_json_and_rbac(): void
    {
        $contentMgr = User::factory()->create(['role' => 'content_manager', 'is_active' => true]);
        $finance = User::factory()->create(['role' => 'finance', 'is_active' => true]);

        // Unauthorized role blocked
        $this->actingAs($finance)->get('/admin/media')->assertStatus(403);
        $this->actingAs($finance)->getJson('/admin/media/json')->assertStatus(403);

        // Content manager can view Media Library & JSON picker feed
        $this->actingAs($contentMgr)->get('/admin/media')
            ->assertStatus(200)
            ->assertSee('Add Media')
            ->assertSee('Add / Upload Media');

        // Upload real file via AJAX JSON (Storage::fake)
        \Illuminate\Support\Facades\Storage::fake('public');
        $fakeImg = \Illuminate\Http\UploadedFile::fake()->image('krishna-banner.jpg', 640, 360);

        $uploadRes = $this->actingAs($contentMgr)->postJson('/admin/media', [
            'file' => $fakeImg,
            'title' => 'Krishna Banner Test',
        ]);

        $uploadRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.media_kind', 'image');

        $assetId = $uploadRes->json('data.0.id');
        $this->assertDatabaseHas('media_assets', ['id' => $assetId]);

        // MP3 / MP4 with octet-stream finfo must still upload cleanly by extension
        $fakeMp3 = \Illuminate\Http\UploadedFile::fake()->create('gajanan-aarti.mp3', 2048, 'application/octet-stream');
        $this->actingAs($contentMgr)->postJson('/admin/media', ['file' => $fakeMp3])
            ->assertStatus(201)
            ->assertJsonPath('data.0.media_kind', 'audio');

        // Register external video URL
        $this->actingAs($contentMgr)->post('/admin/media', [
            'title' => 'Evening Aarti Video',
            'media_kind' => 'video',
            'external_url' => 'https://cdn.example.com/aarti.mp4',
        ])->assertRedirect(route('admin.media'));

        $this->actingAs($contentMgr)->getJson('/admin/media/json?type=video')
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Evening Aarti Video']);

        // Delete uploaded asset
        $this->actingAs($contentMgr)->delete('/admin/media/' . $assetId)
            ->assertRedirect(route('admin.media'));

        $this->assertDatabaseMissing('media_assets', ['id' => $assetId]);
    }
}
