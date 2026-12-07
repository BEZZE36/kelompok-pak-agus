<script setup>
/**
 * DetailList - key/value metadata list for show/detail pages.
 * items: [{ label, value }] or use slots for custom values.
 */
defineProps({
    items: { type: Array, default: () => [] },
    columns: { type: Number, default: 1 }, // 1 | 2
});
</script>

<template>
    <dl :class="columns === 2 ? 'grid sm:grid-cols-2 gap-x-6 gap-y-4' : 'space-y-4'">
        <div v-for="item in items" :key="item.label" class="min-w-0">
            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ item.label }}</dt>
            <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100 break-words">
                <slot :name="`value-${item.key || item.label}`" :item="item">{{ item.value }}</slot>
            </dd>
        </div>
    </dl>
</template>
