<script setup>
/**
 * PageHeader - uniform admin/user page header:
 * breadcrumb + title + short description + primary actions.
 */
import Breadcrumb from './Breadcrumb.vue';

defineProps({
    breadcrumb: { type: Array, default: () => [] },
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>

<template>
    <header class="mb-5">
        <Breadcrumb v-if="breadcrumb.length" :items="breadcrumb" class="mb-2" />
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-50 tracking-tight">{{ title }}</h1>
                <p v-if="description" class="mt-1 text-sm text-gray-500 dark:text-gray-400 max-w-2xl">{{ description }}</p>
            </div>
            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 flex-shrink-0">
                <slot name="actions" />
            </div>
        </div>
    </header>
</template>
