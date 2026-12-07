<script setup>
/**
 * ErrorState - shared error state with retry action.
 */
defineProps({
    title: { type: String, default: 'Terjadi kesalahan' },
    description: { type: String, default: 'Data gagal dimuat. Silakan coba lagi.' },
    retryable: { type: Boolean, default: true },
});

defineEmits(['retry']);
</script>

<template>
    <div class="flex flex-col items-center justify-center text-center py-12 px-6" role="alert">
        <div class="w-14 h-14 rounded-2xl bg-status-danger/10 text-status-danger flex items-center justify-center mb-4" aria-hidden="true">
            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
        </div>
        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ title }}</h3>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 max-w-sm">{{ description }}</p>
        <div v-if="retryable || $slots.default" class="mt-4">
            <slot>
                <button
                    v-if="retryable"
                    type="button"
                    class="inline-flex items-center gap-2 h-10 px-4 rounded-[11px] bg-primary-600 text-white text-sm font-semibold hover:bg-primary-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2"
                    @click="$emit('retry')"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 11-6.2-8.55"/><path d="M21 3v6h-6"/></svg>
                    Coba lagi
                </button>
            </slot>
        </div>
    </div>
</template>
