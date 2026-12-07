<script setup>
/**
 * GlobalToast Component
 * ======================
 * Shows toast notifications globally.
 * Used by the UI store to display success/error/warning/info messages.
 */

import { computed } from 'vue';
import { useUIStore } from '@/stores/ui';
import { CheckCircle2, XCircle, AlertTriangle, Info, X } from '@/components/Icons';

const ui = useUIStore();
const toasts = computed(() => ui.activeToasts);

const typeStyles = {
    success: 'bg-emerald-500 border-emerald-600',
    error: 'bg-red-500 border-red-600',
    warning: 'bg-amber-500 border-amber-600',
    info: 'bg-blue-500 border-blue-600',
};

const typeIcons = {
    success: CheckCircle2,
    error: XCircle,
    warning: AlertTriangle,
    info: Info,
};
</script>

<template>
    <Teleport to="body">
        <div class="fixed top-4 right-4 z-[9999] flex flex-col gap-2 max-w-sm w-full pointer-events-none">
            <TransitionGroup name="toast">
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    :class="[
                        'pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-xl shadow-2xl border text-white backdrop-blur-sm',
                        typeStyles[toast.type] || typeStyles.info
                    ]"
                    :role="toast.type === 'error' || toast.type === 'warning' ? 'alert' : 'status'"
                    :aria-live="toast.type === 'error' ? 'assertive' : 'polite'"
                    aria-atomic="true"
                >
                    <component
                        :is="typeIcons[toast.type] || typeIcons.info"
                        class="w-5 h-5 flex-shrink-0"
                    />
                    <p class="text-sm font-medium flex-1">{{ toast.message }}</p>
                    <button
                        @click="ui.removeToast(toast.id)"
                        class="p-1 rounded-lg hover:bg-white/10 transition-colors focus:ring-2 focus:ring-white/50 focus:outline-none"
                        aria-label="Tutup notifikasi"
                    >
                        <X class="w-4 h-4" aria-hidden="true" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>

<style scoped>
.toast-enter-active {
    animation: toast-in 0.3s ease-out;
}

.toast-leave-active {
    animation: toast-out 0.3s ease-in;
}

@keyframes toast-in {
    from {
        opacity: 0;
        transform: translateX(100%);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes toast-out {
    from {
        opacity: 1;
        transform: translateX(0);
    }
    to {
        opacity: 0;
        transform: translateX(100%);
    }
}
</style>
