@php
    $serialized = \App\Http\Controllers\Client\ClientPortalController::serializeTrack($track);
    $durationText = $track->duration_seconds ? gmdate($track->duration_seconds >= 3600 ? 'G:i:s' : 'i:s', $track->duration_seconds) : '0:00';
@endphp
<div class="track-row" data-track-row-id="{{ $track->id }}">
    <button
        type="button"
        class="w-9 h-9 rounded-lg surface-elevated hover:border-amber-500 text-ink-2 grid place-items-center transition shrink-0 cursor-pointer"
        data-play-track='@json($serialized)'
        aria-label="Play {{ $track->title }}"
    >
        @if(isset($index))
            <span class="text-xs font-bold">{{ $index }}</span>
        @else
            <i data-lucide="play" class="w-4 h-4 fill-current"></i>
        @endif
    </button>

    <div class="flex items-center gap-3 min-w-0 cursor-pointer" data-play-track='@json($serialized)'>
        <img src="{{ $serialized['thumbnail'] }}" alt="{{ $track->title }}" loading="lazy" class="w-11 h-11 rounded-lg object-cover shrink-0 border border-theme">
        <div class="min-w-0 flex-1">
            <div class="text-sm font-bold text-ink truncate">{{ $track->title }}</div>
            <div class="text-xs text-ink-muted truncate">
                {{ $serialized['artist'] }}
                @if($track->album)
                    · {{ $track->album->title }}
                @endif
            </div>
        </div>
    </div>

    <div class="track-row-hide-sm text-xs text-ink-muted font-semibold tabular-nums">
        {{ $durationText }}
    </div>

    <div class="flex items-center gap-1 shrink-0">
        <button type="button" data-fav-toggle="{{ $track->id }}" data-fav-type="audio_track" class="player-icon-btn" title="Favorite">
            <i data-lucide="heart" class="w-4 h-4"></i>
        </button>
        <button type="button" data-add-to-playlist="{{ $track->id }}" class="player-icon-btn" title="Add to playlist">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
        </button>
        <button type="button" data-enqueue-track='@json($serialized)' class="player-icon-btn" title="Add to queue">
            <i data-lucide="list-plus" class="w-4 h-4"></i>
        </button>
    </div>
</div>
