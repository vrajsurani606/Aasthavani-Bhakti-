@extends('layouts.app')

@section('title', $title . ' — ' . __('Bhakti Stream'))

@section('content')
<style>
    .legal-article h2 {
        font-family: var(--font-heading, inherit);
        font-size: 1.2rem;
        font-weight: 800;
        color: var(--text-primary, #1f1b16);
        margin-top: 1.5rem;
        margin-bottom: 0.65rem;
    }
    .legal-article h3 {
        font-family: var(--font-heading, inherit);
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--accent, #b45309);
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
        color: var(--accent, #b45309);
        text-decoration: underline;
    }
</style>

<div class="page-container max-w-4xl">
    <div class="text-center mb-6">
        <span class="badge-soft mb-3"><i data-lucide="shield-check" class="w-3.5 h-3.5"></i> {{ __('Legal & Policies') }}</span>
        <h1 class="page-title">{{ $title }}</h1>
    </div>

    <div class="filter-pills justify-center mb-6 flex-wrap gap-2">
        <a href="{{ route('client.about') }}" class="pill-chip no-underline {{ request()->routeIs('client.about', 'client.about.short') ? 'is-active' : '' }}">{{ __('About Us') }}</a>
        <a href="{{ route('client.contact') }}" class="pill-chip no-underline {{ request()->routeIs('client.contact', 'client.contact.short') ? 'is-active' : '' }}">Contact Us</a>
        <a href="{{ route('client.privacy') }}" class="pill-chip no-underline {{ request()->routeIs('client.privacy') ? 'is-active' : '' }}">{{ __('Privacy Policy') }}</a>
        <a href="{{ route('client.terms') }}" class="pill-chip no-underline {{ request()->routeIs('client.terms', 'client.terms.short', 'client.user_agreement') ? 'is-active' : '' }}">{{ __('Terms & Conditions') }}</a>
        <a href="{{ route('client.refund') }}" class="pill-chip no-underline {{ request()->routeIs('client.refund') ? 'is-active' : '' }}">{{ __('Refund Policy') }}</a>
        <a href="{{ route('client.cancellation') }}" class="pill-chip no-underline {{ request()->routeIs('client.cancellation') ? 'is-active' : '' }}">Cancellation Policy</a>
        <a href="{{ route('client.delivery') }}" class="pill-chip no-underline {{ request()->routeIs('client.delivery') ? 'is-active' : '' }}">Delivery Policy</a>
        <a href="{{ route('client.subscription_terms') }}" class="pill-chip no-underline {{ request()->routeIs('client.subscription_terms') ? 'is-active' : '' }}">Subscription Terms</a>
        <a href="{{ route('client.grievance') }}" class="pill-chip no-underline {{ request()->routeIs('client.grievance') ? 'is-active' : '' }}">Grievance Officer</a>
    </div>

    <article class="surface-panel legal-article p-6 sm:p-8 text-sm text-ink-2 leading-7">
        {!! $content !!}
    </article>

    <!-- Official Merchant & GST REG-06 Compliance Block -->
    @include('client.partials.legal-entity-card')
</div>
@endsection
