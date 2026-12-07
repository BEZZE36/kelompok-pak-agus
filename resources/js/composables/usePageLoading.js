import { readonly, reactive } from 'vue';

const MIN_SPLASH_TIME = 260; // Smooth minimal display time so the transition is fluid

const state = reactive({
    isLoading: true,
    progress: 30,
    message: 'Menyiapkan pengalaman Lore Lindu',
    error: '',
});

let startedAt = Date.now();
let progressTimer = null;
let finishTimer = null;
let safetyTimer = null;

const clearTimers = () => {
    if (progressTimer) clearInterval(progressTimer);
    if (finishTimer) clearTimeout(finishTimer);
    if (safetyTimer) clearTimeout(safetyTimer);
    progressTimer = null;
    finishTimer = null;
    safetyTimer = null;
};

const startProgressAnimation = () => {
    if (progressTimer) clearInterval(progressTimer);
    progressTimer = setInterval(() => {
        if (state.progress < 90) {
            state.progress += Math.max(2, (90 - state.progress) * 0.2);
        }
    }, 60);
};

export const startPageLoading = (message = 'Menyiapkan halaman...') => {
    clearTimers();
    startedAt = Date.now();
    state.isLoading = true;
    state.progress = 25;
    state.message = message;
    state.error = '';

    startProgressAnimation();

    // Safety timeout: auto-dismiss after 2.5s maximum to never hang
    safetyTimer = setTimeout(() => {
        markRouteReady();
    }, 2500);
};

export const markRouteReady = () => {
    if (!state.isLoading) return;
    if (progressTimer) clearInterval(progressTimer);
    state.progress = 100;

    const elapsed = Date.now() - startedAt;
    const remaining = Math.max(0, MIN_SPLASH_TIME - elapsed);

    finishTimer = setTimeout(() => {
        state.isLoading = false;
        state.progress = 0;
        state.message = '';
        state.error = '';
        clearTimers();
    }, remaining + 220);
};

export const failPageLoading = (message = '') => {
    if (progressTimer) clearInterval(progressTimer);
    state.error = message || 'Gagal memuat data.';
    state.progress = 100;

    finishTimer = setTimeout(() => {
        state.isLoading = false;
        clearTimers();
    }, 1500);
};

export const retryPageLoading = () => window.location.reload();
export const installFetchLoadingTracker = () => {};

// Start initial progress animation on script execution
startProgressAnimation();
// Fallback safety timeout for initial load
safetyTimer = setTimeout(() => {
    markRouteReady();
}, 2500);

export function usePageLoading() {
    return {
        state: readonly(state),
        startLoading: startPageLoading,
        finishLoading: markRouteReady,
        failLoading: failPageLoading,
        retry: retryPageLoading,
        isReady: readonly({ get value() { return !state.isLoading; } }),
        withLoading: async (fetcher) => fetcher(),
        queueAnimation: (animation) => {
            if (typeof animation === 'function') requestAnimationFrame(animation);
        },
    };
}
