@extends('layouts.admin')

@section('title', __('Artists') . ' — ' . 'Aasthavani Admin')
@section('header_title', __('Artists'))

@section('content')
<div class="glass-card" style="margin-bottom: 1.5rem;">
    <div class="table-top-bar">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.2rem; font-weight: 800; color: var(--text-heading);">{{ __('Artists') }} ({{ $artists->count() }})</h3>
            <p style="font-size: 0.8rem; color: var(--text-muted);">Manage devotional singers, classical vocalists, and katha narrators.</p>
        </div>
        <button type="button" onclick="openModal('addArtistModal')" class="btn-gold"><i class="fa-solid fa-circle-plus"></i> Add Artist</button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Avatar</th>
                    <th>Name & Title</th>
                    <th>Deity</th>
                    <th>Tracks / Albums</th>
                    <th>Status</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($artists as $artist)
                    <tr>
                        <td><img src="{{ $artist->avatar }}" alt="{{ $artist->name }}" style="width:42px;height:42px;border-radius:50%;object-fit:cover;"></td>
                        <td>
                            <strong style="color:var(--text-heading);">{{ $artist->name }}</strong>
                            <div style="font-size:0.75rem;color:var(--text-muted);">{{ $artist->title }}</div>
                        </td>
                        <td>{{ $artist->primary_deity ?: '—' }}</td>
                        <td>{{ $artist->audio_tracks_count }} tracks · {{ $artist->audio_albums_count }} albums</td>
                        <td>
                            @if($artist->is_featured)<span class="gold-pill" style="font-size:0.65rem;">Featured</span>@endif
                            <span class="status-pill {{ $artist->is_active ? 'status-active' : 'status-danger' }}">{{ $artist->is_active ? __('Active') : 'Hidden' }}</span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.artists.delete', $artist->id) }}" onsubmit="return confirm('Delete this artist?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn action-btn-delete" title="{{ __('Delete') }}"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:2rem;">No artists added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="addArtistModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Add Devotional Artist</h3>
            <button type="button" onclick="closeModal('addArtistModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.artists.store') }}">
            @csrf
            <div class="admin-modal-body" style="display:grid;gap:0.9rem;">
                <div><label class="admin-form-label">Name</label><input type="text" name="name" required class="admin-form-input"></div>
                <div><label class="admin-form-label">Title / Role</label><input type="text" name="title" placeholder="e.g. Bhajan Samrat" class="admin-form-input"></div>
                <div class="admin-form-row">
                    <div><label class="admin-form-label">Primary Deity</label><input type="text" name="primary_deity" placeholder="krishna, shiv, ram..." class="admin-form-input"></div>
                    <div><label class="admin-form-label">Language</label><select name="language" class="admin-form-input"><option value="hi">Hindi</option><option value="gu">Gujarati</option><option value="sa">Sanskrit</option><option value="en">English</option></select></div>
                </div>
                <div><label class="admin-form-label">Avatar Path / Image URL</label><input type="text" name="avatar" placeholder="images/art/artist-male.jpg or https://..." class="admin-form-input"></div>
                <div><label class="admin-form-label">Biography</label><textarea name="bio" rows="3" class="admin-form-input"></textarea></div>
                <label style="display:flex;align-items:center;gap:0.5rem;"><input type="checkbox" name="is_featured" value="1"> Featured on Homepage</label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addArtistModal')" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold">{{ __('Save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
