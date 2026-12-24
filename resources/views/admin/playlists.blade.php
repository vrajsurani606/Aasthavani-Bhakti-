@extends('layouts.admin')

@section('title', __('Playlists') . ' — ' . 'Aasthavani Admin')
@section('header_title', __('Playlists'))

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 class="page-title-lg">Editorial &amp; User Playlists</h3>
                <span class="gold-pill">{{ $playlists->count() }}</span>
            </div>
            <p class="page-subtitle">
                Group existing songs from <strong>Bhajan &amp; Audio</strong> into curated playlists. Click <strong>Manage Songs</strong> on any playlist to add or remove songs.
            </p>
        </div>
        <button type="button" onclick="openModal('addPlaylistModal')" class="btn-gold">
            <i class="fa-solid fa-plus"></i> Create Playlist
        </button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Cover</th>
                    <th>Title &amp; Mood</th>
                    <th>Type</th>
                    <th>Songs</th>
                    <th style="text-align: right;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($playlists as $pl)
                    <tr>
                        <td>
                            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($pl->cover_image, 'images/art/vedic-meditation.jpg') }}"
                                 alt="{{ $pl->title }}"
                                 style="width:46px;height:46px;border-radius:8px;object-fit:cover;border:1px solid var(--border-subtle);">
                        </td>
                        <td>
                            <strong style="color:var(--text-heading);">{{ $pl->title }}</strong>
                            <div style="font-size:0.75rem;color:var(--text-muted);">
                                {{ $pl->deity_slug ?: 'General' }}{{ $pl->mood_tag ? ' · ' . $pl->mood_tag : '' }}
                            </div>
                        </td>
                        <td>
                            <span class="status-pill {{ $pl->is_editorial ? 'status-warning' : 'status-info' }}">
                                {{ $pl->is_editorial ? 'Editorial' : 'User' }}
                            </span>
                        </td>
                        <td>
                            <span class="gold-pill">{{ $pl->tracks_count }} Songs</span>
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: flex-end;">
                                <button type="button"
                                        class="btn-outline"
                                        style="padding: 0.38rem 0.75rem; font-size: 0.78rem; color: var(--text-heading); border-color: var(--border-subtle);"
                                        onclick='openEditPlaylistModal({
                                            id: {{ $pl->id }},
                                            title: @json($pl->title),
                                            deity_slug: @json($pl->deity_slug),
                                            mood_tag: @json($pl->mood_tag),
                                            cover_image: @json($pl->cover_image),
                                            is_featured: {{ $pl->is_featured ? "true" : "false" }},
                                            track_ids: @json($pl->tracks->pluck("id")->values())
                                        })'>
                                    <i class="fa-solid fa-music"></i> Manage Songs
                                </button>
                                <form method="POST" action="{{ route('admin.playlists.delete', $pl->id) }}" onsubmit="return confirm('Delete this playlist?');" style="display:inline;margin:0;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="action-btn action-btn-delete" title="Delete Playlist">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-state-box">No playlists yet. Click <strong>Create Playlist</strong> to group songs.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- CREATE PLAYLIST MODAL -->
<div id="addPlaylistModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog" style="max-width: 620px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-list-music" style="color: var(--gold-primary);"></i> Create Curated Playlist</h4>
            <button type="button" onclick="closeModal('addPlaylistModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.playlists.store') }}">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Playlist Title *</label>
                    <input type="text" name="title" required class="admin-control" placeholder="e.g. Morning Aarti Collection">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Deity Tag</label>
                        <input type="text" name="deity_slug" placeholder="krishna, shiv..." class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Mood / Time</label>
                        <input type="text" name="mood_tag" placeholder="morning, evening, meditation" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Cover Image URL</label>
                    <input type="text" name="cover_image" placeholder="images/art/vedic-meditation.jpg or https://..." class="admin-control">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Select Songs from Bhajan &amp; Audio ({{ $tracks->count() }} available)</label>
                    <div style="max-height: 190px; overflow-y: auto; border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.65rem; background: var(--bg-subtle); display: grid; gap: 0.4rem;">
                        @forelse($tracks as $t)
                            <label style="display: flex; align-items: center; gap: 0.55rem; font-size: 0.85rem; cursor: pointer; padding: 0.25rem 0.35rem; border-radius: 6px; background: var(--bg-surface);">
                                <input type="checkbox" name="track_ids[]" value="{{ $t->id }}">
                                <span style="flex:1; color: var(--text-heading); font-weight: 500;">{{ $t->title }}</span>
                                <span style="font-size: 0.72rem; color: var(--text-muted);">{{ $t->artist_narrator ?: '' }}</span>
                            </label>
                        @empty
                            <div style="font-size: 0.8rem; color: var(--text-muted);">No published audio tracks found. Add songs in Bhajan &amp; Audio first.</div>
                        @endforelse
                    </div>
                </div>
                <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.86rem;cursor:pointer;">
                    <input type="checkbox" name="is_featured" value="1" checked> Featured Collection
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addPlaylistModal')" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-check"></i> Save Playlist</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT PLAYLIST & MANAGE SONGS MODAL -->
<div id="editPlaylistModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog" style="max-width: 620px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-music" style="color: var(--gold-primary);"></i> Edit Playlist &amp; Manage Songs</h4>
            <button type="button" onclick="closeModal('editPlaylistModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editPlaylistForm" method="POST" action="">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Playlist Title *</label>
                    <input type="text" name="title" id="edit_pl_title" required class="admin-control">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Deity Tag</label>
                        <input type="text" name="deity_slug" id="edit_pl_deity" class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Mood / Time</label>
                        <input type="text" name="mood_tag" id="edit_pl_mood" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Cover Image URL</label>
                    <input type="text" name="cover_image" id="edit_pl_cover" class="admin-control">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Tick Songs to Include in this Playlist</label>
                    <div id="edit_pl_tracks_box" style="max-height: 210px; overflow-y: auto; border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.65rem; background: var(--bg-subtle); display: grid; gap: 0.4rem;">
                        @forelse($tracks as $t)
                            <label style="display: flex; align-items: center; gap: 0.55rem; font-size: 0.85rem; cursor: pointer; padding: 0.25rem 0.35rem; border-radius: 6px; background: var(--bg-surface);">
                                <input type="checkbox" class="edit-pl-track-cb" name="track_ids[]" value="{{ $t->id }}">
                                <span style="flex:1; color: var(--text-heading); font-weight: 500;">{{ $t->title }}</span>
                                <span style="font-size: 0.72rem; color: var(--text-muted);">{{ $t->artist_narrator ?: '' }}</span>
                            </label>
                        @empty
                            <div style="font-size: 0.8rem; color: var(--text-muted);">No published audio tracks found. Add songs in Bhajan &amp; Audio first.</div>
                        @endforelse
                    </div>
                </div>
                <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.86rem;cursor:pointer;">
                    <input type="checkbox" name="is_featured" id="edit_pl_featured" value="1"> Featured Collection
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editPlaylistModal')" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> Save Songs</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditPlaylistModal(pl) {
    document.getElementById('editPlaylistForm').action = "{{ url('/admin/playlists') }}/" + pl.id;
    document.getElementById('edit_pl_title').value = pl.title || '';
    document.getElementById('edit_pl_deity').value = pl.deity_slug || '';
    document.getElementById('edit_pl_mood').value = pl.mood_tag || '';
    document.getElementById('edit_pl_cover').value = pl.cover_image || '';
    document.getElementById('edit_pl_featured').checked = !!pl.is_featured;

    const selected = new Set((pl.track_ids || []).map(Number));
    document.querySelectorAll('.edit-pl-track-cb').forEach((cb) => {
        cb.checked = selected.has(Number(cb.value));
    });
    openModal('editPlaylistModal');
}
</script>
@endsection
