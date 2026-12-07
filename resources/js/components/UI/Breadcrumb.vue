<script setup>
/**
 * Breadcrumb - navigation trail.
 * items: [{ label, to? }] — last item is the current page (rendered as text).
 */
import { RouterLink } from 'vue-router';
import { ChevronRight } from '@/components/Icons';

defineProps({
    items: { type: Array, required: true },
});
</script>

<template>
    <nav aria-label="Breadcrumb" class="min-w-0">
        <ol class="flex items-center gap-1.5 text-xs flex-wrap">
            <li v-for="(item, idx) in items" :key="idx" class="flex items-center gap-1.5 min-w-0">
                <RouterLink
                    v-if="item.to && idx < items.length - 1"
                    :to="item.to"
                    class="text-gray-500 dark:text-gray-400 hover:text-primary-700 dark:hover:text-primary-400 font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded"
                >
                    {{ item.label }}
                </RouterLink>
                <span v-else :class="idx === items.length - 1 ? 'text-gray-900 dark:text-gray-100 font-semibold' : 'text-gray-500 dark:text-gray-400 font-medium'" aria-current="page">
                    {{ item.label }}
                </span>
                <ChevronRight v-if="idx < items.length - 1" class="w-3 h-3 text-gray-300 dark:text-gray-600 flex-shrink-0" aria-hidden="true" />
            </li>
        </ol>
    </nav>
</template>
