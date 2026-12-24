<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Client\ClientPortalController;
use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Episode;
use App\Models\LiveStream;
use App\Models\Series;
use App\Models\SupportedLanguage;
use App\Models\User;
use App\Services\Security\CryptoService;
use App\Services\Subscription\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function __construct(
        protected EntitlementService $entitlementService,
        protected ?CryptoService $cryptoService = null
    ) {
        $this->cryptoService = $this->cryptoService ?? app(CryptoService::class);
    }

    protected function sanitizeEpisode(Episode $ep, ?User $user): Episode
    {
        $locked = (bool) $ep->is_premium && ! $this->entitlementService->canAccessEpisode($user, $ep);
        $ep->setAttribute('is_locked', $locked);
        if ($locked) {
            $ep->setAttribute('video_url', null);
        } elseif ($ep->is_premium) {
            $ep->setAttribute('video_url', $this->cryptoService->generateSignedStreamUrl('episode', $ep->id, $user?->id, 30));
        } elseif ($ep->video_url) {
            $ep->setAttribute('video_url', ClientPortalController::mediaUrl($ep->video_url));
        }
        if ($ep->thumbnail) {
            $ep->setAttribute('thumbnail', ClientPortalController::mediaUrl($ep->thumbnail, 'images/art/ram-ayodhya.jpg'));
        }
        return $ep;
    }

    protected function sanitizeAudioTrack(AudioTrack $track, ?User $user): AudioTrack
    {
        $locked = (bool) $track->is_premium && ! $this->entitlementService->canAccessAudio($user, $track);
        $track->setAttribute('is_locked', $locked);
        if ($locked) {
            $track->setAttribute('audio_url', null);
        } elseif ($track->is_premium) {
            $track->setAttribute('audio_url', $this->cryptoService->generateSignedStreamUrl('audio', $track->id, $user?->id, 30));
        } elseif ($track->audio_url) {
            $track->setAttribute('audio_url', ClientPortalController::mediaUrl($track->audio_url));
        }
        if ($track->thumbnail) {
            $track->setAttribute('thumbnail', ClientPortalController::mediaUrl($track->thumbnail, 'images/art/aarti-thali.jpg'));
        }
        return $track;
    }
    /**
     * Get Dynamic Home Dashboard
     */
    public function home(Request $request): JsonResponse
    {
        $lang = $request->query('lang', 'hi');
        $user = $request->user('sanctum');

        $featuredSeries = Series::where('is_featured', true)
            ->where('status', 'published')
            ->with(['category'])
            ->limit(5)
            ->get();

        $trendingVideos = Episode::where('status', 'published')
            ->whereHas('series', fn ($q) => $q->where('status', 'published'))
            ->with(['series.category'])
            ->orderByDesc('views_count')
            ->limit(10)
            ->get();

        $popularAudio = AudioTrack::where('status', 'published')
            ->with(['category', 'album'])
            ->orderByDesc('plays_count')
            ->limit(10)
            ->get();

        $categories = Category::where('is_active', true)
            ->orderBy('display_order')
            ->limit(12)
            ->get()
            ->each(function (Category $cat) {
                $cat->setAttribute('thumbnail', ClientPortalController::mediaUrl($cat->thumbnail, 'images/art/aarti-thali.jpg'));
            });

        $plans = \App\Models\Plan::where('is_active', true)->orderBy('display_order')->get();

        $liveStreams = LiveStream::where('is_active', true)
            ->orderByDesc('is_live')
            ->orderBy('display_order')
            ->limit(12)
            ->get();

        $darshanGallery = $liveStreams->map(fn (LiveStream $stream) => [
            'id' => $stream->id,
            'slug' => $stream->slug,
            'temple' => $stream->temple_name,
            'location' => $stream->location,
            'darshan' => $stream->title,
            'schedule_label' => $stream->schedule_label,
            'aarti_time' => $stream->aarti_time,
            'is_live' => $stream->isCurrentlyLive(),
            'image' => ClientPortalController::mediaUrl($stream->thumbnail, 'images/art/ram-ayodhya.jpg'),
            'tag' => $stream->isCurrentlyLive() ? 'LIVE NOW' : ($stream->schedule_label ?: 'Temple Darshan'),
        ])->values();

        $topArtists = Artist::where('is_active', true)
            ->withCount('audioTracks')
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->limit(12)
            ->get()
            ->map(fn (Artist $artist) => [
                'id' => $artist->id,
                'slug' => $artist->slug,
                'name' => $artist->name,
                'title' => $artist->title ?: 'Devotional Artist',
                'tracks_count' => $artist->audio_tracks_count . ' Tracks',
                'image' => ClientPortalController::mediaUrl($artist->avatar, 'images/art/artist-male.jpg'),
            ])->values();

        // Only advertise live tickers when backend live stream sessions are genuinely live
        $liveTickers = $liveStreams
            ->filter(fn (LiveStream $stream) => $stream->isCurrentlyLive())
            ->map(fn (LiveStream $stream) => [
                'id' => $stream->id,
                'slug' => $stream->slug,
                'title' => $stream->temple_name . ' — ' . $stream->title,
                'location' => $stream->location,
                'stream_url' => $stream->stream_url,
            ])->values();

        $continueWatching = [];
        $continueListening = [];

        if ($user) {
            $continueWatching = $user->playbackProgress()
                ->where('media_type', 'episode')
                ->where('is_completed', false)
                ->whereHas('episode', fn ($q) => $q->where('status', 'published')->whereHas('series', fn ($s) => $s->where('status', 'published')))
                ->with('episode.series')
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->each(function ($item) use ($user) {
                    if ($item->episode) {
                        $this->sanitizeEpisode($item->episode, $user);
                    }
                });

            $continueListening = $user->playbackProgress()
                ->where('media_type', 'audio')
                ->where('is_completed', false)
                ->whereHas('audioTrack', fn ($q) => $q->where('status', 'published'))
                ->with('audioTrack.album')
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->each(function ($item) use ($user) {
                    if ($item->audioTrack) {
                        $this->sanitizeAudioTrack($item->audioTrack, $user);
                    }
                });
        }

        $featuredSeries->each(function (Series $s) {
            $s->setAttribute('thumbnail', ClientPortalController::mediaUrl($s->thumbnail, 'images/art/krishna-flute.jpg'));
            $s->setAttribute('banner', ClientPortalController::mediaUrl($s->banner ?: $s->thumbnail, 'images/art/krishna-flute.jpg'));
        });
        $trendingVideos->each(fn (Episode $ep) => $this->sanitizeEpisode($ep, $user));
        $popularAudio->each(fn (AudioTrack $tr) => $this->sanitizeAudioTrack($tr, $user));

        return response()->json([
            'success' => true,
            'data' => [
                'banners' => $featuredSeries,
                'continue_watching' => $continueWatching,
                'continue_listening' => $continueListening,
                'categories' => $categories,
                'trending_videos' => $trendingVideos,
                'popular_audio' => $popularAudio,
                'darshan_gallery' => $darshanGallery,
                'top_artists' => $topArtists,
                'live_tickers' => $liveTickers,
                'vip_plans' => $plans,
            ],
        ]);
    }

    /**
     * List all categories with subcategories (localized via ?lang=en|hi|gu)
     */
    public function categories(Request $request): JsonResponse
    {
        $lang = strtolower(trim((string) $request->input('lang', 'en')));
        $categories = Category::where('is_active', true)
            ->whereNull('parent_id')
            ->with([
                'children' => fn ($q) => $q->where('is_active', true)->orderBy('display_order'),
                'translations' => fn ($q) => $q->where('language_code', $lang),
            ])
            ->orderBy('display_order')
            ->get()
            ->map(function (Category $cat) {
                $translatedName = $cat->translations->first()?->name ?: $cat->name;
                $cat->setAttribute('name', $translatedName);
                $cat->setAttribute('thumbnail', ClientPortalController::mediaUrl($cat->thumbnail, 'images/art/krishna-flute.jpg'));
                $cat->setAttribute('sort_order', (int) $cat->display_order);
                return $cat;
            });

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * Unified Home Category Feed (audio_tracks + episodes + series)
     * GET /api/v1/home/feed?category={slug|all}&lang={en|hi|gu}&page=1&per_page=20
     */
    public function homeFeed(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $lang = strtolower(trim((string) $request->input('lang', 'en')));
        $categorySlug = strtolower(trim((string) $request->input('category', 'all')));
        $contentType = strtolower(trim((string) $request->input('type', 'all')));
        $seriesIdFilter = $request->filled('series_id') ? (int) $request->input('series_id') : null;
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(50, max(1, (int) $request->input('per_page', 20)));

        $categoryId = null;
        if ($categorySlug !== '' && $categorySlug !== 'all') {
            $cat = Category::where('is_active', true)->where('slug', $categorySlug)->first();
            $categoryId = $cat?->id ?? -1;
        }

        $favAudioIds = $user
            ? $user->favorites()->where('favoritable_type', 'audio_track')->pluck('favoritable_id')->all()
            : [];
        $favEpIds = $user
            ? $user->favorites()->where('favoritable_type', 'episode')->pluck('favoritable_id')->all()
            : [];
        $favSeriesIds = $user
            ? $user->favorites()->where('favoritable_type', 'series')->pluck('favoritable_id')->all()
            : [];

        $sevenDaysAgo = now()->subDays(7);

        // Default 'all' returns Series + Audio (NOT loose episodes alongside their parent series).
        // Pass ?type=episode (or ?series_id=...) when episodes specifically are requested.
        $includeAudio = in_array($contentType, ['all', 'audio'], true) && $seriesIdFilter === null;
        $includeSeries = in_array($contentType, ['all', 'series'], true) && $seriesIdFilter === null;
        $includeEpisodes = ($contentType === 'episode' || $contentType === 'video' || $seriesIdFilter !== null);

        $audioItems = $includeAudio
            ? AudioTrack::where('status', 'published')
                ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
                ->with('category.translations')
                ->latest('id')
                ->limit(60)
                ->get()
                ->map(function (AudioTrack $t) use ($user, $lang, $favAudioIds, $sevenDaysAgo) {
                    $canAccess = $this->entitlementService->canAccessAudio($user, $t);
                    $catName = $t->category?->translations?->firstWhere('language_code', $lang)?->name
                        ?: ($t->category?->name ?? 'Bhajans');
                    return [
                        'id' => $t->id,
                        'series_id' => null,
                        'title' => $t->title,
                        'content_type' => 'audio',
                        'category_slug' => $t->category?->slug ?? 'bhajans',
                        'category_name' => $catName,
                        'thumbnail' => ClientPortalController::mediaUrl($t->thumbnail, 'images/art/aarti-thali.jpg'),
                        'media_url' => $canAccess ? ClientPortalController::mediaUrl($t->audio_url) : null,
                        'duration_seconds' => (int) $t->duration_seconds,
                        'episodes_count' => null,
                        'is_new' => $t->created_at ? $t->created_at->gte($sevenDaysAgo) : false,
                        'is_premium' => (bool) $t->is_premium,
                        'is_bookmarked' => in_array($t->id, $favAudioIds, true),
                        '_sort_featured' => 0,
                        '_sort_ts' => $t->created_at?->timestamp ?? 0,
                    ];
                })
            : collect();

        $videoItems = $includeEpisodes
            ? Episode::where('status', 'published')
                ->when($seriesIdFilter !== null, fn ($q) => $q->where('series_id', $seriesIdFilter))
                ->whereHas('series', function ($q) use ($categoryId) {
                    $q->where('status', 'published');
                    if ($categoryId !== null) {
                        $q->where('category_id', $categoryId);
                    }
                })
                ->with('series.category.translations')
                ->orderBy('episode_number')
                ->latest('id')
                ->limit(60)
                ->get()
                ->map(function (Episode $ep) use ($user, $lang, $favEpIds, $sevenDaysAgo) {
                    $canAccess = $this->entitlementService->canAccessEpisode($user, $ep);
                    $cat = $ep->series?->category;
                    $catName = $cat?->translations?->firstWhere('language_code', $lang)?->name
                        ?: ($cat?->name ?? 'Videos');
                    return [
                        'id' => $ep->id,
                        'series_id' => $ep->series_id,
                        'title' => $ep->title,
                        'content_type' => $ep->media_type ?: 'video',
                        'category_slug' => $cat?->slug ?? 'videos',
                        'category_name' => $catName,
                        'thumbnail' => ClientPortalController::mediaUrl($ep->thumbnail ?: $ep->series?->thumbnail, 'images/art/ram-ayodhya.jpg'),
                        'media_url' => $canAccess ? ClientPortalController::mediaUrl($ep->video_url) : null,
                        'duration_seconds' => (int) $ep->duration_seconds,
                        'episodes_count' => null,
                        'is_new' => $ep->created_at ? $ep->created_at->gte($sevenDaysAgo) : false,
                        'is_premium' => (bool) $ep->is_premium,
                        'is_bookmarked' => in_array($ep->id, $favEpIds, true),
                        '_sort_featured' => (int) ($ep->series?->is_featured ?? false),
                        '_sort_ts' => $ep->created_at?->timestamp ?? 0,
                    ];
                })
            : collect();

        $seriesItems = $includeSeries
            ? Series::where('status', 'published')
                ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
                ->with('category.translations')
                ->withCount(['episodes' => fn ($q) => $q->where('status', 'published')])
                ->orderByDesc('is_featured')
                ->latest('id')
                ->limit(40)
                ->get()
                ->map(function (Series $s) use ($lang, $favSeriesIds, $sevenDaysAgo) {
                    $cat = $s->category;
                    $catName = $cat?->translations?->firstWhere('language_code', $lang)?->name
                        ?: ($cat?->name ?? 'Series');
                    return [
                        'id' => $s->id,
                        'series_id' => $s->id,
                        'title' => $s->title,
                        'content_type' => 'series',
                        'category_slug' => $cat?->slug ?? 'series',
                        'category_name' => $catName,
                        'thumbnail' => ClientPortalController::mediaUrl($s->thumbnail, 'images/art/krishna-flute.jpg'),
                        'media_url' => null,
                        'duration_seconds' => 0,
                        'episodes_count' => (int) $s->episodes_count,
                        'is_new' => $s->created_at ? $s->created_at->gte($sevenDaysAgo) : false,
                        'is_premium' => (bool) $s->is_premium,
                        'is_bookmarked' => in_array($s->id, $favSeriesIds, true),
                        '_sort_featured' => (int) $s->is_featured,
                        '_sort_ts' => $s->created_at?->timestamp ?? 0,
                    ];
                })
            : collect();

        $combined = $audioItems->concat($videoItems)->concat($seriesItems)
            ->sortByDesc(fn ($item) => [$item['_sort_featured'], $item['_sort_ts']])
            ->values();

        $total = $combined->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $sliced = $combined->forPage($page, $perPage)->map(function ($item) {
            unset($item['_sort_featured'], $item['_sort_ts']);
            return $item;
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'total' => $total,
                'items' => $sliced,
            ],
        ]);
    }

    /**
     * Get single category with its series and audio
     */
    public function categoryDetail(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $category = Category::where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)])
            ->findOrFail($id);

        $series = Series::where('category_id', $id)
            ->where('status', 'published')
            ->withCount('episodes')
            ->paginate(15);

        $audio = AudioTrack::where('category_id', $id)
            ->where('status', 'published')
            ->paginate(15);
        $audio->getCollection()->each(fn (AudioTrack $tr) => $this->sanitizeAudioTrack($tr, $user));

        return response()->json([
            'success' => true,
            'data' => [
                'category' => $category,
                'series' => $series,
                'audio' => $audio,
            ],
        ]);
    }

    /**
     * List devotional series
     */
    public function series(Request $request): JsonResponse
    {
        $query = Series::where('status', 'published')
            ->with('category')
            ->withCount(['episodes' => fn ($q) => $q->where('status', 'published')]);

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        } elseif ($request->filled('category') && strtolower((string) $request->input('category')) !== 'all') {
            $slug = strtolower(trim((string) $request->input('category')));
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('is_premium')) {
            $query->where('is_premium', $request->boolean('is_premium'));
        }

        if ($request->filled('deity_slug')) {
            $deity = strtolower(trim((string) $request->input('deity_slug')));
            $terms = array_unique([$deity, $deity === 'shiva' ? 'shiv' : ($deity === 'shiv' ? 'shiva' : $deity)]);
            $query->where(function ($q) use ($terms) {
                $q->whereIn('deity_slug', $terms);
                foreach ($terms as $term) {
                    $q->orWhere('title', 'like', '%' . $term . '%');
                }
            });
        }

        if ($request->filled('trending')) {
            $query->where('is_trending', $request->boolean('trending'));
        }

        if ($request->filled('search')) {
            $searchTerm = '%' . $request->input('search') . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', $searchTerm)
                  ->orWhere('artist_narrator', 'like', $searchTerm)
                  ->orWhere('description', 'like', $searchTerm);
            });
        }

        $series = $query->latest()->paginate(15);
        $series->getCollection()->each(function (Series $s) {
            $s->setAttribute('thumbnail', ClientPortalController::mediaUrl($s->thumbnail, 'images/art/krishna-flute.jpg'));
            $s->setAttribute('banner', ClientPortalController::mediaUrl($s->banner ?: $s->thumbnail, 'images/art/krishna-flute.jpg'));
        });

        return response()->json([
            'success' => true,
            'data' => $series,
        ]);
    }

    /**
     * GET /api/v1/series/trending
     * Returns all published series with is_trending = true (no pagination)
     */
    public function trendingSeries(Request $request): JsonResponse
    {
        $query = Series::where('status', 'published')
            ->where('is_trending', true)
            ->with('category')
            ->withCount(['episodes' => fn ($q) => $q->where('status', 'published')]);

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        } elseif ($request->filled('category') && strtolower((string) $request->input('category')) !== 'all') {
            $slug = strtolower(trim((string) $request->input('category')));
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        $series = $query->orderByDesc('is_featured')
            ->latest('id')
            ->get()
            ->each(function (Series $s) {
                $s->setAttribute('thumbnail', ClientPortalController::mediaUrl($s->thumbnail, 'images/art/krishna-flute.jpg'));
                $s->setAttribute('banner', ClientPortalController::mediaUrl($s->banner ?: $s->thumbnail, 'images/art/krishna-flute.jpg'));
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $series,
        ]);
    }

    /**
     * Get Series Detail with Seasons and Episodes
     */
    public function seriesDetail(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $mediaType = in_array($request->input('media_type'), ['video', 'audio'], true) ? $request->input('media_type') : null;

        $series = Series::where('status', 'published')
            ->with([
                'category',
                'seasons.episodes' => fn ($q) => $q->where('status', 'published')
                    ->when($mediaType, fn ($eq) => $eq->where('media_type', $mediaType))
                    ->orderBy('episode_number'),
                'episodes' => fn ($q) => $q->where('status', 'published')
                    ->when($mediaType, fn ($eq) => $eq->where('media_type', $mediaType))
                    ->orderBy('episode_number'),
            ])
            ->findOrFail($id);

        $series->setAttribute('thumbnail', ClientPortalController::mediaUrl($series->thumbnail, 'images/art/krishna-flute.jpg'));
        $series->setAttribute('banner', ClientPortalController::mediaUrl($series->banner ?: $series->thumbnail, 'images/art/krishna-flute.jpg'));
        $series->episodes->each(fn (Episode $ep) => $this->sanitizeEpisode($ep, $user));
        $series->seasons->each(fn ($season) => $season->episodes->each(fn (Episode $ep) => $this->sanitizeEpisode($ep, $user)));

        $series->setAttribute('video_episodes', $series->episodes->filter(fn (Episode $ep) => ($ep->media_type ?: 'video') === 'video')->values());
        $series->setAttribute('audio_episodes', $series->episodes->filter(fn (Episode $ep) => $ep->media_type === 'audio')->values());

        return response()->json([
            'success' => true,
            'data' => $series,
        ]);
    }

    /**
     * Get single episode detail
     */
    public function episodeDetail(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $episode = Episode::where('status', 'published')
            ->whereHas('series', fn ($q) => $q->where('status', 'published'))
            ->with(['series.category', 'season'])
            ->findOrFail($id);

        // Increment views
        $episode->increment('views_count');

        // Related episodes in same series
        $related = Episode::where('series_id', $episode->series_id)
            ->where('id', '!=', $id)
            ->where('status', 'published')
            ->orderBy('episode_number')
            ->limit(6)
            ->get()
            ->each(fn (Episode $ep) => $this->sanitizeEpisode($ep, $user));

        $this->sanitizeEpisode($episode, $user);

        return response()->json([
            'success' => true,
            'data' => [
                'episode' => $episode,
                'related_episodes' => $related,
            ],
        ]);
    }

    /**
     * List Audio Tracks and Albums
     */
    public function audio(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $query = AudioTrack::where('status', 'published')->with(['album', 'category']);

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        } elseif ($request->filled('category') && strtolower((string) $request->input('category')) !== 'all') {
            $slug = strtolower(trim((string) $request->input('category')));
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('album_id')) {
            $query->where('album_id', $request->input('album_id'));
        }

        if ($request->filled('artist_id')) {
            $query->where('artist_id', (int) $request->input('artist_id'));
        } elseif ($request->filled('artist')) {
            $artistSlug = strtolower(trim((string) $request->input('artist')));
            $query->whereHas('artist', fn ($q) => $q->where('slug', $artistSlug));
        }

        if ($request->filled('is_premium')) {
            $query->where('is_premium', $request->boolean('is_premium'));
        }

        if ($request->filled('deity_slug')) {
            $deity = strtolower(trim((string) $request->input('deity_slug')));
            $terms = array_unique([$deity, $deity === 'shiva' ? 'shiv' : ($deity === 'shiv' ? 'shiva' : $deity)]);
            $query->where(function ($q) use ($terms) {
                $q->whereIn('deity_slug', $terms);
                foreach ($terms as $term) {
                    $q->orWhere('title', 'like', '%' . $term . '%');
                }
            });
        }

        if ($request->filled('trending')) {
            $query->where('is_trending', $request->boolean('trending'));
        }

        $tracks = $query->orderBy('display_order')->paginate(20);
        $tracks->getCollection()->each(function (AudioTrack $tr) use ($user) {
            $this->sanitizeAudioTrack($tr, $user);
            if ($tr->album) {
                $tr->album->setAttribute('thumbnail', ClientPortalController::mediaUrl($tr->album->thumbnail, 'images/art/aarti-thali.jpg'));
            }
        });

        return response()->json([
            'success' => true,
            'data' => $tracks,
        ]);
    }

    /**
     * GET /api/v1/audio/trending
     * Returns only published audio tracks with is_trending = true
     */
    public function trendingAudio(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $query = AudioTrack::where('status', 'published')
            ->where('is_trending', true)
            ->with(['album', 'category']);

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        } elseif ($request->filled('category') && strtolower((string) $request->input('category')) !== 'all') {
            $slug = strtolower(trim((string) $request->input('category')));
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        $tracks = $query->orderBy('display_order')
            ->orderByDesc('plays_count')
            ->latest('id')
            ->get()
            ->each(function (AudioTrack $tr) use ($user) {
                $this->sanitizeAudioTrack($tr, $user);
                if ($tr->album) {
                    $tr->album->setAttribute('thumbnail', ClientPortalController::mediaUrl($tr->album->thumbnail, 'images/art/aarti-thali.jpg'));
                }
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $tracks,
        ]);
    }

    /**
     * Get single audio track detail
     */
    public function audioDetail(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $track = AudioTrack::where('status', 'published')->with(['album', 'category'])->findOrFail($id);
        $track->increment('plays_count');
        $this->sanitizeAudioTrack($track, $user);

        return response()->json([
            'success' => true,
            'data' => $track,
        ]);
    }

    /**
     * Unified Global Search
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['success' => true, 'data' => ['series' => [], 'episodes' => [], 'audio' => []]]);
        }

        $searchTerm = '%' . $q . '%';

        $series = Series::where('status', 'published')
            ->where(fn($query) => $query->where('title', 'like', $searchTerm)->orWhere('artist_narrator', 'like', $searchTerm))
            ->limit(5)
            ->get();

        $user = $request->user('sanctum');
        $episodes = Episode::where('status', 'published')
            ->whereHas('series', fn ($s) => $s->where('status', 'published'))
            ->where(fn($query) => $query->where('title', 'like', $searchTerm)->orWhere('description', 'like', $searchTerm))
            ->with('series')
            ->limit(5)
            ->get()
            ->each(fn (Episode $ep) => $this->sanitizeEpisode($ep, $user));

        $audio = AudioTrack::where('status', 'published')
            ->where(fn($query) => $query->where('title', 'like', $searchTerm)->orWhere('artist_narrator', 'like', $searchTerm))
            ->limit(5)
            ->get()
            ->each(fn (AudioTrack $tr) => $this->sanitizeAudioTrack($tr, $user));

        return response()->json([
            'success' => true,
            'data' => [
                'series' => $series,
                'episodes' => $episodes,
                'audio' => $audio,
            ],
        ]);
    }

    /**
     * Supported Languages
     */
    public function languages(): JsonResponse
    {
        $langs = SupportedLanguage::where('is_active', true)->orderBy('display_order')->get();
        return response()->json(['success' => true, 'data' => $langs]);
    }

    /**
     * CMS Page by slug
     */
    public function cmsPage(string $slug): JsonResponse
    {
        $page = CmsPage::where('slug', $slug)->where('is_published', true)->firstOrFail();
        return response()->json(['success' => true, 'data' => $page]);
    }

    /**
     * GET /api/v1/live-aarti (and /api/v1/live-streams)
     */
    public function liveAarti(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $remindedIds = $user
            ? \App\Models\LiveReminder::where('user_id', $user->id)->pluck('live_stream_id')->all()
            : [];

        $streams = LiveStream::where('is_active', true)
            ->with(['schedules' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('is_live')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(fn (LiveStream $stream) => $this->formatLiveStream($stream, $remindedIds))
            ->values();

        return response()->json([
            'success' => true,
            'server_time_ist' => now()->timezone('Asia/Kolkata')->toIso8601String(),
            'data' => $streams,
        ]);
    }

    /**
     * GET /api/v1/live-aarti/{id}
     */
    public function liveAartiDetail(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $stream = LiveStream::where('is_active', true)
            ->with(['schedules' => fn ($q) => $q->where('is_active', true)])
            ->findOrFail($id);
        $remindedIds = $user
            ? \App\Models\LiveReminder::where('user_id', $user->id)->pluck('live_stream_id')->all()
            : [];

        return response()->json([
            'success' => true,
            'server_time_ist' => now()->timezone('Asia/Kolkata')->toIso8601String(),
            'data' => $this->formatLiveStream($stream, $remindedIds),
        ]);
    }

    /**
     * POST /api/v1/live-aarti/{id}/remind
     */
    public function remindLiveAarti(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $stream = LiveStream::where('is_active', true)->findOrFail($id);

        \App\Models\LiveReminder::firstOrCreate(
            ['user_id' => $user->id, 'live_stream_id' => $stream->id],
            ['reminded_at' => now()]
        );

        return response()->json([
            'success' => true,
            'message' => 'Reminder set for ' . $stream->temple_name . ' (' . $stream->title . ').',
        ]);
    }

    private function formatLiveStream(LiveStream $stream, array $remindedIds = []): array
    {
        $now = now();
        $subAartis = $stream->schedules->map(function (\App\Models\LiveAartiSchedule $sub) use ($stream, $now) {
            $sub->setRelation('liveStream', $stream);
            $effectiveUrl = $sub->effectiveStreamUrl();
            $isLive = $sub->isCurrentlyLive($now);
            $isPast = $sub->isPast($now);

            return [
                'id' => $sub->id,
                'title' => $sub->title,
                'schedule_mode' => $sub->schedule_mode,
                'scheduled_date' => $sub->scheduled_date?->format('Y-m-d'),
                'start_time' => substr($sub->start_time, 0, 5),
                'end_time' => substr($sub->end_time, 0, 5),
                'time_label' => $sub->timeLabel(),
                'thumbnail' => ClientPortalController::mediaUrl($sub->thumbnail ?: $stream->thumbnail, 'images/art/ram-ayodhya.jpg'),
                'stream_url' => $effectiveUrl,
                'youtube_embed_url' => $this->extractYoutubeEmbedUrl($effectiveUrl),
                'is_live' => $isLive,
                'is_past' => $isPast,
                'is_upcoming' => !$isLive && !$isPast,
                'status_label' => $sub->statusLabel($now),
            ];
        })->values();

        $currentAarti = $subAartis->firstWhere('is_live', true);
        $upcomingAartis = $subAartis->where('is_upcoming', true)->values();
        $pastAartis = $subAartis->where('is_past', true)->values();
        $nextAarti = $upcomingAartis->first();
        $effectiveUrl = $currentAarti['stream_url'] ?? $stream->stream_url;
        $isLive = $stream->isCurrentlyLive($now);

        return [
            'id' => $stream->id,
            'slug' => $stream->slug,
            'temple_name' => $stream->temple_name,
            'title' => $stream->title,
            'location' => $stream->location,
            'description' => $stream->description,
            'thumbnail' => ClientPortalController::mediaUrl($stream->thumbnail, 'images/art/ram-ayodhya.jpg'),
            'stream_url' => $effectiveUrl,
            'youtube_embed_url' => $this->extractYoutubeEmbedUrl($effectiveUrl),
            'schedule_label' => $stream->schedule_label,
            'aarti_time' => $stream->aarti_time,
            'is_live' => $isLive,
            'viewers_count' => (int) ($stream->viewers_count ?? 0),
            'is_reminded' => in_array($stream->id, $remindedIds, true),
            'sub_aartis_count' => $subAartis->count(),
            'current_aarti' => $currentAarti,
            'next_aarti' => $nextAarti,
            'upcoming_aartis' => $upcomingAartis,
            'past_aartis' => $pastAartis,
            'sub_aartis' => $subAartis,
        ];
    }

    private function extractYoutubeEmbedUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|live/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1] . '?autoplay=1&rel=0';
        }
        return null;
    }

    /**
     * GET /api/v1/artists
     */
    public function artists(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = min(50, max(1, (int) $request->input('per_page', 20)));

        $query = Artist::where('is_active', true)
            ->withCount([
                'audioTracks' => fn ($q) => $q->where('status', 'published'),
                'audioAlbums' => fn ($q) => $q->where('status', 'published'),
                'series' => fn ($q) => $q->where('status', 'published'),
                'followers',
            ])
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->orderBy('id');

        if ($search !== '') {
            $term = '%' . $search . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('title', 'like', $term));
        }

        $paginated = $query->paginate($perPage);
        $items = $paginated->getCollection()->map(fn (Artist $artist) => [
            'id' => $artist->id,
            'slug' => $artist->slug,
            'name' => $artist->name,
            'title' => $artist->title ?: 'Devotional Artist',
            'bio' => $artist->bio,
            'image' => ClientPortalController::mediaUrl($artist->avatar, 'images/art/artist-male.jpg'),
            'tracks_count' => (int) ($artist->audio_tracks_count ?? 0),
            'albums_count' => (int) ($artist->audio_albums_count ?? 0),
            'series_count' => (int) ($artist->series_count ?? 0),
            'followers_count' => (int) ($artist->followers_count ?? 0),
            'is_featured' => (bool) $artist->is_featured,
        ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'items' => $items,
            ],
        ]);
    }

    /**
     * GET /api/v1/artists/{idOrSlug}
     */
    public function artistDetail(Request $request, string $idOrSlug): JsonResponse
    {
        $user = $request->user('sanctum');

        $artist = Artist::where('is_active', true)
            ->when(ctype_digit($idOrSlug), fn ($q) => $q->where('id', (int) $idOrSlug), fn ($q) => $q->where('slug', $idOrSlug))
            ->withCount([
                'audioTracks' => fn ($q) => $q->where('status', 'published'),
                'audioAlbums' => fn ($q) => $q->where('status', 'published'),
                'series' => fn ($q) => $q->where('status', 'published'),
                'followers',
            ])
            ->firstOrFail();

        $tracks = $artist->audioTracks()
            ->with(['category', 'album'])
            ->orderBy('display_order')
            ->get()
            ->each(fn (AudioTrack $tr) => $this->sanitizeAudioTrack($tr, $user));

        $albums = $artist->audioAlbums()
            ->withCount('tracks')
            ->get()
            ->each(fn ($al) => $al->setAttribute('thumbnail', ClientPortalController::mediaUrl($al->thumbnail, 'images/art/krishna-flute.jpg')));

        $series = $artist->series()
            ->withCount(['episodes' => fn ($q) => $q->where('status', 'published')])
            ->get()
            ->each(fn (Series $s) => $s->setAttribute('thumbnail', ClientPortalController::mediaUrl($s->thumbnail, 'images/art/krishna-flute.jpg')));

        return response()->json([
            'success' => true,
            'data' => [
                'artist' => [
                    'id' => $artist->id,
                    'slug' => $artist->slug,
                    'name' => $artist->name,
                    'title' => $artist->title ?: 'Devotional Artist',
                    'bio' => $artist->bio,
                    'image' => ClientPortalController::mediaUrl($artist->avatar, 'images/art/artist-male.jpg'),
                    'tracks_count' => (int) ($artist->audio_tracks_count ?? 0),
                    'albums_count' => (int) ($artist->audio_albums_count ?? 0),
                    'series_count' => (int) ($artist->series_count ?? 0),
                    'followers_count' => (int) ($artist->followers_count ?? 0),
                    'is_featured' => (bool) $artist->is_featured,
                ],
                'audio_tracks' => $tracks,
                'albums' => $albums,
                'series' => $series,
            ],
        ]);
    }

    /**
     * GET /api/v1/playlists?lang={en|hi|gu}&page=1
     */
    public function playlists(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->input('per_page', 20)));

        $playlists = \App\Models\Playlist::where('is_public', true)
            ->with(['tracks' => fn ($q) => $q->where('status', 'published')->select('audio_tracks.id', 'audio_tracks.duration_seconds', 'audio_tracks.is_premium')])
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->latest('id')
            ->paginate($perPage);

        $data = $playlists->getCollection()->map(function (\App\Models\Playlist $pl) {
            return [
                'id' => $pl->id,
                'title' => $pl->title,
                'slug' => $pl->slug,
                'description' => $pl->description,
                'thumbnail' => ClientPortalController::mediaUrl($pl->cover_image, 'images/art/vedic-meditation.jpg'),
                'tracks_count' => $pl->tracks->count(),
                'total_duration_seconds' => (int) $pl->tracks->sum('duration_seconds'),
                'is_premium' => $pl->tracks->contains('is_premium', true),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * GET /api/v1/playlists/{idOrSlug}?lang={en|hi|gu}
     */
    public function playlistDetail(Request $request, string $idOrSlug): JsonResponse
    {
        $user = $request->user('sanctum');

        $playlist = \App\Models\Playlist::where('is_public', true)
            ->when(ctype_digit($idOrSlug), fn ($q) => $q->where('id', (int) $idOrSlug), fn ($q) => $q->where('slug', $idOrSlug))
            ->with(['tracks' => fn ($q) => $q->where('status', 'published')])
            ->firstOrFail();

        $tracks = $playlist->tracks->map(function (AudioTrack $tr) use ($user) {
            $this->sanitizeAudioTrack($tr, $user);
            return [
                'id' => $tr->id,
                'title' => $tr->title,
                'thumbnail' => ClientPortalController::mediaUrl($tr->thumbnail, 'images/art/aarti-thali.jpg'),
                'audio_url' => $tr->audio_url,
                'duration_seconds' => (int) $tr->duration_seconds,
                'artist_narrator' => $tr->artist_narrator ?: 'Aasthavani',
                'is_premium' => (bool) $tr->is_premium,
                'is_locked' => (bool) $tr->getAttribute('is_locked'),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'playlist' => [
                    'id' => $playlist->id,
                    'title' => $playlist->title,
                    'description' => $playlist->description,
                    'thumbnail' => ClientPortalController::mediaUrl($playlist->cover_image, 'images/art/vedic-meditation.jpg'),
                    'is_premium' => $tracks->contains('is_premium', true),
                ],
                'tracks' => $tracks,
            ],
        ]);
    }
}
