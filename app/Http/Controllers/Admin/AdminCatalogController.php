<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Artist;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\LiveAartiSchedule;
use App\Models\LiveStream;
use App\Models\Playlist;
use App\Models\Ringtone;
use App\Models\RingtoneCategory;
use App\Models\Wallpaper;
use App\Models\WallpaperCategory;
use Database\Seeders\WallpaperRingtoneSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCatalogController extends Controller
{
    public function artists()
    {
        $artists = Artist::withCount(['audioTracks', 'audioAlbums', 'series'])->orderBy('display_order')->get();
        return view('admin.artists', compact('artists'));
    }

    public function storeArtist(Request $request)
    {
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $request->validate([
            'name' => 'required|string|max:150',
            'title' => 'nullable|string|max:150',
            'bio' => 'nullable|string|max:2000',
            'avatar' => $imgRule,
            'cover_image' => $imgRule,
            'primary_deity' => 'nullable|string|max:60',
            'language' => 'nullable|string|max:10',
        ]);

        $artist = Artist::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name) ?: ('artist-' . Str::random(6)),
            'title' => $request->title,
            'bio' => $request->bio,
            'avatar' => $request->avatar ?: 'images/art/artist-male.jpg',
            'cover_image' => $request->cover_image,
            'primary_deity' => $request->primary_deity,
            'language' => $request->input('language', 'hi'),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => true,
            'display_order' => (Artist::max('display_order') ?? 0) + 1,
        ]);

        AdminAuditLog::record('create_artist', 'artists', $artist->id);
        return back()->with('success', 'Artist created successfully.');
    }

    public function updateArtist(Request $request, int $id)
    {
        $artist = Artist::findOrFail($id);
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $request->validate([
            'name' => 'required|string|max:150',
            'title' => 'nullable|string|max:150',
            'bio' => 'nullable|string|max:2000',
            'avatar' => $imgRule,
            'primary_deity' => 'nullable|string|max:60',
            'language' => 'nullable|string|max:10',
        ]);

        $artist->update([
            'name' => $request->name,
            'title' => $request->title,
            'bio' => $request->bio,
            'avatar' => $request->avatar ?: $artist->avatar,
            'primary_deity' => $request->primary_deity,
            'language' => $request->input('language', $artist->language),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('update_artist', 'artists', $id);
        return back()->with('success', 'Artist updated successfully.');
    }

    public function deleteArtist(int $id)
    {
        Artist::findOrFail($id)->delete();
        AdminAuditLog::record('delete_artist', 'artists', $id);
        return back()->with('success', 'Artist deleted.');
    }

    public function albums()
    {
        $albums = AudioAlbum::with(['artist', 'category', 'tracks:id,album_id,title'])->withCount('tracks')->latest()->get();
        $artists = Artist::orderBy('name')->get();
        $categories = Category::orderBy('display_order')->get();
        $tracks = AudioTrack::where('status', 'published')->orderBy('title')->get();
        return view('admin.albums', compact('albums', 'artists', 'categories', 'tracks'));
    }

    public function storeAlbum(Request $request)
    {
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $request->validate([
            'title' => 'required|string|max:200',
            'thumbnail' => $imgRule,
            'banner' => $imgRule,
            'category_id' => 'nullable|exists:categories,id',
            'artist_id' => 'nullable|exists:artists,id',
            'track_ids' => 'nullable|array',
            'track_ids.*' => 'integer|exists:audio_tracks,id',
        ]);

        $artist = $request->artist_id ? Artist::find($request->artist_id) : null;
        $album = AudioAlbum::create([
            'title' => $request->title,
            'slug' => (Str::slug($request->title) ?: 'album') . '-' . Str::random(4),
            'description' => $request->description,
            'thumbnail' => $request->thumbnail ?: 'images/art/krishna-flute.jpg',
            'banner' => $request->banner,
            'artist_id' => $artist?->id,
            'artist_narrator' => $artist?->name ?: $request->artist_narrator,
            'category_id' => $request->category_id,
            'deity_slug' => $request->deity_slug,
            'language' => $request->input('language', 'hi'),
            'release_year' => $request->release_year,
            'is_premium' => $request->boolean('is_premium'),
            'is_featured' => $request->boolean('is_featured'),
            'status' => 'published',
        ]);

        if (is_array($request->track_ids) && count($request->track_ids) > 0) {
            AudioTrack::whereIn('id', array_map('intval', $request->track_ids))->update(['album_id' => $album->id]);
        }

        AdminAuditLog::record('create_album', 'audio_albums', $album->id);
        return back()->with('success', 'Album created successfully.');
    }

    public function updateAlbum(Request $request, int $id)
    {
        $album = AudioAlbum::findOrFail($id);
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $request->validate([
            'title' => 'required|string|max:200',
            'thumbnail' => $imgRule,
            'banner' => $imgRule,
            'category_id' => 'nullable|exists:categories,id',
            'artist_id' => 'nullable|exists:artists,id',
            'track_ids' => 'nullable|array',
            'track_ids.*' => 'integer|exists:audio_tracks,id',
        ]);

        $artist = $request->artist_id ? Artist::find($request->artist_id) : null;
        $album->update([
            'title' => $request->title,
            'description' => $request->description,
            'thumbnail' => $request->filled('thumbnail') ? $request->thumbnail : $album->thumbnail,
            'artist_id' => $artist?->id,
            'artist_narrator' => $artist?->name ?: $album->artist_narrator,
            'category_id' => $request->category_id,
            'deity_slug' => $request->deity_slug,
            'release_year' => $request->release_year,
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $selectedIds = array_map('intval', $request->input('track_ids', []));
        AudioTrack::where('album_id', $album->id)
            ->when(count($selectedIds) > 0, fn ($q) => $q->whereNotIn('id', $selectedIds))
            ->update(['album_id' => null]);

        if (count($selectedIds) > 0) {
            AudioTrack::whereIn('id', $selectedIds)->update(['album_id' => $album->id]);
        }

        AdminAuditLog::record('update_album', 'audio_albums', $album->id);
        return back()->with('success', 'Album and audio tracks updated.');
    }

    public function deleteAlbum(int $id)
    {
        AudioAlbum::findOrFail($id)->delete();
        AdminAuditLog::record('delete_album', 'audio_albums', $id);
        return back()->with('success', 'Album deleted.');
    }

    public function playlists()
    {
        $playlists = Playlist::with(['tracks:id,title'])->withCount('tracks')->orderBy('display_order')->get();
        $tracks = AudioTrack::where('status', 'published')->orderBy('title')->get();
        return view('admin.playlists', compact('playlists', 'tracks'));
    }

    public function storePlaylist(Request $request)
    {
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $request->validate([
            'title' => 'required|string|max:150',
            'cover_image' => $imgRule,
            'track_ids' => 'nullable|array',
            'track_ids.*' => 'integer|exists:audio_tracks,id',
        ]);

        $playlist = Playlist::create([
            'title' => $request->title,
            'slug' => (Str::slug($request->title) ?: 'playlist') . '-' . Str::random(4),
            'description' => $request->description,
            'cover_image' => $request->cover_image ?: 'images/art/vedic-meditation.jpg',
            'deity_slug' => $request->deity_slug,
            'mood_tag' => $request->mood_tag,
            'is_public' => true,
            'is_editorial' => true,
            'is_featured' => $request->boolean('is_featured'),
            'display_order' => (Playlist::max('display_order') ?? 0) + 1,
        ]);

        if (is_array($request->track_ids)) {
            $sync = [];
            foreach ($request->track_ids as $idx => $tid) {
                $sync[(int) $tid] = ['position' => $idx + 1];
            }
            $playlist->tracks()->sync($sync);
        }

        AdminAuditLog::record('create_playlist', 'playlists', $playlist->id);
        return back()->with('success', 'Editorial playlist created.');
    }

    public function updatePlaylist(Request $request, int $id)
    {
        $playlist = Playlist::findOrFail($id);
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $request->validate([
            'title' => 'required|string|max:150',
            'cover_image' => $imgRule,
            'track_ids' => 'nullable|array',
            'track_ids.*' => 'integer|exists:audio_tracks,id',
        ]);

        $playlist->update([
            'title' => $request->title,
            'description' => $request->description,
            'cover_image' => $request->filled('cover_image') ? $request->cover_image : $playlist->cover_image,
            'deity_slug' => $request->deity_slug,
            'mood_tag' => $request->mood_tag,
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $sync = [];
        if (is_array($request->track_ids)) {
            foreach ($request->track_ids as $idx => $tid) {
                $sync[(int) $tid] = ['position' => $idx + 1];
            }
        }
        $playlist->tracks()->sync($sync);

        AdminAuditLog::record('update_playlist', 'playlists', $playlist->id);
        return back()->with('success', 'Playlist and songs updated.');
    }

    public function deletePlaylist(int $id)
    {
        Playlist::findOrFail($id)->delete();
        AdminAuditLog::record('delete_playlist', 'playlists', $id);
        return back()->with('success', 'Playlist deleted.');
    }

    public function liveStreams()
    {
        $streams = LiveStream::with('schedules')->withCount('schedules')->orderBy('display_order')->orderBy('id')->get();
        return view('admin.live_streams', compact('streams'));
    }

    public function showLiveStream(int $id)
    {
        $stream = LiveStream::with('schedules')->findOrFail($id);
        return view('admin.live_stream_show', compact('stream'));
    }

    public function storeLiveStream(Request $request)
    {
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $request->validate([
            'temple_name' => 'required|string|max:200',
            'title' => 'required|string|max:200',
            'location' => 'nullable|string|max:150',
            'deity_slug' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:1000',
            'thumbnail' => $imgRule,
            'aarti_time' => 'nullable|string|max:255',
            'schedule_label' => 'nullable|string|max:255',
            'next_aarti_at' => 'nullable|date',
            'stream_url' => 'nullable|url:http,https|max:500',
            'sub_title' => 'nullable|string|max:150',
            'sub_schedule_mode' => 'nullable|in:daily,one_time',
            'sub_scheduled_date' => 'nullable|date',
            'sub_start_time' => 'nullable|date_format:H:i',
            'sub_end_time' => 'nullable|date_format:H:i',
        ]);

        $streamUrl = $request->input('stream_url');
        $isLive = $request->boolean('is_live') && filled($streamUrl);

        $stream = LiveStream::create([
            'temple_name' => $request->temple_name,
            'slug' => (Str::slug($request->temple_name) ?: 'temple') . '-' . Str::random(4),
            'title' => $request->title,
            'location' => $request->location,
            'deity_slug' => $request->deity_slug,
            'description' => $request->description,
            'thumbnail' => $request->thumbnail ?: 'images/art/ram-ayodhya.jpg',
            'stream_url' => $streamUrl,
            'stream_type' => $this->resolveStreamType($streamUrl),
            'aarti_time' => $request->aarti_time,
            'schedule_label' => $request->schedule_label,
            'next_aarti_at' => $request->next_aarti_at,
            'is_live' => $isLive,
            'is_active' => true,
            'display_order' => (LiveStream::max('display_order') ?? 0) + 1,
        ]);

        if ($request->filled('sub_start_time') && $request->filled('sub_end_time')) {
            $mode = $request->input('sub_schedule_mode', 'daily');
            LiveAartiSchedule::create([
                'live_stream_id' => $stream->id,
                'title' => $request->input('sub_title') ?: $request->title,
                'schedule_mode' => $mode,
                'scheduled_date' => $mode === 'one_time' ? $request->input('sub_scheduled_date') : null,
                'start_time' => $request->input('sub_start_time'),
                'end_time' => $request->input('sub_end_time'),
                'stream_url' => null,
                'thumbnail' => null,
                'is_live_override' => false,
                'is_active' => true,
                'display_order' => 1,
            ]);
        }

        AdminAuditLog::record('create_live_stream', 'live_streams', $stream->id);
        return redirect()->route('admin.live_streams.show', $stream->id)->with('success', 'Temple created! Add or manage more Sub-Aartis below.');
    }

    public function updateLiveStream(Request $request, int $id)
    {
        $stream = LiveStream::findOrFail($id);
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $request->validate([
            'temple_name' => 'required|string|max:200',
            'title' => 'required|string|max:200',
            'location' => 'nullable|string|max:150',
            'thumbnail' => $imgRule,
            'aarti_time' => 'nullable|string|max:255',
            'schedule_label' => 'nullable|string|max:255',
            'stream_url' => 'nullable|url:http,https|max:500',
        ]);

        $streamUrl = $request->input('stream_url');
        $isLive = $request->boolean('is_live') && filled($streamUrl);

        $stream->update([
            'temple_name' => $request->temple_name,
            'title' => $request->title,
            'location' => $request->location,
            'thumbnail' => $request->filled('thumbnail') ? $request->thumbnail : $stream->thumbnail,
            'aarti_time' => $request->aarti_time,
            'schedule_label' => $request->schedule_label,
            'stream_url' => $streamUrl,
            'stream_type' => $this->resolveStreamType($streamUrl),
            'is_live' => $isLive,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('update_live_stream', 'live_streams', $id);
        return back()->with('success', 'Live stream updated.');
    }

    private function resolveStreamType(?string $url): string
    {
        if (! $url) {
            return 'scheduled';
        }
        $lower = strtolower($url);
        if (str_contains($lower, 'youtube.com') || str_contains($lower, 'youtu.be') || str_contains($lower, 'youtube-nocookie.com')) {
            return 'youtube';
        }
        if (str_contains($lower, '.m3u8')) {
            return 'hls';
        }
        return 'mp4';
    }

    public function deleteLiveStream(int $id)
    {
        LiveStream::findOrFail($id)->delete();
        AdminAuditLog::record('delete_live_stream', 'live_streams', $id);
        return redirect()->route('admin.live_streams')->with('success', 'Temple schedule deleted.');
    }

    public function storeLiveAartiSchedule(Request $request, int $id)
    {
        $stream = LiveStream::findOrFail($id);
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'schedule_mode' => 'required|in:daily,one_time',
            'scheduled_date' => 'nullable|required_if:schedule_mode,one_time|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'stream_url' => 'nullable|url:http,https|max:500',
            'thumbnail' => $imgRule,
            'display_order' => 'nullable|integer|min:0',
        ]);

        $schedule = LiveAartiSchedule::create([
            'live_stream_id' => $stream->id,
            'title' => $validated['title'],
            'schedule_mode' => $validated['schedule_mode'],
            'scheduled_date' => $validated['schedule_mode'] === 'one_time' ? $validated['scheduled_date'] : null,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'stream_url' => $validated['stream_url'] ?? null,
            'thumbnail' => $validated['thumbnail'] ?? null,
            'is_live_override' => $request->boolean('is_live_override'),
            'is_active' => $request->boolean('is_active', true),
            'display_order' => (int) ($validated['display_order'] ?? (LiveAartiSchedule::where('live_stream_id', $stream->id)->max('display_order') ?? 0) + 1),
        ]);

        AdminAuditLog::record('create_live_aarti_schedule', 'live_aarti_schedules', $schedule->id);
        return redirect()->route('admin.live_streams.show', $stream->id)->with('success', 'Sub-Aarti schedule added.');
    }

    public function updateLiveAartiSchedule(Request $request, int $scheduleId)
    {
        $schedule = LiveAartiSchedule::findOrFail($scheduleId);
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'schedule_mode' => 'required|in:daily,one_time',
            'scheduled_date' => 'nullable|required_if:schedule_mode,one_time|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'stream_url' => 'nullable|url:http,https|max:500',
            'thumbnail' => $imgRule,
            'display_order' => 'nullable|integer|min:0',
        ]);

        $schedule->update([
            'title' => $validated['title'],
            'schedule_mode' => $validated['schedule_mode'],
            'scheduled_date' => $validated['schedule_mode'] === 'one_time' ? $validated['scheduled_date'] : null,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'stream_url' => $validated['stream_url'] ?? null,
            'thumbnail' => $request->filled('thumbnail') ? $validated['thumbnail'] : $schedule->thumbnail,
            'is_live_override' => $request->boolean('is_live_override'),
            'is_active' => $request->boolean('is_active', true),
            'display_order' => (int) ($validated['display_order'] ?? $schedule->display_order),
        ]);

        AdminAuditLog::record('update_live_aarti_schedule', 'live_aarti_schedules', $schedule->id);
        return redirect()->route('admin.live_streams.show', $schedule->live_stream_id)->with('success', 'Sub-Aarti schedule updated.');
    }

    public function deleteLiveAartiSchedule(int $scheduleId)
    {
        $schedule = LiveAartiSchedule::findOrFail($scheduleId);
        $templeId = $schedule->live_stream_id;
        $schedule->delete();
        AdminAuditLog::record('delete_live_aarti_schedule', 'live_aarti_schedules', $scheduleId);
        return redirect()->route('admin.live_streams.show', $templeId)->with('success', 'Sub-Aarti schedule deleted.');
    }

    // ==================== WALLPAPERS MANAGEMENT ====================

    public function wallpapers(Request $request)
    {
        $categories = WallpaperCategory::withCount('wallpapers')->orderBy('sort_order')->orderBy('id')->get();
        $wallpapers = Wallpaper::with('category')->orderBy('sort_order')->latest('id')->paginate(20)->withQueryString();

        return view('admin.wallpapers', compact('wallpapers', 'categories'));
    }

    public function showWallpaperCategory(int $id)
    {
        $category = WallpaperCategory::findOrFail($id);
        $wallpapers = Wallpaper::where('category_id', $category->id)
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        return view('admin.wallpaper_category_show', compact('category', 'wallpapers'));
    }

    public function storeWallpaperCategory(Request $request)
    {
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'name_en' => 'required|string|max:120',
            'name_hi' => 'nullable|string|max:120',
            'name_gu' => 'nullable|string|max:120',
            'slug' => 'nullable|string|max:80|unique:wallpaper_categories,slug',
            'icon_url' => $imgRule,
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name_en']);
        if (WallpaperCategory::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        $category = WallpaperCategory::create([
            'slug' => $slug,
            'name_en' => $validated['name_en'],
            'name_hi' => $validated['name_hi'] ?? null,
            'name_gu' => $validated['name_gu'] ?? null,
            'icon_url' => $validated['icon_url'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? (WallpaperCategory::max('sort_order') ?? 0) + 1),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('create_wallpaper_category', 'wallpaper_categories', $category->id);
        return redirect()->route('admin.wallpapers.categories.show', $category->id)
            ->with('success', "Category \"{$category->name_en}\" created. You can now bulk upload wallpapers inside it.");
    }

    public function updateWallpaperCategory(Request $request, int $id)
    {
        $category = WallpaperCategory::findOrFail($id);
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'name_en' => 'required|string|max:120',
            'name_hi' => 'nullable|string|max:120',
            'name_gu' => 'nullable|string|max:120',
            'icon_url' => $imgRule,
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $category->update([
            'name_en' => $validated['name_en'],
            'name_hi' => $validated['name_hi'] ?? null,
            'name_gu' => $validated['name_gu'] ?? null,
            'icon_url' => $validated['icon_url'] ?: $category->icon_url,
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('update_wallpaper_category', 'wallpaper_categories', $id);
        return back()->with('success', 'Wallpaper category updated.');
    }

    public function deleteWallpaperCategory(int $id)
    {
        $category = WallpaperCategory::findOrFail($id);
        $category->delete();
        AdminAuditLog::record('delete_wallpaper_category', 'wallpaper_categories', $id);
        return redirect()->route('admin.wallpapers')->with('success', 'Wallpaper category deleted.');
    }

    public function bulkUploadWallpapers(Request $request, int $id)
    {
        $category = WallpaperCategory::findOrFail($id);

        $request->validate([
            'files' => 'required|array|min:1|max:30',
            'files.*' => 'file|max:512000',
            'title_prefix' => 'nullable|string|max:100',
        ]);

        $imageExts = ['jpg', 'jpeg', 'jfif', 'png', 'webp', 'gif'];
        $videoExts = ['mp4', 'webm', 'mov', 'm4v'];
        $allowedExts = array_merge($imageExts, $videoExts);
        $mimeByExt = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'jfif' => 'image/jpeg', 'png' => 'image/png',
            'webp' => 'image/webp', 'gif' => 'image/gif',
            'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime', 'm4v' => 'video/x-m4v',
        ];

        $isSpecial = $request->boolean('is_todays_special');
        $isPremium = $request->boolean('is_premium');
        $prefix = trim((string) $request->input('title_prefix', ''));
        $nextOrder = (int) (Wallpaper::where('category_id', $category->id)->max('sort_order') ?? 0);
        $added = 0;

        foreach ($request->file('files', []) as $uploaded) {
            if (! $uploaded || ! $uploaded->isValid()) {
                continue;
            }

            $originalName = $uploaded->getClientOriginalName();
            $ext = strtolower($uploaded->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION));
            if (! in_array($ext, $allowedExts, true)) {
                continue;
            }

            $isVideo = in_array($ext, $videoExts, true);
            $kind = $isVideo ? 'video' : 'image';
            $folder = $isVideo ? 'media/videos' : 'media/images';
            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
            $storedName = (Str::slug($baseName) ?: 'wallpaper') . '-' . Str::lower(Str::random(6)) . '.' . $ext;
            $path = $folder . '/' . $storedName;

            $stream = fopen($uploaded->getRealPath(), 'rb');
            \Illuminate\Support\Facades\Storage::disk('public')->put($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            $publicRel = 'storage/' . $path;
            $title = $prefix !== ''
                ? ($prefix . ' ' . ($added + 1))
                : ucwords(str_replace(['-', '_'], ' ', $baseName));

            \App\Models\MediaAsset::create([
                'file_name' => $originalName,
                'storage_disk' => 'public',
                'file_path' => $path,
                'mime_type' => $mimeByExt[$ext] ?? ($isVideo ? 'video/mp4' : 'image/jpeg'),
                'file_size' => (int) $uploaded->getSize(),
                'access_type' => 'public',
                'metadata' => [
                    'title' => $title,
                    'media_kind' => $kind,
                    'tags' => 'wallpaper,' . $category->slug,
                    'uploaded_by' => auth()->id(),
                ],
            ]);

            $nextOrder++;
            Wallpaper::create([
                'category_id' => $category->id,
                'title_en' => Str::limit($title, 175, ''),
                'media_type' => $kind,
                'thumbnail_url' => $isVideo ? ($category->icon_url ?: 'images/art/shiv-kailash.jpg') : $publicRel,
                'full_image_url' => $isVideo ? null : $publicRel,
                'video_url' => $isVideo ? $publicRel : null,
                'duration_seconds' => $isVideo ? 12 : null,
                'is_todays_special' => $isSpecial,
                'is_premium' => $isPremium,
                'sort_order' => $nextOrder,
                'is_active' => true,
            ]);

            $added++;
        }

        AdminAuditLog::record('bulk_upload_wallpapers', 'wallpaper_categories', $category->id, ['added' => $added]);

        return redirect()
            ->route('admin.wallpapers.categories.show', $category->id)
            ->with('success', "{$added} wallpaper(s) uploaded into \"{$category->name_en}\" successfully.");
    }

    public function storeWallpaper(Request $request)
    {
        $mediaRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'category_id' => 'required|exists:wallpaper_categories,id',
            'title_en' => 'required|string|max:180',
            'title_hi' => 'nullable|string|max:180',
            'title_gu' => 'nullable|string|max:180',
            'media_type' => 'required|in:image,video',
            'thumbnail_url' => ['required', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'full_image_url' => $mediaRule,
            'video_url' => $mediaRule,
            'duration_seconds' => 'nullable|integer|min:1|max:600',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $wallpaper = Wallpaper::create([
            'category_id' => (int) $validated['category_id'],
            'title_en' => $validated['title_en'],
            'title_hi' => $validated['title_hi'] ?? null,
            'title_gu' => $validated['title_gu'] ?? null,
            'media_type' => $validated['media_type'],
            'thumbnail_url' => $validated['thumbnail_url'],
            'full_image_url' => $validated['media_type'] === 'image' ? ($validated['full_image_url'] ?: $validated['thumbnail_url']) : null,
            'video_url' => $validated['media_type'] === 'video' ? ($validated['video_url'] ?? null) : null,
            'duration_seconds' => $validated['media_type'] === 'video' ? ($validated['duration_seconds'] ?? 10) : null,
            'is_todays_special' => $request->boolean('is_todays_special'),
            'is_premium' => $request->boolean('is_premium'),
            'sort_order' => (int) ($validated['sort_order'] ?? (Wallpaper::max('sort_order') ?? 0) + 1),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('create_wallpaper', 'wallpapers', $wallpaper->id);
        return back()->with('success', 'Wallpaper added successfully.');
    }

    public function updateWallpaper(Request $request, int $id)
    {
        $wallpaper = Wallpaper::findOrFail($id);
        $mediaRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'category_id' => 'required|exists:wallpaper_categories,id',
            'title_en' => 'required|string|max:180',
            'title_hi' => 'nullable|string|max:180',
            'title_gu' => 'nullable|string|max:180',
            'media_type' => 'required|in:image,video',
            'thumbnail_url' => ['required', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'full_image_url' => $mediaRule,
            'video_url' => $mediaRule,
            'duration_seconds' => 'nullable|integer|min:1|max:600',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $wallpaper->update([
            'category_id' => (int) $validated['category_id'],
            'title_en' => $validated['title_en'],
            'title_hi' => $validated['title_hi'] ?? null,
            'title_gu' => $validated['title_gu'] ?? null,
            'media_type' => $validated['media_type'],
            'thumbnail_url' => $validated['thumbnail_url'],
            'full_image_url' => $validated['media_type'] === 'image' ? ($validated['full_image_url'] ?: $validated['thumbnail_url']) : null,
            'video_url' => $validated['media_type'] === 'video' ? ($validated['video_url'] ?? null) : null,
            'duration_seconds' => $validated['media_type'] === 'video' ? ($validated['duration_seconds'] ?? 10) : null,
            'is_todays_special' => $request->boolean('is_todays_special'),
            'is_premium' => $request->boolean('is_premium'),
            'sort_order' => (int) ($validated['sort_order'] ?? $wallpaper->sort_order),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('update_wallpaper', 'wallpapers', $id);
        return back()->with('success', 'Wallpaper updated successfully.');
    }

    public function deleteWallpaper(int $id)
    {
        Wallpaper::findOrFail($id)->delete();
        AdminAuditLog::record('delete_wallpaper', 'wallpapers', $id);
        return back()->with('success', 'Wallpaper deleted.');
    }

    // ==================== RINGTONES MANAGEMENT ====================

    public function ringtones(Request $request)
    {
        $categories = RingtoneCategory::withCount('ringtones')->orderBy('sort_order')->orderBy('id')->get();
        $ringtones = Ringtone::with('category')->orderBy('sort_order')->latest('id')->paginate(20)->withQueryString();

        return view('admin.ringtones', compact('ringtones', 'categories'));
    }

    public function showRingtoneCategory(int $id)
    {
        $category = RingtoneCategory::findOrFail($id);
        $ringtones = Ringtone::where('category_id', $category->id)
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        return view('admin.ringtone_category_show', compact('category', 'ringtones'));
    }

    public function storeRingtoneCategory(Request $request)
    {
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'name_en' => 'required|string|max:120',
            'name_hi' => 'nullable|string|max:120',
            'name_gu' => 'nullable|string|max:120',
            'slug' => 'nullable|string|max:120',
            'thumbnail_url' => $imgRule,
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $slug = Str::slug($validated['slug'] ?: $validated['name_en']) ?: ('ringtone-' . Str::lower(Str::random(4)));
        if (RingtoneCategory::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        $category = RingtoneCategory::create([
            'slug' => $slug,
            'name_en' => $validated['name_en'],
            'name_hi' => $validated['name_hi'] ?? null,
            'name_gu' => $validated['name_gu'] ?? null,
            'thumbnail_url' => $validated['thumbnail_url'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? (RingtoneCategory::max('sort_order') ?? 0) + 1),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('create_ringtone_category', 'ringtone_categories', $category->id);
        return redirect()->route('admin.ringtones.categories.show', $category->id)->with('success', 'Ringtone category created! Now upload ringtones below.');
    }

    public function updateRingtoneCategory(Request $request, int $id)
    {
        $category = RingtoneCategory::findOrFail($id);
        $imgRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'name_en' => 'required|string|max:120',
            'name_hi' => 'nullable|string|max:120',
            'name_gu' => 'nullable|string|max:120',
            'thumbnail_url' => $imgRule,
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $category->update([
            'name_en' => $validated['name_en'],
            'name_hi' => $validated['name_hi'] ?? null,
            'name_gu' => $validated['name_gu'] ?? null,
            'thumbnail_url' => $validated['thumbnail_url'] ?: $category->thumbnail_url,
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('update_ringtone_category', 'ringtone_categories', $id);
        return back()->with('success', 'Ringtone category updated.');
    }

    public function deleteRingtoneCategory(int $id)
    {
        $category = RingtoneCategory::findOrFail($id);
        $category->delete();
        AdminAuditLog::record('delete_ringtone_category', 'ringtone_categories', $id);
        return redirect()->route('admin.ringtones')->with('success', 'Ringtone category deleted.');
    }

    public function bulkUploadRingtones(Request $request, int $id)
    {
        $category = RingtoneCategory::findOrFail($id);

        $request->validate([
            'files' => 'required|array|min:1|max:30',
            'files.*' => 'file|max:102400',
            'tone_type' => 'required|in:ringtone,message_tone',
            'title_prefix' => 'nullable|string|max:100',
            'duration_seconds' => 'nullable|integer|min:1|max:300',
        ]);

        $allowedExts = ['mp3', 'm4a', 'wav', 'ogg', 'aac'];
        $mimeByExt = [
            'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'wav' => 'audio/wav',
            'ogg' => 'audio/ogg', 'aac' => 'audio/aac',
        ];

        $toneType = $request->input('tone_type', 'ringtone');
        $isPopular = $request->boolean('is_popular');
        $isPremium = $request->boolean('is_premium');
        $duration = (int) ($request->input('duration_seconds') ?: ($toneType === 'message_tone' ? 6 : 20));
        $prefix = trim((string) $request->input('title_prefix', ''));
        $nextOrder = (int) (Ringtone::where('category_id', $category->id)->max('sort_order') ?? 0);
        $added = 0;

        foreach ($request->file('files', []) as $uploaded) {
            if (! $uploaded || ! $uploaded->isValid()) {
                continue;
            }

            $originalName = $uploaded->getClientOriginalName();
            $ext = strtolower($uploaded->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION));
            if (! in_array($ext, $allowedExts, true)) {
                continue;
            }

            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
            $storedName = (Str::slug($baseName) ?: 'ringtone') . '-' . Str::lower(Str::random(6)) . '.' . $ext;
            $path = 'media/audio/' . $storedName;

            $stream = fopen($uploaded->getRealPath(), 'rb');
            \Illuminate\Support\Facades\Storage::disk('public')->put($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            $publicRel = 'storage/' . $path;
            $title = $prefix !== ''
                ? ($prefix . ' ' . ($added + 1))
                : ucwords(str_replace(['-', '_'], ' ', $baseName));

            \App\Models\MediaAsset::create([
                'file_name' => $originalName,
                'storage_disk' => 'public',
                'file_path' => $path,
                'mime_type' => $mimeByExt[$ext] ?? 'audio/mpeg',
                'file_size' => (int) $uploaded->getSize(),
                'access_type' => 'public',
                'metadata' => [
                    'title' => $title,
                    'media_kind' => 'audio',
                    'tags' => 'ringtone,' . $category->slug,
                    'uploaded_by' => auth()->id(),
                ],
            ]);

            $nextOrder++;
            Ringtone::create([
                'category_id' => $category->id,
                'tone_type' => $toneType,
                'title_en' => Str::limit($title, 175, ''),
                'thumbnail_url' => $category->thumbnail_url ?: 'images/art/aarti-thali.jpg',
                'audio_url' => $publicRel,
                'duration_seconds' => $duration,
                'is_popular' => $isPopular,
                'is_premium' => $isPremium,
                'sort_order' => $nextOrder,
                'is_active' => true,
            ]);

            $added++;
        }

        AdminAuditLog::record('bulk_upload_ringtones', 'ringtone_categories', $category->id, ['added' => $added]);

        return redirect()
            ->route('admin.ringtones.categories.show', $category->id)
            ->with('success', "{$added} tone(s) uploaded into \"{$category->name_en}\" successfully.");
    }

    public function storeRingtone(Request $request)
    {
        $mediaRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|audio|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'category_id' => 'required|exists:ringtone_categories,id',
            'tone_type' => 'required|in:ringtone,message_tone',
            'title_en' => 'required|string|max:180',
            'title_hi' => 'nullable|string|max:180',
            'title_gu' => 'nullable|string|max:180',
            'thumbnail_url' => $mediaRule,
            'audio_url' => ['required', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(audio|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'duration_seconds' => 'nullable|integer|min:1|max:300',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $ringtone = Ringtone::create([
            'category_id' => (int) $validated['category_id'],
            'tone_type' => $validated['tone_type'],
            'title_en' => $validated['title_en'],
            'title_hi' => $validated['title_hi'] ?? null,
            'title_gu' => $validated['title_gu'] ?? null,
            'thumbnail_url' => $validated['thumbnail_url'] ?: 'images/art/aarti-thali.jpg',
            'audio_url' => $validated['audio_url'],
            'duration_seconds' => (int) ($validated['duration_seconds'] ?? 15),
            'is_popular' => $request->boolean('is_popular'),
            'is_premium' => $request->boolean('is_premium'),
            'sort_order' => (int) ($validated['sort_order'] ?? (Ringtone::max('sort_order') ?? 0) + 1),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('create_ringtone', 'ringtones', $ringtone->id);
        return back()->with('success', 'Ringtone added successfully.');
    }

    public function updateRingtone(Request $request, int $id)
    {
        $ringtone = Ringtone::findOrFail($id);
        $mediaRule = ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|audio|uploads|storage)\/)/i', 'not_regex:/\.\./'];

        $validated = $request->validate([
            'category_id' => 'required|exists:ringtone_categories,id',
            'tone_type' => 'required|in:ringtone,message_tone',
            'title_en' => 'required|string|max:180',
            'title_hi' => 'nullable|string|max:180',
            'title_gu' => 'nullable|string|max:180',
            'thumbnail_url' => $mediaRule,
            'audio_url' => ['required', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(audio|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'duration_seconds' => 'nullable|integer|min:1|max:300',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $ringtone->update([
            'category_id' => (int) $validated['category_id'],
            'tone_type' => $validated['tone_type'],
            'title_en' => $validated['title_en'],
            'title_hi' => $validated['title_hi'] ?? null,
            'title_gu' => $validated['title_gu'] ?? null,
            'thumbnail_url' => $validated['thumbnail_url'] ?: $ringtone->thumbnail_url,
            'audio_url' => $validated['audio_url'],
            'duration_seconds' => (int) ($validated['duration_seconds'] ?? $ringtone->duration_seconds),
            'is_popular' => $request->boolean('is_popular'),
            'is_premium' => $request->boolean('is_premium'),
            'sort_order' => (int) ($validated['sort_order'] ?? $ringtone->sort_order),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('update_ringtone', 'ringtones', $id);
        return back()->with('success', 'Ringtone updated successfully.');
    }

    public function deleteRingtone(int $id)
    {
        Ringtone::findOrFail($id)->delete();
        AdminAuditLog::record('delete_ringtone', 'ringtones', $id);
        return back()->with('success', 'Ringtone deleted.');
    }
}
