@extends('layouts.admin')

@section('title', 'Live Aarti Temples — Aasthavani Admin')
@section('header_title', 'Live Aarti & Temple Schedules')

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 class="page-title-lg">Temple Live Aarti Categories</h3>
                <span class="gold-pill">{{ $streams->count() }} Temples</span>
            </div>
            <p class="page-subtitle">
                Create a main Temple (e.g. Shree Dwarkadhish Temple), then click <strong>Manage Sub-Aartis</strong> to schedule Mangla, Bapor, or Sandhya Aarti with automatic Date &amp; Time live activation (IST).
            </p>
        </div>

        <button type="button" onclick="openModal('addLiveStreamModal')" class="btn-gold">
            <i class="fa-solid fa-plus"></i> Add Temple
        </button>
    </div>

    @if($streams->isEmpty())
        <div class="empty-state-box">
            <i class="fa-solid fa-gopuram" style="font-size: 2rem; color: var(--gold-primary); margin-bottom: 0.6rem; display: block;"></i>
            No temples added yet. Click <strong>Add Temple</strong> to create your first Live Aarti category.
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.15rem;">
            @foreach($streams as $s)
                @php
                    $activeSub = $s->activeSubAarti();
                    $isLiveNow = $s->isCurrentlyLive();
                @endphp
                <div style="background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; box-shadow: var(--shadow-sm);">
                    <a href="{{ route('admin.live_streams.show', $s->id) }}" style="display: block; position: relative; aspect-ratio: 16/9; background: var(--bg-subtle); overflow: hidden; text-decoration: none;">
                        <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl($s->thumbnail, 'images/art/ram-ayodhya.jpg') }}"
                             alt="{{ $s->temple_name }}"
                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                        <div style="position: absolute; top: 0.65rem; left: 0.65rem;">
                            <span class="status-pill {{ $isLiveNow ? 'status-danger' : 'status-info' }}">
                                {{ $isLiveNow ? '● LIVE NOW' : 'Scheduled' }}
                            </span>
                        </div>
                        <div style="position: absolute; top: 0.65rem; right: 0.65rem;">
                            <span class="gold-pill" style="background: rgba(15, 23, 42, 0.82); color: #fff; border-color: rgba(255,255,255,0.18);">
                                {{ $s->schedules_count ?? 0 }} Sub-Aartis
                            </span>
                        </div>
                    </a>

                    <div style="padding: 1rem; display: flex; flex-direction: column; gap: 0.4rem; flex: 1;">
                        <strong style="color: var(--text-heading); font-size: 1rem; line-height: 1.3;">{{ $s->temple_name }}</strong>
                        <div style="font-size: 0.8rem; color: var(--gold-primary); font-weight: 600;">
                            {{ $activeSub ? 'Live Now: ' . $activeSub->title : $s->title }}
                        </div>
                        <div style="font-size: 0.76rem; color: var(--text-muted);">
                            <i class="fa-solid fa-location-dot"></i> {{ $s->location ?: 'India' }}
                        </div>
                        @if($s->aarti_time)
                            <div style="font-size: 0.74rem; color: var(--text-muted);">
                                <i class="fa-regular fa-clock"></i> {{ $s->aarti_time }}
                            </div>
                        @endif

                        <div style="margin-top: auto; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; gap: 0.45rem;">
                            <a href="{{ route('admin.live_streams.show', $s->id) }}"
                               class="btn-gold"
                               style="flex: 1; justify-content: center; padding: 0.48rem 0.7rem; font-size: 0.8rem; text-decoration: none;">
                                <i class="fa-solid fa-clock"></i> Manage Sub-Aartis
                            </a>
                            <button type="button" class="action-btn action-btn-edit" title="Edit Temple"
                                    onclick='openEditTempleModal(@json($s))'>
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.live_streams.delete', $s->id) }}" onsubmit="return confirm('Delete {{ addslashes($s->temple_name) }} and all its sub-aartis?');" style="display: inline; margin: 0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn action-btn-delete" title="Delete Temple">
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

<!-- ADD TEMPLE MODAL -->
<div id="addLiveStreamModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog" style="max-width: 600px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-gopuram" style="color: var(--gold-primary);"></i> Add Temple Category</h4>
            <button type="button" onclick="closeModal('addLiveStreamModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.live_streams.store') }}">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Temple Name *</label>
                    <input type="text" name="temple_name" required class="admin-control" placeholder="e.g. Shree Dwarkadhish Temple">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Subtitle / Default Darshan Title *</label>
                    <input type="text" name="title" required class="admin-control" placeholder="e.g. Daily Aarti & Live Darshan">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Location</label>
                        <input type="text" name="location" class="admin-control" placeholder="Dwarka, Gujarat">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Display Timings Summary</label>
                        <input type="text" name="aarti_time" class="admin-control" placeholder="06:30 AM • 01:00 PM • 07:30 PM">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Default Stream / YouTube URL (optional)</label>
                    <input type="url" name="stream_url" class="admin-control" placeholder="https://www.youtube.com/watch?v=...">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Temple Cover Image URL</label>
                    <input type="text" name="thumbnail" class="admin-control" placeholder="images/art/ram-ayodhya.jpg or https://...">
                </div>

                <div style="background: var(--bg-subtle); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.85rem; margin-bottom: 0.75rem;">
                    <div style="font-weight: 700; font-size: 0.82rem; color: var(--text-heading); margin-bottom: 0.6rem;">
                        <i class="fa-solid fa-clock" style="color: var(--gold-primary);"></i> Auto-Live Date &amp; Time Schedule (IST)
                    </div>
                    <div class="admin-form-row">
                        <div class="admin-form-group">
                            <label class="admin-label">First Sub-Aarti Name</label>
                            <input type="text" name="sub_title" class="admin-control" placeholder="e.g. Mangla Aarti">
                        </div>
                        <div class="admin-form-group">
                            <label class="admin-label">Schedule Mode</label>
                            <select name="sub_schedule_mode" id="temple_sub_mode" class="admin-control" onchange="document.getElementById('temple_sub_date_wrap').style.display = this.value === 'one_time' ? 'block' : 'none'">
                                <option value="daily">Daily (Every Day)</option>
                                <option value="one_time">Specific Date &amp; Time</option>
                            </select>
                        </div>
                    </div>
                    <div class="admin-form-group" id="temple_sub_date_wrap" style="display: none;">
                        <label class="admin-label">Scheduled Date (IST)</label>
                        <input type="date" name="sub_scheduled_date" class="admin-control" value="{{ now()->timezone('Asia/Kolkata')->format('Y-m-d') }}">
                    </div>
                    <div class="admin-form-row">
                        <div class="admin-form-group" style="margin-bottom: 0;">
                            <label class="admin-label">Start Time (IST)</label>
                            <input type="time" name="sub_start_time" class="admin-control">
                        </div>
                        <div class="admin-form-group" style="margin-bottom: 0;">
                            <label class="admin-label">End Time (IST)</label>
                            <input type="time" name="sub_end_time" class="admin-control">
                        </div>
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.86rem;">
                    <input type="checkbox" name="is_live" value="1"> Force Currently Live (requires Stream URL)
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addLiveStreamModal')" class="btn-outline" style="color: var(--text-heading); border-color: var(--border-subtle);">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-check"></i> Save Temple</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT TEMPLE MODAL -->
<div id="editTempleModal" class="admin-modal-backdrop">
    <div class="admin-modal-dialog" style="max-width: 600px;">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title"><i class="fa-solid fa-pen" style="color: var(--gold-primary);"></i> Edit Temple</h4>
            <button type="button" onclick="closeModal('editTempleModal')" class="action-btn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editTempleForm" method="POST" action="">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-label">Temple Name *</label>
                    <input type="text" name="temple_name" id="edit_t_name" required class="admin-control">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Subtitle / Default Darshan Title *</label>
                    <input type="text" name="title" id="edit_t_title" required class="admin-control">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label class="admin-label">Location</label>
                        <input type="text" name="location" id="edit_t_location" class="admin-control">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Display Timings Summary</label>
                        <input type="text" name="aarti_time" id="edit_t_time" class="admin-control">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Default Stream / YouTube URL</label>
                    <input type="url" name="stream_url" id="edit_t_url" class="admin-control">
                </div>
                <div class="admin-form-group">
                    <label class="admin-label">Temple Cover Image URL</label>
                    <input type="text" name="thumbnail" id="edit_t_thumb" class="admin-control">
                </div>
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_live" id="edit_t_live" value="1"> Force Currently Live
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.86rem;">
                        <input type="checkbox" name="is_active" id="edit_t_active" value="1"> Active
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editTempleModal')" class="btn-outline">Cancel</button>
                <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditTempleModal(t) {
    document.getElementById('editTempleForm').action = "{{ url('/admin/live-streams') }}/" + t.id;
    document.getElementById('edit_t_name').value = t.temple_name || '';
    document.getElementById('edit_t_title').value = t.title || '';
    document.getElementById('edit_t_location').value = t.location || '';
    document.getElementById('edit_t_time').value = t.aarti_time || '';
    document.getElementById('edit_t_url').value = t.stream_url || '';
    document.getElementById('edit_t_thumb').value = t.thumbnail || '';
    document.getElementById('edit_t_live').checked = !!t.is_live;
    document.getElementById('edit_t_active').checked = !!t.is_active;
    openModal('editTempleModal');
}
</script>
@endsection
