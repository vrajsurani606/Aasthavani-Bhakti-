@extends('layouts.admin')

@section('title', 'Users & Members — Aasthavani Admin')
@section('header_title', 'Users & Members')

@section('content')
<!-- Compact KPI Row -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.4rem;">
    <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #3B82F6, #60A5FA);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Total Users</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: var(--text-heading); margin-top: 0.2rem;">{{ number_format($userStats['total'] ?? $users->total()) }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(59, 130, 246, 0.14); color: #60A5FA; display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
    </div>

    <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #F59E0B, var(--gold-primary));">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Active VIP</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: var(--gold-primary); margin-top: 0.2rem;">{{ number_format($userStats['vip'] ?? 0) }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(245, 158, 11, 0.14); color: var(--gold-primary); display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-crown"></i>
            </div>
        </div>
    </div>

    <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #EF4444, #F87171);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Suspended</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #F87171; margin-top: 0.2rem;">{{ number_format($userStats['suspended'] ?? 0) }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(239, 68, 68, 0.14); color: #F87171; display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-user-slash"></i>
            </div>
        </div>
    </div>

    <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #10B981, #34D399);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Admin &amp; Staff</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #34D399; margin-top: 0.2rem;">{{ number_format($userStats['staff'] ?? 0) }}</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(16, 185, 129, 0.14); color: #34D399; display: flex; align-items: center; justify-content: center;">
                <i class="fa-solid fa-user-shield"></i>
            </div>
        </div>
    </div>
</div>

<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 style="font-family: var(--font-heading); font-size: 1.2rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                    Registered Devotees &amp; Members
                </h3>
                <span class="gold-pill">{{ $users->total() }}</span>
            </div>
            <p style="color: var(--text-muted); font-size: 0.8rem; margin-top: 0.25rem;">
                Click any user or "View &amp; Plan" to inspect details, devices, payments, or assign a VIP plan.
            </p>
        </div>

        <form action="{{ route('admin.users') }}" method="GET" style="display: flex; gap: 0.55rem; align-items: center; flex-wrap: wrap;">
            <div class="table-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" class="admin-control" style="padding-left: 2.3rem; width: 220px;" value="{{ request('search') }}" placeholder="Name, phone, email...">
            </div>

            <select name="plan" class="admin-control" style="width: auto; min-width: 120px;">
                <option value="">All Plans</option>
                <option value="vip" {{ request('plan') === 'vip' ? 'selected' : '' }}>VIP Only</option>
                <option value="free" {{ request('plan') === 'free' ? 'selected' : '' }}>Free Only</option>
            </select>

            <select name="status" class="admin-control" style="width: auto; min-width: 125px;">
                <option value="">All Status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>

            <button type="submit" class="btn-gold" style="font-size: 0.8rem; padding: 0.55rem 1rem;">
                <i class="fa-solid fa-filter"></i> Filter
            </button>

            @if(request()->hasAny(['search', 'plan', 'status', 'role']))
                <a href="{{ route('admin.users') }}" class="btn-outline-sm" style="padding: 0.55rem 0.85rem;">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 65px;">ID</th>
                    <th>Devotee / User</th>
                    <th>Role</th>
                    <th>Region</th>
                    <th>Active Plan</th>
                    <th>Status</th>
                    <th style="width: 195px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td><span style="font-family: monospace; color: var(--text-muted);">#{{ $user->id }}</span></td>
                        <td>
                            <a href="{{ route('admin.users.show', $user->id) }}" style="display: flex; align-items: center; gap: 0.75rem; text-decoration: none;">
                                <div style="width: 38px; height: 38px; border-radius: 50%; background: rgba(245, 158, 11, 0.14); border: 1.5px solid var(--border-gold); color: var(--gold-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.88rem; flex-shrink: 0;">
                                    {{ mb_strtoupper(mb_substr($user->name ?: 'U', 0, 1)) }}
                                </div>
                                <div>
                                    <strong style="color: var(--text-heading); font-size: 0.9rem; display: block;">
                                        {{ $user->name ?: 'Devotee' }}
                                    </strong>
                                    <span style="font-size: 0.76rem; color: var(--text-sub); font-family: var(--font-ui);">
                                        {{ $user->phone_country_code ?: '+91' }} {{ $user->phone ?: '—' }}
                                    </span>
                                    @if($user->email)
                                        <span style="font-size: 0.72rem; color: #60A5FA; display: block;">{{ $user->email }}</span>
                                    @endif
                                </div>
                            </a>
                        </td>
                        <td>
                            <span class="status-pill {{ $user->isStaff() ? 'status-info' : 'status-warning' }}" style="font-size: 0.68rem; text-transform: uppercase;">
                                {{ $user->role }}
                            </span>
                        </td>
                        <td>
                            <div style="font-size: 0.82rem; color: var(--text-heading); font-weight: 600;">{{ $user->country ?: 'IN' }}</div>
                            <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase;">{{ $user->language_preference ?: 'en' }}</span>
                        </td>
                        <td>
                            @if($user->activeSubscription)
                                <span class="status-pill status-active" style="font-size: 0.72rem;">
                                    <i class="fa-solid fa-crown" style="font-size: 0.65rem;"></i>
                                    {{ $user->activeSubscription->plan->name ?? 'VIP' }}
                                </span>
                                <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 0.2rem;">
                                    Expires {{ optional($user->activeSubscription->ends_at)->format('d M Y') ?: 'N/A' }}
                                </div>
                            @else
                                <span style="color: var(--text-muted); font-size: 0.78rem;">Free Tier</span>
                            @endif
                        </td>
                        <td>
                            @if($user->is_active)
                                <span class="status-pill status-active">Active</span>
                            @else
                                <span class="status-pill status-danger">Suspended</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: flex-end;">
                                <a href="{{ route('admin.users.show', $user->id) }}" class="btn-outline-sm" style="padding: 0.36rem 0.75rem; font-size: 0.75rem; border-color: var(--border-gold); color: var(--gold-primary); white-space: nowrap;" title="View User & Assign Plan">
                                    <i class="fa-solid fa-eye"></i> View &amp; Plan
                                </a>

                                @if(auth()->user()?->isSuperAdmin() && $user->role !== 'super_admin' && $user->id !== auth()->id())
                                    <form action="{{ route('admin.users.toggle', $user->id) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="action-btn {{ $user->is_active ? 'action-btn-delete' : 'action-btn-play' }}" title="{{ $user->is_active ? 'Suspend User' : 'Activate User' }}">
                                            <i class="fa-solid {{ $user->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                            <i class="fa-solid fa-users-slash" style="font-size: 1.8rem; margin-bottom: 0.6rem; display: block; opacity: 0.5;"></i>
                            No matching users found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $users->links() }}
    </div>
</div>
@endsection
