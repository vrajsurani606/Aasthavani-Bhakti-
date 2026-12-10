@extends('layouts.app')

@section('title', ($q ? $q . ' — ' : '') . __('Search') . ' — ' . __('Bhakti Stream'))

@section('content')
@php
    $popularQueries = ['Hanuman Chalisa', 'Gayatri Mantra', 'Krishna', 'Shiv Tandav', 'Aarti', 'Ram', 'Mataji', 'Meditation'];
    $hasResults = $tracks->isNotEmpty() || $artists->isNotEmpty() || $albums->isNotEmpty() || $playlists->isNotEmpty() || $series->isNotEmpty() || $episodes->isNotEmpty() || $temples->isNotEmpty();
@endphp
<div class="page-container">
    <div class="mb-6">
        <h1 class="page-title">{{ __('Search') }}</h1>
        <form method="GET" action="{{ route('client.search') }}" class="mt-4 flex gap-2 max-w-2xl">
            <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search Bhajan, Katha, Saints...') }}" class="field-input !rounded-full !px-5">
            <button type="submit" class="btn-accent shrink-0">{{ __('Search') }}</button>
        </form>
    </div>

    @if($q === '')
        @if($recentSearches->isNotEmpty())
            <section class="mb-6">
                <h2 class="section-title mb-3">Recent Searches</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($recentSearches as $term)
                        <a href="{{ route('client.search', ['q' => $term]) }}" class="pill-chip no-underline">{{ $term }}</a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mb-6">
            <h2 class="section-title mb-3">Trending Devotional Searches</h2>
            <div class="flex flex-wrap gap-2">
                @foreach($popularQueries as $pq)
                    <a href="{{ route('client.search', ['q' => $pq]) }}" class="pill-chip no-underline">{{ $pq }}</a>
                @endforeach
            </div>
        </section>

        @if($trendingTracks->isNotEmpty())
            @php $tQueue = $trendingTracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values(); @endphp
            <section>
                <div class="section-header"><h2 class="section-title">Popular Right Now</h2></div>
                <div class="surface-panel p-2 sm:p-4 space-y-1" data-track-list='@json($tQueue)'>
                    @foreach($trendingTracks as $idx => $track)
                        @include('client.partials.track-row', ['track' => $track, 'index' => $idx + 1])
                    @endforeach
                </div>
            </section>
        @endif
    @else
        <div class="filter-pills mb-5">
            @foreach(['all' => 'All', 'tracks' => 'Songs', 'artists' => 'Artists', 'albums' => 'Albums', 'playlists' => 'Playlists', 'videos' => 'Videos', 'temples' => 'Temples'] as $fk => $fl)
                <a href="{{ route('client.search', ['q' => $q, 'type' => $fk]) }}" class="pill-chip no-underline {{ $filter === $fk ? 'is-active' : '' }}">{{ $fl }}</a>
            @endforeach
        </div>

        @if(!$hasResults)
            <div class="surface-panel p-12 text-center">
                <i data-lucide="search-x" class="w-10 h-10 text-ink-muted mx-auto mb-3"></i>
                <h2 class="font-display text-lg font-bold text-ink mb-1">No matches for "{{ $q }}"</h2>
                <p class="text-sm text-ink-muted">Try searching by deity (Krishna, Shiv, Hanuman), format (Aarti, Mantra), or artist name.</p>
            </div>
        @endif

        @if($tracks->isNotEmpty() && in_array($filter, ['all', 'tracks']))
            @php $sQueue = $tracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values(); @endphp
            <section class="mb-6">
                <div class="section-header"><h2 class="section-title">Bhajans, Aartis & Mantras ({{ $tracks->count() }})</h2></div>
                <div class="surface-panel p-2 sm:p-4 space-y-1" data-track-list='@json($sQueue)'>
                    @foreach($tracks as $idx => $track)
                        @include('client.partials.track-row', ['track' => $track, 'index' => $idx + 1])
                    @endforeach
                </div>
            </section>
        @endif

        @if($artists->isNotEmpty() && in_array($filter, ['all', 'artists']))
            <section class="mb-6">
                <div class="section-header"><h2 class="section-title">{{ __('Artists') }}</h2></div>
                <div class="shelf-grid-fit">
                    @foreach($artists as $artist)
                        @include('client.partials.artist-card', ['artist' => $artist])
                    @endforeach
                </div>
            </section>
        @endif

        @if($albums->isNotEmpty() && in_array($filter, ['all', 'albums']))
            <section class="mb-6">
                <div class="section-header"><h2 class="section-title">{{ __('Albums') }}</h2></div>
                <div class="shelf-grid-fit">
                    @foreach($albums as $album)
                        @include('client.partials.album-card', ['album' => $album])
                    @endforeach
                </div>
            </section>
        @endif

        @if($playlists->isNotEmpty() && in_array($filter, ['all', 'playlists']))
            <section class="mb-6">
                <div class="section-header"><h2 class="section-title">{{ __('Playlists') }}</h2></div>
                <div class="shelf-grid-fit">
                    @foreach($playlists as $playlist)
                        @include('client.partials.playlist-card', ['playlist' => $playlist])
                    @endforeach
                </div>
            </section>
        @endif

        @if(($episodes->isNotEmpty() || $series->isNotEmpty()) && in_array($filter, ['all', 'videos']))
            <section class="mb-6">
                <div class="section-header"><h2 class="section-title">Videos & Series</h2></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($episodes as $ep)
                        @include('client.partials.video-card', ['episode' => $ep])
                    @endforeach
                </div>
            </section>
        @endif

        @if($temples->isNotEmpty() && in_array($filter, ['all', 'temples']))
            <section class="mb-6">
                <div class="section-header"><h2 class="section-title">Temples & Live Aarti</h2></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($temples as $temple)
                        <a href="{{ route('client.live') }}#temple-{{ $temple->slug }}" class="media-card no-underline">
                            <div class="card-art-wrap is-wide"><img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($temple->thumbnail, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $temple->temple_name }}" class="card-art-img"></div>
                            <div class="card-title">{{ $temple->temple_name }}</div>
                            <div class="card-meta">{{ $temple->location }} · {{ $temple->aarti_time }}</div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
@endsection
