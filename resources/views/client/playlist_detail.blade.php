@extends('layouts.app')

@section('title', $playlist->title . ' — ' . __('Bhakti Stream'))

@section('content')
@php
    $queue = $playlist->tracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
    $mins = floor($totalDuration / 60);
@endphp
<div class="page-container">
    <section class="surface-panel p-6 sm:p-7 flex flex-col sm:flex-row items-center sm:items-end gap-6 mb-6">
        <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($playlist->cover_image, 'images/art/vedic-meditation.jpg') }}" alt="{{ $playlist->title }}" class="w-44 h-44 rounded-2xl object-cover border border-theme shrink-0 shadow-lg">
        <div class="text-center sm:text-left flex-1">
            <span class="text-xs font-bold uppercase tracking-widest text-accent">{{ $playlist->is_editorial ? 'Curated Playlist' : 'Personal Playlist' }}</span>
            <h1 class="font-display text-2xl sm:text-4xl font-extrabold text-ink mt-1">{{ $playlist->title }}</h1>
            <p class="text-xs text-ink-muted mt-2">
                {{ $playlist->tracks->count() }} {{ __('Tracks') }} · {{ $mins }} min
                @if($playlist->user) · By {{ $playlist->user->name ?: 'Devotee' }} @endif
            </p>
            @if($playlist->description)
                <p class="text-sm text-ink-2 mt-3 max-w-2xl">{{ $playlist->description }}</p>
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
                @if($canManage)
                    <form method="POST" action="{{ route('client.playlists.delete', $playlist->id) }}" onsubmit="return confirm('Delete this playlist?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-ghost !text-red-600">Delete Playlist</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    @if($playlist->tracks->isNotEmpty())
        <div class="surface-panel p-2 sm:p-4 space-y-1" data-track-list='@json($queue)'>
            @foreach($playlist->tracks as $idx => $track)
                <div class="flex items-center gap-2">
                    <div class="flex-1 min-w-0">
                        @include('client.partials.track-row', ['track' => $track, 'index' => $idx + 1])
                    </div>
                    @if($canManage)
                        <form method="POST" action="{{ route('client.playlists.remove_track', [$playlist->id, $track->id]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="player-icon-btn text-ink-muted hover:text-red-600" title="Remove from playlist">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="surface-panel p-12 text-center">
            <i data-lucide="list-music" class="w-10 h-10 text-ink-muted mx-auto mb-3"></i>
            <h3 class="font-display text-lg font-bold text-ink mb-1">This playlist has no tracks yet</h3>
            <p class="text-sm text-ink-muted mb-4">Browse Bhajans or Aartis and click the + button to add tracks here.</p>
            <a href="{{ route('client.bhajans') }}" class="btn-accent no-underline">Browse Bhajans</a>
        </div>
    @endif
</div>
@endsection
