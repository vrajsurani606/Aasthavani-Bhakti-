@extends('layouts.app')

@section('title', __($meta['title']) . ' — ' . __('Bhakti Stream'))

@section('content')
@php
    $queue = $tracks->getCollection()->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
    $deityFilters = ['krishna' => 'Krishna', 'shiv' => 'Shiv', 'ram' => 'Ram', 'hanuman' => 'Hanuman', 'mataji' => 'Mataji', 'ganesh' => 'Ganesh', 'vishnu' => 'Vishnu', 'sai-baba' => 'Sai Baba', 'jain' => 'Jain', 'sikh' => 'Sikh'];
@endphp
<div class="page-container">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-5">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-accent">{{ __('Devotional Collections') }}</span>
            <h1 class="page-title mt-1">{{ __($meta['title']) }}</h1>
            <p class="text-sm text-ink-muted mt-1">{{ $meta['subtitle'] }}</p>
        </div>
        @if($queue->isNotEmpty())
            <div class="flex items-center gap-2.5 shrink-0">
                <button type="button" class="btn-accent" data-play-queue='@json($queue)'>
                    <i data-lucide="play" class="w-4 h-4 fill-current"></i> {{ __('Play All') }}
                </button>
                <button type="button" class="btn-ghost" data-play-queue='@json($queue)' data-shuffle="1">
                    <i data-lucide="shuffle" class="w-4 h-4"></i> {{ __('Shuffle') }}
                </button>
            </div>
        @endif
    </div>

    <div class="filter-pills mb-5">
        <a href="{{ route('client.' . $type) }}" class="pill-chip no-underline {{ !$deity ? 'is-active' : '' }}">{{ __('All') }}</a>
        @foreach($deityFilters as $slug => $label)
            <a href="{{ route('client.' . $type, ['deity' => $slug]) }}" class="pill-chip no-underline {{ $deity === $slug ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if($tracks->isNotEmpty())
        <div class="surface-panel p-2 sm:p-4 space-y-1 mb-8" data-track-list='@json($queue)'>
            @foreach($tracks as $idx => $track)
                @include('client.partials.track-row', ['track' => $track, 'index' => $tracks->firstItem() + $idx])
            @endforeach
        </div>
        <div class="mb-8">{{ $tracks->links() }}</div>
    @else
        <div class="surface-panel p-12 text-center mb-8">
            <i data-lucide="music" class="w-10 h-10 text-ink-muted mx-auto mb-3"></i>
            <h3 class="font-display text-lg font-bold text-ink mb-1">No tracks match this filter</h3>
            <p class="text-sm text-ink-muted mb-4">Try clearing the deity filter to listen to the full collection.</p>
            <a href="{{ route('client.' . $type) }}" class="btn-ghost no-underline">View All {{ __($meta['title']) }}</a>
        </div>
    @endif

    @if($albums->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <h2 class="section-title">Related Albums</h2>
                <a href="{{ route('client.albums') }}" class="section-link">{{ __('See All') }} <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
            </div>
            <div class="{{ $albums->count() > 6 ? 'shelf-row' : 'shelf-grid-fit' }}">
                @foreach($albums as $album)
                    @include('client.partials.album-card', ['album' => $album])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
