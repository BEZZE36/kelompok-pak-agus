<script setup>
/**
 * EmptyState - shared empty data state.
 */
defineProps({
    icon: { type: [Object, Function], default: null },
    title: { type: String, default: 'Belum ada data' },
    description: { type: String, default: '' },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center text-center py-12 px-6" role="status">
        <div v-if="icon" class="w-14 h-14 rounded-2xl bg-primary-50 dark:bg-slate-800 text-primary-600 dark:text-emerald-400 flex items-center justify-center mb-4" aria-hidden="true">
            <component :is="icon" class="w-7 h-7" />
        </div>
        <div v-else class="w-14 h-14 rounded-2xl bg-primary-50 dark:bg-slate-800 text-primary-600 dark:text-emerald-400 flex items-center justify-center mb-4" aria-hidden="true">
            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 11-6.2-8.55"/><path d="M21 3v6h-6"/></svg>
        </div>
        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ title }}</h3>
        <p v-if="description" class="mt-1 text-xs text-gray-500 dark:text-gray-400 max-w-sm">{{ description }}</p>
        <div v-if="$slots.default" class="mt-4">
            <slot />
        </div>
    </div>
</template>
