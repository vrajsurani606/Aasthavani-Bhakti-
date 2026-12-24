@extends('layouts.admin')

@section('title', $stream->temple_name . ' — Sub-Aartis — Aasthavani Admin')
@section('header_title', 'Live Aarti / ' . $stream->temple_name)

@section('content')
<div class="glass-card">
    <div class="table-top-bar" style="margin-bottom: 1.25rem;">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <a href="{{ route('admin.live_streams') }}" class="btn-outline" style="text-decoration: none;">
                <i class="fa-solid fa-arrow-left"></i> Temples
            </a>
            <div style="width: 64px; height: 64px; border-radius: 12px; overflow: hidden; border: 1px solid var(--border-subtle); flex-shrink: 0;">
                <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($stream->thumbnail, 'images/art/ram-ayodhya.jpg') }}"
                     alt="{{ $stream->temple_name }}"
                     style="width: 100%; height: 100%; object-fit: cover; display: block;">
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                    <h3 class="page-title-lg" style="margin: 0;">{{ $stream->temple_name }}</h3>
                    <span class="gold-pill">{{ $stream->schedules->count() }} Sub-Aartis</span>
                    <span class="status-pill {{ $stream->isCurrentlyLive() ? 'status-danger' : 'status-info' }}">
                        {{ $stream->isCurrentlyLive() ? '● LIVE NOW' : 'Scheduled' }}
                    </span>
                </div>
                <p class="page-subtitle" style="margin: 0.2rem 0 0;">
                    <i class="fa-solid fa-location-dot"></i> {{ $stream->location ?: 'India' }} &middot;
                    Current IST: <strong>{{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</strong>
                </p>
            </div>
        </div>

        <button type="button" onclick="openModal('addSubAartiModal')" class="btn-gold">
            <i class="fa-solid fa-plus"></i> Add Sub-Aarti Schedule
        </button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Sub-Aarti Title</th>
                    <th>Schedule Type &amp; Date</th>
                    <th>Time Window (IST)</th>
                    <th>Stream URL</th>
                    <th>Status</th>
                    <th style="width: 120px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stream->schedules as $sub)
                    @php
                        $sub->setRelation('liveStream', $stream);
                        $isLive = $sub->isCurrentlyLive();
                        $statusLbl = $sub->statusLabel();
                    @endphp
                    <tr>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.92rem;">{{ $sub->title }}</strong>
                            @if($sub->is_live_override)
                                <span class="gold-pill" style="margin-left: 0.35rem; font-size: 0.68rem;">Forced Live</span>
                            @endif
                        </td>
                        <td>
                            @if($sub->schedule_mode === 'one_time' && $sub->scheduled_date)
                                <span class="status-pill status-warning">{{ $sub->scheduled_date->format('d M Y') }}</span>
                            @else
                                <span class="status-pill status-info">Daily (Every Day)</span>
                            @endif
                        </td>
                        <td>
                            <strong style="color: var(--text-heading);">{{ $sub->timeLabel() }}</strong>
                        </td>
                        <td style="max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.8rem;">
                            {{ $sub->stream_url ?: ($stream->stream_url ? 'Inherits Temple Stream' : 'No Stream URL') }}
                        </td>
                        <td>
                            <span class="status-pill {{ $isLive ? 'status-danger' : ($statusLbl === 'Completed' ? 'status-warning' : 'status-active') }}">
                                {{ $isLive ? '● LIVE NOW' : $statusLbl }}
                            </span>
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: flex-end;">
                                <button type="button" class="action-btn action-btn-edit" title="Edit Sub-Aarti"
                                        onclick='openEditSubAartiModal({
                                            id: {{ $sub->id }},
                                            title: @json($sub->title),
                                            schedule_mode: @json($sub->schedule_mode),
                                            scheduled_date: @json($sub->scheduled_date?->format("Y-m-d")),
                                            start_time: @json(substr($sub->start_time, 0, 5)),
                                            end_time: @json(substr($sub->end_time, 0, 5)),
                                            stream_url: @json($sub->stream_url),
                                            thumbnail: @json($sub->thumbnail),
                                            display_order: {{ $sub->display_order }},
                                            is_live_override: {{ $sub->is_live_override ? "true" : "false" }},
                                            is_active: {{ $sub->is_active ? "true" : "false" }}
                                        })'>
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.live_streams.schedules.delete', $sub->id) }}" onsubmit="return confirm('Delete {{ addslashes($sub->title) }}?');" style="display: inline; margin: 0;">
                                    @csrf @method('DELETE')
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
                            No sub-aartis added yet for <strong>{{ $stream->temple_name }}</strong>. Click <strong>Add Sub-Aarti Schedule</strong> (e.g., Mangla Aarti, Bapor Aarti, Sandhya Aarti).
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ADD SUB-AARTI MODAL -->
<div id="addSubAartiModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog" style="max-width: 600px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-clock" style="color: var(--gold-primary);"></i> Add Sub-Aarti to {{ $stream->temple_name }}</h4>
            <button type="button" onclick="closeModal('addSubAartiModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.live_streams.schedules.store', $stream->id) }}">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Sub-Aarti Name *</label>
                    <input type="text" name="title" required class="admin-control" placeholder="e.g. Mangla Aarti / Bapor Aarti / Sandhya Aarti">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Schedule Mode *</label>
                        <select name="schedule_mode" id="add_sub_mode" class="admin-control" onchange="toggleDateField('add_sub_mode', 'add_sub_date_wrap')">
                            <option value="daily">Daily (Every Day)</option>
                            <option value="one_time">Specific Date &amp; Time</option>
                        </select>
                    </div>
                    <div class="admin-form-group" id="add_sub_date_wrap" style="display: none;">
                        <label class="admin-label">Date (IST) *</label>
                        <input type="date" name="scheduled_date" class="admin-control" value="{{ now()->timezone('Asia/Kolkata')->format('Y-m-d') }}">
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Start Time (IST) *</label>
                        <input type="time" name="start_time" required class="admin-control" value="06:30">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">End Time (IST) *</label>
                        <input type="time" name="end_time" required class="admin-control" value="07:15">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">YouTube / Stream URL (leave blank to use Temple default stream)</label>
                    <input type="url" name="stream_url" class="admin-control" placeholder="https://www.youtube.com/watch?v=...">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Thumbnail URL (optional)</label>
                    <input type="text" name="thumbnail" class="admin-control" placeholder="https://...">
                </div>
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_live_override" value="1"> Force Live Now (ignore clock)
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_active" value="1" checked> Active
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addSubAartiModal')" class="btn-outline">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-check"></i> Save Sub-Aarti</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT SUB-AARTI MODAL -->
<div id="editSubAartiModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog" style="max-width: 600px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-pen" style="color: var(--gold-primary);"></i> Edit Sub-Aarti Schedule</h4>
            <button type="button" onclick="closeModal('editSubAartiModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editSubAartiForm" method="POST" action="">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Sub-Aarti Name *</label>
                    <input type="text" name="title" id="edit_sub_title" required class="admin-control">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Schedule Mode *</label>
                        <select name="schedule_mode" id="edit_sub_mode" class="admin-control" onchange="toggleDateField('edit_sub_mode', 'edit_sub_date_wrap')">
                            <option value="daily">Daily (Every Day)</option>
                            <option value="one_time">Specific Date &amp; Time</option>
                        </select>
                    </div>
                    <div class="admin-form-group" id="edit_sub_date_wrap" style="display: none;">
                        <label class="admin-label">Date (IST) *</label>
                        <input type="date" name="scheduled_date" id="edit_sub_date" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Start Time (IST) *</label>
                        <input type="time" name="start_time" id="edit_sub_start" required class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">End Time (IST) *</label>
                        <input type="time" name="end_time" id="edit_sub_end" required class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">YouTube / Stream URL</label>
                    <input type="url" name="stream_url" id="edit_sub_url" class="admin-control">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Thumbnail URL</label>
                    <input type="text" name="thumbnail" id="edit_sub_thumb" class="admin-control">
                </div>
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_live_override" id="edit_sub_force" value="1"> Force Live Now
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_active" id="edit_sub_active" value="1"> Active
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editSubAartiModal')" class="btn-outline">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleDateField(selectId, wrapId) {
    const sel = document.getElementById(selectId);
    const wrap = document.getElementById(wrapId);
    if (!sel || !wrap) return;
    wrap.style.display = sel.value === 'one_time' ? 'block' : 'none';
}

function openEditSubAartiModal(sub) {
    document.getElementById('editSubAartiForm').action = "{{ url('/admin/live-streams/schedules') }}/" + sub.id;
    document.getElementById('edit_sub_title').value = sub.title || '';
    document.getElementById('edit_sub_mode').value = sub.schedule_mode || 'daily';
    document.getElementById('edit_sub_date').value = sub.scheduled_date || '';
    document.getElementById('edit_sub_start').value = sub.start_time || '06:30';
    document.getElementById('edit_sub_end').value = sub.end_time || '07:15';
    document.getElementById('edit_sub_url').value = sub.stream_url || '';
    document.getElementById('edit_sub_thumb').value = sub.thumbnail || '';
    document.getElementById('edit_sub_force').checked = !!sub.is_live_override;
    document.getElementById('edit_sub_active').checked = !!sub.is_active;
    toggleDateField('edit_sub_mode', 'edit_sub_date_wrap');
    openModal('editSubAartiModal');
}
</script>
@endsection
