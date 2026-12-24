@extends('layouts.admin')

@section('title', 'Media Library — Aasthavani Admin')
@section('header_title', 'Media Library')

@section('content')
@php
    $totalBytes = (int) ($stats['total_bytes'] ?? 0);
    $totalSizeLabel = $totalBytes >= 1048576
        ? round($totalBytes / 1048576, 2) . ' MB'
        : ($totalBytes >= 1024 ? round($totalBytes / 1024, 1) . ' KB' : $totalBytes . ' B');
@endphp

<!-- Top KPI Strip (5-Column Symmetrical Grid) -->
<div class="kpi-grid-5">
    <div class="metric-card-pro">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Total Assets</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-heading); margin-top: 0.2rem;">{{ number_format($stats['total'] ?? 0) }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(245, 158, 11, 0.14); color: var(--gold-primary); display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-photo-film"></i>
            </div>
        </div>
    </div>

    <div class="metric-card-pro">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Images</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #2563EB; margin-top: 0.2rem;">{{ number_format($stats['images'] ?? 0) }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(37, 99, 235, 0.12); color: #2563EB; display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-image"></i>
            </div>
        </div>
    </div>

    <div class="metric-card-pro">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Videos</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #7C3AED; margin-top: 0.2rem;">{{ number_format($stats['videos'] ?? 0) }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(124, 58, 237, 0.12); color: #7C3AED; display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-video"></i>
            </div>
        </div>
    </div>

    <div class="metric-card-pro">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Audio Files</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #059669; margin-top: 0.2rem;">{{ number_format($stats['audio'] ?? 0) }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(5, 150, 105, 0.12); color: #059669; display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-music"></i>
            </div>
        </div>
    </div>

    <div class="metric-card-pro">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Storage Used</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: var(--text-heading); margin-top: 0.25rem;">{{ $totalSizeLabel }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(100, 116, 139, 0.12); color: var(--text-sub); display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-hard-drive"></i>
            </div>
        </div>
    </div>
</div>

<!-- Main Media Library Card -->
<div class="glass-card">
    <div class="table-top-bar" style="border-bottom: 1px solid var(--border-subtle); padding-bottom: 1rem; margin-bottom: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 class="page-title-lg">Media Library</h3>
                <span class="gold-pill">{{ $assets->total() }}</span>
            </div>
            <p class="page-subtitle">
                Manage all images, videos, and audio files. Click "Add Media" to upload files or register external URLs.
            </p>
        </div>

        <div style="display: flex; gap: 0.6rem; align-items: center; flex-wrap: wrap;">
            <form action="{{ route('admin.media.sync') }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn-outline-sm" style="padding: 0.5rem 0.95rem;">
                    <i class="fa-solid fa-arrows-rotate"></i> Sync Local Assets
                </button>
            </form>
            <button type="button" onclick="openModal('addMediaModal')" class="btn-gold">
                <i class="fa-solid fa-plus"></i> Add Media
            </button>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="table-top-bar">
        <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; align-items: center;">
            @foreach(['all' => 'All Media', 'image' => 'Images', 'video' => 'Videos', 'audio' => 'Audio'] as $k => $label)
                <a href="{{ route('admin.media', array_filter(['type' => $k, 'search' => $search, 'sort' => $sort])) }}"
                   class="btn-outline-sm"
                   style="{{ $type === $k ? 'background: rgba(245,158,11,0.14); border-color: var(--gold-primary); color: var(--gold-primary); font-weight: 700;' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.media') }}" method="GET" style="display: flex; gap: 0.55rem; align-items: center; flex-wrap: wrap;">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="table-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" value="{{ $search }}" class="admin-control" style="padding-left: 2.3rem; width: 230px;" placeholder="Search filename or path...">
            </div>
            <select name="sort" class="admin-control" style="width: auto;" onchange="this.form.submit()">
                <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest First</option>
                <option value="largest" {{ $sort === 'largest' ? 'selected' : '' }}>Largest Size</option>
                <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>Name A–Z</option>
            </select>
            <button type="submit" class="btn-gold" style="padding: 0.52rem 1rem;">Filter</button>
        </form>
    </div>

    <!-- Media Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(235px, 1fr)); gap: 1.1rem;">
        @forelse($assets as $asset)
            @php
                $kind = $asset->media_kind;
                $displayTitle = $asset->metadata['title'] ?? $asset->file_name;
                $url = $asset->public_url;
            @endphp
            <div style="background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 12px; overflow: hidden; display: flex; flex-direction: column;">
                <div style="height: 150px; background: #0F172A; position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                    @if($kind === 'image')
                        <img src="{{ $url }}" alt="{{ $displayTitle }}" loading="lazy" style="width: 100%; height: 100%; object-fit: cover;">
                    @elseif($kind === 'video')
                        <video src="{{ $url }}" controls preload="metadata" style="width: 100%; height: 100%; object-fit: cover;"></video>
                    @else
                        <div style="text-align: center; padding: 0.85rem; width: 100%;">
                            <i class="fa-solid fa-music" style="font-size: 2rem; color: #F59E0B; margin-bottom: 0.6rem; display: block;"></i>
                            <audio src="{{ $url }}" controls preload="none" style="width: 92%; height: 32px;"></audio>
                        </div>
                    @endif

                    <span class="status-pill {{ $kind === 'image' ? 'status-info' : ($kind === 'video' ? 'status-warning' : 'status-active') }}"
                          style="position: absolute; top: 8px; left: 8px; text-transform: uppercase; font-size: 0.64rem; background: rgba(255,255,255,0.92);">
                        {{ $kind }}
                    </span>
                    @if($asset->resolution)
                        <span style="position: absolute; top: 8px; right: 8px; background: rgba(15,23,42,0.78); color: #FFFFFF; font-size: 0.65rem; font-weight: 600; padding: 0.15rem 0.45rem; border-radius: 6px;">
                            {{ $asset->resolution }}
                        </span>
                    @endif
                </div>

                <div style="padding: 0.85rem; flex: 1; display: flex; flex-direction: column; justify-content: space-between; gap: 0.65rem;">
                    <div>
                        <div style="font-weight: 700; font-size: 0.85rem; color: var(--text-heading); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $displayTitle }}">
                            {{ $displayTitle }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem; display: flex; justify-content: space-between;">
                            <span>{{ $asset->formatted_size }}</span>
                            <span>{{ $asset->storage_disk === 'external' ? 'External URL' : ($asset->storage_disk === 'local_public' ? 'Built-in' : 'Uploaded') }}</span>
                        </div>
                    </div>

                    <div style="display: flex; gap: 0.45rem; align-items: center;">
                        <button type="button"
                                class="btn-outline-sm"
                                style="flex: 1; justify-content: center; font-size: 0.74rem; padding: 0.38rem 0.6rem;"
                                onclick="copyMediaUrl(this, @js($url))">
                            <i class="fa-regular fa-copy"></i> Copy URL
                        </button>
                        <a href="{{ $url }}" target="_blank" class="action-btn action-btn-view" title="Open in New Tab">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                        <form action="{{ route('admin.media.delete', $asset->id) }}" method="POST" onsubmit="return confirm('Delete this media asset permanently?');" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="action-btn action-btn-delete" title="Delete Media">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="empty-state-box" style="grid-column: 1 / -1;">
                <i class="fa-solid fa-photo-film" style="font-size: 2rem; margin-bottom: 0.6rem; display: block; opacity: 0.45;"></i>
                No media assets found. Click "Add Media" to upload files or click "Sync Local Assets".
            </div>
        @endforelse
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $assets->links() }}
    </div>
</div>

<!-- ADD / UPLOAD MEDIA MODAL -->
<div class="admin-modal-backdrop" id="addMediaModal">
    <div class="admin-modal-dialog" style="max-width: 640px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-cloud-arrow-up" style="color: var(--gold-primary);"></i>
                Add / Upload Media
            </h4>
            <button type="button" onclick="closeModal('addMediaModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.2rem;"></i>
            </button>
        </div>

        <div class="admin-modal-body">
            <!-- Mode Switch Tabs -->
            <div style="display: flex; gap: 0.5rem; margin-bottom: 1.2rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
                <button type="button" id="tabUploadBtn" onclick="switchMediaModalTab('upload')" class="btn-gold" style="padding: 0.45rem 1rem; font-size: 0.8rem;">
                    <i class="fa-solid fa-file-arrow-up"></i> Upload Files
                </button>
                <button type="button" id="tabExternalBtn" onclick="switchMediaModalTab('external')" class="btn-outline-sm" style="padding: 0.45rem 1rem; font-size: 0.8rem;">
                    <i class="fa-solid fa-link"></i> External URL
                </button>
            </div>

            <!-- Direct File Upload Form (Background Multi-File Queue) -->
            <form id="mediaUploadForm" action="{{ route('admin.media.store') }}" method="POST" enctype="multipart/form-data" onsubmit="return handleMediaUploadSubmit(event)">
                @csrf
                <div class="admin-form-group">
                    <label class="admin-label">Select Images, Videos, or Audio Files *</label>
                    <input type="file" id="mediaUploadFilesInput" name="files[]" multiple required accept="image/*,.jfif,video/*,audio/*" class="admin-control" style="padding: 0.75rem; border-style: dashed; border-color: var(--border-gold);">
                    <span style="font-size: 0.73rem; color: var(--text-muted);">Up to 500 MB per file · Select 10–20+ files at once (uploads in background with live % progress)</span>
                </div>

                <div class="admin-form-row">
                    <div class="admin-form-group" style="margin-bottom: 0;">
                        <label class="admin-label">Custom Title (Optional)</label>
                        <input type="text" id="mediaUploadTitleInput" name="title" class="admin-control" placeholder="Leave blank to use filename">
                    </div>
                    <div class="admin-form-group" style="margin-bottom: 0;">
                        <label class="admin-label">Tags (Optional)</label>
                        <input type="text" id="mediaUploadTagsInput" name="tags" class="admin-control" placeholder="e.g. krishna, aarti, banner">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.65rem; margin-top: 1.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1rem;">
                    <button type="button" onclick="closeModal('addMediaModal')" class="btn-outline-sm">Cancel</button>
                    <button type="submit" class="btn-gold">
                        <i class="fa-solid fa-upload"></i> Upload to Library
                    </button>
                </div>
            </form>

            <!-- External URL Form -->
            <form id="mediaExternalForm" action="{{ route('admin.media.store') }}" method="POST" style="display: none;">
                @csrf
                <div class="admin-form-row">
                    <div class="admin-form-group" style="margin-bottom: 0;">
                        <label class="admin-label">Media Title *</label>
                        <input type="text" name="title" required class="admin-control" placeholder="e.g. Evening Ganga Aarti">
                    </div>
                    <div class="admin-form-group" style="margin-bottom: 0;">
                        <label class="admin-label">Media Type *</label>
                        <select name="media_kind" required class="admin-control">
                            <option value="image">Image (Cover / Thumbnail)</option>
                            <option value="video">Video (MP4 / HLS Stream)</option>
                            <option value="audio">Audio (MP3 / WAV)</option>
                        </select>
                    </div>
                </div>

                <div class="admin-form-group" style="margin-top: 1rem;">
                    <label class="admin-label">Media URL *</label>
                    <input type="text" name="external_url" required class="admin-control" placeholder="https://cdn.example.com/bhajan.mp3 or /images/art/...">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.65rem; margin-top: 1.4rem; border-top: 1px solid var(--border-subtle); padding-top: 1rem;">
                    <button type="button" onclick="closeModal('addMediaModal')" class="btn-outline-sm">Cancel</button>
                    <button type="submit" class="btn-gold">
                        <i class="fa-solid fa-check"></i> Save External Media
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function copyMediaUrl(btn, url) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url);
        }
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
        btn.style.borderColor = '#10B981';
        btn.style.color = '#059669';
        setTimeout(() => {
            btn.innerHTML = orig;
            btn.style.borderColor = '';
            btn.style.color = '';
        }, 1600);
    }

    function handleMediaUploadSubmit(e) {
        const fileInput = document.getElementById('mediaUploadFilesInput');
        const files = fileInput?.files;
        if (!files || !files.length || typeof window.queueBackgroundMediaUploads !== 'function') {
            return true;
        }
        e.preventDefault();
        const title = document.getElementById('mediaUploadTitleInput')?.value || '';
        const tags = document.getElementById('mediaUploadTagsInput')?.value || '';

        closeModal('addMediaModal');
        window.queueBackgroundMediaUploads(files, title, tags, function (summary) {
            if (summary && summary.completed > 0) {
                setTimeout(() => window.location.reload(), 900);
            }
        });
        fileInput.value = '';
        return false;
    }

    function switchMediaModalTab(tab) {
        const uploadForm = document.getElementById('mediaUploadForm');
        const extForm = document.getElementById('mediaExternalForm');
        const uploadBtn = document.getElementById('tabUploadBtn');
        const extBtn = document.getElementById('tabExternalBtn');

        if (tab === 'external') {
            uploadForm.style.display = 'none';
            extForm.style.display = 'block';
            extBtn.className = 'btn-gold';
            uploadBtn.className = 'btn-outline-sm';
        } else {
            uploadForm.style.display = 'block';
            extForm.style.display = 'none';
            uploadBtn.className = 'btn-gold';
            extBtn.className = 'btn-outline-sm';
        }
    }
</script>
@endsection
