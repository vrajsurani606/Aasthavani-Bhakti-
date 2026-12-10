@extends('layouts.app')

@section('title', __('Explore') . ' — ' . __('Bhakti Stream'))

@section('content')
@php
    $deities = [
        ['slug' => 'krishna', 'label' => 'Krishna'],
        ['slug' => 'shiv', 'label' => 'Shiv'],
        ['slug' => 'ram', 'label' => 'Ram'],
        ['slug' => 'hanuman', 'label' => 'Hanuman'],
        ['slug' => 'mataji', 'label' => 'Mataji'],
        ['slug' => 'ganesh', 'label' => 'Ganesh'],
        ['slug' => 'vishnu', 'label' => 'Vishnu'],
        ['slug' => 'sai-baba', 'label' => 'Sai Baba'],
        ['slug' => 'jain', 'label' => 'Jain'],
        ['slug' => 'sikh', 'label' => 'Sikh'],
        ['slug' => 'meditation', 'label' => 'Meditation'],
    ];
    $trackQueue = $tracks->map(fn ($t) => \App\Http\Controllers\Client\ClientPortalController::serializeTrack($t))->values();
@endphp
<div class="page-container">
    <div class="mb-5">
        <h1 class="page-title">{{ __('Explore') }} · દિવ્ય કથા સંગ્રહ</h1>
        <p class="text-sm text-ink-muted mt-1">Discover devotional bhajans, katha series, Vedic mantras, and albums by deity or tradition.</p>
    </div>

    <div class="filter-pills mb-3">
        <a href="{{ route('client.explore') }}" class="pill-chip no-underline {{ !$categoryId && !$deity ? 'is-active' : '' }}">{{ __('All') }}</a>
        @foreach($categories as $cat)
            <a href="{{ route('client.explore', ['category' => $cat->id]) }}" class="pill-chip no-underline {{ (string)$categoryId === (string)$cat->id ? 'is-active' : '' }}">
                {{ $cat->name }}
            </a>
        @endforeach
    </div>

    <div class="filter-pills mb-6">
        @foreach($deities as $d)
            <a href="{{ route('client.explore', ['deity' => $d['slug']]) }}" class="pill-chip no-underline {{ $deity === $d['slug'] ? 'is-active' : '' }}">
                {{ $d['label'] }}
            </a>
        @endforeach
    </div>

    @if($tracks->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Devotional Audio') }}</h2>
                    <p class="section-subtitle">{{ $tracks->count() }} matching tracks</p>
                </div>
                <button type="button" class="btn-accent !py-1.5 !px-4 !text-xs" data-play-queue='@json($trackQueue)'>
                    <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i> {{ __('Play All') }}
                </button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4" data-track-list='@json($trackQueue)'>
                @foreach($tracks as $track)
                    @include('client.partials.track-card', ['track' => $track])
                @endforeach
            </div>
        </section>
    @endif

    <section class="shelf-section">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ __('Series') }} & Katha</h2>
                <p class="section-subtitle">Chapter-wise spiritual discourses and devotional video series</p>
            </div>
        </div>
        @if($series->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($series as $s)
                    <a href="{{ route('client.series', $s->id) }}" class="media-card no-underline">
                        <div class="card-art-wrap is-wide">
                            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($s->thumbnail, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $s->title }}" loading="lazy" class="card-art-img">
                            @if($s->is_premium)
                                <span class="badge-vip absolute top-2.5 left-2.5">VIP</span>
                            @endif
                        </div>
                        <div class="card-title">{{ $s->title }}</div>
                        <div class="card-meta">{{ $s->artist?->name ?: $s->artist_narrator }} · {{ $s->episodes_count }} {{ __('Episodes') }}</div>
                    </a>
                @endforeach
            </div>
            <div class="mt-6">{{ $series->links() }}</div>
        @else
            <div class="surface-panel p-10 text-center text-sm text-ink-muted">
                No matching series found for this filter.
            </div>
        @endif
    </section>

    @if($albums->isNotEmpty())
        <section class="shelf-section">
            <div class="section-header">
                <h2 class="section-title">{{ __('Albums') }}</h2>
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
