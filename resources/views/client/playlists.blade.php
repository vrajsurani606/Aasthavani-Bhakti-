@extends('layouts.app')

@section('title', __('Playlists') . ' — ' . __('Bhakti Stream'))

@section('content')
<div class="page-container">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-5">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-accent">Curated & Personal</span>
            <h1 class="page-title mt-1">{{ __('Playlists') }}</h1>
            <p class="text-sm text-ink-muted mt-1">Listen to curated devotional playlists or build your own spiritual collection.</p>
        </div>
        @auth
            <button type="button" onclick="document.getElementById('createPlaylistModal').classList.add('is-open')" class="btn-accent shrink-0">
                <i data-lucide="plus" class="w-4 h-4"></i> Create Playlist
            </button>
        @else
            <button type="button" onclick="openLoginModal()" class="btn-accent shrink-0">
                <i data-lucide="plus" class="w-4 h-4"></i> Login to Create Playlist
            </button>
        @endauth
    </div>

    @if($userPlaylists->isNotEmpty())
        <section class="mb-8">
            <div class="section-header"><h2 class="section-title">Your Playlists</h2></div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach($userPlaylists as $playlist)
                    @include('client.partials.playlist-card', ['playlist' => $playlist])
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="section-header"><h2 class="section-title">Curated Devotional Collections</h2></div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach($editorial as $playlist)
                @include('client.partials.playlist-card', ['playlist' => $playlist])
            @endforeach
        </div>
    </section>
</div>

@auth
<div id="createPlaylistModal" class="bhakti-modal-backdrop" onclick="if(event.target===this) this.classList.remove('is-open')">
    <div class="bhakti-modal-card">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-display text-lg font-bold text-ink">Create New Playlist</h3>
            <button type="button" onclick="document.getElementById('createPlaylistModal').classList.remove('is-open')" class="player-icon-btn"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form method="POST" action="{{ route('client.playlists.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-ink-2 mb-1.5">Playlist Name</label>
                <input type="text" name="title" required maxlength="120" placeholder="e.g. Morning Krishna Bhajans" class="field-input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-2 mb-1.5">Description</label>
                <textarea name="description" rows="2" placeholder="Optional description" class="field-input"></textarea>
            </div>
            <label class="flex items-center gap-2 text-xs text-ink-2">
                <input type="checkbox" name="is_public" value="1" checked class="accent-amber-600"> Public playlist
            </label>
            <button type="submit" class="btn-accent w-full">Create Playlist</button>
        </form>
    </div>
</div>
@endauth
@endsection
