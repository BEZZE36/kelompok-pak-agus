<script setup>
/**
 * SkeletonState - shimmer placeholder block.
 * variant: text | title | rect | card | rows
 */
defineProps({
    variant: { type: String, default: 'text' },
    count: { type: Number, default: 3 },
});
</script>

<template>
    <div aria-hidden="true" class="w-full">
        <template v-if="variant === 'title'">
            <div class="h-6 w-1/3 rounded-md bg-gray-100 dark:bg-[#16342a] animate-pulse"></div>
        </template>
        <template v-else-if="variant === 'rect'">
            <div class="h-24 w-full rounded-xl bg-gray-100 dark:bg-[#16342a] animate-pulse"></div>
        </template>
        <template v-else-if="variant === 'card'">
            <div class="rounded-2xl border border-gray-200 dark:border-[#1d4335] p-4 space-y-3">
                <div class="h-32 w-full rounded-xl bg-gray-100 dark:bg-[#16342a] animate-pulse"></div>
                <div class="h-4 w-2/3 rounded bg-gray-100 dark:bg-[#16342a] animate-pulse"></div>
                <div class="h-3 w-full rounded bg-gray-100 dark:bg-[#16342a] animate-pulse"></div>
            </div>
        </template>
        <template v-else-if="variant === 'rows'">
            <div class="space-y-2">
                <div v-for="i in count" :key="i" class="flex items-center gap-3 p-3 rounded-xl border border-gray-200 dark:border-[#1d4335]">
                    <div class="w-10 h-10 rounded-lg bg-gray-100 dark:bg-[#16342a] animate-pulse flex-shrink-0"></div>
                    <div class="flex-1 space-y-1.5">
                        <div class="h-3.5 rounded bg-gray-100 dark:bg-[#16342a] animate-pulse" :style="{ width: 40 + (i * 13) % 40 + '%' }"></div>
                        <div class="h-3 rounded bg-gray-100 dark:bg-[#16342a] animate-pulse w-1/4"></div>
                    </div>
                </div>
            </div>
        </template>
        <template v-else>
            <div class="space-y-2">
                <div v-for="i in count" :key="i" class="h-4 rounded bg-gray-100 dark:bg-[#16342a] animate-pulse" :style="{ width: 50 + (i * 15) % 45 + '%' }"></div>
            </div>
        </template>
    </div>
</template>
