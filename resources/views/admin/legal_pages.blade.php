@extends('layouts.admin')

@section('title', 'Legal Pages & Identity Settings')
@section('header_title', 'Legal & Compliance CMS')

@section('content')
@if(session('success'))
    <div style="background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: #059669; padding: 0.85rem 1.1rem; border-radius: 10px; margin-bottom: 1.2rem; font-weight: 600;">
        {{ session('success') }}
    </div>
@endif
@if($errors->any())
    <div style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #DC2626; padding: 0.85rem 1.1rem; border-radius: 10px; margin-bottom: 1.2rem;">
        {{ $errors->first() }}
    </div>
@endif

<div class="glass-card" style="margin-bottom: 1.5rem;">
    <h3 style="margin-bottom: 1rem; font-size: 1.05rem; font-weight: 800; color: var(--text-heading);">
        <i class="fa-solid fa-building-shield" style="color: var(--gold-primary);"></i> Dynamic Company &amp; Grievance Officer Identity
    </h3>
    <form method="POST" action="{{ route('admin.legal_settings.update') }}">
        @csrf
        <div class="admin-form-row">
            <div>
                <label class="admin-label">Platform / App Name *</label>
                <input type="text" name="platform_name" value="{{ old('platform_name', $settings['platform_name']) }}" required class="admin-control">
            </div>
            <div>
                <label class="admin-label">Company Legal Name *</label>
                <input type="text" name="company_legal_name" value="{{ old('company_legal_name', $settings['company_legal_name']) }}" required class="admin-control">
            </div>
        </div>
        <div style="margin-top: 0.9rem;">
            <label class="admin-label">Registered Office Address (with PIN) *</label>
            <textarea name="registered_office_address" rows="2" required class="admin-control">{{ old('registered_office_address', $settings['registered_office_address']) }}</textarea>
        </div>
        <div class="admin-form-row" style="margin-top: 0.9rem;">
            <div>
                <label class="admin-label">Support Email *</label>
                <input type="email" name="support_email" value="{{ old('support_email', $settings['support_email']) }}" required class="admin-control">
            </div>
            <div>
                <label class="admin-label">Support Phone</label>
                <input type="text" name="support_phone" value="{{ old('support_phone', $settings['support_phone']) }}" class="admin-control">
            </div>
        </div>
        <div class="admin-form-row" style="margin-top: 0.9rem;">
            <div>
                <label class="admin-label">Grievance Officer Name *</label>
                <input type="text" name="grievance_officer_name" value="{{ old('grievance_officer_name', $settings['grievance_officer_name']) }}" required class="admin-control">
            </div>
            <div>
                <label class="admin-label">Designation *</label>
                <input type="text" name="grievance_officer_designation" value="{{ old('grievance_officer_designation', $settings['grievance_officer_designation']) }}" required class="admin-control">
            </div>
        </div>
        <div class="admin-form-row" style="margin-top: 0.9rem;">
            <div>
                <label class="admin-label">Grievance Email *</label>
                <input type="email" name="grievance_email" value="{{ old('grievance_email', $settings['grievance_email']) }}" required class="admin-control">
            </div>
            <div>
                <label class="admin-label">Grievance Phone *</label>
                <input type="text" name="grievance_phone" value="{{ old('grievance_phone', $settings['grievance_phone']) }}" required class="admin-control">
            </div>
        </div>
        <div class="admin-form-row" style="margin-top: 0.9rem;">
            <div>
                <label class="admin-label">Working Days *</label>
                <input type="text" name="grievance_working_days" value="{{ old('grievance_working_days', $settings['grievance_working_days']) }}" required class="admin-control">
            </div>
            <div>
                <label class="admin-label">Working Hours *</label>
                <input type="text" name="grievance_working_hours" value="{{ old('grievance_working_hours', $settings['grievance_working_hours']) }}" required class="admin-control">
            </div>
        </div>
        <div class="admin-form-row" style="margin-top: 0.9rem;">
            <div>
                <label class="admin-label">Review Officer Name *</label>
                <input type="text" name="grievance_review_officer" value="{{ old('grievance_review_officer', $settings['grievance_review_officer']) }}" required class="admin-control">
            </div>
            <div>
                <label class="admin-label">Business Timezone *</label>
                <input type="text" name="business_timezone" value="{{ old('business_timezone', $settings['business_timezone']) }}" required class="admin-control">
            </div>
        </div>
        <div style="margin-top: 1rem;">
            <button type="submit" class="btn-gold">Save Identity Settings</button>
        </div>
    </form>
</div>

<div class="glass-card">
    <h3 style="margin-bottom: 1rem; font-size: 1.05rem; font-weight: 800; color: var(--text-heading);">
        <i class="fa-solid fa-file-contract" style="color: var(--gold-primary);"></i> Legal Pages Overview (API: <code>GET /api/v1/legal-pages/{slug}</code>)
    </h3>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1rem;">
        @foreach($pages as $page)
            <div style="border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                        <strong style="font-size: 0.96rem; color: var(--text-heading);">{{ $page->title }}</strong>
                        @if($page->is_published)
                            <span style="font-size: 0.7rem; padding: 0.18rem 0.5rem; border-radius: 999px; background: rgba(16,185,129,0.12); color: #059669; font-weight: 700;">Published</span>
                        @else
                            <span style="font-size: 0.7rem; padding: 0.18rem 0.5rem; border-radius: 999px; background: rgba(245,158,11,0.15); color: #D97706; font-weight: 700;">Draft</span>
                        @endif
                    </div>
                    <code style="display: inline-block; margin-top: 0.4rem; font-size: 0.74rem; color: var(--text-sub);">/api/v1/legal-pages/{{ $page->slug }}</code>
                    <div style="font-size: 0.74rem; color: var(--text-sub); margin-top: 0.45rem;">
                        Updated: {{ $page->updated_at?->format('d M Y H:i') }}
                    </div>
                </div>
                <a href="{{ route('admin.legal_pages.show', $page->slug) }}" class="btn-gold" style="text-align: center; text-decoration: none;">
                    <i class="fa-solid fa-pen-to-square"></i> Edit in Rich Text Editor
                </a>
            </div>
        @endforeach
    </div>
</div>
@endsection
