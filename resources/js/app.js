import './bootstrap';
import { initBhaktiPlayer } from './bhakti-player';
import { initBhaktiRouter } from './bhakti-router';

document.addEventListener('DOMContentLoaded', () => {
    initBhaktiPlayer();
    initBhaktiRouter();
});
