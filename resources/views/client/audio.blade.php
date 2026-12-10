@extends('layouts.app')

@section('title', 'ભજન, આરતી & દિવ્ય મંત્ર — Aasthavani')

@section('styles')
<style>
    .audio-page-container {
        padding: 3rem 3.5rem;
    }

    .album-cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 1.5rem;
        margin-bottom: 3.5rem;
    }

    .album-card-box {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: 20px;
        padding: 1.4rem;
        display: flex;
        gap: 1.2rem;
        align-items: center;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        backdrop-filter: blur(14px);
    }

    .album-card-box:hover {
        transform: translateY(-6px);
        border-color: var(--gold-primary);
        box-shadow: 0 14px 35px rgba(0, 0, 0, 0.7), 0 0 20px rgba(245, 158, 11, 0.15);
    }

    .album-art {
        width: 80px;
        height: 80px;
        border-radius: 14px;
        object-fit: cover;
        border: 1px solid var(--border-gold);
        flex-shrink: 0;
    }

    .track-list-table {
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }

    .track-item-row {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: 16px;
        padding: 1rem 1.4rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        transition: all 0.25s;
    }

    .track-item-row:hover {
        background: var(--bg-card-hover);
        border-color: var(--gold-primary);
        transform: translateX(6px);
    }

    .track-row-left {
        display: flex;
        align-items: center;
        gap: 1.1rem;
    }

    .track-thumb {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        object-fit: cover;
        border: 1px solid var(--border-gold);
    }

    .audio-page-title {
        font-family: var(--font-heading);
        font-size: 2.6rem;
        font-weight: 800;
        color: white;
        margin-bottom: 0.6rem;
        letter-spacing: -0.02em;
    }

    @media (max-width: 900px) {
        .audio-page-container { padding: 2rem 1.5rem; }
        .audio-page-title { font-size: 2.1rem; }
        .album-cards-grid { grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); }
    }

    @media (max-width: 640px) {
        .audio-page-container { padding: 1rem 0.75rem; }
        .audio-page-title { font-size: 1.6rem; }
        .album-cards-grid { grid-template-columns: 1fr; gap: 1rem; margin-bottom: 2.5rem; }
        .album-card-box { padding: 1rem; border-radius: 16px; }
        .album-art { width: 64px; height: 64px; }
        .track-item-row { padding: 0.75rem 0.85rem; border-radius: 14px; }
        .track-thumb { width: 42px; height: 42px; }
    }
</style>
@endsection

@section('content')
<div class="audio-page-container">
    <!-- Page Header -->
    <div style="margin-bottom: 2.5rem;">
        <h1 class="audio-page-title">
            <span class="gold-text-gradient">પવિત્ર ભજન, આરતીઓ</span> & વૈદિક મંત્રો
        </h1>
        <p style="color: var(--text-muted); font-size: 1.05rem;">
            પ્રાતઃ તેમજ સંધ્યા કાળની દિવ્ય આરતીઓ, ૧૦૮ મંત્ર જાપ અને માનસિક શાંતિ પ્રદાન કરતી પાવન ધૂનો.
        </p>
    </div>

    <!-- Devotional Albums Carousel -->
    <div style="margin-bottom: 3rem;">
        <h3 style="font-family: var(--font-heading); font-size: 1.35rem; font-weight: 800; color: white; margin-bottom: 1.2rem; display: flex; align-items: center; gap: 0.6rem; letter-spacing: -0.01em;">
            <i class="fa-solid fa-compact-disc" style="color: var(--gold-primary); font-size: 1.1rem;"></i> {{ __('Sacred Albums') }}
        </h3>

        <div class="album-cards-grid">
            @foreach($albums as $alb)
                <div class="album-card-box">
                    <img src="{{ $alb->banner ?: $alb->thumbnail }}" alt="{{ $alb->title }}" class="album-art">
                    <div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: white; margin-bottom: 0.25rem;">{{ $alb->title }}</h4>
                        <p style="font-size: 0.82rem; color: var(--gold-primary); font-weight: 600; margin-bottom: 0.35rem;">{{ $alb->artist_narrator }}</p>
                        <span class="status-pill status-info" style="font-size: 0.7rem;">{{ $alb->tracks->count() }} રચનાઓ</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- All Tracks List -->
    <div>
        <h3 style="font-family: var(--font-heading); font-size: 1.35rem; font-weight: 800; color: white; margin-bottom: 1.3rem; display: flex; align-items: center; gap: 0.6rem; letter-spacing: -0.01em;">
            <i class="fa-solid fa-music" style="color: var(--gold-primary); font-size: 1.1rem;"></i> {{ __('All Tracks') }}
        </h3>

        <div class="track-list-table">
            @foreach($tracks as $t)
                <div class="track-item-row" onclick="playAudio('{{ $t->audio_url }}', '{{ addslashes($t->title) }}', '{{ addslashes($t->artist_narrator) }}', '{{ $t->thumbnail }}')">
                    <div class="track-row-left">
                        <img src="{{ $t->thumbnail }}" alt="{{ $t->title }}" class="track-thumb">
                        <div>
                            <h4 style="font-size: 1rem; font-weight: 700; color: white; margin-bottom: 0.25rem;">{{ $t->title }}</h4>
                            <p style="font-size: 0.8rem; color: var(--gold-primary);">{{ $t->artist_narrator }} • {{ floor($t->duration_seconds / 60) }} મિનિટ</p>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 1rem;">
                        @if($t->is_premium)
                            <span class="status-pill status-warning" style="font-size: 0.7rem;">VIP</span>
                        @else
                            <span class="status-pill status-active" style="font-size: 0.7rem;">ફ્રી</span>
                        @endif

                        <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--gold-gradient); color: #0E0800; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 14px rgba(245, 158, 11, 0.4);">
                            <i class="fa-solid fa-play" style="font-size: 0.95rem; margin-left: 2px;"></i>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
