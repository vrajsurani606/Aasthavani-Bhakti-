@extends('layouts.admin')

@section('title', ($user->name ?: 'User #' . $user->id) . ' — User Details & Plan')
@section('header_title', 'User Profile & Plan Assignment')

@section('content')
<!-- Top Breadcrumb & Quick Actions Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.85rem; margin-bottom: 1.25rem;">
    <a href="{{ route('admin.users') }}" class="btn-outline-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Users
    </a>

    <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
        @if(auth()->user()?->isSuperAdmin() && $user->role !== 'super_admin' && $user->id !== auth()->id())
            <form action="{{ route('admin.users.toggle', $user->id) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="{{ $user->is_active ? 'btn-danger-sm' : 'btn-success-sm' }}">
                    <i class="fa-solid {{ $user->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                    {{ $user->is_active ? 'Suspend Account' : 'Activate Account' }}
                </button>
            </form>
        @endif
    </div>
</div>

<!-- User Summary Hero Banner -->
<div style="background: var(--banner-bg); border: 1px solid var(--border-gold); border-radius: 16px; padding: 1.35rem 1.5rem; margin-bottom: 1.4rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.2rem; box-shadow: var(--card-shadow);">
    <div style="display: flex; align-items: center; gap: 1.15rem;">
        <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(245, 158, 11, 0.16); border: 2px solid var(--gold-primary); color: var(--gold-primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.55rem; flex-shrink: 0;">
            {{ mb_strtoupper(mb_substr($user->name ?: 'U', 0, 1)) }}
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <h2 style="font-family: var(--font-heading); font-size: 1.35rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.02em;">
                    {{ $user->name ?: 'Devotee #' . $user->id }}
                </h2>
                <span class="status-pill {{ $user->is_active ? 'status-active' : 'status-danger' }}">
                    {{ $user->is_active ? 'Active' : 'Suspended' }}
                </span>
                <span class="status-pill status-info" style="text-transform: uppercase; font-size: 0.68rem;">
                    {{ $user->role }}
                </span>
            </div>
            <div style="display: flex; gap: 1.2rem; flex-wrap: wrap; margin-top: 0.4rem; font-size: 0.84rem; color: var(--text-sub);">
                <span><i class="fa-solid fa-phone" style="color: var(--gold-primary); margin-right: 0.35rem;"></i>{{ $user->phone_country_code ?: '+91' }} {{ $user->phone ?: 'N/A' }}</span>
                <span><i class="fa-solid fa-envelope" style="color: #60A5FA; margin-right: 0.35rem;"></i>{{ $user->email ?: 'No email' }}</span>
                <span><i class="fa-solid fa-calendar-day" style="color: var(--text-muted); margin-right: 0.35rem;"></i>Joined {{ optional($user->created_at)->format('d M Y') }}</span>
            </div>
        </div>
    </div>

    <div style="text-align: right;">
        @if($user->activeSubscription)
            <div class="status-pill status-active" style="font-size: 0.78rem; padding: 0.38rem 0.9rem;">
                <i class="fa-solid fa-crown"></i>
                VIP Active: {{ $user->activeSubscription->plan->name ?? 'Premium' }}
            </div>
            <div style="font-size: 0.75rem; color: var(--text-sub); margin-top: 0.35rem;">
                Valid until <strong>{{ optional($user->activeSubscription->ends_at)->format('d M Y, h:i A') }}</strong>
            </div>
        @else
            <div class="status-pill status-warning" style="font-size: 0.78rem; padding: 0.38rem 0.9rem;">
                <i class="fa-solid fa-user"></i> Free Tier (No Active Plan)
            </div>
        @endif
    </div>
</div>

<!-- Main 2-Column Workspace -->
<div class="admin-split-grid">
    <!-- Left Column: Plan Assignment + Subscriptions + Payments -->
    <div style="display: flex; flex-direction: column; gap: 1.4rem;">

        <!-- Current Subscription Card -->
        <div class="glass-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.8rem; margin-bottom: 1rem;">
                <div>
                    <h3 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: var(--text-heading);">
                        <i class="fa-solid fa-crown" style="color: var(--gold-primary); margin-right: 0.45rem;"></i>
                        Current Subscription Status
                    </h3>
                    <p style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">
                        Live entitlement status checked by audio/video streaming APIs.
                    </p>
                </div>

                @if($user->activeSubscription && in_array(auth()->user()?->role, ['super_admin', 'finance'], true))
                    <form action="{{ route('admin.users.revoke_plan', $user->id) }}" method="POST" onsubmit="return confirm('Revoke active subscription for this user immediately?');">
                        @csrf
                        <button type="submit" class="btn-danger-sm">
                            <i class="fa-solid fa-ban"></i> Revoke Active Plan
                        </button>
                    </form>
                @endif
            </div>

            @if($user->activeSubscription)
                @php
                    $sub = $user->activeSubscription;
                    $daysLeft = $sub->ends_at ? max(0, (int) now()->diffInDays($sub->ends_at, false)) : 0;
                @endphp
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.9rem; background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1rem;">
                    <div>
                        <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Plan Name</span>
                        <div style="font-size: 0.95rem; font-weight: 800; color: var(--gold-primary); margin-top: 0.2rem;">{{ $sub->plan->name ?? 'VIP' }}</div>
                    </div>
                    <div>
                        <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Status</span>
                        <div style="margin-top: 0.25rem;">
                            <span class="status-pill {{ $sub->status === 'active' ? 'status-active' : 'status-warning' }}" style="text-transform: uppercase; font-size: 0.7rem;">
                                {{ $sub->status }}
                            </span>
                        </div>
                    </div>
                    <div>
                        <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Started On</span>
                        <div style="font-size: 0.86rem; font-weight: 600; color: var(--text-heading); margin-top: 0.2rem;">{{ optional($sub->starts_at)->format('d M Y') ?: '-' }}</div>
                    </div>
                    <div>
                        <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Expires On</span>
                        <div style="font-size: 0.86rem; font-weight: 600; color: var(--text-heading); margin-top: 0.2rem;">
                            {{ optional($sub->ends_at)->format('d M Y') ?: '-' }}
                            <span style="font-size: 0.72rem; color: #34D399;">({{ $daysLeft }}d left)</span>
                        </div>
                    </div>
                    <div>
                        <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Auto-Renew</span>
                        <div style="font-size: 0.86rem; font-weight: 600; color: var(--text-heading); margin-top: 0.2rem;">{{ $sub->auto_renew ? 'Enabled' : 'Off (Manual / Cancelled)' }}</div>
                    </div>
                </div>
            @else
                <div style="padding: 1.2rem; border-radius: 12px; border: 1px dashed var(--border-subtle); text-align: center; color: var(--text-muted); font-size: 0.85rem;">
                    This user does not have an active VIP or trial subscription. Use the form below to assign a plan.
                </div>
            @endif
        </div>

        <!-- Assign / Change Plan Form (Super Admin & Finance) -->
        @if(in_array(auth()->user()?->role, ['super_admin', 'finance'], true))
            <div class="glass-card" style="border-color: var(--border-gold);">
                <div style="margin-bottom: 1.1rem;">
                    <h3 style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: var(--text-heading);">
                        <i class="fa-solid fa-gem" style="color: var(--gold-primary); margin-right: 0.45rem;"></i>
                        Assign / Change Subscription Plan
                    </h3>
                    <p style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">
                        Instantly activates VIP access for this user. Any previous active subscription will be safely closed.
                    </p>
                </div>

                <form action="{{ route('admin.users.assign_plan', $user->id) }}" method="POST">
                    @csrf
                    <div class="admin-form-row">
                        <div class="admin-form-group" style="margin-bottom: 0;">
                            <label for="assignPlanSelect" class="admin-label">Select Plan *</label>
                            <select id="assignPlanSelect" name="plan_id" class="admin-control" required onchange="syncPlanDuration()">
                                @foreach($plans as $plan)
                                    <option
                                        value="{{ $plan->id }}"
                                        data-duration="{{ (int) ($plan->duration_days ?: 30) }}"
                                        data-trial="{{ (int) ($plan->trial_days ?: 1) }}"
                                        {{ old('plan_id') == $plan->id ? 'selected' : '' }}
                                    >
                                        {{ $plan->name }} — ₹{{ number_format((float) $plan->price, 0) }} ({{ $plan->duration_days }} days){{ !$plan->is_active ? ' [Inactive]' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="admin-form-group" style="margin-bottom: 0;">
                            <label for="assignStatusSelect" class="admin-label">Membership Type *</label>
                            <select id="assignStatusSelect" name="status" class="admin-control" required onchange="syncPlanDuration()">
                                <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active (Full VIP)</option>
                                <option value="trial" {{ old('status') === 'trial' ? 'selected' : '' }}>Trial Access</option>
                            </select>
                        </div>
                    </div>

                    <div class="admin-form-row">
                        <div class="admin-form-group" style="margin-bottom: 0;">
                            <label for="assignDurationDays" class="admin-label">Validity Duration (Days)</label>
                            <input
                                type="number"
                                id="assignDurationDays"
                                name="duration_days"
                                class="admin-control"
                                min="1"
                                max="3650"
                                value="{{ old('duration_days', (int) ($plans->first()?->duration_days ?: 90)) }}"
                                placeholder="e.g. 90"
                            >
                            <span style="font-size: 0.72rem; color: var(--text-muted);">Auto-fills from selected plan; override for custom validity.</span>
                        </div>

                        <div class="admin-form-group" style="margin-bottom: 0;">
                            <label for="assignNotes" class="admin-label">Admin Note (Audit Log)</label>
                            <input
                                type="text"
                                id="assignNotes"
                                name="notes"
                                class="admin-control"
                                maxlength="500"
                                value="{{ old('notes') }}"
                                placeholder="e.g. Complimentary VIP / Cash / Support resolution"
                            >
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 0.5rem;">
                        <button type="submit" class="btn-gold">
                            <i class="fa-solid fa-check-circle"></i> Assign Plan Now
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Subscription History -->
        <div class="glass-card">
            <h3 style="font-family: var(--font-heading); font-size: 1rem; font-weight: 800; color: var(--text-heading); margin-bottom: 0.9rem;">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--gold-primary); margin-right: 0.45rem;"></i>
                Subscription History ({{ $user->subscriptions->count() }})
            </h3>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Starts</th>
                            <th>Ends</th>
                            <th>Source / Ref</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($user->subscriptions as $sub)
                            <tr>
                                <td style="font-family: monospace; color: var(--text-muted);">#{{ $sub->id }}</td>
                                <td style="font-weight: 700; color: var(--text-heading);">{{ $sub->plan->name ?? 'Plan #' . $sub->plan_id }}</td>
                                <td>
                                    <span class="status-pill {{ $sub->status === 'active' ? 'status-active' : ($sub->status === 'trial' ? 'status-warning' : 'status-danger') }}" style="text-transform: uppercase; font-size: 0.68rem;">
                                        {{ $sub->status }}
                                    </span>
                                </td>
                                <td>{{ optional($sub->starts_at)->format('d M Y') ?: '-' }}</td>
                                <td>{{ optional($sub->ends_at)->format('d M Y') ?: '-' }}</td>
                                <td style="font-family: monospace; font-size: 0.74rem; color: var(--text-sub);">
                                    {{ $sub->gateway_subscription_id ?: 'Local / Direct' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No subscription history yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Payment Transactions -->
        <div class="glass-card">
            <h3 style="font-family: var(--font-heading); font-size: 1rem; font-weight: 800; color: var(--text-heading); margin-bottom: 0.9rem;">
                <i class="fa-solid fa-receipt" style="color: var(--gold-primary); margin-right: 0.45rem;"></i>
                Recent Payments ({{ $user->paymentTransactions->count() }})
            </h3>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order / Invoice</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Gateway</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($user->paymentTransactions as $tx)
                            <tr>
                                <td style="font-family: monospace; font-size: 0.75rem;">
                                    {{ $tx->invoice_number ?: $tx->gateway_order_id ?: '#' . $tx->id }}
                                </td>
                                <td>{{ $tx->plan->name ?? '-' }}</td>
                                <td style="font-weight: 700;">₹{{ number_format((float) $tx->amount, 2) }}</td>
                                <td style="text-transform: uppercase; font-size: 0.74rem;">{{ $tx->gateway ?: '-' }}</td>
                                <td>
                                    <span class="status-pill {{ $tx->status === 'completed' ? 'status-active' : ($tx->status === 'pending' ? 'status-warning' : 'status-danger') }}" style="text-transform: uppercase; font-size: 0.68rem;">
                                        {{ $tx->status }}
                                    </span>
                                </td>
                                <td style="font-size: 0.76rem; color: var(--text-sub);">{{ optional($tx->created_at)->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No payment transactions recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Profile Details, Devices, Audit Trail -->
    <div style="display: flex; flex-direction: column; gap: 1.4rem;">
        <!-- Account Details -->
        <div class="glass-card">
            <h3 style="font-family: var(--font-heading); font-size: 1rem; font-weight: 800; color: var(--text-heading); margin-bottom: 0.9rem;">
                <i class="fa-solid fa-id-card" style="color: var(--gold-primary); margin-right: 0.45rem;"></i>
                Account Details
            </h3>
            <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.84rem;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.55rem;">
                    <span style="color: var(--text-muted);">User ID</span>
                    <strong style="font-family: monospace;">#{{ $user->id }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.55rem;">
                    <span style="color: var(--text-muted);">Phone</span>
                    <strong>{{ $user->phone_country_code ?: '+91' }} {{ $user->phone ?: 'N/A' }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.55rem;">
                    <span style="color: var(--text-muted);">Email</span>
                    <strong>{{ $user->email ?: '—' }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.55rem;">
                    <span style="color: var(--text-muted);">Country / Lang</span>
                    <strong style="text-transform: uppercase;">{{ $user->country ?: 'IN' }} / {{ $user->language_preference ?: 'en' }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.55rem;">
                    <span style="color: var(--text-muted);">Gender</span>
                    <strong style="text-transform: capitalize;">{{ $user->gender ?: '—' }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted);">Registered</span>
                    <strong>{{ optional($user->created_at)->format('d M Y, h:i A') }}</strong>
                </div>
            </div>
        </div>

        <!-- Registered Devices -->
        <div class="glass-card">
            <h3 style="font-family: var(--font-heading); font-size: 1rem; font-weight: 800; color: var(--text-heading); margin-bottom: 0.9rem;">
                <i class="fa-solid fa-mobile-screen-button" style="color: var(--gold-primary); margin-right: 0.45rem;"></i>
                Registered Devices ({{ $user->devices->count() }})
            </h3>
            @forelse($user->devices as $device)
                <div style="padding: 0.7rem 0.85rem; border-radius: 10px; background: var(--bg-input); border: 1px solid var(--border-subtle); margin-bottom: 0.6rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <strong style="font-size: 0.84rem; color: var(--text-heading);">{{ $device->device_name ?: 'Unknown Device' }}</strong>
                        <span class="status-pill status-info" style="font-size: 0.65rem; text-transform: uppercase;">{{ $device->device_type ?: 'app' }}</span>
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.3rem; font-family: monospace;">
                        ID: {{ \Illuminate\Support\Str::limit($device->device_id, 22) }} · IP: {{ $device->ip_address ?: '-' }}
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-sub); margin-top: 0.15rem;">
                        Last active: {{ optional($device->last_active_at)->diffForHumans() ?: 'Never' }}
                    </div>
                </div>
            @empty
                <div style="color: var(--text-muted); font-size: 0.82rem;">No registered devices.</div>
            @endforelse
        </div>

        <!-- Recent Admin Actions -->
        <div class="glass-card">
            <h3 style="font-family: var(--font-heading); font-size: 1rem; font-weight: 800; color: var(--text-heading); margin-bottom: 0.9rem;">
                <i class="fa-solid fa-shield-halved" style="color: var(--gold-primary); margin-right: 0.45rem;"></i>
                Admin Activity Log
            </h3>
            @forelse($auditLogs as $log)
                <div style="padding: 0.6rem 0; border-bottom: 1px solid var(--border-subtle); font-size: 0.78rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <strong style="color: var(--text-heading);">{{ $log->action }}</strong>
                        <span style="color: var(--text-muted);">{{ optional($log->created_at)->diffForHumans() }}</span>
                    </div>
                    <div style="color: var(--text-sub); margin-top: 0.15rem;">
                        By {{ $log->admin->name ?? 'System' }}
                    </div>
                </div>
            @empty
                <div style="color: var(--text-muted); font-size: 0.82rem;">No admin actions recorded for this user.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function syncPlanDuration() {
        const planSelect = document.getElementById('assignPlanSelect');
        const statusSelect = document.getElementById('assignStatusSelect');
        const durationInput = document.getElementById('assignDurationDays');
        if (!planSelect || !statusSelect || !durationInput) return;

        const selected = planSelect.options[planSelect.selectedIndex];
        if (!selected) return;

        const isTrial = statusSelect.value === 'trial';
        const days = isTrial ? (selected.dataset.trial || 1) : (selected.dataset.duration || 30);
        durationInput.value = days;
    }
</script>
@endsection
