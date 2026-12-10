@extends('layouts.app')

@section('title', $series->title . ' — ' . __('Bhakti Stream'))
@section('meta_description', $series->description ?: "Watch {$series->title} katha and devotional episodes on Aasthavani.")
@section('meta_keywords', $series->title . ', ' . ($series->category?->name ?? 'Devotional Series') . ', Aasthavani')
@section('og_image', \App\Http\Controllers\Client\ClientPortalController::mediaUrl($series->thumbnail ?: $series->banner, 'images/art/ram-ayodhya.jpg'))

@section('content')
<div class="page-container">
    <section class="surface-panel mb-6 p-6 sm:p-7">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 items-center">
            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($series->thumbnail ?: $series->banner, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $series->title }}" class="w-full max-w-[240px] aspect-square rounded-2xl object-cover border border-theme mx-auto lg:mx-0 shadow-md">
            <div class="lg:col-span-3">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="badge-soft">{{ $series->category?->name ?? 'Series' }}</span>
                    @if($series->is_premium)
                        <span class="badge-vip">VIP</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-xs font-bold">{{ __('Free') }}</span>
                    @endif
                </div>
                <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-ink mb-2">{{ $series->title }}</h1>
                <p class="text-sm font-semibold text-accent mb-3">
                    @if($series->artist)
                        <a href="{{ route('client.artists.show', $series->artist->slug) }}" class="text-accent hover:underline no-underline">{{ $series->artist->name }}</a>
                    @else
                        {{ $series->artist_narrator ?: 'Aasthavani' }}
                    @endif
                    · {{ $series->episodes->count() }} {{ __('Episodes') }}
                </p>
                @if($series->description)
                    <p class="text-sm text-ink-2 leading-relaxed mb-5 max-w-2xl">{{ $series->description }}</p>
                @endif
                @if($series->episodes->isNotEmpty())
                    <a href="{{ route('client.watch', $series->episodes->first()->id) }}" class="btn-accent no-underline">
                        <i data-lucide="play" class="w-4 h-4 fill-current"></i> Watch Episode 1
                    </a>
                @endif
            </div>
        </div>
    </section>

    <section>
        <div class="section-header">
            <h2 class="section-title">{{ __('Episodes') }} ({{ $series->episodes->count() }})</h2>
        </div>
        <div class="space-y-3">
            @foreach($series->episodes as $ep)
                <a href="{{ route('client.watch', $ep->id) }}" class="surface-panel p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-amber-500/50 transition no-underline">
                    <div class="flex items-center gap-4 min-w-0">
                        <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($ep->thumbnail ?: $series->thumbnail, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $ep->title }}" class="w-28 aspect-video rounded-xl object-cover shrink-0">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-accent mb-0.5">Episode {{ $ep->episode_number }}</div>
                            <h3 class="text-sm sm:text-base font-bold text-ink truncate">{{ $ep->title }}</h3>
                            <p class="text-xs text-ink-muted mt-1">
                                {{ $ep->duration_seconds ? gmdate('i:s', $ep->duration_seconds) : '' }}
                                · {{ number_format($ep->views_count) }} views
                            </p>
                        </div>
                    </div>
                    <span class="btn-ghost !py-2 !px-4 !text-xs shrink-0">
                        <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i> {{ __('Watch') }}
                    </span>
                </a>
            @endforeach
        </div>
    </section>
</div>
@endsection
