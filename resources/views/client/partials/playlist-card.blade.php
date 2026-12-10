<a href="{{ route('client.playlists.show', $playlist->slug) }}" class="media-card no-underline">
    <div class="card-art-wrap">
        <img
            src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($playlist->cover_image, 'images/art/vedic-meditation.jpg') }}"
            alt="{{ $playlist->title }}"
            loading="lazy"
            class="card-art-img"
        >
        <span class="card-play-fab"><i data-lucide="play" class="w-4 h-4 fill-current"></i></span>
    </div>
    <div class="card-title">{{ $playlist->title }}</div>
    <div class="card-meta">{{ $playlist->tracks_count ?? 0 }} {{ __('Tracks') }} · {{ $playlist->is_editorial ? __('Curated') : __('Personal') }}</div>
</a>
