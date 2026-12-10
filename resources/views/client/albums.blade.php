@extends('layouts.app')

@section('title', __('Albums') . ' — ' . __('Bhakti Stream'))

@section('content')
<div class="page-container">
    <div class="mb-5">
        <span class="text-xs font-bold uppercase tracking-widest text-accent">Sacred Compilations</span>
        <h1 class="page-title mt-1">{{ __('Albums') }}</h1>
        <p class="text-sm text-ink-muted mt-1">Complete devotional albums, temple aarti compilations, and Vedic mantra recordings.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
        @foreach($albums as $album)
            @include('client.partials.album-card', ['album' => $album])
        @endforeach
    </div>

    <div>{{ $albums->links() }}</div>
</div>
@endsection
