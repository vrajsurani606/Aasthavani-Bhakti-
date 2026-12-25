@extends('layouts.admin')

@section('title', 'Grievance ' . $grievance->reference_number)
@section('header_title', 'Grievance Detail: ' . $grievance->reference_number)

@section('content')
@if(session('success'))
    <div style="background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: #059669; padding: 0.85rem 1.1rem; border-radius: 10px; margin-bottom: 1.2rem; font-weight: 600;">
        {{ session('success') }}
    </div>
@endif

<div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 1.25rem;">
    <div class="glass-card">
        <h3 style="margin-bottom: 0.8rem;">{{ $grievance->subject }}</h3>
        <p style="font-size: 0.85rem; color: var(--text-sub); margin-bottom: 0.8rem;">
            <strong>Reference:</strong> <code>{{ $grievance->reference_number }}</code> ·
            <strong>Category:</strong> {{ \App\Models\Grievance::CATEGORIES[$grievance->category] ?? $grievance->category }} ·
            <strong>Status:</strong> {{ \App\Models\Grievance::STATUSES[$grievance->status] ?? $grievance->status }}
        </p>
        <div style="background: var(--bg-subtle); padding: 1rem; border-radius: 10px; margin-bottom: 1rem; white-space: pre-wrap;">{{ $grievance->description }}</div>

        <div style="font-size: 0.84rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; margin-bottom: 1rem;">
            <div><strong>Complainant:</strong> {{ $grievance->complainant_name }}</div>
            <div><strong>Contact:</strong> {{ $grievance->complainant_email }} / {{ $grievance->complainant_phone }}</div>
            <div><strong>Txn Ref:</strong> {{ $grievance->transaction_reference ?: '—' }}</div>
            <div><strong>Txn Amount/Date:</strong> {{ $grievance->transaction_amount ?: '—' }} / {{ $grievance->transaction_date?->toDateString() ?: '—' }}</div>
            <div><strong>Related URL:</strong> {{ $grievance->related_url ?: '—' }}</div>
            <div>
                <strong>Attachment:</strong>
                @if($grievance->attachment_path)
                    <a href="{{ route('admin.grievances.attachment', $grievance->id) }}" class="btn-outline-sm">Download Private File</a>
                @else
                    None
                @endif
            </div>
        </div>

        <h4 style="margin: 1.2rem 0 0.7rem;">Timeline &amp; Audit History</h4>
        @foreach($grievance->histories as $h)
            <div style="border-left: 3px solid {{ $h->is_internal ? '#F59E0B' : '#10B981' }}; padding: 0.5rem 0.85rem; margin-bottom: 0.65rem; background: var(--bg-subtle); border-radius: 0 8px 8px 0;">
                <div style="font-size: 0.75rem; color: var(--text-sub);">
                    <strong>{{ strtoupper($h->actor_type) }}</strong> · {{ $h->action_type }}
                    @if($h->is_internal) <span style="color: #D97706; font-weight: 700;">[INTERNAL NOTE — HIDDEN FROM USER]</span> @endif
                    · {{ $h->created_at?->format('d M Y H:i') }}
                </div>
                <div style="margin-top: 0.25rem; font-size: 0.88rem;">{{ $h->message }}</div>
            </div>
        @endforeach
    </div>

    <div class="glass-card">
        <h3 style="margin-bottom: 1rem;">Update Status &amp; Resolution</h3>
        <form method="POST" action="{{ route('admin.grievances.update', $grievance->id) }}">
            @csrf
            <div style="margin-bottom: 0.8rem;">
                <label class="admin-label">Status *</label>
                <select name="status" class="admin-control" required>
                    @foreach(\App\Models\Grievance::STATUSES as $k => $label)
                        <option value="{{ $k }}" {{ $grievance->status === $k ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 0.8rem;">
                <label class="admin-label">Assigned Officer Name</label>
                <input type="text" name="assigned_officer_name" value="{{ $grievance->assigned_officer_name }}" class="admin-control">
            </div>
            <div style="margin-bottom: 0.8rem;">
                <label class="admin-label">Assigned Staff User</label>
                <select name="assigned_admin_id" class="admin-control">
                    <option value="">— Unassigned —</option>
                    @foreach($staff as $s)
                        <option value="{{ $s->id }}" {{ $grievance->assigned_admin_id == $s->id ? 'selected' : '' }}>{{ $s->name }} ({{ $s->role }})</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 0.8rem;">
                <label class="admin-label">Code of Ethics Classification (for Disposed)</label>
                <select name="ethics_classification" class="admin-control">
                    <option value="">— Select —</option>
                    @foreach(\App\Models\Grievance::ETHICS_CLASSIFICATIONS as $k => $label)
                        <option value="{{ $k }}" {{ $grievance->ethics_classification === $k ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 0.8rem;">
                <label class="admin-label">Resolution Summary (User Visible)</label>
                <textarea name="resolution_summary" rows="2" class="admin-control">{{ $grievance->resolution_summary }}</textarea>
            </div>
            <div style="margin-bottom: 0.8rem;">
                <label class="admin-label">Rejection Reason (if Rejected)</label>
                <textarea name="rejection_reason" rows="2" class="admin-control">{{ $grievance->rejection_reason }}</textarea>
            </div>
            <div style="margin-bottom: 0.8rem;">
                <label class="admin-label">Review Decision ({{ $grievance->review_officer_name ?: 'Parthkumar Joshi' }})</label>
                <textarea name="review_decision" rows="2" class="admin-control">{{ $grievance->review_decision }}</textarea>
            </div>
            <div style="margin-bottom: 0.8rem;">
                <label class="admin-label">Reply / Internal Note Message</label>
                <textarea name="reply_message" rows="3" class="admin-control" placeholder="Enter user-visible reply or internal note..."></textarea>
            </div>
            <label style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 1rem; font-size: 0.85rem;">
                <input type="checkbox" name="is_internal" value="1">
                Internal Admin Note (hide from user API)
            </label>
            <button type="submit" class="btn-gold" style="width: 100%;">Save Grievance Update</button>
        </form>
    </div>
</div>
@endsection
