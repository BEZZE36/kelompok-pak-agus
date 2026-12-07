<script setup>
/**
 * AdminToast - Premium Modern Toast Notifications
 * Ultra-modern design with glassmorphism, animations, and enhanced UX
 * Types: created (green), updated (blue), deleted (red), error (orange), success, warning, info
 */
import { ref, nextTick, markRaw } from 'vue';
import { CheckCircle, RefreshCw, Trash2, AlertCircle, X, Info, AlertTriangle, Sparkles } from '@/components/Icons';

const toasts = ref([]);
let toastId = 0;

// Toast configuration with enhanced styling
const toastConfig = {
    created: {
        icon: Sparkles,
        title: 'Berhasil Ditambahkan',
        iconBg: 'bg-status-success',
        iconColor: 'text-white',
        accentColor: 'bg-status-success',
        progressBg: 'bg-status-success',
        borderAccent: 'border-l-status-success'
    },
    updated: {
        icon: RefreshCw,
        title: 'Berhasil Diperbarui',
        iconBg: 'bg-status-info',
        iconColor: 'text-white',
        accentColor: 'bg-status-info',
        progressBg: 'bg-status-info',
        borderAccent: 'border-l-status-info'
    },
    deleted: {
        icon: Trash2,
        title: 'Berhasil Dihapus',
        iconBg: 'bg-status-danger',
        iconColor: 'text-white',
        accentColor: 'bg-status-danger',
        progressBg: 'bg-status-danger',
        borderAccent: 'border-l-status-danger'
    },
    success: {
        icon: CheckCircle,
        title: 'Berhasil',
        iconBg: 'bg-status-success',
        iconColor: 'text-white',
        accentColor: 'bg-status-success',
        progressBg: 'bg-status-success',
        borderAccent: 'border-l-status-success'
    },
    error: {
        icon: AlertCircle,
        title: 'Terjadi Kesalahan',
        iconBg: 'bg-status-danger',
        iconColor: 'text-white',
        accentColor: 'bg-status-danger',
        progressBg: 'bg-status-danger',
        borderAccent: 'border-l-status-danger'
    },
    warning: {
        icon: AlertTriangle,
        title: 'Peringatan',
        iconBg: 'bg-status-warning',
        iconColor: 'text-white',
        accentColor: 'bg-status-warning',
        progressBg: 'bg-status-warning',
        borderAccent: 'border-l-status-warning'
    },
    info: {
        icon: Info,
        title: 'Informasi',
        iconBg: 'bg-status-info',
        iconColor: 'text-white',
        accentColor: 'bg-status-info',
        progressBg: 'bg-status-info',
        borderAccent: 'border-l-status-info'
    }
};

const show = (message, type = 'success', duration = 4000) => {
    const id = ++toastId;
    const config = markRaw(toastConfig[type] || toastConfig.success);
    
    toasts.value.push({
        id,
        message,
        type,
        config,
        duration,
        progress: 100,
        isHovered: false
    });
    
    // Start progress animation
    nextTick(() => {
        const interval = setInterval(() => {
            const toast = toasts.value.find(t => t.id === id);
            if (toast) {
                // Pause progress when hovered
                if (!toast.isHovered) {
                    toast.progress -= 100 / (duration / 50);
                }
                if (toast.progress <= 0) {
                    clearInterval(interval);
                    removeToast(id);
                }
            } else {
                clearInterval(interval);
            }
        }, 50);
    });
    
    return id;
};

const removeToast = (id) => {
    toasts.value = toasts.value.filter(t => t.id !== id);
};

const pauseToast = (id) => {
    const toast = toasts.value.find(t => t.id === id);
    if (toast) toast.isHovered = true;
};

const resumeToast = (id) => {
    const toast = toasts.value.find(t => t.id === id);
    if (toast) toast.isHovered = false;
};

// Convenience methods
const success = (msg, duration) => show(msg, 'success', duration);
const error = (msg, duration) => show(msg || 'Terjadi kesalahan', 'error', duration);
const deleted = (msg, duration) => show(msg || 'Item berhasil dihapus', 'deleted', duration);
const created = (msg, duration) => show(msg || 'Item berhasil ditambahkan', 'created', duration);
const updated = (msg, duration) => show(msg || 'Perubahan berhasil disimpan', 'updated', duration);
const warning = (msg, duration) => show(msg, 'warning', duration);
const info = (msg, duration) => show(msg, 'info', duration);

defineExpose({ show, success, error, deleted, created, updated, warning, info });
</script>

<template>
    <Teleport to="body">
        <div class="fixed top-3 right-3 z-[99999] flex flex-col gap-2 pointer-events-none max-w-xs w-full">
            <TransitionGroup
                enter-active-class="transition-all duration-500 ease-out"
                enter-from-class="opacity-0 translate-x-12 scale-90"
                enter-to-class="opacity-100 translate-x-0 scale-100"
                leave-active-class="transition-all duration-300 ease-in"
                leave-from-class="opacity-100 translate-x-0 scale-100"
                leave-to-class="opacity-0 translate-x-12 scale-90"
            >
                <div 
                    v-for="toast in toasts" 
                    :key="toast.id"
                    :role="toast.type === 'error' ? 'alert' : 'status'"
                    @mouseenter="pauseToast(toast.id)"
                    @mouseleave="resumeToast(toast.id)"
                    :class="[
                        'pointer-events-auto relative overflow-hidden rounded-xl',
                        'bg-white/95 backdrop-blur-xl',
                        'shadow-xl border border-gray-100',
                        'border-l-[3px]',
                        toast.config.borderAccent,
                        'transform hover:scale-[1.01] transition-transform duration-200'
                    ]"
                >
                    
                    <!-- Main content -->
                    <div class="relative flex items-center gap-3 p-3">
                        <!-- Icon -->
                        <div class="relative flex-shrink-0">
                            <div :class="[
                                'w-9 h-9 rounded-lg flex items-center justify-center',
                                'shadow-md',
                                toast.config.iconBg
                            ]">
                                <component 
                                    :is="toast.config.icon" 
                                    :class="['w-4 h-4', toast.config.iconColor]" 
                                    stroke-width="2"
                                />
                            </div>
                            <!-- Ping effect -->
                            <div :class="[
                                'absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full',
                                toast.config.accentColor
                            ]"></div>
                        </div>
                        
                        <!-- Text -->
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-gray-900 text-xs tracking-tight">
                                {{ toast.config.title }}
                            </p>
                            <p class="text-gray-500 text-xs mt-0.5 line-clamp-2 leading-relaxed">
                                {{ toast.message }}
                            </p>
                        </div>
                        
                        <!-- Close button -->
                        <button 
                            @click="removeToast(toast.id)"
                            class="close-btn w-6 h-6 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all duration-200 flex-shrink-0 group"
                        >
                            <X class="w-3.5 h-3.5 group-hover:rotate-90 transition-transform duration-200" />
                        </button>
                    </div>
                    
                    <!-- Progress bar -->
                    <div class="absolute bottom-0 left-0 right-0 h-0.5 bg-gray-100">
                        <div 
                            :class="[
                                'h-full transition-all duration-50 ease-linear',
                                toast.config.progressBg
                            ]"
                            :style="{ width: `${toast.progress}%` }"
                        >
                        </div>
                    </div>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>

<style scoped>
/* Progress bar shimmer effect */
.progress-shimmer {
    animation: shimmer 1s infinite;
}

@keyframes shimmer {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(100%);
    }
}

/* Close button animation */
.close-btn:hover {
    transform: scale(1.1);
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
</style>
