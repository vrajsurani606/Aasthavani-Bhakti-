<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthRouteRedirectionTest extends TestCase
{
    /**
     * Test that route('login') is defined and resolves without RouteNotFoundException
     */
    public function test_route_login_is_defined(): void
    {
        $loginUrl = route('login');
        $this->assertNotEmpty($loginUrl);
        $this->assertStringContainsString('login', $loginUrl);
    }

    /**
     * Test unauthenticated access to /admin redirects cleanly to admin login without RouteNotFoundException
     */
    public function test_unauthenticated_admin_access_redirects_to_login(): void
    {
        $response = $this->get('/admin');

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.login'));
    }

    /**
     * Test /login endpoint loads the login view successfully
     */
    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Admin');
    }
}
