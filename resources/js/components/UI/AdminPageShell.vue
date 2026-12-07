<script setup>
/**
 * AdminPageShell - shared page wrapper for admin pages.
 * Slots: header (PageHeader), default (content), footer (sticky actions).
 */
defineProps({
    stickyFooter: { type: Boolean, default: false },
});
</script>

<template>
    <div class="w-full max-w-7xl mx-auto">
        <slot name="header" />
        <main class="mt-0">
            <slot />
        </main>
        <div
            v-if="$slots.footer"
            :class="[
                'mt-6 flex items-center justify-end gap-2.5 py-4 px-5 rounded-2xl border bg-white dark:bg-[#10281f]',
                stickyFooter
                    ? 'sticky bottom-4 z-30 border-gray-200 dark:border-[#1d4335] shadow-md'
                    : 'border-transparent',
            ]"
        >
            <slot name="footer" />
        </div>
    </div>
</template>
