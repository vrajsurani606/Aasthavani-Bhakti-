@php
    $serialized = \App\Http\Controllers\Client\ClientPortalController::serializeTrack($track);
    $durationText = $track->duration_seconds ? gmdate($track->duration_seconds >= 3600 ? 'G:i:s' : 'i:s', $track->duration_seconds) : '';
@endphp
<article class="media-card group" data-track-row-id="{{ $track->id }}">
    <div class="card-art-wrap">
        <img
            src="{{ $serialized['thumbnail'] }}"
            alt="{{ $track->title }}"
            loading="lazy"
            class="card-art-img"
        >
        @if($track->is_premium)
            <span class="badge-vip absolute top-2 left-2">VIP</span>
        @endif
        @if($durationText)
            <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-black/75 text-white text-[11px] font-semibold">{{ $durationText }}</span>
        @endif
        <button
            type="button"
            class="card-play-fab"
            data-play-track='@json($serialized)'
            aria-label="Play {{ $track->title }}"
        >
            <i data-lucide="play" class="w-4 h-4 fill-current"></i>
        </button>
    </div>

    <div class="flex items-start justify-between gap-2 min-w-0">
        <div class="min-w-0 flex-1">
            <div class="card-title cursor-pointer" role="button" tabindex="0" data-play-track='@json($serialized)'>{{ $track->title }}</div>
            <div class="card-meta">
                @if(!empty($serialized['artist_slug']))
                    <a href="{{ route('client.artists.show', $serialized['artist_slug']) }}" class="text-ink-muted hover:text-accent no-underline">{{ $serialized['artist'] }}</a>
                @else
                    {{ $serialized['artist'] }}
                @endif
            </div>
        </div>
        <div class="flex items-center gap-0.5 shrink-0">
            <button type="button" data-fav-toggle="{{ $track->id }}" data-fav-type="audio_track" class="player-icon-btn !w-7 !h-7" title="Favorite">
                <i data-lucide="heart" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" data-enqueue-track='@json($serialized)' class="player-icon-btn !w-7 !h-7" title="Add to queue">
                <i data-lucide="list-plus" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </div>
</article>
