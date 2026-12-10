@extends('layouts.app')

@section('title', $album->title . ' — ' . __('Bhakti Stream'))
@section('meta_description', $album->description ?: "Stream devotional album {$album->title} tracks, bhajans, and mantras on Aasthavani.")
@section('meta_keywords', $album->title . ', devotional album, bhajans, Aasthavani')
@section('og_image', \App\Http\Controllers\Client\ClientPortalController::mediaUrl($album->thumbnail ?: $album->banner, 'images/art/krishna-flute.jpg'))

@section('content')
@php
    $queue = $album->tracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
    $mins = floor($totalDuration / 60);
@endphp
<div class="page-container">
    <section class="surface-panel mb-6 p-6 sm:p-7 flex flex-col sm:flex-row items-center sm:items-end gap-6">
        <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($album->thumbnail ?: $album->banner, 'images/art/krishna-flute.jpg') }}" alt="{{ $album->title }}" class="w-44 h-44 sm:w-48 sm:h-48 rounded-2xl object-cover border border-theme shadow-lg shrink-0">
        <div class="text-center sm:text-left flex-1">
            <span class="text-xs font-bold uppercase tracking-widest text-accent">Devotional Album @if($album->release_year) · {{ $album->release_year }} @endif</span>
            <h1 class="font-display text-2xl sm:text-4xl font-extrabold text-ink mt-1">{{ $album->title }}</h1>
            <p class="text-sm text-ink-2 mt-2">
                @if($album->artist)
                    <a href="{{ route('client.artists.show', $album->artist->slug) }}" class="text-accent font-semibold hover:underline no-underline">{{ $album->artist->name }}</a>
                @else
                    <span class="text-accent font-semibold">{{ $album->artist_narrator }}</span>
                @endif
                · {{ $album->tracks->count() }} {{ __('Tracks') }} · {{ $mins }} min
            </p>
            @if($album->description)
                <p class="text-sm text-ink-muted mt-3 max-w-2xl">{{ $album->description }}</p>
            @endif
            <div class="flex flex-wrap justify-center sm:justify-start gap-3 mt-5">
                @if($queue->isNotEmpty())
                    <button type="button" class="btn-accent" data-play-queue='@json($queue)'>
                        <i data-lucide="play" class="w-4 h-4 fill-current"></i> {{ __('Play All') }}
                    </button>
                    <button type="button" class="btn-ghost" data-play-queue='@json($queue)' data-shuffle="1">
                        <i data-lucide="shuffle" class="w-4 h-4"></i> {{ __('Shuffle') }}
                    </button>
                @endif
                <button type="button" data-fav-toggle="{{ $album->id }}" data-fav-type="audio_album" class="btn-ghost {{ $isFavorited ? 'is-active' : '' }}">
                    <i data-lucide="heart" class="w-4 h-4"></i> Save Album
                </button>
            </div>
        </div>
    </section>

    <section class="surface-panel p-2 sm:p-4 space-y-1" data-track-list='@json($queue)'>
        @forelse($album->tracks as $idx => $track)
            @include('client.partials.track-row', ['track' => $track, 'index' => $idx + 1])
        @empty
            <div class="py-10 text-center text-sm text-ink-muted">No published tracks in this album yet.</div>
        @endforelse
    </section>
</div>
@endsection
