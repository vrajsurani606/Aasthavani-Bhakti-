<a href="{{ route('client.artists.show', $artist->slug) }}" class="media-card text-center no-underline">
    <div class="card-art-wrap is-circle mx-auto w-full">
        <img
            src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($artist->avatar, 'images/art/artist-male.jpg') }}"
            alt="{{ $artist->name }}"
            loading="lazy"
            class="card-art-img"
        >
    </div>
    <div class="card-title">{{ $artist->name }}</div>
    <div class="card-meta">{{ $artist->title ?: __('Devotional Artist') }}</div>
</a>
