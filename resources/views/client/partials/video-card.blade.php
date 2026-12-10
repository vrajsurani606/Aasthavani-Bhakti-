@php
    $durText = $episode->duration_seconds ? gmdate($episode->duration_seconds >= 3600 ? 'G:i:s' : 'i:s', $episode->duration_seconds) : '';
@endphp
<a href="{{ route('client.watch', $episode->id) }}" class="media-card no-underline">
    <div class="card-art-wrap is-wide">
        <img
            src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($episode->thumbnail ?: $episode->series?->thumbnail, 'images/art/ram-ayodhya.jpg') }}"
            alt="{{ $episode->title }}"
            loading="lazy"
            class="card-art-img"
        >
        @if($episode->is_premium)
            <span class="badge-vip absolute top-2 left-2">VIP</span>
        @endif
        @if($durText)
            <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded bg-black/80 text-white text-[11px] font-semibold">{{ $durText }}</span>
        @endif
        <span class="card-play-fab"><i data-lucide="play" class="w-4 h-4 fill-current"></i></span>
    </div>
    <div class="card-title">{{ $episode->title }}</div>
    <div class="card-meta">{{ $episode->series?->title ?? 'Bhakti Video' }}</div>
</a>
