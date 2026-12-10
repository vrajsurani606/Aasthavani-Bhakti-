@extends('layouts.admin')

@section('title', 'Homepage Sections — ' . __('Bhakti Stream'))
@section('header_title', 'Homepage Sections')

@section('content')
<div class="glass-card">
    <div class="table-top-bar">
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.2rem; font-weight: 800; color: var(--text-heading);">Homepage Sections ({{ $sections->count() }})</h3>
            <p style="font-size: 0.8rem; color: var(--text-muted);">Control section titles, ordering, and visibility on the client homepage.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Key & Type</th>
                    <th>Title & Subtitle</th>
                    <th>Order</th>
                    <th>Active</th>
                    <th>{{ __('Save') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sections as $section)
                    <tr>
                        <form method="POST" action="{{ route('admin.home_sections.update', $section->id) }}">
                            @csrf
                            <td>
                                <strong style="color:var(--text-heading);">{{ $section->section_key }}</strong>
                                <div style="font-size:0.75rem;color:var(--text-muted);">{{ $section->section_type }}</div>
                            </td>
                            <td>
                                <input type="text" name="title" value="{{ $section->title }}" class="admin-form-input" style="margin-bottom:4px;">
                                <input type="text" name="subtitle" value="{{ $section->subtitle }}" placeholder="Subtitle" class="admin-form-input">
                            </td>
                            <td style="width:90px;">
                                <input type="number" name="display_order" value="{{ $section->display_order }}" class="admin-form-input">
                            </td>
                            <td>
                                <input type="checkbox" name="is_active" value="1" {{ $section->is_active ? 'checked' : '' }}>
                            </td>
                            <td>
                                <button type="submit" class="btn-gold" style="padding:0.45rem 0.9rem;font-size:0.8rem;">{{ __('Save') }}</button>
                            </td>
                        </form>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
