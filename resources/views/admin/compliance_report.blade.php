@extends('layouts.admin')

@section('title', 'Monthly Compliance Report')
@section('header_title', 'Compliance Report for the Month of ' . $report['month_label'])

@section('content')
@if(session('success'))
    <div style="background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: #059669; padding: 0.85rem 1.1rem; border-radius: 10px; margin-bottom: 1.2rem; font-weight: 600;">
        {{ session('success') }}
    </div>
@endif

<div class="glass-card" style="margin-bottom: 1.5rem;">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.2rem;">
        <div>
            <h3 style="margin: 0;">Compliance Report for the Month of {{ $report['month_label'] }}</h3>
            <div style="font-size: 0.82rem; color: var(--text-sub); margin-top: 0.25rem;">
                {{ $report['project_name'] }} · {{ $report['company_legal_name'] }} · Timezone: {{ $report['timezone'] }}
            </div>
        </div>
        <div style="display: flex; gap: 0.6rem; align-items: center;">
            <form method="GET" action="{{ route('admin.compliance_report') }}" style="display: flex; gap: 0.5rem;">
                <select name="month" class="admin-control">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>{{ \Carbon\Carbon::create(null, $m, 1)->format('F') }}</option>
                    @endfor
                </select>
                <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="admin-control" style="width: 95px;">
                <button type="submit" class="btn-gold">Load</button>
            </form>
            <a href="{{ route('admin.compliance_report.csv', ['month' => $month, 'year' => $year]) }}" class="btn-outline-sm">Export CSV</a>
        </div>
    </div>

    <div class="table-responsive"><table class="data-table">
        <thead>
            <tr>
                <th style="width: 80px;">S.No</th>
                <th>Grievances/Appeals and Actions Taken</th>
                <th style="width: 120px; text-align: right;">Number</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['rows'] as $row)
                <tr style="{{ $row['is_heading'] ? 'background: var(--bg-subtle); font-weight: 800;' : '' }}">
                    <td>{{ $row['s_no'] }}</td>
                    <td>
                        <div>{{ $row['label'] }}</div>
                        <div style="font-size: 0.75rem; color: var(--text-sub);">{{ $row['source_note'] }}</div>
                    </td>
                    <td style="text-align: right; font-weight: 700;">{{ $row['count'] === null ? '' : $row['count'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
</div>

<div class="glass-card">
    <h3 style="margin-bottom: 1rem;">Central Government &amp; Self-Regulatory Body Orders / Directions / Advisories (Row 7)</h3>
    <form method="POST" action="{{ route('admin.compliance_orders.store') }}" style="margin-bottom: 1.5rem; padding-bottom: 1.2rem; border-bottom: 1px solid var(--border-subtle);">
        @csrf
        <div class="admin-form-row">
            <div>
                <label class="admin-label">Issuing Authority *</label>
                <input type="text" name="issuing_authority" required class="admin-control" placeholder="e.g. Ministry of I&B / SRB">
            </div>
            <div>
                <label class="admin-label">Reference Number *</label>
                <input type="text" name="reference_number" required class="admin-control">
            </div>
            <div>
                <label class="admin-label">Received Date *</label>
                <input type="date" name="received_date" required class="admin-control">
            </div>
        </div>
        <div class="admin-form-row" style="margin-top: 0.75rem;">
            <div>
                <label class="admin-label">Subject *</label>
                <input type="text" name="subject" required class="admin-control">
            </div>
            <div>
                <label class="admin-label">Status *</label>
                <select name="status" class="admin-control" required>
                    @foreach(\App\Models\ComplianceOrder::STATUSES as $k => $label)
                        <option value="{{ $k }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="admin-label">Complied Date</label>
                <input type="date" name="complied_date" class="admin-control">
            </div>
        </div>
        <div style="margin-top: 0.75rem;">
            <label class="admin-label">Summary / Evidence Notes</label>
            <textarea name="evidence_notes" rows="2" class="admin-control"></textarea>
        </div>
        <div style="margin-top: 0.8rem;">
            <button type="submit" class="btn-gold">Add Order / Advisory</button>
        </div>
    </form>

    <div class="table-responsive"><table class="data-table">
        <thead>
            <tr>
                <th>Ref #</th>
                <th>Authority</th>
                <th>Subject</th>
                <th>Received</th>
                <th>Status</th>
                <th>Complied Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $o)
                <tr>
                    <td><code>{{ $o->reference_number }}</code></td>
                    <td>{{ $o->issuing_authority }}</td>
                    <td>{{ $o->subject }}</td>
                    <td>{{ $o->received_date?->toDateString() }}</td>
                    <td>{{ \App\Models\ComplianceOrder::STATUSES[$o->status] ?? $o->status }}</td>
                    <td>{{ $o->complied_date?->toDateString() ?: '—' }}</td>
                    <td style="display: flex; gap: 0.4rem;">
                        @if($o->status !== 'complied')
                            <form method="POST" action="{{ route('admin.compliance_orders.update', $o->id) }}">
                                @csrf
                                <input type="hidden" name="status" value="complied">
                                <button type="submit" class="btn-outline-sm">Mark Complied</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.compliance_orders.delete', $o->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-outline-sm" style="color: #DC2626;">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No orders/advisories recorded.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</div>
@endsection
