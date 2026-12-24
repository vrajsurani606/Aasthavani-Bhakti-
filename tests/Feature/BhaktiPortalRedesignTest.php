<?php

namespace Tests\Feature;

use App\Models\LiveStream;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BhaktiPortalRedesignTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_client_discovery_pages_are_removed_and_apis_active(): void
    {
        $this->get('/')->assertRedirect(route('admin.login'));

        foreach (['/explore', '/bhajans', '/aartis', '/mantras', '/stotras', '/chalisa', '/live', '/videos', '/artists', '/albums', '/playlists', '/library', '/search', '/profile', '/plans-pricing'] as $uri) {
            $this->get($uri)->assertStatus(404);
        }

        $this->getJson('/api/v1/home')->assertStatus(200)->assertJsonPath('success', true);
    }

    public function test_search_suggest_returns_matching_json(): void
    {
        $this->getJson('/api/v1/search?q=Hanuman')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'data' => ['series', 'episodes', 'audio']]);
    }

    public function test_live_stream_never_reports_fake_live_without_stream_url(): void
    {
        $stream = LiveStream::create([
            'temple_name' => 'Test Temple',
            'slug' => 'test-temple-fake-guard',
            'title' => 'Evening Aarti',
            'is_live' => true,
            'stream_url' => null,
            'is_active' => true,
        ]);

        $this->assertFalse($stream->isCurrentlyLive());

        $stream->update(['stream_url' => 'https://example.com/live/stream.m3u8']);
        $this->assertTrue($stream->fresh()->isCurrentlyLive());

        $stream->update([
            'stream_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'stream_type' => 'youtube',
        ]);
        $this->getJson('/api/v1/live-aarti/' . $stream->id)
            ->assertStatus(200)
            ->assertJsonPath('data.is_live', true)
            ->assertJsonPath('data.youtube_embed_url', 'https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0');
    }

    public function test_sanskrit_locale_switch_and_admin_catalog_pages(): void
    {
        $this->get('/locale/sa')->assertRedirect()->assertSessionHas('app_locale', 'sa');

        $admin = User::factory()->create(['role' => 'super_admin']);
        foreach (['/admin/artists', '/admin/albums', '/admin/playlists', '/admin/live-streams', '/admin/security'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }
    }
}
