<script setup>
/**
 * FormSection - logical group inside a form shell.
 * Renders a titled, separated section with an optional hint.
 */
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>

<template>
    <section class="rounded-2xl border border-gray-200 dark:border-[#1d4335] bg-white dark:bg-[#10281f] shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 dark:border-[#1d4335] bg-gray-50/60 dark:bg-[#0e2620]/60">
            <h2 class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ title }}</h2>
            <p v-if="description" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ description }}</p>
        </div>
        <div class="p-5 space-y-4">
            <slot />
        </div>
    </section>
</template>
