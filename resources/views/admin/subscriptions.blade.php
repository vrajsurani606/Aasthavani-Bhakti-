@extends('layouts.admin')

@section('title', __('Subscriptions'))
@section('header_title', __('Subscriptions'))

@section('content')
<div class="glass-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                {{ __('Subscriptions') }}
            </h3>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                Total {{ $subscriptions->total() }} subscriptions recorded
            </p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{ __('Users') }}</th>
                    <th>{{ __('Plans') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Auto-Renew</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subscriptions as $sub)
                    <tr>
                        <td><span style="font-family: monospace; color: var(--text-muted);">#{{ $sub->id }}</span></td>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.88rem; display: block;">{{ $sub->user->name ?? 'User' }}</strong>
                            <span style="font-size: 0.72rem; color: var(--text-muted);">{{ $sub->user->phone_country_code ?? '' }} {{ $sub->user->phone ?? '' }}</span>
                        </td>
                        <td>
                            <strong style="color: var(--gold-primary); font-size: 0.85rem;">{{ $sub->plan->name ?? 'Plan' }}</strong>
                        </td>
                        <td>
                            @if($sub->status === 'active')
                                <span class="status-pill status-active">VIP Active</span>
                            @elseif($sub->status === 'trial')
                                <span class="status-pill status-warning">Trial Active</span>
                            @elseif($sub->status === 'cancelled')
                                <span class="status-pill status-warning">Cancelled</span>
                            @elseif($sub->status === 'past_due')
                                <span class="status-pill status-danger">Past Due</span>
                            @elseif($sub->status === 'refunded')
                                <span class="status-pill status-danger">Refunded</span>
                            @else
                                <span class="status-pill status-danger">Expired</span>
                            @endif
                        </td>
                        <td><span style="font-size: 0.78rem; color: var(--text-sub);">{{ $sub->starts_at ? $sub->starts_at->toFormattedDateString() : 'N/A' }}</span></td>
                        <td>
                            <strong style="color: {{ ($sub->ends_at && $sub->ends_at->isPast()) ? '#F87171' : '#34D399' }}; font-size: 0.8rem;">
                                {{ $sub->ends_at ? $sub->ends_at->toFormattedDateString() : 'N/A' }}
                            </strong>
                        </td>
                        <td>
                            <span style="font-size: 0.78rem; color: var(--text-muted);">{{ $sub->auto_renew ? 'Yes' : 'No' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2.5rem 1rem;">
                            <i class="fa-solid fa-crown" style="font-size: 1.8rem; opacity: 0.35; margin-bottom: 0.5rem; display: block; margin-left: auto; margin-right: auto;"></i>
                            No subscriptions found yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $subscriptions->links() }}
    </div>
</div>
@endsection
