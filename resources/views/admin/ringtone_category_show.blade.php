@extends('layouts.admin')

@section('title', $category->name_en . ' — Ringtones — Aasthavani Admin')
@section('header_title', 'Ringtones / ' . $category->name_en)

@section('content')
<div class="glass-card">
    <div class="table-top-bar" style="margin-bottom: 1.25rem;">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <a href="{{ route('admin.ringtones') }}" class="btn-outline" style="text-decoration: none; color: var(--text-heading); border-color: var(--border-subtle);">
                <i class="fa-solid fa-arrow-left"></i> Categories
            </a>
            <div style="width: 60px; height: 60px; border-radius: 50%; overflow: hidden; background: var(--bg-subtle); border: 1px solid var(--border-subtle); flex-shrink: 0;">
                @if($category->thumbnail_url)
                    <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($category->thumbnail_url) }}"
                         alt="{{ $category->name_en }}"
                         style="width: 100%; height: 100%; object-fit: cover; display: block;">
                @else
                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 1.4rem;">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                @endif
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                    <h3 class="page-title-lg" style="margin: 0;">{{ $category->name_en }}</h3>
                    <span class="gold-pill">{{ $ringtones->total() }} Tones</span>
                    <span class="status-pill {{ $category->is_active ? 'status-active' : 'status-danger' }}">
                        {{ $category->is_active ? 'Active' : 'Hidden' }}
                    </span>
                </div>
                <p class="page-subtitle" style="margin: 0.2rem 0 0;">
                    {{ $category->name_hi ?: '—' }} &middot; {{ $category->name_gu ?: '—' }} &middot;
                    Slug: <code style="background: var(--bg-subtle); padding: 0.1rem 0.35rem; border-radius: 4px;">{{ $category->slug }}</code>
                </p>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
            <button type="button" onclick="openModal('addSingleRingtoneModal')" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);">
                <i class="fa-solid fa-link"></i> Add Single / URL
            </button>
            <button type="button" onclick="openModal('bulkUploadRingtoneModal')" class="btn-gold">
                <i class="fa-solid fa-cloud-arrow-up"></i> Bulk Upload (MP3 / M4A)
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 56px;">Art</th>
                    <th>Title (EN / HI / GU)</th>
                    <th>Type</th>
                    <th>Preview</th>
                    <th>Status</th>
                    <th style="width: 110px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ringtones as $r)
                    <tr>
                        <td>
                            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($r->thumbnail_url ?: $category->thumbnail_url, 'images/art/aarti-thali.jpg') }}"
                                 alt="{{ $r->title_en }}"
                                 style="width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border-subtle);">
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.88rem; display: block;">{{ $r->title_en }}</strong>
                            @if($r->title_hi || $r->title_gu)
                                <span style="font-size: 0.74rem; color: var(--text-muted);">{{ $r->title_hi ?: '-' }} &middot; {{ $r->title_gu ?: '-' }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="status-pill {{ $r->tone_type === 'message_tone' ? 'status-warning' : 'status-active' }}">
                                {{ $r->tone_type === 'message_tone' ? 'Message Tone' : 'Ringtone' }}
                            </span>
                            <span style="font-size: 0.72rem; color: var(--text-muted); margin-left: 0.35rem;">{{ $r->duration_seconds }}s</span>
                        </td>
                        <td>
                            <audio src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($r->audio_url) }}" controls preload="none" style="height: 30px; max-width: 220px;"></audio>
                        </td>
                        <td>
                            <span class="status-pill {{ $r->is_active ? 'status-active' : 'status-danger' }}">
                                {{ $r->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: flex-end;">
                                <button type="button" class="action-btn action-btn-edit" title="Edit Ringtone"
                                        onclick='openEditRingtoneModal(@json($r))'>
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form action="{{ route('admin.ringtones.delete', $r->id) }}" method="POST" onsubmit="return confirm('Delete this ringtone?');" style="display: inline; margin: 0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn action-btn-delete" title="Delete">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-state-box">
                            No ringtones in <strong>{{ $category->name_en }}</strong> yet. Click <strong>Bulk Upload (MP3 / M4A)</strong> to add tones.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.25rem;">
        {{ $ringtones->links() }}
    </div>
</div>

<!-- BULK UPLOAD RINGTONES MODAL -->
<div class="admin-modal-backdrop" id="bulkUploadRingtoneModal">
    <div class="admin-modal-dialog" style="max-width: 580px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-cloud-arrow-up" style="color: var(--gold-primary);"></i> Bulk Upload to {{ $category->name_en }}</h4>
            <button type="button" onclick="closeModal('bulkUploadRingtoneModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.ringtones.categories.bulk', $category->id) }}" enctype="multipart/form-data">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Select Multiple Audio Files (MP3, M4A, WAV, OGG, AAC — max 30) *</label>
                    <input type="file" name="files[]" class="admin-control" multiple required accept=".mp3,.m4a,.wav,.ogg,.aac,audio/*">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Tone Type *</label>
                        <select name="tone_type" class="admin-control" required>
                            <option value="ringtone">Ringtone</option>
                            <option value="message_tone">Message Tone</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Default Duration (sec)</label>
                        <input type="number" name="duration_seconds" class="admin-control" value="20" min="1" max="300">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Optional Title Prefix</label>
                    <input type="text" name="title_prefix" class="admin-control" placeholder="e.g. {{ $category->name_en }} Tone (blank = file names)">
                </div>
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_popular" value="1"> Popular
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_premium" value="1"> VIP Only
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);" onclick="closeModal('bulkUploadRingtoneModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-cloud-arrow-up"></i> Upload All</button>
            </div>
        </form>
    </div>
</div>

<!-- ADD SINGLE / URL RINGTONE MODAL -->
<div class="admin-modal-backdrop" id="addSingleRingtoneModal">
    <div class="admin-modal-dialog" style="max-width: 620px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-plus" style="color: var(--gold-primary);"></i> Add Ringtone to {{ $category->name_en }}</h4>
            <button type="button" onclick="closeModal('addSingleRingtoneModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('admin.ringtones.store') }}" method="POST">
            @csrf
            <input type="hidden" name="category_id" value="{{ $category->id }}">
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Tone Type *</label>
                        <select name="tone_type" class="admin-control" required>
                            <option value="ringtone">Ringtone</option>
                            <option value="message_tone">Message Tone</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Duration (seconds)</label>
                        <input type="number" name="duration_seconds" class="admin-control" value="20" min="1" max="300">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Title (English) *</label>
                    <input type="text" name="title_en" class="admin-control" required placeholder="e.g. Om Namah Shivaya">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Title (Hindi)</label>
                        <input type="text" name="title_hi" class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Title (Gujarati)</label>
                        <input type="text" name="title_gu" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Audio URL (.mp3 / .m4a) *</label>
                    <input type="text" name="audio_url" class="admin-control" required placeholder="https://.../tone.mp3">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Thumbnail URL (optional)</label>
                    <input type="text" name="thumbnail_url" class="admin-control" value="{{ $category->thumbnail_url }}">
                </div>
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_popular" value="1"> Popular
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_premium" value="1"> VIP Only
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_active" value="1" checked> Active
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);" onclick="closeModal('addSingleRingtoneModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-check"></i> Save Ringtone</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT RINGTONE MODAL -->
<div class="admin-modal-backdrop" id="editRingtoneModal">
    <div class="admin-modal-dialog" style="max-width: 620px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-pen" style="color: var(--gold-primary);"></i> Edit Ringtone</h4>
            <button type="button" onclick="closeModal('editRingtoneModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editRingtoneForm" action="" method="POST">
            @csrf
            <input type="hidden" name="category_id" id="edit_r_cat_id" value="{{ $category->id }}">
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Tone Type *</label>
                        <select name="tone_type" id="edit_r_type" class="admin-control" required>
                            <option value="ringtone">Ringtone</option>
                            <option value="message_tone">Message Tone</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Duration (seconds)</label>
                        <input type="number" name="duration_seconds" id="edit_r_dur" class="admin-control" min="1" max="300">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Title (English) *</label>
                    <input type="text" name="title_en" id="edit_r_en" class="admin-control" required>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Title (Hindi)</label>
                        <input type="text" name="title_hi" id="edit_r_hi" class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Title (Gujarati)</label>
                        <input type="text" name="title_gu" id="edit_r_gu" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Audio URL (.mp3 / .m4a) *</label>
                    <input type="text" name="audio_url" id="edit_r_audio" class="admin-control" required>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Thumbnail URL</label>
                    <input type="text" name="thumbnail_url" id="edit_r_thumb" class="admin-control">
                </div>
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_popular" id="edit_r_pop" value="1"> Popular
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_premium" id="edit_r_prem" value="1"> VIP Only
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_active" id="edit_r_act" value="1"> Active
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);" onclick="closeModal('editRingtoneModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditRingtoneModal(r) {
    document.getElementById('editRingtoneForm').action = "{{ url('/admin/ringtones') }}/" + r.id;
    document.getElementById('edit_r_cat_id').value = r.category_id || {{ $category->id }};
    document.getElementById('edit_r_type').value = r.tone_type || 'ringtone';
    document.getElementById('edit_r_dur').value = r.duration_seconds || 15;
    document.getElementById('edit_r_en').value = r.title_en || '';
    document.getElementById('edit_r_hi').value = r.title_hi || '';
    document.getElementById('edit_r_gu').value = r.title_gu || '';
    document.getElementById('edit_r_audio').value = r.audio_url || '';
    document.getElementById('edit_r_thumb').value = r.thumbnail_url || '';
    document.getElementById('edit_r_pop').checked = !!r.is_popular;
    document.getElementById('edit_r_prem').checked = !!r.is_premium;
    document.getElementById('edit_r_act').checked = !!r.is_active;
    openModal('editRingtoneModal');
}
</script>
@endsection
