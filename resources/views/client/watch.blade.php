@extends('layouts.app')

@section('title', $episode->title . ' — ' . __('Bhakti Stream'))
@section('meta_description', $episode->description ?: "Watch {$episode->title} ({$episode->series->title}) in HD on Aasthavani.")
@section('meta_keywords', $episode->title . ', ' . $episode->series->title . ', Aasthavani')

@section('content')
<div class="page-container">
    <nav class="flex flex-wrap items-center gap-2 text-xs text-ink-muted mb-4" aria-label="Breadcrumb">
        <a href="{{ route('client.home') }}" class="hover:text-ink no-underline text-ink-muted">{{ __('Home') }}</a>
        <span>/</span>
        <a href="{{ route('client.series', $episode->series_id) }}" class="hover:text-ink no-underline text-ink-muted">{{ $episode->series->title }}</a>
        <span>/</span>
        <span class="text-accent font-semibold truncate">{{ $episode->title }}</span>
    </nav>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <div class="xl:col-span-2">
            <div class="relative bg-black rounded-2xl overflow-hidden border border-theme shadow-xl">
                @if($episode->is_premium && !(Auth::check() && Auth::user()->isVip()))
                    <div class="aspect-video flex items-center justify-center p-6 text-center bg-[#1C1917]">
                        <div class="max-w-md">
                            <div class="w-14 h-14 rounded-full bg-amber-500/20 border border-amber-400/40 text-amber-300 grid place-items-center mx-auto mb-4">
                                <i data-lucide="crown" class="w-7 h-7"></i>
                            </div>
                            <h2 class="font-display text-xl font-extrabold !text-white mb-2">VIP Membership Required</h2>
                            <p class="text-sm text-stone-300 mb-5">Start your 7-day free trial or unlock VIP access to watch all sacred episodes and katha discourses in HD.</p>
                            <div class="flex flex-wrap justify-center gap-3">
                                <a href="{{ route('client.pricing') }}" class="btn-accent no-underline">View VIP Plans</a>
                                @guest
                                    <button type="button" onclick="openLoginModal()" class="px-4 py-2 rounded-full bg-white/15 text-white text-xs font-bold">{{ __('Login / OTP') }}</button>
                                @endguest
                            </div>
                        </div>
                    </div>
                @else
                    <video
                        id="bhaktiVideoPlayer"
                        controls
                        playsinline
                        poster="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($episode->thumbnail ?: $episode->series->banner, 'images/art/ram-ayodhya.jpg') }}"
                        data-video-src="{{ $episode->video_url }}"
                        data-video-title="{{ $episode->title }}"
                        data-video-artist="{{ $episode->series->artist_narrator ?: $episode->series->title }}"
                        data-video-poster="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($episode->thumbnail ?: $episode->series->banner, 'images/art/ram-ayodhya.jpg') }}"
                        data-video-url="{{ route('client.watch', $episode->id) }}"
                        class="w-full aspect-video bg-black"
                    >
                        @if(is_array($episode->subtitle_tracks))
                            @foreach($episode->subtitle_tracks as $sub)
                                @if(!empty($sub['url']))
                                    <track kind="subtitles" src="{{ $sub['url'] }}" srclang="{{ $sub['lang'] ?? 'en' }}" label="{{ $sub['label'] ?? 'Subtitles' }}">
                                @endif
                            @endforeach
                        @endif
                    </video>
                @endif
            </div>

            <div class="mt-4 surface-panel p-5">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span class="badge-soft">{{ $episode->series->category?->name ?? 'Devotional' }}</span>
                            @if($episode->is_premium)
                                <span class="badge-vip">VIP</span>
                            @endif
                            <span class="text-xs text-ink-muted">{{ number_format($episode->views_count) }} views</span>
                        </div>
                        <h1 class="font-display text-xl sm:text-2xl font-extrabold text-ink">{{ $episode->title }}</h1>
                        <p class="text-xs text-ink-muted mt-1">{{ $episode->series->artist_narrator ?: 'Aasthavani' }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <select id="videoSpeedSelect" onchange="const v=document.getElementById('bhaktiVideoPlayer'); if(v) v.playbackRate=Number(this.value);" class="field-input !w-auto !rounded-full !py-2 !px-3 !text-xs font-bold">
                            <option value="0.75">0.75x</option>
                            <option value="1" selected>1x Speed</option>
                            <option value="1.25">1.25x</option>
                            <option value="1.5">1.5x</option>
                        </select>
                        <button type="button" onclick="window.bhaktiPopOutVideo?.('#bhaktiVideoPlayer')" class="btn-ghost !py-2 !px-3.5 !text-xs">
                            <i data-lucide="picture-in-picture-2" class="w-4 h-4"></i> Mini Popup
                        </button>
                        <button type="button" data-fav-toggle="{{ $episode->id }}" data-fav-type="episode" class="btn-ghost !py-2 !px-3.5 !text-xs {{ $isFavorited ? 'is-active' : '' }}">
                            <i data-lucide="heart" class="w-4 h-4"></i> Favorite
                        </button>
                        <button type="button" onclick="navigator.clipboard?.writeText(window.location.href); window.showBhaktiToast?.('Video link copied', 'success');" class="btn-ghost !py-2 !px-3.5 !text-xs">
                            <i data-lucide="share-2" class="w-4 h-4"></i> Share
                        </button>
                    </div>
                </div>

                @if($episode->description)
                    <p class="text-sm text-ink-2 mt-4 pt-4 border-t border-theme leading-relaxed">{{ $episode->description }}</p>
                @endif
            </div>
        </div>

        <aside class="surface-panel p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-display text-base font-bold text-ink">Up Next in Series</h2>
                <a href="{{ route('client.series', $episode->series_id) }}" class="text-xs text-accent font-semibold no-underline">View All</a>
            </div>
            <div class="space-y-2 max-h-[540px] overflow-y-auto pr-1">
                @foreach($episode->series->episodes as $ep)
                    <a href="{{ route('client.watch', $ep->id) }}" class="flex items-center gap-3 p-2.5 rounded-xl no-underline transition {{ $ep->id === $episode->id ? 'badge-soft !rounded-xl' : 'hover:bg-black/5 border border-transparent' }}">
                        <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($ep->thumbnail ?: $episode->series->thumbnail, 'images/art/ram-ayodhya.jpg') }}" alt="{{ $ep->title }}" class="w-20 aspect-video rounded-lg object-cover shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold truncate {{ $ep->id === $episode->id ? 'text-accent' : 'text-ink' }}">
                                {{ $ep->episode_number }}. {{ $ep->title }}
                            </div>
                            <div class="text-[11px] text-ink-muted mt-0.5">
                                {{ $ep->duration_seconds ? gmdate('i:s', $ep->duration_seconds) : '' }}
                                @if($ep->is_premium) · VIP @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </aside>
    </div>

    @if($relatedEpisodes->isNotEmpty())
        <section class="mt-8">
            <div class="section-header">
                <h2 class="section-title">Related Devotional Videos</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($relatedEpisodes as $rel)
                    @include('client.partials.video-card', ['episode' => $rel])
                @endforeach
            </div>
        </section>
    @endif
</div>

<script>
    (function bindVideoProgress() {
        const video = document.getElementById('bhaktiVideoPlayer');
        if (!video || !window.__BHAKTI_CONFIG__?.isAuthenticated) return;
        let lastSent = 0;
        video.addEventListener('timeupdate', () => {
            const now = Date.now();
            if (now - lastSent < 12000) return;
            lastSent = now;
            fetch(@json(route('web.playback.progress')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    media_type: 'episode',
                    media_id: {{ $episode->id }},
                    position_seconds: Math.floor(video.currentTime || 0),
                    total_seconds: Math.floor(video.duration || {{ (int)$episode->duration_seconds }}),
                })
            }).catch(() => {});
        });
    })();
</script>
@endsection
