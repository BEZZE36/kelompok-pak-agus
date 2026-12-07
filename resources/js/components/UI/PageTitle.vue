<script setup>
/**
 * PageTitle - document <title> sync helper + optional visible heading.
 * Renders nothing unless `visible` is true (then it renders an h1).
 */
import { watchEffect } from 'vue';
import { setSeo } from '@/composables/useSeo.js';

const props = defineProps({
    title: { type: String, required: true },
    visible: { type: Boolean, default: false },
    level: { type: String, default: 'h1' },
});

watchEffect(() => {
    if (typeof document !== 'undefined') {
        document.title = `${props.title} — TNLL Explore`;
    }
});
</script>

<template>
    <component v-if="visible" :is="level" class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-50 tracking-tight">
        {{ title }}
    </component>
</template>
