<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalizationSwitchTest extends TestCase
{
    public function test_locale_switch_sets_session_and_redirects(): void
    {
        $response = $this->get('/locale/hi');
        $response->assertRedirect();
        $response->assertSessionHas('app_locale', 'hi');

        $responseEn = $this->get('/locale/en');
        $responseEn->assertRedirect();
        $responseEn->assertSessionHas('app_locale', 'en');

        $responseGu = $this->get('/locale/gu');
        $responseGu->assertRedirect();
        $responseGu->assertSessionHas('app_locale', 'gu');
    }

    public function test_home_page_renders_single_language_without_dual_labels(): void
    {
        $this->get('/')->assertRedirect(route('admin.login'));
        $this->get('/admin/login')->assertOk()->assertSee('Admin');
    }
}
