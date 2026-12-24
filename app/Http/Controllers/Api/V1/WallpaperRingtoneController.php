<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Ringtone;
use App\Models\RingtoneCategory;
use App\Models\Wallpaper;
use App\Models\WallpaperCategory;
use Database\Seeders\WallpaperRingtoneSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WallpaperRingtoneController extends Controller
{
    /**
     * GET /api/v1/wallpapers/categories?lang={en|hi|gu}
     */
    public function wallpaperCategories(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $categories = WallpaperCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (WallpaperCategory $cat) => [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name' => $cat->localizedName($lang),
                'icon_url' => $this->mediaUrl($cat->icon_url),
            ]);

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * GET /api/v1/wallpapers?category={slug}&media_type={all|image|video}&lang={en|hi|gu}&page=1
     */
    public function wallpapers(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $categorySlug = strtolower(trim((string) ($request->input('category') ?: ($request->input('deity_slug') ?: $request->input('deity', '')))));
        $mediaType = strtolower(trim((string) $request->input('media_type', 'all')));

        $query = Wallpaper::where('is_active', true)
            ->with('category')
            ->orderBy('sort_order')
            ->latest('id');

        if ($categorySlug === 'todays-special') {
            $query->where('is_todays_special', true);
        } elseif ($categorySlug !== '' && $categorySlug !== 'for-you' && $categorySlug !== 'all') {
            $terms = array_unique([$categorySlug, $categorySlug === 'shiva' ? 'shiv' : ($categorySlug === 'shiv' ? 'shiva' : $categorySlug)]);
            $query->where(function ($q) use ($terms) {
                $q->whereHas('category', function ($cq) use ($terms) {
                    $cq->where(function ($inner) use ($terms) {
                        foreach ($terms as $t) {
                            $inner->orWhere('slug', $t)->orWhere('slug', 'like', '%' . $t . '%');
                        }
                    });
                });
                foreach ($terms as $t) {
                    $q->orWhere('title_en', 'like', '%' . $t . '%');
                }
            });
        }

        if (in_array($mediaType, ['image', 'video'], true)) {
            $query->where('media_type', $mediaType);
        }

        $perPageRaw = strtolower(trim((string) $request->input('per_page', '100')));
        $returnAll = $request->boolean('all') || $perPageRaw === 'all';
        $perPage = $returnAll ? 500 : min(500, max(1, (int) ($perPageRaw ?: 100)));

        $paginated = $query->paginate($perPage);

        $items = $paginated->getCollection()->map(fn (Wallpaper $w) => [
            'id' => $w->id,
            'title' => $w->localizedTitle($lang),
            'category_slug' => $w->category?->slug ?? 'for-you',
            'media_type' => $w->media_type,
            'thumbnail_url' => $this->mediaUrl($w->thumbnail_url, 'images/art/krishna-flute.jpg'),
            'full_image_url' => $w->media_type === 'image' ? $this->mediaUrl($w->full_image_url ?: $w->thumbnail_url) : null,
            'video_url' => $w->media_type === 'video' ? $this->mediaUrl($w->video_url) : null,
            'duration_seconds' => $w->media_type === 'video' ? $w->duration_seconds : null,
            'is_todays_special' => (bool) $w->is_todays_special,
            'is_premium' => (bool) $w->is_premium,
            'is_favorite' => false,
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
     * GET /api/v1/ringtones/categories?lang={en|hi|gu}
     */
    public function ringtoneCategories(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $categories = RingtoneCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (RingtoneCategory $cat) => [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name' => $cat->localizedName($lang),
                'thumbnail_url' => $this->mediaUrl($cat->thumbnail_url),
            ]);

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * GET /api/v1/ringtones?tone_type={ringtone|message_tone}&category={slug}&lang={en|hi|gu}&page=1
     */
    public function ringtones(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $toneType = strtolower(trim((string) $request->input('tone_type', '')));
        $categorySlug = strtolower(trim((string) ($request->input('category') ?: $request->input('deity', ''))));

        $query = Ringtone::where('is_active', true)
            ->with('category')
            ->orderBy('sort_order')
            ->latest('id');

        if (in_array($toneType, ['ringtone', 'message_tone'], true)) {
            $query->where('tone_type', $toneType);
        }

        if ($categorySlug !== '' && $categorySlug !== 'for-you' && $categorySlug !== 'all') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        $perPageRaw = strtolower(trim((string) $request->input('per_page', '100')));
        $returnAll = $request->boolean('all') || $perPageRaw === 'all';
        $perPage = $returnAll ? 500 : min(500, max(1, (int) ($perPageRaw ?: 100)));

        $paginated = $query->paginate($perPage);

        $items = $paginated->getCollection()->map(fn (Ringtone $r) => [
            'id' => $r->id,
            'title' => $r->localizedTitle($lang),
            'tone_type' => $r->tone_type,
            'category_slug' => $r->category?->slug ?? 'for-you',
            'thumbnail_url' => $this->mediaUrl($r->thumbnail_url, 'images/art/aarti-thali.jpg'),
            'audio_url' => $this->mediaUrl($r->audio_url),
            'duration_seconds' => (int) $r->duration_seconds,
            'is_popular' => (bool) $r->is_popular,
            'is_premium' => (bool) $r->is_premium,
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
     * GET /api/v1/ringtones/name-templates?lang={en|hi|gu}
     */
    public function nameRingtoneTemplates(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);

        $templates = [
            [
                'id' => 1,
                'title' => ['en' => 'Jai Shri Ram Flute', 'hi' => 'जय श्री राम बाँसुरी', 'gu' => 'જય શ્રી રામ વાંસળી'][$lang],
                'bg_audio_url' => asset('audio/gayatri-tanpura.wav'),
                'prompt_template' => [
                    'en' => '{name} ji, your phone is ringing. Jai Shri Ram.',
                    'hi' => '{name} जी, आपका फ़ोन बज रहा है। जय श्री राम।',
                    'gu' => '{name} જી, તમારો ફોન વાગી રહ્યો છે. જય શ્રી રામ.',
                ][$lang],
            ],
            [
                'id' => 2,
                'title' => ['en' => 'Om Namah Shivaya Chime', 'hi' => 'ॐ नमः शिवाय धुन', 'gu' => 'ૐ નમઃ શિવાય ધૂન'][$lang],
                'bg_audio_url' => asset('audio/om-meditation.wav'),
                'prompt_template' => [
                    'en' => '{name} ji, please answer the call. Har Har Mahadev.',
                    'hi' => '{name} जी, कृपया कॉल उठाएं। हर हर महादेव।',
                    'gu' => '{name} જી, કૃપા કરીને કોલ ઉપાડો. હર હર મહાદેવ.',
                ][$lang],
            ],
            [
                'id' => 3,
                'title' => ['en' => 'Hanuman Chalisa Bells', 'hi' => 'हनुमान चालीसा घंटी', 'gu' => 'હનુમાન ચાલીસા ઘંટડી'][$lang],
                'bg_audio_url' => asset('audio/hanuman-chalisa-chime.wav'),
                'prompt_template' => [
                    'en' => '{name} ji, someone is calling you. Jai Bajrangbali.',
                    'hi' => '{name} जी, आपको किसी का कॉल आ रहा है। जय बजरंगबली।',
                    'gu' => '{name} જી, તમને કોઈનો કોલ આવી રહ્યો છે. જય બજરંગબલી.',
                ][$lang],
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $templates,
        ]);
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
}
