<script setup>
/**
 * RevenueChart - Newsletter-consistent styling
 */
import { ref, onMounted, onBeforeUnmount, watch, nextTick, computed } from 'vue';
import { TrendingUp, DollarSign, Eye, ArrowUpRight, ArrowDownRight } from '@/components/Icons';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const props = defineProps({
    labels: Array,
    revenueData: Array,
    visitorData: Array,
    visitorData: Array,
    periodLabel: String,
    loading: Boolean
});

const containerRef = ref(null);
const chartRef = ref(null);
const activeTab = ref('revenue');
let chartInstance = null;

const formatCurrency = (value) => {
    const num = Number(value) || 0;
    if (num >= 1000000) return `Rp ${(num / 1000000).toFixed(1)}jt`;
    if (num >= 1000) return `Rp ${Math.round(num / 1000)}rb`;
    return `Rp ${num.toLocaleString('id-ID')}`;
};

const formatShort = (value) => {
    const num = Number(value) || 0;
    if (num >= 1000000) return `${(num / 1000000).toFixed(1)}jt`;
    if (num >= 1000) return `${Math.round(num / 1000)}rb`;
    return num.toString();
};

const totalRevenue = computed(() => (props.revenueData || []).reduce((a, b) => a + (Number(b) || 0), 0));
const totalVisitors = computed(() => (props.visitorData || []).reduce((a, b) => a + (Number(b) || 0), 0));

const revenueTrend = computed(() => {
    const data = props.revenueData || [];
    if (data.length < 2) return 0;
    const mid = Math.floor(data.length / 2);
    const firstHalf = data.slice(0, mid).reduce((a, b) => a + (Number(b) || 0), 0);
    const secondHalf = data.slice(mid).reduce((a, b) => a + (Number(b) || 0), 0);
    return firstHalf > 0 ? Math.round(((secondHalf - firstHalf) / firstHalf) * 100) : 0;
});

const createChart = () => {
    if (chartInstance) chartInstance.destroy();
    if (!chartRef.value) return;
    
    const ctx = chartRef.value.getContext('2d');
    const isRevenue = activeTab.value === 'revenue';
    const data = isRevenue ? (props.revenueData || []) : (props.visitorData || []);
    
    const gradient = ctx.createLinearGradient(0, 0, 0, 150);
    gradient.addColorStop(0, isRevenue ? 'rgba(16, 185, 129, 0.25)' : 'rgba(139, 92, 246, 0.25)');
    gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
    
    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: props.labels || [],
            datasets: [{
                label: isRevenue ? 'Pendapatan' : 'Pengunjung',
                data: data,
                fill: true,
                backgroundColor: gradient,
                borderColor: isRevenue ? '#10b981' : '#8b5cf6',
                borderWidth: 2,
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: isRevenue ? '#10b981' : '#8b5cf6',
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 800, easing: 'easeOutQuart' },
            interaction: { intersect: false, mode: 'index' },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 9 }, color: '#94a3b8', maxRotation: 0 }, border: { display: false } },
                y: { beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.06)' }, ticks: { font: { size: 9 }, color: '#94a3b8', callback: (v) => isRevenue ? formatShort(v) : v }, border: { display: false } }
            },
            plugins: { legend: { display: false }, tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.9)', titleFont: { size: 10 }, bodyFont: { size: 9 }, padding: 8, cornerRadius: 6, displayColors: false, callbacks: { label: (ctx) => isRevenue ? `Rp ${Number(ctx.parsed.y || 0).toLocaleString('id-ID')}` : `${ctx.parsed.y || 0} pengunjung` } } }
        }
    });
};

onMounted(() => {
    nextTick(createChart);
});

onBeforeUnmount(() => { if (chartInstance) chartInstance.destroy(); });
watch(activeTab, () => nextTick(createChart));
watch(() => [props.revenueData, props.visitorData], () => nextTick(createChart), { deep: true });
</script>

<template>
    <div ref="containerRef" class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden flex flex-col h-full">
        <!-- Loading Skeleton -->
        <template v-if="loading">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl bg-gray-100 animate-pulse"></div>
                    <div>
                        <div class="h-4 w-24 bg-gray-100 rounded mb-1 animate-pulse"></div>
                        <div class="h-3 w-16 bg-gray-100 rounded animate-pulse"></div>
                    </div>
                </div>
                <div class="h-8 w-32 bg-gray-100 rounded-lg animate-pulse"></div>
            </div>
            <div class="flex-1 p-3">
                <div class="h-full w-full bg-gray-50 rounded-lg animate-pulse"></div>
            </div>
        </template>
        
        <!-- Actual Content -->
        <template v-else>
            <!-- Header -->
            <div class="px-4 py-3 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-slate-50 flex-shrink-0">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div :class="['flex h-10 w-10 items-center justify-center rounded-xl shadow-lg transition-all', activeTab === 'revenue' ? 'bg-primary-600' : 'bg-gray-400']">
                            <TrendingUp class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Grafik Trend</h3>
                            <p class="text-[10px] text-gray-500">{{ periodLabel }}</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center p-0.5 bg-gray-100 rounded-lg">
                        <button @click="activeTab = 'revenue'" type="button"
                            :class="['flex items-center gap-1 px-2 py-1 rounded text-[10px] font-semibold transition-all cursor-pointer', activeTab === 'revenue' ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500']">
                            <DollarSign class="w-3 h-3" /> Revenue
                        </button>
                        <button @click="activeTab = 'visitor'" type="button"
                            :class="['flex items-center gap-1 px-2 py-1 rounded text-[10px] font-semibold transition-all cursor-pointer', activeTab === 'visitor' ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500']">
                            <Eye class="w-3 h-3" /> Visitor
                        </button>
                    </div>
                </div>
                
                <div class="mt-2">
                    <div :class="['inline-flex items-center gap-2 px-3 py-1.5 rounded-lg', activeTab === 'revenue' ? 'bg-primary-50' : 'bg-gray-50']">
                        <div>
                            <p class="text-[9px] text-gray-500 uppercase font-semibold">Total Periode</p>
                            <p :class="['text-lg font-black leading-none', activeTab === 'revenue' ? 'text-primary-700' : 'text-gray-700']">
                                {{ activeTab === 'revenue' ? formatCurrency(totalRevenue) : totalVisitors.toLocaleString('id-ID') }}
                            </p>
                        </div>
                        <div v-if="activeTab === 'revenue' && revenueTrend !== 0" :class="['flex items-center text-[10px] font-semibold', revenueTrend > 0 ? 'text-status-success' : 'text-status-danger']">
                            <ArrowUpRight v-if="revenueTrend > 0" class="w-3 h-3" />
                            <ArrowDownRight v-else class="w-3 h-3" />
                            {{ Math.abs(revenueTrend) }}%
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Chart -->
            <div class="flex-1 p-3 min-h-0">
                <div class="h-full min-h-[160px]">
                    <canvas ref="chartRef"></canvas>
                </div>
            </div>
        </template>
    </div>
</template>
