@extends('layouts.admin')

@section('title', __('Categories') . ' — ' . 'Aasthavani Admin')
@section('header_title', __('Categories'))

@section('content')
<div class="glass-card">
    <!-- Top Toolbar -->
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                    {{ __('Categories') }}
                </h3>
                <span class="gold-pill">{{ count($categories) }}</span>
            </div>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                {{ __('Dashboard Subtitle') }}
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
            <div class="table-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="catSearchInput" onkeyup="filterCatTable()" placeholder="{{ __('Search') }}">
            </div>

            <button type="button" onclick="openModal('addCategoryModal')" class="btn-gold" style="padding: 0.55rem 1.15rem; font-size: 0.84rem;">
                <i class="fa-solid fa-circle-plus"></i>
                {{ __('Add New Category') }}
            </button>
        </div>
    </div>

    <!-- Full-Width Data Table -->
    <div class="table-responsive">
        <table class="data-table" id="catDataTable">
            <thead>
                <tr>
                    <th style="width: 60px;">{{ __('Order') }}</th>
                    <th style="width: 70px;">{{ __('Poster') }}</th>
                    <th>{{ __('Title') }}</th>
                    <th>Slug</th>
                    <th>{{ __('Series') }} / {{ __('Audio') }}</th>
                    <th style="width: 240px; text-align: center;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $cat)
                    <tr>
                        <td>
                            <strong style="color: var(--gold-light); font-family: var(--font-ui);">
                                #{{ $cat->display_order }}
                            </strong>
                        </td>
                        <td>
                            <img src="{{ $cat->thumbnail }}" alt="{{ $cat->name }}" style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border-gold); box-shadow: 0 4px 10px rgba(0,0,0,0.3);">
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.9rem; display: block;">
                                {{ $cat->name }}
                            </strong>
                            <div style="font-size: 0.74rem; color: var(--text-muted); max-width: 320px; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                {{ $cat->description }}
                            </div>
                        </td>
                        <td>
                            <code style="font-size: 0.75rem; color: var(--gold-primary); background: rgba(245,158,11,0.08); padding: 0.2rem 0.5rem; border-radius: 5px;">
                                {{ $cat->slug }}
                            </code>
                        </td>
                        <td>
                            <a href="{{ route('admin.series', ['category_id' => $cat->id]) }}" class="status-pill status-warning" style="font-size: 0.7rem; text-decoration: none;" title="View Series in {{ $cat->name }}">
                                {{ $cat->series_count }} Series
                            </a>
                            <a href="{{ route('admin.audio', ['category_id' => $cat->id]) }}" class="status-pill status-active" style="font-size: 0.7rem; margin-left: 0.2rem; text-decoration: none;" title="View Audio in {{ $cat->name }}">
                                {{ $cat->audio_tracks_count }} Audio
                            </a>
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: center;">
                                <!-- Category Audio -->
                                <a href="{{ route('admin.audio', ['category_id' => $cat->id]) }}" class="action-btn action-btn-play" title="View {{ $cat->name }} Audio">
                                    <i class="fa-solid fa-music"></i>
                                </a>

                                <!-- Category Series -->
                                <a href="{{ route('admin.series', ['category_id' => $cat->id]) }}" class="action-btn" title="View {{ $cat->name }} Series" style="color: var(--gold-primary);">
                                    <i class="fa-solid fa-film"></i>
                                </a>

                                <!-- View Category Modal Trigger -->
                                <button type="button" class="action-btn action-btn-view" title="{{ __('View') }}" onclick='viewCatModal({!! json_encode($cat, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                <!-- Edit Category Modal Trigger -->
                                <button type="button" class="action-btn action-btn-edit" title="{{ __('Edit') }}" onclick='editCatModal({!! json_encode($cat, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                <!-- Delete Form -->
                                <form action="{{ route('admin.categories.delete', $cat->id) }}" method="POST" onsubmit="return confirm('{{ __('Delete Confirm') }}');" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn action-btn-delete" title="{{ __('Delete') }}">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                            {{ __('Search') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- 1. ADD CATEGORY MODAL -->
<div class="admin-modal-backdrop" id="addCategoryModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-circle-plus" style="color: var(--gold-primary);"></i>
                {{ __('Add New Category') }}
            </h4>
            <button type="button" onclick="closeModal('addCategoryModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form action="{{ route('admin.categories.store') }}" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="name" required placeholder="{{ __('Title') }}" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Order') }}</label>
                        <input type="number" name="display_order" value="1" min="1" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Poster') }} (URL)</label>
                    <input type="url" name="thumbnail" placeholder="https://..." style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" placeholder="{{ __('Description') }}" style="width: 100%;"></textarea>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addCategoryModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT CATEGORY MODAL -->
<div class="admin-modal-backdrop" id="editCategoryModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-pen-to-square" style="color: var(--gold-primary);"></i>
                {{ __('Edit') }} {{ __('Categories') }}
            </h4>
            <button type="button" onclick="closeModal('editCategoryModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form id="editCatForm" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="name" id="editCatName" required style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Order') }}</label>
                        <input type="number" name="display_order" id="editCatOrder" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Poster') }} (URL)</label>
                    <input type="url" name="thumbnail" id="editCatThumbnail" style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Description') }}</label>
                    <textarea name="description" id="editCatDescription" rows="3" style="width: 100%;"></textarea>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editCategoryModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. VIEW CATEGORY MODAL -->
<div class="admin-modal-backdrop" id="viewCategoryModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-eye" style="color: var(--gold-primary);"></i>
                {{ __('View') }}
            </h4>
            <button type="button" onclick="closeModal('viewCategoryModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <div class="admin-modal-body">
            <div style="display: flex; gap: 1.2rem; align-items: center; margin-bottom: 1.2rem;">
                <img id="viewCatPoster" src="" style="width: 72px; height: 72px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border-gold); box-shadow: 0 4px 12px rgba(0,0,0,0.4);">
                <div>
                    <h3 id="viewCatName" style="font-size: 1.15rem; color: var(--text-heading); font-weight: 800; margin-bottom: 0.2rem;"></h3>
                    <code id="viewCatSlug" style="font-size: 0.78rem; color: var(--gold-primary); background: rgba(245,158,11,0.08); padding: 0.2rem 0.5rem; border-radius: 5px;"></code>
                </div>
            </div>

            <div style="background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; margin-bottom: 1.2rem;">
                <h5 style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.4rem; font-weight: 700;">{{ __('Description') }}</h5>
                <p id="viewCatDesc" style="font-size: 0.85rem; color: var(--text-body); line-height: 1.6;"></p>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); border-top: 1px solid var(--border-subtle); padding-top: 0.8rem;">
                <span>{{ __('Series') }}: <strong id="viewCatSeriesCount" style="color: var(--text-heading);"></strong></span>
                <span>{{ __('Audio') }}: <strong id="viewCatAudioCount" style="color: var(--text-heading);"></strong></span>
            </div>
        </div>

        <div class="admin-modal-footer">
            <button type="button" onclick="closeModal('viewCategoryModal')" class="btn-gold" style="padding: 0.5rem 1.4rem;">{{ __('Close') }}</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function filterCatTable() {
        const input = document.getElementById("catSearchInput").value.toLowerCase();
        const rows = document.querySelectorAll("#catDataTable tbody tr");
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(input) ? "" : "none";
        });
    }

    function editCatModal(cat) {
        document.getElementById('editCatForm').action = "/admin/categories/" + cat.id;
        document.getElementById('editCatName').value = cat.name || '';
        document.getElementById('editCatOrder').value = cat.display_order || 1;
        document.getElementById('editCatThumbnail').value = cat.thumbnail || '';
        document.getElementById('editCatDescription').value = cat.description || '';

        openModal('editCategoryModal');
    }

    function viewCatModal(cat) {
        document.getElementById('viewCatPoster').src = cat.thumbnail || '';
        document.getElementById('viewCatName').innerText = cat.name || '';
        document.getElementById('viewCatSlug').innerText = cat.slug || '';
        document.getElementById('viewCatDesc').innerText = cat.description || '-';
        document.getElementById('viewCatSeriesCount').innerText = cat.series_count || 0;
        document.getElementById('viewCatAudioCount').innerText = cat.audio_tracks_count || 0;

        openModal('viewCategoryModal');
    }
</script>
@endsection
