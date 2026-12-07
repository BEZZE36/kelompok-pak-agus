<script setup>
/**
 * AppPage - standard page wrapper used by admin/user pages:
 * PageHeader slot area + content + optional footer.
 */
defineProps({
    wide: { type: Boolean, default: false },
});
</script>

<template>
    <div :class="['w-full', wide ? 'max-w-none' : 'max-w-7xl']">
        <slot />
    </div>
</template>
