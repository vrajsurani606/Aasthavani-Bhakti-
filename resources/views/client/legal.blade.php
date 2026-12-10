@extends('layouts.app')

@section('title', $title . ' — ' . __('Bhakti Stream'))

@section('content')
<style>
    .legal-article h2 {
        font-family: var(--font-heading, inherit);
        font-size: 1.2rem;
        font-weight: 800;
        color: var(--color-ink, #fff);
        margin-top: 1.5rem;
        margin-bottom: 0.65rem;
    }
    .legal-article h3 {
        font-family: var(--font-heading, inherit);
        font-size: 1.05rem;
        font-weight: 700;
        color: #f59e0b;
        margin-top: 1.35rem;
        margin-bottom: 0.5rem;
    }
    .legal-article p {
        margin-bottom: 0.75rem;
        line-height: 1.75;
    }
    .legal-article ul {
        list-style: disc;
        padding-left: 1.35rem;
        margin-bottom: 0.9rem;
    }
    .legal-article li {
        margin-bottom: 0.45rem;
        line-height: 1.7;
    }
    .legal-article a {
        color: #f59e0b;
        text-decoration: underline;
    }
</style>

<div class="page-container max-w-4xl">
    <div class="text-center mb-6">
        <span class="badge-soft mb-3"><i data-lucide="shield-check" class="w-3.5 h-3.5"></i> {{ __('Legal & Policies') }}</span>
        <h1 class="page-title">{{ $title }}</h1>
    </div>

    <div class="filter-pills justify-center mb-6">
        <a href="{{ route('client.about') }}" class="pill-chip no-underline {{ request()->routeIs('client.about') ? 'is-active' : '' }}">{{ __('About Us') }}</a>
        <a href="{{ route('client.privacy') }}" class="pill-chip no-underline {{ request()->routeIs('client.privacy') ? 'is-active' : '' }}">{{ __('Privacy Policy') }}</a>
        <a href="{{ route('client.terms') }}" class="pill-chip no-underline {{ request()->routeIs('client.terms') || request()->routeIs('client.user_agreement') ? 'is-active' : '' }}">{{ __('Terms & Conditions') }}</a>
        <a href="{{ route('client.refund') }}" class="pill-chip no-underline {{ request()->routeIs('client.refund') ? 'is-active' : '' }}">{{ __('Refund Policy') }}</a>
    </div>

    <article class="surface-panel legal-article p-6 sm:p-8 text-sm text-ink-2 leading-7">
        {!! $content !!}
    </article>

    <!-- Official Merchant & GST REG-06 Compliance Block -->
    @include('client.partials.legal-entity-card')
</div>
@endsection
