<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Plan;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StreamingSecurityTest extends TestCase
{
    use DatabaseTransactions;
    /**
     * Test that Unauthenticated / Unsubscribed users cannot access premium stream URLs (403 Forbidden)
     */
    public function test_unsubscribed_user_cannot_access_premium_stream_url(): void
    {
        $premiumEpisode = Episode::where('is_premium', true)->first();
        if (!$premiumEpisode) {
            $this->markTestSkipped("No premium episode found");
        }

        // 1. Without Token
        $response = $this->getJson("/api/v1/stream/episode/{$premiumEpisode->id}/url");
        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error_code' => 'PREMIUM_REQUIRED',
            ]);

        // 2. With logged in user but NO subscription
        $freeUser = User::factory()->create([
            'phone' => '9999911111',
            'role' => 'user',
        ]);

        $responseWithUser = $this->actingAs($freeUser, 'sanctum')
            ->getJson("/api/v1/stream/episode/{$premiumEpisode->id}/url");

        $responseWithUser->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error_code' => 'PREMIUM_REQUIRED',
            ]);
    }

    /**
     * Test that free episodes are accessible to anyone
     */
    public function test_free_episode_stream_url_is_accessible(): void
    {
        $freeEpisode = Episode::where('is_premium', false)->first();
        if (!$freeEpisode) {
            $this->markTestSkipped("No free episode found");
        }

        $response = $this->getJson("/api/v1/stream/episode/{$freeEpisode->id}/url");
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['stream_url', 'expires_in_minutes'],
            ]);
    }

    /**
     * Test that Tampered or Forged Signature on stream playback is rejected with 403
     */
    public function test_tampered_signature_stream_playback_rejected(): void
    {
        $response = $this->getJson('/api/v1/stream/episode/1/play?expires=9999999999&user=1&sig=forged_hacker_signature_xyz');
        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid or expired media signature. Tampering prevented.',
            ]);
    }
}
