<script setup>
/**
 * TableToolbar - wraps FilterBar with a title row and bulk-action slot.
 */
import FilterBar from './FilterBar.vue';

defineProps({
    title: { type: String, default: '' },
    selectedCount: { type: Number, default: 0 },
});
</script>

<template>
    <div class="w-full rounded-2xl border border-gray-200 dark:border-[#1d4335] bg-white dark:bg-[#10281f] shadow-xs p-3.5 sm:p-4 mb-4">
        <div v-if="title || $slots.title || selectedCount" class="flex items-center justify-between gap-3 mb-3">
            <h2 class="text-sm font-bold text-gray-900 dark:text-gray-100">
                <slot name="title">{{ title }}</slot>
            </h2>
            <div v-if="selectedCount > 0" class="flex items-center gap-2">
                <span class="text-xs font-semibold text-primary-700 dark:text-primary-400 tabular-nums">{{ selectedCount }} dipilih</span>
                <slot name="bulk-actions" />
            </div>
        </div>
        <FilterBar>
            <template #search><slot name="search" /></template>
            <template #filters><slot name="filters" /></template>
            <template #actions><slot name="actions" /></template>
        </FilterBar>
    </div>
</template>
