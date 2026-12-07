/**
 * Main Application Entry Point
 * Pure Vue Router SPA - Inertia.js fully removed
 */
import './bootstrap';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';

// Plugins
import ImageFallbackPlugin from './plugins/imageFallback';

// PWA Service Worker - auto-update silently (no blocking confirm for INP)
import { registerSW } from 'virtual:pwa-register';
const updateSW = registerSW({
    onNeedRefresh() { updateSW(true); },
    onOfflineReady() {},
});

// Purge API caches created by older service workers; they may contain an HTML
// fallback that would otherwise be parsed as JSON on a later visit.
if ('caches' in window) {
    Promise.all(['api-cache', 'encyclopedia-data'].map((name) => caches.delete(name))).catch(() => {});
}

// Global Components
import AppImage from './components/UI/AppImage.vue';

// Create Vue app
const app = createApp(App);

// Create Pinia store
const pinia = createPinia();

// Use plugins
app.use(pinia);
app.use(router);
app.use(ImageFallbackPlugin);

// Register global components
app.component('AppImage', AppImage);

// ============================================
// GLOBAL ERROR HANDLER
// Catches unhandled Vue component errors
// ============================================
app.config.errorHandler = (err, instance, info) => {
    if (import.meta.env.DEV) console.error(`[Vue Error] ${info}:`, err);
    // Silently ignore in prod to avoid console errors (lighthouse errors-in-console)
};

// Catch unhandled promise rejections globally
window.addEventListener('unhandledrejection', (event) => {
    // Only show toast for non-cancelled requests
    if (event.reason?.name === 'CanceledError' || event.reason?.code === 'ERR_CANCELED') {
        return;
    }
    console.error('[Unhandled Rejection]:', event.reason);
});

// Mount app
app.mount('#app');

// Global image fallback (lightweight, no MutationObserver)
const FALLBACK_IMAGE = '/assets/no-image.svg';
document.addEventListener('error', (event) => {
    const t = event.target;
    if (t.tagName === 'IMG' && t.src !== FALLBACK_IMAGE && !t.dataset.fallbackApplied) {
        t.dataset.fallbackApplied = 'true';
        t.src = FALLBACK_IMAGE;
    }
}, true);
// Fix empty src on initial load only (avoid continuous observer)
function fixEmptyImages() {
    document.querySelectorAll('img').forEach(img => {
        if (!img.getAttribute('src') || img.src.endsWith('/null') || img.src.endsWith('/undefined') || img.src === window.location.href) {
            if (!img.dataset.fallbackApplied) {
                img.dataset.fallbackApplied = 'true';
                img.src = FALLBACK_IMAGE;
            }
        }
    });
}
if (document.readyState === 'complete') fixEmptyImages();
else window.addEventListener('load', fixEmptyImages, { once: true });
