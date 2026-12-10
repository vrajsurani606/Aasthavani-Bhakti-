@extends('layouts.admin')

@section('title', __('Live Aarti') . ' — ' . __('Bhakti Stream'))
@section('header_title', __('Live Aarti') . ' & Temple Schedules')

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.2rem; font-weight: 800; color: var(--text-heading);">Live Temple Streams & Aarti Schedules ({{ $streams->count() }})</h3>
            <p style="font-size: 0.8rem; color: var(--text-muted);">Live status is only active when both "Currently Live" and a valid Stream URL (HLS/MP4) are provided.</p>
        </div>
        <button type="button" onclick="openModal('addLiveStreamModal')" class="btn-gold"><i class="fa-solid fa-circle-plus"></i> Add Temple Stream</button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Temple</th>
                    <th>Schedule & Location</th>
                    <th>Stream URL</th>
                    <th>Status</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($streams as $s)
                    <tr>
                        <td>
                            <strong style="color:var(--text-heading);">{{ $s->temple_name }}</strong>
                            <div style="font-size:0.75rem;color:var(--gold-primary);">{{ $s->title }}</div>
                        </td>
                        <td>
                            <div>{{ $s->aarti_time ?: '—' }}</div>
                            <div style="font-size:0.75rem;color:var(--text-muted);">{{ $s->location }}</div>
                        </td>
                        <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $s->stream_url ?: 'Scheduled Only' }}</td>
                        <td>
                            <span class="status-pill {{ $s->isCurrentlyLive() ? 'status-danger' : 'status-info' }}">
                                {{ $s->isCurrentlyLive() ? 'LIVE NOW' : 'Scheduled' }}
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.live_streams.delete', $s->id) }}" onsubmit="return confirm('Delete this schedule?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn action-btn-delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:2rem;">No temple schedules configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="addLiveStreamModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Add Temple Live Stream / Schedule</h3>
            <button type="button" onclick="closeModal('addLiveStreamModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.live_streams.store') }}">
            @csrf
            <div class="admin-modal-body" style="display:grid;gap:0.9rem;">
                <div><label class="admin-form-label">Temple Name</label><input type="text" name="temple_name" required class="admin-form-input"></div>
                <div><label class="admin-form-label">Aarti / Darshan Title</label><input type="text" name="title" required class="admin-form-input"></div>
                <div class="admin-form-row">
                    <div><label class="admin-form-label">Location</label><input type="text" name="location" class="admin-form-input"></div>
                    <div><label class="admin-form-label">Daily Aarti Timings</label><input type="text" name="aarti_time" placeholder="06:30 AM • 07:00 PM" class="admin-form-input"></div>
                </div>
                <div><label class="admin-form-label">HLS / MP4 Stream URL (optional)</label><input type="url" name="stream_url" placeholder="https://.../stream.m3u8" class="admin-form-input"></div>
                <div><label class="admin-form-label">Thumbnail Path / URL</label><input type="text" name="thumbnail" placeholder="images/art/ram-ayodhya.jpg or https://..." class="admin-form-input"></div>
                <label style="display:flex;align-items:center;gap:0.5rem;"><input type="checkbox" name="is_live" value="1"> Mark Currently Live (requires valid Stream URL)</label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addLiveStreamModal')" class="btn-outline">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold">{{ __('Save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
