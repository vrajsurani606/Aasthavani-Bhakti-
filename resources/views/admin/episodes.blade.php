@extends('layouts.admin')

@section('title', __('Episodes') . ' — ' . 'Aasthavani Admin')
@section('header_title', __('Episodes'))

@section('content')
<div class="glass-card">
    <!-- Top Toolbar -->
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                    {{ __('Episodes') }}
                </h3>
                <span class="gold-pill">{{ $episodes->total() }}</span>
            </div>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                {{ __('Dashboard Subtitle') }}
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
            <!-- Category Filter -->
            <form method="GET" action="{{ route('admin.episodes') }}" style="display: flex; align-items: center; gap: 0.5rem;">
                <select name="category_id" onchange="this.form.submit()" style="padding: 0.48rem 0.85rem; font-size: 0.82rem; border-radius: 8px;">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" {{ (isset($categoryId) && $categoryId == $c->id) ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <!-- Series Filter -->
            <form method="GET" action="{{ route('admin.episodes') }}" style="display: flex; align-items: center; gap: 0.5rem;">
                @if(isset($categoryId) && $categoryId)
                    <input type="hidden" name="category_id" value="{{ $categoryId }}">
                @endif
                <select name="series_id" onchange="this.form.submit()" style="padding: 0.48rem 0.85rem; font-size: 0.82rem; border-radius: 8px;">
                    <option value="">All Series</option>
                    @foreach($allSeries as $s)
                        <option value="{{ $s->id }}" {{ (request('series_id') == $s->id || (isset($seriesId) && $seriesId == $s->id)) ? 'selected' : '' }}>
                            {{ $s->title }}
                        </option>
                    @endforeach
                </select>
            </form>

            <!-- Media Type Filter (Video / Audio) -->
            <form method="GET" action="{{ route('admin.episodes') }}" style="display: flex; align-items: center; gap: 0.5rem;">
                @if(isset($categoryId) && $categoryId)<input type="hidden" name="category_id" value="{{ $categoryId }}">@endif
                @if(isset($seriesId) && $seriesId)<input type="hidden" name="series_id" value="{{ $seriesId }}">@endif
                <select name="media_type" onchange="this.form.submit()" style="padding: 0.48rem 0.85rem; font-size: 0.82rem; border-radius: 8px;">
                    <option value="">All Types (Video &amp; Audio)</option>
                    <option value="video" {{ (isset($mediaType) && $mediaType === 'video') ? 'selected' : '' }}>Video Only</option>
                    <option value="audio" {{ (isset($mediaType) && $mediaType === 'audio') ? 'selected' : '' }}>Audio Only</option>
                </select>
            </form>

            @if((isset($seriesId) && $seriesId) || (isset($categoryId) && $categoryId) || (isset($mediaType) && $mediaType))
                <a href="{{ route('admin.episodes') }}" class="btn-outline" style="padding: 0.45rem 0.8rem; font-size: 0.8rem; text-decoration: none; color: var(--text-heading); border-color: var(--border-subtle);">
                    <i class="fa-solid fa-xmark"></i> Reset Filter
                </a>
            @endif

            <div class="table-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="episodeSearchInput" onkeyup="filterEpisodesTable()" placeholder="{{ __('Search') }}">
            </div>

            <button type="button" onclick="openModal('addEpisodeModal')" class="btn-gold" style="padding: 0.55rem 1.15rem; font-size: 0.84rem;">
                <i class="fa-solid fa-circle-plus"></i>
                {{ __('Add New Episode') }}
            </button>
        </div>
    </div>

    <!-- Full-Width Data Table -->
    <div class="table-responsive">
        <table class="data-table" id="episodesDataTable">
            <thead>
                <tr>
                    <th style="width: 60px;">{{ __('Order') }}</th>
                    <th style="width: 80px;">{{ __('Poster') }}</th>
                    <th>{{ __('Title') }} / {{ __('Series') }}</th>
                    <th>{{ __('Duration') }}</th>
                    <th>{{ __('Views') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th style="width: 170px; text-align: center;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($episodes as $ep)
                    <tr>
                        <td>
                            <strong style="color: var(--gold-light); font-family: var(--font-ui);">
                                #{{ $ep->episode_number }}
                            </strong>
                        </td>
                        <td>
                            <img src="{{ $ep->thumbnail }}" alt="{{ $ep->title }}" style="width: 58px; height: 36px; border-radius: 7px; object-fit: cover; border: 1.5px solid var(--border-gold); box-shadow: 0 2px 8px rgba(0,0,0,0.4);">
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.88rem; display: block;">
                                {{ $ep->title }}
                            </strong>
                            <div style="font-size: 0.75rem; color: var(--gold-primary); margin-top: 2px;">
                                {{ $ep->series->title ?? 'Katha' }}
                            </div>
                        </td>
                        <td>
                            <span style="font-size: 0.82rem; color: var(--text-muted); font-family: var(--font-ui);">
                                <i class="fa-solid fa-clock" style="font-size: 0.75rem; margin-right: 3px;"></i>
                                {{ floor($ep->duration_seconds / 60) }} min
                            </span>
                        </td>
                        <td>
                            <span style="font-family: var(--font-ui); font-size: 0.85rem; color: var(--text-sub);">
                                {{ number_format($ep->views_count) }}
                            </span>
                        </td>
                        <td>
                            <span class="status-pill {{ ($ep->media_type ?? 'video') === 'audio' ? 'status-info' : 'status-warning' }}" style="font-size: 0.68rem; margin-right: 4px;">
                                {{ strtoupper($ep->media_type ?? 'video') }}
                            </span>
                            @if($ep->is_premium)
                                <span class="status-pill status-warning" style="font-size: 0.7rem;">VIP</span>
                            @else
                                <span class="status-pill status-active" style="font-size: 0.7rem;">{{ __('Free') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: center;">
                                <!-- View Modal Trigger -->
                                <button type="button" class="action-btn action-btn-view" title="{{ __('View') }}" onclick='viewEpisodeModal({!! json_encode($ep, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                <!-- Edit Modal Trigger -->
                                <button type="button" class="action-btn action-btn-edit" title="{{ __('Edit') }}" onclick='editEpisodeModal({!! json_encode($ep, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                @if($ep->video_url)
                                <a href="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($ep->video_url) }}" target="_blank" class="action-btn action-btn-play" title="{{ __('Watch') }}">
                                    <i class="fa-solid fa-play"></i>
                                </a>
                                @endif

                                <!-- Delete Form -->
                                <form action="{{ route('admin.episodes.delete', $ep->id) }}" method="POST" onsubmit="return confirm('{{ __('Delete Confirm') }}');" style="display: inline;">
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
                        <td colspan="7" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                            {{ __('Search') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $episodes->links() }}
    </div>
</div>

<!-- 1. ADD EPISODE MODAL -->
<div class="admin-modal-backdrop" id="addEpisodeModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-circle-plus" style="color: var(--gold-primary);"></i>
                {{ __('Add New Episode') }}
            </h4>
            <button type="button" onclick="closeModal('addEpisodeModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form action="{{ route('admin.episodes.store') }}" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Series') }} *</label>
                        <select name="series_id" required style="width: 100%;">
                            @foreach($allSeries as $s)
                                <option value="{{ $s->id }}" {{ (isset($seriesId) && $seriesId == $s->id) ? 'selected' : '' }}>{{ $s->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Media Type *</label>
                        <select name="media_type" required style="width: 100%;">
                            <option value="video" {{ (isset($mediaType) && $mediaType === 'video') ? 'selected' : '' }}>Video Episode</option>
                            <option value="audio" {{ (isset($mediaType) && $mediaType === 'audio') ? 'selected' : '' }}>Audio Episode</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Order') }} (Number) *</label>
                        <input type="number" name="episode_number" value="1" min="1" required style="width: 100%;">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="title" required placeholder="{{ __('Title') }}" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Duration') }} (Seconds)</label>
                        <input type="number" name="duration_seconds" value="1200" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Upload / Media URL') }} *</label>
                    <input type="url" name="video_url" required placeholder="https://..." style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Poster') }} (URL)</label>
                    <input type="url" name="thumbnail" placeholder="https://..." style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" placeholder="{{ __('Description') }}" style="width: 100%;"></textarea>
                </div>

                <div style="display: flex; gap: 1.4rem; font-size: 0.84rem; color: var(--text-sub);">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_premium" value="1" style="accent-color: var(--gold-primary);">
                        <span>{{ __('Premium Only') }}</span>
                    </label>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addEpisodeModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT EPISODE MODAL -->
<div class="admin-modal-backdrop" id="editEpisodeModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-pen-to-square" style="color: var(--gold-primary);"></i>
                {{ __('Edit') }} {{ __('Episodes') }}
            </h4>
            <button type="button" onclick="closeModal('editEpisodeModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form id="editEpisodeForm" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Series') }} *</label>
                        <select name="series_id" id="editEpisodeSeries" required style="width: 100%;">
                            @foreach($allSeries as $s)
                                <option value="{{ $s->id }}">{{ $s->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Media Type *</label>
                        <select name="media_type" id="editEpisodeMediaType" required style="width: 100%;">
                            <option value="video">Video Episode</option>
                            <option value="audio">Audio Episode</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Order') }} (Number) *</label>
                        <input type="number" name="episode_number" id="editEpisodeNumber" required style="width: 100%;">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="title" id="editEpisodeTitle" required style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Duration') }} (Seconds)</label>
                        <input type="number" name="duration_seconds" id="editEpisodeDuration" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Upload / Media URL') }} *</label>
                    <input type="url" name="video_url" id="editEpisodeVideoUrl" required style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Poster') }} (URL)</label>
                    <input type="url" name="thumbnail" id="editEpisodeThumbnail" style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Description') }}</label>
                    <textarea name="description" id="editEpisodeDescription" rows="3" style="width: 100%;"></textarea>
                </div>

                <div style="display: flex; gap: 1.4rem; font-size: 0.84rem; color: var(--text-sub);">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_premium" id="editEpisodePremium" value="1" style="accent-color: var(--gold-primary);">
                        <span>{{ __('Premium Only') }}</span>
                    </label>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editEpisodeModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. VIEW EPISODE MODAL -->
<div class="admin-modal-backdrop" id="viewEpisodeModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-eye" style="color: var(--gold-primary);"></i>
                {{ __('View') }}
            </h4>
            <button type="button" onclick="closeModal('viewEpisodeModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <div class="admin-modal-body">
            <div style="display: flex; gap: 1.2rem; margin-bottom: 1.2rem; flex-wrap: wrap;">
                <img id="viewEpisodePoster" src="" style="width: 110px; height: 68px; border-radius: 10px; object-fit: cover; border: 2px solid var(--border-gold); box-shadow: 0 4px 12px rgba(0,0,0,0.5);">
                <div style="flex: 1;">
                    <h3 id="viewEpisodeTitle" style="font-size: 1.1rem; color: var(--text-heading); font-weight: 800; margin-bottom: 0.25rem;"></h3>
                    <div id="viewEpisodeSeriesTitle" style="font-size: 0.82rem; color: var(--gold-primary); font-weight: 600; margin-bottom: 0.35rem;"></div>
                    <div id="viewEpisodeBadge"></div>
                </div>
            </div>

            <div style="background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; margin-bottom: 1.2rem;">
                <h5 style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.4rem; font-weight: 700;">{{ __('Description') }}</h5>
                <p id="viewEpisodeDescText" style="font-size: 0.85rem; color: var(--text-body); line-height: 1.6;"></p>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); border-top: 1px solid var(--border-subtle); padding-top: 0.8rem;">
                <span>{{ __('Duration') }}: <strong id="viewEpisodeDurationText" style="color: var(--text-heading);"></strong></span>
                <span>{{ __('Views') }}: <strong id="viewEpisodeViewsText" style="color: var(--text-heading);"></strong></span>
            </div>
        </div>

        <div class="admin-modal-footer">
            <button type="button" onclick="closeModal('viewEpisodeModal')" class="btn-gold" style="padding: 0.5rem 1.4rem;">{{ __('Close') }}</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function filterEpisodesTable() {
        const input = document.getElementById("episodeSearchInput").value.toLowerCase();
        const rows = document.querySelectorAll("#episodesDataTable tbody tr");
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(input) ? "" : "none";
        });
    }

    function editEpisodeModal(ep) {
        document.getElementById('editEpisodeForm').action = "/admin/episodes/" + ep.id;
        document.getElementById('editEpisodeSeries').value = ep.series_id || '';
        document.getElementById('editEpisodeMediaType').value = ep.media_type || 'video';
        document.getElementById('editEpisodeNumber').value = ep.episode_number || 1;
        document.getElementById('editEpisodeTitle').value = ep.title || '';
        document.getElementById('editEpisodeDuration').value = ep.duration_seconds || 0;
        document.getElementById('editEpisodeVideoUrl').value = ep.video_url || '';
        document.getElementById('editEpisodeThumbnail').value = ep.thumbnail || '';
        document.getElementById('editEpisodeDescription').value = ep.description || '';
        document.getElementById('editEpisodePremium').checked = !!ep.is_premium;

        openModal('editEpisodeModal');
    }

    function viewEpisodeModal(ep) {
        document.getElementById('viewEpisodePoster').src = ep.thumbnail || '';
        document.getElementById('viewEpisodeTitle').innerText = ep.title || '';
        document.getElementById('viewEpisodeSeriesTitle').innerText = (ep.series ? ep.series.title : '');
        document.getElementById('viewEpisodeDescText').innerText = ep.description || '-';
        document.getElementById('viewEpisodeDurationText').innerText = Math.floor((ep.duration_seconds || 0) / 60) + ' min';
        document.getElementById('viewEpisodeViewsText').innerText = Number(ep.views_count || 0).toLocaleString();

        document.getElementById('viewEpisodeBadge').innerHTML = ep.is_premium
            ? '<span class="status-pill status-warning">VIP</span>'
            : '<span class="status-pill status-active">{{ __("Free") }}</span>';

        openModal('viewEpisodeModal');
    }
</script>
@endsection
