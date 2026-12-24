@extends('layouts.admin')

@section('title', 'Support Tickets')
@section('header_title', 'Support Tickets')

@section('content')
<div class="glass-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.8rem;">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading);">
                Devotee Support &amp; Grievance Queue
            </h3>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                24-Hour Acknowledgement &amp; 15-Day SLA Support Desk (support@aasthavani.com)
            </p>
        </div>
        <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
            @foreach(['all' => 'All', 'open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $key => $label)
                <a href="{{ route('admin.support_tickets', ['status' => $key]) }}" class="btn-outline-sm" style="font-size: 0.75rem; {{ ($status ?? 'all') === $key ? 'border-color: var(--gold-primary); color: var(--gold-primary);' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Ticket Ref</th>
                    <th>Devotee</th>
                    <th>Subject &amp; Message</th>
                    <th>Status</th>
                    <th>Resolution / Notes</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $t)
                    <tr>
                        <td>
                            <strong style="color: var(--gold-primary); font-family: monospace; font-size: 0.8rem;">{{ $t->ticket_reference ?: ('#SUP-' . $t->id) }}</strong>
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.85rem; display: block;">{{ $t->name ?: ($t->user?->name ?: 'Guest') }}</strong>
                            <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $t->phone }} {{ $t->email ? 'Â· ' . $t->email : '' }}</div>
                        </td>
                        <td style="max-width: 320px;">
                            <div style="font-weight: 700; color: var(--text-heading); font-size: 0.84rem;">{{ $t->subject }}</div>
                            <div style="font-size: 0.75rem; color: var(--text-sub); margin-top: 0.25rem; white-space: pre-wrap;">{{ \Illuminate\Support\Str::limit($t->message, 180) }}</div>
                        </td>
                        <td>
                            <span class="status-pill {{ in_array($t->status, ['resolved', 'closed']) ? 'status-active' : 'status-warning' }}" style="font-size: 0.7rem;">
                                {{ ucwords(str_replace('_', ' ', $t->status)) }}
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.support_tickets.update', $t->id) }}" style="display: flex; flex-direction: column; gap: 0.35rem; min-width: 210px;">
                                @csrf
                                <select name="status" style="font-size: 0.74rem; padding: 0.35rem 0.5rem;">
                                    @foreach(['open', 'in_progress', 'resolved', 'closed'] as $st)
                                        <option value="{{ $st }}" {{ $t->status === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="admin_notes" value="{{ $t->admin_notes }}" placeholder="Resolution note..." style="font-size: 0.74rem; padding: 0.35rem 0.5rem;">
                                <button type="submit" class="btn-outline-sm" style="font-size: 0.7rem; padding: 0.28rem 0.6rem;">Save</button>
                            </form>
                        </td>
                        <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $t->created_at?->format('d M Y, h:i A') }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2.5rem 1rem;">No support tickets recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $tickets->links() }}
    </div>
</div>
@endsection
