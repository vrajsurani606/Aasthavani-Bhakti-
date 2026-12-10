<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Episode;
use App\Models\LiveStream;
use App\Models\Playlist;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BhaktiPortalRedesignTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_client_discovery_pages_render_cleanly(): void
    {
        $routes = [
            '/',
            '/explore',
            '/bhajans',
            '/aartis',
            '/mantras',
            '/stotras',
            '/chalisa',
            '/live',
            '/videos',
            '/artists',
            '/albums',
            '/playlists',
            '/library',
            '/search',
            '/search?q=Krishna',
            '/profile',
            '/plans-pricing',
        ];

        foreach ($routes as $uri) {
            $res = $this->get($uri);
            $res->assertStatus(200);
        }

        // Verify top-navigation layout has no left sidebar element
        $homeHtml = $this->get('/')->getContent();
        $this->assertStringNotContainsString('class="app-sidebar"', $homeHtml);

        $artist = Artist::first();
        if ($artist) {
            $this->get('/artists/' . $artist->slug)->assertStatus(200)->assertSee($artist->name);
        }

        $album = AudioAlbum::first();
        if ($album) {
            $this->get('/albums/' . $album->slug)->assertStatus(200)->assertSee($album->title);
        }

        $playlist = Playlist::where('is_public', true)->first();
        if ($playlist) {
            $this->get('/playlists/' . $playlist->slug)->assertStatus(200)->assertSee($playlist->title);
        }

        $series = Series::first();
        if ($series) {
            $this->get('/series/' . $series->id)->assertStatus(200)->assertSee($series->title);
        }

        $episode = Episode::where('is_premium', false)->first();
        if ($episode) {
            $this->get('/watch/' . $episode->id)->assertStatus(200)->assertSee($episode->title);
        }
    }

    public function test_search_suggest_returns_matching_json(): void
    {
        $res = $this->getJson('/search/suggest?q=Hanuman');
        $res->assertStatus(200)
            ->assertJsonStructure(['tracks', 'artists', 'series']);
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
    }

    public function test_authenticated_user_playlist_follow_favorite_and_progress_flows(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $artist = Artist::first();
        $track = AudioTrack::first();

        $this->assertNotNull($artist);
        $this->assertNotNull($track);

        // Follow artist
        $this->actingAs($user)
            ->postJson('/artists/' . $artist->id . '/follow')
            ->assertStatus(200)
            ->assertJson(['success' => true, 'following' => true]);

        // Create playlist & add track
        $plRes = $this->actingAs($user)->postJson('/playlists', [
            'title' => 'My Morning Bhakti',
            'is_public' => true,
        ]);
        $plRes->assertStatus(200)->assertJson(['success' => true]);
        $playlistId = $plRes->json('playlist.id');

        $this->actingAs($user)
            ->postJson('/playlists/' . $playlistId . '/tracks', ['audio_track_id' => $track->id])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // Toggle favorite & save playback progress
        $this->actingAs($user)
            ->postJson('/web/favorites/toggle', ['favoritable_type' => 'audio_track', 'favoritable_id' => $track->id])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'is_favorite' => true]);

        $this->actingAs($user)
            ->postJson('/web/playback/progress', [
                'media_type' => 'audio',
                'media_id' => $track->id,
                'position_seconds' => 45,
                'total_seconds' => 300,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->actingAs($user)->get('/library')->assertStatus(200)->assertSee('My Morning Bhakti');
    }

    public function test_sanskrit_locale_switch_and_admin_catalog_pages(): void
    {
        $this->get('/locale/sa')->assertRedirect()->assertSessionHas('app_locale', 'sa');

        $admin = User::factory()->create(['role' => 'super_admin']);
        foreach (['/admin/artists', '/admin/albums', '/admin/playlists', '/admin/live-streams', '/admin/home-sections'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }
    }
}
