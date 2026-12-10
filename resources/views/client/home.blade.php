@extends('layouts.app')

@section('title', __('Bhakti Stream') . ' — ' . __('Sacred Devotional Music & Live Darshan'))

@section('content')
@php
    $heroSlides = collect();
    foreach ($featuredSeries as $fs) {
        $heroSlides->push([
            'badge' => $fs->category?->name ?? 'Featured Series',
            'title' => $fs->title,
            'subtitle' => $fs->artist?->name ?: ($fs->artist_narrator ?: 'Sacred Katha & Discourse'),
            'description' => $fs->description,
            'image' => \App\Http\Controllers\Client\ClientPortalController::mediaUrl($fs->banner ?: $fs->thumbnail, 'images/art/krishna-flute.jpg'),
            'primary_label' => __('Watch Now'),
            'primary_url' => route('client.series', $fs->id),
            'secondary_label' => __('Explore'),
            'secondary_url' => route('client.explore'),
            'play_queue' => null,
        ]);
    }
    foreach ($featuredAlbums->take(2) as $fa) {
        $albumQueue = $fa->tracks()->where('status', 'published')->with(['artist', 'album'])->get()->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
        $heroSlides->push([
            'badge' => 'Featured Album',
            'title' => $fa->title,
            'subtitle' => $fa->artist?->name ?: ($fa->artist_narrator ?: 'Devotional Collection'),
            'description' => $fa->description,
            'image' => \App\Http\Controllers\Client\ClientPortalController::mediaUrl($fa->banner ?: $fa->thumbnail, 'images/art/aarti-thali.jpg'),
            'primary_label' => __('Play Now'),
            'primary_url' => route('client.albums.show', $fa->slug),
            'secondary_label' => __('View Album'),
            'secondary_url' => route('client.albums.show', $fa->slug),
            'play_queue' => $albumQueue,
        ]);
    }

    $quickPicks = $mostPlayedWeek->take(5);
    $quickPicksQueue = $quickPicks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();

    $chartTracks = $trendingBhajans->merge($mostPlayedWeek)->unique('id')->take(8)->values();
    $chartQueue = $chartTracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();

    $deityTiles = [
        ['slug' => 'krishna', 'name' => 'Krishna Bhakti', 'sub' => 'Vrindavan & Geeta', 'bg' => 'linear-gradient(135deg, #FEF3C7, #FDE68A)', 'dark' => 'linear-gradient(135deg, rgba(245,158,11,0.22), #1A1714)', 'ink' => '#78350F'],
        ['slug' => 'shiv', 'name' => 'Shiv Mahima', 'sub' => 'Tandav & Jyotirlinga', 'bg' => 'linear-gradient(135deg, #E0E7FF, #C7D2FE)', 'dark' => 'linear-gradient(135deg, rgba(99,102,241,0.22), #1A1714)', 'ink' => '#312E81'],
        ['slug' => 'ram', 'name' => 'Ramayana & Katha', 'sub' => 'Ayodhya Melodies', 'bg' => 'linear-gradient(135deg, #FFEDD5, #FED7AA)', 'dark' => 'linear-gradient(135deg, rgba(234,88,12,0.22), #1A1714)', 'ink' => '#7C2D12'],
        ['slug' => 'hanuman', 'name' => 'Hanuman Chalisa', 'sub' => 'Sankatmochan Path', 'bg' => 'linear-gradient(135deg, #FEE2E2, #FECACA)', 'dark' => 'linear-gradient(135deg, rgba(220,38,38,0.22), #1A1714)', 'ink' => '#7F1D1D'],
        ['slug' => 'mataji', 'name' => 'Mataji & Shakti', 'sub' => 'Ambe & Navratri', 'bg' => 'linear-gradient(135deg, #FCE7F3, #FBCFE8)', 'dark' => 'linear-gradient(135deg, rgba(236,72,153,0.22), #1A1714)', 'ink' => '#831843'],
        ['slug' => 'meditation', 'name' => 'Vedic Meditation', 'sub' => '108 Mantra & Peace', 'bg' => 'linear-gradient(135deg, #D1FAE5, #A7F3D0)', 'dark' => 'linear-gradient(135deg, rgba(16,185,129,0.22), #1A1714)', 'ink' => '#064E3B'],
    ];

    $serializeList = fn ($tracks) => $tracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();

    $radioChannels = [
        [
            'title' => __('Pratah Aarti Radio'),
            'sub' => __('Aartis') . ' · ' . __('Chalisa'),
            'image' => asset('images/art/aarti-thali.jpg'),
            'queue' => $serializeList($popularAartis->isNotEmpty() ? $popularAartis : $mostPlayedWeek->take(6)),
        ],
        [
            'title' => __('Akhand Krishna Dhun'),
            'sub' => __('Bhajans') . ' · Vrindavan',
            'image' => asset('images/art/krishna-flute.jpg'),
            'queue' => $serializeList($trendingBhajans->take(8)),
        ],
        [
            'title' => __('Shiv Stotra Stream'),
            'sub' => __('Stotras') . ' · Jyotirlinga',
            'image' => asset('images/art/shiv-kailash.jpg'),
            'queue' => $serializeList($dailyMantras->isNotEmpty() ? $dailyMantras : $mostPlayedWeek->take(6)),
        ],
        [
            'title' => __('108 Vedic Meditation'),
            'sub' => __('Mantras') . ' · ' . __('Free'),
            'image' => asset('images/art/vedic-meditation.jpg'),
            'queue' => $serializeList($eveningTracks->isNotEmpty() ? $eveningTracks : $mostPlayedWeek->take(6)),
        ],
    ];

    $buildShelf = function (string $title, string $subtitle, $tracks, ?string $moreUrl = null) {
        if ($tracks->isEmpty()) return null;
        $queueJson = $tracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
        return compact('title', 'subtitle', 'tracks', 'moreUrl', 'queueJson');
    };

    $audioShelves = array_filter([
        $recentlyPlayed->isNotEmpty() ? $buildShelf(__('Recently Played'), __('Pick up right where your devotion left off'), $recentlyPlayed, route('client.library')) : null,
        $buildShelf(__('Popular Aartis'), __('Sacred morning & evening temple aartis'), $popularAartis, route('client.aartis')),
        $buildShelf(__('Daily Mantras'), __('Vedic chants, stotras & 108 mantra jaap'), $dailyMantras, route('client.mantras')),
        $buildShelf(__('Morning Devotional Music'), __('Begin your dawn with serene suprabhat ragas'), $morningTracks, route('client.aartis')),
        $buildShelf(__('Evening Bhajans'), __('Peaceful sandhya melodies for twilight calm'), $eveningTracks, route('client.bhajans')),
        $buildShelf(__('New Releases'), __('Freshly curated bhajans, chants & albums'), $newReleases, route('client.albums')),
    ]);
@endphp

<div class="page-container">
    <!-- 1. Split Editorial Hero + Quick Picks Interactive Panel -->
    <section class="hero-split-grid">
        @if($heroSlides->isNotEmpty())
            <div class="hero-carousel" data-hero-carousel aria-label="Featured Content">
                <div class="hero-slides">
                    @foreach($heroSlides as $slide)
                        <div class="hero-slide">
                            <img src="{{ $slide['image'] }}" alt="{{ $slide['title'] }}" class="hero-slide-bg" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                            <div class="hero-slide-scrim"></div>
                            <div class="hero-slide-content">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/25 border border-amber-400/50 text-amber-200 text-[11px] font-bold uppercase tracking-wider mb-3">
                                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> {{ $slide['badge'] }}
                                </span>
                                <h1 class="font-display text-2xl sm:text-4xl font-extrabold leading-tight mb-2">
                                    {{ $slide['title'] }}
                                </h1>
                                <p class="text-sm font-semibold text-amber-300 mb-2">{{ $slide['subtitle'] }}</p>
                                @if(!empty($slide['description']))
                                    <p class="text-sm text-stone-200 line-clamp-2 max-w-lg mb-5">{{ $slide['description'] }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-3">
                                    @if(!empty($slide['play_queue']) && $slide['play_queue']->isNotEmpty())
                                        <button type="button" class="btn-accent" data-play-queue='@json($slide['play_queue'])'>
                                            <i data-lucide="play" class="w-4 h-4 fill-current"></i> {{ $slide['primary_label'] }}
                                        </button>
                                    @else
                                        <a href="{{ $slide['primary_url'] }}" class="btn-accent no-underline">
                                            <i data-lucide="play" class="w-4 h-4 fill-current"></i> {{ $slide['primary_label'] }}
                                        </a>
                                    @endif
                                    <a href="{{ $slide['secondary_url'] }}" class="px-4 py-2 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/25 no-underline transition">
                                        {{ $slide['secondary_label'] }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($heroSlides->count() > 1)
                    <button type="button" class="hero-nav-btn hero-nav-prev" data-hero-prev aria-label="Previous slide"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                    <button type="button" class="hero-nav-btn hero-nav-next" data-hero-next aria-label="Next slide"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                    <div class="hero-dots">
                        @foreach($heroSlides as $idx => $s)
                            <button type="button" class="hero-dot {{ $idx === 0 ? 'is-active' : '' }}" aria-label="Slide {{ $idx + 1 }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <!-- Quick Picks Panel -->
        <aside class="quick-picks-panel" aria-label="{{ __('Morning & Top Picks') }}">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-widest text-accent">{{ __('Instant Listen') }}</div>
                    <h2 class="font-display text-lg font-extrabold text-ink">{{ __('Morning & Top Picks') }}</h2>
                </div>
                @if($quickPicksQueue->isNotEmpty())
                    <button type="button" class="btn-accent !py-1.5 !px-3.5 !text-xs" data-play-queue='@json($quickPicksQueue)'>
                        <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i> {{ __('Play All') }}
                    </button>
                @endif
            </div>

            <div class="space-y-1 flex-1" data-track-list='@json($quickPicksQueue)'>
                @foreach($quickPicks as $qp)
                    @php
                        $qpJson = \App\Http\Controllers\Client\ClientPortalController::serializeTrack($qp);
                        $qpDur = $qp->duration_seconds ? gmdate('i:s', $qp->duration_seconds) : '';
                    @endphp
                    <div class="flex items-center gap-3 p-2 rounded-xl hover:bg-black/5 transition cursor-pointer group" data-track-row-id="{{ $qp->id }}" data-play-track='@json($qpJson)'>
                        <div class="relative w-11 h-11 rounded-lg overflow-hidden shrink-0">
                            <img src="{{ $qpJson['thumbnail'] }}" alt="{{ $qp->title }}" class="w-full h-full object-cover">
                            <span class="absolute inset-0 bg-black/45 opacity-0 group-hover:opacity-100 grid place-items-center transition text-white">
                                <i data-lucide="play" class="w-4 h-4 fill-current"></i>
                            </span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-bold text-ink truncate group-hover:text-accent transition">{{ $qp->title }}</div>
                            <div class="text-xs text-ink-muted truncate">{{ $qpJson['artist'] }}</div>
                        </div>
                        @if($qpDur)
                            <span class="text-xs text-ink-muted tabular-nums shrink-0">{{ $qpDur }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </aside>
    </section>

    <!-- 2. 24x7 Bhakti Radio & Akhand Dhun (Aastha Live Channels) -->
    <section class="shelf-section">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ __('Bhakti Radio & Akhand Dhun') }}</h2>
                <p class="section-subtitle">{{ __('24x7 Continuous Devotional Streams') }}</p>
            </div>
            <a href="{{ route('client.live') }}" class="section-link">{{ __('Live Darshan') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
        </div>
        <div class="bhakti-radio-grid">
            @foreach($radioChannels as $rc)
                <button type="button" class="radio-channel-card" data-play-queue='@json($rc['queue'])'>
                    <img src="{{ $rc['image'] }}" alt="{{ $rc['title'] }}" class="w-16 h-16 rounded-2xl object-cover shrink-0 shadow-sm border border-theme">
                    <div class="min-w-0 flex-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-accent flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span> RADIO
                        </div>
                        <div class="font-display text-base sm:text-lg font-extrabold text-ink truncate mt-0.5">{{ $rc['title'] }}</div>
                        <div class="text-xs sm:text-sm text-ink-muted truncate mt-0.5">{{ $rc['sub'] }}</div>
                    </div>
                    <span class="w-11 h-11 rounded-full bg-amber-500/15 text-accent grid place-items-center shrink-0">
                        <i data-lucide="play" class="w-4 h-4 fill-current"></i>
                    </span>
                </button>
            @endforeach
        </div>
    </section>

    <!-- 3. Daily Sad-Vichar & Temple Aarti Timings (Aastha Sanctuary Feature) -->
    <section class="shelf-section">
        <div class="aastha-wisdom-banner grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-6">
                <div class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-widest text-accent mb-2">
                    <i data-lucide="sparkles" class="w-4 h-4"></i> {{ __('Daily Sad-Vichar') }}
                </div>
                <blockquote class="font-display text-lg sm:text-xl font-bold text-ink leading-relaxed">
                    {{ __('Sad-Vichar Quote') }}
                </blockquote>
                <div class="text-xs sm:text-sm font-semibold text-accent mt-2.5">— {{ __('Sad-Vichar Source') }}</div>
            </div>

            <div class="lg:col-span-6">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-ink-2">{{ __("Today's Temple Rhythm") }}</span>
                    <a href="{{ route('client.live') }}" class="text-xs sm:text-sm font-bold text-accent no-underline hover:underline">{{ __('View Schedules') }} →</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <a href="{{ route('client.live') }}" class="aarti-timing-chip no-underline hover:border-amber-500/50 transition">
                        <span class="text-xs font-bold text-accent">Mangala</span>
                        <span class="text-base font-extrabold text-ink">05:30 AM</span>
                    </a>
                    <a href="{{ route('client.live') }}" class="aarti-timing-chip no-underline hover:border-amber-500/50 transition">
                        <span class="text-xs font-bold text-accent">Shringar</span>
                        <span class="text-base font-extrabold text-ink">07:15 AM</span>
                    </a>
                    <a href="{{ route('client.live') }}" class="aarti-timing-chip no-underline hover:border-amber-500/50 transition">
                        <span class="text-xs font-bold text-accent">Sandhya</span>
                        <span class="text-base font-extrabold text-ink">07:00 PM</span>
                    </a>
                    <a href="{{ route('client.live') }}" class="aarti-timing-chip no-underline hover:border-amber-500/50 transition">
                        <span class="text-xs font-bold text-accent">Shayan</span>
                        <span class="text-base font-extrabold text-ink">08:30 PM</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Deity & Tradition Bento Spotlight -->
    <section class="shelf-section">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ __('Explore by Deity & Tradition') }}</h2>
                <p class="section-subtitle">{{ __('Jump straight into sacred bhajans, aartis & mantras by deity') }}</p>
            </div>
            <a href="{{ route('client.explore') }}" class="section-link">{{ __('Explore') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
        </div>
        <div class="deity-bento-grid">
            @foreach($deityTiles as $tile)
                <a href="{{ route('client.explore', ['deity' => $tile['slug']]) }}" class="deity-tile" style="background: {{ $tile['bg'] }};">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider" style="color: {{ $tile['ink'] }}; opacity: 0.85;">{{ $tile['sub'] }}</span>
                        <i data-lucide="arrow-up-right" class="w-4 h-4" style="color: {{ $tile['ink'] }};"></i>
                    </div>
                    <div class="font-display text-lg sm:text-xl font-extrabold mt-2" style="color: {{ $tile['ink'] }};">{{ $tile['name'] }}</div>
                </a>
            @endforeach
        </div>
    </section>

    <!-- Guest Local Recently Played -->
    @guest
        <section id="guestRecentShelf" class="shelf-section hidden">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Recently Played') }}</h2>
                    <p class="section-subtitle">{{ __('Your recent listening on this device') }}</p>
                </div>
                <a href="{{ route('client.library') }}" class="section-link">{{ __('My Library') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
            </div>
            <div id="guestRecentRow" class="shelf-row"></div>
        </section>
    @endguest

    <!-- 3. Top Charts: 2-Column Ranked Track List -->
    @if($chartTracks->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Trending Charts') }}</h2>
                    <p class="section-subtitle">{{ __('Most played devotional tracks this week') }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" class="btn-ghost !py-1.5 !px-3.5 !text-xs" data-play-queue='@json($chartQueue)'>
                        <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i> {{ __('Play All') }}
                    </button>
                    <a href="{{ route('client.bhajans') }}" class="section-link">{{ __('See All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-6 gap-y-1 surface-panel p-3 sm:p-4" data-track-list='@json($chartQueue)'>
                @foreach($chartTracks as $idx => $track)
                    @include('client.partials.track-row', ['track' => $track, 'index' => str_pad($idx + 1, 2, '0', STR_PAD_LEFT)])
                @endforeach
            </div>
        </section>
    @endif

    <!-- 4. Popular Devotional Artists -->
    @if($artists->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Popular Devotional Artists') }}</h2>
                    <p class="section-subtitle">{{ __('Beloved bhajan singers, classical maestros & katha narrators') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="shelf-arrow-btn" data-shelf-scroll="left" aria-label="Scroll left"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                    <button type="button" class="shelf-arrow-btn" data-shelf-scroll="right" aria-label="Scroll right"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                    <a href="{{ route('client.artists') }}" class="section-link">{{ __('See All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                </div>
            </div>
            <div class="{{ $artists->count() > 6 ? 'shelf-row' : 'shelf-grid-fit' }}">
                @foreach($artists as $artist)
                    @include('client.partials.artist-card', ['artist' => $artist])
                @endforeach
            </div>
        </section>
    @endif

    <!-- 5. Featured Albums & Curated Playlists -->
    @if($featuredAlbums->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Featured Albums') }}</h2>
                    <p class="section-subtitle">{{ __('Complete devotional compilations & temple recordings') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="shelf-arrow-btn" data-shelf-scroll="left" aria-label="Scroll left"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                    <button type="button" class="shelf-arrow-btn" data-shelf-scroll="right" aria-label="Scroll right"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                    <a href="{{ route('client.albums') }}" class="section-link">{{ __('See All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                </div>
            </div>
            <div class="{{ $featuredAlbums->count() === 6 ? 'shelf-grid-6' : ($featuredAlbums->count() > 6 ? 'shelf-row' : 'shelf-grid-fit') }}">
                @foreach($featuredAlbums as $album)
                    @include('client.partials.album-card', ['album' => $album])
                @endforeach
            </div>
        </section>
    @endif

    @if($editorialPlaylists->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Divine Music Collections') }}</h2>
                    <p class="section-subtitle">{{ __('Handpicked spiritual playlists for every hour of the day') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('client.playlists') }}" class="section-link">{{ __('See All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                </div>
            </div>
            <div class="{{ $editorialPlaylists->count() === 4 ? 'shelf-grid-4' : ($editorialPlaylists->count() > 6 ? 'shelf-row' : 'shelf-grid-fit') }}">
                @foreach($editorialPlaylists as $playlist)
                    @include('client.partials.playlist-card', ['playlist' => $playlist])
                @endforeach
            </div>
        </section>
    @endif

    <!-- 6. Aartis, Mantras, Morning & Evening Shelves -->
    @foreach($audioShelves as $shelf)
        @if($shelf['tracks']->count() >= 3)
            @php
                $tCount = $shelf['tracks']->count();
                $shelfLayout = $tCount === 4 ? 'shelf-grid-4' : ($tCount === 6 ? 'shelf-grid-6' : ($tCount > 6 ? 'shelf-row' : 'shelf-grid-fit'));
            @endphp
            <section class="shelf-section">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">{{ $shelf['title'] }}</h2>
                        <p class="section-subtitle">{{ $shelf['subtitle'] }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($tCount > 6)
                            <button type="button" class="shelf-arrow-btn" data-shelf-scroll="left" aria-label="Scroll left"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                            <button type="button" class="shelf-arrow-btn" data-shelf-scroll="right" aria-label="Scroll right"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                        @endif
                        <button type="button" class="btn-ghost !py-1.5 !px-3 !text-xs" data-play-queue='@json($shelf['queueJson'])'>
                            <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i> {{ __('Play All') }}
                        </button>
                        @if($shelf['moreUrl'])
                            <a href="{{ $shelf['moreUrl'] }}" class="section-link">{{ __('See All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                        @endif
                    </div>
                </div>
                <div class="{{ $shelfLayout }}" data-track-list='@json($shelf['queueJson'])'>
                    @foreach($shelf['tracks'] as $track)
                        @include('client.partials.track-card', ['track' => $track])
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    <!-- 7. Live Aarti & Sacred Temples -->
    @if($liveTemples->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Sacred Temples & Daily Darshan') }}</h2>
                    <p class="section-subtitle">{{ __('Verified backend live stream status & daily temple aarti timings') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($liveTemples->count() > 4)
                        <button type="button" class="shelf-arrow-btn" data-shelf-scroll="left" aria-label="Scroll left"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                        <button type="button" class="shelf-arrow-btn" data-shelf-scroll="right" aria-label="Scroll right"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                    @endif
                    <a href="{{ route('client.live') }}" class="section-link">{{ __('View Schedules') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                </div>
            </div>
            <div class="{{ $liveTemples->count() > 4 ? 'shelf-row shelf-wide' : 'shelf-grid-fit shelf-wide' }}">
                @foreach($liveTemples as $temple)
                    <a href="{{ route('client.live') }}#temple-{{ $temple->slug }}" class="media-card no-underline">
                        <div class="card-art-wrap is-wide">
                            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($temple->thumbnail, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $temple->temple_name }}" loading="lazy" class="card-art-img">
                            @if($temple->isCurrentlyLive())
                                <span class="live-badge absolute top-2.5 left-2.5"><span class="live-badge-dot"></span> LIVE</span>
                            @else
                                <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-black/75 text-amber-200 text-[11px] font-bold">
                                    {{ $temple->schedule_label ?: 'Scheduled Aarti' }}
                                </span>
                            @endif
                        </div>
                        <div class="card-title">{{ $temple->temple_name }}</div>
                        <div class="card-meta">{{ $temple->location }} · {{ $temple->aarti_time }}</div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- 8. Devotional Music Videos & Katha -->
    @if($trendingVideos->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Music Videos') }} & {{ __('Series') }}</h2>
                    <p class="section-subtitle">{{ __('Sacred discourses, temple darshan videos & kirtans') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($trendingVideos->count() > 4)
                        <button type="button" class="shelf-arrow-btn" data-shelf-scroll="left" aria-label="Scroll left"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                        <button type="button" class="shelf-arrow-btn" data-shelf-scroll="right" aria-label="Scroll right"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                    @endif
                    <a href="{{ route('client.videos') }}" class="section-link">{{ __('See All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                </div>
            </div>
            <div class="{{ $trendingVideos->count() > 4 ? 'shelf-row shelf-wide' : 'shelf-grid-fit shelf-wide' }}">
                @foreach($trendingVideos as $ep)
                    @include('client.partials.video-card', ['episode' => $ep])
                @endforeach
            </div>
        </section>
    @endif

    <!-- 9. Deity & Tradition Collections -->
    @php
        $richDeityShelves = collect($deityShelves)->filter(fn ($d) => $d['tracks']->count() >= 3);
        $traditionHighlights = collect($deityShelves)
            ->filter(fn ($d) => $d['tracks']->isNotEmpty() && $d['tracks']->count() < 3)
            ->flatMap(fn ($d) => $d['tracks'])
            ->unique('id')
            ->values();
        $traditionQueue = $traditionHighlights->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
    @endphp
    @foreach($richDeityShelves as $dShelf)
        @php
            $dQueue = $dShelf['tracks']->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
            $dCount = $dShelf['tracks']->count();
            $dLayout = $dCount === 4 ? 'shelf-grid-4' : ($dCount === 6 ? 'shelf-grid-6' : ($dCount > 6 ? 'shelf-row' : 'shelf-grid-fit'));
        @endphp
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __($dShelf['title']) }}</h2>
                    <p class="section-subtitle">{{ __('Curated sacred chants & bhajans') }}</p>
                </div>
                <a href="{{ route('client.explore', ['deity' => $dShelf['slug']]) }}" class="section-link">{{ __('Explore') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
            </div>
            <div class="{{ $dLayout }}" data-track-list='@json($dQueue)'>
                @foreach($dShelf['tracks'] as $track)
                    @include('client.partials.track-card', ['track' => $track])
                @endforeach
            </div>
        </section>
    @endforeach

    @if($traditionHighlights->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Sacred Traditions & Deity Highlights') }}</h2>
                    <p class="section-subtitle">{{ __('Krishna, Ram, Hanuman, Mataji, Ganesh, Vishnu, Sai Baba, Jain & Sikh devotion') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($traditionHighlights->count() > 6)
                        <button type="button" class="shelf-arrow-btn" data-shelf-scroll="left" aria-label="Scroll left"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                        <button type="button" class="shelf-arrow-btn" data-shelf-scroll="right" aria-label="Scroll right"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                    @endif
                    <a href="{{ route('client.explore') }}" class="section-link">{{ __('Explore All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                </div>
            </div>
            <div class="{{ $traditionHighlights->count() > 6 ? 'shelf-row' : ($traditionHighlights->count() === 6 ? 'shelf-grid-6' : ($traditionHighlights->count() === 4 ? 'shelf-grid-4' : 'shelf-grid-fit')) }}" data-track-list='@json($traditionQueue)'>
                @foreach($traditionHighlights as $track)
                    @include('client.partials.track-card', ['track' => $track])
                @endforeach
            </div>
        </section>
    @endif
</div>

@guest
<script>
    (function renderGuestRecents() {
        try {
            const list = JSON.parse(localStorage.getItem('bhakti_recent_tracks_v2') || '[]');
            const wrap = document.getElementById('guestRecentShelf');
            const row = document.getElementById('guestRecentRow');
            if (!wrap || !row || !Array.isArray(list) || !list.length) return;
            wrap.classList.remove('hidden');
            row.innerHTML = '';
            row.dataset.trackList = JSON.stringify(list);
            list.slice(0, 8).forEach(item => {
                const card = document.createElement('article');
                card.className = 'media-card';
                card.innerHTML = `
                    <div class="card-art-wrap">
                        <img src="${item.thumbnail || ''}" alt="" class="card-art-img" loading="lazy">
                        <button type="button" class="card-play-fab" aria-label="Play"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 3 20 12 6 21 6 3"></polygon></svg></button>
                    </div>
                    <div class="card-title cursor-pointer"></div>
                    <div class="card-meta"></div>
                `;
                card.querySelector('img').alt = item.title;
                card.querySelector('.card-title').textContent = item.title;
                card.querySelector('.card-meta').textContent = item.artist || 'Aasthavani';
                card.querySelector('.card-play-fab').dataset.playTrack = JSON.stringify(item);
                card.querySelector('.card-title').dataset.playTrack = JSON.stringify(item);
                row.appendChild(card);
            });
        } catch {}
    })();
</script>
@endguest
@endsection
