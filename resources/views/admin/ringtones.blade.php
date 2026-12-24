@extends('layouts.admin')

@section('title', 'Ringtone Categories — Aasthavani Admin')
@section('header_title', 'Ringtones & Message Tones')

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 class="page-title-lg">God-wise Ringtone Categories</h3>
                <span class="gold-pill">{{ $categories->count() }}</span>
            </div>
            <p class="page-subtitle">
                Create dynamic God-wise categories (e.g. Shiv Ji, Hanuman Ji, Krishna), then click <strong>View &amp; Bulk Upload</strong> to add MP3/M4A ringtones and message tones.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <a href="{{ route('admin.media') }}" class="btn-outline" style="text-decoration: none; color: var(--text-heading); border-color: var(--border-subtle);">
                <i class="fa-solid fa-photo-film"></i> Media Library
            </a>
            <button type="button" onclick="openModal('addRingtoneCategoryModal')" class="btn-gold">
                <i class="fa-solid fa-plus"></i> Add Category
            </button>
        </div>
    </div>

    @if($categories->isEmpty())
        <div class="empty-state-box">
            <i class="fa-solid fa-bell" style="font-size: 2rem; color: var(--gold-primary); margin-bottom: 0.6rem; display: block;"></i>
            No ringtone categories created yet. Click <strong>Add Category</strong> to create your first God category (e.g., Shiv Ji).
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(265px, 1fr)); gap: 1.15rem;">
            @foreach($categories as $cat)
                <div style="background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; box-shadow: var(--shadow-sm);">
                    <a href="{{ route('admin.ringtones.categories.show', $cat->id) }}" style="display: block; position: relative; aspect-ratio: 16/10; background: var(--bg-subtle); overflow: hidden; text-decoration: none;">
                        @if($cat->thumbnail_url)
                            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($cat->thumbnail_url) }}"
                                 alt="{{ $cat->name_en }}"
                                 style="width: 100%; height: 100%; object-fit: cover; display: block;">
                        @else
                            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 2rem;">
                                <i class="fa-solid fa-bell"></i>
                            </div>
                        @endif

                        <div style="position: absolute; top: 0.65rem; left: 0.65rem;">
                            <span class="status-pill {{ $cat->is_active ? 'status-active' : 'status-danger' }}">
                                {{ $cat->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </div>
                        <div style="position: absolute; top: 0.65rem; right: 0.65rem;">
                            <span class="gold-pill" style="background: rgba(15, 23, 42, 0.82); color: #fff; border-color: rgba(255,255,255,0.18);">
                                <i class="fa-solid fa-music"></i> {{ $cat->ringtones_count ?? 0 }}
                            </span>
                        </div>
                    </a>

                    <div style="padding: 1rem; display: flex; flex-direction: column; gap: 0.4rem; flex: 1;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                            <strong style="color: var(--text-heading); font-size: 0.98rem; line-height: 1.3;">{{ $cat->name_en }}</strong>
                            <span style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">#{{ $cat->sort_order }}</span>
                        </div>

                        <div style="font-size: 0.76rem; color: var(--text-muted);">
                            {{ $cat->name_hi ?: '—' }} &middot; {{ $cat->name_gu ?: '—' }}
                        </div>

                        <div style="font-size: 0.72rem; color: var(--text-muted);">
                            Slug: <code style="background: var(--bg-subtle); padding: 0.1rem 0.35rem; border-radius: 4px;">{{ $cat->slug }}</code>
                        </div>

                        <div style="margin-top: auto; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; gap: 0.45rem;">
                            <a href="{{ route('admin.ringtones.categories.show', $cat->id) }}"
                               class="btn-gold"
                               style="flex: 1; justify-content: center; padding: 0.48rem 0.7rem; font-size: 0.8rem; text-decoration: none;">
                                <i class="fa-solid fa-folder-open"></i> View &amp; Bulk Upload
                            </a>
                            <button type="button"
                                    class="action-btn action-btn-edit"
                                    title="Edit Category"
                                    onclick='openEditRingtoneCategoryModal(@json($cat))'>
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <form method="POST"
                                  action="{{ route('admin.ringtones.categories.delete', $cat->id) }}"
                                  onsubmit="return confirm('Delete category {{ addslashes($cat->name_en) }} and its ringtones?');"
                                  style="display: inline; margin: 0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action-btn action-btn-delete" title="Delete Category">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- ADD CATEGORY MODAL -->
<div class="admin-modal-backdrop" id="addRingtoneCategoryModal">
    <div class="admin-modal-dialog" style="max-width: 580px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-folder-plus" style="color: var(--gold-primary);"></i> Add Ringtone Category</h4>
            <button type="button" onclick="closeModal('addRingtoneCategoryModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.ringtones.categories.store') }}">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">God / Category Name (English) *</label>
                    <input type="text" name="name_en" class="admin-control" required placeholder="e.g. Shiv Ji">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Name (Hindi)</label>
                        <input type="text" name="name_hi" class="admin-control" placeholder="शिव जी">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Name (Gujarati)</label>
                        <input type="text" name="name_gu" class="admin-control" placeholder="શિવ જી">
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Slug (optional)</label>
                        <input type="text" name="slug" class="admin-control" placeholder="auto-generated if blank">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Sort Order</label>
                        <input type="number" name="sort_order" class="admin-control" value="0" min="0">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Category Image URL</label>
                    <input type="text" name="thumbnail_url" class="admin-control" placeholder="https://.../shiv.jpg">
                </div>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.86rem;">
                    <input type="checkbox" name="is_active" value="1" checked> Active (visible in app)
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);" onclick="closeModal('addRingtoneCategoryModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-check"></i> Create Category</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT CATEGORY MODAL -->
<div class="admin-modal-backdrop" id="editRingtoneCategoryModal">
    <div class="admin-modal-dialog" style="max-width: 580px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-pen" style="color: var(--gold-primary);"></i> Edit Ringtone Category</h4>
            <button type="button" onclick="closeModal('editRingtoneCategoryModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editRingtoneCategoryForm" method="POST" action="">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">God / Category Name (English) *</label>
                    <input type="text" name="name_en" id="edit_rc_name_en" class="admin-control" required>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Name (Hindi)</label>
                        <input type="text" name="name_hi" id="edit_rc_name_hi" class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Name (Gujarati)</label>
                        <input type="text" name="name_gu" id="edit_rc_name_gu" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Sort Order</label>
                    <input type="number" name="sort_order" id="edit_rc_sort" class="admin-control" min="0">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Category Image URL</label>
                    <input type="text" name="thumbnail_url" id="edit_rc_thumb" class="admin-control">
                </div>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.86rem;">
                    <input type="checkbox" name="is_active" id="edit_rc_active" value="1"> Active (visible in app)
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);" onclick="closeModal('editRingtoneCategoryModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditRingtoneCategoryModal(cat) {
    document.getElementById('editRingtoneCategoryForm').action = "{{ url('/admin/ringtones/categories') }}/" + cat.id;
    document.getElementById('edit_rc_name_en').value = cat.name_en || '';
    document.getElementById('edit_rc_name_hi').value = cat.name_hi || '';
    document.getElementById('edit_rc_name_gu').value = cat.name_gu || '';
    document.getElementById('edit_rc_sort').value = cat.sort_order ?? 0;
    document.getElementById('edit_rc_thumb').value = cat.thumbnail_url || '';
    document.getElementById('edit_rc_active').checked = !!cat.is_active;
    openModal('editRingtoneCategoryModal');
}
</script>
@endsection
