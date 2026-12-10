@extends('layouts.admin')

@section('title', __('Albums') . ' — ' . __('Bhakti Stream'))
@section('header_title', __('Albums'))

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.2rem; font-weight: 800; color: var(--text-heading);">{{ __('Albums') }} ({{ $albums->count() }})</h3>
            <p style="font-size: 0.8rem; color: var(--text-muted);">Manage devotional music albums and compilations.</p>
        </div>
        <button type="button" onclick="openModal('addAlbumModal')" class="btn-gold"><i class="fa-solid fa-circle-plus"></i> Add Album</button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Cover</th>
                    <th>Title & Artist</th>
                    <th>Category</th>
                    <th>Tracks</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($albums as $album)
                    <tr>
                        <td><img src="{{ $album->thumbnail }}" alt="{{ $album->title }}" style="width:46px;height:46px;border-radius:8px;object-fit:cover;"></td>
                        <td>
                            <strong style="color:var(--text-heading);">{{ $album->title }}</strong>
                            <div style="font-size:0.75rem;color:var(--gold-primary);">{{ $album->artist?->name ?: $album->artist_narrator }}</div>
                        </td>
                        <td>{{ $album->category?->name ?? '—' }}</td>
                        <td>{{ $album->tracks_count }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.albums.delete', $album->id) }}" onsubmit="return confirm('Delete this album?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn action-btn-delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:2rem;">No albums yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="addAlbumModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Add Devotional Album</h3>
            <button type="button" onclick="closeModal('addAlbumModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.albums.store') }}">
            @csrf
            <div class="admin-modal-body" style="display:grid;gap:0.9rem;">
                <div><label class="admin-form-label">Album Title</label><input type="text" name="title" required class="admin-form-input"></div>
                <div class="admin-form-row">
                    <div><label class="admin-form-label">Artist</label><select name="artist_id" class="admin-form-input"><option value="">Select Artist</option>@foreach($artists as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
                    <div><label class="admin-form-label">Category</label><select name="category_id" class="admin-form-input"><option value="">Select Category</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                </div>
                <div class="admin-form-row">
                    <div><label class="admin-form-label">Deity Tag</label><input type="text" name="deity_slug" placeholder="krishna, shiv, ram..." class="admin-form-input"></div>
                    <div><label class="admin-form-label">Release Year</label><input type="number" name="release_year" value="2026" class="admin-form-input"></div>
                </div>
                <div><label class="admin-form-label">Cover Path / URL</label><input type="text" name="thumbnail" placeholder="images/art/krishna-flute.jpg or https://..." class="admin-form-input"></div>
                <div><label class="admin-form-label">Description</label><textarea name="description" rows="2" class="admin-form-input"></textarea></div>
                <label style="display:flex;align-items:center;gap:0.5rem;"><input type="checkbox" name="is_featured" value="1"> Featured Album</label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addAlbumModal')" class="btn-outline">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold">{{ __('Save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
