@extends('layouts.app')

@section('title', __('My Library') . ' — ' . __('Bhakti Stream'))
@section('meta_description', 'Manage your personal devotional playlists, favorite bhajans, saved albums, followed saints & singers, and listening history on Aasthavani.')

@section('content')
@php
    $favCount = $favoriteTracks->count();
    $playlistCount = $playlists->count();
    $albumCount = $favoriteAlbums->count();
    $artistCount = $followedArtists->count();
    $historyCount = $historyTracks->count();
    $hasPersonalItems = ($playlistCount + $favCount + $albumCount + $artistCount + $continueListening->count() + $continueWatching->count() + $historyCount) > 0;
@endphp

<div class="page-container overflow-x-hidden">
    <!-- Editorial Library Sanctuary Hero -->
    <section class="surface-panel p-5 sm:p-8 mb-6 relative overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-2xl min-w-0">
                <span class="badge-soft mb-3">
                    <i data-lucide="library" class="w-3.5 h-3.5"></i> Personal Devotional Sanctuary
                </span>
                <h1 class="page-title">{{ __('My Library') }}</h1>
                <p class="text-sm sm:text-base text-ink-2 mt-2 leading-relaxed">
                    Your sacred hub on Aasthavani — custom bhajan playlists, liked aartis &amp; mantras, followed singers, saved albums, and instant resume across Web &amp; Mobile.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @auth
                    <button type="button" onclick="document.getElementById('libraryCreatePlaylistModal')?.classList.add('is-open')" class="btn-accent">
                        <i data-lucide="plus" class="w-4 h-4"></i> Create Playlist
                    </button>
                    <a href="{{ route('client.explore') }}" class="btn-ghost no-underline">
                        <i data-lucide="compass" class="w-4 h-4"></i> {{ __('Explore') }}
                    </a>
                @else
                    <button type="button" onclick="openLoginModal()" class="btn-accent">
                        <i data-lucide="smartphone" class="w-4 h-4"></i> {{ __('Login / OTP') }}
                    </button>
                    <a href="{{ route('client.bhajans') }}" class="btn-ghost no-underline">
                        <i data-lucide="music" class="w-4 h-4"></i> {{ __('Bhajans') }}
                    </a>
                @endauth
            </div>
        </div>

        @auth
            <!-- 4-Card Library Metrics Strip -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6 pt-5 border-t border-theme">
                <button type="button" onclick="filterLibraryTab('playlists')" class="surface-elevated p-4 text-left hover:border-amber-500/40 transition cursor-pointer">
                    <div class="flex items-center justify-between text-xs text-ink-muted mb-1">
                        <span>{{ __('Playlists') }}</span>
                        <i data-lucide="list-music" class="w-4 h-4 text-accent"></i>
                    </div>
                    <div class="font-display text-2xl font-extrabold text-ink">{{ $playlistCount }}</div>
                </button>
                <button type="button" onclick="filterLibraryTab('favorites')" class="surface-elevated p-4 text-left hover:border-amber-500/40 transition cursor-pointer">
                    <div class="flex items-center justify-between text-xs text-ink-muted mb-1">
                        <span>Favorite Tracks</span>
                        <i data-lucide="heart" class="w-4 h-4 text-accent"></i>
                    </div>
                    <div class="font-display text-2xl font-extrabold text-ink">{{ $favCount }}</div>
                </button>
                <button type="button" onclick="filterLibraryTab('albums')" class="surface-elevated p-4 text-left hover:border-amber-500/40 transition cursor-pointer">
                    <div class="flex items-center justify-between text-xs text-ink-muted mb-1">
                        <span>Saved Albums</span>
                        <i data-lucide="disc-3" class="w-4 h-4 text-accent"></i>
                    </div>
                    <div class="font-display text-2xl font-extrabold text-ink">{{ $albumCount }}</div>
                </button>
                <button type="button" onclick="filterLibraryTab('artists')" class="surface-elevated p-4 text-left hover:border-amber-500/40 transition cursor-pointer">
                    <div class="flex items-center justify-between text-xs text-ink-muted mb-1">
                        <span>Followed Artists</span>
                        <i data-lucide="users" class="w-4 h-4 text-accent"></i>
                    </div>
                    <div class="font-display text-2xl font-extrabold text-ink">{{ $artistCount }}</div>
                </button>
            </div>
        @endauth
    </section>

    @guest
        <!-- Guest Welcome & Cloud Sync Benefits -->
        <section class="surface-panel p-5 sm:p-8 mb-8 overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-5 text-center lg:text-left min-w-0">
                    <img src="{{ asset('images/brand/aasthavani-logo-3d.jpg') }}" alt="Aasthavani" class="h-14 w-auto rounded-xl object-cover border border-amber-500/30 mb-4 mx-auto lg:mx-0">
                    <h2 class="font-display text-2xl font-extrabold text-ink mb-2">Save Your Sacred Collection</h2>
                    <p class="text-sm text-ink-2 leading-relaxed mb-5">
                        Sign in instantly using your 10-digit mobile OTP to build morning/evening bhajan playlists, save favorites, follow devotional saints &amp; singers, and sync listening progress seamlessly.
                    </p>
                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3">
                        <button type="button" onclick="openLoginModal()" class="btn-accent">
                            <i data-lucide="lock-open" class="w-4 h-4"></i> Sign In to Sync Library
                        </button>
                        <a href="{{ route('client.pricing') }}" class="btn-ghost no-underline">
                            <i data-lucide="crown" class="w-4 h-4 text-amber-500"></i> Explore VIP Trial (₹{{ $vipPlan ? number_format((float) $vipPlan->trial_price, 0) : 5 }})
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="surface-elevated p-4">
                        <div class="w-9 h-9 rounded-xl badge-soft grid place-items-center mb-2.5"><i data-lucide="list-plus" class="w-4 h-4"></i></div>
                        <h3 class="text-sm font-bold text-ink">Custom Prayer Playlists</h3>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">Organize Prabhat Aarti, Krishna Bhajans, and Gayatri Mantras in personal lists.</p>
                    </div>
                    <div class="surface-elevated p-4">
                        <div class="w-9 h-9 rounded-xl badge-soft grid place-items-center mb-2.5"><i data-lucide="heart" class="w-4 h-4"></i></div>
                        <h3 class="text-sm font-bold text-ink">One-Tap Favorites</h3>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">Heart any bhajan, stotra, or album to keep it queued right here anytime.</p>
                    </div>
                    <div class="surface-elevated p-4">
                        <div class="w-9 h-9 rounded-xl badge-soft grid place-items-center mb-2.5"><i data-lucide="play-circle" class="w-4 h-4"></i></div>
                        <h3 class="text-sm font-bold text-ink">Resume Playback</h3>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">Continue long Katha episodes or 108 mantra recitations from the exact timestamp.</p>
                    </div>
                    <div class="surface-elevated p-4">
                        <div class="w-9 h-9 rounded-xl badge-soft grid place-items-center mb-2.5"><i data-lucide="sparkles" class="w-4 h-4"></i></div>
                        <h3 class="text-sm font-bold text-ink">Curated Recommendations</h3>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">Follow your beloved artists and discover new festivals &amp; daily darshan updates.</p>
                    </div>
                </div>
            </div>
        </section>
    @else
        <!-- Interactive Library Filter Tabs -->
        <div class="filter-pills mb-6" role="tablist" aria-label="Library sections">
            <button type="button" onclick="filterLibraryTab('all')" data-lib-tab="all" class="pill-chip is-active">All</button>
            <button type="button" onclick="filterLibraryTab('playlists')" data-lib-tab="playlists" class="pill-chip">{{ __('Playlists') }} ({{ $playlistCount }})</button>
            <button type="button" onclick="filterLibraryTab('favorites')" data-lib-tab="favorites" class="pill-chip">Favorites ({{ $favCount }})</button>
            @if($continueListening->isNotEmpty() || $continueWatching->isNotEmpty() || $historyTracks->isNotEmpty())
                <button type="button" onclick="filterLibraryTab('history')" data-lib-tab="history" class="pill-chip">Resume &amp; History</button>
            @endif
            @if($favoriteAlbums->isNotEmpty())
                <button type="button" onclick="filterLibraryTab('albums')" data-lib-tab="albums" class="pill-chip">Saved Albums ({{ $albumCount }})</button>
            @endif
            @if($followedArtists->isNotEmpty())
                <button type="button" onclick="filterLibraryTab('artists')" data-lib-tab="artists" class="pill-chip">Artists ({{ $artistCount }})</button>
            @endif
        </div>

        <!-- 1. Your Playlists -->
        <section class="shelf-section" data-lib-section="playlists">
            <div class="section-header">
                <h2 class="section-title">Your Playlists ({{ $playlistCount }})</h2>
                <button type="button" onclick="document.getElementById('libraryCreatePlaylistModal')?.classList.add('is-open')" class="section-link bg-transparent border-0 cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4"></i> New Playlist
                </button>
            </div>
            <div class="{{ $playlistCount > 5 ? 'shelf-row' : 'shelf-grid-fit' }}">
                <button type="button" onclick="document.getElementById('libraryCreatePlaylistModal')?.classList.add('is-open')" class="media-card flex flex-col items-center justify-center text-center p-5 border-2 border-dashed border-amber-500/35 hover:border-amber-500/70 transition cursor-pointer min-h-[210px] bg-transparent">
                    <div class="w-12 h-12 rounded-2xl badge-soft grid place-items-center mb-3">
                        <i data-lucide="plus" class="w-6 h-6"></i>
                    </div>
                    <div class="text-sm font-bold text-ink">Create New Playlist</div>
                    <div class="text-xs text-ink-muted mt-1">Morning &amp; evening bhajan mix</div>
                </button>
                @foreach($playlists as $playlist)
                    @include('client.partials.playlist-card', ['playlist' => $playlist])
                @endforeach
            </div>
        </section>

        <!-- 2. Favorite Bhajans & Aartis -->
        <section class="shelf-section" data-lib-section="favorites">
            @php $favQueue = $favoriteTracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values(); @endphp
            <div class="section-header">
                <h2 class="section-title">Favorite Bhajans &amp; Aartis ({{ $favCount }})</h2>
                @if($favoriteTracks->isNotEmpty())
                    <button type="button" onclick='window.BhaktiPlayer?.playQueue(@json($favQueue), 0)' class="section-link bg-transparent border-0 cursor-pointer">
                        <i data-lucide="play" class="w-4 h-4"></i> {{ __('Play All') }}
                    </button>
                @endif
            </div>
            @if($favoriteTracks->isNotEmpty())
                <div class="surface-panel p-2 sm:p-4 space-y-1" data-track-list='@json($favQueue)'>
                    @foreach($favoriteTracks as $idx => $track)
                        @include('client.partials.track-row', ['track' => $track, 'index' => $idx + 1])
                    @endforeach
                </div>
            @else
                <div class="surface-panel p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl badge-soft grid place-items-center shrink-0">
                            <i data-lucide="heart" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-ink">No favorite bhajans saved yet</div>
                            <p class="text-xs text-ink-muted mt-0.5">Tap the heart icon on any bhajan, aarti, or suggested track below to build your favorites list.</p>
                        </div>
                    </div>
                    <a href="{{ route('client.bhajans') }}" class="btn-ghost !py-2 !px-4 !text-xs no-underline shrink-0">Browse Bhajans</a>
                </div>
            @endif
        </section>

        <!-- 3. Continue Listening & Watching -->
        @if($continueListening->isNotEmpty())
            <section class="shelf-section" data-lib-section="history">
                <div class="section-header"><h2 class="section-title">Continue Listening</h2></div>
                <div class="{{ $continueListening->count() > 6 ? 'shelf-row' : 'shelf-grid-fit' }}">
                    @foreach($continueListening as $track)
                        @include('client.partials.track-card', ['track' => $track])
                    @endforeach
                </div>
            </section>
        @endif

        @if($continueWatching->isNotEmpty())
            <section class="shelf-section" data-lib-section="history">
                <div class="section-header"><h2 class="section-title">Continue Watching Kathas</h2></div>
                <div class="{{ $continueWatching->count() > 4 ? 'shelf-row shelf-wide' : 'shelf-grid-fit shelf-wide' }}">
                    @foreach($continueWatching as $ep)
                        @include('client.partials.video-card', ['episode' => $ep])
                    @endforeach
                </div>
            </section>
        @endif

        <!-- 4. Saved Albums -->
        @if($favoriteAlbums->isNotEmpty())
            <section class="shelf-section" data-lib-section="albums">
                <div class="section-header"><h2 class="section-title">Saved Albums ({{ $albumCount }})</h2></div>
                <div class="{{ $albumCount > 6 ? 'shelf-row' : 'shelf-grid-fit' }}">
                    @foreach($favoriteAlbums as $album)
                        @include('client.partials.album-card', ['album' => $album])
                    @endforeach
                </div>
            </section>
        @endif

        <!-- 5. Followed Artists -->
        @if($followedArtists->isNotEmpty())
            <section class="shelf-section" data-lib-section="artists">
                <div class="section-header"><h2 class="section-title">Followed Artists ({{ $artistCount }})</h2></div>
                <div class="{{ $artistCount > 6 ? 'shelf-row' : 'shelf-grid-fit' }}">
                    @foreach($followedArtists as $artist)
                        @include('client.partials.artist-card', ['artist' => $artist])
                    @endforeach
                </div>
            </section>
        @endif

        <!-- 6. Listening History -->
        @if($historyTracks->isNotEmpty())
            <section class="shelf-section" data-lib-section="history">
                <div class="section-header"><h2 class="section-title">Recently Played ({{ $historyCount }})</h2></div>
                <div class="{{ $historyCount > 6 ? 'shelf-row' : 'shelf-grid-fit' }}">
                    @foreach($historyTracks as $track)
                        @include('client.partials.track-card', ['track' => $track])
                    @endforeach
                </div>
            </section>
        @endif
    @endguest

    <!-- Editorial Playlists & Suggested Bhajans (Renders cleanly for guests and starters) -->
    @if(!empty($recommendedPlaylists) && $recommendedPlaylists->isNotEmpty() && (!auth()->check() || !$hasPersonalItems))
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Curated Devotional Playlists</h2>
                    <p class="section-subtitle">Handpicked collections for morning pratah aarti, sandhya vandana &amp; meditation</p>
                </div>
                <a href="{{ route('client.playlists') }}" class="section-link">{{ __('See All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
            </div>
            <div class="shelf-grid-fit">
                @foreach($recommendedPlaylists as $playlist)
                    @include('client.partials.playlist-card', ['playlist' => $playlist])
                @endforeach
            </div>
        </section>
    @endif

    @if(!empty($suggestedTracks) && $suggestedTracks->isNotEmpty() && (!auth()->check() || $favCount === 0))
        @php $suggestedQueue = $suggestedTracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values(); @endphp
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Start Adding Popular Bhajans</h2>
                    <p class="section-subtitle">Play instantly or tap heart to save into your personal favorites</p>
                </div>
                <button type="button" onclick='window.BhaktiPlayer?.playQueue(@json($suggestedQueue), 0)' class="section-link bg-transparent border-0 cursor-pointer">
                    <i data-lucide="play" class="w-4 h-4"></i> {{ __('Play All') }}
                </button>
            </div>
            <div class="surface-panel p-2 sm:p-4 space-y-1" data-track-list='@json($suggestedQueue)'>
                @foreach($suggestedTracks as $idx => $track)
                    @include('client.partials.track-row', ['track' => $track, 'index' => $idx + 1])
                @endforeach
            </div>
        </section>
    @endif
</div>

@auth
<div id="libraryCreatePlaylistModal" class="bhakti-modal-backdrop" onclick="if(event.target===this) this.classList.remove('is-open')">
    <div class="bhakti-modal-card">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-display text-lg font-bold text-ink">Create New Playlist</h3>
            <button type="button" onclick="document.getElementById('libraryCreatePlaylistModal').classList.remove('is-open')" class="player-icon-btn"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="{{ route('client.playlists.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-ink-2 mb-1.5">Playlist Name</label>
                <input type="text" name="title" required maxlength="120" placeholder="e.g. Morning Krishna Bhajans" class="field-input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-2 mb-1.5">Description</label>
                <textarea name="description" rows="2" placeholder="Optional description" class="field-input"></textarea>
            </div>
            <label class="flex items-center gap-2 text-xs text-ink-2">
                <input type="checkbox" name="is_public" value="1" checked class="accent-amber-600"> Public playlist
            </label>
            <button type="submit" class="btn-accent w-full">Create Playlist</button>
        </form>
    </div>
</div>

<script>
    function filterLibraryTab(tab) {
        document.querySelectorAll('[data-lib-tab]').forEach(btn => {
            btn.classList.toggle('is-active', btn.dataset.libTab === tab);
        });
        document.querySelectorAll('[data-lib-section]').forEach(sec => {
            const match = tab === 'all' || sec.dataset.libSection === tab;
            sec.style.display = match ? '' : 'none';
        });
    }
</script>
@endauth
@endsection
