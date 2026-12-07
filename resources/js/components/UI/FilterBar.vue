<script setup>
/**
 * FilterBar - uniform toolbar row above tables and listings.
 * Layout: search (grow) + filter slots + optional actions, wrapping on mobile.
 */
defineProps({
    collapsible: { type: Boolean, default: false },
    open: { type: Boolean, default: true },
});
defineEmits(['toggle']);
</script>

<template>
    <div class="w-full">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <div class="sm:flex-1 sm:max-w-md min-w-0">
                <slot name="search" />
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <slot name="filters" />
                <slot name="actions" />
            </div>
            <button
                v-if="collapsible"
                type="button"
                class="text-xs font-semibold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded px-1 py-0.5"
                :aria-expanded="open"
                @click="$emit('toggle')"
            >
                {{ open ? 'Sembunyikan filter' : 'Tampilkan filter lainnya' }}
            </button>
        </div>
        <div v-if="open && collapsible" class="mt-2.5">
            <slot name="more" />
        </div>
    </div>
</template>
