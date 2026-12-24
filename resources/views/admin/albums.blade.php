@extends('layouts.admin')

@section('title', __('Albums') . ' — ' . 'Aasthavani Admin')
@section('header_title', __('Albums'))

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 class="page-title-lg">{{ __('Albums') }}</h3>
                <span class="gold-pill">{{ $albums->count() }}</span>
            </div>
            <p class="page-subtitle">
                Manage devotional music albums. Click <strong>Manage Audio</strong> on any album to add or remove songs from Bhajan &amp; Audio.
            </p>
        </div>
        <button type="button" onclick="openModal('addAlbumModal')" class="btn-gold">
            <i class="fa-solid fa-plus"></i> Add Album
        </button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Cover</th>
                    <th>Title &amp; Artist</th>
                    <th>Category</th>
                    <th>Audio Tracks</th>
                    <th style="text-align: right;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($albums as $album)
                    <tr>
                        <td>
                            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($album->thumbnail, 'images/art/krishna-flute.jpg') }}"
                                 alt="{{ $album->title }}"
                                 style="width:46px;height:46px;border-radius:8px;object-fit:cover;border:1px solid var(--border-subtle);">
                        </td>
                        <td>
                            <strong style="color:var(--text-heading);">{{ $album->title }}</strong>
                            <div style="font-size:0.75rem;color:var(--gold-primary);">{{ $album->artist?->name ?: ($album->artist_narrator ?: 'Aasthavani') }}</div>
                        </td>
                        <td>{{ $album->category?->name ?? '—' }}</td>
                        <td><span class="gold-pill">{{ $album->tracks_count }} Tracks</span></td>
                        <td>
                            <div class="table-action-group" style="justify-content: flex-end;">
                                <button type="button"
                                        class="btn-outline"
                                        style="padding: 0.38rem 0.75rem; font-size: 0.78rem; color: var(--text-heading); border-color: var(--border-subtle);"
                                        onclick='openEditAlbumModal({
                                            id: {{ $album->id }},
                                            title: @json($album->title),
                                            artist_id: {{ $album->artist_id ?: "null" }},
                                            category_id: {{ $album->category_id ?: "null" }},
                                            deity_slug: @json($album->deity_slug),
                                            release_year: @json($album->release_year),
                                            thumbnail: @json($album->thumbnail),
                                            description: @json($album->description),
                                            is_featured: {{ $album->is_featured ? "true" : "false" }},
                                            track_ids: @json($album->tracks->pluck("id")->values())
                                        })'>
                                    <i class="fa-solid fa-music"></i> Manage Audio
                                </button>
                                <form method="POST" action="{{ route('admin.albums.delete', $album->id) }}" onsubmit="return confirm('Delete this album?');" style="display:inline;margin:0;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="action-btn action-btn-delete" title="Delete Album">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state-box">No albums yet. Click <strong>Add Album</strong> to create one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ADD ALBUM MODAL -->
<div id="addAlbumModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog" style="max-width: 640px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-compact-disc" style="color: var(--gold-primary);"></i> Add Devotional Album</h4>
            <button type="button" onclick="closeModal('addAlbumModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.albums.store') }}">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Album Title *</label>
                    <input type="text" name="title" required class="admin-control" placeholder="e.g. Morning Shiv Bhajans Vol. 1">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Artist</label>
                        <select name="artist_id" class="admin-control">
                            <option value="">Select Artist</option>
                            @foreach($artists as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Category</label>
                        <select name="category_id" class="admin-control">
                            <option value="">Select Category</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Deity Tag</label>
                        <input type="text" name="deity_slug" placeholder="krishna, shiv, ram..." class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Release Year</label>
                        <input type="number" name="release_year" value="2026" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Cover Path / URL</label>
                    <input type="text" name="thumbnail" placeholder="images/art/krishna-flute.jpg or https://..." class="admin-control">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Select Audio Tracks ({{ $tracks->count() }} available)</label>
                    <div style="max-height: 170px; overflow-y: auto; border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.65rem; background: var(--bg-subtle); display: grid; gap: 0.4rem;">
                        @forelse($tracks as $t)
                            <label style="display: flex; align-items: center; gap: 0.55rem; font-size: 0.85rem; cursor: pointer; padding: 0.25rem 0.35rem; border-radius: 6px; background: var(--bg-surface);">
                                <input type="checkbox" name="track_ids[]" value="{{ $t->id }}">
                                <span style="flex:1; color: var(--text-heading); font-weight: 500;">{{ $t->title }}</span>
                                <span style="font-size: 0.72rem; color: var(--text-muted);">{{ $t->artist_narrator ?: '' }}</span>
                            </label>
                        @empty
                            <div style="font-size: 0.8rem; color: var(--text-muted);">No audio tracks found. Upload songs in Bhajan &amp; Audio first.</div>
                        @endforelse
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Description</label>
                    <textarea name="description" rows="2" class="admin-control"></textarea>
                </div>
                <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.86rem;cursor:pointer;">
                    <input type="checkbox" name="is_featured" value="1"> Featured Album
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addAlbumModal')" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-check"></i> Save Album</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT ALBUM & MANAGE AUDIO MODAL -->
<div id="editAlbumModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog" style="max-width: 640px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-music" style="color: var(--gold-primary);"></i> Edit Album &amp; Manage Audio</h4>
            <button type="button" onclick="closeModal('editAlbumModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editAlbumForm" method="POST" action="">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Album Title *</label>
                    <input type="text" name="title" id="edit_al_title" required class="admin-control">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Artist</label>
                        <select name="artist_id" id="edit_al_artist" class="admin-control">
                            <option value="">Select Artist</option>
                            @foreach($artists as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Category</label>
                        <select name="category_id" id="edit_al_category" class="admin-control">
                            <option value="">Select Category</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Deity Tag</label>
                        <input type="text" name="deity_slug" id="edit_al_deity" class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Release Year</label>
                        <input type="number" name="release_year" id="edit_al_year" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Cover Path / URL</label>
                    <input type="text" name="thumbnail" id="edit_al_thumb" class="admin-control">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Tick Audio Tracks to Include in this Album</label>
                    <div style="max-height: 195px; overflow-y: auto; border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.65rem; background: var(--bg-subtle); display: grid; gap: 0.4rem;">
                        @forelse($tracks as $t)
                            <label style="display: flex; align-items: center; gap: 0.55rem; font-size: 0.85rem; cursor: pointer; padding: 0.25rem 0.35rem; border-radius: 6px; background: var(--bg-surface);">
                                <input type="checkbox" class="edit-al-track-cb" name="track_ids[]" value="{{ $t->id }}">
                                <span style="flex:1; color: var(--text-heading); font-weight: 500;">{{ $t->title }}</span>
                                <span style="font-size: 0.72rem; color: var(--text-muted);">{{ $t->artist_narrator ?: '' }}</span>
                            </label>
                        @empty
                            <div style="font-size: 0.8rem; color: var(--text-muted);">No audio tracks found.</div>
                        @endforelse
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Description</label>
                    <textarea name="description" id="edit_al_desc" rows="2" class="admin-control"></textarea>
                </div>
                <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.86rem;cursor:pointer;">
                    <input type="checkbox" name="is_featured" id="edit_al_featured" value="1"> Featured Album
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editAlbumModal')" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> Save Album &amp; Audio</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditAlbumModal(al) {
    document.getElementById('editAlbumForm').action = "{{ url('/admin/albums') }}/" + al.id;
    document.getElementById('edit_al_title').value = al.title || '';
    document.getElementById('edit_al_artist').value = al.artist_id || '';
    document.getElementById('edit_al_category').value = al.category_id || '';
    document.getElementById('edit_al_deity').value = al.deity_slug || '';
    document.getElementById('edit_al_year').value = al.release_year || '';
    document.getElementById('edit_al_thumb').value = al.thumbnail || '';
    document.getElementById('edit_al_desc').value = al.description || '';
    document.getElementById('edit_al_featured').checked = !!al.is_featured;

    const selected = new Set((al.track_ids || []).map(Number));
    document.querySelectorAll('.edit-al-track-cb').forEach((cb) => {
        cb.checked = selected.has(Number(cb.value));
    });
    openModal('editAlbumModal');
}
</script>
@endsection
