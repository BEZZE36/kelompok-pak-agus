<script setup>
/**
 * AppCard - shared surface card.
 * Padding variants control the inner spacing; the shell (bg, border, radius,
 * shadow) is always the same so every card belongs to one family.
 */
import { computed } from 'vue';

const props = defineProps({
    padding: { type: String, default: 'md' }, // none | sm | md | lg
    interactive: { type: Boolean, default: false },
    as: { type: String, default: 'div' },
});

const paddingClasses = {
    none: '',
    sm: 'p-3',
    md: 'p-5',
    lg: 'p-6 sm:p-7',
};

const classes = computed(() => [
    'bg-white dark:bg-[#10281f] rounded-2xl border border-gray-200 dark:border-[#1d4335] shadow-xs',
    props.interactive
        ? 'transition-[box-shadow,border-color] duration-200 ease-[cubic-bezier(0.2,0,0,1)] hover:shadow-md hover:border-primary-300 dark:hover:border-primary-700'
        : '',
    paddingClasses[props.padding] || paddingClasses.md,
]);
</script>

<template>
    <component :is="as" :class="classes">
        <slot />
    </component>
</template>
