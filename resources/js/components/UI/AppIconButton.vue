<script setup>
/**
 * AppIconButton - icon-only button; accessible name is REQUIRED (label prop).
 * Meets 44px touch target on mobile via the touch class.
 */
import { computed } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    variant: { type: String, default: 'ghost' }, // ghost | solid | outline | danger
    size: { type: String, default: 'md' },       // sm | md
    to: { type: [String, Object], default: null },
    disabled: { type: Boolean, default: false },
});

const variantClasses = {
    ghost: 'text-gray-500 hover:bg-gray-100 hover:text-gray-800',
    solid: 'bg-primary-600 text-white hover:bg-primary-700',
    outline: 'border border-gray-200 text-gray-600 hover:border-primary-300 hover:text-primary-700',
    danger: 'text-status-danger hover:bg-status-danger/10',
};

const sizeClasses = {
    sm: 'w-9 h-9 max-md:w-11 max-md:h-11',
    md: 'w-10 h-10 max-md:w-11 max-md:h-11',
};

const classes = computed(() => [
    'inline-flex items-center justify-center rounded-[10px]',
    'transition-colors duration-150 ease-[cubic-bezier(0.2,0,0,1)]',
    'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2',
    'disabled:opacity-55 disabled:cursor-not-allowed',
    variantClasses[props.variant] || variantClasses.ghost,
    sizeClasses[props.size] || sizeClasses.md,
]);
</script>

<template>
    <component
        :is="to ? 'router-link' : 'button'"
        :to="to"
        :type="to ? undefined : 'button'"
        :class="classes"
        :aria-label="label"
        :title="label"
        :disabled="disabled"
        :tabindex="disabled ? '-1' : undefined"
    >
        <slot />
    </component>
</template>
