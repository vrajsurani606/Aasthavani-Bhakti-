import { createIcons, icons } from 'lucide';
import Hls from 'hls.js';

let activeHls = null;
let heroTimer = null;
let countdownTimer = null;

function hydrateIcons() {
    try {
        createIcons({ icons });
    } catch {}
}

function updateActiveNav(pathname) {
    document.querySelectorAll('[data-nav-match]').forEach(link => {
        const pattern = link.dataset.navMatch;
        const isHome = pattern === '/';
        const matched = isHome ? pathname === '/' || pathname.endsWith('/public') || pathname.endsWith('/public/') : pathname.includes(pattern);
        link.classList.toggle('is-active', matched);
    });
}

function initHeroCarousel() {
    if (heroTimer) {
        clearInterval(heroTimer);
        heroTimer = null;
    }
    const carousel = document.querySelector('[data-hero-carousel]');
    if (!carousel) return;

    const track = carousel.querySelector('.hero-slides');
    const slides = carousel.querySelectorAll('.hero-slide');
    const dots = carousel.querySelectorAll('.hero-dot');
    const prevBtn = carousel.querySelector('[data-hero-prev]');
    const nextBtn = carousel.querySelector('[data-hero-next]');
    if (!track || slides.length <= 1) return;

    let current = 0;
    const goTo = (index) => {
        current = (index + slides.length) % slides.length;
        track.style.transform = `translateX(-${current * 100}%)`;
        dots.forEach((d, idx) => d.classList.toggle('is-active', idx === current));
    };

    prevBtn?.addEventListener('click', () => goTo(current - 1));
    nextBtn?.addEventListener('click', () => goTo(current + 1));
    dots.forEach((dot, idx) => dot.addEventListener('click', () => goTo(idx)));

    let startX = 0;
    carousel.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    carousel.addEventListener('touchend', (e) => {
        const diff = e.changedTouches[0].clientX - startX;
        if (Math.abs(diff) > 45) goTo(diff > 0 ? current - 1 : current + 1);
    }, { passive: true });

    heroTimer = setInterval(() => goTo(current + 1), 6500);
    carousel.addEventListener('mouseenter', () => { if (heroTimer) clearInterval(heroTimer); });
    carousel.addEventListener('mouseleave', () => {
        if (heroTimer) clearInterval(heroTimer);
        heroTimer = setInterval(() => goTo(current + 1), 6500);
    });
}

function initCountdowns() {
    if (countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
    }
    const nodes = document.querySelectorAll('[data-countdown-target]');
    if (!nodes.length) return;

    const tick = () => {
        const now = Date.now();
        nodes.forEach(node => {
            const targetMs = Date.parse(node.dataset.countdownTarget);
            if (!Number.isFinite(targetMs)) return;
            const diff = Math.max(0, Math.floor((targetMs - now) / 1000));
            const hrs = Math.floor(diff / 3600);
            const mins = Math.floor((diff % 3600) / 60);
            const secs = diff % 60;
            node.textContent = diff === 0
                ? 'Starting shortly'
                : `${String(hrs).padStart(2, '0')}h ${String(mins).padStart(2, '0')}m ${String(secs).padStart(2, '0')}s`;
        });
    };

    tick();
    countdownTimer = setInterval(tick, 1000);
}

function initVideoPlayers() {
    if (activeHls) {
        activeHls.destroy();
        activeHls = null;
    }

    const popupVideoEl = document.getElementById('popupVideoEl');
    const popupState = window.BhaktiPlayer?.mode === 'video' ? window.BhaktiPlayer?.videoState : null;

    document.querySelectorAll('#bhaktiPageOutlet video[data-video-src]').forEach(video => {
        const src = video.dataset.videoSrc;
        if (!src) return;
        const isHls = src.includes('.m3u8');
        const resumeFromPopup = popupState && popupState.src === src && popupVideoEl;
        const resumeTime = resumeFromPopup ? (popupVideoEl.currentTime || 0) : 0;
        const shouldAutoResume = Boolean(resumeFromPopup && !popupVideoEl.paused);

        if (isHls && Hls.isSupported()) {
            activeHls = new Hls();
            activeHls.loadSource(src);
            activeHls.attachMedia(video);
            if (shouldAutoResume) {
                activeHls.on(Hls.Events.MANIFEST_PARSED, () => {
                    if (resumeTime > 0) video.currentTime = resumeTime;
                    video.play().catch(() => {});
                });
            }
        } else {
            video.src = src;
            if (shouldAutoResume) {
                video.addEventListener('loadedmetadata', () => {
                    if (resumeTime > 0 && resumeTime < (video.duration || Infinity)) {
                        video.currentTime = resumeTime;
                    }
                    video.play().catch(() => {});
                }, { once: true });
            }
        }

        if (resumeFromPopup) {
            window.BhaktiPlayer?.stopVideoPopup();
            const card = document.getElementById('floatingPlayerPopup');
            if (!window.BhaktiPlayer?.currentTrack || window.BhaktiPlayer?.audio?.paused) {
                card?.classList.remove('is-visible', 'is-minimized');
                if (window.BhaktiPlayer) window.BhaktiPlayer.popupVisible = false;
            }
        }

        // Also allow 1-click popout on any page video button if present
        video.dataset.boundWatch = '1';
    });
}

function initGlobalSearch() {
    const input = document.getElementById('globalSearchInput');
    const dropdown = document.getElementById('globalSearchSuggest');
    if (!input || !dropdown || input.dataset.bound === '1') return;
    input.dataset.bound = '1';

    let debounceTimer = null;
    const base = (window.__BHAKTI_CONFIG__?.baseUrl || '').replace(/\/$/, '');

    const renderSuggestions = (payload, query) => {
        const tracks = payload.tracks || [];
        const artists = payload.artists || [];
        const series = payload.series || [];
        if (!tracks.length && !artists.length && !series.length) {
            dropdown.innerHTML = `<div class="p-3 text-xs text-ink-muted">No instant matches for "${query}". Press Enter for full search.</div>`;
            dropdown.classList.add('is-open');
            return;
        }

        dropdown.innerHTML = '';
        if (tracks.length) {
            const label = document.createElement('div');
            label.className = 'px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-ink-muted';
            label.textContent = 'Bhajans & Aartis';
            dropdown.appendChild(label);
            tracks.forEach(t => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-black/5 text-left';
                btn.innerHTML = `<img src="${t.thumbnail || ''}" class="w-9 h-9 rounded object-cover" alt=""><div class="min-w-0 flex-1"><div class="text-sm font-semibold text-ink truncate"></div><div class="text-xs text-ink-muted truncate"></div></div>`;
                btn.querySelector('.text-sm').textContent = t.title;
                btn.querySelector('.text-xs').textContent = t.artist || 'Bhakti Stream';
                btn.addEventListener('click', () => {
                    dropdown.classList.remove('is-open');
                    window.BhaktiPlayer?.playTrack(t);
                });
                dropdown.appendChild(btn);
            });
        }
        if (artists.length) {
            const label = document.createElement('div');
            label.className = 'px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-ink-muted';
            label.textContent = 'Artists';
            dropdown.appendChild(label);
            artists.forEach(a => {
                const link = document.createElement('a');
                link.href = `${base}/artists/${a.slug}`;
                link.className = 'flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-black/5 no-underline';
                link.innerHTML = `<img src="${a.avatar || ''}" class="w-8 h-8 rounded-full object-cover" alt=""><span class="text-sm font-semibold text-ink truncate"></span>`;
                link.querySelector('span').textContent = a.name;
                link.addEventListener('click', () => dropdown.classList.remove('is-open'));
                dropdown.appendChild(link);
            });
        }
        if (series.length) {
            const label = document.createElement('div');
            label.className = 'px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-ink-muted';
            label.textContent = 'Videos & Katha';
            dropdown.appendChild(label);
            series.forEach(s => {
                const link = document.createElement('a');
                link.href = `${base}/series/${s.id}`;
                link.className = 'flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-black/5 no-underline';
                link.innerHTML = `<img src="${s.thumbnail || ''}" class="w-9 h-9 rounded object-cover" alt=""><span class="text-sm font-semibold text-ink truncate"></span>`;
                link.querySelector('span').textContent = s.title;
                link.addEventListener('click', () => dropdown.classList.remove('is-open'));
                dropdown.appendChild(link);
            });
        }
        dropdown.classList.add('is-open');
    };

    input.addEventListener('input', () => {
        const q = input.value.trim();
        clearTimeout(debounceTimer);
        if (q.length < 2) {
            dropdown.classList.remove('is-open');
            return;
        }
        debounceTimer = setTimeout(async () => {
            try {
                const res = await fetch(`${base}/search/suggest?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    renderSuggestions(data, q);
                }
            } catch {}
        }, 220);
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            dropdown.classList.remove('is-open');
            const q = input.value.trim();
            window.bhaktiNavigate(`${base}/search?q=${encodeURIComponent(q)}`);
        }
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.topbar-search-wrap')) {
            dropdown.classList.remove('is-open');
        }
    });
}

function initShelfArrows() {
    document.querySelectorAll('[data-shelf-scroll]').forEach(btn => {
        if (btn.dataset.bound === '1') return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => {
            const section = btn.closest('.shelf-section');
            const row = section?.querySelector('.shelf-row, .shelf-grid-fit');
            if (!row) return;
            const dir = btn.dataset.shelfScroll === 'left' ? -1 : 1;
            row.scrollBy({ left: dir * Math.max(320, row.clientWidth * 0.72), behavior: 'smooth' });
        });
    });
}

function runPageInitializers() {
    hydrateIcons();
    initHeroCarousel();
    initCountdowns();
    initVideoPlayers();
    initGlobalSearch();
    initShelfArrows();
    updateActiveNav(window.location.pathname);
    document.dispatchEvent(new CustomEvent('bhakti:page-ready'));
}

export function initBhaktiRouter() {
    runPageInitializers();

    window.addEventListener('bhakti:rehydrate-icons', hydrateIcons);

    window.bhaktiPopOutVideo = (videoSelector = '#bhaktiVideoPlayer') => {
        const v = document.querySelector(videoSelector);
        if (!v || !v.dataset.videoSrc) return;
        const currentTime = v.currentTime || 0;
        v.pause();
        window.BhaktiPlayer?.startVideoPopup({
            src: v.dataset.videoSrc,
            title: v.dataset.videoTitle || document.title,
            artist: v.dataset.videoArtist || 'Bhakti Stream',
            poster: v.dataset.videoPoster || v.poster || '',
            watchUrl: v.dataset.videoUrl || window.location.href,
            isLive: v.dataset.videoLive === '1',
            currentTime,
        });
    };

    window.bhaktiNavigate = async (url, pushHistory = true) => {
        const outlet = document.getElementById('bhaktiPageOutlet');
        if (!outlet) {
            window.location.href = url;
            return;
        }

        // Hand off actively playing inline video cleanly into the corner Floating Popup
        const playingInlineVideo = [...outlet.querySelectorAll('video[data-video-src]')].find(v => !v.paused && !v.ended);
        if (playingInlineVideo) {
            window.BhaktiPlayer?.startVideoPopup({
                src: playingInlineVideo.dataset.videoSrc,
                title: playingInlineVideo.dataset.videoTitle || document.title,
                artist: playingInlineVideo.dataset.videoArtist || 'Bhakti Stream',
                poster: playingInlineVideo.dataset.videoPoster || playingInlineVideo.poster || '',
                watchUrl: playingInlineVideo.dataset.videoUrl || window.location.href,
                isLive: playingInlineVideo.dataset.videoLive === '1',
                currentTime: playingInlineVideo.currentTime || 0,
            });
            playingInlineVideo.pause();
        }
        try {
            outlet.style.opacity = '0.55';
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Bhakti-Pjax': '1' } });
            if (!res.ok) {
                window.location.href = url;
                return;
            }
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextOutlet = doc.getElementById('bhaktiPageOutlet');
            if (!nextOutlet) {
                window.location.href = url;
                return;
            }
            outlet.innerHTML = nextOutlet.innerHTML;
            document.title = doc.title || document.title;

            // Execute inline page scripts inside swapped outlet
            outlet.querySelectorAll('script').forEach(oldScript => {
                const newScript = document.createElement('script');
                if (oldScript.src) newScript.src = oldScript.src;
                else newScript.textContent = oldScript.textContent;
                oldScript.replaceWith(newScript);
            });

            if (pushHistory) {
                window.history.pushState({ pjax: true }, '', url);
            }
            window.scrollTo({ top: 0, behavior: 'instant' });
            outlet.style.opacity = '1';
            runPageInitializers();
            window.BhaktiPlayer?.renderTrackInfo();
        } catch {
            window.location.href = url;
        }
    };

    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        if (link.hasAttribute('data-no-pjax') || link.target === '_blank' || link.hasAttribute('download')) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

        const targetUrl = new URL(link.href, window.location.origin);
        if (targetUrl.origin !== window.location.origin) return;
        if (targetUrl.pathname.includes('/admin') || targetUrl.pathname.includes('/locale/')) return;

        e.preventDefault();
        window.bhaktiNavigate(targetUrl.href, true);
    });

    window.addEventListener('popstate', () => {
        window.bhaktiNavigate(window.location.href, false);
    });
}
