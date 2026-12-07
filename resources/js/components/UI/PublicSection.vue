<script setup>
/**
 * PublicSection - standard public page section with eyebrow/title/lead slots.
 */
defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, default: '' },
    lead: { type: String, default: '' },
    align: { type: String, default: 'center' }, // center | left
});
</script>

<template>
    <section class="section w-full">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div v-if="eyebrow || title || lead || $slots.header" :class="['mb-8 sm:mb-10', align === 'center' ? 'text-center mx-auto max-w-2xl' : 'max-w-2xl']">
                <slot name="header">
                    <p v-if="eyebrow" class="text-xs font-bold uppercase tracking-[0.14em] text-primary-600 dark:text-primary-400">{{ eyebrow }}</p>
                    <h2 v-if="title" class="mt-2 text-2xl sm:text-3xl font-bold text-gray-900 dark:text-gray-50 tracking-tight">{{ title }}</h2>
                    <p v-if="lead" class="mt-3 text-sm sm:text-base text-gray-500 dark:text-gray-400 leading-relaxed">{{ lead }}</p>
                </slot>
                <div v-if="$slots.actions" :class="['mt-5 flex flex-wrap gap-3', align === 'center' ? 'justify-center' : '']">
                    <slot name="actions" />
                </div>
            </div>
            <slot />
        </div>
    </section>
</template>
