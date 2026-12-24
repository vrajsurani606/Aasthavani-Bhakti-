<?php

namespace Tests\Feature;

use App\Models\NotificationLog;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhook;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MasterBlueprintModulesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_health_endpoints_thank_you_receipt_and_legal_aliases_work(): void
    {
        $this->get('/healthz')->assertStatus(200)->assertJson(['status' => 'ok', 'database' => 'connected']);
        $this->get('/api/v1/health')->assertStatus(200)->assertJson(['status' => 'ok', 'database' => 'connected']);
        $this->get('/payment/api/health')->assertStatus(200)->assertJson(['status' => 'ok']);

        foreach (['/about', '/about-us', '/terms', '/terms-and-conditions', '/user-agreement', '/privacy-policy', '/refund-policy'] as $uri) {
            $this->get($uri)->assertStatus(200)->assertSee('PARTH INFOTECH')->assertSee('24CTYPJ4058C1ZH');
        }

        $user = User::factory()->create(['role' => 'user']);
        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();
        $tx = PaymentTransaction::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'transaction_reference' => 'RCPT_BLUEPRINT_01',
            'amount' => 3.00,
            'currency' => 'INR',
            'status' => 'completed',
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_rcpt_01',
            'paid_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/thank-you?order_id=RCPT_BLUEPRINT_01')
            ->assertStatus(200)
            ->assertSee('RCPT_BLUEPRINT_01')
            ->assertSee('PARTH INFOTECH')
            ->assertSee('24CTYPJ4058C1ZH');

        $this->actingAs($user)->get('/payment/thank-you?order_id=' . $tx->transaction_reference)->assertStatus(200);
    }

    public function test_admin_webhook_simulator_leads_crm_sms_diagnostics_and_commands(): void
    {
        Http::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);

        // Force WhatsApp sandbox, SMS sandbox & PhonePe test credentials
        $this->actingAs($admin)->post('/admin/settings', [
            'whatsapp_enabled' => '1',
            'whatsapp_gateway_mode' => 'sandbox',
            'whatsapp_template_name' => 'blueprint_order_tpl',
            'sms_gateway_mode' => 'sandbox',
            'sms_gateway_provider' => 'fast2sms',
            'phonepe_webhook_username' => 'sim_pp_user',
            'phonepe_webhook_password' => 'sim_pp_pass',
        ])->assertRedirect();

        // Simulate successful setup webhook + failed lead webhook from Admin Panel
        $this->actingAs($admin)->post('/admin/webhooks/simulate', [
            'event' => 'subscription.setup.order.completed',
            'phone' => '9876541122',
            'name' => 'Simulator Bhakt',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('payment_webhooks', ['event' => 'subscription.setup.order.completed', 'processed' => 1]);
        $this->assertDatabaseHas('notification_logs', ['channel' => 'whatsapp', 'template_name' => 'blueprint_order_tpl', 'status' => 'logged']);
        Http::assertNothingSent(); // Sandbox mode logs cleanly instead of hitting external live APIs

        $this->actingAs($admin)->post('/admin/webhooks/simulate', [
            'event' => 'order.failed',
            'phone' => '9876541133',
            'name' => 'Abandoned Lead',
        ])->assertRedirect();

        // Create stale pending order and run expire command + recurring command
        $user = User::factory()->create(['role' => 'user']);
        $plan = Plan::where('slug', 'bhakti-vip')->firstOrFail();
        $staleOrder = PaymentTransaction::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'transaction_reference' => 'STALE_ORD_01',
            'amount' => 3.00,
            'currency' => 'INR',
            'status' => 'pending',
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_stale_01',
        ]);
        PaymentTransaction::where('id', $staleOrder->id)->update(['created_at' => now()->subHours(2)]);

        $this->artisan('payment:expire-stale-orders')->assertExitCode(0);
        $this->artisan('autopay:process-recurring')->assertExitCode(0);

        $staleOrder->refresh();
        $this->assertSame('failed', $staleOrder->status);
        $this->assertTrue((bool) ($staleOrder->metadata['is_lead'] ?? false));

        // Admin Leads tab & follow-up toggle
        $this->actingAs($admin)->get('/admin/payments?tab=leads')
            ->assertStatus(200)
            ->assertSee('STALE_ORD_01');

        $this->actingAs($admin)->post('/admin/payments/' . $staleOrder->id . '/follow-up')->assertRedirect();
        $staleOrder->refresh();
        $this->assertTrue((bool) ($staleOrder->metadata['follow_up'] ?? false));

        // Admin Webhooks page & Test SMS endpoint
        $this->actingAs($admin)->get('/admin/webhooks')->assertStatus(200)->assertSee('blueprint_order_tpl');
        $this->actingAs($admin)->post('/admin/settings/test-sms', ['test_sms_phone' => '9876543210'])->assertRedirect()->assertSessionHas('success');
        $this->assertGreaterThanOrEqual(1, NotificationLog::where('channel', 'sms')->count());
        $this->assertGreaterThanOrEqual(1, PaymentWebhook::count());
    }
}
