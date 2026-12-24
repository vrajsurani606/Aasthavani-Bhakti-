<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\Episode;
use App\Models\Series;
use App\Services\Subscription\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExploreController extends Controller
{
    public function __construct(
        private readonly EntitlementService $entitlementService
    ) {}

    /**
     * GET /api/v1/explore?lang={en|hi|gu}
     */
    public function explore(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $user = $request->user('sanctum');

        $searchHints = [
            'en' => ['Search bhajans', 'Search kathas', 'Search mantras', 'Search Hanuman Chalisa'],
            'hi' => ['भजन खोजें', 'कथा खोजें', 'मंत्र खोजें', 'हनुमान चालीसा खोजें'],
            'gu' => ['ભજન શોધો', 'કથા શોધો', 'મંત્ર શોધો', 'હનુમાન ચાલીસા શોધો'],
        ][$lang];

        $featuredBanners = [
            [
                'id' => 1,
                'title' => match ($lang) {
                    'hi' => 'सोमवार शिव विशेष',
                    'gu' => 'સોમવાર શિવ વિશેષ',
                    default => 'Monday Shiva Special',
                },
                'subtitle' => match ($lang) {
                    'hi' => 'प्रातः आरती और पावन मंत्र',
                    'gu' => 'પ્રભાત આરતી અને પાવન મંત્ર',
                    default => 'Morning Aarti & Mantras',
                },
                'image_url' => asset('images/art/shiv-kailash.jpg'),
                'action_type' => 'search',
                'action_value' => 'Shiva',
            ],
            [
                'id' => 2,
                'title' => match ($lang) {
                    'hi' => 'श्री कृष्ण मधुर भजन',
                    'gu' => 'શ્રી કૃષ્ણ મધુર ભજન',
                    default => 'Divine Krishna Bhajans',
                },
                'subtitle' => match ($lang) {
                    'hi' => 'वृंदावन की पावन धुनें',
                    'gu' => 'વૃંદાવનની પાવન ધૂન',
                    default => 'Peaceful Flute & Kirtans',
                },
                'image_url' => asset('images/art/krishna-flute.jpg'),
                'action_type' => 'search',
                'action_value' => 'Krishna',
            ],
        ];

        $trendingVideos = Episode::where('status', 'published')
            ->with('series:id,title,thumbnail')
            ->orderByDesc('views_count')
            ->limit(10)
            ->get()
            ->map(function (Episode $ep) use ($user) {
                $canAccess = $this->entitlementService->canAccessEpisode($user, $ep);
                return [
                    'id' => $ep->id,
                    'title' => $ep->title,
                    'subtitle' => $ep->series?->title ? ($ep->series->title . ' · Ep ' . $ep->episode_number) : 'Devotional Video',
                    'category' => 'katha',
                    'cover_url' => $this->mediaUrl($ep->thumbnail ?: $ep->series?->thumbnail, 'images/art/ram-ayodhya.jpg'),
                    'video_url' => $canAccess ? $this->mediaUrl($ep->video_url) : null,
                    'duration' => $this->formatSeconds((int) $ep->duration_seconds),
                    'media_type' => 'video',
                    'is_premium' => (bool) $ep->is_premium,
                ];
            });

        $albums = AudioAlbum::withCount('tracks')
            ->with('artist:id,name')
            ->latest('id')
            ->limit(10)
            ->get();

        if ($albums->isNotEmpty()) {
            $bhaktiAlbums = $albums->map(function (AudioAlbum $album) use ($user) {
                $firstTrack = AudioTrack::where('album_id', $album->id)->where('status', 'published')->first();
                $canAccess = $firstTrack ? $this->entitlementService->canAccessAudio($user, $firstTrack) : false;
                return [
                    'id' => $album->id,
                    'title' => $album->title,
                    'subtitle' => ($album->tracks_count ?: 1) . ' Tracks',
                    'category' => 'bhajan',
                    'cover_url' => $this->mediaUrl($album->cover_image, 'images/art/aarti-thali.jpg'),
                    'audio_url' => ($firstTrack && $canAccess) ? $this->mediaUrl($firstTrack->audio_url) : null,
                    'duration' => $firstTrack ? $this->formatSeconds((int) $firstTrack->duration_seconds) : '05:00',
                    'is_premium' => (bool) ($firstTrack?->is_premium ?? true),
                ];
            });
        } else {
            $bhaktiAlbums = AudioTrack::where('status', 'published')
                ->orderByDesc('plays_count')
                ->limit(10)
                ->get()
                ->map(function (AudioTrack $track) use ($user) {
                    $canAccess = $this->entitlementService->canAccessAudio($user, $track);
                    return [
                        'id' => $track->id,
                        'title' => $track->title,
                        'subtitle' => $track->artist ?: 'Aasthavani',
                        'category' => 'bhajan',
                        'cover_url' => $this->mediaUrl($track->thumbnail, 'images/art/aarti-thali.jpg'),
                        'audio_url' => $canAccess ? $this->mediaUrl($track->audio_url) : null,
                        'duration' => $this->formatSeconds((int) $track->duration_seconds),
                        'is_premium' => (bool) $track->is_premium,
                    ];
                });
        }

        return response()->json([
            'success' => true,
            'data' => [
                'search_hints' => $searchHints,
                'featured_banners' => $featuredBanners,
                'deities' => $this->deityCatalog($lang),
                'scriptures' => $this->scriptureCatalog($lang),
                'wisdom_topics' => $this->wisdomCatalog($lang),
                'trending_videos' => $trendingVideos,
                'bhakti_albums' => $bhaktiAlbums,
            ],
        ]);
    }

    /**
     * GET /api/v1/explore/topics/{slug}?lang={en|hi|gu}&page=1
     */
    public function topicDetail(Request $request, string $slug): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $user = $request->user('sanctum');
        $cleanSlug = strtolower(trim($slug));
        $keyword = str_replace(['-', '_'], ' ', $cleanSlug);

        $allTopics = array_merge($this->deityCatalog($lang), $this->scriptureCatalog($lang), $this->wisdomCatalog($lang));
        $matchedTopic = collect($allTopics)->firstWhere('slug', $cleanSlug);
        $topicName = $matchedTopic['name'] ?? ucwords($keyword);

        $categoryIds = Category::where('slug', 'like', "%{$cleanSlug}%")
            ->orWhere('name', 'like', "%{$keyword}%")
            ->pluck('id');

        $tracks = AudioTrack::where('status', 'published')
            ->where(function ($q) use ($keyword, $categoryIds) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
                if ($categoryIds->isNotEmpty()) {
                    $q->orWhereIn('category_id', $categoryIds);
                }
            })
            ->orderByDesc('plays_count')
            ->limit(15)
            ->get();

        // Fallback to popular published tracks if specific keyword has no direct match
        if ($tracks->isEmpty()) {
            $tracks = AudioTrack::where('status', 'published')
                ->orderByDesc('plays_count')
                ->limit(10)
                ->get();
        }

        $items = $tracks->map(function (AudioTrack $track) use ($user) {
            $canAccess = $this->entitlementService->canAccessAudio($user, $track);
            return [
                'id' => $track->id,
                'title' => $track->title,
                'subtitle' => $track->artist ?: 'Devotional Track',
                'category' => $track->category?->slug ?? 'bhajan',
                'cover_url' => $this->mediaUrl($track->thumbnail, 'images/art/aarti-thali.jpg'),
                'audio_url' => $canAccess ? $this->mediaUrl($track->audio_url) : null,
                'duration' => $this->formatSeconds((int) $track->duration_seconds),
                'media_type' => 'audio',
                'is_premium' => (bool) $track->is_premium,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'topic' => [
                    'slug' => $cleanSlug,
                    'name' => $topicName,
                ],
                'items' => $items,
            ],
        ]);
    }

    /**
     * GET /api/v1/deities?lang={en|hi|gu}
     */
    public function deities(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);

        return response()->json([
            'success' => true,
            'data' => $this->deityCatalog($lang),
        ]);
    }

    /**
     * GET /api/v1/deities/{slug}?lang={en|hi|gu}
     */
    public function deityDetail(Request $request, string $slug): JsonResponse
    {
        $user = $request->user('sanctum');
        $lang = $this->resolveLang($request);
        $cleanSlug = strtolower(trim($slug));
        $normalized = $cleanSlug === 'shiv' ? 'shiva' : $cleanSlug;

        $deity = collect($this->deityCatalog($lang))->firstWhere('slug', $normalized) ?? [
            'id' => 0,
            'name' => ucwords(str_replace('-', ' ', $cleanSlug)),
            'slug' => $cleanSlug,
            'image_url' => asset('images/art/krishna-flute.jpg'),
            'bg_start' => '#FFF8E1',
            'bg_end' => '#FFE4B5',
        ];

        $terms = array_unique([$cleanSlug, $normalized, $cleanSlug === 'shiva' ? 'shiv' : $cleanSlug]);

        $series = Series::where('status', 'published')
            ->where(function ($q) use ($terms) {
                $q->whereIn('deity_slug', $terms);
                foreach ($terms as $t) {
                    $q->orWhere('title', 'like', '%' . $t . '%');
                }
            })
            ->withCount(['episodes' => fn ($q) => $q->where('status', 'published')])
            ->orderByDesc('is_featured')
            ->limit(20)
            ->get()
            ->map(fn (Series $s) => [
                'id' => $s->id,
                'title' => $s->title,
                'sub_type' => $s->sub_type ?: 'katha',
                'content_type' => 'series',
                'thumbnail' => $this->mediaUrl($s->thumbnail, 'images/art/krishna-flute.jpg'),
                'episodes_count' => (int) ($s->episodes_count ?? 0),
                'artist_narrator' => $s->artist_narrator ?: 'Aasthavani',
                'is_premium' => (bool) $s->is_premium,
            ])->values();

        $episodes = Episode::where('status', 'published')
            ->whereHas('series', fn ($q) => $q->where('status', 'published'))
            ->where(function ($q) use ($terms) {
                $q->whereIn('deity_slug', $terms);
                foreach ($terms as $t) {
                    $q->orWhere('title', 'like', '%' . $t . '%');
                }
            })
            ->with('series')
            ->limit(20)
            ->get()
            ->map(function (Episode $ep) use ($user) {
                $canAccess = $this->entitlementService->canAccessEpisode($user, $ep);
                return [
                    'id' => $ep->id,
                    'title' => $ep->title,
                    'thumbnail' => $this->mediaUrl($ep->thumbnail ?: $ep->series?->thumbnail, 'images/art/ram-ayodhya.jpg'),
                    'video_url' => $canAccess ? $this->mediaUrl($ep->video_url) : null,
                    'duration_seconds' => (int) $ep->duration_seconds,
                    'description' => $ep->description,
                    'is_premium' => (bool) $ep->is_premium,
                    'is_locked' => (bool) $ep->is_premium && !$canAccess,
                ];
            })->values();

        $audio = AudioTrack::where('status', 'published')
            ->where(function ($q) use ($terms) {
                $q->whereIn('deity_slug', $terms);
                foreach ($terms as $t) {
                    $q->orWhere('title', 'like', '%' . $t . '%');
                }
            })
            ->limit(20)
            ->get()
            ->map(function (AudioTrack $tr) use ($user) {
                $canAccess = $this->entitlementService->canAccessAudio($user, $tr);
                return [
                    'id' => $tr->id,
                    'title' => $tr->title,
                    'thumbnail' => $this->mediaUrl($tr->thumbnail, 'images/art/aarti-thali.jpg'),
                    'audio_url' => $canAccess ? $this->mediaUrl($tr->audio_url) : null,
                    'duration_seconds' => (int) $tr->duration_seconds,
                    'artist_narrator' => $tr->artist_narrator ?: 'Aasthavani',
                    'is_premium' => (bool) $tr->is_premium,
                    'is_locked' => (bool) $tr->is_premium && !$canAccess,
                ];
            })->values();

        $wallpapers = \App\Models\Wallpaper::where('is_active', true)
            ->with('category')
            ->where(function ($q) use ($terms) {
                $q->whereHas('category', function ($cq) use ($terms) {
                    $cq->where(function ($inner) use ($terms) {
                        foreach ($terms as $t) {
                            $inner->orWhere('slug', 'like', '%' . $t . '%')
                                  ->orWhere('name_en', 'like', '%' . $t . '%');
                        }
                    });
                });
                foreach ($terms as $t) {
                    $q->orWhere('title_en', 'like', '%' . $t . '%');
                }
            })
            ->orderBy('sort_order')
            ->limit(20)
            ->get()
            ->map(fn (\App\Models\Wallpaper $w) => [
                'id' => $w->id,
                'title' => $w->localizedTitle($lang),
                'category_slug' => $w->category?->slug ?? $cleanSlug,
                'thumbnail_url' => $this->mediaUrl($w->thumbnail_url, 'images/art/krishna-flute.jpg'),
                'full_image_url' => $w->media_type === 'image' ? $this->mediaUrl($w->full_image_url ?: $w->thumbnail_url) : null,
                'is_premium' => (bool) $w->is_premium,
            ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'deity' => $deity,
                'series' => $series,
                'episodes' => $episodes,
                'audio' => $audio,
                'wallpapers' => $wallpapers,
            ],
        ]);
    }

    /**
     * GET /api/v1/wallpapers?deity={slug}&page=1
     */
    public function wallpapers(Request $request): JsonResponse
    {
        $deity = strtolower(trim((string) $request->input('deity', '')));

        $catalog = collect([
            ['id' => 1, 'title' => 'Radha Krishna Divine Flute', 'deity' => 'krishna', 'file' => 'images/art/krishna-flute.jpg', 'is_premium' => false],
            ['id' => 2, 'title' => 'Mahadev Kailash Darshan', 'deity' => 'shiva', 'file' => 'images/art/shiv-kailash.jpg', 'is_premium' => false],
            ['id' => 3, 'title' => 'Shri Ram Ayodhya Temple', 'deity' => 'ram', 'file' => 'images/art/ram-ayodhya.jpg', 'is_premium' => false],
            ['id' => 4, 'title' => 'Sacred Evening Aarti Thali', 'deity' => 'devi', 'file' => 'images/art/aarti-thali.jpg', 'is_premium' => false],
            ['id' => 5, 'title' => 'Vedic Dhyan & Meditation', 'deity' => 'hanuman', 'file' => 'images/art/vedic-meditation.jpg', 'is_premium' => false],
        ]);

        if ($deity !== '') {
            $filtered = $catalog->where('deity', $deity)->values();
            if ($filtered->isNotEmpty()) {
                $catalog = $filtered;
            }
        }

        return response()->json([
            'success' => true,
            'data' => $catalog->map(fn ($w) => [
                'id' => $w['id'],
                'title' => $w['title'],
                'deity' => $w['deity'],
                'thumbnail_url' => asset($w['file']),
                'full_image_url' => asset($w['file']),
                'is_premium' => $w['is_premium'],
            ])->values(),
        ]);
    }

    /**
     * GET /api/v1/ringtones?deity={slug}&page=1
     */
    public function ringtones(Request $request): JsonResponse
    {
        $deity = strtolower(trim((string) $request->input('deity', '')));

        $catalog = collect([
            ['id' => 1, 'title' => 'Om Meditation Sacred Chime', 'deity' => 'shiva', 'file' => 'audio/om-meditation.wav', 'duration_seconds' => 18, 'is_premium' => false],
            ['id' => 2, 'title' => 'Morning Temple Aarti Bells', 'deity' => 'devi', 'file' => 'audio/morning-aarti-bells.wav', 'duration_seconds' => 22, 'is_premium' => false],
            ['id' => 3, 'title' => 'Gayatri Tanpura Divine Tune', 'deity' => 'krishna', 'file' => 'audio/gayatri-tanpura.wav', 'duration_seconds' => 24, 'is_premium' => false],
            ['id' => 4, 'title' => 'Hanuman Chalisa Chime', 'deity' => 'hanuman', 'file' => 'audio/hanuman-chalisa-chime.wav', 'duration_seconds' => 20, 'is_premium' => false],
        ]);

        if ($deity !== '') {
            $filtered = $catalog->where('deity', $deity)->values();
            if ($filtered->isNotEmpty()) {
                $catalog = $filtered;
            }
        }

        return response()->json([
            'success' => true,
            'data' => $catalog->map(fn ($r) => [
                'id' => $r['id'],
                'title' => $r['title'],
                'deity' => $r['deity'],
                'audio_url' => asset($r['file']),
                'duration_seconds' => $r['duration_seconds'],
                'is_premium' => $r['is_premium'],
            ])->values(),
        ]);
    }

    private function deityCatalog(string $lang): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'hanuman',
                'name' => ['en' => 'Hanuman', 'hi' => 'हनुमान', 'gu' => 'હનુમાન'][$lang],
                'image_url' => asset('images/art/vedic-meditation.jpg'),
                'bg_start' => '#FFF8E1',
                'bg_end' => '#FFE4B5',
            ],
            [
                'id' => 2,
                'slug' => 'krishna',
                'name' => ['en' => 'Krishna', 'hi' => 'श्री कृष्ण', 'gu' => 'શ્રી કૃષ્ણ'][$lang],
                'image_url' => asset('images/art/krishna-flute.jpg'),
                'bg_start' => '#EFF6FF',
                'bg_end' => '#DBEAFE',
            ],
            [
                'id' => 3,
                'slug' => 'shiva',
                'name' => ['en' => 'Shiva', 'hi' => 'शिव', 'gu' => 'શિવ'][$lang],
                'image_url' => asset('images/art/shiv-kailash.jpg'),
                'bg_start' => '#F3E8FF',
                'bg_end' => '#E9D5FF',
            ],
            [
                'id' => 4,
                'slug' => 'ram',
                'name' => ['en' => 'Shri Ram', 'hi' => 'श्री राम', 'gu' => 'શ્રી રામ'][$lang],
                'image_url' => asset('images/art/ram-ayodhya.jpg'),
                'bg_start' => '#FFFBEB',
                'bg_end' => '#FEF3C7',
            ],
            [
                'id' => 5,
                'slug' => 'devi',
                'name' => ['en' => 'Maa Ambe', 'hi' => 'माँ अम्बे', 'gu' => 'મા અંબે'][$lang],
                'image_url' => asset('images/art/aarti-thali.jpg'),
                'bg_start' => '#FEF2F2',
                'bg_end' => '#FECACA',
            ],
            [
                'id' => 6,
                'slug' => 'ganesh',
                'name' => ['en' => 'Ganesh', 'hi' => 'गणेश', 'gu' => 'ગણેશ'][$lang],
                'image_url' => asset('images/art/aarti-thali.jpg'),
                'bg_start' => '#FFF7ED',
                'bg_end' => '#FED7AA',
            ],
        ];
    }

    private function scriptureCatalog(string $lang): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'bhagavad-gita',
                'name' => ['en' => 'Bhagavad Gita', 'hi' => 'भगवद् गीता', 'gu' => 'ભગવદ્ ગીતા'][$lang],
                'image_url' => asset('images/art/krishna-flute.jpg'),
                'bg_start' => '#FFFBEB',
                'bg_end' => '#FCE9A9',
            ],
            [
                'id' => 2,
                'slug' => 'ramayan',
                'name' => ['en' => 'Ramayan', 'hi' => 'रामायण', 'gu' => 'રામાયણ'][$lang],
                'image_url' => asset('images/art/ram-ayodhya.jpg'),
                'bg_start' => '#FFF7ED',
                'bg_end' => '#FFEDD5',
            ],
            [
                'id' => 3,
                'slug' => 'shiv-puran',
                'name' => ['en' => 'Shiv Puran', 'hi' => 'शिव पुराण', 'gu' => 'શિવ પુરાણ'][$lang],
                'image_url' => asset('images/art/shiv-kailash.jpg'),
                'bg_start' => '#F5F3FF',
                'bg_end' => '#EDE9FE',
            ],
            [
                'id' => 4,
                'slug' => 'hanuman-chalisa',
                'name' => ['en' => 'Hanuman Chalisa', 'hi' => 'हनुमान चालीसा', 'gu' => 'હનુમાન ચાલીસા'][$lang],
                'image_url' => asset('images/art/vedic-meditation.jpg'),
                'bg_start' => '#FEF3C7',
                'bg_end' => '#FDE68A',
            ],
        ];
    }

    private function wisdomCatalog(string $lang): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'naam-jaap',
                'name' => ['en' => 'Naam Jaap', 'hi' => 'नाम जप', 'gu' => 'નામ જાપ'][$lang],
                'image_url' => asset('images/art/vedic-meditation.jpg'),
                'bg_start' => '#EFF6FF',
                'bg_end' => '#D6E8FF',
            ],
            [
                'id' => 2,
                'slug' => 'morning-aarti',
                'name' => ['en' => 'Morning Aarti', 'hi' => 'प्रातः आरती', 'gu' => 'પ્રભાત આરતી'][$lang],
                'image_url' => asset('images/art/aarti-thali.jpg'),
                'bg_start' => '#FFFBEB',
                'bg_end' => '#FEF3C7',
            ],
            [
                'id' => 3,
                'slug' => 'meditation',
                'name' => ['en' => 'Meditation', 'hi' => 'ध्यान', 'gu' => 'ધ્યાન'][$lang],
                'image_url' => asset('images/art/shiv-kailash.jpg'),
                'bg_start' => '#ECFDF5',
                'bg_end' => '#D1FAE5',
            ],
        ];
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(trim((string) $request->input('lang', 'en')));
        return in_array($lang, ['en', 'hi', 'gu'], true) ? $lang : 'en';
    }

    private function mediaUrl(?string $path, string $fallback = ''): ?string
    {
        if (! $path) {
            return $fallback !== '' ? asset($fallback) : null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return asset(ltrim($path, '/'));
    }

    private function formatSeconds(int $seconds): string
    {
        if ($seconds <= 0) {
            return '05:00';
        }
        $mins = intdiv($seconds, 60);
        $secs = $seconds % 60;
        return sprintf('%02d:%02d', $mins, $secs);
    }
}
