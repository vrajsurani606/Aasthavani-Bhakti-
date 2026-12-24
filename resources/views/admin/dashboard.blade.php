@extends('layouts.admin')

@section('title', 'Dashboard — Aasthavani Admin')
@section('header_title', 'Executive Dashboard')

@section('content')
    <!-- Executive Header Bar -->
    <div class="glass-card" style="margin-bottom: 1.35rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.3rem;">
                <span class="status-pill status-active" style="font-size: 0.68rem;">
                    <span class="live-dot" style="width: 5px; height: 5px;"></span> Control Center
                </span>
                <span style="font-size: 0.75rem; color: var(--text-muted);">{{ now()->format('l, d F Y') }}</span>
                @if(($metrics['live_streams_active'] ?? 0) > 0)
                    <span class="status-pill status-danger" style="font-size: 0.68rem;">
                        <i class="fa-solid fa-tower-broadcast"></i> {{ $metrics['live_streams_active'] }} Live Darshan
                    </span>
                @endif
            </div>
            <h2 style="font-family: var(--font-heading); font-size: 1.3rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.02em;">
                Welcome back, {{ Auth::user()->name ?? 'Administrator' }}
            </h2>
            <p style="color: var(--text-sub); font-size: 0.82rem; margin-top: 0.2rem;">
                Real-time overview of devotional streaming, VIP subscriptions, revenue, and platform operations.
            </p>
        </div>

        <div style="display: flex; gap: 0.55rem; align-items: center; flex-wrap: wrap;">
            @if(in_array(Auth::user()?->role, ['super_admin', 'content_manager'], true))
                <a href="{{ route('admin.media') }}" class="btn-gold" style="font-size: 0.8rem; padding: 0.48rem 0.95rem;">
                    <i class="fa-solid fa-photo-film"></i> Media Library
                </a>
                <a href="{{ route('admin.series') }}" class="btn-outline-sm" style="font-size: 0.8rem; padding: 0.48rem 0.9rem;">
                    <i class="fa-solid fa-film"></i> Series
                </a>
                <a href="{{ route('admin.episodes') }}" class="btn-outline-sm" style="font-size: 0.8rem; padding: 0.48rem 0.9rem;">
                    <i class="fa-solid fa-video"></i> Episodes
                </a>
                <a href="{{ route('admin.audio') }}" class="btn-outline-sm" style="font-size: 0.8rem; padding: 0.48rem 0.9rem;">
                    <i class="fa-solid fa-music"></i> Audio
                </a>
            @endif
            @if(in_array(Auth::user()?->role, ['super_admin', 'support'], true))
                <a href="{{ route('admin.support_tickets') }}" class="btn-outline-sm" style="font-size: 0.8rem; padding: 0.48rem 0.9rem; {{ ($metrics['open_tickets'] ?? 0) > 0 ? 'border-color: rgba(239,68,68,0.4); color: #DC2626;' : '' }}">
                    <i class="fa-solid fa-life-ring"></i> Tickets ({{ $metrics['open_tickets'] ?? 0 }})
                </a>
            @endif
        </div>
    </div>

    <!-- 8-Card Operational KPI Grid (Symmetrical 4x2 on Desktop) -->
    <div class="kpi-grid-4">
        <div class="metric-card-pro">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.68rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Total Devotees</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0;">{{ number_format($metrics['total_users']) }}</div>
                    <span class="status-pill status-info" style="font-size: 0.64rem;">Registered Users</span>
                </div>
                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(37,99,235,0.12); color: #2563EB; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
        </div>

        <div class="metric-card-pro">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.68rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Active VIP</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--gold-primary); margin: 0.2rem 0;">{{ number_format($metrics['active_subscribers']) }}</div>
                    <span class="status-pill status-warning" style="font-size: 0.64rem;">Paid Members</span>
                </div>
                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(245,158,11,0.14); color: var(--gold-primary); display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-crown"></i>
                </div>
            </div>
        </div>

        <div class="metric-card-pro">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.68rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Active Trials</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #059669; margin: 0.2rem 0;">{{ number_format($metrics['active_trials']) }}</div>
                    <span class="status-pill status-active" style="font-size: 0.64rem;">Trial Users</span>
                </div>
                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(5,150,105,0.12); color: #059669; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-bolt"></i>
                </div>
            </div>
        </div>

        <div class="metric-card-pro">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.68rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Net Revenue</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0;">₹{{ number_format((float) $metrics['total_revenue'], 0) }}</div>
                    <span class="status-pill status-active" style="font-size: 0.64rem;">Verified Orders</span>
                </div>
                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(16,185,129,0.12); color: #10B981; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
            </div>
        </div>

        <div class="metric-card-pro">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.68rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Audio Tracks</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0;">{{ number_format($metrics['total_audio']) }}</div>
                    <span class="status-pill status-info" style="font-size: 0.64rem;">Bhajans &amp; Mantras</span>
                </div>
                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(59,130,246,0.12); color: #3B82F6; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-music"></i>
                </div>
            </div>
        </div>

        <div class="metric-card-pro">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.68rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Series &amp; Videos</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0;">{{ number_format($metrics['total_episodes']) }}</div>
                    <span class="status-pill status-warning" style="font-size: 0.64rem;">{{ $metrics['total_series'] }} Series</span>
                </div>
                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(124,58,237,0.12); color: #7C3AED; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-video"></i>
                </div>
            </div>
        </div>

        <div class="metric-card-pro">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.68rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">Media Library</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0;">{{ number_format($metrics['total_media'] ?? 0) }}</div>
                    <span class="status-pill status-info" style="font-size: 0.64rem;">Stored Assets</span>
                </div>
                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(245,158,11,0.12); color: var(--gold-primary); display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-photo-film"></i>
                </div>
            </div>
        </div>

        <div class="metric-card-pro">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.68rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700;">App Rating</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-heading); margin: 0.2rem 0;">
                        {{ number_format((float) ($metrics['feedback_avg'] ?? 0), 1) }} <span style="font-size: 0.9rem; color: #F59E0B;">★</span>
                    </div>
                    <span class="status-pill status-active" style="font-size: 0.64rem;">{{ $metrics['feedback_count'] ?? 0 }} Reviews</span>
                </div>
                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(245,158,11,0.12); color: #F59E0B; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-star"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Section -->
    <div class="admin-split-grid" style="margin-bottom: 1.4rem;">
        <!-- Left Chart: 14-Day Revenue & User Growth -->
        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 1rem;">
                <div>
                    <h3 class="section-title-md">
                        <i class="fa-solid fa-chart-line" style="color: var(--gold-primary);"></i>
                        14-Day Growth &amp; Revenue Trend
                    </h3>
                    <p style="font-size: 0.76rem; color: var(--text-muted); margin-top: 0.15rem;">
                        Daily new user registrations vs. verified payment revenue (INR)
                    </p>
                </div>
                <span class="gold-pill">Last 14 Days</span>
            </div>
            <div style="position: relative; height: 280px; width: 100%;">
                <canvas id="growthRevenueChart"></canvas>
            </div>
        </div>

        <!-- Right Chart: Subscription Status Breakdown -->
        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <div>
                    <h3 class="section-title-md">
                        <i class="fa-solid fa-chart-pie" style="color: #2563EB;"></i>
                        Subscription Mix
                    </h3>
                    <p style="font-size: 0.76rem; color: var(--text-muted); margin-top: 0.15rem;">
                        Active VIP, Trial, Cancelled &amp; Expired
                    </p>
                </div>
            </div>
            <div style="position: relative; height: 225px; width: 100%; display: flex; align-items: center; justify-content: center;">
                <canvas id="subscriptionMixChart"></canvas>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.45rem; margin-top: 0.8rem; font-size: 0.75rem;">
                <div style="display: flex; justify-content: space-between; padding: 0.3rem 0.5rem; border-radius: 6px; background: var(--bg-input);">
                    <span style="color: var(--text-sub);">Active VIP</span>
                    <strong style="color: #059669;">{{ $charts['sub_status']['active'] ?? 0 }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.3rem 0.5rem; border-radius: 6px; background: var(--bg-input);">
                    <span style="color: var(--text-sub);">Trial</span>
                    <strong style="color: #D97706;">{{ $charts['sub_status']['trial'] ?? 0 }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.3rem 0.5rem; border-radius: 6px; background: var(--bg-input);">
                    <span style="color: var(--text-sub);">Cancelled</span>
                    <strong style="color: #DC2626;">{{ $charts['sub_status']['cancelled'] ?? 0 }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.3rem 0.5rem; border-radius: 6px; background: var(--bg-input);">
                    <span style="color: var(--text-sub);">Expired</span>
                    <strong style="color: var(--text-muted);">{{ $charts['sub_status']['expired'] ?? 0 }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Second Row: Top Content Performance Chart + Popular Audio/Videos -->
    <div class="dashboard-dual-grid" style="margin-bottom: 1.4rem;">
        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
                <h3 class="section-title-md">
                    <i class="fa-solid fa-chart-column" style="color: #059669;"></i>
                    Top Played Audio Tracks
                </h3>
                <a href="{{ route('admin.audio') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.65rem;">Manage Audio</a>
            </div>
            <div style="position: relative; height: 220px; width: 100%;">
                <canvas id="topAudioChart"></canvas>
            </div>
        </div>

        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
                <h3 class="section-title-md">
                    <i class="fa-solid fa-fire" style="color: #EF4444;"></i>
                    Top Performing Episodes &amp; Bhajans
                </h3>
                <a href="{{ route('admin.episodes') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.65rem;">View Episodes</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th style="text-align: right;">Plays / Views</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($metrics['popular_audio']->take(3) as $track)
                            <tr>
                                <td style="font-weight: 600; color: var(--text-heading);">{{ \Illuminate\Support\Str::limit($track->title, 36) }}</td>
                                <td><span class="status-pill status-active" style="font-size: 0.65rem;">AUDIO</span></td>
                                <td style="text-align: right; font-weight: 700;">{{ number_format((int) $track->plays_count) }}</td>
                            </tr>
                        @endforeach
                        @foreach($metrics['popular_videos']->take(3) as $ep)
                            <tr>
                                <td style="font-weight: 600; color: var(--text-heading);">{{ \Illuminate\Support\Str::limit($ep->title, 36) }}</td>
                                <td><span class="status-pill status-info" style="font-size: 0.65rem;">VIDEO</span></td>
                                <td style="text-align: right; font-weight: 700;">{{ number_format((int) $ep->views_count) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Dual Grid: Recent Users & Recent Subscriptions -->
    <div class="dashboard-dual-grid">
        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
                <h3 class="section-title-md">
                    <i class="fa-solid fa-users" style="color: #2563EB;"></i>
                    Recent Devotees
                </h3>
                <a href="{{ route('admin.users') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.6rem;">View All</a>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($metrics['recent_users'] as $u)
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                                        <div style="width: 30px; height: 30px; border-radius: 50%; background: rgba(245, 158, 11, 0.14); border: 1px solid var(--border-gold); color: var(--gold-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.78rem;">
                                            {{ mb_strtoupper(mb_substr($u->name ?: 'U', 0, 1)) }}
                                        </div>
                                        <div>
                                            <strong style="color: var(--text-heading); font-size: 0.82rem; display: block;">{{ $u->name ?: 'Devotee' }}</strong>
                                            <span style="font-size: 0.72rem; color: var(--text-muted);">{{ $u->phone_country_code }} {{ $u->phone }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-pill {{ $u->is_active ? 'status-active' : 'status-danger' }}">
                                        {{ $u->is_active ? 'Active' : 'Suspended' }}
                                    </span>
                                </td>
                                <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $u->created_at?->diffForHumans() }}</span></td>
                                <td style="text-align: right;">
                                    <a href="{{ route('admin.users.show', $u->id) }}" class="btn-outline-sm" style="font-size: 0.72rem; padding: 0.25rem 0.55rem; white-space: nowrap;">
                                        View &amp; Plan
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align: center; color: var(--text-muted);">No users yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
                <h3 class="section-title-md">
                    <i class="fa-solid fa-crown" style="color: var(--gold-primary);"></i>
                    Recent Subscriptions
                </h3>
                <a href="{{ route('admin.subscriptions') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.6rem;">View All</a>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Expiry</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($metrics['recent_subscriptions'] as $sub)
                            <tr>
                                <td><strong style="color: var(--text-heading); font-size: 0.82rem;">{{ $sub->user->name ?? 'Devotee' }}</strong></td>
                                <td><span class="status-pill status-warning" style="font-size: 0.68rem;">{{ $sub->plan->name ?? 'VIP' }}</span></td>
                                <td>
                                    @php $subSt = $sub->status; @endphp
                                    <span class="status-pill {{ in_array($subSt, ['active', 'trial'], true) ? 'status-active' : ($subSt === 'past_due' ? 'status-warning' : 'status-danger') }}">
                                        {{ ucfirst(str_replace('_', ' ', $subSt)) }}
                                    </span>
                                </td>
                                <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $sub->ends_at ? $sub->ends_at->format('d M Y') : 'N/A' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align: center; color: var(--text-muted);">No subscriptions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Payments + Audit Logs -->
    @if($canSeeFinance && $metrics['recent_transactions']->isNotEmpty())
        <div class="glass-card" style="margin-bottom: 1.4rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
                <h3 class="section-title-md">
                    <i class="fa-solid fa-credit-card" style="color: #059669;"></i>
                    Recent Payment Transactions
                </h3>
                <a href="{{ route('admin.payments') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.6rem;">All Payments</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>User</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($metrics['recent_transactions'] as $tx)
                            <tr>
                                <td style="font-family: monospace; font-size: 0.76rem;">{{ $tx->invoice_number ?: ($tx->gateway_order_id ?: '#' . $tx->id) }}</td>
                                <td>{{ $tx->user->name ?? 'Devotee' }}</td>
                                <td>{{ $tx->plan->name ?? '-' }}</td>
                                <td style="font-weight: 700;">₹{{ number_format((float) $tx->amount, 2) }}</td>
                                <td>
                                    <span class="status-pill {{ $tx->status === 'completed' ? 'status-active' : ($tx->status === 'pending' ? 'status-warning' : 'status-danger') }}">
                                        {{ ucfirst($tx->status) }}
                                    </span>
                                </td>
                                <td style="font-size: 0.74rem; color: var(--text-muted);">{{ $tx->created_at?->format('d M Y, h:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="glass-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem;">
            <h3 class="section-title-md">
                <i class="fa-solid fa-shield-halved" style="color: var(--gold-primary);"></i>
                Recent Admin Activity Logs
            </h3>
            <a href="{{ route('admin.audit_logs') }}" class="btn-outline-sm" style="font-size: 0.74rem; padding: 0.28rem 0.6rem;">View All</a>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Admin</th>
                        <th>IP Address</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($metrics['recent_logs'] as $log)
                        <tr>
                            <td>
                                <code style="font-size: 0.74rem; color: var(--gold-primary); background: rgba(245,158,11,0.1); padding: 0.18rem 0.5rem; border-radius: 5px;">
                                    {{ $log->action }}
                                </code>
                            </td>
                            <td><span style="font-size: 0.82rem; color: var(--text-heading); font-weight: 600;">{{ $log->admin->name ?? 'System' }}</span></td>
                            <td><span style="font-family: monospace; font-size: 0.74rem; color: var(--text-muted);">{{ $log->ip_address }}</span></td>
                            <td><span style="font-size: 0.74rem; color: var(--text-muted);">{{ $log->created_at?->diffForHumans() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align: center; color: var(--text-muted);">No audit logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') return;

        const isDark = document.documentElement.classList.contains('dark');
        const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(15,23,42,0.06)';
        const tickColor = isDark ? '#94A3B8' : '#64748B';

        const labels = @json($charts['labels']);
        const usersSeries = @json($charts['users_series']);
        const revenueSeries = @json($charts['revenue_series']);
        const subStatus = @json($charts['sub_status']);
        const audioLabels = @json($charts['top_audio_labels']);
        const audioPlays = @json($charts['top_audio_plays']);

        const growthEl = document.getElementById('growthRevenueChart');
        if (growthEl) {
            new Chart(growthEl, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            type: 'line',
                            label: 'Revenue (₹)',
                            data: revenueSeries,
                            borderColor: '#D97706',
                            backgroundColor: 'rgba(245, 158, 11, 0.14)',
                            borderWidth: 2.5,
                            tension: 0.35,
                            fill: true,
                            yAxisID: 'yRevenue',
                            pointRadius: 3
                        },
                        {
                            type: 'bar',
                            label: 'New Users',
                            data: usersSeries,
                            backgroundColor: 'rgba(37, 99, 235, 0.72)',
                            borderRadius: 6,
                            barThickness: 14,
                            yAxisID: 'yUsers'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: tickColor, font: { family: 'Inter', size: 12 } } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor, font: { size: 11 } } },
                        yRevenue: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            grid: { color: gridColor },
                            ticks: { color: tickColor, font: { size: 11 } }
                        },
                        yUsers: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grid: { display: false },
                            ticks: { precision: 0, color: tickColor, font: { size: 11 } }
                        }
                    }
                }
            });
        }

        const subEl = document.getElementById('subscriptionMixChart');
        if (subEl) {
            const subVals = [subStatus.active || 0, subStatus.trial || 0, subStatus.cancelled || 0, subStatus.expired || 0];
            const hasAnySub = subVals.some((v) => v > 0);
            new Chart(subEl, {
                type: 'doughnut',
                data: {
                    labels: hasAnySub ? ['Active VIP', 'Trial', 'Cancelled', 'Expired'] : ['No Subscriptions Yet'],
                    datasets: [{
                        data: hasAnySub ? subVals : [1],
                        backgroundColor: hasAnySub ? ['#10B981', '#F59E0B', '#EF4444', '#94A3B8'] : ['#E2E8F0'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }

        const audioEl = document.getElementById('topAudioChart');
        if (audioEl) {
            new Chart(audioEl, {
                type: 'bar',
                data: {
                    labels: audioLabels.length ? audioLabels : ['No Audio Data'],
                    datasets: [{
                        label: 'Plays',
                        data: audioPlays.length ? audioPlays : [0],
                        backgroundColor: 'rgba(16, 185, 129, 0.78)',
                        borderRadius: 6,
                        barThickness: 18
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0, color: tickColor, font: { size: 11 } } },
                        y: { grid: { display: false }, ticks: { color: tickColor, font: { size: 11 } } }
                    }
                }
            });
        }
    });
</script>
@endsection
