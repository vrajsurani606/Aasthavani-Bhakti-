<?php

namespace App\Services\Seo;

use App\Models\AppSetting;
use App\Models\Artist;
use App\Models\AudioAlbum;
use App\Models\Category;
use App\Models\Episode;
use App\Models\LiveStream;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class SeoService
{
    public function brandName(): string
    {
        $configured = $this->setting('app_name');
        return $configured !== '' ? $configured : 'Aasthavani';
    }

    public function resolveForRequest(Request $request, array $overrides = []): array
    {
        $brand = $this->brandName();
        $routeName = (string) ($request->route()?->getName() ?? '');
        $defaultDesc = $this->setting(
            'seo_default_description',
            'Aasthavani — Stream authentic Sanatan bhajans, morning temple aartis, Vedic mantras, katha series, and live temple darshan in Gujarati, Hindi, Sanskrit, and English.'
        );
        $defaultKeywords = $this->setting(
            'seo_default_keywords',
            'Aasthavani, bhakti music, bhajan, aarti, mantra, stotra, chalisa, live darshan, katha, Sanatan devotional streaming'
        );
        $defaultOgImage = $this->setting('seo_og_image') ?: asset('images/brand/aasthavani-logo-3d.jpg');
        $robotsPolicy = $this->setting('seo_robots_policy', 'index, follow, max-image-preview:large, max-snippet:-1');

        $title = trim((string) ($overrides['title'] ?? ''));
        if ($title === '') {
            $title = $brand . ' — Sacred Devotional Music, Bhajans & Live Darshan';
        }

        $description = trim(strip_tags((string) ($overrides['description'] ?? '')));
        $description = $description !== '' ? Str::limit($description, 160, '...') : $defaultDesc;

        $keywords = trim((string) ($overrides['keywords'] ?? ''));
        $keywords = $keywords !== '' ? ($keywords . ', ' . $defaultKeywords) : $defaultKeywords;

        $image = trim((string) ($overrides['image'] ?? '')) ?: $defaultOgImage;
        if (! str_starts_with($image, 'http://') && ! str_starts_with($image, 'https://')) {
            $image = asset(ltrim($image, '/'));
        }

        $canonical = url()->current();
        $ogType = (string) ($overrides['og_type'] ?? $this->inferOgType($routeName));

        $noindexRoutes = ['client.profile', 'client.library', 'client.search', 'client.thank_you', 'payment.thank_you', 'payment.redirect'];
        $robots = in_array($routeName, $noindexRoutes, true)
            ? 'noindex, follow'
            : (string) ($overrides['robots'] ?? $robotsPolicy);

        return [
            'brand' => $brand,
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical' => $canonical,
            'robots' => $robots,
            'og_type' => $ogType,
            'image' => $image,
            'site_name' => $brand,
            'google_verification' => $this->setting('seo_google_verification'),
            'json_ld' => $this->buildJsonLd($routeName, $brand, $canonical, $description, $image, $overrides),
        ];
    }

    protected function inferOgType(string $routeName): string
    {
        return match ($routeName) {
            'client.albums.show', 'client.series', 'client.playlists.show' => 'music.album',
            'client.watch' => 'video.episode',
            'client.artists.show' => 'profile',
            'client.about', 'client.about.short', 'client.contact', 'client.contact.short', 'client.privacy', 'client.terms', 'client.terms.short', 'client.user_agreement', 'client.refund', 'client.cancellation', 'client.delivery', 'client.subscription_terms', 'client.grievance' => 'article',
            default => 'website',
        };
    }

    protected function buildJsonLd(
        string $routeName,
        string $brand,
        string $canonical,
        string $description,
        string $image,
        array $overrides
    ): array {
        $schemas = [];

        $schemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $brand,
            'legalName' => 'PARTH INFOTECH',
            'founder' => [
                '@type' => 'Person',
                'name' => 'PARTHKUMAR AMARATBHAI JOSHI',
            ],
            'taxID' => '24CTYPJ4058C1ZH',
            'url' => url('/'),
            'logo' => asset('images/brand/aasthavani-logo-3d.jpg'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'First Floor, Shop No 3G, 3F, M H Desai Complex, Deodar Road, Deodar',
                'addressLocality' => 'Deodar, District Vav Tharad',
                'addressRegion' => 'Gujarat',
                'postalCode' => '385330',
                'addressCountry' => 'IN',
            ],
        ];

        $schemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $brand,
            'url' => url('/'),
            'description' => $description,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => url('/search') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        if ($routeName === 'client.pricing') {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => "{$brand} VIP Membership",
                'description' => '1-Day VIP Introductory Trial for ₹3 followed by ₹699 every 3 months (90 days) ad-free HD devotional streaming.',
                'brand' => ['@type' => 'Brand', 'name' => $brand],
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => 'INR',
                    'price' => '3.00',
                    'availability' => 'https://schema.org/InStock',
                    'url' => $canonical,
                ],
            ];
        } elseif (! empty($overrides['schema']) && is_array($overrides['schema'])) {
            $schemas[] = array_merge(['@context' => 'https://schema.org', 'url' => $canonical, 'image' => $image], $overrides['schema']);
        }

        return $schemas;
    }

    /**
     * Build live XML Sitemap covering static, collection, category, series, artist, album, and legal routes.
     */
    public function generateSitemapXml(): string
    {
        $urls = [];
        $today = now()->toAtomString();

        $staticPaths = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => url('/explore'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => url('/bhajans'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => url('/aartis'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => url('/mantras'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => url('/stotras'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => url('/chalisa'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => url('/live'), 'priority' => '0.9', 'changefreq' => 'hourly'],
            ['loc' => url('/videos'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => url('/artists'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => url('/albums'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => url('/playlists'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => url('/plans-pricing'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => url('/about-us'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => url('/contact-us'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => url('/privacy-policy'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/terms-and-conditions'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/user-agreement'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/refund-policy'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/cancellation-policy'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/delivery-policy'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/subscription-terms'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => url('/grievance-redressal'), 'priority' => '0.5', 'changefreq' => 'monthly'],
        ];

        foreach ($staticPaths as $entry) {
            $urls[] = array_merge($entry, ['lastmod' => $today]);
        }

        $this->safeQuery(function () use (&$urls) {
            if (Schema::hasTable('series')) {
                Series::where('status', 'published')->select('id', 'updated_at')->limit(500)->get()
                    ->each(function ($row) use (&$urls) {
                        $urls[] = [
                            'loc' => url('/series/' . $row->id),
                            'lastmod' => ($row->updated_at ?? now())->toAtomString(),
                            'priority' => '0.8',
                            'changefreq' => 'weekly',
                        ];
                    });
            }
        });

        $this->safeQuery(function () use (&$urls) {
            if (Schema::hasTable('audio_albums') && Schema::hasColumn('audio_albums', 'status')) {
                AudioAlbum::where('status', 'published')->select('slug', 'updated_at')->limit(500)->get()
                    ->each(function ($row) use (&$urls) {
                        $urls[] = [
                            'loc' => url('/albums/' . $row->slug),
                            'lastmod' => ($row->updated_at ?? now())->toAtomString(),
                            'priority' => '0.7',
                            'changefreq' => 'weekly',
                        ];
                    });
            }
        });

        $this->safeQuery(function () use (&$urls) {
            if (Schema::hasTable('artists')) {
                Artist::where('is_active', true)->select('slug', 'updated_at')->limit(500)->get()
                    ->each(function ($row) use (&$urls) {
                        $urls[] = [
                            'loc' => url('/artists/' . $row->slug),
                            'lastmod' => ($row->updated_at ?? now())->toAtomString(),
                            'priority' => '0.7',
                            'changefreq' => 'weekly',
                        ];
                    });
            }
        });

        $this->safeQuery(function () use (&$urls) {
            if (Schema::hasTable('playlists')) {
                Playlist::where('is_public', true)->select('slug', 'updated_at')->limit(300)->get()
                    ->each(function ($row) use (&$urls) {
                        $urls[] = [
                            'loc' => url('/playlists/' . $row->slug),
                            'lastmod' => ($row->updated_at ?? now())->toAtomString(),
                            'priority' => '0.7',
                            'changefreq' => 'weekly',
                        ];
                    });
            }
        });

        $this->safeQuery(function () use (&$urls) {
            if (Schema::hasTable('episodes')) {
                Episode::where('status', 'published')->select('id', 'updated_at')->limit(500)->get()
                    ->each(function ($row) use (&$urls) {
                        $urls[] = [
                            'loc' => url('/watch/' . $row->id),
                            'lastmod' => ($row->updated_at ?? now())->toAtomString(),
                            'priority' => '0.7',
                            'changefreq' => 'weekly',
                        ];
                    });
            }
        });

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($urls as $u) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
            $xml[] = '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>';
            $xml[] = '    <changefreq>' . htmlspecialchars($u['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</changefreq>';
            $xml[] = '    <priority>' . htmlspecialchars($u['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</priority>';
            $xml[] = '  </url>';
        }
        $xml[] = '</urlset>';

        return implode("\n", $xml);
    }

    /**
     * Build llmstxt.org compliant structured Markdown for AI assistants & LLM crawlers.
     */
    public function generateLlmsTxt(bool $full = false): string
    {
        $brand = $this->brandName();
        $customSummary = $this->setting(
            'seo_llms_summary',
            "{$brand} is a Sanatan devotional audio, video katha, and live temple darshan streaming platform operated by PARTH INFOTECH (GSTIN: 24CTYPJ4058C1ZH) in Gujarat, India."
        );

        $lines = [
            "# {$brand}",
            '',
            "> {$customSummary}",
            '',
            '## Primary Navigation & Catalog',
            '- [Home](' . url('/') . "): Discover trending bhajans, aartis, mantras, live darshan, and curated playlists.",
            '- [Explore Series](' . url('/explore') . "): Full devotional katha and video series catalog.",
            '- [Bhajans](' . url('/bhajans') . "): Studio and classical devotional bhajan library.",
            '- [Aartis](' . url('/aartis') . "): Morning and evening temple aarti audio & video collections.",
            '- [Vedic Mantras](' . url('/mantras') . "): Gayatri, Mahamrityunjaya, and daily sacred chants.",
            '- [Live Temple Aarti & Darshan](' . url('/live') . "): Live temple feeds and broadcast schedules.",
            '- [Devotional Artists](' . url('/artists') . "): Verified devotional vocalists and katha narrators.",
            '- [VIP Membership Pricing](' . url('/plans-pricing') . "): Introductory ₹3 1-Day VIP Trial, followed by ₹699 every 3 months (90 days) ad-free HD streaming.",
            '',
            '## Merchant & Compliance Information',
            '- Legal Operator: PARTH INFOTECH (Proprietor: PARTHKUMAR AMARATBHAI JOSHI)',
            '- GSTIN (Form GST REG-06): 24CTYPJ4058C1ZH (Regular, Registered 18/11/2026)',
            '- Address: First Floor, Shop No 3G, 3F, M H Desai Complex, Deodar Road, Deodar, District Vav Tharad, Gujarat - 385330, India',
            '- Support: support@aasthavani.com | +91 97240 85965',
            '- [About Us](' . url('/about-us') . ')',
            '- [Contact Us](' . url('/contact-us') . ')',
            '- [Privacy Policy](' . url('/privacy-policy') . ')',
            '- [User Agreement & Terms](' . url('/user-agreement') . ')',
            '- [Refund Policy](' . url('/refund-policy') . ')',
            '- [Cancellation Policy](' . url('/cancellation-policy') . ')',
            '- [Delivery Policy](' . url('/delivery-policy') . ')',
            '- [Subscription & AutoPay Terms](' . url('/subscription-terms') . ')',
            '- [Grievance Redressal](' . url('/grievance-redressal') . ')',
        ];

        $this->safeQuery(function () use (&$lines) {
            if (Schema::hasTable('categories')) {
                $cats = Category::where('is_active', true)->orderBy('display_order')->limit(15)->get();
                if ($cats->isNotEmpty()) {
                    $lines[] = '';
                    $lines[] = '## Categories';
                    foreach ($cats as $c) {
                        $lines[] = '- [' . $c->name . '](' . url('/explore?category=' . $c->id) . ')';
                    }
                }
            }
        });

        $this->safeQuery(function () use (&$lines, $full) {
            if (Schema::hasTable('series')) {
                $seriesLimit = $full ? 50 : 12;
                $seriesList = Series::where('status', 'published')->latest('id')->limit($seriesLimit)->get();
                if ($seriesList->isNotEmpty()) {
                    $lines[] = '';
                    $lines[] = '## Devotional Series & Kathas';
                    foreach ($seriesList as $s) {
                        $desc = trim(strip_tags((string) ($s->description ?? '')));
                        $note = $desc !== '' ? ': ' . Str::limit($desc, $full ? 240 : 90) : '';
                        $lines[] = '- [' . $s->title . '](' . url('/series/' . $s->id) . ')' . $note;
                    }
                }
            }
        });

        $this->safeQuery(function () use (&$lines, $full) {
            if (Schema::hasTable('artists')) {
                $artists = Artist::where('is_active', true)->orderBy('display_order')->limit($full ? 50 : 12)->get();
                if ($artists->isNotEmpty()) {
                    $lines[] = '';
                    $lines[] = '## Featured Artists';
                    foreach ($artists as $a) {
                        $lines[] = '- [' . $a->name . '](' . url('/artists/' . $a->slug) . ')';
                    }
                }
            }
        });

        $this->safeQuery(function () use (&$lines, $full) {
            if ($full && Schema::hasTable('live_streams')) {
                $streams = LiveStream::where('is_active', true)->orderBy('display_order')->limit(20)->get();
                if ($streams->isNotEmpty()) {
                    $lines[] = '';
                    $lines[] = '## Live Temple Streams';
                    foreach ($streams as $st) {
                        $lines[] = '- [' . $st->title . '](' . url('/live#temple-' . $st->slug) . ')' . ($st->temple_name ? " ({$st->temple_name})" : '');
                    }
                }
            }
        });

        $this->safeQuery(function () use (&$lines, $full) {
            if ($full && Schema::hasTable('plans')) {
                $vip = Plan::where('slug', 'bhakti-vip')->where('is_active', true)->first()
                    ?? Plan::where('is_active', true)->orderBy('display_order')->first();
                if ($vip) {
                    $lines[] = '';
                    $lines[] = '## Active Membership Plan Details';
                    $intervalLabel = ($vip->billing_interval ?? 'quarterly') === 'quarterly'
                        ? 'every 3 months (90 days)'
                        : (($vip->duration_days ?? 90) . ' days');
                    $lines[] = "- {$vip->name}: ₹" . number_format((float) $vip->trial_price, 0) . " for {$vip->trial_duration_days} day introductory VIP trial, then ₹" . number_format((float) $vip->price, 0) . " {$intervalLabel}. Cancel anytime.";
                }
            }
        });

        $lines[] = '';
        $lines[] = '## Sitemap & Machine Feeds';
        $lines[] = '- XML Sitemap: ' . url('/sitemap.xml');
        $lines[] = '- Concise LLMs Index: ' . url('/llms.txt');
        $lines[] = '- Extended LLMs Catalog: ' . url('/llms-full.txt');

        return implode("\n", $lines) . "\n";
    }

    public function generateRobotsTxt(): string
    {
        $allowAi = $this->setting('seo_allow_ai_bots', '1') !== '0';

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin/',
            'Disallow: /profile',
            'Disallow: /library',
            'Disallow: /auth/',
            '',
        ];

        foreach (['GPTBot', 'OAI-SearchBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended'] as $bot) {
            $lines[] = "User-agent: {$bot}";
            $lines[] = $allowAi ? 'Allow: /' : 'Disallow: /';
            $lines[] = '';
        }

        $lines[] = 'Sitemap: ' . url('/sitemap.xml');
        $lines[] = '# LLMs Context: ' . url('/llms.txt');

        return implode("\n", $lines) . "\n";
    }

    protected function safeQuery(callable $fn): void
    {
        try {
            $fn();
        } catch (Throwable) {
            // Keep remaining feed sections resilient
        }
    }

    protected function setting(string $key, string $default = ''): string
    {
        try {
            if (Schema::hasTable('app_settings')) {
                $val = AppSetting::get($key);
                if (is_string($val) && trim($val) !== '') {
                    return trim($val);
                }
            }
        } catch (Throwable) {
            // Safe fallback
        }

        return $default;
    }
}
