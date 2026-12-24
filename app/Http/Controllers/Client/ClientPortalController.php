<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\ArtistFollow;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\Episode;
use App\Models\Favorite;
use App\Models\HomeSection;
use App\Models\LiveReminder;
use App\Models\LiveStream;
use App\Models\Plan;
use App\Models\PlaybackHistory;
use App\Models\PlaybackProgress;
use App\Models\Playlist;
use App\Models\PushNotification;
use App\Models\SearchHistory;
use App\Models\Series;
use App\Services\Auth\AccountDeletionService;
use App\Services\Payment\RazorpayService;
use App\Services\Subscription\EntitlementService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

class ClientPortalController extends Controller
{
    public static function mediaUrl(?string $path, string $fallback = 'images/art/aarti-thali.jpg'): string
    {
        $brokenFragments = [
            'photo-1600100397608',
            'photo-1545063914',
            'photo-1561361066',
            'photo-1544717305',
            'photo-1573496359142',
            'photo-1507003211169',
            'photo-1500648767791',
            'photo-1534528741775',
            'photo-1472099645785',
            'photo-1506794778202',
            'photo-1519085360753',
            'photo-1522075469751',
        ];

        $raw = trim((string) $path);
        if ($raw === '' || Str::contains($raw, $brokenFragments)) {
            $raw = $fallback;
        }

        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }

        return asset(ltrim($raw, '/'));
    }

    public static function serializeTrack(AudioTrack $track): array
    {
        $rawThumb = $track->thumbnail ?: $track->album?->thumbnail;
        $fallback = match ($track->deity_slug) {
            'krishna' => 'images/art/krishna-flute.jpg',
            'shiv' => 'images/art/shiv-kailash.jpg',
            'ram', 'hanuman' => 'images/art/ram-ayodhya.jpg',
            default => in_array($track->sub_type, ['mantra', 'stotra'], true)
                ? 'images/art/vedic-meditation.jpg'
                : 'images/art/aarti-thali.jpg',
        };

        $user = Auth::user();
        $isLocked = (bool) $track->is_premium && (! $user || ! app(EntitlementService::class)->canAccessAudio($user, $track));
        $audioUrl = null;
        if (! $isLocked) {
            if ($track->is_premium) {
                $expiry = max(5, (int) (\App\Models\AppSetting::get('stream_expiry_minutes') ?: config('services.stream.expiry_minutes', 30)));
                $audioUrl = app(\App\Services\Security\CryptoService::class)->generateSignedStreamUrl('audio', $track->id, $user?->id, $expiry);
            } else {
                $audioUrl = $track->audio_url;
            }
        }

        return [
            'id' => $track->id,
            'title' => $track->title,
            'slug' => $track->slug,
            'artist' => $track->artist?->name ?: ($track->artist_narrator ?: 'Aasthavani'),
            'artist_slug' => $track->artist?->slug,
            'album' => $track->album?->title,
            'album_slug' => $track->album?->slug,
            'thumbnail' => self::mediaUrl($rawThumb, $fallback),
            'audio_url' => $audioUrl,
            'duration_seconds' => (int) $track->duration_seconds,
            'lyrics' => $track->lyrics,
            'deity_slug' => $track->deity_slug,
            'sub_type' => $track->sub_type,
            'is_premium' => (bool) $track->is_premium,
            'is_locked' => $isLocked,
        ];
    }

    public function home(Request $request)
    {
        $featuredSeries = Series::where('status', 'published')
            ->where('is_featured', true)
            ->with(['category', 'artist'])
            ->latest('published_at')
            ->limit(4)
            ->get();

        if ($featuredSeries->isEmpty()) {
            $featuredSeries = Series::where('status', 'published')->with(['category', 'artist'])->limit(3)->get();
        }

        $featuredAlbums = AudioAlbum::where('status', 'published')
            ->with(['category', 'artist'])
            ->withCount('tracks')
            ->orderByDesc('is_featured')
            ->latest()
            ->limit(8)
            ->get();

        $allTracks = AudioTrack::where('status', 'published')
            ->with(['category', 'album', 'artist'])
            ->orderByDesc('plays_count')
            ->get();

        $trendingBhajans = $allTracks->where('sub_type', 'bhajan')->values();
        if ($trendingBhajans->isEmpty()) {
            $trendingBhajans = $allTracks->take(10)->values();
        }

        $popularAartis = $allTracks->where('sub_type', 'aarti')->values();
        $dailyMantras = $allTracks->whereIn('sub_type', ['mantra', 'stotra', 'chalisa'])->values();
        $morningTracks = $allTracks->filter(fn ($t) => in_array($t->sub_type, ['morning', 'aarti', 'mantra'], true))->take(10)->values();
        $eveningTracks = $allTracks->filter(fn ($t) => in_array($t->sub_type, ['evening', 'aarti', 'meditation'], true))->take(10)->values();
        $mostPlayedWeek = $allTracks->sortByDesc('plays_count')->take(10)->values();
        $newReleases = AudioTrack::where('status', 'published')
            ->with(['category', 'album', 'artist'])
            ->latest()
            ->limit(10)
            ->get();

        $deityShelves = [
            ['slug' => 'krishna', 'title' => 'Krishna Bhajans'],
            ['slug' => 'shiv', 'title' => 'Shiv Bhajans'],
            ['slug' => 'ram', 'title' => 'Ram Bhajans'],
            ['slug' => 'hanuman', 'title' => 'Hanuman Bhajans'],
            ['slug' => 'mataji', 'title' => 'Mataji Bhajans'],
            ['slug' => 'ganesh', 'title' => 'Ganesh Bhajans'],
            ['slug' => 'vishnu', 'title' => 'Vishnu Bhajans'],
            ['slug' => 'sai-baba', 'title' => 'Sai Baba Bhajans'],
            ['slug' => 'jain', 'title' => 'Jain Devotional Music'],
            ['slug' => 'sikh', 'title' => 'Sikh Spiritual Music'],
            ['slug' => 'meditation', 'title' => 'Meditation & Peaceful Music'],
        ];

        foreach ($deityShelves as &$shelf) {
            $shelf['tracks'] = $allTracks->filter(
                fn ($t) => $t->deity_slug === $shelf['slug'] || ($shelf['slug'] === 'meditation' && $t->sub_type === 'meditation')
            )->values();
        }
        unset($shelf);

        $artists = Artist::where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->limit(12)
            ->get();

        $editorialPlaylists = Playlist::where('is_editorial', true)
            ->where('is_public', true)
            ->withCount('tracks')
            ->orderBy('display_order')
            ->limit(8)
            ->get();

        $trendingVideos = Episode::where('status', 'published')
            ->with(['series.category'])
            ->orderByDesc('views_count')
            ->limit(10)
            ->get();

        $liveTemples = LiveStream::where('is_active', true)
            ->orderByDesc('is_live')
            ->orderBy('display_order')
            ->limit(8)
            ->get();

        $categories = Category::where('is_active', true)
            ->withCount(['series', 'audioTracks'])
            ->orderBy('display_order')
            ->get();

        $homeSections = HomeSection::where('is_active', true)->orderBy('display_order')->get();

        $recentlyPlayed = collect();
        if (Auth::check()) {
            $recentIds = PlaybackHistory::where('user_id', Auth::id())
                ->where('media_type', 'audio')
                ->latest()
                ->limit(16)
                ->pluck('media_id')
                ->unique()
                ->take(10);

            if ($recentIds->isNotEmpty()) {
                $byId = AudioTrack::whereIn('id', $recentIds)->with(['album', 'artist', 'category'])->get()->keyBy('id');
                $recentlyPlayed = $recentIds->map(fn ($id) => $byId->get($id))->filter()->values();
            }
        }

        return view('client.home', compact(
            'featuredSeries',
            'featuredAlbums',
            'trendingBhajans',
            'popularAartis',
            'dailyMantras',
            'morningTracks',
            'eveningTracks',
            'mostPlayedWeek',
            'newReleases',
            'deityShelves',
            'artists',
            'editorialPlaylists',
            'trendingVideos',
            'liveTemples',
            'categories',
            'homeSections',
            'recentlyPlayed'
        ));
    }

    public function explore(Request $request)
    {
        $categories = Category::where('is_active', true)
            ->withCount(['series', 'audioTracks'])
            ->orderBy('display_order')
            ->get();

        $deity = $request->query('deity');
        $categoryId = $request->query('category');
        $q = trim((string) $request->query('q', ''));

        $seriesQuery = Series::where('status', 'published')->with(['category', 'artist'])->withCount('episodes');
        $tracksQuery = AudioTrack::where('status', 'published')->with(['category', 'album', 'artist']);

        if ($categoryId) {
            $seriesQuery->where('category_id', $categoryId);
            $tracksQuery->where('category_id', $categoryId);
        }
        if ($deity) {
            $seriesQuery->where('deity_slug', $deity);
            $tracksQuery->where('deity_slug', $deity);
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $seriesQuery->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('description', 'like', $like)->orWhere('artist_narrator', 'like', $like));
            $tracksQuery->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('artist_narrator', 'like', $like));
        }

        $series = $seriesQuery->latest()->paginate(12)->withQueryString();
        $tracks = $tracksQuery->orderByDesc('plays_count')->limit(16)->get();
        $albums = AudioAlbum::where('status', 'published')->with(['artist'])->withCount('tracks')->latest()->limit(8)->get();

        return view('client.explore', compact('categories', 'series', 'tracks', 'albums', 'deity', 'categoryId', 'q'));
    }

    public function collection(Request $request, string $type)
    {
        $map = [
            'bhajans' => ['title' => 'Bhajans', 'subtitle' => 'Soulful devotional bhajans across traditions & deities', 'sub_types' => ['bhajan', 'kirtan', 'morning', 'evening']],
            'aartis' => ['title' => 'Aartis', 'subtitle' => 'Sacred morning & evening temple aartis', 'sub_types' => ['aarti']],
            'mantras' => ['title' => 'Mantras', 'subtitle' => 'Vedic chants, 108 jaap & peaceful meditation mantras', 'sub_types' => ['mantra', 'meditation']],
            'stotras' => ['title' => 'Stotras', 'subtitle' => 'Classical Sanskrit stotrams and sacred hymns', 'sub_types' => ['stotra']],
            'chalisa' => ['title' => 'Chalisa', 'subtitle' => 'Hanuman Chalisa, Ashtak & devotional paths', 'sub_types' => ['chalisa']],
        ];

        abort_unless(isset($map[$type]), 404);
        $meta = $map[$type];
        $deity = $request->query('deity');
        $lang = $request->query('language');

        $query = AudioTrack::where('status', 'published')
            ->with(['album', 'artist', 'category'])
            ->whereIn('sub_type', $meta['sub_types']);

        if ($deity) {
            $query->where('deity_slug', $deity);
        }
        if ($lang) {
            $query->where('language', $lang);
        }

        $tracks = $query->orderByDesc('plays_count')->paginate(24)->withQueryString();
        $albums = AudioAlbum::where('status', 'published')->with('artist')->withCount('tracks')->limit(8)->get();

        return view('client.collection', compact('type', 'meta', 'tracks', 'albums', 'deity', 'lang'));
    }

    public function live()
    {
        $streams = LiveStream::where('is_active', true)
            ->orderByDesc('is_live')
            ->orderBy('display_order')
            ->get();

        $activeLive = $streams->filter(fn ($s) => $s->isCurrentlyLive())->values();
        $scheduled = $streams->reject(fn ($s) => $s->isCurrentlyLive())->values();

        return view('client.live', compact('activeLive', 'scheduled', 'streams'));
    }

    public function remindLiveStream(Request $request, int $id): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please login with OTP first to save live aarti reminders.',
            ], 401);
        }

        $stream = LiveStream::where('is_active', true)->findOrFail($id);

        $reminder = LiveReminder::firstOrCreate(
            ['user_id' => Auth::id(), 'live_stream_id' => $stream->id],
            ['reminded_at' => $stream->next_aarti_at]
        );

        return response()->json([
            'success' => true,
            'reminded' => true,
            'reminder_id' => $reminder->id,
            'message' => "Reminder saved for {$stream->temple_name}",
        ]);
    }

    public function videos(Request $request)
    {
        $subType = $request->query('type');
        $query = Episode::where('status', 'published')->with(['series.category']);

        if ($subType) {
            $query->where('sub_type', $subType);
        }

        $episodes = $query->whereHas('series', fn ($q) => $q->where('status', 'published'))
            ->orderByDesc('views_count')
            ->paginate(16)
            ->withQueryString();
        $seriesList = Series::where('status', 'published')->with(['category', 'artist'])->withCount('episodes')->latest()->get();

        return view('client.videos', compact('episodes', 'seriesList', 'subType'));
    }

    public function seriesDetail(int $id)
    {
        $series = Series::where('status', 'published')->with([
            'category',
            'artist',
            'episodes' => fn ($q) => $q->where('status', 'published')->orderBy('episode_number'),
        ])->findOrFail($id);

        return view('client.series_detail', compact('series'));
    }

    public function watch(int $id)
    {
        $episode = Episode::where('status', 'published')
            ->whereHas('series', fn ($q) => $q->where('status', 'published'))
            ->with(['series.episodes' => fn ($q) => $q->where('status', 'published')->orderBy('episode_number'), 'series.category'])
            ->findOrFail($id);
        $episode->increment('views_count');

        $relatedEpisodes = Episode::where('status', 'published')
            ->whereHas('series', fn ($q) => $q->where('status', 'published'))
            ->where('id', '!=', $episode->id)
            ->with('series')
            ->orderByDesc('views_count')
            ->limit(8)
            ->get();

        $isFavorited = Auth::check() && Favorite::where('user_id', Auth::id())
            ->where('favoritable_type', 'episode')
            ->where('favoritable_id', $episode->id)
            ->exists();

        return view('client.watch', compact('episode', 'relatedEpisodes', 'isFavorited'));
    }

    public function artists()
    {
        $artists = Artist::where('is_active', true)
            ->withCount(['audioTracks', 'audioAlbums', 'followers'])
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->get();

        return view('client.artists', compact('artists'));
    }

    public function artistDetail(string $slug)
    {
        $artist = Artist::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $tracks = $artist->audioTracks()->with(['album', 'category', 'artist'])->get();
        $albums = $artist->audioAlbums()->withCount('tracks')->get();
        $series = $artist->series()->with('category')->withCount('episodes')->get();
        $playlists = Playlist::where('is_editorial', true)->where('is_public', true)->withCount('tracks')->limit(4)->get();

        $isFollowing = Auth::check() && ArtistFollow::where('user_id', Auth::id())->where('artist_id', $artist->id)->exists();

        return view('client.artist_detail', compact('artist', 'tracks', 'albums', 'series', 'playlists', 'isFollowing'));
    }

    public function toggleFollowArtist(int $id): JsonResponse
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Please login with OTP first.'], 401);
        }

        $artist = Artist::findOrFail($id);
        if (! $artist->is_active) {
            return response()->json(['success' => false, 'message' => 'Artist not active.'], 404);
        }
        $existing = ArtistFollow::where('user_id', Auth::id())->where('artist_id', $artist->id)->first();

        if ($existing) {
            $existing->delete();
            $artist->decrement('followers_count');
            return response()->json(['success' => true, 'following' => false, 'followers_count' => max(0, $artist->fresh()->followers_count)]);
        }

        ArtistFollow::create(['user_id' => Auth::id(), 'artist_id' => $artist->id]);
        $artist->increment('followers_count');

        return response()->json(['success' => true, 'following' => true, 'followers_count' => $artist->fresh()->followers_count]);
    }

    public function albums()
    {
        $albums = AudioAlbum::where('status', 'published')
            ->with(['artist', 'category'])
            ->withCount('tracks')
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate(16);

        return view('client.albums', compact('albums'));
    }

    public function albumDetail(string $slug)
    {
        $album = AudioAlbum::where('slug', $slug)
            ->where('status', 'published')
            ->with(['artist', 'category', 'tracks' => fn ($q) => $q->where('status', 'published')->with(['artist', 'album', 'category'])])
            ->firstOrFail();

        $totalDuration = $album->tracks->sum('duration_seconds');
        $isFavorited = Auth::check() && Favorite::where('user_id', Auth::id())
            ->where('favoritable_type', 'audio_album')
            ->where('favoritable_id', $album->id)
            ->exists();

        return view('client.album_detail', compact('album', 'totalDuration', 'isFavorited'));
    }

    public function playlists()
    {
        $editorial = Playlist::where('is_editorial', true)
            ->where('is_public', true)
            ->withCount('tracks')
            ->orderBy('display_order')
            ->get();

        $userPlaylists = Auth::check()
            ? Playlist::where('user_id', Auth::id())->withCount('tracks')->latest()->get()
            : collect();

        return view('client.playlists', compact('editorial', 'userPlaylists'));
    }

    public function playlistDetail(string $slug)
    {
        $playlist = Playlist::where('slug', $slug)
            ->with(['user', 'tracks' => fn ($q) => $q->where('status', 'published')->with(['artist', 'album', 'category'])])
            ->firstOrFail();

        if (! $playlist->is_public && (! Auth::check() || $playlist->user_id !== Auth::id())) {
            abort(403);
        }

        $totalDuration = $playlist->tracks->sum('duration_seconds');
        $canManage = Auth::check() && $playlist->user_id === Auth::id();

        return view('client.playlist_detail', compact('playlist', 'totalDuration', 'canManage'));
    }

    public function storePlaylist(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Login required.'], 401);
        }

        $data = $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'is_public' => 'nullable|boolean',
        ]);

        $playlist = Playlist::create([
            'user_id' => Auth::id(),
            'title' => $data['title'],
            'slug' => Str::slug($data['title']) . '-' . Str::random(5),
            'description' => $data['description'] ?? null,
            'cover_image' => 'images/art/vedic-meditation.jpg',
            'is_public' => $request->boolean('is_public', true),
            'is_editorial' => false,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'playlist' => $playlist]);
        }

        return redirect()->route('client.playlists.show', $playlist->slug)->with('success', 'Playlist created.');
    }

    public function updatePlaylist(Request $request, int $id)
    {
        abort_unless(Auth::check(), 401);
        $playlist = Playlist::where('id', $id)->whereNotNull('user_id')->where('user_id', Auth::id())->firstOrFail();
        $data = $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'is_public' => 'nullable|boolean',
        ]);

        $playlist->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? $playlist->description,
            'is_public' => $request->boolean('is_public', $playlist->is_public),
        ]);

        return back()->with('success', 'Playlist updated.');
    }

    public function deletePlaylist(int $id)
    {
        abort_unless(Auth::check(), 401);
        $playlist = Playlist::where('id', $id)->whereNotNull('user_id')->where('user_id', Auth::id())->firstOrFail();
        $playlist->delete();

        return redirect()->route('client.playlists')->with('success', 'Playlist deleted.');
    }

    public function addTrackToPlaylist(Request $request, int $id): JsonResponse
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Login required.'], 401);
        }

        $playlist = Playlist::where('id', $id)->whereNotNull('user_id')->where('user_id', Auth::id())->firstOrFail();
        $request->validate(['audio_track_id' => 'required|exists:audio_tracks,id']);

        $pos = ($playlist->tracks()->max('playlist_items.position') ?? 0) + 1;
        $playlist->tracks()->syncWithoutDetaching([$request->input('audio_track_id') => ['position' => $pos]]);

        return response()->json(['success' => true, 'message' => 'Added to "' . $playlist->title . '"']);
    }

    public function removeTrackFromPlaylist(int $id, int $trackId)
    {
        abort_unless(Auth::check(), 401);
        $playlist = Playlist::where('id', $id)->whereNotNull('user_id')->where('user_id', Auth::id())->firstOrFail();
        $playlist->tracks()->detach($trackId);

        return back()->with('success', 'Track removed from playlist.');
    }

    public function library()
    {
        $user = Auth::user();
        $playlists = collect();
        $favoriteTracks = collect();
        $favoriteAlbums = collect();
        $followedArtists = collect();
        $continueListening = collect();
        $continueWatching = collect();
        $historyTracks = collect();

        if ($user) {
            $playlists = $user->playlists()->withCount('tracks')->latest()->get();

            $favTrackIds = $user->favorites()->where('favoritable_type', 'audio_track')->pluck('favoritable_id');
            $favoriteTracks = AudioTrack::where('status', 'published')->whereIn('id', $favTrackIds)->with(['artist', 'album', 'category'])->get();

            $favAlbumIds = $user->favorites()->where('favoritable_type', 'audio_album')->pluck('favoritable_id');
            $favoriteAlbums = AudioAlbum::where('status', 'published')->whereIn('id', $favAlbumIds)->with('artist')->withCount('tracks')->get();

            $followedIds = $user->artistFollows()->pluck('artist_id');
            $followedArtists = Artist::where('is_active', true)->whereIn('id', $followedIds)->get();

            $continueListening = $user->playbackProgress()
                ->where('media_type', 'audio')
                ->where('is_completed', false)
                ->with(['audioTrack' => fn ($q) => $q->where('status', 'published')->with(['artist', 'album'])])
                ->latest('updated_at')
                ->limit(10)
                ->get()
                ->pluck('audioTrack')
                ->filter()
                ->values();

            $continueWatching = $user->playbackProgress()
                ->where('media_type', 'episode')
                ->where('is_completed', false)
                ->with(['episode' => fn ($q) => $q->where('status', 'published')->whereHas('series', fn ($s) => $s->where('status', 'published'))->with('series')])
                ->latest('updated_at')
                ->limit(8)
                ->get()
                ->pluck('episode')
                ->filter()
                ->values();

            $recentIds = $user->playbackHistory()->where('media_type', 'audio')->latest()->limit(20)->pluck('media_id')->unique()->take(12);
            if ($recentIds->isNotEmpty()) {
                $byId = AudioTrack::where('status', 'published')->whereIn('id', $recentIds)->with(['artist', 'album'])->get()->keyBy('id');
                $historyTracks = $recentIds->map(fn ($id) => $byId->get($id))->filter()->values();
            }
        }

        $recommendedPlaylists = Playlist::where('is_public', true)
            ->where('is_editorial', true)
            ->withCount('tracks')
            ->orderBy('display_order')
            ->limit(6)
            ->get();

        $suggestedTracks = AudioTrack::with(['artist', 'album', 'category'])
            ->where('status', 'published')
            ->orderByDesc('plays_count')
            ->limit(8)
            ->get();

        $vipPlan = Plan::where('is_active', true)->orderBy('display_order')->first();

        return view('client.library', compact(
            'playlists',
            'favoriteTracks',
            'favoriteAlbums',
            'followedArtists',
            'continueListening',
            'continueWatching',
            'historyTracks',
            'recommendedPlaylists',
            'suggestedTracks',
            'vipPlan'
        ));
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $filter = $request->query('type', 'all');

        $tracks = collect();
        $artists = collect();
        $albums = collect();
        $playlists = collect();
        $series = collect();
        $episodes = collect();
        $temples = collect();

        if ($q !== '') {
            $like = '%' . $q . '%';
            if (Auth::check()) {
                SearchHistory::create(['user_id' => Auth::id(), 'query' => Str::limit($q, 140), 'filters' => ['type' => $filter]]);
            }

            $tracks = AudioTrack::where('status', 'published')
                ->with(['artist', 'album', 'category'])
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('artist_narrator', 'like', $like)->orWhere('deity_slug', 'like', $like)->orWhere('sub_type', 'like', $like))
                ->orderByDesc('plays_count')
                ->limit(24)
                ->get();

            $artists = Artist::where('is_active', true)
                ->where(fn ($sub) => $sub->where('name', 'like', $like)->orWhere('title', 'like', $like)->orWhere('primary_deity', 'like', $like))
                ->limit(12)
                ->get();

            $albums = AudioAlbum::where('status', 'published')
                ->with('artist')
                ->withCount('tracks')
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('artist_narrator', 'like', $like)->orWhere('deity_slug', 'like', $like))
                ->limit(12)
                ->get();

            $playlists = Playlist::where('is_public', true)
                ->withCount('tracks')
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('deity_slug', 'like', $like))
                ->limit(12)
                ->get();

            $series = Series::where('status', 'published')
                ->with(['category', 'artist'])
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('artist_narrator', 'like', $like)->orWhere('deity_slug', 'like', $like))
                ->limit(12)
                ->get();

            $episodes = Episode::where('status', 'published')
                ->whereHas('series', fn ($s) => $s->where('status', 'published'))
                ->with('series')
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('deity_slug', 'like', $like))
                ->limit(12)
                ->get();

            $temples = LiveStream::where('is_active', true)
                ->where(fn ($sub) => $sub->where('temple_name', 'like', $like)->orWhere('location', 'like', $like)->orWhere('title', 'like', $like))
                ->limit(8)
                ->get();
        }

        $recentSearches = Auth::check()
            ? SearchHistory::where('user_id', Auth::id())->latest()->limit(12)->pluck('query')->unique()->take(6)->values()
            : collect();

        $trendingTracks = AudioTrack::where('status', 'published')->with(['artist', 'album'])->orderByDesc('plays_count')->limit(8)->get();

        return view('client.search', compact(
            'q',
            'filter',
            'tracks',
            'artists',
            'albums',
            'playlists',
            'series',
            'episodes',
            'temples',
            'recentSearches',
            'trendingTracks'
        ));
    }

    public function searchSuggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['tracks' => [], 'artists' => [], 'series' => []]);
        }

        $like = '%' . $q . '%';
        $tracks = AudioTrack::where('status', 'published')
            ->with(['artist', 'album'])
            ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('artist_narrator', 'like', $like)->orWhere('deity_slug', 'like', $like))
            ->orderByDesc('plays_count')
            ->limit(5)
            ->get()
            ->map(fn ($t) => self::serializeTrack($t))
            ->values();

        $artists = Artist::where('is_active', true)
            ->where('name', 'like', $like)
            ->limit(4)
            ->get(['id', 'name', 'slug', 'avatar'])
            ->map(function (Artist $a) {
                $a->setAttribute('avatar', self::mediaUrl($a->avatar, 'images/art/artist-male.jpg'));
                return $a;
            });

        $series = Series::where('status', 'published')
            ->where('title', 'like', $like)
            ->limit(4)
            ->get(['id', 'title', 'thumbnail'])
            ->map(function (Series $s) {
                $s->setAttribute('thumbnail', self::mediaUrl($s->thumbnail, 'images/art/ram-ayodhya.jpg'));
                return $s;
            });

        return response()->json([
            'tracks' => $tracks,
            'artists' => $artists,
            'series' => $series,
        ]);
    }

    public function profile(EntitlementService $entitlementService)
    {
        $user = Auth::user();
        $subscription = $user ? $entitlementService->getActiveSubscription($user) : null;
        $notifications = PushNotification::where('status', 'sent')
            ->when($user, fn ($q) => $q->where(fn ($sub) => $sub->where('target_type', 'all')->orWhere(fn ($i) => $i->where('target_type', 'individual')->where('target_user_id', $user->id))))
            ->latest('sent_at')
            ->limit(10)
            ->get();

        return view('client.profile', compact('user', 'subscription', 'notifications'));
    }

    public function exportAccountData()
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'operator' => 'PARTH INFOTECH (Aasthavani)',
            'profile' => $user->only(['id', 'name', 'phone_country_code', 'phone', 'email', 'language_preference', 'country', 'created_at']),
            'subscriptions' => $user->subscriptions()->with('plan:id,name,slug,price,trial_price,billing_interval')->get(),
            'payments' => \App\Models\PaymentTransaction::where('user_id', $user->id)->get(['invoice_number', 'sac_code', 'transaction_reference', 'amount', 'taxable_amount', 'gst_amount', 'cgst_amount', 'sgst_amount', 'currency', 'status', 'gateway', 'paid_at', 'refunded_amount', 'refund_reference', 'created_at']),
            'playlists' => $user->playlists()->get(['id', 'title', 'is_public', 'created_at']),
            'devices' => $user->devices()->get(['device_id', 'device_name', 'device_type', 'last_active_at']),
            'favorites' => $user->favorites()->get(['favoritable_type', 'favoritable_id', 'created_at']),
            'artist_follows' => $user->artistFollows()->with('artist:id,name,slug')->get(['artist_id', 'created_at']),
            'live_reminders' => \App\Models\LiveReminder::where('user_id', $user->id)->with('liveStream:id,temple_name,slug')->get(['live_stream_id', 'reminded_at', 'created_at']),
            'playback_progress' => $user->playbackProgress()->get(['media_type', 'media_id', 'position_seconds', 'total_seconds', 'is_completed', 'updated_at']),
            'playback_history' => $user->playbackHistory()->latest()->limit(100)->get(['media_type', 'media_id', 'created_at']),
            'search_history' => $user->searchHistories()->latest()->limit(100)->get(['query', 'created_at']),
            'support_requests' => \App\Models\SupportRequest::where('user_id', $user->id)->get(['ticket_reference', 'subject', 'status', 'created_at']),
        ];

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="aasthavani-account-data.json"',
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:150|unique:users,email,' . $user->id,
            'language_preference' => 'nullable|in:gu,hi,sa,en',
        ]);

        $user->update([
            'name' => $data['name'] ?? $user->name,
            'email' => $data['email'] ?? $user->email,
            'language_preference' => $data['language_preference'] ?? $user->language_preference,
        ]);

        if (!empty($data['language_preference'])) {
            session(['app_locale' => $data['language_preference']]);
        }

        return back()->with('success', 'Profile preferences updated.');
    }

    public function deleteAccount(Request $request, AccountDeletionService $deletionService)
    {
        $user = Auth::user();
        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('client.profile');
        }

        if (!$request->expectsJson()) {
            $request->validate([
                'confirm_delete' => 'accepted',
            ]);
        }

        try {
            $deletionService->deleteAccount($user);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
            }
            return back()->withErrors(['delete_account' => $e->getMessage()]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Account deleted successfully in accordance with privacy guidelines.',
            ]);
        }

        return redirect()->route('client.home')->with('success', 'Your account has been permanently deleted.');
    }

    public function pricing(EntitlementService $entitlementService)
    {
        $plans = Plan::where('is_active', true)->orderBy('display_order')->get();
        $plan = $plans->first();
        $user = Auth::user();
        $activeSubscription = $user ? $entitlementService->getActiveSubscription($user) : null;
        $eligibleForTrial = $user ? $entitlementService->isEligibleForIntroTrial($user) : true;

        return view('client.pricing', compact('plans', 'plan', 'activeSubscription', 'eligibleForTrial'));
    }

    public function pricingCheckout(Request $request, RazorpayService $razorpayService): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Please login with OTP first.'], 401);
        }

        $validated = $request->validate([
            'plan_id' => 'nullable|integer|exists:plans,id',
            'mode' => 'nullable|in:auto,trial,quarterly,monthly,recurring',
            'terms_accepted' => 'required|accepted',
        ]);

        $plan = ! empty($validated['plan_id'])
            ? Plan::where('is_active', true)->findOrFail($validated['plan_id'])
            : Plan::where('is_active', true)->orderBy('display_order')->firstOrFail();

        try {
            $order = $razorpayService->createOrder($user, $plan, $validated['mode'] ?? 'auto');
            return response()->json(['success' => true, 'data' => $order]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function pricingVerify(Request $request, RazorpayService $razorpayService): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $data = $request->validate([
            'order_id' => 'required|string',
            'payment_id' => 'required|string',
            'signature' => 'required|string',
            'subscription_id' => 'nullable|string',
        ]);

        try {
            $result = $razorpayService->verifyPayment(
                $user,
                $data['order_id'],
                $data['payment_id'],
                $data['signature'],
                $data['subscription_id'] ?? null
            );
            $result['redirect_url'] = route('client.thank_you', [
                'order_id' => $result['transaction_reference'] ?? $data['order_id'],
            ]);
            return response()->json($result);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function pricingCancel(Request $request, EntitlementService $entitlementService, RazorpayService $razorpayService)
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $sub = \App\Models\Subscription::where('user_id', $user->id)
            ->whereIn('status', ['active', 'trial', 'past_due'])
            ->latest('id')
            ->first();

        if (! $sub || ($sub->ends_at && $sub->ends_at->isPast() && $sub->status !== 'past_due')) {
            return back()->with('error', 'No active or renewable VIP subscription found.');
        }

        try {
            $razorpayService->cancelGatewaySubscription($sub);
        } catch (Exception $e) {
            return back()->with('error', 'Could not cancel AutoPay mandate with payment gateway: ' . $e->getMessage());
        }

        $sub->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'auto_renew' => false,
        ]);
        $sub->events()->create([
            'user_id' => $user->id,
            'event_type' => 'cancelled',
            'payload' => ['reason' => 'Cancelled from web profile/pricing'],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Your VIP membership has been cancelled. Auto-renewal is stopped and you retain access until your current period ends.');
    }

    public function saveWebProgress(Request $request, EntitlementService $entitlementService): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['success' => false], 401);
        }

        $data = $request->validate([
            'media_type' => 'required|in:episode,audio',
            'media_id' => 'required|integer',
            'position_seconds' => 'required|integer|min:0',
            'total_seconds' => 'required|integer|min:0',
        ]);

        $user = Auth::user();
        if ($data['media_type'] === 'episode') {
            $item = Episode::where('status', 'published')->findOrFail((int) $data['media_id']);
            if ($item->is_premium && ! $entitlementService->canAccessEpisode($user, $item)) {
                return response()->json(['success' => false, 'message' => 'VIP membership required.'], 403);
            }
        } else {
            $item = AudioTrack::where('status', 'published')->findOrFail((int) $data['media_id']);
            if ($item->is_premium && ! $entitlementService->canAccessAudio($user, $item)) {
                return response()->json(['success' => false, 'message' => 'VIP membership required.'], 403);
            }
        }

        $total = (int) $data['total_seconds'];
        $pos = (int) $data['position_seconds'];
        $completed = $total > 0 && ($pos / $total) >= 0.92;

        PlaybackProgress::updateOrCreate(
            ['user_id' => $user->id, 'media_type' => $data['media_type'], 'media_id' => $data['media_id']],
            ['position_seconds' => $pos, 'total_seconds' => $total, 'is_completed' => $completed]
        );

        PlaybackHistory::create([
            'user_id' => $user->id,
            'media_type' => $data['media_type'],
            'media_id' => $data['media_id'],
            'device_info' => $request->userAgent(),
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['success' => true]);
    }

    public function toggleWebFavorite(Request $request): JsonResponse
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Login required'], 401);
        }

        $data = $request->validate([
            'favoritable_type' => 'required|in:series,episode,audio_track,audio_album',
            'favoritable_id' => 'required|integer',
        ]);

        $existing = Favorite::where('user_id', Auth::id())
            ->where('favoritable_type', $data['favoritable_type'])
            ->where('favoritable_id', $data['favoritable_id'])
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json(['success' => true, 'is_favorite' => false]);
        }

        Favorite::create([
            'user_id' => Auth::id(),
            'favoritable_type' => $data['favoritable_type'],
            'favoritable_id' => $data['favoritable_id'],
        ]);

        return response()->json(['success' => true, 'is_favorite' => true]);
    }
}
