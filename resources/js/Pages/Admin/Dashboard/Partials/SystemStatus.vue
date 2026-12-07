<script setup>
/**
 * SystemStatus - Newsletter-consistent styling
 */
import { ref, computed } from 'vue';
import { Server, Database, HardDrive, Cpu, Zap, CheckCircle, AlertTriangle } from '@/components/Icons';

const props = defineProps({
    systemStatus: Object,
    loading: Boolean
});

const containerRef = ref(null);

const getStatusText = (item) => {
    if (!item) return 'OK';
    if (typeof item === 'string') return item;
    if (typeof item === 'object') {
        if (item.status === 'active') return item.message || 'Aktif';
        if (item.status) return item.status;
        if (item.message) return item.message;
        return 'OK';
    }
    return String(item);
};

const isStatusGood = (item) => {
    if (!item) return true;
    if (typeof item === 'string') return !['error', 'offline', 'failed'].includes(item.toLowerCase());
    if (typeof item === 'object') return ['active', 'ok', 'operational', 'connected'].includes(item.status?.toLowerCase());
    return true;
};

const metrics = computed(() => [
    { name: 'Database', icon: Database, status: getStatusText(props.systemStatus?.database), good: isStatusGood(props.systemStatus?.database), gradient: 'from-emerald-500 to-green-600' },
    { name: 'Storage', icon: HardDrive, status: getStatusText(props.systemStatus?.storage), good: isStatusGood(props.systemStatus?.storage), gradient: 'primary' },
    { name: 'Cache', icon: Cpu, status: 'Aktif', good: true, gradient: 'primary' },
    { name: 'Memory', icon: Zap, status: getStatusText(props.systemStatus?.memory) || 'OK', good: true, gradient: 'primary' },
]);

const healthPercent = computed(() => {
    const goodCount = metrics.value.filter(m => m.good).length;
    return Math.round((goodCount / metrics.value.length) * 100);
});
</script>

<template>
    <div v-if="systemStatus" ref="containerRef" class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="px-4 py-3 border-b border-gray-100 bg-gradient-to-r from-slate-50 to-gray-50">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-slate-600 to-gray-700 shadow-lg">
                        <Server class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Status Sistem</h3>
                        <p class="text-[10px] text-gray-500">Monitoring infrastruktur</p>
                    </div>
                </div>
                <span :class="['px-2 py-1 rounded-lg text-[10px] font-semibold flex items-center gap-1', healthPercent >= 75 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700']">
                    <CheckCircle v-if="healthPercent >= 75" class="w-3 h-3" />
                    <AlertTriangle v-else class="w-3 h-3" />
                    {{ healthPercent }}% Sehat
                </span>
            </div>
        </div>
        
        <!-- Metrics Grid -->
        <div class="p-3 grid grid-cols-2 sm:grid-cols-4 gap-2">
            <template v-if="loading">
                <div v-for="i in 4" :key="'sys-skel-'+i" class="p-3 rounded-lg border border-gray-100 bg-gray-50 animate-pulse">
                    <div class="w-8 h-8 rounded-lg bg-gray-200 mb-2"></div>
                    <div class="h-2 w-12 bg-gray-200 rounded mb-1"></div>
                    <div class="h-3 w-16 bg-gray-200 rounded"></div>
                </div>
            </template>
            <template v-else>
                <div v-for="metric in metrics" :key="metric.name" class="metric-card group relative p-3 rounded-lg border border-gray-100 bg-gray-50 hover:bg-white hover:shadow-md transition-all">
                    <div class="absolute top-2 right-2">
                        <div :class="['w-1.5 h-1.5 rounded-full', metric.good ? 'bg-emerald-500 animate-pulse' : 'bg-red-500']"></div>
                    </div>
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-2 bg-primary-50">
                        <component :is="metric.icon" class="w-4 h-4 text-primary-700" />
                    </div>
                    <p class="text-[10px] text-gray-500 font-medium">{{ metric.name }}</p>
                    <p :class="['text-xs font-bold truncate', metric.good ? 'text-gray-900' : 'text-red-600']">{{ metric.status }}</p>
                </div>
            </template>
        </div>
    </div>
</template>
