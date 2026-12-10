@extends('layouts.admin')

@section('title', __('Dashboard') . ' — ' . __('Bhakti Stream'))
@section('header_title', __('Dashboard'))

@section('content')

    <!-- Welcome Executive Header Banner - Compact Enterprise Styling -->
    <div style="background: var(--banner-bg); border: 1px solid var(--border-gold); border-radius: 14px; padding: 1rem 1.4rem; margin-bottom: 1.3rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.9rem; box-shadow: var(--card-shadow);">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.2rem;">
                <span class="status-pill status-active" style="font-size: 0.65rem;">
                    <span class="live-dot" style="width: 5px; height: 5px;"></span> {{ __('Live Control Center') }}
                </span>
                <span style="font-size: 0.72rem; color: var(--text-muted);">{{ now()->format('l, d F Y') }}</span>
            </div>
            <h2 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                {{ __('Welcome') }}, {{ Auth::user()->name ?? 'Swami Mahant' }}
            </h2>
            <p style="color: var(--text-sub); font-size: 0.8rem; margin-top: 0.15rem;">
                {{ __('Dashboard Subtitle') }}
            </p>
        </div>

        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <a href="{{ route('admin.series') }}" class="btn-gold" style="font-size: 0.78rem; padding: 0.42rem 0.9rem;">
                <i class="fa-solid fa-circle-plus"></i> {{ __('Add New Series') }}
            </a>
            <a href="{{ route('admin.episodes') }}" class="btn-outline-sm" style="font-size: 0.78rem; padding: 0.42rem 0.9rem;">
                <i class="fa-solid fa-video"></i> {{ __('Add New Episode') }}
            </a>
            <a href="{{ route('admin.audio') }}" class="btn-outline-sm" style="font-size: 0.78rem; padding: 0.42rem 0.9rem;">
                <i class="fa-solid fa-music"></i> {{ __('Add New Audio') }}
            </a>
        </div>
    </div>

    <!-- 6 Compact Executive KPI Metrics Cards -->
    <div class="kpi-grid">
        <!-- Card 1: Users -->
        <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #3B82F6, #60A5FA);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.4px;">{{ __('Total Devotees') }}</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0; font-family: var(--font-heading); letter-spacing: -0.02em;">
                        {{ number_format($metrics['total_users']) }}
                    </div>
                    <div class="status-pill status-info" style="font-size: 0.65rem; padding: 0.1rem 0.45rem;">
                        <i class="fa-solid fa-shield-halved"></i> Verified
                    </div>
                </div>
                <div style="width: 32px; height: 32px; border-radius: 9px; background: rgba(59, 130, 246, 0.12); border: 1px solid rgba(59, 130, 246, 0.25); color: #3B82F6; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-users" style="font-size: 0.95rem;"></i>
                </div>
            </div>
        </div>

        <!-- Card 2: Active Subscribers -->
        <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #F59E0B, #FDE68A);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.4px;">{{ __('Active VIP Members') }}</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: var(--gold-primary); margin: 0.2rem 0; font-family: var(--font-heading); letter-spacing: -0.02em;">
                        {{ number_format($metrics['active_subscribers']) }}
                    </div>
                    <div class="status-pill status-warning" style="font-size: 0.65rem; padding: 0.1rem 0.45rem;">
                        <i class="fa-solid fa-crown"></i> VIP
                    </div>
                </div>
                <div style="width: 32px; height: 32px; border-radius: 9px; background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.25); color: var(--gold-primary); display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-crown" style="font-size: 0.95rem;"></i>
                </div>
            </div>
        </div>

        <!-- Card 3: Free Trials -->
        <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #10B981, #34D399);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.4px;">{{ __('Active Free Trials') }}</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: #10B981; margin: 0.2rem 0; font-family: var(--font-heading); letter-spacing: -0.02em;">
                        {{ number_format($metrics['active_trials']) }}
                    </div>
                    <div class="status-pill status-active" style="font-size: 0.65rem; padding: 0.1rem 0.45rem;">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> 7 Days Trial
                    </div>
                </div>
                <div style="width: 32px; height: 32px; border-radius: 9px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.25); color: #10B981; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-wand-magic-sparkles" style="font-size: 0.95rem;"></i>
                </div>
            </div>
        </div>

        <!-- Card 4: Episodes -->
        <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #8B5CF6, #C4B5FD);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.4px;">{{ __('Video Episodes') }}</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0; font-family: var(--font-heading); letter-spacing: -0.02em;">
                        {{ number_format($metrics['total_episodes']) }}
                    </div>
                    <div style="font-size: 0.72rem; color: #8B5CF6; font-weight: 600;">
                        {{ $metrics['total_series'] }} {{ __('Series') }}
                    </div>
                </div>
                <div style="width: 32px; height: 32px; border-radius: 9px; background: rgba(139, 92, 246, 0.12); border: 1px solid rgba(139, 92, 246, 0.25); color: #8B5CF6; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-film" style="font-size: 0.95rem;"></i>
                </div>
            </div>
        </div>

        <!-- Card 5: Audio -->
        <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #EC4899, #F472B6);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.4px;">{{ __('Audio Tracks') }}</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0; font-family: var(--font-heading); letter-spacing: -0.02em;">
                        {{ number_format($metrics['total_audio']) }}
                    </div>
                    <div style="font-size: 0.72rem; color: #EC4899; font-weight: 600;">
                        {{ __('Audio') }}
                    </div>
                </div>
                <div style="width: 32px; height: 32px; border-radius: 9px; background: rgba(236, 72, 153, 0.12); border: 1px solid rgba(236, 72, 153, 0.25); color: #EC4899; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-music" style="font-size: 0.95rem;"></i>
                </div>
            </div>
        </div>

        <!-- Card 6: Revenue -->
        <div class="metric-card-pro" style="--accent-gradient: linear-gradient(90deg, #10B981, #6EE7B7);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.7rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.4px;">{{ __('Payments') }}</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: #10B981; margin: 0.2rem 0; font-family: var(--font-heading); letter-spacing: -0.02em;">
                        ₹{{ number_format($metrics['total_revenue'], 2) }}
                    </div>
                    <div class="status-pill status-active" style="font-size: 0.65rem; padding: 0.1rem 0.45rem;">
                        <i class="fa-solid fa-credit-card"></i> Live
                    </div>
                </div>
                <div style="width: 32px; height: 32px; border-radius: 9px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.25); color: #10B981; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-chart-line" style="font-size: 0.95rem;"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Dual Activity Panels - Compact Enterprise Table View -->
    <div class="dashboard-dual-grid">
        <!-- Left: Recent Users -->
        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-user-check" style="color: var(--gold-primary); font-size: 0.95rem;"></i>
                    <h3 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.01em;">
                        {{ __('Users') }}
                    </h3>
                </div>
                <a href="{{ route('admin.users') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.6rem;">{{ __('View') }}</a>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('Users') }}</th>
                            <th>{{ __('Language') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($metrics['recent_users'] as $u)
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                                        <div style="width: 28px; height: 28px; border-radius: 50%; background: rgba(245, 158, 11, 0.12); border: 1px solid var(--border-gold); color: var(--gold-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.78rem;">
                                            {{ mb_substr($u->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <strong style="color: var(--text-heading); font-size: 0.82rem; display: block;">{{ $u->name }}</strong>
                                            <span style="font-size: 0.7rem; color: var(--text-muted);">{{ $u->phone_country_code }} {{ $u->phone }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-pill status-info" style="font-size: 0.65rem; text-transform: uppercase;">
                                        {{ $u->language_preference }}
                                    </span>
                                </td>
                                <td>
                                    @if($u->is_active)
                                        <span class="status-pill status-active">{{ __('Active') }}</span>
                                    @else
                                        <span class="status-pill status-danger">{{ __('Suspended') }}</span>
                                    @endif
                                </td>
                                <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $u->created_at->diffForHumans() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align: center; color: var(--text-muted);">-</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Recent Subscriptions -->
        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-crown" style="color: var(--gold-primary); font-size: 0.95rem;"></i>
                    <h3 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.01em;">
                        {{ __('Subscriptions') }}
                    </h3>
                </div>
                <a href="{{ route('admin.subscriptions') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.6rem;">{{ __('View') }}</a>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('Users') }}</th>
                            <th>{{ __('Plans') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>Expiry</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($metrics['recent_subscriptions'] as $sub)
                            <tr>
                                <td>
                                    <strong style="color: var(--text-heading); font-size: 0.82rem;">{{ $sub->user->name ?? 'Devotee' }}</strong>
                                </td>
                                <td>
                                    <span class="status-pill status-warning" style="font-size: 0.68rem;">
                                        {{ $sub->plan->name ?? 'VIP Tier' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="status-pill status-active">{{ __('Active') }}</span>
                                </td>
                                <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $sub->ends_at ? $sub->ends_at->format('d M Y') : 'Life' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align: center; color: var(--text-muted);">-</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Live System Stream Audit Health -->
    <div class="glass-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-shield-halved" style="color: var(--gold-primary); font-size: 0.95rem;"></i>
                <h3 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.01em;">
                    {{ __('Audit Logs') }}
                </h3>
            </div>
            <a href="{{ route('admin.audit_logs') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.6rem;">{{ __('View') }}</a>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>User</th>
                        <th>IP Address</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($metrics['recent_logs'] as $log)
                        <tr>
                            <td>
                                <code style="font-size: 0.72rem; color: var(--gold-primary); background: rgba(245,158,11,0.08); padding: 0.15rem 0.45rem; border-radius: 4px;">
                                    {{ $log->action }}
                                </code>
                            </td>
                            <td><span style="font-size: 0.8rem; color: var(--text-heading);">{{ $log->user->name ?? 'Guest/System' }}</span></td>
                            <td><span style="font-family: monospace; font-size: 0.72rem; color: var(--text-muted);">{{ $log->ip_address }}</span></td>
                            <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $log->created_at->diffForHumans() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align: center; color: var(--text-muted);">-</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
