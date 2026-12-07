<script setup>
/**
 * Blank Layout
 * For pages that have their own full-page design (like Admin Login)
 * No header, footer, or any wrapper - just the slot content
 */
import GlobalToast from '@/components/GlobalToast.vue';
</script>

<template>
    <div>
        <GlobalToast />
        <slot />
    </div>
</template>
