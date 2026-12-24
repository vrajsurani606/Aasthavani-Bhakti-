@extends('layouts.admin')

@section('title', __('Series') . ' — ' . 'Aasthavani Admin')
@section('header_title', __('Series'))

@section('content')
<div class="glass-card">
    <!-- Top Toolbar -->
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                    {{ __('Series') }}
                </h3>
                <span class="gold-pill">{{ $series->total() }}</span>
            </div>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                {{ __('Dashboard Subtitle') }}
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
            <form method="GET" action="{{ route('admin.series') }}" style="display: flex; align-items: center; gap: 0.5rem;">
                <select name="category_id" onchange="this.form.submit()" style="padding: 0.48rem 0.85rem; font-size: 0.82rem; border-radius: 8px;">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" {{ (isset($categoryId) && $categoryId == $c->id) ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <div class="table-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="seriesSearchInput" onkeyup="filterSeriesTable()" placeholder="{{ __('Search') }}">
            </div>

            <button type="button" onclick="openModal('addSeriesModal')" class="btn-gold" style="padding: 0.55rem 1.15rem; font-size: 0.84rem;">
                <i class="fa-solid fa-circle-plus" style="font-size: 0.95rem;"></i>
                {{ __('Add New Series') }}
            </button>
        </div>
    </div>

    <!-- Full-Width Data Table -->
    <div class="table-responsive">
        <table class="data-table" id="seriesDataTable">
            <thead>
                <tr>
                    <th style="width: 70px;">{{ __('Poster') }}</th>
                    <th>{{ __('Title') }} / {{ __('Narrator / Artist') }}</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Episodes') }}</th>
                    <th>Trending</th>
                    <th>{{ __('Status') }}</th>
                    <th style="width: 170px; text-align: center;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($series as $s)
                    <tr>
                        <td>
                            <img src="{{ $s->thumbnail }}" alt="{{ $s->title }}" style="width: 48px; height: 48px; border-radius: 10px; object-fit: cover; border: 1.5px solid var(--border-gold); box-shadow: 0 4px 12px rgba(0,0,0,0.4);">
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.9rem; display: block;">
                                {{ $s->title }}
                            </strong>
                            <div style="font-size: 0.75rem; color: var(--gold-primary); margin-top: 2px;">
                                {{ $s->artist_narrator ?: 'Aasthavani' }}
                            </div>
                        </td>
                        <td>
                            <span class="status-pill status-info" style="font-size: 0.72rem;">
                                {{ $s->category->name ?? 'Bhakti' }}
                            </span>
                        </td>
                        <td>
                            <strong style="font-family: var(--font-ui); font-size: 0.95rem; color: var(--text-heading);">{{ $s->episodes_count }}</strong>
                        </td>
                        <td>
                            <form action="{{ route('admin.series.toggle_trending', $s->id) }}" method="POST" style="display: inline; margin: 0;">
                                @csrf
                                <button type="submit"
                                        title="{{ $s->is_trending ? 'Disable Trending' : 'Enable Trending' }}"
                                        style="border: 1px solid {{ $s->is_trending ? 'rgba(234, 88, 12, 0.45)' : 'var(--border-subtle)' }}; background: {{ $s->is_trending ? 'rgba(234, 88, 12, 0.14)' : 'var(--bg-subtle)' }}; color: {{ $s->is_trending ? '#EA580C' : 'var(--text-muted)' }}; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.72rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem;">
                                    <i class="fa-solid fa-fire"></i>
                                    {{ $s->is_trending ? 'Trending ON' : 'Off' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            @if($s->is_premium)
                                <span class="status-pill status-warning" style="font-size: 0.72rem;">VIP</span>
                            @else
                                <span class="status-pill status-active" style="font-size: 0.72rem;">{{ __('Free') }}</span>
                            @endif

                            @if($s->is_featured)
                                <span class="gold-pill" style="font-size: 0.65rem; margin-left: 4px;">{{ __('Featured') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: center;">
                                <!-- View Details Modal Trigger -->
                                <button type="button" class="action-btn action-btn-view" title="{{ __('View') }}" onclick='viewSeriesModal({!! json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                <!-- Edit Modal Trigger -->
                                <button type="button" class="action-btn action-btn-edit" title="{{ __('Edit') }}" onclick='editSeriesModal({!! json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                <!-- Episodes Link -->
                                <a href="{{ route('admin.episodes', ['series_id' => $s->id]) }}" class="action-btn action-btn-play" title="{{ __('Episodes') }}">
                                    <i class="fa-solid fa-film"></i>
                                </a>

                                <!-- Delete Trigger Form -->
                                <form action="{{ route('admin.series.delete', $s->id) }}" method="POST" onsubmit="return confirm('{{ __('Delete Confirm') }}');" style="display: inline;">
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

    <div style="margin-top: 1.5rem;">
        {{ $series->links() }}
    </div>
</div>

<!-- 1. ADD SERIES MODAL -->
<div class="admin-modal-backdrop" id="addSeriesModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-circle-plus" style="color: var(--gold-primary);"></i>
                {{ __('Add New Series') }}
            </h4>
            <button type="button" onclick="closeModal('addSeriesModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form action="{{ route('admin.series.store') }}" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="title" required placeholder="{{ __('Title') }}" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Category') }} *</label>
                        <select name="category_id" required style="width: 100%;">
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Narrator / Artist') }}</label>
                        <input type="text" name="artist_narrator" placeholder="{{ __('Narrator / Artist') }}" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Poster') }} (URL)</label>
                        <input type="url" name="thumbnail" placeholder="https://..." style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Banner') }} (URL)</label>
                    <input type="url" name="banner" placeholder="https://..." style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" placeholder="{{ __('Description') }}" style="width: 100%;"></textarea>
                </div>

                <div style="display: flex; gap: 1.4rem; font-size: 0.84rem; color: var(--text-sub); flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_premium" value="1" style="accent-color: var(--gold-primary);">
                        <span>{{ __('Premium Only') }}</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_featured" value="1" checked style="accent-color: var(--gold-primary);">
                        <span>{{ __('Featured') }}</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_trending" value="1" style="accent-color: #EA580C;">
                        <span>Trending Series</span>
                    </label>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addSeriesModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT SERIES MODAL -->
<div class="admin-modal-backdrop" id="editSeriesModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-pen-to-square" style="color: var(--gold-primary);"></i>
                {{ __('Edit') }} {{ __('Series') }}
            </h4>
            <button type="button" onclick="closeModal('editSeriesModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form id="editSeriesForm" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="title" id="editSeriesTitle" required style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Category') }} *</label>
                        <select name="category_id" id="editSeriesCategory" required style="width: 100%;">
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Narrator / Artist') }}</label>
                        <input type="text" name="artist_narrator" id="editSeriesNarrator" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Poster') }} (URL)</label>
                        <input type="url" name="thumbnail" id="editSeriesThumb" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Banner') }} (URL)</label>
                    <input type="url" name="banner" id="editSeriesBanner" style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Description') }}</label>
                    <textarea name="description" id="editSeriesDesc" rows="3" style="width: 100%;"></textarea>
                </div>

                <div style="display: flex; gap: 1.4rem; font-size: 0.84rem; color: var(--text-sub); flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_premium" id="editSeriesPremium" value="1" style="accent-color: var(--gold-primary);">
                        <span>{{ __('Premium Only') }}</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_featured" id="editSeriesFeatured" value="1" style="accent-color: var(--gold-primary);">
                        <span>{{ __('Featured') }}</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_trending" id="editSeriesTrending" value="1" style="accent-color: #EA580C;">
                        <span>Trending Series</span>
                    </label>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editSeriesModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. VIEW SERIES MODAL -->
<div class="admin-modal-backdrop" id="viewSeriesModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-eye" style="color: var(--gold-primary);"></i>
                {{ __('View') }}
            </h4>
            <button type="button" onclick="closeModal('viewSeriesModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <div class="admin-modal-body">
            <div style="display: flex; gap: 1.2rem; margin-bottom: 1.2rem; flex-wrap: wrap;">
                <img id="viewSeriesPoster" src="" style="width: 90px; height: 90px; border-radius: 12px; object-fit: cover; border: 2px solid var(--border-gold); box-shadow: 0 4px 15px rgba(0,0,0,0.5);">
                <div style="flex: 1;">
                    <h3 id="viewSeriesTitle" style="font-size: 1.15rem; color: var(--text-heading); font-weight: 800; margin-bottom: 0.25rem;"></h3>
                    <div id="viewSeriesNarrator" style="font-size: 0.84rem; color: var(--gold-primary); font-weight: 600; margin-bottom: 0.45rem;"></div>
                    <div id="viewSeriesBadges"></div>
                </div>
            </div>

            <div style="background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; margin-bottom: 1.2rem;">
                <h5 style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.4rem; font-weight: 700;">{{ __('Description') }}</h5>
                <p id="viewSeriesDescription" style="font-size: 0.85rem; color: var(--text-body); line-height: 1.6;"></p>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); border-top: 1px solid var(--border-subtle); padding-top: 0.8rem;">
                <span>{{ __('Episodes') }}: <strong id="viewSeriesEpisodes" style="color: var(--text-heading);"></strong></span>
                <span>{{ __('Status') }}: <strong id="viewSeriesDate" style="color: var(--text-heading);"></strong></span>
            </div>
        </div>

        <div class="admin-modal-footer">
            <button type="button" onclick="closeModal('viewSeriesModal')" class="btn-gold" style="padding: 0.5rem 1.4rem;">{{ __('Close') }}</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function filterSeriesTable() {
        const input = document.getElementById("seriesSearchInput").value.toLowerCase();
        const rows = document.querySelectorAll("#seriesDataTable tbody tr");
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(input) ? "" : "none";
        });
    }

    function editSeriesModal(series) {
        document.getElementById('editSeriesForm').action = "/admin/series/" + series.id;
        document.getElementById('editSeriesTitle').value = series.title || '';
        document.getElementById('editSeriesCategory').value = series.category_id || '';
        document.getElementById('editSeriesNarrator').value = series.artist_narrator || '';
        document.getElementById('editSeriesThumb').value = series.thumbnail || '';
        document.getElementById('editSeriesBanner').value = series.banner || '';
        document.getElementById('editSeriesDesc').value = series.description || '';
        document.getElementById('editSeriesPremium').checked = !!series.is_premium;
        document.getElementById('editSeriesFeatured').checked = !!series.is_featured;
        document.getElementById('editSeriesTrending').checked = !!series.is_trending;

        openModal('editSeriesModal');
    }

    function viewSeriesModal(series) {
        document.getElementById('viewSeriesPoster').src = series.thumbnail || '';
        document.getElementById('viewSeriesTitle').innerText = series.title || '';
        document.getElementById('viewSeriesNarrator').innerText = (series.artist_narrator || 'Aasthavani');
        document.getElementById('viewSeriesDescription').innerText = series.description || '-';
        document.getElementById('viewSeriesEpisodes').innerText = (series.episodes_count || 0);
        document.getElementById('viewSeriesDate').innerText = series.created_at ? new Date(series.created_at).toLocaleDateString() : '-';

        let badgeHtml = '';
        if (series.is_premium) {
            badgeHtml += '<span class="status-pill status-warning">VIP</span> ';
        } else {
            badgeHtml += '<span class="status-pill status-active">{{ __("Free") }}</span> ';
        }
        if (series.is_featured) {
            badgeHtml += '<span class="gold-pill">{{ __("Featured") }}</span>';
        }
        document.getElementById('viewSeriesBadges').innerHTML = badgeHtml;

        openModal('viewSeriesModal');
    }
</script>
@endsection
