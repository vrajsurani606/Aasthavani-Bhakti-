@extends('layouts.admin')

@section('title', __('Plans') . ' — ' . 'Aasthavani Admin')
@section('header_title', __('Plans'))

@section('content')
<div class="glass-card">
    <!-- Top Toolbar -->
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                    {{ __('Plans') }}
                </h3>
                <span class="gold-pill">{{ count($plans) }}</span>
            </div>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                {{ __('Dashboard Subtitle') }}
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
            <button type="button" onclick="openModal('addPlanModal')" class="btn-gold" style="padding: 0.55rem 1.15rem; font-size: 0.84rem;">
                <i class="fa-solid fa-circle-plus"></i>
                {{ __('Add New Plan') }}
            </button>
        </div>
    </div>

    <!-- Full-Width Data Table -->
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Price') }}</th>
                    <th>{{ __('Duration') }}</th>
                    <th>Trial Offer</th>
                    <th>{{ __('Screens') }}</th>
                    <th>{{ __('Users') }}</th>
                    <th style="width: 140px; text-align: center;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($plans as $p)
                    <tr>
                        <td>
                            <strong style="color: var(--text-heading); font-size: 0.9rem; display: block;">
                                {{ $p->name }}
                            </strong>
                            @if($p->badge)
                                <span class="status-pill status-warning" style="font-size: 0.65rem; margin-top: 3px;">
                                    {{ $p->badge }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <strong style="color: {{ $p->price == 0 ? '#34D399' : '#F59E0B' }}; font-size: 1.05rem; font-family: var(--font-heading); letter-spacing: -0.02em;">
                                {{ $p->price == 0 ? __('Free') : '₹' . number_format($p->price) }}
                            </strong>
                        </td>
                        <td>
                            <span style="font-size: 0.82rem; color: var(--text-sub);">
                                {{ $p->duration_days }} days
                            </span>
                        </td>
                        <td>
                            @if($p->trial_duration_days)
                                <span class="status-pill status-active" style="font-size: 0.68rem;">
                                    ₹{{ number_format($p->trial_price ?? 3) }} / {{ $p->trial_duration_days }}d
                                </span>
                            @else
                                <span style="color: var(--text-muted); font-size: 0.78rem;">-</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-size: 0.82rem; color: var(--text-heading); font-weight: 600;">
                                {{ $p->max_devices }}
                            </span>
                        </td>
                        <td>
                            <strong style="color: var(--text-heading); font-family: var(--font-ui); font-size: 0.95rem;">
                                {{ $p->subscriptions_count }}
                            </strong>
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: center;">
                                <!-- View Plan Modal Trigger -->
                                <button type="button" class="action-btn action-btn-view" title="{{ __('View') }}" onclick='viewPlanModal({!! json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                <!-- Edit Plan Modal Trigger -->
                                <button type="button" class="action-btn action-btn-edit" title="{{ __('Edit') }}" onclick='editPlanModal({!! json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!})'>
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                <!-- Delete Form -->
                                <form action="{{ route('admin.plans.delete', $p->id) }}" method="POST" onsubmit="return confirm('{{ __('Delete Confirm') }}');" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn action-btn-delete" title="{{ __('Delete') }}">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                            -
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- 1. ADD PLAN MODAL -->
<div class="admin-modal-backdrop" id="addPlanModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-circle-plus" style="color: var(--gold-primary);"></i>
                {{ __('Add New Plan') }}
            </h4>
            <button type="button" onclick="closeModal('addPlanModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form action="{{ route('admin.plans.store') }}" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="name" required placeholder="{{ __('Title') }}" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Price') }} (₹) *</label>
                        <input type="number" step="0.01" name="price" required placeholder="0.00" style="width: 100%;">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Duration') }} (Days) *</label>
                        <input type="number" name="duration_days" value="90" required style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Trial Days</label>
                        <input type="number" name="trial_duration_days" value="1" style="width: 100%;">
                    </div>
                </div>
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Trial Price (₹)</label>
                        <input type="number" step="0.01" name="trial_price" value="3.00" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Billing Interval</label>
                        <select name="billing_interval" style="width: 100%;">
                            <option value="quarterly" selected>Quarterly (3 Months / 90d)</option>
                            <option value="monthly">Monthly (30d)</option>
                            <option value="yearly">Yearly (365d)</option>
                            <option value="trial">Trial Only</option>
                        </select>
                    </div>
                </div>
                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Razorpay Plan ID (Optional)</label>
                    <input type="text" name="razorpay_plan_id" placeholder="plan_..." style="width: 100%; font-family: monospace;">
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Screens') }}</label>
                        <input type="number" name="max_devices" value="1" min="1" max="10" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Badge</label>
                        <input type="text" name="badge" placeholder="VIP / Popular" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" placeholder="{{ __('Description') }}" style="width: 100%;"></textarea>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('addPlanModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT PLAN MODAL -->
<div class="admin-modal-backdrop" id="editPlanModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-pen-to-square" style="color: var(--gold-primary);"></i>
                {{ __('Edit') }} {{ __('Plans') }}
            </h4>
            <button type="button" onclick="closeModal('editPlanModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <form id="editPlanForm" method="POST">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Title') }} *</label>
                        <input type="text" name="name" id="editPlanName" required style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Price') }} (₹) *</label>
                        <input type="number" step="0.01" name="price" id="editPlanPrice" required style="width: 100%;">
                    </div>
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Duration') }} (Days) *</label>
                        <input type="number" name="duration_days" id="editPlanDuration" required style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Trial Days</label>
                        <input type="number" name="trial_duration_days" id="editPlanTrial" style="width: 100%;">
                    </div>
                </div>
                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Trial Price (₹)</label>
                        <input type="number" step="0.01" name="trial_price" id="editPlanTrialPrice" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Billing Interval</label>
                        <select name="billing_interval" id="editPlanInterval" style="width: 100%;">
                            <option value="quarterly">Quarterly (3 Months / 90d)</option>
                            <option value="monthly">Monthly (30d)</option>
                            <option value="yearly">Yearly (365d)</option>
                            <option value="trial">Trial Only</option>
                        </select>
                    </div>
                </div>
                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Razorpay Plan ID (Optional)</label>
                    <input type="text" name="razorpay_plan_id" id="editPlanRazorpayId" placeholder="plan_..." style="width: 100%; font-family: monospace;">
                </div>

                <div class="admin-form-row">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Screens') }}</label>
                        <input type="number" name="max_devices" id="editPlanDevices" style="width: 100%;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">Badge</label>
                        <input type="text" name="badge" id="editPlanBadge" style="width: 100%;">
                    </div>
                </div>

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-size: 0.8rem; color: var(--text-sub); margin-bottom: 0.35rem; font-weight: 600;">{{ __('Description') }}</label>
                    <textarea name="description" id="editPlanDescription" rows="3" style="width: 100%;"></textarea>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeModal('editPlanModal')" class="btn-outline-sm">{{ __('Close') }}</button>
                <button type="submit" class="btn-gold" style="padding: 0.55rem 1.4rem;">
                    <i class="fa-solid fa-circle-check"></i> {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. VIEW PLAN MODAL -->
<div class="admin-modal-backdrop" id="viewPlanModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-eye" style="color: var(--gold-primary);"></i>
                {{ __('View') }}
            </h4>
            <button type="button" onclick="closeModal('viewPlanModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <div class="admin-modal-body">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.2rem;">
                <div>
                    <h3 id="viewPlanTitle" style="font-size: 1.25rem; color: var(--text-heading); font-weight: 800; margin-bottom: 0.3rem;"></h3>
                    <div id="viewPlanBadgeWrap"></div>
                </div>
                <div id="viewPlanPriceText" style="font-size: 1.5rem; font-weight: 800; color: var(--gold-primary); font-family: var(--font-heading); letter-spacing: -0.02em;"></div>
            </div>

            <div style="background: var(--bg-input); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; margin-bottom: 1.2rem;">
                <h5 style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.4rem; font-weight: 700;">{{ __('Description') }}</h5>
                <p id="viewPlanDesc" style="font-size: 0.85rem; color: var(--text-body); line-height: 1.6;"></p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.8rem; border-top: 1px solid var(--border-subtle); padding-top: 0.8rem; text-align: center;">
                <div style="background: var(--bg-input); padding: 0.6rem; border-radius: 8px;">
                    <div style="font-size: 0.7rem; color: var(--text-muted);">{{ __('Duration') }}</div>
                    <strong id="viewPlanDurationText" style="color: var(--text-heading); font-size: 0.85rem;"></strong>
                </div>
                <div style="background: var(--bg-input); padding: 0.6rem; border-radius: 8px;">
                    <div style="font-size: 0.7rem; color: var(--text-muted);">Free Trial</div>
                    <strong id="viewPlanTrialText" style="color: var(--text-heading); font-size: 0.85rem;"></strong>
                </div>
                <div style="background: var(--bg-input); padding: 0.6rem; border-radius: 8px;">
                    <div style="font-size: 0.7rem; color: var(--text-muted);">{{ __('Screens') }}</div>
                    <strong id="viewPlanDevicesText" style="color: var(--text-heading); font-size: 0.85rem;"></strong>
                </div>
            </div>
        </div>

        <div class="admin-modal-footer">
            <button type="button" onclick="closeModal('viewPlanModal')" class="btn-gold" style="padding: 0.5rem 1.4rem;">{{ __('Close') }}</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function editPlanModal(plan) {
        document.getElementById('editPlanForm').action = "/admin/plans/" + plan.id;
        document.getElementById('editPlanName').value = plan.name || '';
        document.getElementById('editPlanPrice').value = plan.price || 0;
        document.getElementById('editPlanDuration').value = plan.duration_days || 30;
        document.getElementById('editPlanTrial').value = plan.trial_duration_days || 0;
        document.getElementById('editPlanTrialPrice').value = plan.trial_price ?? 3;
        document.getElementById('editPlanInterval').value = plan.billing_interval || 'quarterly';
        document.getElementById('editPlanRazorpayId').value = plan.razorpay_plan_id || '';
        document.getElementById('editPlanDevices').value = plan.max_devices || 1;
        document.getElementById('editPlanBadge').value = plan.badge || '';
        document.getElementById('editPlanDescription').value = plan.description || '';

        openModal('editPlanModal');
    }

    function viewPlanModal(plan) {
        document.getElementById('viewPlanTitle').innerText = plan.name || '';
        document.getElementById('viewPlanPriceText').innerText = plan.price == 0 ? '{{ __("Free") }}' : ('₹' + Number(plan.price).toLocaleString());
        document.getElementById('viewPlanDesc').innerText = plan.description || '-';
        document.getElementById('viewPlanDurationText').innerText = plan.duration_days + ' days';
        document.getElementById('viewPlanTrialText').innerText = (plan.trial_duration_days || 0) + ' days';
        document.getElementById('viewPlanDevicesText').innerText = (plan.max_devices || 1) + ' screen';

        const badgeWrap = document.getElementById('viewPlanBadgeWrap');
        badgeWrap.textContent = '';
        if (plan.badge) {
            const pill = document.createElement('span');
            pill.className = 'status-pill status-warning';
            pill.textContent = String(plan.badge);
            badgeWrap.appendChild(pill);
        }

        openModal('viewPlanModal');
    }
</script>
@endsection
