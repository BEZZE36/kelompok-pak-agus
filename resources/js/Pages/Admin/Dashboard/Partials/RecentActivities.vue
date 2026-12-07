<script setup>
/**
 * RecentActivities - Newsletter-consistent styling
 */
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Activity, LogIn, Trash2, Edit3, Plus, Eye, Download, Mail, ArrowRight, Clock } from '@/components/Icons';

defineProps({
    activities: { type: Array, default: () => [] },
    loading: Boolean
});

const containerRef = ref(null);

const getActivityConfig = (activity) => {
    const action = activity.title?.toLowerCase() || activity.action?.toLowerCase() || '';
    if (action.includes('login') || action.includes('masuk')) return { icon: LogIn, bg: 'from-emerald-500 to-green-600' };
    if (action.includes('hapus') || action.includes('delete')) return { icon: Trash2, bg: 'bg-status-danger' };
    if (action.includes('update') || action.includes('perbarui') || action.includes('edit')) return { icon: Edit3, bg: 'bg-status-info' };
    if (action.includes('create') || action.includes('buat') || action.includes('tambah')) return { icon: Plus, bg: 'bg-primary-600' };
    if (action.includes('view') || action.includes('lihat')) return { icon: Eye, bg: 'bg-status-info' };
    if (action.includes('export') || action.includes('download')) return { icon: Download, bg: 'bg-status-warning' };
    if (action.includes('email') || action.includes('newsletter')) return { icon: Mail, bg: 'bg-primary-600' };
    return { icon: Activity, bg: 'from-gray-500 to-slate-600' };
};

const formatRelativeTime = (time) => {
    if (!time) return '';
    const now = new Date();
    const date = new Date(time);
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    if (diffMins < 1) return 'Baru saja';
    if (diffMins < 60) return `${diffMins}m lalu`;
    if (diffHours < 24) return `${diffHours}j lalu`;
    if (diffDays === 1) return 'Kemarin';
    if (diffDays < 7) return `${diffDays}h lalu`;
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
};
</script>

<template>
    <div ref="containerRef" class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden h-full flex flex-col">
        <!-- Header -->
        <div class="px-4 py-3 border-b border-gray-100 bg-gradient-to-r from-amber-50 to-orange-50 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                        <Activity class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Aktivitas Terbaru</h3>
                        <p class="text-[10px] text-gray-500">Log aktivitas sistem</p>
                    </div>
                </div>
                <RouterLink to="/admin/activity-log" class="flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-100 text-amber-600 hover:bg-amber-200 text-[10px] font-semibold transition-colors">
                    Semua <ArrowRight class="w-3 h-3" />
                </RouterLink>
            </div>
        </div>
        
        <!-- Timeline -->
        <div class="flex-1 overflow-y-auto p-3">
        <!-- Timeline -->
        <div class="flex-1 overflow-y-auto p-3">
            <template v-if="loading">
                <div class="relative space-y-3">
                    <div v-for="i in 5" :key="'act-skel-'+i" class="flex gap-3 relative z-10 animate-pulse">
                        <div class="w-7 h-7 rounded-lg bg-gray-100 flex-shrink-0"></div>
                        <div class="flex-1">
                            <div class="p-2 rounded-lg bg-gray-50 border border-gray-100">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="space-y-1 w-full">
                                        <div class="h-3 w-1/2 bg-gray-100 rounded"></div>
                                        <div class="h-2 w-3/4 bg-gray-100 rounded"></div>
                                    </div>
                                    <div class="h-2 w-8 bg-gray-100 rounded flex-shrink-0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <template v-else>
                <div class="relative">
                    <div class="absolute left-[14px] top-0 bottom-0 w-0.5 bg-gradient-to-b from-gray-200 to-transparent"></div>
                    <div class="space-y-3">
                        <div v-for="(activity, index) in activities" :key="index" class="activity-item relative flex gap-3 group">
                            <div class="relative z-10 flex-shrink-0">
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center ring-2 ring-white bg-primary-50">
                                    <component :is="getActivityConfig(activity).icon" class="w-3.5 h-3.5 text-primary-700" />
                                </div>
                            </div>
                            <div class="flex-1 min-w-0 pb-3">
                                <div class="p-2 rounded-lg bg-gray-50 border border-gray-100 group-hover:border-gray-200 group-hover:shadow-sm transition-all">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-gray-900">{{ activity.title }}</p>
                                            <p class="text-[10px] text-gray-500 mt-0.5 line-clamp-1">{{ activity.description }}</p>
                                        </div>
                                        <span class="text-[9px] text-gray-400 flex-shrink-0">{{ formatRelativeTime(activity.time) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div v-if="!activities?.length" class="flex flex-col items-center justify-center py-8">
                    <Activity class="w-8 h-8 text-gray-300 mb-2" />
                    <p class="text-xs text-gray-500">Belum ada aktivitas</p>
                </div>
            </template>
        </div>
        </div>
    </div>
</template>
