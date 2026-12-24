<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JyotishiProxyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.jyotishi.base_url', 'https://jyotishikaka.com/api/v1');
        Config::set('services.jyotishi.token', 'upstream-secret-token-xyz');
        Config::set('services.jyotishi.timeout', 60);
    }

    public function test_post_astrology_panchang_forwards_json_and_preserves_upstream_response(): void
    {
        $upstreamPayload = [
            'success' => true,
            'data' => [
                'tithi' => 'Shukla Paksha Ekadashi',
                'nakshatra' => 'Rohini',
            ],
        ];

        Http::fake([
            'https://jyotishikaka.com/api/v1/astrology/panchang*' => Http::response($upstreamPayload, 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $userCountBefore = DB::table('users')->count();

        $response = $this
            ->withHeaders(['Authorization' => 'Bearer client-should-not-leak'])
            ->postJson('/api/v1/astrology/panchang?lang=hi', [
                'date' => '2026-12-23',
                'lat' => 23.0225,
                'lng' => 72.5714,
            ]);

        $response->assertStatus(200)
            ->assertExactJson($upstreamPayload);

        Http::assertSent(function (HttpClientRequest $request) {
            return $request->method() === 'POST'
                && str_starts_with($request->url(), 'https://jyotishikaka.com/api/v1/astrology/panchang')
                && str_contains($request->url(), 'lang=hi')
                && $request->hasHeader('Authorization', 'Bearer upstream-secret-token-xyz')
                && ! str_contains(implode(',', $request->header('Authorization')), 'client-should-not-leak')
                && $request['date'] === '2026-12-23'
                && $request['lat'] === 23.0225;
        });

        $this->assertDatabaseCount('users', $userCountBefore);
    }

    public function test_get_daily_horoscope_forwards_query_params_and_preserves_status(): void
    {
        $upstreamPayload = [
            'success' => true,
            'data' => [
                'sign' => 'aries',
                'prediction' => 'Auspicious day ahead.',
            ],
        ];

        Http::fake([
            'https://jyotishikaka.com/api/v1/astrology/horoscope/daily*' => Http::response($upstreamPayload, 200),
        ]);

        $response = $this->getJson('/api/v1/astrology/horoscope/daily?sign=aries&lang=en');

        $response->assertStatus(200)
            ->assertExactJson($upstreamPayload);

        Http::assertSent(function (HttpClientRequest $request) {
            return $request->method() === 'GET'
                && $request->url() === 'https://jyotishikaka.com/api/v1/astrology/horoscope/daily?sign=aries&lang=en';
        });
    }

    public function test_post_kundli_preserves_upstream_validation_error_status_and_body(): void
    {
        $upstreamError = [
            'success' => false,
            'message' => 'Validation failed',
            'errors' => [
                'birth_time' => ['The birth time field is required.'],
            ],
        ];

        Http::fake([
            'https://jyotishikaka.com/api/v1/astrology/kundli' => Http::response($upstreamError, 422),
        ]);

        $response = $this->postJson('/api/v1/astrology/kundli', [
            'name' => 'Aarav',
            'birth_date' => '1995-05-10',
        ]);

        $response->assertStatus(422)
            ->assertExactJson($upstreamError);
    }

    public function test_get_astrologers_forwards_request_and_preserves_image_urls(): void
    {
        $upstreamPayload = [
            'success' => true,
            'data' => [
                [
                    'id' => 11,
                    'name' => 'Pandit Sharma',
                    'avatar_url' => 'https://jyotishikaka.com/storage/astrologers/sharma.jpg',
                ],
            ],
        ];

        Http::fake([
            'https://jyotishikaka.com/api/v1/astrologers*' => Http::response($upstreamPayload, 200),
        ]);

        $response = $this->getJson('/api/v1/astrologers?page=1&specialty=vedic');

        $response->assertStatus(200)
            ->assertExactJson($upstreamPayload);
    }

    public function test_post_ai_astrology_ask_requires_sanctum_auth_and_proxies_when_authenticated(): void
    {
        $this->postJson('/api/v1/ai-astrology/ask', ['question' => 'Career outlook?'])
            ->assertStatus(401);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $upstreamPayload = [
            'success' => true,
            'data' => [
                'answer' => 'Jupiter transit favors new initiatives.',
            ],
        ];

        Http::fake([
            'https://jyotishikaka.com/api/v1/ai-astrology/ask' => Http::response($upstreamPayload, 200),
        ]);

        $response = $this->postJson('/api/v1/ai-astrology/ask', [
            'question' => 'Career outlook?',
        ]);

        $response->assertStatus(200)
            ->assertExactJson($upstreamPayload);

        Http::assertSent(function (HttpClientRequest $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://jyotishikaka.com/api/v1/ai-astrology/ask'
                && $request->hasHeader('Authorization', 'Bearer upstream-secret-token-xyz');
        });
    }

    public function test_upstream_timeout_returns_504_without_exposing_token(): void
    {
        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out after 60000 milliseconds');
        });

        $response = $this->getJson('/api/v1/astrologers');

        $response->assertStatus(504)
            ->assertJson([
                'success' => false,
                'message' => 'Upstream astrology service timed out. Please try again.',
            ]);

        $this->assertStringNotContainsString('upstream-secret-token-xyz', $response->getContent());
    }

    public function test_upstream_connection_failure_returns_502_without_exposing_token(): void
    {
        Http::fake(function () {
            throw new ConnectionException('cURL error 7: Failed to connect to jyotishikaka.com');
        });

        $response = $this->getJson('/api/v1/astrology/horoscope/daily?sign=taurus');

        $response->assertStatus(502)
            ->assertJson([
                'success' => false,
                'message' => 'Unable to reach upstream astrology service.',
            ]);

        $this->assertStringNotContainsString('upstream-secret-token-xyz', $response->getContent());
    }

    public function test_upstream_redirect_is_not_followed_and_returns_502(): void
    {
        Http::fake([
            'https://jyotishikaka.com/api/v1/astrologers' => Http::response('', 302, [
                'Location' => 'https://example.com/login',
            ]),
        ]);

        $response = $this->getJson('/api/v1/astrologers');

        $response->assertStatus(502)
            ->assertJson([
                'success' => false,
                'message' => 'Upstream astrology service returned an invalid redirect.',
            ]);
    }
}
