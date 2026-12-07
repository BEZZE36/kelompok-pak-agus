<script setup>
/**
 * AppButton - shared button component
 * Variants: primary | secondary | outline | ghost | danger | white
 * Sizes: sm | md | lg
 */
import { computed, useSlots } from 'vue';

const props = defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    type: { type: String, default: 'button' },
    disabled: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
    to: { type: [String, Object], default: null },
    href: { type: String, default: null },
});

const slots = useSlots();

const variantClasses = {
    primary: 'bg-primary-600 text-white hover:bg-primary-700 active:bg-primary-800 shadow-xs',
    secondary: 'bg-white text-primary-700 border border-gray-200 hover:border-primary-300 hover:bg-primary-50',
    outline: 'border border-primary-600 text-primary-700 hover:bg-primary-600 hover:text-white',
    ghost: 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
    danger: 'bg-status-danger text-white hover:brightness-95 active:brightness-90 shadow-xs',
    white: 'bg-white text-primary-700 hover:bg-primary-50 shadow-xs',
};

const sizeClasses = {
    sm: 'h-8 px-3 text-xs gap-1.5',
    md: 'h-10 px-4 text-sm gap-2',
    lg: 'h-12 px-6 text-base gap-2.5',
};

const classes = computed(() => [
    'inline-flex items-center justify-center font-semibold rounded-[11px]',
    'transition-colors duration-150 ease-[cubic-bezier(0.2,0,0,1)]',
    'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2',
    'disabled:opacity-55 disabled:cursor-not-allowed disabled:pointer-events-none',
    variantClasses[props.variant] || variantClasses.primary,
    sizeClasses[props.size] || sizeClasses.md,
    props.block ? 'w-full' : '',
    props.loading ? 'cursor-wait' : '',
]);

const showLoader = computed(() => props.loading);
</script>

<template>
    <component
        :is="to ? 'router-link' : href ? 'a' : 'button'"
        :to="to"
        :href="href"
        :type="to || href ? undefined : type"
        :class="classes"
        :disabled="disabled || loading"
        :aria-busy="loading || undefined"
        :tabindex="disabled ? '-1' : undefined"
    >
        <svg v-if="showLoader" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
        <slot />
    </component>
</template>
