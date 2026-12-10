<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SeoAndLlmTest extends TestCase
{
    use DatabaseTransactions;

    public function test_homepage_renders_aasthavani_brand_logos_dynamic_seo_and_json_ld(): void
    {
        $res = $this->get('/');
        $res->assertStatus(200)
            ->assertSee('Aasthavani')
            ->assertSee('aasthavani-icon-3d.jpg')
            ->assertSee('aasthavani-logo-3d.jpg')
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('<meta property="og:site_name"', false)
            ->assertSee('<meta name="twitter:card"', false)
            ->assertSee('rel="alternate" type="text/plain" title="LLMs Context"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('PARTH INFOTECH')
            ->assertSee('24CTYPJ4058C1ZH');
    }

    public function test_dynamic_sitemap_robots_and_llms_txt_endpoints(): void
    {
        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200);
        $this->assertStringContainsString('xml', strtolower((string) $sitemap->headers->get('Content-Type')));
        $sitemap->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee('/about-us')
            ->assertSee('/plans-pricing')
            ->assertSee('/privacy-policy');

        $robots = $this->get('/robots.txt');
        $robots->assertStatus(200)
            ->assertSee('Sitemap:')
            ->assertSee('GPTBot')
            ->assertSee('ClaudeBot')
            ->assertSee('PerplexityBot')
            ->assertSee('Disallow: /admin/');

        $llms = $this->get('/llms.txt');
        $llms->assertStatus(200)
            ->assertSee('# Aasthavani')
            ->assertSee('PARTH INFOTECH')
            ->assertSee('24CTYPJ4058C1ZH')
            ->assertSee('/sitemap.xml');

        $llmsFull = $this->get('/llms-full.txt');
        $llmsFull->assertStatus(200)
            ->assertSee('# Aasthavani')
            ->assertSee('## Active Membership Plan Details');
    }

    public function test_admin_can_manage_dynamic_seo_and_llm_settings(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->post('/admin/settings', [
            'seo_default_description' => 'Custom SEO Description For Aasthavani Devotional Stream',
            'seo_default_keywords' => 'aasthavani, gujarati bhajan, katha',
            'seo_google_verification' => 'google_verify_xyz_999',
            'seo_llms_summary' => 'Custom LLM Knowledge Summary for Aasthavani',
            // seo_allow_ai_bots omitted -> disabled ('0')
        ])->assertRedirect();

        $home = $this->get('/');
        $home->assertStatus(200)
            ->assertSee('Custom SEO Description For Aasthavani Devotional Stream')
            ->assertSee('google_verify_xyz_999');

        $llms = $this->get('/llms.txt');
        $llms->assertStatus(200)
            ->assertSee('Custom LLM Knowledge Summary for Aasthavani');

        $robots = $this->get('/robots.txt');
        $robots->assertStatus(200)
            ->assertSee("User-agent: GPTBot\nDisallow: /", false);
    }
}
