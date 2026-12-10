<a href="{{ route('client.albums.show', $album->slug) }}" class="media-card no-underline">
    <div class="card-art-wrap">
        <img
            src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($album->thumbnail ?: $album->banner, 'images/art/krishna-flute.jpg') }}"
            alt="{{ $album->title }}"
            loading="lazy"
            class="card-art-img"
        >
        <span class="card-play-fab"><i data-lucide="disc-3" class="w-4 h-4"></i></span>
    </div>
    <div class="card-title">{{ $album->title }}</div>
    <div class="card-meta">{{ $album->artist?->name ?: $album->artist_narrator }} · {{ $album->tracks_count ?? $album->tracks()->count() }} {{ __('Tracks') }}</div>
</a>
