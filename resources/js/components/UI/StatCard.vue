<script setup>
/**
 * StatCard - shared statistic card for dashboards.
 * Shows an icon, value, label, and optional trend/change text.
 */
defineProps({
    icon: { type: [Object, Function], default: null },
    label: { type: String, required: true },
    value: { type: [String, Number], default: '—' },
    trend: { type: String, default: '' },        // e.g. "+12% bulan ini"
    trendDirection: { type: String, default: '' }, // up | down | neutral
    loading: { type: Boolean, default: false },
});

const trendClasses = {
    up: 'text-status-success',
    down: 'text-status-danger',
    neutral: 'text-gray-500',
};
</script>

<template>
    <div class="bg-white dark:bg-[#10281f] rounded-2xl border border-gray-200 dark:border-[#1d4335] shadow-xs p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide truncate">{{ label }}</p>
                <div v-if="loading" class="mt-2 h-7 w-20 rounded-md bg-gray-100 dark:bg-[#16342a] animate-pulse" aria-hidden="true"></div>
                <p v-else class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-gray-50 tabular-nums">{{ value }}</p>
                <p v-if="trend && !loading" class="mt-1 text-xs font-medium" :class="trendClasses[trendDirection] || trendClasses.neutral">
                    {{ trend }}
                </p>
            </div>
            <div v-if="icon" class="flex-shrink-0 w-10 h-10 rounded-[10px] bg-primary-50 dark:bg-[#0e2620] text-primary-600 dark:text-primary-400 flex items-center justify-center">
                <component :is="icon" class="w-5 h-5" aria-hidden="true" />
            </div>
        </div>
    </div>
</template>
