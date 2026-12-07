<script setup>
/**
 * PrimaryStats - stat summary cards
 */
import { RouterLink } from 'vue-router';
import { TrendingUp } from '@/components/Icons';

defineProps({
    stats: { type: Array, default: () => [] },
    loading: Boolean
});
</script>

<template>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <template v-if="loading">
            <div v-for="i in 4" :key="'skeleton-'+i" class="h-[108px] rounded-xl bg-white p-4 border border-gray-100 shadow-sm animate-pulse">
                <div class="flex items-center gap-3 h-full">
                    <div class="h-10 w-10 rounded-xl bg-gray-100 flex-shrink-0"></div>
                    <div class="flex-1 min-w-0 py-1">
                        <div class="h-6 w-20 bg-gray-100 rounded mb-2"></div>
                        <div class="h-3 w-16 bg-gray-100 rounded"></div>
                    </div>
                </div>
            </div>
        </template>
        <template v-else>
            <component
                v-for="(stat, index) in stats"
                :key="index"
                :is="stat.linkHref ? RouterLink : 'div'"
                :to="stat.linkHref || undefined"
                :class="[
                    'stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition-shadow hover:shadow-md',
                    stat.linkHref ? 'cursor-pointer' : ''
                ]">

                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-50 group-hover:bg-primary-100 transition-colors">
                        <component :is="stat.icon" class="w-5 h-5 text-primary-700" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xl font-black text-gray-900">{{ stat.value }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">{{ stat.title }}</p>
                    </div>
                    <div v-if="stat.linkHref" class="flex-shrink-0">
                        <span class="px-2 py-1 rounded-lg bg-status-warning/10 text-status-warning text-[10px] font-semibold">
                            {{ stat.linkText || 'Lihat' }}
                        </span>
                    </div>
                </div>

                <div v-if="stat.subLabel" class="flex items-center gap-1.5 mt-3 pt-2 border-t border-gray-100">
                    <TrendingUp class="w-3.5 h-3.5 text-primary-600" />
                    <span class="text-[10px] text-gray-500">{{ stat.subLabel }}:</span>
                    <span class="text-[10px] font-bold text-gray-700">{{ stat.subValue }}</span>
                </div>
            </component>
        </template>
    </div>
</template>
