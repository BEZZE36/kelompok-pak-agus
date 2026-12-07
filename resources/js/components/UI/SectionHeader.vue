<script setup>
/**
 * SectionHeader - compact section heading inside a page (smaller than PageHeader).
 */
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    actions: { type: Boolean, default: false },
});
</script>

<template>
    <div class="flex items-start justify-between gap-3 mb-3">
        <div class="min-w-0">
            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">{{ title }}</h2>
            <p v-if="description" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ description }}</p>
        </div>
        <div v-if="$slots.actions" class="flex items-center gap-2 flex-shrink-0">
            <slot name="actions" />
        </div>
    </div>
</template>
