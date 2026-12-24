@extends('layouts.admin')

@section('title', $category->name_en . ' — Wallpapers — Aasthavani Admin')
@section('header_title', 'Wallpapers / ' . $category->name_en)

@section('content')
<div class="glass-card" style="margin-bottom: 1.25rem;">
    <div class="table-top-bar" style="margin-bottom: 1rem;">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <a href="{{ route('admin.wallpapers') }}" class="btn-outline" style="text-decoration: none;">
                <i class="fa-solid fa-arrow-left"></i> Categories
            </a>
            <div style="width: 60px; height: 60px; border-radius: 12px; overflow: hidden; background: var(--bg-subtle); border: 1px solid var(--border-subtle); flex-shrink: 0;">
                @if($category->icon_url)
                    <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($category->icon_url) }}"
                         alt="{{ $category->name_en }}"
                         style="width: 100%; height: 100%; object-fit: cover; display: block;">
                @else
                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 1.4rem;">
                        <i class="fa-regular fa-image"></i>
                    </div>
                @endif
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                    <h3 class="page-title-lg" style="margin: 0;">{{ $category->name_en }}</h3>
                    <span class="gold-pill">{{ $wallpapers->total() }} Wallpapers</span>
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
            <button type="button" onclick="openModal('editCategoryModal')" class="btn-outline">
                <i class="fa-solid fa-pen"></i> Edit Category
            </button>
            <button type="button" onclick="openModal('addSingleWallpaperModal')" class="btn-outline">
                <i class="fa-solid fa-link"></i> Add Single / URL
            </button>
            <button type="button" onclick="openModal('bulkUploadWallpaperModal')" class="btn-gold">
                <i class="fa-solid fa-cloud-arrow-up"></i> Bulk Upload (Images/Videos)
            </button>
        </div>
    </div>

    @if($wallpapers->isEmpty())
        <div class="empty-state-box">
            <i class="fa-solid fa-cloud-arrow-up" style="font-size: 2rem; color: var(--gold-primary); margin-bottom: 0.6rem; display: block;"></i>
            No wallpapers in <strong>{{ $category->name_en }}</strong> yet. Click <strong>Bulk Upload (Images/Videos)</strong> to upload up to 30 images or MP4 live videos at once.
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 1rem;">
            @foreach($wallpapers as $w)
                <div style="background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; box-shadow: var(--shadow-sm);">
                    <div style="position: relative; aspect-ratio: 3/4; background: var(--bg-subtle); overflow: hidden;">
                        @if($w->media_type === 'video' && $w->video_url)
                            <video src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($w->video_url) }}"
                                   poster="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($w->thumbnail_url) }}"
                                   muted loop playsinline preload="metadata"
                                   style="width: 100%; height: 100%; object-fit: cover; display: block;"></video>
                            <span class="status-pill status-info" style="position: absolute; top: 0.5rem; left: 0.5rem;">
                                <i class="fa-solid fa-video"></i> Live
                            </span>
                        @else
                            <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($w->thumbnail_url ?: $w->full_image_url) }}"
                                 alt="{{ $w->title_en }}"
                                 style="width: 100%; height: 100%; object-fit: cover; display: block;">
                            <span class="status-pill" style="position: absolute; top: 0.5rem; left: 0.5rem; background: rgba(15,23,42,0.78); color: #fff;">
                                <i class="fa-regular fa-image"></i> Image
                            </span>
                        @endif

                        <div style="position: absolute; top: 0.5rem; right: 0.5rem; display: flex; flex-direction: column; gap: 0.25rem; align-items: flex-end;">
                            @if($w->is_todays_special)
                                <span class="status-pill status-warning">Special</span>
                            @endif
                            @if($w->is_premium)
                                <span class="gold-pill">VIP</span>
                            @endif
                        </div>
                    </div>

                    <div style="padding: 0.85rem; display: flex; flex-direction: column; gap: 0.4rem; flex: 1;">
                        <strong style="color: var(--text-heading); font-size: 0.88rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $w->title_en }}">
                            {{ $w->title_en }}
                        </strong>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.74rem; color: var(--text-muted);">
                            <span>{{ $w->is_active ? 'Active' : 'Hidden' }}</span>
                            <span><i class="fa-solid fa-download"></i> {{ number_format($w->downloads_count ?? 0) }}</span>
                        </div>
                        <div style="margin-top: auto; padding-top: 0.55rem; border-top: 1px solid var(--border-subtle); display: flex; gap: 0.4rem; align-items: center;">
                            <button type="button"
                                    class="btn-outline"
                                    style="flex: 1; justify-content: center; padding: 0.38rem 0.6rem; font-size: 0.78rem;"
                                    onclick='openEditWallpaperModal(@json($w))'>
                                <i class="fa-solid fa-pen"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('admin.wallpapers.delete', $w->id) }}" onsubmit="return confirm('Delete this wallpaper?');" style="display: inline; margin: 0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action-btn action-btn-delete" title="Delete">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div style="margin-top: 1.5rem;">
            {{ $wallpapers->links() }}
        </div>
    @endif
</div>

<!-- BULK UPLOAD MODAL -->
<div class="admin-modal-backdrop" id="bulkUploadWallpaperModal">
    <div class="admin-modal-dialog" style="max-width: 580px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-cloud-arrow-up" style="color: var(--gold-primary);"></i> Bulk Upload to {{ $category->name_en }}</h4>
            <button type="button" onclick="closeModal('bulkUploadWallpaperModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.wallpapers.categories.bulk', $category->id) }}" enctype="multipart/form-data">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Select Multiple Images / MP4 Live Videos (max 30 files) *</label>
                    <input type="file" name="files[]" id="bulkFilesInput" class="admin-control" multiple required accept="image/*,.jfif,video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov,.m4v">
                    <div id="bulkFilesCount" style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                        Allowed: JPG, JFIF, PNG, WEBP, GIF, MP4, WEBM, MOV, M4V.
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Optional Title Prefix</label>
                    <input type="text" name="title_prefix" class="admin-control" placeholder="e.g. {{ $category->name_en }} (leave blank to use file names)">
                </div>
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_todays_special" value="1"> Mark all as Today's Special
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_premium" value="1"> VIP Only
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn-outline" onclick="closeModal('bulkUploadWallpaperModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-cloud-arrow-up"></i> Upload All</button>
            </div>
        </form>
    </div>
</div>

<!-- ADD SINGLE / URL MODAL -->
<div class="admin-modal-backdrop" id="addSingleWallpaperModal">
    <div class="admin-modal-dialog" style="max-width: 640px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-plus" style="color: var(--gold-primary);"></i> Add Wallpaper to {{ $category->name_en }}</h4>
            <button type="button" onclick="closeModal('addSingleWallpaperModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.wallpapers.store') }}">
            @csrf
            <input type="hidden" name="category_id" value="{{ $category->id }}">
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Title (English) *</label>
                    <input type="text" name="title_en" class="admin-control" required placeholder="e.g. Mahadev Kailash Darshan">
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
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Media Type *</label>
                        <select name="media_type" class="admin-control">
                            <option value="image">Image Wallpaper</option>
                            <option value="video">Live Video Wallpaper (MP4)</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Duration (sec)</label>
                        <input type="number" name="duration_seconds" class="admin-control" min="0" placeholder="12">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Thumbnail URL *</label>
                    <input type="text" name="thumbnail_url" class="admin-control" required placeholder="https://.../thumb.jpg">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Full HD Image URL</label>
                    <input type="text" name="full_image_url" class="admin-control" placeholder="https://.../full.jpg">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Live Video URL (.mp4)</label>
                    <input type="text" name="video_url" class="admin-control" placeholder="https://.../live.mp4">
                </div>
                <div style="display: flex; gap: 1.2rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_todays_special" value="1"> Today's Special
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
                <button type="button" class="btn-outline" onclick="closeModal('addSingleWallpaperModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-check"></i> Save Wallpaper</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT WALLPAPER MODAL -->
<div class="admin-modal-backdrop" id="editWallpaperModal">
    <div class="admin-modal-dialog" style="max-width: 640px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-pen" style="color: var(--gold-primary);"></i> Edit Wallpaper</h4>
            <button type="button" onclick="closeModal('editWallpaperModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editWallpaperForm" method="POST" action="">
            @csrf
            <input type="hidden" name="category_id" id="edit_wp_category_id" value="{{ $category->id }}">
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Title (English) *</label>
                    <input type="text" name="title_en" id="edit_wp_title_en" class="admin-control" required>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Title (Hindi)</label>
                        <input type="text" name="title_hi" id="edit_wp_title_hi" class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Title (Gujarati)</label>
                        <input type="text" name="title_gu" id="edit_wp_title_gu" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-row" style="grid-template-columns: 1fr 120px 110px;">
                    <div class="admin-form-group">
                        <label class="admin-label">Media Type *</label>
                        <select name="media_type" id="edit_wp_media_type" class="admin-control">
                            <option value="image">Image</option>
                            <option value="video">Live Video</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Duration (s)</label>
                        <input type="number" name="duration_seconds" id="edit_wp_duration" class="admin-control" min="0">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Sort Order</label>
                        <input type="number" name="sort_order" id="edit_wp_sort_order" class="admin-control" min="0">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Thumbnail URL *</label>
                    <input type="text" name="thumbnail_url" id="edit_wp_thumbnail_url" class="admin-control" required>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Full HD Image URL</label>
                    <input type="text" name="full_image_url" id="edit_wp_full_image_url" class="admin-control">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Live Video URL (.mp4)</label>
                    <input type="text" name="video_url" id="edit_wp_video_url" class="admin-control">
                </div>
                <div style="display: flex; gap: 1.2rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_todays_special" id="edit_wp_special" value="1"> Today's Special
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_premium" id="edit_wp_premium" value="1"> VIP Only
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_active" id="edit_wp_active" value="1"> Active
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn-outline" onclick="closeModal('editWallpaperModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT CATEGORY MODAL -->
<div class="admin-modal-backdrop" id="editCategoryModal">
    <div class="admin-modal-dialog" style="max-width: 580px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-pen-to-square" style="color: var(--gold-primary);"></i> Edit {{ $category->name_en }}</h4>
            <button type="button" onclick="closeModal('editCategoryModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.wallpapers.categories.update', $category->id) }}">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Category Name (English) *</label>
                    <input type="text" name="name_en" class="admin-control" required value="{{ $category->name_en }}">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Name (Hindi)</label>
                        <input type="text" name="name_hi" class="admin-control" value="{{ $category->name_hi }}">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Name (Gujarati)</label>
                        <input type="text" name="name_gu" class="admin-control" value="{{ $category->name_gu }}">
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Slug</label>
                        <input type="text" name="slug" class="admin-control" value="{{ $category->slug }}">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Sort Order</label>
                        <input type="number" name="sort_order" class="admin-control" min="0" value="{{ $category->sort_order }}">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Main Cover Image URL</label>
                    <input type="text" name="icon_url" class="admin-control" value="{{ $category->icon_url }}">
                </div>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.86rem;">
                    <input type="checkbox" name="is_active" value="1" {{ $category->is_active ? 'checked' : '' }}> Active (visible in app)
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn-outline" onclick="closeModal('editCategoryModal')">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('bulkFilesInput')?.addEventListener('change', function () {
    const count = this.files ? this.files.length : 0;
    const label = document.getElementById('bulkFilesCount');
    if (label) {
        label.textContent = count > 0
            ? count + ' file(s) selected and ready to upload into {{ addslashes($category->name_en) }}.'
            : 'Allowed: JPG, JFIF, PNG, WEBP, GIF, MP4, WEBM, MOV, M4V.';
    }
});

function openEditWallpaperModal(w) {
    document.getElementById('editWallpaperForm').action = "{{ url('/admin/wallpapers') }}/" + w.id;
    document.getElementById('edit_wp_category_id').value = w.category_id || {{ $category->id }};
    document.getElementById('edit_wp_title_en').value = w.title_en || '';
    document.getElementById('edit_wp_title_hi').value = w.title_hi || '';
    document.getElementById('edit_wp_title_gu').value = w.title_gu || '';
    document.getElementById('edit_wp_media_type').value = w.media_type || 'image';
    document.getElementById('edit_wp_duration').value = w.duration_seconds ?? '';
    document.getElementById('edit_wp_sort_order').value = w.sort_order ?? 0;
    document.getElementById('edit_wp_thumbnail_url').value = w.thumbnail_url || '';
    document.getElementById('edit_wp_full_image_url').value = w.full_image_url || '';
    document.getElementById('edit_wp_video_url').value = w.video_url || '';
    document.getElementById('edit_wp_special').checked = !!w.is_todays_special;
    document.getElementById('edit_wp_premium').checked = !!w.is_premium;
    document.getElementById('edit_wp_active').checked = !!w.is_active;
    openModal('editWallpaperModal');
}
</script>
@endsection
