@extends('layouts.admin')

@section('title', __('Audio') . ' — ' . 'Aasthavani Admin')
@section('header_title', __('Audio'))

@section('content')
<div class="glass-card">
    <!-- Top Toolbar -->
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                    {{ isset($selectedCategory) && $selectedCategory ? $selectedCategory->name . ' — ' : '' }}{{ __('Audio') }}
                </h3>
                <span class="gold-pill">{{ $tracks->total() }}</span>
            </div>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                {{ __('Dashboard Subtitle') }}
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
            <form method="GET" action="{{ route('admin.audio') }}" style="display: flex; align-items: center; gap: 0.5rem;">
                <select name="category_id" onchange="this.form.submit()" style="padding: 0.48rem 0.85rem; font-size: 0.82rem; border-radius: 8px;">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" {{ (isset($categoryId) && $categoryId == $c->id) ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
                @if(isset($categoryId) && $categoryId)
                    <a href="{{ route('admin.audio') }}" class="btn-outline" style="padding: 0.45rem 0.8rem; font-size: 0.8rem; text-decoration: none; color: var(--text-heading); border-color: var(--border-subtle);">
                        <i class="fa-solid fa-xmark"></i> Reset
                    </a>
                @endif
            </form>

            <div class="table-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="audioSearchInput" onkeyup="filterAudioTable()" placeholder="{{ __('Search') }}">
            </div>

            <button type="button" onclick="openModal('addAudioModal')" class="btn-gold" style="padding: 0.55rem 1.15rem; font-size: 0.84rem;">
                <i class="fa-solid fa-circle-plus"></i>
                {{ __('Add New Audio') }}
            </button>
        </div>
    </div>

    <!-- Full-Width Data Table -->
    <div class="table-responsive">
        <table class="data-table" id="audioDataTable">
            <thead>
                <tr>
                    <th style="width: 70px;">{{ __('Poster') }}</th>
                    <th>{{ __('Title') }} / {{ __('Narrator / Artist') }}</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Duration') }}</th>
                    <th>{{ __('Plays') }}</th>
                    <th>Trending</th>
                    <th>{{ __('Status') }}</th>
                    <th style="width: 150px; text-align: center;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tracks as $t)
                    <tr>
                        <td>
                            <img src="{{ $t->thumbnail }}" alt="{{ $t->title }}" style="width: 44px; height: 44px; border-radius: 9px; object-fit: cover; border: 1.5px solid var(--border-gold); box-shadow: 0 4px 10px rgba(0,0,0,0.3);">
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.88rem; display: block;">
                                {{ $t->title }}
                            </strong>
                            <div style="font-size: 0.74rem; color: var(--gold-primary); margin-top: 2px;">
                                {{ $t->artist_narrator }}
                            </div>
                        </td>
                        <td>
                            <span class="status-pill status-info" style="font-size: 0.7rem;">
                                {{ $t->category->name ?? 'Bhajan' }}
                            </span>
                        </td>
                        <td>
                            <span style="font-size: 0.82rem; color: var(--text-muted); font-family: var(--font-ui);">
                                <i class="fa-solid fa-clock" style="font-size: 0.75rem; margin-right: 3px;"></i>
                                {{ floor($t->duration_seconds / 60) }} min
                            </span>
                        </td>
                        <td>
                            <strong style="color: #34D399; font-family: var(--font-ui); font-size: 0.88rem;">
                                {{ number_format($t->plays_count) }}
                            </strong>
                        </td>
                        <td>
                            <form action="{{ route('admin.audio.toggle_trending', $t->id) }}" method="POST" style="display: inline; margin: 0;">
                                @csrf
                                <button type="submit"
                                        title="{{ $t->is_trending ? 'Disable Trending' : 'Enable Trending' }}"
                                        style="border: 1px solid {{ $t->is_trending ? 'rgba(234, 88, 12, 0.45)' : 'var(--border-subtle)' }}; background: {{ $t->is_trending ? 'rgba(234, 88, 12, 0.14)' : 'var(--bg-subtle)' }}; color: {{ $t->is_trending ? '#EA580C' : 'var(--text-muted)' }}; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.72rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem;">
                                    <i class="fa-solid fa-fire"></i>
                                    {{ $t->is_trending ? 'Trending ON' : 'Off' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            @if($t->is_premium)
                                <span class="status-pill status-warning" style="font-size: 0.7rem;">VIP</span>
                            @else
                                <span class="status-pill status-active" style="font-size: 0.7rem;">{{ __('Free') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: center;">
                                <!-- Play Preview Modal Trigger -->
                                <button type="button" class="action-btn action-btn-play" title="{{ __('Play') }}" onclick='playAudioModal({!! json_encode($t, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-play"></i>
                                </button>

                                <!-- Edit Modal Trigger -->
                                <button type="button" class="action-btn action-btn-edit" title="{{ __('Edit') }}" onclick='editAudioModal({!! json_encode($t, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                <!-- Delete Form -->
                                <form action="{{ route('admin.audio.delete', $t->id) }}" method="POST" onsubmit="return confirm('{{ __('Delete Confirm') }}');" style="display: inline;">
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
        {{ $tracks->links() }}
    </div>
</div>

<!-- 1. ADD AUDIO MODAL -->
<div class="admin-modal-backdrop" id="addAudioModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-circle-plus" style="color: var(--gold-primary);"></i>
                {{ __('Add New Audio') }}
            </h4>
            <button type="button" onclick="closeModal('addAudioModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form action="{{ route('admin.audio.store') }}" method="POST">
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
                                <option value="{{ $c->id }}" {{ (isset($categoryId) && $categoryId == $c->id) ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Select Artist *</label>
                        <select name="artist_id" style="width: 100%;">
                            <option value="">-- Choose Artist --</option>
                            @foreach($artists as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Narrator / Speaker (Optional)</label>
                        <input type="text" name="artist_narrator" placeholder="Auto-filled from Artist if blank" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Duration') }} (Seconds)</label>
                    <input type="number" name="duration_seconds" value="360" style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Upload / Media URL') }} *</label>
                    <input type="url" name="audio_url" required placeholder="https://..." style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Poster') }} (URL)</label>
                    <input type="url" name="thumbnail" placeholder="https://..." style="width: 100%;">
                </div>

                <div style="display: flex; gap: 1.4rem; font-size: 0.84rem; color: var(--text-sub);">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_premium" value="1" style="accent-color: var(--gold-primary);">
                        <span>{{ __('Premium Only') }}</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_trending" value="1" style="accent-color: #EA580C;">
                        <span>Trending Bhajan</span>
                    </label>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addAudioModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT AUDIO MODAL -->
<div class="admin-modal-backdrop" id="editAudioModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-pen-to-square" style="color: var(--gold-primary);"></i>
                {{ __('Edit') }} {{ __('Audio') }}
            </h4>
            <button type="button" onclick="closeModal('editAudioModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form id="editAudioForm" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="title" id="editAudioTitle" required style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Category') }} *</label>
                        <select name="category_id" id="editAudioCategory" required style="width: 100%;">
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Select Artist *</label>
                        <select name="artist_id" id="editAudioArtistId" style="width: 100%;">
                            <option value="">-- Choose Artist --</option>
                            @foreach($artists as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Narrator / Speaker (Optional)</label>
                        <input type="text" name="artist_narrator" id="editAudioNarrator" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Duration') }} (Seconds)</label>
                    <input type="number" name="duration_seconds" id="editAudioDuration" style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Upload / Media URL') }} *</label>
                    <input type="url" name="audio_url" id="editAudioUrl" required style="width: 100%;">
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Poster') }} (URL)</label>
                    <input type="url" name="thumbnail" id="editAudioThumb" style="width: 100%;">
                </div>

                <div style="display: flex; gap: 1.4rem; font-size: 0.84rem; color: var(--text-sub);">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_premium" id="editAudioPremium" value="1" style="accent-color: var(--gold-primary);">
                        <span>{{ __('Premium Only') }}</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                        <input type="checkbox" name="is_trending" id="editAudioTrending" value="1" style="accent-color: #EA580C;">
                        <span>Trending Bhajan</span>
                    </label>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editAudioModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. PLAY AUDIO PREVIEW MODAL -->
<div class="admin-modal-backdrop" id="playAudioModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-music" style="color: var(--gold-primary);"></i>
                {{ __('Play') }}
            </h4>
            <button type="button" onclick="closeAudioPlayerModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <div class="admin-modal-body" style="text-align: center; padding: 2rem 1.4rem;">
            <img id="previewTrackThumb" src="" style="width: 110px; height: 110px; border-radius: 20px; object-fit: cover; margin: 0 auto 1.2rem auto; border: 2px solid var(--border-gold); box-shadow: 0 10px 25px rgba(0,0,0,0.6);">
            <h3 id="previewTrackTitle" style="font-size: 1.2rem; color: var(--text-heading); font-weight: 800; margin-bottom: 0.25rem;"></h3>
            <p id="previewTrackArtist" style="font-size: 0.88rem; color: var(--gold-primary); margin-bottom: 1.4rem;"></p>

            <audio id="adminAudioElement" controls style="width: 100%; filter: invert(0.85) hue-rotate(180deg); outline: none;"></audio>
        </div>

        <div class="admin-modal-footer">
            <button type="button" onclick="closeAudioPlayerModal()" class="btn-gold" style="padding: 0.5rem 1.4rem;">{{ __('Close') }}</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function filterAudioTable() {
        const input = document.getElementById("audioSearchInput").value.toLowerCase();
        const rows = document.querySelectorAll("#audioDataTable tbody tr");
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(input) ? "" : "none";
        });
    }

    function editAudioModal(track) {
        document.getElementById('editAudioForm').action = "/admin/audio/" + track.id;
        document.getElementById('editAudioTitle').value = track.title || '';
        document.getElementById('editAudioCategory').value = track.category_id || '';
        document.getElementById('editAudioArtistId').value = track.artist_id || '';
        document.getElementById('editAudioNarrator').value = track.artist_narrator || '';
        document.getElementById('editAudioDuration').value = track.duration_seconds || 0;
        document.getElementById('editAudioUrl').value = track.audio_url || '';
        document.getElementById('editAudioThumb').value = track.thumbnail || '';
        document.getElementById('editAudioPremium').checked = !!track.is_premium;
        document.getElementById('editAudioTrending').checked = !!track.is_trending;

        openModal('editAudioModal');
    }

    function playAudioModal(track) {
        document.getElementById('previewTrackThumb').src = track.thumbnail || '';
        document.getElementById('previewTrackTitle').innerText = track.title || '';
        document.getElementById('previewTrackArtist').innerText = track.artist_narrator || '';

        const player = document.getElementById('adminAudioElement');
        player.src = track.audio_url || '';
        player.play().catch(e => console.log('Preview playback:', e));

        openModal('playAudioModal');
    }

    function closeAudioPlayerModal() {
        const player = document.getElementById('adminAudioElement');
        if (player) {
            player.pause();
            player.src = '';
        }
        closeModal('playAudioModal');
    }
</script>
@endsection
