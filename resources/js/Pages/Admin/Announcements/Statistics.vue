<script setup>
/**
 * Admin Announcements Statistics - Premium Redesign
 */
import { ref, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { RouterLink } from 'vue-router';
import { gsap } from 'gsap';
import { Chart, registerables } from 'chart.js';
import { 
    BarChart3, Megaphone, Eye, MousePointer, XCircle, TrendingUp, 
    ArrowLeft, Award, Loader2, Sparkles, Zap, CheckCircle, Percent
} from '@/components/Icons';

Chart.register(...registerables);

// Data state
const announcements = ref([]);
const totalViews = ref(0);
const totalClicks = ref(0);
const totalDismisses = ref(0);
const avgClickRate = ref(0);
const avgDismissRate = ref(0);
const loading = ref(true);
const error = ref(null);

const performanceChart = ref(null);
let chartInstance = null;
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch('/admin/announcements/statistics', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Failed to fetch statistics');
        
        const data = await response.json();
        announcements.value = data.announcements || [];
        totalViews.value = data.totalViews || 0;
        totalClicks.value = data.totalClicks || 0;
        totalDismisses.value = data.totalDismisses || 0;
        avgClickRate.value = data.avgClickRate || 0;
        avgDismissRate.value = data.avgDismissRate || 0;
        
        await nextTick();
        createChart();
    } catch (err) {
        console.error('Error fetching statistics:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

const createChart = () => {
    if (performanceChart.value && announcements.value?.length) {
        if (chartInstance) chartInstance.destroy();
        
        chartInstance = new Chart(performanceChart.value, {
            type: 'bar',
            data: {
                labels: announcements.value.slice(0, 10).map(a => a.title?.substring(0, 15) + (a.title?.length > 15 ? '...' : '')),
                datasets: [
                    { 
                        label: 'Views', 
                        data: announcements.value.slice(0, 10).map(a => a.view_count || 0), 
                        backgroundColor: 'rgba(59, 130, 246, 0.8)',
                        borderColor: 'rgb(59, 130, 246)',
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    { 
                        label: 'Clicks', 
                        data: announcements.value.slice(0, 10).map(a => a.click_count || 0), 
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderColor: 'rgb(16, 185, 129)',
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    { 
                        label: 'Dismisses', 
                        data: announcements.value.slice(0, 10).map(a => a.dismiss_count || 0), 
                        backgroundColor: 'rgba(245, 158, 11, 0.8)',
                        borderColor: 'rgb(245, 158, 11)',
                        borderWidth: 1,
                        borderRadius: 6
                    }
                ]
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: false,
                plugins: { 
                    legend: { 
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 20,
                            font: { size: 11, weight: 500 }
                        }
                    } 
                }, 
                scales: { 
                    y: { 
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: { font: { size: 10 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 9 } }
                    }
                } 
            }
        });
    }
};

onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.stat-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
        gsap.fromTo('.table-row', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.05, delay: 0.3, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { 
    if (ctx) ctx.revert(); 
    if (chartInstance) chartInstance.destroy();
});

const formatNumber = (num) => new Intl.NumberFormat('id-ID').format(num || 0);

const getTypeColor = (type) => {
    return type === 'banner' ? 'from-blue-500 to-indigo-600' : 'from-purple-500 to-fuchsia-600';
};
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-amber-500 mb-4" />
            <p class="text-gray-500">Memuat statistik...</p>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-2xl p-6">
            <p class="text-red-600">{{ error }}</p>
            <button @click="fetchData" class="mt-3 px-4 py-2 bg-red-100 text-red-700 rounded-xl hover:bg-red-200 transition-colors">
                Coba Lagi
            </button>
        </div>

        <template v-else>
            <!-- Premium Header with Glassmorphism -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <RouterLink to="/admin/announcements" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 hover:bg-white/30 transition-all">
                            <ArrowLeft class="h-5 w-5 text-white" />
                        </RouterLink>
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <BarChart3 class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Statistik Pengumuman</h1>
                                <Zap class="w-4 h-4 text-yellow-300" />
                            </div>
                            <p class="text-purple-100/80 text-xs">Analisis performa pengumuman Anda</p>
                        </div>
                    </div>
                    
                    <RouterLink to="/admin/announcements/create" class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-purple-600 text-xs font-bold hover:bg-purple-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                        <Megaphone class="w-4 h-4" />
                        <span>Buat Pengumuman</span>
                        <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                    </RouterLink>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                            <Megaphone class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ announcements?.length || 0 }}</p><p class="text-[10px] text-gray-500 font-medium">Total</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30">
                            <Eye class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ formatNumber(totalViews) }}</p><p class="text-[10px] text-gray-500 font-medium">Views</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30">
                            <MousePointer class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ formatNumber(totalClicks) }}</p><p class="text-[10px] text-gray-500 font-medium">Clicks</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-red-500 to-rose-600 shadow-lg shadow-red-500/30">
                            <XCircle class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ formatNumber(totalDismisses) }}</p><p class="text-[10px] text-gray-500 font-medium">Dismisses</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 shadow-lg shadow-violet-500/30">
                            <Percent class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ avgClickRate }}%</p><p class="text-[10px] text-gray-500 font-medium">Click Rate</p></div>
                    </div>
                </div>
            </div>

            <!-- Chart Card -->
            <div class="rounded-xl bg-white p-5 shadow-lg border border-gray-100 hover:shadow-xl transition-shadow">
                <label class="block text-xs font-bold text-gray-700 mb-4 flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 flex items-center justify-center">
                        <BarChart3 class="w-3.5 h-3.5 text-white" />
                    </div>
                    Performa Top 10 Pengumuman
                </label>
                <div class="h-80">
                    <canvas ref="performanceChart"></canvas>
                </div>
                <p v-if="!announcements?.length" class="text-gray-400 text-center py-8 text-xs">Belum ada data pengumuman</p>
            </div>

            <!-- Table Card -->
            <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gradient-to-r from-violet-50 to-purple-50">
                    <label class="text-xs font-bold text-gray-700 flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center">
                            <Award class="w-3.5 h-3.5 text-white" />
                        </div>
                        Semua Pengumuman
                    </label>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">#</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Judul</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Tipe</th>
                                <th class="px-4 py-3.5 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">Views</th>
                                <th class="px-4 py-3.5 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">Clicks</th>
                                <th class="px-4 py-3.5 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">Dismisses</th>
                                <th class="px-4 py-3.5 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">CTR</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="(a, i) in announcements" :key="a.id" class="table-row group hover:bg-gradient-to-r hover:from-purple-50/50 hover:to-indigo-50/30 transition-all duration-200">
                                <td class="px-4 py-3 text-gray-500 text-xs font-medium">{{ i + 1 }}</td>
                                <td class="px-4 py-3">
                                    <p class="text-xs font-semibold text-gray-900 group-hover:text-purple-700 transition-colors line-clamp-1">{{ a.title }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="['inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold text-white bg-gradient-to-r shadow-sm', getTypeColor(a.type)]">
                                        {{ a.type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-xs font-semibold text-blue-600">{{ formatNumber(a.view_count) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-xs font-semibold text-emerald-600">{{ formatNumber(a.click_count) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-xs font-semibold text-amber-600">{{ formatNumber(a.dismiss_count) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-xs font-medium text-gray-700">{{ a.view_count > 0 ? ((a.click_count / a.view_count) * 100).toFixed(1) : 0 }}%</span>
                                </td>
                            </tr>
                            <tr v-if="!announcements?.length">
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-purple-100 to-indigo-100 flex items-center justify-center mb-4">
                                            <Megaphone class="w-8 h-8 text-purple-400" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada data pengumuman</p>
                                        <RouterLink to="/admin/announcements/create" class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-purple-600 hover:text-purple-700 hover:bg-purple-50 rounded-lg transition-all">
                                            <Megaphone class="w-4 h-4" />Buat Pengumuman
                                        </RouterLink>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </div>
</template>
