<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Artist;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\HomeSection;
use App\Models\LiveStream;
use App\Models\Playlist;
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
        $request->validate([
            'name' => 'required|string|max:150',
            'title' => 'nullable|string|max:150',
            'avatar' => 'nullable|string|max:500',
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
        $request->validate(['name' => 'required|string|max:150']);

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
        $albums = AudioAlbum::with(['artist', 'category'])->withCount('tracks')->latest()->get();
        $artists = Artist::orderBy('name')->get();
        $categories = Category::orderBy('display_order')->get();
        return view('admin.albums', compact('albums', 'artists', 'categories'));
    }

    public function storeAlbum(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'category_id' => 'nullable|exists:categories,id',
            'artist_id' => 'nullable|exists:artists,id',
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

        AdminAuditLog::record('create_album', 'audio_albums', $album->id);
        return back()->with('success', 'Album created successfully.');
    }

    public function deleteAlbum(int $id)
    {
        AudioAlbum::findOrFail($id)->delete();
        AdminAuditLog::record('delete_album', 'audio_albums', $id);
        return back()->with('success', 'Album deleted.');
    }

    public function playlists()
    {
        $playlists = Playlist::withCount('tracks')->orderBy('display_order')->get();
        $tracks = AudioTrack::where('status', 'published')->orderBy('title')->get();
        return view('admin.playlists', compact('playlists', 'tracks'));
    }

    public function storePlaylist(Request $request)
    {
        $request->validate(['title' => 'required|string|max:150']);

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

    public function deletePlaylist(int $id)
    {
        Playlist::findOrFail($id)->delete();
        AdminAuditLog::record('delete_playlist', 'playlists', $id);
        return back()->with('success', 'Playlist deleted.');
    }

    public function liveStreams()
    {
        $streams = LiveStream::orderBy('display_order')->get();
        return view('admin.live_streams', compact('streams'));
    }

    public function storeLiveStream(Request $request)
    {
        $request->validate([
            'temple_name' => 'required|string|max:200',
            'title' => 'required|string|max:200',
            'stream_url' => 'nullable|url|max:500',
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
            'stream_type' => $streamUrl ? (str_contains($streamUrl, '.m3u8') ? 'hls' : 'mp4') : 'scheduled',
            'aarti_time' => $request->aarti_time,
            'schedule_label' => $request->schedule_label,
            'next_aarti_at' => $request->next_aarti_at,
            'is_live' => $isLive,
            'is_active' => true,
            'display_order' => (LiveStream::max('display_order') ?? 0) + 1,
        ]);

        AdminAuditLog::record('create_live_stream', 'live_streams', $stream->id);
        return back()->with('success', 'Temple stream/schedule saved.');
    }

    public function updateLiveStream(Request $request, int $id)
    {
        $stream = LiveStream::findOrFail($id);
        $request->validate([
            'temple_name' => 'required|string|max:200',
            'title' => 'required|string|max:200',
            'stream_url' => 'nullable|url|max:500',
        ]);

        $streamUrl = $request->input('stream_url');
        $isLive = $request->boolean('is_live') && filled($streamUrl);

        $stream->update([
            'temple_name' => $request->temple_name,
            'title' => $request->title,
            'location' => $request->location,
            'aarti_time' => $request->aarti_time,
            'schedule_label' => $request->schedule_label,
            'stream_url' => $streamUrl,
            'stream_type' => $streamUrl ? (str_contains($streamUrl, '.m3u8') ? 'hls' : 'mp4') : 'scheduled',
            'is_live' => $isLive,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAuditLog::record('update_live_stream', 'live_streams', $id);
        return back()->with('success', 'Live stream updated.');
    }

    public function deleteLiveStream(int $id)
    {
        LiveStream::findOrFail($id)->delete();
        AdminAuditLog::record('delete_live_stream', 'live_streams', $id);
        return back()->with('success', 'Temple schedule deleted.');
    }

    public function homeSections()
    {
        $sections = HomeSection::orderBy('display_order')->get();
        return view('admin.home_sections', compact('sections'));
    }

    public function updateHomeSection(Request $request, int $id)
    {
        $section = HomeSection::findOrFail($id);
        $section->update([
            'title' => $request->input('title', $section->title),
            'subtitle' => $request->input('subtitle'),
            'display_order' => (int) $request->input('display_order', $section->display_order),
            'is_active' => $request->boolean('is_active'),
        ]);

        AdminAuditLog::record('update_home_section', 'home_sections', $id);
        return back()->with('success', 'Homepage section updated.');
    }
}
