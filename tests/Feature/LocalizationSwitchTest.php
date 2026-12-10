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
        // Gujarati
        $responseGu = $this->withSession(['app_locale' => 'gu'])->get('/');
        $responseGu->assertOk();
        $responseGu->assertSee('મુખ્ય પૃષ્ઠ');
        $responseGu->assertDontSee('મુખ્ય પૃષ્ઠ (Home)');

        // Hindi
        $responseHi = $this->withSession(['app_locale' => 'hi'])->get('/');
        $responseHi->assertOk();
        $responseHi->assertSee('मुख्य पृष्ठ');
        $responseHi->assertDontSee('मुख्य पृष्ठ (Home)');

        // English
        $responseEn = $this->withSession(['app_locale' => 'en'])->get('/');
        $responseEn->assertOk();
        $responseEn->assertSee('Home');
        $responseEn->assertDontSee('મુખ્ય પૃષ્ઠ (Home)');
    }
}
