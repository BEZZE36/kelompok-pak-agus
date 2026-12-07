/**
 * UI Store (Pinia)
 * =================
 * Manages global UI state: loading, toasts, modals
 */

import { defineStore } from 'pinia';
import { ref, computed } from 'vue';

export const useUIStore = defineStore('ui', () => {
    // ============================================
    // STATE
    // ============================================
    const loading = ref(false);
    const loadingMessage = ref('');
    const toasts = ref([]);
    const toastIdCounter = ref(0);

    // ============================================
    // GETTERS
    // ============================================
    const isLoading = computed(() => loading.value);
    const activeToasts = computed(() => toasts.value.slice(-5)); // Show max 5 toasts

    // ============================================
    // ACTIONS
    // ============================================

    /**
     * Show loading overlay
     */
    function showLoading(message = 'Memuat...') {
        loading.value = true;
        loadingMessage.value = message;
    }

    /**
     * Hide loading overlay
     */
    function hideLoading() {
        loading.value = false;
        loadingMessage.value = '';
    }

    /**
     * Show toast notification
     * @param {string} message - Toast message
     * @param {string} type - 'success' | 'error' | 'warning' | 'info'
     * @param {number} duration - Duration in ms (0 = permanent)
     */
    function showToast(message, type = 'info', duration = 4000) {
        const id = ++toastIdCounter.value;

        toasts.value.push({
            id,
            message,
            type,
            createdAt: Date.now(),
        });

        // Auto remove after duration
        if (duration > 0) {
            setTimeout(() => {
                removeToast(id);
            }, duration);
        }

        return id;
    }

    /**
     * Show success toast
     */
    function success(message, duration = 3000) {
        return showToast(message, 'success', duration);
    }

    /**
     * Show error toast
     */
    function error(message, duration = 5000) {
        return showToast(message, 'error', duration);
    }

    /**
     * Show warning toast
     */
    function warning(message, duration = 4000) {
        return showToast(message, 'warning', duration);
    }

    /**
     * Show info toast
     */
    function info(message, duration = 4000) {
        return showToast(message, 'info', duration);
    }

    /**
     * Remove specific toast
     */
    function removeToast(id) {
        const index = toasts.value.findIndex(t => t.id === id);
        if (index > -1) {
            toasts.value.splice(index, 1);
        }
    }

    /**
     * Clear all toasts
     */
    function clearToasts() {
        toasts.value = [];
    }

    // ============================================
    // REGISTER GLOBAL CALLBACKS
    // ============================================
    // These connect the API service to this store
    if (typeof window !== 'undefined') {
        window.__apiLoadingCallback = (isLoading) => {
            loading.value = isLoading;
        };

        window.__showErrorToast = (message) => {
            error(message);
        };

        window.__showSuccessToast = (message) => {
            success(message);
        };
    }

    return {
        // State
        loading,
        loadingMessage,
        toasts,

        // Getters
        isLoading,
        activeToasts,

        // Actions
        showLoading,
        hideLoading,
        showToast,
        success,
        error,
        warning,
        info,
        removeToast,
        clearToasts,
    };
});
