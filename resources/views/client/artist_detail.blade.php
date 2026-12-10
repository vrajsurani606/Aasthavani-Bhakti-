@extends('layouts.app')

@section('title', $artist->name . ' — ' . __('Bhakti Stream'))
@section('meta_description', $artist->bio ?: "Listen to devotional bhajans, aartis, and kathas by {$artist->name} on Aasthavani.")
@section('meta_keywords', $artist->name . ', ' . ($artist->title ?: 'Devotional Singer') . ', Aasthavani')
@section('og_image', \App\Http\Controllers\Client\ClientPortalController::mediaUrl($artist->avatar, 'images/art/artist-male.jpg'))

@section('content')
@php
    $queue = $tracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
@endphp
<div class="page-container">
    <section class="surface-panel overflow-hidden mb-6">
        <div class="p-6 sm:p-8 flex flex-col sm:flex-row items-center sm:items-end gap-6">
            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($artist->avatar, 'images/art/artist-male.jpg') }}" alt="{{ $artist->name }}" class="w-36 h-36 sm:w-44 sm:h-44 rounded-full object-cover border-2 border-amber-500/40 shadow-lg shrink-0">
            <div class="text-center sm:text-left flex-1">
                <span class="text-xs font-bold uppercase tracking-widest text-accent">{{ $artist->title ?: 'Devotional Artist' }}</span>
                <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-ink mt-1">{{ $artist->name }}</h1>
                <p class="text-xs text-ink-muted mt-2">
                    <span id="artistFollowersCount">{{ number_format($artist->followers_count) }}</span> followers
                    · {{ $tracks->count() }} tracks · {{ $albums->count() }} albums
                </p>
                @if($artist->bio)
                    <p class="text-sm text-ink-2 mt-3 max-w-2xl">{{ $artist->bio }}</p>
                @endif
                <div class="flex flex-wrap justify-center sm:justify-start gap-3 mt-5">
                    @if($queue->isNotEmpty())
                        <button type="button" class="btn-accent" data-play-queue='@json($queue)'>
                            <i data-lucide="play" class="w-4 h-4 fill-current"></i> {{ __('Play All') }}
                        </button>
                    @endif
                    <button type="button" id="followArtistBtn" onclick="toggleArtistFollow({{ $artist->id }})" class="btn-ghost {{ $isFollowing ? 'is-active' : '' }}">
                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                        <span>{{ $isFollowing ? 'Following' : 'Follow Artist' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    @if($tracks->isNotEmpty())
        <section class="mb-8">
            <div class="section-header"><h2 class="section-title">Popular Songs</h2></div>
            <div class="surface-panel p-2 sm:p-4 space-y-1" data-track-list='@json($queue)'>
                @foreach($tracks as $idx => $track)
                    @include('client.partials.track-row', ['track' => $track, 'index' => $idx + 1])
                @endforeach
            </div>
        </section>
    @endif

    @if($albums->isNotEmpty())
        <section class="mb-8">
            <div class="section-header"><h2 class="section-title">{{ __('Albums') }}</h2></div>
            <div class="{{ $albums->count() > 6 ? 'shelf-row' : 'shelf-grid-fit' }}">
                @foreach($albums as $album)
                    @include('client.partials.album-card', ['album' => $album])
                @endforeach
            </div>
        </section>
    @endif

    @if($series->isNotEmpty())
        <section class="mb-8">
            <div class="section-header"><h2 class="section-title">{{ __('Music Videos') }} & {{ __('Series') }}</h2></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($series as $s)
                    <a href="{{ route('client.series', $s->id) }}" class="media-card no-underline">
                        <div class="card-art-wrap is-wide"><img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($s->thumbnail, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $s->title }}" class="card-art-img"></div>
                        <div class="card-title">{{ $s->title }}</div>
                        <div class="card-meta">{{ $s->episodes_count }} {{ __('Episodes') }}</div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>

<script>
    async function toggleArtistFollow(artistId) {
        if (!window.__BHAKTI_CONFIG__?.isAuthenticated) {
            window.showBhaktiToast?.('Please login with OTP to follow artists.');
            window.openLoginModal?.();
            return;
        }
        try {
            const res = await fetch(@json(url('/artists')) + '/' + artistId + '/follow', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                document.getElementById('artistFollowersCount').textContent = Number(data.followers_count).toLocaleString();
                const btn = document.getElementById('followArtistBtn');
                btn.classList.toggle('is-active', Boolean(data.following));
                btn.querySelector('span').textContent = data.following ? 'Following' : 'Follow Artist';
                window.showBhaktiToast?.(data.following ? 'Artist followed' : 'Unfollowed artist', 'success');
            }
        } catch {}
    }
</script>
@endsection
