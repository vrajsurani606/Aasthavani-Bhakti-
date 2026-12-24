import Hls from 'hls.js';

const STORAGE_KEY = 'bhakti_player_state_v2';
const RECENT_KEY = 'bhakti_recent_tracks_v2';

function formatTime(sec) {
    if (!Number.isFinite(sec) || sec < 0) return '0:00';
    const total = Math.floor(sec);
    const hrs = Math.floor(total / 3600);
    const mins = Math.floor((total % 3600) / 60);
    const secs = total % 60;
    if (hrs > 0) {
        return `${hrs}:${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
    }
    return `${mins}:${String(secs).padStart(2, '0')}`;
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function getBaseUrl(path) {
    const base = window.__BHAKTI_CONFIG__?.baseUrl || '';
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    return `${base.replace(/\/$/, '')}/${path.replace(/^\//, '')}`;
}

export function showToast(message, type = 'info') {
    const stack = document.getElementById('bhaktiToastStack');
    if (!stack) return;
    const toast = document.createElement('div');
    toast.className = 'bhakti-toast';
    const dotColor = type === 'error' ? '#EF4444' : type === 'success' ? '#10B981' : '#F59E0B';
    toast.innerHTML = `<span style="width:8px;height:8px;border-radius:50%;background:${dotColor};flex-shrink:0;"></span><span></span>`;
    toast.querySelector('span:last-child').textContent = message;
    stack.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.25s ease';
        setTimeout(() => toast.remove(), 260);
    }, 3000);
}

class BhaktiPlayerEngine {
    constructor() {
        this.audio = document.getElementById('globalAudioEl') || new Audio();
        this.audio.preload = 'metadata';

        this.state = {
            queue: [],
            index: -1,
            shuffle: false,
            repeat: 'off', // off | all | one
            volume: 0.85,
            muted: false,
            speed: 1,
            position: 0,
            favorites: new Set(window.__BHAKTI_CONFIG__?.favoriteTrackIds || []),
        };

        this.lastProgressSync = 0;
        this.drawerMode = null; // null | 'queue' | 'lyrics'
        this.pendingPlaylistTrackId = null;
        this.mode = 'audio'; // 'audio' | 'video'
        this.videoState = null;
        this.popupHls = null;
        this.popupVisible = false;
        this.popupMinimized = false;

        this.restoreState();
        this.bindAudioEvents();
        this.bindPopupVideoEvents();
        this.bindUiControls();
        this.bindKeyboardShortcuts();
        this.renderAll();
    }

    get currentTrack() {
        if (this.state.index >= 0 && this.state.index < this.state.queue.length) {
            return this.state.queue[this.state.index];
        }
        return null;
    }

    restoreState() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return;
            const saved = JSON.parse(raw);
            if (Array.isArray(saved.queue) && saved.queue.length) {
                this.state.queue = saved.queue;
                this.state.index = Math.min(Math.max(0, saved.index ?? 0), saved.queue.length - 1);
            }
            this.state.shuffle = Boolean(saved.shuffle);
            this.state.repeat = ['off', 'all', 'one'].includes(saved.repeat) ? saved.repeat : 'off';
            this.state.volume = typeof saved.volume === 'number' ? Math.min(1, Math.max(0, saved.volume)) : 0.85;
            this.state.muted = Boolean(saved.muted);
            this.state.speed = [0.75, 1, 1.25, 1.5].includes(saved.speed) ? saved.speed : 1;
            this.state.position = typeof saved.position === 'number' ? saved.position : 0;

            this.audio.volume = this.state.muted ? 0 : this.state.volume;
            this.audio.playbackRate = this.state.speed;

            const track = this.currentTrack;
            if (track?.audio_url) {
                this.attachAudioSource(track.audio_url, false, this.state.position > 0 ? this.state.position : 0);
                if (saved.popupVisible) {
                    this.showPopup(Boolean(saved.popupMinimized));
                }
            }
        } catch {
            // Ignore malformed local storage
        }
    }

    saveState() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                queue: this.state.queue.slice(0, 80),
                index: this.state.index,
                shuffle: this.state.shuffle,
                repeat: this.state.repeat,
                volume: this.state.volume,
                muted: this.state.muted,
                speed: this.state.speed,
                position: Math.floor(this.audio.currentTime || this.state.position || 0),
                popupVisible: Boolean(this.popupVisible && this.mode === 'audio'),
                popupMinimized: Boolean(this.popupMinimized),
            }));
        } catch {
            // Ignore quota errors
        }
    }

    recordRecent(track) {
        if (!track || !track.id) return;
        try {
            const list = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
            const filtered = [track, ...list.filter(item => item.id !== track.id)].slice(0, 20);
            localStorage.setItem(RECENT_KEY, JSON.stringify(filtered));
            document.dispatchEvent(new CustomEvent('bhakti:recent-updated', { detail: filtered }));
        } catch {
            // Ignore
        }
    }

    bindAudioEvents() {
        this.audio.addEventListener('play', () => this.updatePlaybackUI());
        this.audio.addEventListener('pause', () => {
            this.saveState();
            this.updatePlaybackUI();
        });
        this.audio.addEventListener('waiting', () => this.setLoading(true));
        this.audio.addEventListener('canplay', () => this.setLoading(false));
        this.audio.addEventListener('loadedmetadata', () => {
            this.setLoading(false);
            this.updateProgressUI();
        });
        this.audio.addEventListener('timeupdate', () => {
            this.updateProgressUI();
            const now = Date.now();
            if (now - this.lastProgressSync > 10000) {
                this.lastProgressSync = now;
                this.saveState();
                this.syncServerProgress();
            }
        });
        this.audio.addEventListener('ended', () => {
            this.syncServerProgress(true);
            if (this.state.repeat === 'one') {
                this.audio.currentTime = 0;
                this.audio.play().catch(() => {});
                return;
            }
            this.next(true);
        });
        this.audio.addEventListener('error', () => {
            this.setLoading(false);
            showToast('Audio stream could not be loaded. Trying next track...', 'error');
        });
    }

    bindPopupVideoEvents() {
        const videoEl = document.getElementById('popupVideoEl');
        if (!videoEl) return;
        videoEl.addEventListener('play', () => this.updatePlaybackUI());
        videoEl.addEventListener('pause', () => this.updatePlaybackUI());
        videoEl.addEventListener('ended', () => this.updatePlaybackUI());
    }

    showPopup(minimized = false) {
        this.popupVisible = true;
        this.popupMinimized = Boolean(minimized);
        const card = document.getElementById('floatingPlayerPopup');
        if (card) {
            card.classList.add('is-visible');
            card.classList.toggle('is-minimized', this.popupMinimized);
        }
        const minIcon = document.getElementById('popupMinIcon');
        if (minIcon) {
            minIcon.setAttribute('data-lucide', this.popupMinimized ? 'chevron-up' : 'chevron-down');
            window.dispatchEvent(new CustomEvent('bhakti:rehydrate-icons'));
        }
    }

    toggleMinimizePopup() {
        if (!this.popupVisible) return;
        this.showPopup(!this.popupMinimized);
    }

    closePopup() {
        this.popupVisible = false;
        this.popupMinimized = false;
        this.audio.pause();
        this.stopVideoPopup();
        const card = document.getElementById('floatingPlayerPopup');
        card?.classList.remove('is-visible', 'is-minimized');
        this.updatePlaybackUI();
        this.saveState();
    }

    startVideoPopup(meta) {
        if (!meta?.src) return;
        const videoEl = document.getElementById('popupVideoEl');
        if (!videoEl) return;

        // Pause music before showing active video popup
        if (!this.audio.paused) {
            this.audio.pause();
        }
        if (this.popupHls) {
            this.popupHls.destroy();
            this.popupHls = null;
        }

        this.mode = 'video';
        this.videoState = meta;

        const src = meta.src;
        const seekTarget = Number(meta.currentTime || 0);
        if (src.includes('.m3u8') && Hls.isSupported()) {
            this.popupHls = new Hls();
            this.popupHls.loadSource(src);
            this.popupHls.attachMedia(videoEl);
            this.popupHls.on(Hls.Events.MANIFEST_PARSED, () => {
                if (seekTarget > 0) videoEl.currentTime = seekTarget;
                videoEl.play().catch(() => {});
            });
        } else {
            videoEl.src = src;
            videoEl.addEventListener('loadedmetadata', () => {
                if (seekTarget > 0 && seekTarget < (videoEl.duration || Infinity)) {
                    videoEl.currentTime = seekTarget;
                }
                videoEl.play().catch(() => {});
            }, { once: true });
            videoEl.play().catch(() => {});
        }
        if (meta.poster) videoEl.poster = meta.poster;

        this.syncPopupModeUI();
        this.showPopup(false);
        this.updatePlaybackUI();
    }

    stopVideoPopup() {
        const videoEl = document.getElementById('popupVideoEl');
        if (this.popupHls) {
            this.popupHls.destroy();
            this.popupHls = null;
        }
        if (videoEl) {
            videoEl.pause();
            videoEl.removeAttribute('src');
            videoEl.load();
        }
        this.mode = 'audio';
        this.videoState = null;
        this.syncPopupModeUI();
    }

    syncPopupModeUI() {
        const isVideo = this.mode === 'video' && Boolean(this.videoState);
        document.getElementById('popupVideoWrap')?.classList.toggle('!hidden', !isVideo);
        document.getElementById('popupAudioControlsWrap')?.classList.toggle('!hidden', isVideo);
        document.querySelectorAll('[data-audio-only-ctl]').forEach(el => {
            el.classList.toggle('!hidden', isVideo);
        });

        const liveBadge = document.getElementById('popupLiveBadge');
        if (liveBadge) liveBadge.classList.toggle('!hidden', !(isVideo && this.videoState?.isLive));

        const fullLink = document.getElementById('popupVideoFullLink');
        if (fullLink) {
            fullLink.classList.toggle('!hidden', !(isVideo && this.videoState?.watchUrl));
            if (this.videoState?.watchUrl) fullLink.href = this.videoState.watchUrl;
        }

        const label = document.getElementById('popupStatusLabel');
        if (label) {
            label.textContent = isVideo ? (this.videoState?.isLive ? 'Live Stream' : 'Now Watching') : 'Now Playing';
        }

        if (isVideo) {
            document.querySelectorAll('[data-player-title]').forEach(el => { el.textContent = this.videoState.title || 'Bhakti Video'; });
            document.querySelectorAll('[data-player-artist]').forEach(el => { el.textContent = this.videoState.artist || 'Aasthavani'; });
            if (this.videoState.poster) {
                document.querySelectorAll('[data-player-art]').forEach(el => { el.src = this.videoState.poster; });
            }
        }
    }

    toggleActiveMedia() {
        if (this.mode === 'video') {
            const videoEl = document.getElementById('popupVideoEl');
            if (!videoEl) return;
            if (videoEl.paused) videoEl.play().catch(() => {});
            else videoEl.pause();
            return;
        }
        this.togglePlay();
    }

    handlePopupThumbClick() {
        if (this.mode === 'video' && this.videoState?.watchUrl) {
            window.bhaktiNavigate?.(this.videoState.watchUrl);
            return;
        }
        this.openExpanded();
    }

    bindUiControls() {
        document.addEventListener('click', (e) => {
            const playBtn = e.target.closest('[data-play-track]');
            if (playBtn) {
                e.preventDefault();
                e.stopPropagation();
                try {
                    const track = JSON.parse(playBtn.dataset.playTrack);
                    const queueAttr = playBtn.closest('[data-track-list]')?.dataset.trackList;
                    if (queueAttr) {
                        const list = JSON.parse(queueAttr);
                        const idx = list.findIndex(t => t.id === track.id);
                        this.playQueue(list, idx >= 0 ? idx : 0);
                    } else {
                        this.playTrack(track);
                    }
                } catch {
                    showToast('Unable to start track playback.', 'error');
                }
                return;
            }

            const queueBtn = e.target.closest('[data-play-queue]');
            if (queueBtn) {
                e.preventDefault();
                try {
                    const list = JSON.parse(queueBtn.dataset.playQueue);
                    const shuffle = queueBtn.dataset.shuffle === '1';
                    if (Array.isArray(list) && list.length) {
                        this.state.shuffle = shuffle;
                        const startIndex = shuffle ? Math.floor(Math.random() * list.length) : 0;
                        this.playQueue(list, startIndex);
                    }
                } catch {
                    showToast('No playable tracks found.', 'error');
                }
                return;
            }

            const enqueueBtn = e.target.closest('[data-enqueue-track]');
            if (enqueueBtn) {
                e.preventDefault();
                e.stopPropagation();
                try {
                    const track = JSON.parse(enqueueBtn.dataset.enqueueTrack);
                    this.enqueue(track);
                } catch {}
                return;
            }

            const favBtn = e.target.closest('[data-fav-toggle]');
            if (favBtn) {
                e.preventDefault();
                e.stopPropagation();
                const type = favBtn.dataset.favType || 'audio_track';
                const id = Number(favBtn.dataset.favToggle);
                this.toggleFavorite(type, id, favBtn);
                return;
            }

            const addPlBtn = e.target.closest('[data-add-to-playlist]');
            if (addPlBtn) {
                e.preventDefault();
                e.stopPropagation();
                this.openPlaylistPicker(Number(addPlBtn.dataset.addToPlaylist));
            }
        });
    }

    bindKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            const tag = document.activeElement?.tagName?.toLowerCase();
            if (['input', 'textarea', 'select'].includes(tag) || document.activeElement?.isContentEditable) {
                return;
            }
            if ((e.code === 'Enter' || e.code === 'Space') && document.activeElement?.matches?.('[role="button"][data-play-track]')) {
                e.preventDefault();
                document.activeElement.click();
                return;
            }
            if (e.code === 'Space' && this.currentTrack) {
                e.preventDefault();
                this.togglePlay();
            } else if (e.code === 'ArrowRight' && e.shiftKey && this.currentTrack) {
                this.seekTo((this.audio.currentTime || 0) + 10);
            } else if (e.code === 'ArrowLeft' && e.shiftKey && this.currentTrack) {
                this.seekTo(Math.max(0, (this.audio.currentTime || 0) - 10));
            } else if (e.key.toLowerCase() === 'm' && this.currentTrack) {
                this.toggleMute();
            } else if (e.key.toLowerCase() === 'l' && this.currentTrack) {
                this.toggleDrawer('lyrics');
            }
        });
    }

    playTrack(track) {
        if (!track) {
            showToast('Audio track not found.', 'error');
            return;
        }
        if (track.is_locked || !track.audio_url) {
            if (typeof window.openVipPaywallModal === 'function') {
                window.openVipPaywallModal(track);
            } else {
                showToast('VIP Membership required. Unlock full audio access on Plans & Pricing.', 'info');
            }
            return;
        }
        const existingIdx = this.state.queue.findIndex(t => t.id === track.id);
        if (existingIdx >= 0) {
            this.state.index = existingIdx;
        } else {
            this.state.queue.splice(this.state.index + 1, 0, track);
            this.state.index = this.state.index + 1;
        }
        this.loadAndPlayCurrent();
    }

    playQueue(list, startIndex = 0) {
        const items = list || [];
        const playable = items.filter(t => t && !t.is_locked && t.audio_url);
        if (!playable.length) {
            if (items.length && typeof window.openVipPaywallModal === 'function') {
                window.openVipPaywallModal(items[0]);
            } else {
                showToast('VIP Membership required to listen to this collection.', 'info');
            }
            return;
        }
        this.state.queue = playable;
        this.state.index = Math.min(Math.max(0, startIndex), playable.length - 1);
        this.loadAndPlayCurrent();
    }

    enqueue(track) {
        if (!track) return;
        if (track.is_locked || !track.audio_url) {
            if (typeof window.openVipPaywallModal === 'function') {
                window.openVipPaywallModal(track);
            } else {
                showToast('VIP Membership required to queue this premium track.', 'info');
            }
            return;
        }
        if (!this.state.queue.some(t => t.id === track.id)) {
            this.state.queue.push(track);
        }
        if (this.state.index === -1) {
            this.state.index = 0;
            this.loadAndPlayCurrent();
            return;
        }
        this.saveState();
        this.renderDrawer();
        showToast(`Added "${track.title}" to queue`, 'success');
    }

    attachAudioSource(url, autoPlay = true, resumePos = 0) {
        if (this.audioHls) {
            try { this.audioHls.destroy(); } catch {}
            this.audioHls = null;
        }
        const isHls = typeof url === 'string' && url.includes('.m3u8');
        if (isHls && Hls.isSupported()) {
            this.audioHls = new Hls();
            this.audioHls.loadSource(url);
            this.audioHls.attachMedia(this.audio);
            this.audioHls.on(Hls.Events.MANIFEST_PARSED, () => {
                if (resumePos > 0 && resumePos < (this.audio.duration || Infinity)) {
                    this.audio.currentTime = resumePos;
                }
                if (autoPlay) {
                    this.audio.play().catch(() => this.setLoading(false));
                }
            });
            this.audioHls.on(Hls.Events.ERROR, (_, data) => {
                if (data?.fatal) this.setLoading(false);
            });
        } else {
            this.audio.src = url;
            if (resumePos > 0) {
                this.audio.addEventListener('loadedmetadata', () => {
                    if (resumePos < (this.audio.duration || Infinity)) {
                        this.audio.currentTime = resumePos;
                    }
                }, { once: true });
            }
            if (autoPlay) {
                this.audio.play().catch(() => this.setLoading(false));
            }
        }
    }

    loadAndPlayCurrent() {
        const track = this.currentTrack;
        if (!track) return;
        this.stopVideoPopup();
        this.setLoading(true);
        this.audio.playbackRate = this.state.speed;
        this.attachAudioSource(track.audio_url, true, 0);
        this.showPopup(false);
        this.recordRecent(track);
        this.saveState();
        this.renderAll();
        this.updateMediaSession(track);
        this.syncServerProgress();
    }

    togglePlay() {
        if (!this.currentTrack) return;
        this.stopVideoPopup();
        this.showPopup(this.popupMinimized);
        if (this.audio.paused) {
            this.audio.play().catch(() => showToast('Tap Play again to start audio.', 'info'));
        } else {
            this.audio.pause();
        }
    }

    prev() {
        if (!this.state.queue.length) return;
        if ((this.audio.currentTime || 0) > 4) {
            this.audio.currentTime = 0;
            return;
        }
        this.state.index = this.state.index > 0 ? this.state.index - 1 : this.state.queue.length - 1;
        this.loadAndPlayCurrent();
    }

    next(autoEnded = false) {
        if (!this.state.queue.length) return;
        if (this.state.shuffle && this.state.queue.length > 1) {
            let nextIdx = this.state.index;
            while (nextIdx === this.state.index) {
                nextIdx = Math.floor(Math.random() * this.state.queue.length);
            }
            this.state.index = nextIdx;
        } else if (this.state.index < this.state.queue.length - 1) {
            this.state.index += 1;
        } else if (this.state.repeat === 'all' || !autoEnded) {
            this.state.index = 0;
        } else {
            this.updatePlaybackUI();
            return;
        }
        this.loadAndPlayCurrent();
    }

    seekPercent(pct) {
        if (!this.audio.duration) return;
        this.audio.currentTime = (Math.min(100, Math.max(0, pct)) / 100) * this.audio.duration;
        this.updateProgressUI();
    }

    seekTo(seconds) {
        if (!this.audio.duration) return;
        this.audio.currentTime = Math.min(this.audio.duration, Math.max(0, seconds));
        this.updateProgressUI();
    }

    setVolume(val) {
        this.state.volume = Math.min(1, Math.max(0, Number(val)));
        this.state.muted = this.state.volume === 0;
        this.audio.volume = this.state.muted ? 0 : this.state.volume;
        this.saveState();
        this.updateVolumeUI();
    }

    toggleMute() {
        this.state.muted = !this.state.muted;
        this.audio.volume = this.state.muted ? 0 : (this.state.volume || 0.8);
        this.saveState();
        this.updateVolumeUI();
    }

    toggleShuffle() {
        this.state.shuffle = !this.state.shuffle;
        this.saveState();
        this.updateModeButtons();
        showToast(this.state.shuffle ? 'Shuffle enabled' : 'Shuffle disabled');
    }

    cycleRepeat() {
        const order = ['off', 'all', 'one'];
        this.state.repeat = order[(order.indexOf(this.state.repeat) + 1) % order.length];
        this.saveState();
        this.updateModeButtons();
        const labels = { off: 'Repeat off', all: 'Repeat all', one: 'Repeat current track' };
        showToast(labels[this.state.repeat]);
    }

    cycleSpeed() {
        const speeds = [0.75, 1, 1.25, 1.5];
        this.state.speed = speeds[(speeds.indexOf(this.state.speed) + 1) % speeds.length];
        this.audio.playbackRate = this.state.speed;
        this.saveState();
        this.updateModeButtons();
    }

    removeFromQueue(idx) {
        if (idx < 0 || idx >= this.state.queue.length) return;
        this.state.queue.splice(idx, 1);
        if (!this.state.queue.length) {
            this.audio.pause();
            this.audio.removeAttribute('src');
            this.state.index = -1;
        } else if (idx < this.state.index) {
            this.state.index -= 1;
        } else if (idx === this.state.index) {
            this.state.index = Math.min(this.state.index, this.state.queue.length - 1);
            this.loadAndPlayCurrent();
            return;
        }
        this.saveState();
        this.renderAll();
    }

    clearQueue() {
        const current = this.currentTrack;
        this.state.queue = current ? [current] : [];
        this.state.index = current ? 0 : -1;
        this.saveState();
        this.renderDrawer();
    }

    openExpanded() {
        if (!this.currentTrack) {
            showToast('Select a bhajan or aarti to open the player.');
            return;
        }
        document.getElementById('expandedPlayer')?.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    closeExpanded() {
        document.getElementById('expandedPlayer')?.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    toggleDrawer(mode) {
        const drawer = document.getElementById('playerSideDrawer');
        if (!drawer) return;
        if (this.drawerMode === mode && drawer.classList.contains('is-open')) {
            drawer.classList.remove('is-open');
            this.drawerMode = null;
        } else {
            this.drawerMode = mode;
            drawer.classList.add('is-open');
            this.renderDrawer();
        }
        this.updateModeButtons();
    }

    closeDrawer() {
        document.getElementById('playerSideDrawer')?.classList.remove('is-open');
        this.drawerMode = null;
        this.updateModeButtons();
    }

    setLoading(isLoading) {
        document.querySelectorAll('[data-player-loading]').forEach(el => {
            el.style.display = isLoading ? 'inline-flex' : 'none';
        });
    }

    updateMediaSession(track) {
        if (!('mediaSession' in navigator) || !track) return;
        try {
            navigator.mediaSession.metadata = new MediaMetadata({
                title: track.title || 'Aasthavani',
                artist: track.artist || 'Aasthavani',
                album: track.album || 'Sacred Devotional Audio',
                artwork: track.thumbnail ? [{ src: track.thumbnail, sizes: '512x512', type: 'image/jpeg' }] : [],
            });
            navigator.mediaSession.setActionHandler('play', () => this.togglePlay());
            navigator.mediaSession.setActionHandler('pause', () => this.togglePlay());
            navigator.mediaSession.setActionHandler('previoustrack', () => this.prev());
            navigator.mediaSession.setActionHandler('nexttrack', () => this.next());
        } catch {}
    }

    async syncServerProgress(completed = false) {
        const track = this.currentTrack;
        if (!track || !window.__BHAKTI_CONFIG__?.isAuthenticated) return;
        const pos = Math.floor(this.audio.currentTime || 0);
        const total = Math.floor(this.audio.duration || track.duration_seconds || 0);
        try {
            await fetch(getBaseUrl('/web/playback/progress'), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({
                    media_type: 'audio',
                    media_id: track.id,
                    position_seconds: completed && total > 0 ? total : pos,
                    total_seconds: total,
                }),
            });
        } catch {}
    }

    async toggleFavorite(type, id, btn = null) {
        if (!id) return;
        if (!window.__BHAKTI_CONFIG__?.isAuthenticated) {
            showToast('Please login with OTP to save favorites.');
            window.openLoginModal?.();
            return;
        }
        try {
            const res = await fetch(getBaseUrl('/web/favorites/toggle'), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ favoritable_type: type, favoritable_id: id }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                if (type === 'audio_track') {
                    if (data.is_favorite) this.state.favorites.add(id);
                    else this.state.favorites.delete(id);
                }
                document.querySelectorAll(`[data-fav-toggle="${id}"][data-fav-type="${type}"]`).forEach(el => {
                    el.classList.toggle('is-active', Boolean(data.is_favorite));
                    el.setAttribute('aria-pressed', data.is_favorite ? 'true' : 'false');
                });
                this.updateFavoriteButton();
                showToast(data.is_favorite ? 'Saved to your favorites' : 'Removed from favorites', 'success');
            }
        } catch {
            showToast('Could not update favorite.', 'error');
        }
    }

    openPlaylistPicker(trackId) {
        if (!window.__BHAKTI_CONFIG__?.isAuthenticated) {
            showToast('Please login with OTP to add songs to playlists.');
            window.openLoginModal?.();
            return;
        }
        this.pendingPlaylistTrackId = trackId;
        const modal = document.getElementById('addToPlaylistModal');
        if (modal) modal.classList.add('is-open');
    }

    async addTrackToPlaylist(playlistId) {
        if (!this.pendingPlaylistTrackId) return;
        try {
            const res = await fetch(getBaseUrl(`/playlists/${playlistId}/tracks`), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ audio_track_id: this.pendingPlaylistTrackId }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                document.getElementById('addToPlaylistModal')?.classList.remove('is-open');
                showToast(data.message || 'Added to playlist', 'success');
            } else {
                showToast(data.message || 'Could not add track.', 'error');
            }
        } catch {
            showToast('Failed to add to playlist.', 'error');
        }
    }

    renderAll() {
        this.renderTrackInfo();
        this.updatePlaybackUI();
        this.updateProgressUI();
        this.updateVolumeUI();
        this.updateModeButtons();
        this.updateFavoriteButton();
        this.renderDrawer();
    }

    renderTrackInfo() {
        if (this.mode === 'video' && this.videoState) {
            this.syncPopupModeUI();
            return;
        }
        this.syncPopupModeUI();
        const track = this.currentTrack;
        const fallbackImg = window.__BHAKTI_CONFIG__?.defaultCover || '/images/art/aarti-thali.jpg';
        const title = track?.title || 'Select a Bhajan or Aarti';
        const artist = track?.artist || 'Aasthavani';
        const art = track?.thumbnail || fallbackImg;

        document.querySelectorAll('[data-player-title]').forEach(el => { el.textContent = title; });
        document.querySelectorAll('[data-player-artist]').forEach(el => { el.textContent = artist; });
        document.querySelectorAll('[data-player-art]').forEach(el => { el.src = art; });

        const expBackdrop = document.getElementById('expandedBackdrop');
        if (expBackdrop) expBackdrop.style.backgroundImage = `url('${art}')`;

        const expLyrics = document.getElementById('expandedLyricsBody');
        if (expLyrics) {
            expLyrics.textContent = track?.lyrics || 'Lyrics for this devotional track will appear here when available.';
        }

        document.querySelectorAll('[data-track-row-id]').forEach(row => {
            const rid = Number(row.dataset.trackRowId);
            row.classList.toggle('is-playing', Boolean(track && rid === track.id));
        });
    }

    updatePlaybackUI() {
        const videoEl = document.getElementById('popupVideoEl');
        const playing = this.mode === 'video'
            ? Boolean(videoEl && !videoEl.paused)
            : Boolean(this.currentTrack && !this.audio.paused);
        document.querySelectorAll('[data-player-play-icon]').forEach(el => {
            el.style.display = playing ? 'none' : 'inline-flex';
        });
        document.querySelectorAll('[data-player-pause-icon]').forEach(el => {
            el.style.display = playing ? 'inline-flex' : 'none';
        });
        document.querySelectorAll('[data-eq-bars]').forEach(el => {
            el.classList.toggle('is-paused', !playing);
        });
    }

    updateProgressUI() {
        const current = this.audio.currentTime || 0;
        const duration = this.audio.duration || this.currentTrack?.duration_seconds || 0;
        const pct = duration > 0 ? Math.min(100, (current / duration) * 100) : 0;

        document.querySelectorAll('[data-player-current]').forEach(el => { el.textContent = formatTime(current); });
        document.querySelectorAll('[data-player-duration]').forEach(el => { el.textContent = formatTime(duration); });
        document.querySelectorAll('[data-player-seek]').forEach(el => {
            el.value = String(pct);
            el.style.setProperty('--slider-pct', `${pct}%`);
        });
    }

    updateVolumeUI() {
        const val = this.state.muted ? 0 : this.state.volume;
        document.querySelectorAll('[data-player-volume]').forEach(el => {
            el.value = String(val);
            el.style.setProperty('--slider-pct', `${Math.round(val * 100)}%`);
        });
        document.querySelectorAll('[data-player-mute-btn]').forEach(el => {
            el.classList.toggle('is-active', this.state.muted);
        });
    }

    updateModeButtons() {
        document.querySelectorAll('[data-player-shuffle]').forEach(el => el.classList.toggle('is-active', this.state.shuffle));
        document.querySelectorAll('[data-player-repeat]').forEach(el => {
            el.classList.toggle('is-active', this.state.repeat !== 'off');
            el.dataset.repeatMode = this.state.repeat;
        });
        document.querySelectorAll('[data-player-speed]').forEach(el => { el.textContent = `${this.state.speed}x`; });
        document.querySelectorAll('[data-drawer-tab]').forEach(el => {
            el.classList.toggle('is-active', el.dataset.drawerTab === this.drawerMode);
        });
    }

    updateFavoriteButton() {
        const track = this.currentTrack;
        const isFav = Boolean(track && this.state.favorites.has(track.id));
        document.querySelectorAll('[data-player-fav]').forEach(el => {
            el.classList.toggle('is-active', isFav);
        });
    }

    renderDrawer() {
        const body = document.getElementById('playerDrawerBody');
        const heading = document.getElementById('playerDrawerTitle');
        if (!body || !heading) return;

        if (this.drawerMode === 'lyrics') {
            heading.textContent = 'Lyrics & Slokas';
            const lyrics = this.currentTrack?.lyrics;
            body.innerHTML = lyrics
                ? `<div class="whitespace-pre-line text-sm leading-7 text-ink font-medium"></div>`
                : `<div class="text-sm text-ink-muted py-8 text-center">No lyrics available for the current track yet.</div>`;
            if (lyrics) body.querySelector('div').textContent = lyrics;
            return;
        }

        heading.textContent = `Up Next (${this.state.queue.length})`;
        if (!this.state.queue.length) {
            body.innerHTML = `<div class="text-sm text-ink-muted py-8 text-center">Your queue is empty. Tap play on any bhajan or aarti.</div>`;
            return;
        }

        body.innerHTML = '';
        this.state.queue.forEach((item, idx) => {
            const row = document.createElement('div');
            const active = idx === this.state.index;
            row.className = `flex items-center gap-3 p-2.5 rounded-xl cursor-pointer transition ${active ? 'badge-soft !rounded-xl !p-2.5' : 'hover:bg-amber-500/10'}`;
            row.innerHTML = `
                <img src="${item.thumbnail || '/images/art/krishna-flute.jpg'}" alt="" class="w-10 h-10 rounded-lg object-cover shrink-0">
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-semibold truncate ${active ? 'text-accent' : 'text-ink'}"></div>
                    <div class="text-xs text-ink-muted truncate"></div>
                </div>
                <button type="button" class="text-ink-muted hover:text-red-500 p-1" title="Remove">&times;</button>
            `;
            row.querySelector('.text-sm').textContent = item.title;
            row.querySelector('.text-xs').textContent = item.artist || 'Aasthavani';
            row.addEventListener('click', (e) => {
                if (e.target.tagName === 'BUTTON') {
                    e.stopPropagation();
                    this.removeFromQueue(idx);
                    return;
                }
                this.state.index = idx;
                this.loadAndPlayCurrent();
            });
            body.appendChild(row);
        });
    }
}

export function initBhaktiPlayer() {
    if (!window.BhaktiPlayer) {
        window.BhaktiPlayer = new BhaktiPlayerEngine();
        window.showBhaktiToast = showToast;
    }
    return window.BhaktiPlayer;
}
