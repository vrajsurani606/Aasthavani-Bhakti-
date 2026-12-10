@php
    $locale = $currentLocale ?? 'gu';
    $user = Auth::user();
    $favTrackIds = $user
        ? $user->favorites()->where('favoritable_type', 'audio_track')->pluck('favoritable_id')->all()
        : [];
    $userPlaylists = $user
        ? $user->playlists()->select('id', 'title', 'slug')->latest()->get()
        : collect();
    $unreadNotifications = \App\Models\PushNotification::where('status', 'sent')
        ->when($user, fn ($q) => $q->where(fn ($sub) => $sub->where('target_type', 'all')->orWhere(fn ($i) => $i->where('target_type', 'individual')->where('target_user_id', $user->id))))
        ->latest('sent_at')
        ->limit(5)
        ->get();

    $seo = app(\App\Services\Seo\SeoService::class)->resolveForRequest(request(), array_filter([
        'title' => trim($__env->yieldContent('title')),
        'description' => trim($__env->yieldContent('meta_description')),
        'keywords' => trim($__env->yieldContent('meta_keywords')),
        'image' => trim($__env->yieldContent('og_image')),
    ]));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="keywords" content="{{ $seo['keywords'] }}">
    <meta name="robots" content="{{ $seo['robots'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    @if(!empty($seo['google_verification']))
        <meta name="google-site-verification" content="{{ $seo['google_verification'] }}">
    @endif
    <meta property="og:site_name" content="{{ $seo['site_name'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:image" content="{{ $seo['image'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:type" content="{{ $seo['og_type'] }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    <meta name="twitter:image" content="{{ $seo['image'] }}">
    <link rel="alternate" type="text/plain" title="LLMs Context" href="{{ url('/llms.txt') }}">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ url('/sitemap.xml') }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}">
    @foreach($seo['json_ld'] as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endforeach

    <script>
        (function () {
            try {
                if (localStorage.getItem('bhakti_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    @php
        $viteManifestPath = public_path('build/manifest.json');
        $viteManifest = file_exists($viteManifestPath) ? json_decode(file_get_contents($viteManifestPath), true) : [];
        $viteCssFile = $viteManifest['resources/css/app.css']['file'] ?? null;
        $viteJsFile = $viteManifest['resources/js/app.js']['file'] ?? null;
    @endphp
    @if($viteCssFile && $viteJsFile)
        <link rel="stylesheet" href="{{ asset('build/' . $viteCssFile) }}">
        <script type="module" src="{{ asset('build/' . $viteJsFile) }}"></script>
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @yield('styles')
</head>
<body>
<div class="app-shell">
    <!-- Sacred Aastha Portal Greeting Strip -->
    <div class="aastha-top-strip">
        <div class="bhakti-container aastha-strip-inner">
            <div class="flex items-center gap-2 min-w-0">
                <span class="font-bold text-amber-200">ॐ</span>
                <span class="truncate">{{ __('Sanatan Aastha Portal') }}</span>
            </div>
            <div class="aastha-strip-secondary flex items-center gap-4 shrink-0 text-xs font-semibold">
                <a href="{{ route('client.aartis') }}" class="text-white/90 hover:text-white no-underline">{{ __('Aartis') }}</a>
                <span class="opacity-40">•</span>
                <a href="{{ route('client.chalisa') }}" class="text-white/90 hover:text-white no-underline">{{ __('Chalisa') }}</a>
                <span class="opacity-40">•</span>
                <a href="{{ route('client.mantras') }}" class="text-white/90 hover:text-white no-underline">{{ __('Mantras') }}</a>
                <span class="opacity-40">•</span>
                <a href="{{ route('client.live') }}" class="text-amber-200 hover:text-white no-underline font-bold">{{ __('Live Darshan') }}</a>
            </div>
        </div>
    </div>

    <!-- Majestic Single-Tier Editorial Header -->
    <header class="app-header" aria-label="{{ __('Main Navigation') }}">
        <div class="bhakti-container header-primary-row">
            <div class="flex items-center gap-4 min-w-0">
                <a href="{{ route('client.home') }}" class="brand-lockup">
                    <img src="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}" alt="{{ __('Bhakti Stream') }}" class="brand-mark !p-0 !bg-transparent object-cover border border-amber-500/35">
                    <div class="flex flex-col">
                        <span class="brand-wordmark">{{ __('Bhakti Stream') }}</span>
                        <span class="brand-tagline hidden sm:block">{{ __('Live Darshan') }} · {{ __('Bhajans') }}</span>
                    </div>
                </a>

                <nav class="header-nav" aria-label="Primary Navigation">
                    <a href="{{ route('client.home') }}" class="topnav-link" data-nav-match="/">{{ __('Home') }}</a>

                    <div class="relative">
                        <button type="button" onclick="toggleMusicMenu(event)" class="topnav-link" aria-haspopup="true">
                            <span>{{ __('Music') }}</span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                        </button>
                        <div id="clientMusicMenu" class="hidden absolute left-0 mt-2 w-64 rounded-2xl surface-popover p-2 z-50 grid grid-cols-2 gap-1">
                            <a href="{{ route('client.bhajans') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-ink-2 hover:bg-black/5 no-underline"><i data-lucide="music" class="w-3.5 h-3.5 text-accent"></i>{{ __('Bhajans') }}</a>
                            <a href="{{ route('client.aartis') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-ink-2 hover:bg-black/5 no-underline"><i data-lucide="flame" class="w-3.5 h-3.5 text-accent"></i>{{ __('Aartis') }}</a>
                            <a href="{{ route('client.mantras') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-ink-2 hover:bg-black/5 no-underline"><i data-lucide="sparkles" class="w-3.5 h-3.5 text-accent"></i>{{ __('Mantras') }}</a>
                            <a href="{{ route('client.stotras') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-ink-2 hover:bg-black/5 no-underline"><i data-lucide="scroll-text" class="w-3.5 h-3.5 text-accent"></i>{{ __('Stotras') }}</a>
                            <a href="{{ route('client.chalisa') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-ink-2 hover:bg-black/5 no-underline"><i data-lucide="book-open" class="w-3.5 h-3.5 text-accent"></i>{{ __('Chalisa') }}</a>
                            <a href="{{ route('client.albums') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-ink-2 hover:bg-black/5 no-underline"><i data-lucide="disc-3" class="w-3.5 h-3.5 text-accent"></i>{{ __('Albums') }}</a>
                            <a href="{{ route('client.playlists') }}" class="col-span-2 flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-ink-2 hover:bg-black/5 no-underline border-t border-theme mt-1 pt-2"><i data-lucide="list-music" class="w-3.5 h-3.5 text-accent"></i>{{ __('Playlists') }}</a>
                        </div>
                    </div>

                    <a href="{{ route('client.explore') }}" class="topnav-link" data-nav-match="/explore">{{ __('Explore') }}</a>
                    <a href="{{ route('client.live') }}" class="topnav-link" data-nav-match="/live">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>{{ __('Live Aarti') }}
                    </a>
                    <a href="{{ route('client.videos') }}" class="topnav-link" data-nav-match="/videos">{{ __('Music Videos') }}</a>
                    <a href="{{ route('client.artists') }}" class="topnav-link" data-nav-match="/artists">{{ __('Artists') }}</a>
                    <a href="{{ route('client.library') }}" class="topnav-link" data-nav-match="/library">{{ __('My Library') }}</a>
                </nav>
            </div>

            <div class="flex items-center gap-2 flex-1 justify-end min-w-0">
                <div class="topbar-search-wrap">
                    <i data-lucide="search" class="topbar-search-icon"></i>
                    <input
                        type="search"
                        id="globalSearchInput"
                        class="topbar-search-input"
                        value="{{ request('q') }}"
                        placeholder="{{ __('Search Bhajan, Katha, Saints...') }}"
                        aria-label="{{ __('Search') }}"
                        autocomplete="off"
                    >
                    <div id="globalSearchSuggest" class="search-suggest-dropdown" role="listbox"></div>
                </div>

                <a href="{{ route('client.pricing') }}" class="header-vip-cta">
                    <i data-lucide="crown" class="w-3.5 h-3.5"></i>
                    <span>{{ __('VIP Membership') }}</span>
                </a>

                <!-- Theme Switcher -->
                <button type="button" onclick="toggleBhaktiTheme()" class="player-icon-btn border border-theme shrink-0" title="Switch Theme" aria-label="Switch Theme">
                    <i data-lucide="moon" class="w-4 h-4 theme-icon-moon"></i>
                    <i data-lucide="sun" class="w-4 h-4 theme-icon-sun hidden"></i>
                </button>

                <!-- Language Selector -->
                <div class="relative shrink-0">
                    <button type="button" onclick="toggleClientLangMenu(event)" class="btn-ghost !px-2 sm:!px-3 !py-1.5 !text-xs" aria-label="{{ __('Language') }}">
                        <i data-lucide="globe" class="w-4 h-4 text-accent"></i>
                        <span class="hidden sm:inline">{{ ['gu' => 'ગુજરાતી', 'hi' => 'हिन्दी', 'sa' => 'संस्कृतम्', 'en' => 'English'][$locale] ?? 'ગુજરાતી' }}</span>
                        <i data-lucide="chevron-down" class="w-3 h-3 hidden sm:inline"></i>
                    </button>
                    <div id="clientLangMenu" class="hidden absolute right-0 mt-2 w-40 rounded-xl surface-popover p-1.5 z-50">
                        <a href="{{ route('locale.switch', 'gu') }}" data-no-pjax class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold no-underline {{ $locale === 'gu' ? 'badge-soft !rounded-lg' : 'text-ink-2 hover:bg-black/5' }}">ગુજરાતી @if($locale==='gu')<i data-lucide="check" class="w-3.5 h-3.5"></i>@endif</a>
                        <a href="{{ route('locale.switch', 'hi') }}" data-no-pjax class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold no-underline {{ $locale === 'hi' ? 'badge-soft !rounded-lg' : 'text-ink-2 hover:bg-black/5' }}">हिन्दी @if($locale==='hi')<i data-lucide="check" class="w-3.5 h-3.5"></i>@endif</a>
                        <a href="{{ route('locale.switch', 'sa') }}" data-no-pjax class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold no-underline {{ $locale === 'sa' ? 'badge-soft !rounded-lg' : 'text-ink-2 hover:bg-black/5' }}">संस्कृतम् @if($locale==='sa')<i data-lucide="check" class="w-3.5 h-3.5"></i>@endif</a>
                        <a href="{{ route('locale.switch', 'en') }}" data-no-pjax class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold no-underline {{ $locale === 'en' ? 'badge-soft !rounded-lg' : 'text-ink-2 hover:bg-black/5' }}">English @if($locale==='en')<i data-lucide="check" class="w-3.5 h-3.5"></i>@endif</a>
                    </div>
                </div>

                <!-- Notifications Popover -->
                <div class="relative hidden sm:block shrink-0">
                    <button type="button" onclick="toggleNotifMenu(event)" class="player-icon-btn border border-theme" aria-label="{{ __('Notifications') }}">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                    </button>
                    <div id="clientNotifMenu" class="hidden absolute right-0 mt-2 w-80 rounded-2xl surface-popover p-3 z-50">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-theme">
                            <span class="text-xs font-bold uppercase tracking-wider text-ink-2">{{ __('Notifications') }}</span>
                            <a href="{{ route('client.live') }}" class="text-xs text-accent font-semibold no-underline">{{ __('Live Aarti') }}</a>
                        </div>
                        @forelse($unreadNotifications as $notif)
                            <div class="p-2 rounded-lg hover:bg-black/5 mb-1">
                                <div class="text-xs font-bold text-ink">{{ $notif->title }}</div>
                                <div class="text-[11px] text-ink-muted mt-0.5 line-clamp-2">{{ $notif->body }}</div>
                            </div>
                        @empty
                            <div class="py-4 text-center text-xs text-ink-muted">No new alerts right now.</div>
                        @endforelse
                    </div>
                </div>

                <!-- Profile / Login CTA -->
                @if($user)
                    <a href="{{ route('client.profile') }}" class="btn-ghost !px-3 !py-1.5 !text-xs no-underline shrink-0">
                        <i data-lucide="user-circle" class="w-4 h-4 text-accent"></i>
                        <span class="max-w-[110px] truncate hidden sm:inline">{{ $user->name ?: 'Devotee' }}</span>
                        @if($user->isVip())
                            <span class="badge-vip">VIP</span>
                        @endif
                    </a>
                @else
                    <button type="button" onclick="openLoginModal()" class="btn-accent !px-2.5 sm:!px-3.5 !py-1.5 !text-xs shrink-0 whitespace-nowrap">
                        <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Login / OTP') }}</span>
                    </button>
                @endif

                <button type="button" onclick="openMobileMoreSheet()" class="player-icon-btn mobile-more-trigger border border-theme shrink-0" aria-label="Menu">
                    <i data-lucide="menu" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content Column -->
    <div class="app-main-wrap">
        <main id="bhaktiPageOutlet" class="flex-1 transition-opacity duration-150">
            @yield('content')

            <!-- Global Footer -->
            <footer class="border-t border-theme mt-10 py-8 text-xs text-ink-muted bhakti-container">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                    <div>
                        <div class="flex items-center gap-3 mb-3">
                            <img src="{{ asset('images/brand/aasthavani-logo-3d.jpg') }}" alt="Aasthavani 3D Logo" class="h-12 w-auto rounded-xl object-cover border border-amber-500/30 shadow-md">
                            <span class="font-display font-bold text-sm text-ink sr-only">{{ __('Bhakti Stream') }}</span>
                        </div>
                        <p class="text-ink-muted leading-relaxed max-w-sm">
                            Sanatan devotional music, sacred mantras, temple aarti schedules, and spiritual discourse streaming.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <a href="{{ route('client.bhajans') }}" class="text-ink-2 hover:text-accent no-underline">{{ __('Bhajans') }}</a>
                        <a href="{{ route('client.aartis') }}" class="text-ink-2 hover:text-accent no-underline">{{ __('Aartis') }}</a>
                        <a href="{{ route('client.mantras') }}" class="text-ink-2 hover:text-accent no-underline">{{ __('Mantras') }}</a>
                        <a href="{{ route('client.live') }}" class="text-ink-2 hover:text-accent no-underline">{{ __('Live Aarti') }}</a>
                        <a href="{{ route('client.artists') }}" class="text-ink-2 hover:text-accent no-underline">{{ __('Artists') }}</a>
                        <a href="{{ route('client.playlists') }}" class="text-ink-2 hover:text-accent no-underline">{{ __('Playlists') }}</a>
                    </div>
                    <div class="flex flex-wrap md:justify-end gap-4">
                        <a href="{{ route('client.about') }}" class="text-ink-muted hover:text-ink no-underline">{{ __('About Us') }}</a>
                        <a href="{{ route('client.privacy') }}" class="text-ink-muted hover:text-ink no-underline">{{ __('Privacy Policy') }}</a>
                        <a href="{{ route('client.terms') }}" class="text-ink-muted hover:text-ink no-underline">{{ __('Terms & Conditions') }}</a>
                        <a href="{{ route('client.refund') }}" class="text-ink-muted hover:text-ink no-underline">{{ __('Refund Policy') }}</a>
                    </div>
                </div>
                <div class="border-t border-theme mt-6 pt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[11px] text-ink-muted">
                    <div>
                        <strong class="text-ink">PARTH INFOTECH</strong> (Proprietor: PARTHKUMAR AMARATBHAI JOSHI) &bull;
                        <span class="font-mono text-ink">GSTIN: 24CTYPJ4058C1ZH</span>
                    </div>
                    <div>
                        First Floor, Shop No 3G, 3F, M H Desai Complex, Deodar, Dist: Vav Tharad, Gujarat - 385330
                    </div>
                </div>
            </footer>
        </main>
    </div>
</div>

<!-- Persistent Global Audio Element -->
<audio id="globalAudioEl" preload="metadata"></audio>

<!-- Floating Bottom-Right Now-Playing Popup (Supports Active Music + Video / Live PiP) -->
<section id="floatingPlayerPopup" class="floating-player-popup" aria-label="Now Playing Popup">
    <div class="popup-header-strip">
        <div class="flex items-center gap-2 min-w-0">
            <div class="eq-bars is-paused shrink-0" data-eq-bars><span></span><span></span><span></span></div>
            <span id="popupStatusLabel" class="text-[11px] font-extrabold uppercase tracking-wider text-accent truncate">Now Playing</span>
            <span id="popupLiveBadge" class="live-badge !hidden !py-0.5 !px-2 !text-[10px]"><span class="live-badge-dot"></span>LIVE</span>
        </div>
        <div class="flex items-center gap-0.5 shrink-0">
            <button type="button" data-audio-only-ctl onclick="window.BhaktiPlayer?.toggleDrawer('lyrics')" class="player-icon-btn !w-7 !h-7" title="Lyrics">
                <i data-lucide="mic" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" data-audio-only-ctl onclick="window.BhaktiPlayer?.toggleDrawer('queue')" class="player-icon-btn !w-7 !h-7" title="Queue">
                <i data-lucide="list-ordered" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" data-audio-only-ctl onclick="window.BhaktiPlayer?.openExpanded()" class="player-icon-btn !w-7 !h-7" title="Expand Player">
                <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
            </button>
            <a id="popupVideoFullLink" href="#" class="!hidden player-icon-btn !w-7 !h-7 no-underline" title="Open Full Video">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            </a>
            <button type="button" onclick="window.BhaktiPlayer?.toggleMinimizePopup()" class="player-icon-btn !w-7 !h-7" title="Minimize / Restore" aria-label="Minimize or Restore">
                <i id="popupMinIcon" data-lucide="chevron-down" class="w-4 h-4"></i>
            </button>
            <button type="button" onclick="window.BhaktiPlayer?.closePopup()" class="player-icon-btn !w-7 !h-7" title="Close Player" aria-label="Close Player">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    <!-- Active Video / Live Darshan Mini Screen (Visible when video plays in background) -->
    <div id="popupVideoWrap" class="popup-video-wrap !hidden">
        <video id="popupVideoEl" controls playsinline class="w-full aspect-video bg-black block"></video>
    </div>

    <!-- Track / Video Info & Controls Body -->
    <div class="popup-audio-body">
        <div class="flex items-center gap-3 min-w-0">
            <button type="button" onclick="window.BhaktiPlayer?.handlePopupThumbClick()" class="relative shrink-0 cursor-pointer border-0 bg-transparent p-0" aria-label="Open player">
                <img id="popupThumbImg" data-player-art src="{{ asset('images/art/aarti-thali.jpg') }}" alt="Track cover" class="w-12 h-12 rounded-xl object-cover border border-theme">
            </button>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 min-w-0">
                    <div id="popupTitleText" data-player-title class="text-sm font-bold text-ink truncate cursor-pointer hover:text-accent" onclick="window.BhaktiPlayer?.handlePopupThumbClick()">Select a Bhajan or Aarti</div>
                    <span data-player-loading style="display:none;" class="w-3 h-3 rounded-full border-2 border-amber-500 border-t-transparent animate-spin shrink-0"></span>
                </div>
                <div id="popupSubtitleText" data-player-artist class="text-xs text-ink-muted truncate">Aasthavani</div>
            </div>

            <!-- Compact controls shown when minimized -->
            <div class="popup-compact-controls items-center gap-1 shrink-0">
                <button type="button" onclick="window.BhaktiPlayer?.toggleActiveMedia()" class="player-play-btn !w-9 !h-9" aria-label="Play or Pause">
                    <span data-player-play-icon><i data-lucide="play" class="w-4 h-4 fill-current"></i></span>
                    <span data-player-pause-icon style="display:none;"><i data-lucide="pause" class="w-4 h-4 fill-current"></i></span>
                </button>
                <button type="button" data-audio-only-ctl onclick="window.BhaktiPlayer?.next()" class="player-icon-btn !w-8 !h-8" title="Next">
                    <i data-lucide="skip-forward" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Audio favorite/playlist buttons when expanded -->
            <div data-audio-only-ctl class="popup-full-controls flex items-center gap-0.5 shrink-0">
                <button type="button" data-player-fav onclick="window.BhaktiPlayer?.currentTrack && window.BhaktiPlayer.toggleFavorite('audio_track', window.BhaktiPlayer.currentTrack.id)" class="player-icon-btn !w-8 !h-8" title="Favorite">
                    <i data-lucide="heart" class="w-4 h-4"></i>
                </button>
                <button type="button" onclick="window.BhaktiPlayer?.currentTrack && window.BhaktiPlayer.openPlaylistPicker(window.BhaktiPlayer.currentTrack.id)" class="player-icon-btn !w-8 !h-8" title="Add to playlist">
                    <i data-lucide="list-plus" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- Audio Progress + Playback Row -->
        <div id="popupAudioControlsWrap" class="popup-full-controls mt-3 space-y-2.5">
            <div class="flex items-center gap-2">
                <span data-player-current class="text-[11px] font-semibold text-ink-muted tabular-nums w-8 text-right">0:00</span>
                <input type="range" data-player-seek min="0" max="100" value="0" step="0.2" oninput="window.BhaktiPlayer?.seekPercent(this.value)" class="range-slider flex-1" aria-label="Seek">
                <span data-player-duration class="text-[11px] font-semibold text-ink-muted tabular-nums w-8">0:00</span>
            </div>

            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1">
                    <button type="button" data-player-speed onclick="window.BhaktiPlayer?.cycleSpeed()" class="px-2 py-1 rounded-md text-[11px] font-bold text-ink-2 hover:bg-black/5" title="Playback Speed">1x</button>
                    <button type="button" data-player-shuffle onclick="window.BhaktiPlayer?.toggleShuffle()" class="player-icon-btn !w-8 !h-8" title="Shuffle">
                        <i data-lucide="shuffle" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="window.BhaktiPlayer?.prev()" class="player-icon-btn !w-8 !h-8" title="Previous">
                        <i data-lucide="skip-back" class="w-4 h-4"></i>
                    </button>
                    <button type="button" onclick="window.BhaktiPlayer?.togglePlay()" class="player-play-btn !w-10 !h-10" aria-label="Play or Pause">
                        <span data-player-play-icon><i data-lucide="play" class="w-4 h-4 fill-current"></i></span>
                        <span data-player-pause-icon style="display:none;"><i data-lucide="pause" class="w-4 h-4 fill-current"></i></span>
                    </button>
                    <button type="button" onclick="window.BhaktiPlayer?.next()" class="player-icon-btn !w-8 !h-8" title="Next">
                        <i data-lucide="skip-forward" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="flex items-center gap-1">
                    <button type="button" data-player-repeat onclick="window.BhaktiPlayer?.cycleRepeat()" class="player-icon-btn !w-8 !h-8" title="Repeat">
                        <i data-lucide="repeat" class="w-3.5 h-3.5"></i>
                    </button>
                    <button type="button" data-player-mute-btn onclick="window.BhaktiPlayer?.toggleMute()" class="player-icon-btn !w-8 !h-8" title="Mute">
                        <i data-lucide="volume-2" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mobile Bottom Navigation -->
<nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
    <a href="{{ route('client.home') }}" class="mobile-nav-item" data-nav-match="/">
        <i data-lucide="home" class="w-5 h-5"></i><span>{{ __('Home') }}</span>
    </a>
    <a href="{{ route('client.explore') }}" class="mobile-nav-item" data-nav-match="/explore">
        <i data-lucide="compass" class="w-5 h-5"></i><span>{{ __('Explore') }}</span>
    </a>
    <a href="{{ route('client.live') }}" class="mobile-nav-item" data-nav-match="/live">
        <i data-lucide="radio" class="w-5 h-5"></i><span>{{ __('Live Aarti') }}</span>
    </a>
    <a href="{{ route('client.search') }}" class="mobile-nav-item" data-nav-match="/search">
        <i data-lucide="search" class="w-5 h-5"></i><span>{{ __('Search') }}</span>
    </a>
    <a href="{{ route('client.library') }}" class="mobile-nav-item" data-nav-match="/library">
        <i data-lucide="library" class="w-5 h-5"></i><span>{{ __('My Library') }}</span>
    </a>
</nav>

<!-- Mobile More Navigation Sheet -->
<div id="mobileMoreModal" class="bhakti-modal-backdrop" onclick="if(event.target===this) closeMobileMoreSheet()">
    <div class="bhakti-modal-card max-w-md">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-display text-lg font-bold text-ink">{{ __('Browse All') }}</h3>
            <button type="button" onclick="closeMobileMoreSheet()" class="player-icon-btn"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div class="grid grid-cols-2 gap-2.5 text-sm">
            <a href="{{ route('client.bhajans') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="music" class="w-4 h-4 text-accent"></i>{{ __('Bhajans') }}</a>
            <a href="{{ route('client.aartis') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="flame" class="w-4 h-4 text-accent"></i>{{ __('Aartis') }}</a>
            <a href="{{ route('client.mantras') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="sparkles" class="w-4 h-4 text-accent"></i>{{ __('Mantras') }}</a>
            <a href="{{ route('client.stotras') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="scroll-text" class="w-4 h-4 text-accent"></i>{{ __('Stotras') }}</a>
            <a href="{{ route('client.chalisa') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="book-open" class="w-4 h-4 text-accent"></i>{{ __('Chalisa') }}</a>
            <a href="{{ route('client.videos') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="clapperboard" class="w-4 h-4 text-accent"></i>{{ __('Music Videos') }}</a>
            <a href="{{ route('client.artists') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="mic-2" class="w-4 h-4 text-accent"></i>{{ __('Artists') }}</a>
            <a href="{{ route('client.albums') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="disc-3" class="w-4 h-4 text-accent"></i>{{ __('Albums') }}</a>
            <a href="{{ route('client.playlists') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="list-music" class="w-4 h-4 text-accent"></i>{{ __('Playlists') }}</a>
            <a href="{{ route('client.pricing') }}" onclick="closeMobileMoreSheet()" class="btn-ghost !justify-start no-underline"><i data-lucide="crown" class="w-4 h-4 text-accent"></i>{{ __('VIP Membership') }}</a>
        </div>
    </div>
</div>

<!-- Queue & Lyrics Side Drawer -->
<aside id="playerSideDrawer" class="player-drawer" aria-label="Queue and Lyrics">
    <div class="flex items-center justify-between px-4 py-3 border-b border-theme">
        <h4 id="playerDrawerTitle" class="font-display text-sm font-bold text-ink">Up Next</h4>
        <div class="flex items-center gap-1">
            <button type="button" onclick="window.BhaktiPlayer?.clearQueue()" class="text-xs font-semibold text-ink-muted hover:text-ink px-2 py-1">Clear</button>
            <button type="button" onclick="window.BhaktiPlayer?.closeDrawer()" class="player-icon-btn"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    </div>
    <div id="playerDrawerBody" class="flex-1 overflow-y-auto p-3 space-y-1"></div>
</aside>

<!-- Expanded Fullscreen Player -->
<div id="expandedPlayer" class="expanded-player" role="dialog" aria-label="Expanded Audio Player">
    <div id="expandedBackdrop" class="expanded-player-backdrop"></div>
    <div class="relative z-10 flex flex-col h-full max-w-6xl mx-auto w-full p-5 sm:p-8">
        <div class="flex items-center justify-between mb-6">
            <button type="button" onclick="window.BhaktiPlayer?.closeExpanded()" class="px-3.5 py-2 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold inline-flex items-center gap-2">
                <i data-lucide="chevron-down" class="w-4 h-4"></i><span>Minimize</span>
            </button>
            <div class="flex items-center gap-2">
                <div class="eq-bars is-paused" data-eq-bars><span></span><span></span><span></span></div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-300">Now Playing</span>
            </div>
            <button type="button" onclick="window.BhaktiPlayer?.closeExpanded(); window.BhaktiPlayer?.toggleDrawer('queue')" class="px-3.5 py-2 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold inline-flex items-center gap-2">
                <i data-lucide="list-ordered" class="w-4 h-4"></i><span>Queue</span>
            </button>
        </div>

        <div class="flex-1 grid grid-cols-1 lg:grid-cols-2 gap-8 items-center overflow-y-auto py-2">
            <div class="flex flex-col items-center text-center">
                <img data-player-art src="" alt="Album artwork" class="w-64 h-64 sm:w-80 sm:h-80 rounded-2xl object-cover shadow-2xl border border-white/15 mb-6">
                <h2 data-player-title class="font-display text-2xl sm:text-3xl font-extrabold !text-white mb-1"></h2>
                <p data-player-artist class="text-sm text-amber-300 font-semibold mb-6"></p>

                <div class="w-full max-w-md space-y-4">
                    <div class="flex items-center gap-3">
                        <span data-player-current class="text-xs text-slate-300 tabular-nums">0:00</span>
                        <input type="range" data-player-seek min="0" max="100" value="0" step="0.2" oninput="window.BhaktiPlayer?.seekPercent(this.value)" class="range-slider flex-1">
                        <span data-player-duration class="text-xs text-slate-300 tabular-nums">0:00</span>
                    </div>
                    <div class="flex items-center justify-center gap-5">
                        <button type="button" data-player-shuffle onclick="window.BhaktiPlayer?.toggleShuffle()" class="player-icon-btn !text-white/80"><i data-lucide="shuffle" class="w-5 h-5"></i></button>
                        <button type="button" onclick="window.BhaktiPlayer?.prev()" class="player-icon-btn !w-11 !h-11 !text-white"><i data-lucide="skip-back" class="w-6 h-6"></i></button>
                        <button type="button" onclick="window.BhaktiPlayer?.togglePlay()" class="player-play-btn !w-14 !h-14">
                            <span data-player-play-icon><i data-lucide="play" class="w-6 h-6 fill-current"></i></span>
                            <span data-player-pause-icon style="display:none;"><i data-lucide="pause" class="w-6 h-6 fill-current"></i></span>
                        </button>
                        <button type="button" onclick="window.BhaktiPlayer?.next()" class="player-icon-btn !w-11 !h-11 !text-white"><i data-lucide="skip-forward" class="w-6 h-6"></i></button>
                        <button type="button" data-player-repeat onclick="window.BhaktiPlayer?.cycleRepeat()" class="player-icon-btn !text-white/80"><i data-lucide="repeat" class="w-5 h-5"></i></button>
                    </div>
                </div>
            </div>

            <div class="bg-black/35 border border-white/10 rounded-2xl p-6 max-h-[440px] overflow-y-auto backdrop-blur-md">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-display text-sm font-bold uppercase tracking-wider text-amber-300">Sacred Lyrics & Slokas</h3>
                    <button type="button" data-player-speed onclick="window.BhaktiPlayer?.cycleSpeed()" class="px-2.5 py-1 rounded-lg bg-white/10 text-xs font-bold text-white">1x</button>
                </div>
                <div id="expandedLyricsBody" class="whitespace-pre-line text-base leading-8 text-slate-100"></div>
            </div>
        </div>
    </div>
</div>

<!-- Add to Playlist Modal -->
<div id="addToPlaylistModal" class="bhakti-modal-backdrop" onclick="if(event.target===this) this.classList.remove('is-open')">
    <div class="bhakti-modal-card">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-display text-lg font-bold text-ink">Add to Playlist</h3>
            <button type="button" onclick="document.getElementById('addToPlaylistModal').classList.remove('is-open')" class="player-icon-btn"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div class="space-y-2 max-h-60 overflow-y-auto mb-4">
            @forelse($userPlaylists as $upl)
                <button type="button" onclick="window.BhaktiPlayer?.addTrackToPlaylist({{ $upl->id }})" class="w-full flex items-center justify-between px-4 py-3 rounded-xl surface-elevated hover:border-amber-500 text-left text-sm font-semibold text-ink">
                    <span>{{ $upl->title }}</span>
                    <i data-lucide="plus" class="w-4 h-4 text-accent"></i>
                </button>
            @empty
                <p class="text-xs text-ink-muted py-2">You have not created any personal playlists yet.</p>
            @endforelse
        </div>
        <a href="{{ route('client.playlists') }}" onclick="document.getElementById('addToPlaylistModal').classList.remove('is-open')" class="btn-accent w-full no-underline">Manage Playlists</a>
    </div>
</div>

<!-- OTP Authentication Modal -->
<div id="otpAuthModal" class="bhakti-modal-backdrop" onclick="if(event.target===this) closeLoginModal()">
    <div class="bhakti-modal-card">
        <button type="button" onclick="closeLoginModal()" class="player-icon-btn !absolute top-4 right-4"><i data-lucide="x" class="w-5 h-5"></i></button>
        <div class="text-center mb-6">
            <img src="{{ asset('images/brand/aasthavani-logo-3d.jpg') }}" alt="Aasthavani 3D Logo" class="h-16 w-auto mx-auto mb-3 rounded-2xl object-cover border border-amber-500/35 shadow-lg">
            <h3 class="font-display text-xl font-extrabold text-ink">{{ __('Login / OTP') }}</h3>
            <p class="text-xs text-accent mt-1">Secure 6-digit OTP verification</p>
        </div>

        <div id="otpStepPhone">
            <label class="block text-xs font-semibold text-ink-2 mb-2">10-Digit Mobile Number</label>
            <div class="flex gap-2 mb-4">
                <input type="text" id="inputCountryCode" value="+91" readonly class="field-input !w-16 text-center font-bold">
                <input type="tel" id="inputPhoneNum" maxlength="10" inputmode="numeric" placeholder="9876543210" class="field-input flex-1">
            </div>
            <p id="otpSendError" class="hidden text-xs text-red-600 mb-3 text-center"></p>
            <button type="button" onclick="sendOtpRequest()" class="btn-accent w-full">Send OTP</button>
        </div>

        <div id="otpStepVerify" style="display:none;">
            <p class="text-xs text-ink-2 text-center mb-4">Enter the 6-digit OTP sent to <strong id="displayTargetPhone" class="text-accent"></strong></p>
            <input type="text" id="inputOtpCode" maxlength="6" inputmode="numeric" placeholder="••••••" class="field-input text-center text-2xl font-extrabold tracking-[0.5em] py-3 mb-4">
            <p id="otpVerifyError" class="hidden text-xs text-red-600 mb-3 text-center"></p>
            <button type="button" onclick="verifyOtpRequest()" class="btn-accent w-full">Verify & Login</button>
            <div class="flex items-center justify-between mt-3 text-xs">
                <button type="button" onclick="document.getElementById('otpStepVerify').style.display='none'; document.getElementById('otpStepPhone').style.display='block';" class="text-accent font-semibold">Change number</button>
                <button type="button" onclick="sendOtpRequest(true)" class="text-ink-muted font-semibold">Resend OTP</button>
            </div>
        </div>
    </div>
</div>

<div id="bhaktiToastStack" class="bhakti-toast-stack" aria-live="polite"></div>

<script>
    window.__BHAKTI_CONFIG__ = {
        baseUrl: @json(url('/')),
        defaultCover: @json(asset('images/art/aarti-thali.jpg')),
        isAuthenticated: @json((bool) $user),
        favoriteTrackIds: @json($favTrackIds),
    };

    function syncThemeIcons() {
        const isDark = document.documentElement.classList.contains('dark');
        document.querySelectorAll('.theme-icon-moon').forEach(el => el.classList.toggle('hidden', isDark));
        document.querySelectorAll('.theme-icon-sun').forEach(el => el.classList.toggle('hidden', !isDark));
    }

    function toggleBhaktiTheme() {
        const isDark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('bhakti_theme', isDark ? 'dark' : 'light'); } catch (e) {}
        syncThemeIcons();
    }

    document.addEventListener('DOMContentLoaded', syncThemeIcons);

    function toggleMusicMenu(e) {
        e.stopPropagation();
        document.getElementById('clientLangMenu')?.classList.add('hidden');
        document.getElementById('clientNotifMenu')?.classList.add('hidden');
        document.getElementById('clientMusicMenu')?.classList.toggle('hidden');
    }

    function toggleClientLangMenu(e) {
        e.stopPropagation();
        document.getElementById('clientNotifMenu')?.classList.add('hidden');
        document.getElementById('clientMusicMenu')?.classList.add('hidden');
        document.getElementById('clientLangMenu')?.classList.toggle('hidden');
    }

    function toggleNotifMenu(e) {
        e.stopPropagation();
        document.getElementById('clientLangMenu')?.classList.add('hidden');
        document.getElementById('clientMusicMenu')?.classList.add('hidden');
        document.getElementById('clientNotifMenu')?.classList.toggle('hidden');
    }

    document.addEventListener('click', () => {
        document.getElementById('clientLangMenu')?.classList.add('hidden');
        document.getElementById('clientNotifMenu')?.classList.add('hidden');
        document.getElementById('clientMusicMenu')?.classList.add('hidden');
    });

    function openMobileMoreSheet() { document.getElementById('mobileMoreModal')?.classList.add('is-open'); }
    function closeMobileMoreSheet() { document.getElementById('mobileMoreModal')?.classList.remove('is-open'); }

    function showOtpModalError(id, msg) {
        const el = document.getElementById(id);
        if (!el) return;
        if (msg) { el.textContent = msg; el.classList.remove('hidden'); }
        else { el.textContent = ''; el.classList.add('hidden'); }
    }

    function openLoginModal() {
        showOtpModalError('otpSendError', '');
        showOtpModalError('otpVerifyError', '');
        document.getElementById('otpAuthModal')?.classList.add('is-open');
    }

    function closeLoginModal() {
        document.getElementById('otpAuthModal')?.classList.remove('is-open');
    }

    function sendOtpRequest(isResend = false) {
        const countryCode = document.getElementById('inputCountryCode').value.trim() || '+91';
        const phone = document.getElementById('inputPhoneNum').value.replace(/\D/g, '');
        const errId = isResend ? 'otpVerifyError' : 'otpSendError';
        showOtpModalError('otpSendError', '');
        showOtpModalError('otpVerifyError', '');

        if (!phone || phone.length < 10) {
            showOtpModalError(errId, 'Please enter a valid 10-digit mobile number.');
            return;
        }

        fetch('{{ route('web.auth.send_otp') }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ country_code: countryCode, phone: phone })
        }).then(async r => {
            const data = await r.json().catch(() => ({}));
            if (r.ok && data.success) {
                document.getElementById('displayTargetPhone').textContent = countryCode + ' ' + phone;
                document.getElementById('otpStepPhone').style.display = 'none';
                document.getElementById('otpStepVerify').style.display = 'block';
                document.getElementById('inputOtpCode').value = '';
                document.getElementById('inputOtpCode').focus();
            } else {
                showOtpModalError(errId, data.message || 'Unable to send OTP.');
            }
        }).catch(() => showOtpModalError(errId, 'Network error while sending OTP.'));
    }

    function verifyOtpRequest() {
        const countryCode = document.getElementById('inputCountryCode').value.trim() || '+91';
        const phone = document.getElementById('inputPhoneNum').value.replace(/\D/g, '');
        const otp = document.getElementById('inputOtpCode').value.replace(/\D/g, '');
        showOtpModalError('otpVerifyError', '');

        if (!otp || otp.length !== 6) {
            showOtpModalError('otpVerifyError', 'Please enter the 6-digit OTP.');
            return;
        }

        fetch('{{ route('web.auth.verify_otp') }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ country_code: countryCode, phone: phone, otp: otp })
        }).then(async r => {
            const data = await r.json().catch(() => ({}));
            if (r.ok && data.success) {
                window.location.reload();
            } else {
                showOtpModalError('otpVerifyError', data.message || 'Invalid OTP.');
            }
        }).catch(() => showOtpModalError('otpVerifyError', 'Network error while verifying OTP.'));
    }
</script>
</body>
</html>
