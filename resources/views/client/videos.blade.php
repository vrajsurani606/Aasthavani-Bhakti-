@extends('layouts.app')

@section('title', __('Music Videos') . ' — ' . __('Bhakti Stream'))

@section('content')
@php
    $videoTypes = [
        '' => 'All Videos',
        'music_video' => 'Devotional Music Videos',
        'live_recording' => 'Live Aarti Recordings',
        'darshan' => 'Temple Darshan',
        'kirtan' => 'Kirtan',
        'discourse' => 'Spiritual Discourses',
        'katha' => 'Katha Series',
        'festival' => 'Festival Specials',
    ];
@endphp
<div class="page-container">
    <div class="mb-5">
        <span class="text-xs font-bold uppercase tracking-widest text-accent">Sacred Cinema & Visual Devotion</span>
        <h1 class="page-title mt-1">{{ __('Music Videos') }} & Katha</h1>
        <p class="text-sm text-ink-muted mt-1">Watch temple darshans, kirtan gatherings, discourses, and devotional music videos.</p>
    </div>

    <div class="filter-pills mb-6">
        @foreach($videoTypes as $key => $label)
            <a href="{{ route('client.videos', $key ? ['type' => $key] : []) }}" class="pill-chip no-underline {{ (string)$subType === (string)$key ? 'is-active' : '' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if($episodes->isNotEmpty())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-8">
            @foreach($episodes as $ep)
                @include('client.partials.video-card', ['episode' => $ep])
            @endforeach
        </div>
        <div class="mb-8">{{ $episodes->links() }}</div>
    @else
        <div class="surface-panel p-12 text-center mb-8">
            <i data-lucide="clapperboard" class="w-10 h-10 text-ink-muted mx-auto mb-3"></i>
            <h3 class="font-display text-lg font-bold text-ink mb-1">No videos in this category yet</h3>
            <p class="text-sm text-ink-muted mb-4">Browse all devotional videos and katha series.</p>
            <a href="{{ route('client.videos') }}" class="btn-ghost no-underline">View All Videos</a>
        </div>
    @endif

    @if($seriesList->isNotEmpty())
        <section>
            <div class="section-header">
                <div>
                    <h2 class="section-title">Video Playlists & Series</h2>
                    <p class="section-subtitle">Complete multi-episode spiritual journeys</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($seriesList as $s)
                    <a href="{{ route('client.series', $s->id) }}" class="media-card no-underline">
                        <div class="card-art-wrap is-wide">
                            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($s->thumbnail, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $s->title }}" loading="lazy" class="card-art-img">
                        </div>
                        <div class="card-title">{{ $s->title }}</div>
                        <div class="card-meta">{{ $s->artist?->name ?: $s->artist_narrator }} · {{ $s->episodes_count }} {{ __('Episodes') }}</div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
