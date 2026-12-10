@extends('layouts.app')

@section('title', __('Artists') . ' — ' . __('Bhakti Stream'))

@section('content')
<div class="page-container">
    <div class="mb-5">
        <span class="text-xs font-bold uppercase tracking-widest text-accent">Sacred Voices & Maestros</span>
        <h1 class="page-title mt-1">{{ __('Artists') }}</h1>
        <p class="text-sm text-ink-muted mt-1">Explore celebrated bhajan singers, classical vocalists, and spiritual narrators.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
        @foreach($artists as $artist)
            @include('client.partials.artist-card', ['artist' => $artist])
        @endforeach
    </div>
</div>
@endsection
