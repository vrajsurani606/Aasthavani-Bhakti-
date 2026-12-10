@extends('layouts.app')

@section('title', __('Live Aarti') . ' & ' . __('Live Darshan') . ' — ' . __('Bhakti Stream'))

@section('content')
<div class="page-container">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-accent">Sacred Temples & Schedules</span>
            <h1 class="page-title mt-1">{{ __('Live Aarti') }} & {{ __('Live Darshan') }}</h1>
            <p class="text-sm text-ink-muted mt-1">Real-time temple broadcast status verified from backend stream sessions, plus upcoming daily aarti countdowns.</p>
        </div>
        <a href="{{ route('client.aartis') }}" class="btn-ghost no-underline shrink-0">
            <i data-lucide="flame" class="w-4 h-4 text-accent"></i> Listen to Aarti Audio
        </a>
    </div>

    @if($activeLive->isNotEmpty())
        <section class="mb-8">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="live-badge"><span class="live-badge-dot"></span> LIVE NOW</span>
                <h2 class="section-title">Currently Streaming Temples</h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach($activeLive as $live)
                    <article id="temple-{{ $live->slug }}" class="surface-panel overflow-hidden !border-red-500/40">
                        <div class="relative aspect-video bg-black">
                            <video
                                controls
                                playsinline
                                poster="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($live->thumbnail, 'images/art/ram-ayodhya.jpg') }}"
                                data-video-src="{{ $live->stream_url }}"
                                data-video-title="{{ $live->temple_name }}"
                                data-video-artist="{{ $live->title }}"
                                data-video-poster="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($live->thumbnail, 'images/art/ram-ayodhya.jpg') }}"
                                data-video-url="{{ route('client.live') }}#temple-{{ $live->slug }}"
                                data-video-live="1"
                                class="w-full h-full object-cover"
                            ></video>
                            <span class="live-badge absolute top-3 left-3"><span class="live-badge-dot"></span> LIVE</span>
                        </div>
                        <div class="p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-display text-lg font-bold text-ink">{{ $live->temple_name }}</h3>
                                    <p class="text-xs text-accent font-semibold mt-0.5">{{ $live->title }}</p>
                                </div>
                                <span class="text-xs text-ink-muted flex items-center gap-1"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i> {{ $live->location }}</span>
                            </div>
                            @if($live->description)
                                <p class="text-xs text-ink-2 mt-3 leading-relaxed">{{ $live->description }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @else
        <div class="surface-panel p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl badge-soft grid place-items-center shrink-0">
                    <i data-lucide="radio" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="font-display text-base font-bold text-ink">No Temple Live Broadcast Active Right Now</h2>
                    <p class="text-xs text-ink-muted mt-1">Temple streams go live automatically during scheduled morning, afternoon, and evening aarti sessions. Check upcoming timings below.</p>
                </div>
            </div>
            <a href="{{ route('client.videos') }}" class="btn-accent !py-2 !px-4 !text-xs no-underline shrink-0">Watch Recorded Aartis</a>
        </div>
    @endif

    <section>
        <div class="section-header">
            <div>
                <h2 class="section-title">Daily Temple Aarti Schedules</h2>
                <p class="section-subtitle">Live countdowns to the next scheduled temple aarti</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($scheduled as $temple)
                <article id="temple-{{ $temple->slug }}" class="surface-panel overflow-hidden flex flex-col">
                    <div class="relative aspect-video bg-black">
                        <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($temple->thumbnail, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $temple->temple_name }}" loading="lazy" class="w-full h-full object-cover">
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-black/75 text-amber-200 text-[11px] font-bold">
                            {{ $temple->schedule_label ?: 'Scheduled Aarti' }}
                        </span>
                        @if($temple->next_aarti_at)
                            <div class="absolute bottom-3 right-3 px-2.5 py-1 rounded-lg bg-black/80 text-xs font-bold text-white flex items-center gap-1.5">
                                <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-400"></i>
                                <span data-countdown-target="{{ $temple->next_aarti_at->toIso8601String() }}">--:--:--</span>
                            </div>
                        @endif
                    </div>
                    <div class="p-4 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="font-display text-base font-bold text-ink">{{ $temple->temple_name }}</h3>
                            <p class="text-xs text-accent font-semibold mt-0.5">{{ $temple->title }}</p>
                            <p class="text-xs text-ink-muted mt-2 flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> {{ $temple->location }}
                            </p>
                            @if($temple->description)
                                <p class="text-xs text-ink-2 mt-2 leading-relaxed">{{ $temple->description }}</p>
                            @endif
                        </div>
                        <div class="mt-4 pt-3 border-t border-theme flex items-center justify-between gap-2 text-xs">
                            <span class="text-ink-2 font-semibold">{{ $temple->aarti_time }}</span>
                            <button type="button" onclick="window.showBhaktiToast?.('Reminder saved for {{ addslashes($temple->temple_name) }}', 'success')" class="btn-ghost !py-1.5 !px-3 !text-xs">
                                <i data-lucide="bell-ring" class="w-3.5 h-3.5 text-accent"></i> Notify Me
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
