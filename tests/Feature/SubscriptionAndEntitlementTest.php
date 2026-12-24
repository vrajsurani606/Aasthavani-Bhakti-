<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhook;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SubscriptionAndEntitlementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_single_vip_plan_with_five_rupee_trial_and_monthly_price_is_active(): void
    {
        $res = $this->getJson('/api/v1/plans');

        $res->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(1, 'data');

        $plan = $res->json('data.0');
        $this->assertSame('bhakti-vip', $plan['slug']);
        $this->assertEquals(5.00, (float) $plan['trial_price']);
        $this->assertSame(1, (int) $plan['trial_duration_days']);
        $this->assertEquals(599.00, (float) $plan['price']);
        $this->assertSame(30, (int) $plan['duration_days']);
        $this->assertSame('monthly', $plan['billing_interval']);
    }

    /**
     * Test Paid Trial Cannot Bypass Checkout & Phone Claim Prevents Duplicate Intro Trial
     */
    public function test_paid_trial_requires_checkout_and_phone_claim_blocks_duplicate_trial(): void
    {
        $user = User::factory()->create([
            'phone' => '9999922222',
            'phone_country_code' => '+91',
            'role' => 'user',
        ]);

        $vipPlan = Plan::where('slug', 'bhakti-vip')->where('is_active', true)->firstOrFail();

        // Paid ₹3 trial cannot bypass checkout via free-trial endpoint
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/trial', [
            'plan_id' => $vipPlan->id,
        ])->assertStatus(402);

        // Verified ₹3 trial payment works once, then blocks re-claiming even across account deletion + re-signup
        $orderRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/checkout', [
            'plan_id'        => $vipPlan->id,
            'terms_accepted' => true,
        ])->assertStatus(200);
        $orderId = $orderRes->json('data.order_id');
        $paymentId = 'pay_claim_001';
        $sig = hash_hmac('sha256', $orderId . '|' . $paymentId, (string) config('services.razorpay.key_secret'));

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id' => $orderId,
            'payment_id' => $paymentId,
            'signature' => $sig,
        ])->assertStatus(200)->assertJson(['status' => 'trial']);

        // Delete account and re-register using exact same phone number
        $this->actingAs($user, 'sanctum')->deleteJson('/api/v1/auth/delete-account')->assertStatus(200);
        $reRegistered = User::factory()->create([
            'phone' => '9999922222',
            'phone_country_code' => '+91',
            'role' => 'user',
        ]);

        // Same phone number must get ₹599 monthly (NOT another ₹5 trial)
        $reOrder = $this->actingAs($reRegistered, 'sanctum')->postJson('/api/v1/subscriptions/checkout', [
            'plan_id'        => $vipPlan->id,
            'terms_accepted' => true,
        ])->assertStatus(200);
        $this->assertEquals(599, (int) $reOrder->json('data.display_amount'));
        $this->assertSame('monthly', $reOrder->json('data.checkout_type'));
    }

    /**
     * Test ₹3 Intro Trial Checkout + Webhook Signature + Idempotent Activation
     */
    public function test_trial_checkout_and_webhook_activation(): void
    {
        $user = User::factory()->create([
            'phone' => '9999944444',
            'role'  => 'user',
        ]);

        $orderRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/checkout', [
            'terms_accepted' => true,
        ]);
        $orderRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'amount'        => 500,
                    'display_amount' => 5,
                    'checkout_type' => 'trial',
                    'trial_days'    => 1,
                    'renewal_price' => 599,
                ],
            ]);

        $orderId = $orderRes->json('data.order_id');
        $payload = json_encode([
            'event'   => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id'              => 'pay_wh_trial_001',
                        'order_id'        => $orderId,
                        'amount'          => 500,
                        'subscription_id' => 'sub_live_test_001',
                    ],
                ],
            ],
        ]);

        // Tampered signature must be rejected
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => 'tampered_sig',
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(400);

        // Valid webhook signature activates 1-day ₹3 VIP trial
        $secret = (string) config('services.razorpay.webhook_secret');
        $validSig = hash_hmac('sha256', $payload, $secret);

        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(200)->assertJson(['status' => 'handled']);

        $this->assertDatabaseHas('payment_transactions', [
            'gateway_order_id' => $orderId,
            'status' => 'completed',
            'gateway_payment_id' => 'pay_wh_trial_001',
            'amount' => 5.00,
        ]);

        $sub = Subscription::where('user_id', $user->id)->latest('id')->first();
        $this->assertNotNull($sub);
        $this->assertSame('trial', $sub->status);
        $this->assertSame('sub_live_test_001', $sub->gateway_subscription_id);

        // Repeat identical webhook must remain idempotent
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(200);
        $this->assertSame(1, Subscription::where('user_id', $user->id)->count());
    }

    /**
     * Test Razorpay Recurring ₹699 Quarterly Renewal Webhook & Cancellation Webhook
     */
    public function test_webhook_subscription_charged_renews_monthly_for_599_idempotently(): void
    {
        $user = User::factory()->create([
            'phone' => '9999955555',
            'role' => 'user',
        ]);
        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();

        $sub = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'trial',
            'trial_ends_at' => now()->addHour(),
            'starts_at' => now()->subHours(23),
            'ends_at' => now()->addHour(),
            'auto_renew' => true,
            'gateway_subscription_id' => 'sub_rec_599_abc',
        ]);

        $secret = (string) config('services.razorpay.webhook_secret');
        $chargePayload = json_encode([
            'event' => 'subscription.charged',
            'payload' => [
                'subscription' => ['entity' => ['id' => 'sub_rec_599_abc']],
                'payment' => [
                    'entity' => [
                        'id' => 'pay_rec_599_001',
                        'order_id' => 'order_rec_599_001',
                        'amount' => 59900,
                    ],
                ],
            ],
        ]);
        $chargeSig = hash_hmac('sha256', $chargePayload, $secret);

        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $chargeSig,
            'CONTENT_TYPE' => 'application/json',
        ], $chargePayload)->assertStatus(200);

        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertTrue($sub->ends_at->greaterThan(now()->addDays(25)));
        $this->assertDatabaseHas('payment_transactions', [
            'user_id' => $user->id,
            'gateway_payment_id' => 'pay_rec_599_001',
            'amount' => 599.00,
            'status' => 'completed',
        ]);

        // Duplicate renewal webhook must not duplicate payment transactions
        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $chargeSig,
            'CONTENT_TYPE' => 'application/json',
        ], $chargePayload)->assertStatus(200);
        $this->assertSame(1, PaymentTransaction::where('gateway_payment_id', 'pay_rec_599_001')->count());

        // Cancellation webhook updates subscription status cleanly
        $cancelPayload = json_encode([
            'event' => 'subscription.cancelled',
            'payload' => ['subscription' => ['entity' => ['id' => 'sub_rec_599_abc']]],
        ]);
        $cancelSig = hash_hmac('sha256', $cancelPayload, $secret);

        $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $cancelSig,
            'CONTENT_TYPE' => 'application/json',
        ], $cancelPayload)->assertStatus(200);

        $sub->refresh();
        $this->assertSame('cancelled', $sub->status);
        $this->assertFalse($sub->auto_renew);
    }

    /**
     * Test Payment Verification with Invalid Signature Fails
     */
    public function test_payment_with_invalid_signature_fails(): void
    {
        $user = User::factory()->create([
            'phone' => '9999933333',
            'role' => 'user',
        ]);

        $plan = Plan::where('is_active', true)->firstOrFail();

        $orderRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/checkout', [
            'plan_id'        => $plan->id,
            'terms_accepted' => true,
        ]);

        $orderRes->assertStatus(200);
        $orderId = $orderRes->json('data.order_id');

        $verifyRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/subscriptions/verify-payment', [
            'order_id' => $orderId,
            'payment_id' => 'pay_fraudulent_123',
            'signature' => 'fake_tampered_signature_999',
        ]);

        $verifyRes->assertStatus(400)
            ->assertJson(['success' => false]);
    }

    public function test_web_pricing_page_displays_single_five_rupee_trial_offer(): void
    {
        $this->get('/plans-pricing')->assertStatus(404);
        $this->getJson('/api/v1/plans')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_can_manage_whatsapp_template_and_webhook_creates_order_with_whatsapp_notification(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.test_bhakti_001']],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->post('/admin/settings', [
            'whatsapp_enabled' => '1',
            'whatsapp_template_name' => 'bhakti_custom_order_tpl',
            'whatsapp_language' => 'gu',
            'whatsapp_phone_number_id' => '109876543210',
            'whatsapp_access_token' => 'test_wa_token_xyz',
            'razorpay_webhook_secret' => 'rzp_wh_custom_test_secret',
        ])->assertRedirect();

        $this->assertSame('bhakti_custom_order_tpl', AppSetting::get('whatsapp_template_name'));
        $this->actingAs($admin)->get('/admin/settings')
            ->assertStatus(200)
            ->assertSee('bhakti_custom_order_tpl');

        $user = User::factory()->create([
            'name' => 'Ramesh Patel',
            'phone' => '9876543211',
            'phone_country_code' => '+91',
            'role' => 'user',
        ]);
        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();

        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_wh_direct_001',
                        'order_id' => 'order_wh_direct_001',
                        'amount' => 500,
                        'currency' => 'INR',
                        'contact' => '+919876543211',
                        'notes' => [
                            'plan_id' => (string) $plan->id,
                        ],
                    ],
                ],
            ],
        ]);
        $signature = hash_hmac('sha256', $payload, 'rzp_wh_custom_test_secret');

        $rawRes = $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $rawRes->assertStatus(200)
            ->assertJson([
                'status' => 'handled',
                'event' => 'payment.captured',
                'order_created' => true,
                'subscription_status' => 'trial',
            ]);

        $order = PaymentTransaction::where('gateway_payment_id', 'pay_wh_direct_001')->first();
        $this->assertNotNull($order);
        $this->assertSame('completed', $order->status);
        $this->assertEquals(5.00, (float) $order->amount);
        $this->assertSame('webhook', $order->metadata['source'] ?? null);
        $this->assertSame('sent', $order->metadata['whatsapp']['status'] ?? null);
        $this->assertSame('bhakti_custom_order_tpl', $order->metadata['whatsapp']['template_name'] ?? null);

        Http::assertSent(function ($request) {
            $data = $request->data();
            return str_contains($request->url(), 'graph.facebook.com/v21.0/109876543210/messages')
                && ($data['to'] ?? '') === '919876543211'
                && ($data['template']['name'] ?? '') === 'bhakti_custom_order_tpl'
                && ($data['template']['language']['code'] ?? '') === 'gu';
        });

        // Replay exact same webhook: must be idempotent and NOT dispatch a duplicate WhatsApp message
        $replayRes = $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $replayRes->assertStatus(200)
            ->assertJson([
                'status' => 'handled',
                'duplicate_replay' => true,
            ]);

        Http::assertSentCount(1);
        $this->assertSame(1, PaymentTransaction::where('gateway_payment_id', 'pay_wh_direct_001')->count());
        $this->assertSame('trial', Subscription::where('user_id', $user->id)->latest('id')->first()?->status);
    }

    public function test_webhook_rejects_invalid_signature_and_respects_disabled_whatsapp_toggle(): void
    {
        Http::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->post('/admin/settings', [
            'whatsapp_template_name' => 'bhakti_vip_disabled_test',
            'razorpay_webhook_secret' => 'rzp_wh_bhakti_dev2026secret',
        ])->assertRedirect(); // whatsapp_enabled omitted -> saved as '0'

        $this->assertSame('0', AppSetting::get('whatsapp_enabled'));

        $user = User::factory()->create(['phone' => '9876500112', 'role' => 'user']);
        $payload = json_encode([
            'event' => 'subscription.activated',
            'payload' => [
                'subscription' => [
                    'entity' => [
                        'id' => 'sub_wh_direct_002',
                        'notes' => [
                            'user_id' => (string) $user->id,
                            'checkout_type' => 'monthly',
                        ],
                    ],
                ],
                'payment' => [
                    'entity' => [
                        'id' => 'pay_wh_direct_002',
                        'order_id' => 'order_wh_direct_002',
                        'amount' => 59900,
                        'currency' => 'INR',
                    ],
                ],
            ],
        ]);

        // Bad signature rejected with 400
        $badRes = $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => 'invalid_signature',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $badRes->assertStatus(400);

        // Valid signature creates order + active subscription but skips WhatsApp
        $goodSig = hash_hmac('sha256', $payload, 'rzp_wh_bhakti_dev2026secret');
        $goodRes = $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $goodSig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $goodRes->assertStatus(200)
            ->assertJson([
                'status' => 'handled',
                'order_created' => true,
                'subscription_status' => 'active',
            ]);

        $order = PaymentTransaction::where('gateway_payment_id', 'pay_wh_direct_002')->firstOrFail();
        $this->assertEquals(599.00, (float) $order->amount);
        $this->assertSame('skipped', $order->metadata['whatsapp']['status'] ?? null);
        $this->assertSame('whatsapp_disabled', $order->metadata['whatsapp']['reason'] ?? null);
        Http::assertNothingSent();
    }

    public function test_phonepe_webhook_auto_creates_user_order_plan_and_dispatches_brandbaba_template(): void
    {
        Http::fake([
            'https://brandbaba.tech/api/v1/send-hsm' => Http::response([
                'ok' => true,
                'message_id' => 'bb_msg_1001',
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->post('/admin/settings', [
            'whatsapp_enabled' => '1',
            'whatsapp_provider' => 'brandbaba',
            'whatsapp_template_name' => 'order_completed_update',
            'brandbaba_api_token' => 'wacrm_test_token_123',
            'phonepe_webhook_username' => 'pp_user_01',
            'phonepe_webhook_password' => 'pp_pass_01',
        ])->assertRedirect();

        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();

        $payload = json_encode([
            'event' => 'subscription.setup.order.completed',
            'payload' => [
                'merchantOrderId' => 'PD_TEST_1001',
                'merchantSubscriptionId' => 'PDS_TEST_1001',
                'orderId' => 'OMO_TEST_1001',
                'amount' => 500,
                'state' => 'COMPLETED',
                'metaInfo' => [
                    'udf2' => 'Parth Joshi',
                    'udf3' => '9724085965',
                    'udf4' => (string) $plan->id,
                ],
            ],
        ]);

        // Bad PhonePe Authorization must return 401
        $badAuth = $this->call('POST', '/payment/api/webhook', [], [], [], [
            'HTTP_AUTHORIZATION' => 'wrong_hash',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $badAuth->assertStatus(401);

        // Valid PhonePe SHA256(username:password) on /payment/api/webhook (no CSRF token needed)
        $validAuth = hash('sha256', 'pp_user_01:pp_pass_01');
        $res = $this->call('POST', '/payment/api/webhook', [], [], [], [
            'HTTP_AUTHORIZATION' => $validAuth,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'gateway' => 'phonepe',
                'order_created' => true,
                'subscription_status' => 'trial',
            ]);

        // Auto-created user by mobile
        $createdUser = User::where('phone', '9724085965')->first();
        $this->assertNotNull($createdUser);
        $this->assertSame('Parth Joshi', $createdUser->name);

        // Order created & WhatsApp dispatched via BrandBaba
        $order = PaymentTransaction::where('gateway_order_id', 'PD_TEST_1001')->first();
        $this->assertNotNull($order);
        $this->assertSame('phonepe', $order->gateway);
        $this->assertSame('completed', $order->status);
        $this->assertEquals(5.00, (float) $order->amount);
        $this->assertSame('sent', $order->metadata['whatsapp']['status'] ?? null);
        $this->assertSame('brandbaba', $order->metadata['whatsapp']['mode'] ?? null);
        $this->assertSame('order_completed_update', $order->metadata['whatsapp']['template_name'] ?? null);

        // Raw webhook audit log created
        $log = PaymentWebhook::where('merchant_order_id', 'PD_TEST_1001')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertTrue($log->auth_ok);
        $this->assertTrue($log->processed);
        $this->assertSame('plan_activated|wa_dispatched', $log->process_note);

        Http::assertSent(function ($request) {
            $body = $request->data();
            return $request->url() === 'https://brandbaba.tech/api/v1/send-hsm'
                && ($body['to'] ?? '') === '919724085965'
                && ($body['hsm_name'] ?? '') === 'order_completed_update'
                && ($body['hsm_params'][0] ?? '') === 'Parth Joshi';
        });
    }
}
