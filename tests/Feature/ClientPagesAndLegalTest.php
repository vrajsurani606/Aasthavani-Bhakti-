<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\CmsPage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientPagesAndLegalTest extends TestCase
{
    use DatabaseTransactions;
    /**
     * Verify that client home page does not display or link admin login anywhere.
     */
    public function test_client_home_does_not_contain_admin_login_link(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Ensure user facing UI does not show admin login links or labels
        $content = $response->getContent();
        $this->assertStringNotContainsString('href="http://127.0.0.1:8000/admin/login"', $content);
        $this->assertStringNotContainsString('route(\'admin.login\')', $content);
        $this->assertStringNotContainsString('એડમિન લૉગિન', $content);
    }

    /**
     * Verify that privacy policy route loads dynamic content properly.
     */
    public function test_privacy_policy_page_renders(): void
    {
        $response = $this->get('/privacy-policy');
        $response->assertStatus(200);
        $response->assertSee('ગોપનીયતા નીતિ');
    }

    /**
     * Verify that terms and conditions route loads dynamic content properly.
     */
    public function test_terms_and_conditions_page_renders(): void
    {
        $response = $this->get('/terms-and-conditions');
        $response->assertStatus(200);
        $response->assertSee('નિયમો અને શરતો');
    }

    /**
     * Verify that refund policy route loads dynamic content properly.
     */
    public function test_refund_policy_page_renders(): void
    {
        $response = $this->get('/refund-policy');
        $response->assertStatus(200);
        $response->assertSee('રિફંડ નીતિ');
    }

    /**
     * Verify that explore series catalog page renders properly with and without query filters.
     */
    public function test_explore_page_renders_cleanly_with_and_without_filters(): void
    {
        $response = $this->get('/explore');
        $response->assertStatus(200);
        $response->assertSee('દિવ્ય કથા સંગ્રહ');

        // Test category filter
        $responseWithCategory = $this->get('/explore?category=1');
        $responseWithCategory->assertStatus(200);

        // Test search filter
        $responseWithSearch = $this->get('/explore?q=ગીતા');
        $responseWithSearch->assertStatus(200);
    }

    /**
     * Verify admin can dynamically update legal policies via admin panel.
     */
    public function test_admin_settings_updates_cms_and_app_settings_dynamically(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@bhakti.com'],
            [
                'name' => 'Admin Test User',
                'phone' => '9999988888',
                'role' => 'super_admin',
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );
        $admin->role = 'super_admin';
        $admin->save();

        $customPrivacy = "આ એક વિશેષ ટેસ્ટ ગોપનીયતા નીતિ છે: Dynamic Policy Update Verification 12345.";

        $postData = [
            'app_name' => 'Bhakti OTT Platform',
            'support_email' => 'support@bhakti.com',
            'support_phone' => '+91 9876543210',
            'currency' => 'INR',
            'privacy_policy' => $customPrivacy,
            'terms_conditions' => 'ટેસ્ટ નિયમો અને શરતો',
            'refund_policy' => 'ટેસ્ટ રિફંડ નીતિ',
        ];

        $response = $this->actingAs($admin)->from('/admin/settings')->post('/admin/settings', $postData);
        $response->assertRedirect('/admin/settings');
        $response->assertSessionHas('success');

        // Check AppSetting update
        $savedAppSetting = AppSetting::get('privacy_policy');
        $this->assertEquals($customPrivacy, $savedAppSetting);

        // Check CmsPage sync
        $cmsPage = CmsPage::where('slug', 'privacy-policy')->first();
        $this->assertNotNull($cmsPage);
        $this->assertEquals($customPrivacy, $cmsPage->content);

        // Check client privacy page renders dynamic content
        $clientResponse = $this->get('/privacy-policy');
        $clientResponse->assertStatus(200);
        $clientResponse->assertSee('Dynamic Policy Update Verification 12345');
    }

    public function test_about_us_and_all_legal_pages_render_parth_infotech_gst_compliance(): void
    {
        foreach (['/about-us', '/privacy-policy', '/terms-and-conditions', '/user-agreement', '/refund-policy'] as $uri) {
            $res = $this->get($uri);
            $res->assertStatus(200)
                ->assertSee('PARTH INFOTECH')
                ->assertSee('PARTHKUMAR AMARATBHAI JOSHI')
                ->assertSee('24CTYPJ4058C1ZH')
                ->assertSee('385330');
        }
    }
}
