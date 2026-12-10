<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Episode;
use App\Models\HomeSection;
use App\Models\Series;
use App\Models\SupportedLanguage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    /**
     * Get Dynamic Home Dashboard
     */
    public function home(Request $request): JsonResponse
    {
        $lang = $request->query('lang', 'hi');
        $user = $request->user('sanctum');

        $sections = HomeSection::where('is_active', true)
            ->orderBy('display_order')
            ->with(['items'])
            ->get();

        $featuredSeries = Series::where('is_featured', true)
            ->where('status', 'published')
            ->with(['category'])
            ->limit(5)
            ->get();

        $trendingVideos = Episode::where('status', 'published')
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
            ->get();

        $plans = \App\Models\Plan::where('is_active', true)->orderBy('display_order')->get();

        $darshanGallery = [
            [
                'id' => 1,
                'temple' => 'શ્રી સોમનાથ જ્યોતિર્લિંગ',
                'location' => 'પ્રભાસ પાટણ, ગુજરાત',
                'darshan' => 'પ્રભાત મહાપૂજા & સ્વર્ણ શૃંગાર દર્શન',
                'image' => 'https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=1200&auto=format&fit=crop&q=85',
                'tag' => 'જ્યોતિર્લિંગ'
            ],
            [
                'id' => 2,
                'temple' => 'શ્રી રામ જન્મભૂમિ મંદિર',
                'location' => 'અયોધ્યા ધામ, ઉત્તર પ્રદેશ',
                'darshan' => 'શ્રી રામલલ્લા મંગળા આરતી દર્શન',
                'image' => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=1200&auto=format&fit=crop&q=85',
                'tag' => 'ધામ દર્શન'
            ],
            [
                'id' => 3,
                'temple' => 'દ્વારકાધીશ જગત મંદિર',
                'location' => 'દ્વારકા, ગુજરાત',
                'darshan' => 'શ્રીજીના સુવર્ણ શૃંગાર & ભોગ આરતી',
                'image' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=1200&auto=format&fit=crop&q=85',
                'tag' => 'મોક્ષપુરી'
            ],
            [
                'id' => 4,
                'temple' => 'સાળંગપુર કષ્ટભંજન હનુમાનજી',
                'location' => 'સાળંગપુર, ગુજરાત',
                'darshan' => 'દિવ્ય રત્નજડિત સુવર્ણ શૃંગાર',
                'image' => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=1200&auto=format&fit=crop&q=85',
                'tag' => 'કષ્ટભંજન'
            ],
            [
                'id' => 5,
                'temple' => 'ડાકોર રણછોડરાયજી મંદિર',
                'location' => 'ડાકોર, ગુજરાત',
                'darshan' => 'રાજાધિરાજ રણછોડજી મંગલ દર્શન',
                'image' => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=1200&auto=format&fit=crop&q=85',
                'tag' => 'દિવ્ય દર્શન'
            ],
            [
                'id' => 6,
                'temple' => 'શ્રી કાશી વિશ્વનાથ ધામ',
                'location' => 'વારાણસી, ઉત્તર પ્રદેશ',
                'darshan' => 'ગંગા તટ મહાઆરતી & જ્યોતિર્લિંગ દર્શન',
                'image' => 'https://images.unsplash.com/photo-1561361066-7a76085a676c?w=1200&auto=format&fit=crop&q=85',
                'tag' => 'જ્યોતિર્લિંગ'
            ],
            [
                'id' => 7,
                'temple' => 'શ્રી કેદારનાથ જ્યોતિર્લિંગ',
                'location' => 'રુદ્રપ્રયાગ, ઉત્તરાખંડ',
                'darshan' => 'હિમાલય પાવન શિખર મહાઆરતી',
                'image' => 'https://images.unsplash.com/photo-1626014303757-6564477577f1?w=1200&auto=format&fit=crop&q=85',
                'tag' => 'હિમાલય'
            ],
            [
                'id' => 8,
                'temple' => 'ઉજ્જૈન મહાકાલેશ્વર જ્યોતિર્લિંગ',
                'location' => 'ઉજ્જૈન, મધ્ય પ્રદેશ',
                'darshan' => 'પ્રભાત દિવ્ય ભસ્મ આરતી દર્શન',
                'image' => 'https://images.unsplash.com/photo-1518002171953-a080ee817e1f?w=1200&auto=format&fit=crop&q=85',
                'tag' => 'ભસ્મ આરતી'
            ],
        ];

        $topArtists = [
            [
                'name' => 'અનૂપ જલોટા',
                'title' => 'ભજન સમ્રાટ',
                'tracks_count' => '૨૫૦+ ભજન',
                'image' => 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=400&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'અનુરાધા પૌડવાલ',
                'title' => 'દિવ્ય સ્તુતિ ગાયિકા',
                'tracks_count' => '૧૮૦+ આરતી',
                'image' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=400&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'હરિહરન',
                'title' => 'હનુમાન ચાલીસા ખ્યાત',
                'tracks_count' => '૧૨૦+ સ્તોત્ર',
                'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'લતા મંગેશકર',
                'title' => 'સ્વરકોકિલા',
                'tracks_count' => '૩૦૦+ ભક્તિ રચનાઓ',
                'image' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'હેમંત ચૌહાણ',
                'title' => 'સંતવાણી સાધક',
                'tracks_count' => '૧૫૦+ પ્રાચીન પદો',
                'image' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=400&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'પૂજ્ય રમેશભાઈ ઓઝા',
                'title' => 'ભાગવત કથાકાર',
                'tracks_count' => '૯૫+ પ્રવચન',
                'image' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=400&auto=format&fit=crop&q=80',
            ],
        ];

        $liveTickers = [
            ['title' => 'શ્રી સોમનાથ જ્યોતિર્લિંગ — પ્રભાત મહાપૂજા લાઈવ દર્શન', 'location' => 'સોમનાથ'],
            ['title' => 'અયોધ્યા ધામ — શ્રી રામલલ્લા મંગળા દર્શન', 'location' => 'અયોધ્યા'],
            ['title' => 'દ્વારકાધીશ જગત મંદિર — સુવર્ણ શૃંગાર આરતી', 'location' => 'દ્વારકા'],
            ['title' => 'ડાકોર રણછોડરાયજી — મંગલ ભોગ દર્શન', 'location' => 'ડાકોર'],
            ['title' => 'સાળંગપુર કષ્ટભંજન હનુમાન — સુવર્ણ શૃંગાર દર્શન', 'location' => 'સાળંગપુર'],
            ['title' => 'શ્રી કેદારનાથ જ્યોતિર્લિંગ — સંધ્યા મહાઆરતી', 'location' => 'કેદારનાથ'],
        ];

        $continueWatching = [];
        $continueListening = [];

        if ($user) {
            $continueWatching = $user->playbackProgress()
                ->where('media_type', 'episode')
                ->where('is_completed', false)
                ->with('episode.series')
                ->latest('updated_at')
                ->limit(5)
                ->get();

            $continueListening = $user->playbackProgress()
                ->where('media_type', 'audio')
                ->where('is_completed', false)
                ->with('audioTrack.album')
                ->latest('updated_at')
                ->limit(5)
                ->get();
        }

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
                'configured_sections' => $sections,
            ],
        ]);
    }

    /**
     * List all categories with subcategories
     */
    public function categories(Request $request): JsonResponse
    {
        $categories = Category::where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn($q) => $q->where('is_active', true)])
            ->orderBy('display_order')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * Get single category with its series and audio
     */
    public function categoryDetail(Request $request, int $id): JsonResponse
    {
        $category = Category::with(['children'])->findOrFail($id);

        $series = Series::where('category_id', $id)
            ->where('status', 'published')
            ->withCount('episodes')
            ->paginate(15);

        $audio = AudioTrack::where('category_id', $id)
            ->where('status', 'published')
            ->paginate(15);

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
        $query = Series::where('status', 'published')->with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('is_premium')) {
            $query->where('is_premium', $request->boolean('is_premium'));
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

        return response()->json([
            'success' => true,
            'data' => $series,
        ]);
    }

    /**
     * Get Series Detail with Seasons and Episodes
     */
    public function seriesDetail(int $id): JsonResponse
    {
        $series = Series::with(['category', 'seasons.episodes' => fn($q) => $q->where('status', 'published')->orderBy('episode_number'), 'episodes' => fn($q) => $q->where('status', 'published')->orderBy('episode_number')])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $series,
        ]);
    }

    /**
     * Get single episode detail
     */
    public function episodeDetail(int $id): JsonResponse
    {
        $episode = Episode::with(['series.category', 'season'])->findOrFail($id);

        // Increment views
        $episode->increment('views_count');

        // Related episodes in same series
        $related = Episode::where('series_id', $episode->series_id)
            ->where('id', '!=', $id)
            ->where('status', 'published')
            ->orderBy('episode_number')
            ->limit(6)
            ->get();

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
        $query = AudioTrack::where('status', 'published')->with(['album', 'category']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('album_id')) {
            $query->where('album_id', $request->input('album_id'));
        }

        if ($request->filled('is_premium')) {
            $query->where('is_premium', $request->boolean('is_premium'));
        }

        $tracks = $query->orderBy('display_order')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $tracks,
        ]);
    }

    /**
     * Get single audio track detail
     */
    public function audioDetail(int $id): JsonResponse
    {
        $track = AudioTrack::with(['album', 'category'])->findOrFail($id);
        $track->increment('plays_count');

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

        $episodes = Episode::where('status', 'published')
            ->where(fn($query) => $query->where('title', 'like', $searchTerm)->orWhere('description', 'like', $searchTerm))
            ->with('series')
            ->limit(5)
            ->get();

        $audio = AudioTrack::where('status', 'published')
            ->where(fn($query) => $query->where('title', 'like', $searchTerm)->orWhere('artist_narrator', 'like', $searchTerm))
            ->limit(5)
            ->get();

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
}
