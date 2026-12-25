<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\ComplianceOrder;
use App\Models\Grievance;
use App\Models\GrievanceHistory;
use App\Models\User;
use App\Services\Compliance\HtmlSanitizerService;
use Carbon\Carbon;
use Database\Seeders\LegalComplianceSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LegalComplianceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_populates_all_nine_legal_pages_without_overwriting_admin_edits(): void
    {
        $this->seed(LegalComplianceSeeder::class);

        foreach (CmsPage::REQUIRED_SYSTEM_SLUGS as $slug) {
            $this->assertDatabaseHas('cms_pages', ['slug' => $slug, 'is_published' => 1]);
        }

        $about = CmsPage::where('slug', 'about-us')->firstOrFail();
        $about->update(['content' => '<p>Custom Admin Edited Content</p>']);

        $this->seed(LegalComplianceSeeder::class);

        $this->assertSame('<p>Custom Admin Edited Content</p>', $about->fresh()->content);
    }

    public function test_legal_pages_api_returns_only_published_lean_fields_and_blocks_drafts(): void
    {
        $this->seed(LegalComplianceSeeder::class);

        $list = $this->getJson('/api/v1/legal-pages');
        $list->assertStatus(200)->assertJson(['success' => true]);

        $page = CmsPage::where('slug', 'refund-policy')->firstOrFail();
        $page->update(['is_published' => false]);

        $this->getJson('/api/v1/legal-pages/refund-policy')->assertStatus(404);
        $this->getJson('/api/v1/cms/refund-policy')->assertStatus(404);

        $grievance = $this->getJson('/api/v1/legal-pages/grievance-redressal');
        $grievance->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['slug', 'title', 'content', 'seo_title', 'seo_description', 'effective_at', 'updated_at'],
            ]);
    }

    public function test_html_sanitizer_strips_xss_scripts_and_event_handlers(): void
    {
        $sanitizer = new HtmlSanitizerService;
        $dirty = '<h2 onclick="alert(1)">Policy</h2><script>alert("xss")</script><p><a href="javascript:alert(2)">Bad</a> <a href="https://aasthavani.com">Good</a></p>';

        $clean = $sanitizer->sanitize($dirty);

        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('<h2>Policy</h2>', $clean);
        $this->assertStringContainsString('https://aasthavani.com', $clean);
    }

    public function test_user_can_submit_grievance_with_private_attachment_and_idor_is_blocked(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($owner);

        // Reject forbidden payment auth fields
        $this->postJson('/api/v1/grievances', [
            'category' => 'payment_issue',
            'subject' => 'Failed payment',
            'description' => 'Payment failed on Razorpay',
            'consent_accepted' => true,
            'cvv' => '123',
        ])->assertStatus(422);

        $resp = $this->post('/api/v1/grievances', [
            'category' => 'payment_issue',
            'subject' => 'Duplicate debit on Razorpay',
            'description' => 'Charged twice for monthly AutoPay plan.',
            'transaction_reference' => 'pay_123456',
            'transaction_amount' => 599,
            'consent_accepted' => '1',
            'attachment' => UploadedFile::fake()->image('receipt.png'),
        ], ['Accept' => 'application/json']);

        $resp->assertStatus(201);
        $ref = $resp->json('data.reference_number');
        $this->assertStringStartsWith('GRV-', $ref);

        $grievance = Grievance::where('reference_number', $ref)->firstOrFail();
        Storage::disk('local')->assertExists($grievance->attachment_path);

        // Add internal admin note that must NOT leak to user API
        GrievanceHistory::create([
            'grievance_id' => $grievance->id,
            'actor_type' => 'admin',
            'action_type' => 'internal_note',
            'message' => 'SECRET INTERNAL STAFF NOTE',
            'is_internal' => true,
        ]);

        $detail = $this->getJson("/api/v1/grievances/{$ref}");
        $detail->assertStatus(200);
        $this->assertStringNotContainsString('SECRET INTERNAL STAFF NOTE', $detail->getContent());

        // IDOR: other user cannot view or download attachment
        Sanctum::actingAs($otherUser);
        $this->getJson("/api/v1/grievances/{$ref}")->assertStatus(403);
        $this->get("/api/v1/grievances/{$ref}/attachment", ['Accept' => 'application/json'])->assertStatus(403);
    }

    public function test_grievance_review_workflow_and_monthly_compliance_report_calculations(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create();

        // Opening backlog: created in Sept 2026, disposed in Oct 2026
        $g1 = Grievance::create([
            'reference_number' => 'GRV-OPEN000001',
            'user_id' => $user->id,
            'complainant_name' => 'Test User 1',
            'category' => 'payment_issue',
            'subject' => 'Sept complaint resolved in Oct',
            'description' => 'Testing backlog disposition',
            'status' => 'resolved',
            'ethics_classification' => 'agreed_action_taken',
            'created_at' => Carbon::create(2026, 9, 25, 12, 0, 0, 'Asia/Kolkata')->setTimezone(config('app.timezone')),
            'disposed_at' => Carbon::create(2026, 10, 5, 14, 0, 0, 'Asia/Kolkata')->setTimezone(config('app.timezone')),
        ]);
        // Force timestamps to Sept
        $g1->timestamps = false;
        $g1->created_at = Carbon::create(2026, 9, 25, 12, 0, 0, 'Asia/Kolkata')->setTimezone(config('app.timezone'));
        $g1->save();

        // Received in Oct 2026 & disposed in Oct 2026
        $g2 = Grievance::create([
            'reference_number' => 'GRV-OCT0000002',
            'user_id' => $user->id,
            'complainant_name' => 'Test User 2',
            'category' => 'refund_cancellation',
            'subject' => 'Oct complaint resolved in Oct',
            'description' => 'Testing same month disposition',
            'status' => 'rejected',
            'ethics_classification' => 'not_agreed',
            'disposed_at' => Carbon::create(2026, 10, 15, 11, 0, 0, 'Asia/Kolkata')->setTimezone(config('app.timezone')),
        ]);
        $g2->timestamps = false;
        $g2->created_at = Carbon::create(2026, 10, 10, 10, 0, 0, 'Asia/Kolkata')->setTimezone(config('app.timezone'));
        $g2->save();

        // Received in Oct 2026 & still pending at end of Oct 2026
        $g3 = Grievance::create([
            'reference_number' => 'GRV-OCT0000003',
            'user_id' => $user->id,
            'complainant_name' => 'Test User 3',
            'category' => 'service_delivery',
            'subject' => 'Oct complaint pending',
            'description' => 'Testing closing pending',
            'status' => 'under_review',
        ]);
        $g3->timestamps = false;
        $g3->created_at = Carbon::create(2026, 10, 20, 10, 0, 0, 'Asia/Kolkata')->setTimezone(config('app.timezone'));
        $g3->save();

        ComplianceOrder::create([
            'issuing_authority' => 'Ministry of I&B',
            'reference_number' => 'MIB-2026-01',
            'received_date' => '2026-10-12',
            'subject' => 'Advisory Check',
            'status' => 'complied',
            'complied_date' => '2026-10-18',
        ]);

        // Non-admin cannot access report API
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/admin/compliance-report?month=10&year=2026')->assertStatus(403);

        Sanctum::actingAs($admin);
        $res = $this->getJson('/api/v1/admin/compliance-report?month=10&year=2026');
        $res->assertStatus(200)
            ->assertJsonPath('data.summary.opening_pending', 1)
            ->assertJsonPath('data.summary.received', 2)
            ->assertJsonPath('data.summary.disposed_from_opening', 1)
            ->assertJsonPath('data.summary.disposed_from_received', 1)
            ->assertJsonPath('data.summary.closing_pending', 1)
            ->assertJsonPath('data.summary.ethics_total', 2)
            ->assertJsonPath('data.summary.ethics_agreed', 1)
            ->assertJsonPath('data.summary.ethics_not_agreed', 1)
            ->assertJsonPath('data.summary.ethics_other_action', 0)
            ->assertJsonPath('data.summary.orders_received', 1)
            ->assertJsonPath('data.summary.orders_complied', 1);

        // Empty month returns zeros
        $empty = $this->getJson('/api/v1/admin/compliance-report?month=1&year=2025');
        $empty->assertStatus(200)
            ->assertJsonPath('data.summary.opening_pending', 0)
            ->assertJsonPath('data.summary.received', 0)
            ->assertJsonPath('data.summary.closing_pending', 0);
    }
}
