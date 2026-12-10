@extends('layouts.admin')

@section('title', __('Playlists') . ' — ' . __('Bhakti Stream'))
@section('header_title', __('Playlists'))

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.2rem; font-weight: 800; color: var(--text-heading);">Editorial & User Playlists ({{ $playlists->count() }})</h3>
            <p style="font-size: 0.8rem; color: var(--text-muted);">Curate morning, evening, and deity-specific devotional playlists.</p>
        </div>
        <button type="button" onclick="openModal('addPlaylistModal')" class="btn-gold"><i class="fa-solid fa-circle-plus"></i> Create Playlist</button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Cover</th>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Tracks</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($playlists as $pl)
                    <tr>
                        <td><img src="{{ $pl->cover_image }}" alt="{{ $pl->title }}" style="width:44px;height:44px;border-radius:8px;object-fit:cover;"></td>
                        <td><strong style="color:var(--text-heading);">{{ $pl->title }}</strong><div style="font-size:0.75rem;color:var(--text-muted);">{{ $pl->mood_tag }}</div></td>
                        <td><span class="status-pill {{ $pl->is_editorial ? 'status-warning' : 'status-info' }}">{{ $pl->is_editorial ? 'Editorial' : 'User' }}</span></td>
                        <td>{{ $pl->tracks_count }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.playlists.delete', $pl->id) }}" onsubmit="return confirm('Delete this playlist?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn action-btn-delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:2rem;">No playlists yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="addPlaylistModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Create Curated Playlist</h3>
            <button type="button" onclick="closeModal('addPlaylistModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.playlists.store') }}">
            @csrf
            <div class="admin-modal-body" style="display:grid;gap:0.9rem;">
                <div><label class="admin-form-label">Title</label><input type="text" name="title" required class="admin-form-input"></div>
                <div class="admin-form-row">
                    <div><label class="admin-form-label">Deity Tag</label><input type="text" name="deity_slug" placeholder="krishna, shiv..." class="admin-form-input"></div>
                    <div><label class="admin-form-label">Mood / Time</label><input type="text" name="mood_tag" placeholder="morning, evening, meditation" class="admin-form-input"></div>
                </div>
                <div><label class="admin-form-label">Cover Path / Image URL</label><input type="text" name="cover_image" placeholder="images/art/vedic-meditation.jpg or https://..." class="admin-form-input"></div>
                <div>
                    <label class="admin-form-label">Include Tracks</label>
                    <select name="track_ids[]" multiple class="admin-form-input" style="min-height:130px;">
                        @foreach($tracks as $t)
                            <option value="{{ $t->id }}">{{ $t->title }}</option>
                        @endforeach
                    </select>
                </div>
                <label style="display:flex;align-items:center;gap:0.5rem;"><input type="checkbox" name="is_featured" value="1" checked> Featured Collection</label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addPlaylistModal')" class="btn-outline">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold">{{ __('Save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
