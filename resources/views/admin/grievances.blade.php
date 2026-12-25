@extends('layouts.admin')

@section('title', 'Grievance Redressal Queue')
@section('header_title', 'Grievances & Appeals')

@section('content')
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.4rem;">
    <div class="glass-card"><div class="admin-label">Total Grievances</div><div style="font-size: 1.6rem; font-weight: 800;">{{ $counts['all'] }}</div></div>
    <div class="glass-card"><div class="admin-label">Pending / Active</div><div style="font-size: 1.6rem; font-weight: 800; color: #D97706;">{{ $counts['pending'] }}</div></div>
    <div class="glass-card"><div class="admin-label">Review Requested</div><div style="font-size: 1.6rem; font-weight: 800; color: #DC2626;">{{ $counts['review_requested'] }}</div></div>
    <div class="glass-card"><div class="admin-label">Disposed</div><div style="font-size: 1.6rem; font-weight: 800; color: #059669;">{{ $counts['disposed'] }}</div></div>
</div>

<div class="glass-card">
    <form method="GET" action="{{ route('admin.grievances') }}" style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.2rem;">
        <input type="text" name="q" value="{{ $search }}" placeholder="Reference, name, email, phone, txn ID..." class="admin-control" style="max-width: 280px;">
        <select name="status" class="admin-control" style="max-width: 200px;">
            <option value="all">All Statuses</option>
            @foreach(\App\Models\Grievance::STATUSES as $k => $label)
                <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <select name="category" class="admin-control" style="max-width: 240px;">
            <option value="all">All Categories</option>
            @foreach(\App\Models\Grievance::CATEGORIES as $k => $label)
                <option value="{{ $k }}" {{ $category === $k ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-gold">Filter</button>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Complainant</th>
                    <th>Category &amp; Subject</th>
                    <th>Officer</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($grievances as $g)
                    <tr>
                        <td><code>{{ $g->reference_number }}</code></td>
                        <td>
                            <div style="font-weight: 700;">{{ $g->complainant_name }}</div>
                            <div style="font-size: 0.78rem; color: var(--text-sub);">{{ $g->complainant_email ?: $g->complainant_phone }}</div>
                        </td>
                        <td>
                            <div style="font-size: 0.76rem; color: var(--gold-primary); font-weight: 700;">{{ \App\Models\Grievance::CATEGORIES[$g->category] ?? $g->category }}</div>
                            <div>{{ $g->subject }}</div>
                        </td>
                        <td>{{ $g->assigned_officer_name }}</td>
                        <td><span class="badge">{{ \App\Models\Grievance::STATUSES[$g->status] ?? $g->status }}</span></td>
                        <td style="font-size: 0.8rem;">{{ $g->created_at?->format('d M Y H:i') }}</td>
                        <td><a href="{{ route('admin.grievances.show', $g->id) }}" class="btn-outline-sm">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">No grievances recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top: 1rem;">{{ $grievances->links() }}</div>
</div>
@endsection
