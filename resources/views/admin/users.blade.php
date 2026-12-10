@extends('layouts.admin')

@section('title', __('Users') . ' — ' . __('Bhakti Stream'))
@section('header_title', __('Users'))

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h3 style="font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -0.015em;">
                    {{ __('Users') }}
                </h3>
                <span class="gold-pill">{{ $users->total() }}</span>
            </div>
            <p style="color: var(--text-muted); font-size: 0.8rem; margin-top: 0.25rem;">
                {{ __('Dashboard Subtitle') }}
            </p>
        </div>

        <form action="{{ route('admin.users') }}" method="GET" style="display: flex; gap: 0.6rem; align-items: center; flex-wrap: wrap;">
            <div class="table-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search') }}">
            </div>
            <button type="submit" class="btn-gold" style="font-size: 0.82rem; padding: 0.55rem 1.15rem;">
                {{ __('Search') }}
            </button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th>{{ __('Users') }}</th>
                    <th>Role</th>
                    <th>Country / {{ __('Language') }}</th>
                    <th>{{ __('Plans') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th style="width: 140px; text-align: center;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td><span style="font-family: monospace; color: var(--text-muted);">#{{ $user->id }}</span></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <div style="width: 38px; height: 38px; border-radius: 50%; background: rgba(245, 158, 11, 0.15); border: 1.5px solid var(--border-gold); color: #FDE68A; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.88rem;">
                                    {{ mb_substr($user->name ?: 'U', 0, 1) }}
                                </div>
                                <div>
                                    <strong style="color: var(--text-heading); font-size: 0.9rem; display: block;">
                                        {{ $user->name ?: 'ભક્ત' }}
                                    </strong>
                                    <span style="font-size: 0.75rem; color: var(--text-muted); font-family: var(--font-ui);">
                                        {{ $user->phone_country_code }} {{ $user->phone }}
                                    </span>
                                    @if($user->email)
                                        <span style="font-size: 0.72rem; color: #60A5FA; display: block;">{{ $user->email }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="status-pill status-warning" style="font-size: 0.68rem; text-transform: uppercase;">
                                {{ $user->role }}
                            </span>
                        </td>
                        <td>
                            <div style="font-size: 0.82rem; color: var(--text-heading); font-weight: 600;">{{ $user->country ?: 'IN' }}</div>
                            <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase;">{{ $user->language_preference }}</span>
                        </td>
                        <td>
                            @if($user->activeSubscription)
                                <span class="status-pill status-active" style="font-size: 0.7rem;">
                                    {{ $user->activeSubscription->plan->name ?? 'VIP' }}
                                </span>
                            @else
                                <span style="color: var(--text-muted); font-size: 0.8rem;">-</span>
                            @endif
                        </td>
                        <td>
                            @if($user->is_active)
                                <span class="status-pill status-active">{{ __('Active') }}</span>
                            @else
                                <span class="status-pill status-danger">{{ __('Suspended') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-action-group" style="justify-content: center;">
                                <!-- View Devotee Details Modal Trigger -->
                                <button type="button" class="action-btn action-btn-view" title="{{ __('View') }}" onclick='viewUserModal({!! json_encode($user) !!})'>
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                @if($user->role !== 'super_admin')
                                    <form action="{{ route('admin.users.toggle', $user->id) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="action-btn {{ $user->is_active ? 'action-btn-delete' : 'action-btn-play' }}" title="{{ $user->is_active ? __('Suspended') : __('Active') }}">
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
                            -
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

<!-- VIEW USER MODAL -->
<div class="admin-modal-backdrop" id="viewUserModal">
    <div class="admin-modal-dialog">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">
                <i class="fa-solid fa-user" style="color: var(--gold-primary);"></i>
                {{ __('View') }}
            </h4>
            <button type="button" onclick="closeModal('viewUserModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 1.15rem;"></i>
            </button>
        </div>

        <div class="admin-modal-body">
            <div style="display: flex; gap: 1.2rem; align-items: center; margin-bottom: 1.2rem;">
                <div style="width: 58px; height: 58px; border-radius: 50%; background: rgba(245, 158, 11, 0.15); border: 2px solid var(--border-gold); color: #FDE68A; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.4rem;">
                    <span id="viewUserInitial">U</span>
                </div>
                <div>
                    <h3 id="viewUserName" style="font-size: 1.15rem; color: var(--text-heading); font-weight: 800; margin-bottom: 0.2rem;"></h3>
                    <div id="viewUserPhone" style="font-size: 0.85rem; color: var(--gold-primary); font-family: var(--font-ui);"></div>
                </div>
            </div>

            <div style="background: rgba(255, 255, 255, 0.03); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 1rem; margin-bottom: 1.2rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; font-size: 0.82rem;">
                    <div>
                        <span style="color: var(--text-muted); display: block; font-size: 0.72rem;">Email:</span>
                        <strong id="viewUserEmail" style="color: var(--text-heading);">-</strong>
                    </div>
                    <div>
                        <span style="color: var(--text-muted); display: block; font-size: 0.72rem;">Role:</span>
                        <strong id="viewUserRole" style="color: var(--gold-primary); text-transform: uppercase;">-</strong>
                    </div>
                    <div>
                        <span style="color: var(--text-muted); display: block; font-size: 0.72rem;">{{ __('Language') }}:</span>
                        <strong id="viewUserLang" style="color: var(--text-heading); text-transform: uppercase;">-</strong>
                    </div>
                    <div>
                        <span style="color: var(--text-muted); display: block; font-size: 0.72rem;">{{ __('Status') }}:</span>
                        <strong id="viewUserStatus" style="color: var(--text-heading);">-</strong>
                    </div>
                </div>
            </div>

            <div style="border-top: 1px solid var(--border-subtle); padding-top: 0.8rem; font-size: 0.78rem; color: var(--text-muted);">
                <span>Date: <strong id="viewUserDate" style="color: var(--text-heading);"></strong></span>
            </div>
        </div>

        <div class="admin-modal-footer">
            <button type="button" onclick="closeModal('viewUserModal')" class="btn-gold" style="padding: 0.5rem 1.4rem;">{{ __('Close') }}</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function viewUserModal(u) {
        document.getElementById('viewUserInitial').innerText = (u.name || 'U').charAt(0).toUpperCase();
        document.getElementById('viewUserName').innerText = u.name || 'ભક્ત';
        document.getElementById('viewUserPhone').innerText = (u.phone_country_code || '+91') + ' ' + (u.phone || '');
        document.getElementById('viewUserEmail').innerText = u.email || 'ઉપલબ્ધ નથી';
        document.getElementById('viewUserRole').innerText = u.role || 'user';
        document.getElementById('viewUserLang').innerText = u.language_preference || 'GU';
        document.getElementById('viewUserStatus').innerText = u.is_active ? '{{ __("Active") }}' : '{{ __("Suspended") }}';
        document.getElementById('viewUserDate').innerText = u.created_at ? new Date(u.created_at).toLocaleDateString() : '-';

        openModal('viewUserModal');
    }
</script>
@endsection
