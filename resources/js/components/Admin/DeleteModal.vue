<script setup>
/**
 * DeleteModal - Premium Delete Confirmation
 * Ultra-modern design with glassmorphism, animations, and enhanced UX
 */
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Trash2, X, AlertTriangle, Info, Shield } from '@/components/Icons';

const props = defineProps({
    title: { type: String, default: 'Hapus Item?' },
    description: { type: String, default: 'Tindakan ini tidak dapat dibatalkan.' },
    message: { type: String, default: '' }, // Alias for description
    confirmText: { type: String, default: 'Hapus' },
    cancelText: { type: String, default: 'Batal' },
    warningMessage: { type: String, default: 'Data yang dihapus tidak dapat dikembalikan.' },
    itemType: { type: String, default: 'item' } // destinasi, flora, fauna, dll
});

const emit = defineEmits(['confirm', 'cancel']);

const visible = ref(false);
const processing = ref(false);
const itemData = ref(null);
const closeHovered = ref(false);
const deleteProgress = ref(0);
let progressInterval = null;

const open = (data = null) => {
    itemData.value = data;
    visible.value = true;
    processing.value = false;
    deleteProgress.value = 0;
};

const close = () => {
    if (processing.value) return;
    visible.value = false;
    setTimeout(() => {
        processing.value = false;
        itemData.value = null;
        deleteProgress.value = 0;
    }, 300);
};

// Force close - called after successful deletion
const forceClose = () => {
    if (progressInterval) {
        clearInterval(progressInterval);
        progressInterval = null;
    }
    visible.value = false;
    processing.value = false;
    deleteProgress.value = 0;
    itemData.value = null;
};

const confirm = async () => {
    processing.value = true;
    deleteProgress.value = 0;
    
    // Simulate progress animation
    progressInterval = setInterval(() => {
        if (deleteProgress.value < 90) {
            deleteProgress.value += Math.random() * 15;
        }
    }, 200);
    
    // Show loading skeleton for minimum 3 seconds before actual delete
    setTimeout(() => {
        emit('confirm', itemData.value);
    }, 1000);
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && visible.value && !processing.value) close();
};

onMounted(() => document.addEventListener('keydown', handleKeydown));
onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
    if (progressInterval) clearInterval(progressInterval);
});

defineExpose({ open, close, forceClose });
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div 
                v-if="visible" 
                class="fixed inset-0 z-[99999] flex items-center justify-center p-4 sm:p-6"
                @click.self="!processing && close()"
            >
                <!-- Backdrop with blur -->
                <div class="absolute inset-0 bg-black/60 backdrop-blur-sm"></div>
                
                <!-- Modal -->
                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 scale-90 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-90 translate-y-4"
                >
                    <div 
                        v-if="visible" 
                        class="relative w-full max-w-sm overflow-hidden"
                    >
                        <!-- Glassmorphism Card -->
                        <div class="relative bg-gradient-to-br from-slate-900/95 via-slate-800/95 to-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-white/10">
                            
                            <!-- Decorative elements -->
                            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-transparent via-red-500/50 to-transparent"></div>
                            <div class="absolute -top-20 -right-20 w-40 h-40 bg-red-500/10 rounded-full blur-3xl"></div>
                            <div class="absolute -bottom-20 -left-20 w-40 h-40 bg-red-600/10 rounded-full blur-3xl"></div>
                            
                            <!-- Loading Skeleton Overlay - Full Modal Coverage -->
                            <Transition
                                enter-active-class="transition-opacity duration-300"
                                enter-from-class="opacity-0"
                                enter-to-class="opacity-100"
                                leave-active-class="transition-opacity duration-200"
                                leave-from-class="opacity-100"
                                leave-to-class="opacity-0"
                            >
                                <div v-if="processing" class="absolute inset-0 bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 z-20 rounded-2xl overflow-hidden">
                                    <!-- Decorative top line -->
                                    <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-transparent via-red-500/50 to-transparent"></div>
                                    
                                    <!-- Shimmer effect overlay -->
                                    <div class="absolute inset-0 skeleton-shimmer"></div>
                                    
                                    <!-- Skeleton Content -->
                                    <div class="relative px-4 sm:px-6 pt-8 pb-4 text-center">
                                        <!-- Icon Skeleton with spinning ring -->
                                        <div class="relative w-14 h-14 mx-auto mb-4">
                                            <div class="absolute inset-0 rounded-full bg-slate-700/50 animate-pulse"></div>
                                            <div class="absolute inset-1.5 rounded-full bg-slate-600/50 flex items-center justify-center">
                                                <Trash2 class="w-6 h-6 text-red-500/80 animate-bounce" stroke-width="2" />
                                            </div>
                                            <!-- Spinning ring -->
                                            <div class="absolute inset-0 border-3 border-slate-600/30 border-t-red-500 rounded-full animate-spin"></div>
                                        </div>
                                        
                                        <!-- Title Skeleton -->
                                        <div class="h-5 bg-slate-700/60 rounded-lg w-36 mx-auto mb-3 animate-pulse"></div>
                                        
                                        <!-- Description Skeleton -->
                                        <div class="space-y-1.5 mb-4 max-w-xs mx-auto">
                                            <div class="h-3 bg-slate-700/50 rounded w-full animate-pulse"></div>
                                            <div class="h-3 bg-slate-700/50 rounded w-2/3 mx-auto animate-pulse"></div>
                                        </div>
                                        
                                        <!-- Item Card Skeleton -->
                                        <div class="inline-flex items-center gap-2 px-3 py-2 bg-slate-800/60 border border-slate-700/30 rounded-xl mb-4">
                                            <div class="w-8 h-8 rounded-lg bg-slate-700/60 animate-pulse"></div>
                                            <div class="text-left">
                                                <div class="h-2 bg-slate-700/50 rounded w-12 mb-1.5 animate-pulse"></div>
                                                <div class="h-3.5 bg-slate-700/60 rounded w-20 animate-pulse"></div>
                                            </div>
                                        </div>
                                        
                                        <!-- Warning Box Skeleton -->
                                        <div class="flex items-start gap-2 p-3 bg-slate-800/40 border border-slate-700/30 rounded-lg mb-3">
                                            <div class="w-4 h-4 rounded bg-amber-500/30 flex-shrink-0 animate-pulse"></div>
                                            <div class="flex-1">
                                                <div class="h-3 bg-slate-700/50 rounded w-16 mb-1.5 animate-pulse"></div>
                                                <div class="h-2.5 bg-slate-700/40 rounded w-full animate-pulse"></div>
                                            </div>
                                        </div>
                                        
                                        <!-- Info Box Skeleton -->
                                        <div class="flex items-start gap-2 p-3 bg-slate-800/40 border border-slate-700/30 rounded-lg mb-4">
                                            <div class="w-4 h-4 rounded bg-blue-500/30 flex-shrink-0 animate-pulse"></div>
                                            <div class="flex-1">
                                                <div class="h-3 bg-slate-700/50 rounded w-16 mb-1.5 animate-pulse"></div>
                                                <div class="h-2.5 bg-slate-700/40 rounded w-full animate-pulse"></div>
                                            </div>
                                        </div>
                                        
                                        <!-- Progress Indicator -->
                                        <div class="mb-3">
                                            <div class="w-full max-w-[200px] mx-auto h-1.5 bg-slate-700 rounded-full overflow-hidden">
                                                <div 
                                                    class="h-full bg-gradient-to-r from-red-500 to-red-600 rounded-full transition-all duration-300 ease-out"
                                                    :style="{ width: `${deleteProgress}%` }"
                                                ></div>
                                            </div>
                                        </div>
                                        
                                        <!-- Status Text -->
                                        <div class="flex flex-col items-center">
                                            <p class="text-xs text-slate-400">Mohon tunggu sebentar</p>
                                        </div>
                                    </div>
                                    
                                    <!-- Buttons Skeleton -->
                                    <div class="px-4 sm:px-6 pb-5 flex flex-col-reverse sm:flex-row gap-2">
                                        <div class="flex-1 h-10 rounded-lg bg-slate-700/50 animate-pulse"></div>
                                        <div class="flex-1 h-10 rounded-lg bg-red-500/30 animate-pulse"></div>
                                    </div>
                                </div>
                            </Transition>

                            <!-- Close Button with Animation -->
                            <button
                                v-if="!processing"
                                @click="close"
                                @mouseenter="closeHovered = true"
                                @mouseleave="closeHovered = false"
                                class="close-btn absolute top-3 right-3 w-8 h-8 rounded-lg bg-slate-800/80 border border-slate-700/50 flex items-center justify-center text-slate-400 hover:text-white hover:bg-red-500/20 hover:border-red-500/30 transition-all duration-300 z-30 group"
                            >
                                <X 
                                    class="w-4 h-4 transition-transform duration-300" 
                                    :class="{ 'rotate-90 scale-110': closeHovered }"
                                    stroke-width="2" 
                                />
                            </button>

                            <!-- Content -->
                            <div class="relative z-10 px-4 sm:px-6 pt-8 pb-4 text-center">
                                <!-- Animated Icon -->
                                <div class="icon-container relative w-14 h-14 mx-auto mb-4">
                                    <!-- Outer ring -->
                                    <div class="absolute inset-0 rounded-full bg-gradient-to-br from-red-500/20 to-red-600/20 animate-pulse"></div>
                                    <!-- Inner circle with icon -->
                                    <div class="absolute inset-1.5 rounded-full bg-gradient-to-br from-red-500/30 to-red-600/30 flex items-center justify-center">
                                        <Trash2 class="w-6 h-6 text-red-500 trash-icon" stroke-width="2" />
                                    </div>
                                    <!-- Decorative dots -->
                                    <div class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 bg-red-500 rounded-full animate-ping opacity-75"></div>
                                </div>
                                
                                <!-- Title -->
                                <h3 class="text-lg sm:text-xl font-bold text-white mb-2">
                                    {{ title }}
                                </h3>
                                
                                <!-- Description -->
                                <p class="text-sm text-slate-400 leading-relaxed mb-4 max-w-xs mx-auto">
                                    {{ description }}
                                </p>
                                
                                <!-- Item Info Card -->
                                <div v-if="itemData?.name" class="mb-4">
                                    <div class="inline-flex items-center gap-2 px-3 py-2 bg-slate-800/80 border border-slate-700/50 rounded-xl">
                                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-red-500/20 to-red-600/20 flex items-center justify-center">
                                            <Trash2 class="w-4 h-4 text-red-400" stroke-width="2" />
                                        </div>
                                        <div class="text-left">
                                            <p class="text-[10px] text-slate-500 uppercase tracking-wider">{{ itemType }}</p>
                                            <p class="text-sm text-white font-semibold truncate max-w-[150px]">{{ itemData.name }}</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Warning Box -->
                                <div class="flex items-start gap-2 p-3 bg-amber-500/10 border border-amber-500/20 rounded-lg mb-3 text-left">
                                    <AlertTriangle class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" stroke-width="2" />
                                    <div>
                                        <p class="text-xs font-medium text-amber-400">Peringatan</p>
                                        <p class="text-[11px] text-amber-500/80 mt-0.5">{{ warningMessage }}</p>
                                    </div>
                                </div>
                                
                                <!-- Info Box -->
                                <div class="flex items-start gap-2 p-3 bg-blue-500/10 border border-blue-500/20 rounded-lg mb-4 text-left">
                                    <Info class="w-4 h-4 text-blue-500 flex-shrink-0 mt-0.5" stroke-width="2" />
                                    <div>
                                        <p class="text-xs font-medium text-blue-400">Informasi</p>
                                        <p class="text-[11px] text-blue-500/80 mt-0.5">Semua data terkait akan dihapus.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Actions -->
                            <div class="relative z-10 px-4 sm:px-6 pb-5 flex flex-col-reverse sm:flex-row gap-2">
                                <button 
                                    @click="close" 
                                    :disabled="processing"
                                    class="flex-1 h-10 rounded-lg bg-slate-800 border border-slate-700/50 text-slate-300 font-medium text-sm hover:bg-slate-700 hover:text-white hover:border-slate-600 active:scale-[0.98] transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    {{ cancelText }}
                                </button>
                                <button 
                                    @click="confirm" 
                                    :disabled="processing"
                                    class="flex-1 h-10 rounded-lg bg-gradient-to-r from-red-600 to-red-500 text-white font-medium text-sm hover:from-red-500 hover:to-red-600 hover:shadow-lg hover:shadow-red-500/25 active:scale-[0.98] transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-1.5"
                                >
                                    <Trash2 class="w-4 h-4" stroke-width="2" />
                                    <span>{{ confirmText }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* Close button animation */
.close-btn:hover {
    transform: rotate(0deg);
}

/* Trash icon shake animation on hover */
.icon-container:hover .trash-icon {
    animation: shake 0.5s ease-in-out;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-3px) rotate(-5deg); }
    75% { transform: translateX(3px) rotate(5deg); }
}

/* Floating animation for decorative elements */
@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

/* Skeleton shimmer effect */
.skeleton-shimmer {
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255, 255, 255, 0.03) 20%,
        rgba(255, 255, 255, 0.08) 50%,
        rgba(255, 255, 255, 0.03) 80%,
        transparent 100%
    );
    background-size: 200% 100%;
    animation: shimmer 1.5s infinite;
    pointer-events: none;
}

@keyframes shimmer {
    0% {
        background-position: 200% 0;
    }
    100% {
        background-position: -200% 0;
    }
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

/* Responsive adjustments */
@media (max-width: 640px) {
    .flex-col-reverse button {
        width: 100%;
    }
}
</style>