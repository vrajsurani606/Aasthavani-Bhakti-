<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MobileEngagementApisTest extends TestCase
{
    use DatabaseTransactions;

    public function test_panchang_endpoints_return_localized_structured_data(): void
    {
        $res = $this->getJson('/api/v1/panchang?date=2026-12-14&lat=23.0225&lng=72.5714&tz=Asia/Kolkata&lang=en');
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.date', '2026-12-14')
            ->assertJsonStructure([
                'success',
                'data' => [
                    'date',
                    'display_date',
                    'day_summary' => ['tithi_title', 'tithi_end_text', 'vaar', 'maas', 'paksha', 'rashi', 'yog', 'yog_note', 'karan', 'karan_note'],
                    'sun_moon' => ['sunrise', 'sunset', 'moonrise', 'moonset', 'next_purnima', 'next_amavasya'],
                    'detailed_panchang' => [
                        'tithi' => ['name', 'type', 'deity', 'number', 'start_time', 'end_time', 'next_tithi', 'special'],
                        'nakshatra' => ['name', 'lord', 'number', 'pada', 'deity', 'start_time', 'end_time', 'next_nakshatra', 'lucky_direction', 'special', 'summary'],
                        'yog' => ['name', 'number', 'start_time', 'end_time'],
                    ],
                    'muhurat' => [
                        'karan_special',
                        'weekday',
                        'disha_shool',
                        'shubh_kaal' => ['abhijit_muhurat'],
                        'ashubh_kaal' => ['rahukaal', 'gulik_kaal', 'yamagandam'],
                    ],
                ],
            ]);

        $this->getJson('/api/v1/panchang?date=2026-12-14&lang=gu')
            ->assertStatus(200)
            ->assertJsonPath('data.day_summary.vaar', 'સોમવાર');

        $this->getJson('/api/v1/panchang/today?lang=hi')
            ->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['date', 'tithi', 'nakshatra', 'sunrise', 'sunset', 'abhijit_muhurat', 'rahukaal'],
            ]);
    }

    public function test_explore_topics_deities_wallpapers_and_ringtones_apis(): void
    {
        $this->seed(\Database\Seeders\WallpaperRingtoneSeeder::class);
        $this->getJson('/api/v1/explore?lang=en')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'search_hints',
                    'featured_banners',
                    'deities',
                    'scriptures',
                    'wisdom_topics',
                    'trending_videos',
                    'bhakti_albums',
                ],
            ]);

        $this->getJson('/api/v1/explore/topics/hanuman?lang=hi')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.topic.slug', 'hanuman')
            ->assertJsonStructure(['success', 'data' => ['topic' => ['slug', 'name'], 'items']]);

        $this->getJson('/api/v1/deities?lang=gu')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['slug' => 'krishna', 'name' => 'શ્રી કૃષ્ણ']);

        $this->getJson('/api/v1/wallpapers/categories?lang=hi')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['slug' => 'shiv', 'name' => 'शिव जी']);

        $this->getJson('/api/v1/wallpapers?category=krishna&media_type=image&lang=gu')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonPath('data.items.0.category_slug', 'krishna')
            ->assertJsonPath('data.items.0.media_type', 'image');

        $this->getJson('/api/v1/ringtones/categories?lang=gu')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['slug' => 'hanuman', 'name' => 'હનુમાનજી']);

        $this->getJson('/api/v1/ringtones?tone_type=ringtone&category=hanuman&lang=en')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonPath('data.items.0.category_slug', 'hanuman')
            ->assertJsonPath('data.items.0.tone_type', 'ringtone');

        $this->getJson('/api/v1/ringtones/name-templates?lang=hi')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'data' => [['id', 'title', 'bg_audio_url', 'prompt_template']]]);

        $homeFeedResp = $this->getJson('/api/v1/home/feed?category=all&lang=en&page=1&per_page=10')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'current_page',
                    'last_page',
                    'items' => [['id', 'series_id', 'title', 'content_type', 'category_slug', 'category_name', 'thumbnail', 'media_url', 'duration_seconds', 'episodes_count', 'is_new', 'is_premium', 'is_bookmarked']],
                ],
            ]);
        // Default home/feed must NOT dump loose video episodes alongside their parent series
        $feedTypes = collect($homeFeedResp->json('data.items'))->pluck('content_type')->all();
        $this->assertNotContains('video', $feedTypes);

        // Explicit type=episode & series_id returns episodes for that series
        $testSeries = \App\Models\Series::where('status', 'published')->with('category')->first();
        if ($testSeries) {
            $firstEp = \App\Models\Episode::where('series_id', $testSeries->id)->where('status', 'published')->first();
            if ($firstEp) {
                $this->getJson('/api/v1/home/feed?type=episode&series_id=' . $testSeries->id)
                    ->assertStatus(200)
                    ->assertJsonPath('data.items.0.content_type', 'video')
                    ->assertJsonPath('data.items.0.series_id', $testSeries->id);
            }

            if ($testSeries->category) {
                $this->getJson('/api/v1/series?category=' . $testSeries->category->slug)
                    ->assertStatus(200)
                    ->assertJsonFragment(['id' => $testSeries->id]);
            }
        }

        // Admin Wallpapers (Category-first + Bulk Upload), Ringtones & Filtered Episodes CRUD
        $contentMgr = User::factory()->create(['role' => 'content_manager', 'is_active' => true]);
        if ($testSeries) {
            $this->actingAs($contentMgr)->get('/admin/series?category_id=' . $testSeries->category_id)->assertStatus(200)->assertSee($testSeries->title);
            $this->actingAs($contentMgr)->get('/admin/episodes?series_id=' . $testSeries->id)->assertStatus(200);
        }
        $this->actingAs($contentMgr)->get('/admin/wallpapers')->assertStatus(200)->assertSee('Add Category');
        $this->actingAs($contentMgr)->get('/admin/ringtones')->assertStatus(200)->assertSee('Add Category');

        // Create a dynamic God-wise Ringtone Category + Bulk Upload
        $this->actingAs($contentMgr)->post('/admin/ringtones/categories', [
            'name_en' => 'Radha Krishna',
            'name_hi' => 'राधा कृष्ण',
            'name_gu' => 'રાધા કૃષ્ણ',
            'slug' => 'radha-krishna',
            'thumbnail_url' => '/images/art/krishna-flute.jpg',
            'is_active' => 1,
        ])->assertRedirect();

        $rcCat = \App\Models\RingtoneCategory::where('slug', 'radha-krishna')->firstOrFail();
        $this->actingAs($contentMgr)->get('/admin/ringtones/categories/' . $rcCat->id)
            ->assertStatus(200)
            ->assertSee('Radha Krishna');

        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($contentMgr)->post('/admin/ringtones/categories/' . $rcCat->id . '/bulk', [
            'files' => [
                \Illuminate\Http\UploadedFile::fake()->create('bansuri_tone.mp3', 120, 'audio/mpeg'),
            ],
            'tone_type' => 'ringtone',
            'duration_seconds' => 25,
        ])->assertRedirect('/admin/ringtones/categories/' . $rcCat->id);

        $this->getJson('/api/v1/ringtones?category=radha-krishna')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.items');

        // Create a Wallpaper Category with Main Cover Image
        $this->actingAs($contentMgr)->post('/admin/wallpapers/categories', [
            'name_en' => 'Ganesh Special',
            'name_hi' => 'गणेश विशेष',
            'name_gu' => 'ગણેશ વિશેષ',
            'slug' => 'ganesh-special',
            'icon_url' => '/images/art/ganesh-cover.jpg',
            'sort_order' => 1,
            'is_active' => 1,
        ])->assertRedirect();

        $createdCat = \App\Models\WallpaperCategory::where('slug', 'ganesh-special')->firstOrFail();
        $this->actingAs($contentMgr)->get('/admin/wallpapers/categories/' . $createdCat->id)
            ->assertStatus(200)
            ->assertSee('Bulk Upload');

        // Bulk upload 2 images into that category
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($contentMgr)->post('/admin/wallpapers/categories/' . $createdCat->id . '/bulk', [
            'files' => [
                \Illuminate\Http\UploadedFile::fake()->image('ganesh_one.jpg', 400, 600),
                \Illuminate\Http\UploadedFile::fake()->image('ganesh_two.png', 400, 600),
            ],
            'title_prefix' => 'Ganesh',
            'is_todays_special' => 1,
        ])->assertRedirect('/admin/wallpapers/categories/' . $createdCat->id);

        $this->getJson('/api/v1/wallpapers?category=ganesh-special&media_type=image')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.items');

        $wpCat = \App\Models\WallpaperCategory::where('slug', 'shiv')->firstOrFail();
        $this->actingAs($contentMgr)->post('/admin/wallpapers', [
            'category_id' => $wpCat->id,
            'title_en' => 'Bal Shiv Ji Live',
            'media_type' => 'video',
            'thumbnail_url' => '/images/art/shiv-kailash.jpg',
            'video_url' => 'https://cdn.example.com/shiv_live.mp4',
            'duration_seconds' => 12,
            'is_active' => 1,
        ])->assertRedirect();

        $this->getJson('/api/v1/wallpapers?category=shiv&media_type=video')
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Bal Shiv Ji Live', 'media_type' => 'video']);

        // Dedicated Artists List & Detail APIs
        $artist = \App\Models\Artist::firstOrCreate(
            ['slug' => 'anup-jalota-test'],
            ['name' => 'Anup Jalota', 'title' => 'Bhajan Samrat', 'is_active' => true, 'display_order' => 1]
        );
        $this->getJson('/api/v1/artists')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['slug' => $artist->slug, 'name' => $artist->name]);
        $this->getJson('/api/v1/artists/' . $artist->id)
            ->assertStatus(200)
            ->assertJsonPath('data.artist.id', $artist->id);
        $this->getJson('/api/v1/artists/' . $artist->slug)
            ->assertStatus(200)
            ->assertJsonPath('data.artist.slug', $artist->slug);
        $this->getJson('/api/v1/audio?artist_id=' . $artist->id)
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Episode media_type (video vs audio separation inside Series)
        if ($testSeries) {
            $this->actingAs($contentMgr)->post('/admin/episodes', [
                'series_id' => $testSeries->id,
                'media_type' => 'audio',
                'episode_number' => 99,
                'title' => 'Audio Katha Episode 99',
                'duration_seconds' => 300,
                'video_url' => 'https://cdn.example.com/katha_99.mp3',
            ])->assertRedirect();

            $this->actingAs($contentMgr)->get('/admin/episodes?media_type=audio')
                ->assertStatus(200)
                ->assertSee('Audio Katha Episode 99');

            $this->getJson('/api/v1/series/' . $testSeries->id . '?media_type=audio')
                ->assertStatus(200)
                ->assertJsonPath('data.audio_episodes.0.title', 'Audio Katha Episode 99')
                ->assertJsonPath('data.audio_episodes.0.media_type', 'audio');
        }

        // Playlists API (List + Single Detail with Tracks)
        $plTrack = \App\Models\AudioTrack::create([
            'title' => 'Ekadantaya Vakratundaya Test',
            'slug' => 'ekadantaya-test-' . rand(100, 999),
            'audio_url' => 'https://cdn.example.com/ekadantaya.mp3',
            'duration_seconds' => 420,
            'artist_narrator' => 'Suresh Wadkar',
            'is_premium' => false,
            'status' => 'published',
        ]);
        $pl = \App\Models\Playlist::create([
            'title' => 'Morning Bhakti & Aarti Test',
            'slug' => 'morning-bhakti-test-' . rand(100, 999),
            'description' => 'Peaceful morning aartis',
            'is_public' => true,
            'is_editorial' => true,
            'is_featured' => true,
        ]);
        $pl->tracks()->attach($plTrack->id, ['position' => 1]);

        $this->getJson('/api/v1/playlists?lang=en&page=1')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['id' => $pl->id, 'title' => 'Morning Bhakti & Aarti Test', 'tracks_count' => 1, 'total_duration_seconds' => 420]);

        $this->getJson('/api/v1/playlists/' . $pl->id . '?lang=en')
            ->assertStatus(200)
            ->assertJsonPath('data.playlist.id', $pl->id)
            ->assertJsonPath('data.tracks.0.id', $plTrack->id);

        // Deity-wise Content API (Option A + Option B deity_slug filters)
        $this->getJson('/api/v1/deities/krishna?lang=en')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.deity.slug', 'krishna')
            ->assertJsonStructure(['success', 'data' => ['deity', 'series', 'episodes', 'audio', 'wallpapers']]);

        $this->getJson('/api/v1/audio?deity_slug=krishna&lang=en')->assertStatus(200)->assertJsonPath('success', true);
        $this->getJson('/api/v1/series?deity_slug=krishna&lang=en')->assertStatus(200)->assertJsonPath('success', true);
        $this->getJson('/api/v1/wallpapers?deity_slug=krishna&lang=en')->assertStatus(200)->assertJsonPath('success', true);

        // Live Aarti / Live Streams APIs
        $live = \App\Models\LiveStream::create([
            'temple_name' => 'Somnath Mahadev',
            'slug' => 'somnath-live-test',
            'title' => 'Sandhya Aarti Live',
            'location' => 'Prabhas Patan, Gujarat',
            'stream_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_live' => true,
            'is_active' => true,
            'display_order' => 1,
        ]);

        $this->getJson('/api/v1/live-aarti')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'temple_name' => 'Somnath Mahadev',
                'youtube_embed_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0',
            ]);

        $this->getJson('/api/v1/live-aarti/' . $live->id)
            ->assertStatus(200)
            ->assertJsonPath('data.id', $live->id);

        $this->actingAs($contentMgr, 'sanctum')
            ->postJson('/api/v1/live-aarti/' . $live->id . '/remind')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Bhajan & Audio Trending Toggle + /api/v1/audio/trending API
        $trendTrack = \App\Models\AudioTrack::create([
            'title' => 'Shiv Tandav Trending Bhajan',
            'slug' => 'shiv-tandav-trending-' . uniqid(),
            'audio_url' => 'https://cdn.example.com/shiv-tandav.mp3',
            'thumbnail' => '/images/art/shiv-kailash.jpg',
            'duration_seconds' => 240,
            'is_premium' => false,
            'is_trending' => false,
            'status' => 'published',
        ]);

        // Initially not trending
        $this->getJson('/api/v1/audio/trending')
            ->assertStatus(200)
            ->assertJsonMissing(['title' => 'Shiv Tandav Trending Bhajan']);

        // Series Trending Toggle + /api/v1/series/trending API (no pagination)
        $trendSeries = \App\Models\Series::create([
            'title' => 'Ramcharitmanas Trending Series',
            'slug' => 'ramcharitmanas-trending-' . uniqid(),
            'category_id' => $testSeries?->category_id ?? 1,
            'thumbnail' => '/images/art/ram-ayodhya.jpg',
            'is_premium' => false,
            'is_trending' => false,
            'status' => 'published',
        ]);

        $this->getJson('/api/v1/series/trending')
            ->assertStatus(200)
            ->assertJsonMissing(['title' => 'Ramcharitmanas Trending Series']);

        $this->actingAs($contentMgr)
            ->post('/admin/series/' . $trendSeries->id . '/toggle-trending')
            ->assertRedirect();

        $this->getJson('/api/v1/series/trending')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['title' => 'Ramcharitmanas Trending Series', 'is_trending' => true]);

        $this->actingAs($contentMgr)
            ->post('/admin/series/' . $trendSeries->id . '/toggle-trending')
            ->assertRedirect();

        $this->getJson('/api/v1/series/trending')
            ->assertStatus(200)
            ->assertJsonMissing(['title' => 'Ramcharitmanas Trending Series']);

        // Enable trending via Admin toggle button
        $this->actingAs($contentMgr)
            ->post('/admin/audio/' . $trendTrack->id . '/toggle-trending')
            ->assertRedirect();

        $this->getJson('/api/v1/audio/trending')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['title' => 'Shiv Tandav Trending Bhajan', 'is_trending' => true]);

        // Disable trending again
        $this->actingAs($contentMgr)
            ->post('/admin/audio/' . $trendTrack->id . '/toggle-trending')
            ->assertRedirect();

        $this->getJson('/api/v1/audio/trending')
            ->assertStatus(200)
            ->assertJsonMissing(['title' => 'Shiv Tandav Trending Bhajan']);

        // Series Trending Toggle + /api/v1/series/trending API (no pagination)
        $trendSeries = \App\Models\Series::create([
            'title' => 'Ramcharitmanas Trending Series',
            'slug' => 'ramcharitmanas-trending-' . uniqid(),
            'category_id' => $testSeries?->category_id ?? 1,
            'thumbnail' => '/images/art/ram-ayodhya.jpg',
            'is_premium' => false,
            'is_trending' => false,
            'status' => 'published',
        ]);

        $this->getJson('/api/v1/series/trending')
            ->assertStatus(200)
            ->assertJsonMissing(['title' => 'Ramcharitmanas Trending Series']);

        $this->actingAs($contentMgr)
            ->post('/admin/series/' . $trendSeries->id . '/toggle-trending')
            ->assertRedirect();

        $this->getJson('/api/v1/series/trending')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['title' => 'Ramcharitmanas Trending Series', 'is_trending' => true]);

        $this->actingAs($contentMgr)
            ->post('/admin/series/' . $trendSeries->id . '/toggle-trending')
            ->assertRedirect();

        $this->getJson('/api/v1/series/trending')
            ->assertStatus(200)
            ->assertJsonMissing(['title' => 'Ramcharitmanas Trending Series']);

        // Temple -> Sub-Aarti Date & Time auto-live scheduling
        $dwarka = \App\Models\LiveStream::create([
            'temple_name' => 'Shree Dwarkadhish Temple',
            'slug' => 'dwarkadhish-test',
            'title' => 'Daily Darshan',
            'location' => 'Dwarka, Gujarat',
            'stream_url' => 'https://www.youtube.com/watch?v=JPu-6PfSJHM',
            'is_live' => false,
            'is_active' => true,
            'display_order' => 2,
        ]);

        $nowIst = now()->timezone('Asia/Kolkata');
        $startActive = $nowIst->copy()->subMinutes(10)->format('H:i');
        $endActive = $nowIst->copy()->addMinutes(20)->format('H:i');

        $this->actingAs($contentMgr)->get('/admin/live-streams/' . $dwarka->id)
            ->assertStatus(200)
            ->assertSee('Shree Dwarkadhish Temple');

        $this->actingAs($contentMgr)->post('/admin/live-streams/' . $dwarka->id . '/schedules', [
            'title' => 'Mangla Aarti',
            'schedule_mode' => 'one_time',
            'scheduled_date' => $nowIst->format('Y-m-d'),
            'start_time' => $startActive,
            'end_time' => $endActive,
            'is_active' => 1,
        ])->assertRedirect('/admin/live-streams/' . $dwarka->id);

        $this->getJson('/api/v1/live-aarti/' . $dwarka->id)
            ->assertStatus(200)
            ->assertJsonPath('data.is_live', true)
            ->assertJsonPath('data.sub_aartis_count', 1)
            ->assertJsonPath('data.current_aarti.title', 'Mangla Aarti')
            ->assertJsonPath('data.current_aarti.is_live', true);

        // Yesterday's scheduled Aarti must automatically appear as Past Aarti
        $this->actingAs($contentMgr)->post('/admin/live-streams/' . $dwarka->id . '/schedules', [
            'title' => 'Yesterday Sandhya Aarti',
            'schedule_mode' => 'one_time',
            'scheduled_date' => $nowIst->copy()->subDay()->format('Y-m-d'),
            'start_time' => '19:00',
            'end_time' => '19:45',
            'is_active' => 1,
        ])->assertRedirect('/admin/live-streams/' . $dwarka->id);

        $this->getJson('/api/v1/live-aarti/' . $dwarka->id)
            ->assertStatus(200)
            ->assertJsonPath('data.past_aartis.0.title', 'Yesterday Sandhya Aarti')
            ->assertJsonPath('data.past_aartis.0.is_past', true)
            ->assertJsonPath('data.past_aartis.0.status_label', 'Past');

        // Deleting all wallpaper categories must NOT auto-reseed the 12 default categories
        foreach (\App\Models\WallpaperCategory::all() as $cat) {
            $this->actingAs($contentMgr)->delete('/admin/wallpapers/categories/' . $cat->id)->assertRedirect();
        }
        $this->actingAs($contentMgr)->get('/admin/wallpapers')->assertStatus(200);
        $this->getJson('/api/v1/wallpapers/categories')->assertStatus(200)->assertJsonCount(0, 'data');
        $this->assertSame(0, \App\Models\WallpaperCategory::count());
    }

    public function test_profile_favorite_deity_referral_gift_and_feedback_apis(): void
    {
        Plan::firstOrCreate(
            ['slug' => 'quarterly-vip-gift-test'],
            [
                'name' => 'Quarterly VIP',
                'price' => 699,
                'trial_price' => 5,
                'trial_days' => 1,
                'duration_days' => 90,
                'max_devices' => 4,
                'has_video_access' => true,
                'has_audio_access' => true,
                'is_active' => true,
            ]
        );

        $referrer = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $redeemer = User::factory()->create(['role' => 'user', 'is_active' => true]);

        // Profile favorite_deity sync
        $this->actingAs($redeemer, 'sanctum')
            ->putJson('/api/v1/profile', ['favorite_deity' => 'krishna,hanuman'])
            ->assertStatus(200)
            ->assertJsonPath('data.favorite_deity', 'krishna,hanuman');

        $this->actingAs($redeemer, 'sanctum')
            ->getJson('/api/v1/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.favorite_deity', 'krishna,hanuman');

        // Referrer gets 6-char referral code
        $codeRes = $this->actingAs($referrer, 'sanctum')->getJson('/api/v1/referral/code');
        $codeRes->assertStatus(200)->assertJsonPath('success', true);
        $code = $codeRes->json('data.referral_code');
        $this->assertSame(6, strlen($code));

        // Self-redeem blocked
        $this->actingAs($referrer, 'sanctum')
            ->postJson('/api/v1/referral/redeem', ['code' => $code])
            ->assertStatus(422);

        // Redeemer redeems code -> both get 7 VIP days
        $this->actingAs($redeemer, 'sanctum')
            ->postJson('/api/v1/referral/redeem', ['code' => $code])
            ->assertStatus(200)
            ->assertJsonPath('data.bonus_days', 7)
            ->assertJsonPath('data.has_active_subscription', true);

        $this->assertTrue($redeemer->fresh()->isVip());
        $this->assertTrue($referrer->fresh()->isVip());

        // Duplicate redeem blocked
        $this->actingAs($redeemer, 'sanctum')
            ->postJson('/api/v1/referral/redeem', ['code' => $code])
            ->assertStatus(409);

        // Invites list shows redeemer
        $this->actingAs($referrer, 'sanctum')
            ->getJson('/api/v1/referral/invites')
            ->assertStatus(200)
            ->assertJsonPath('data.total_invites', 1)
            ->assertJsonPath('data.total_bonus_days_earned', 7);

        // Feedback / App Rating
        $this->actingAs($redeemer, 'sanctum')
            ->postJson('/api/v1/feedback', [
                'rating' => 3,
                'category' => 'audio_quality',
                'message' => 'Please add more morning aartis',
                'platform' => 'android',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.rating', 3);

        $this->postJson('/api/v1/app-rating', ['rating' => 5, 'message' => 'Great app!'])
            ->assertStatus(201);
    }
}
