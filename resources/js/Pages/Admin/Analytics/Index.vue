<script setup>
/**
 * Admin Analytics Index - Premium Design (SPA Compatible)
 * Redesigned with Newsletter-style glassmorphism and animations
 */
import { ref, computed, onMounted, onUnmounted, onBeforeUnmount, watch } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import TableSkeleton from '@/components/Admin/TableSkeleton.vue';
import PageTransition from '@/components/Admin/PageTransition.vue';
import { 
    TrendingUp, TrendingDown, DollarSign, ShoppingBag, Users, Percent,
    Download, BarChart3, Calendar, CreditCard, MapPin, ExternalLink, Loader2,
    Sparkles, ArrowUpRight, Activity
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state - fetched from API
const stats = ref(null);
const revenueChart = ref([]);
const bookingsChart = ref([]);
const paymentMethods = ref([]);
const topDestinations = ref([]);
const recentBookings = ref([]);
const loading = ref(true);

const selectedPeriod = ref(route.query.period || '30');
let chartInstance = null;
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.period) queryParams.append('period', route.query.period);
        
        const response = await fetch(`/admin/analytics/api/list?${queryParams.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        stats.value = data.stats || null;
        revenueChart.value = data.revenueChart || [];
        bookingsChart.value = data.bookingsChart || [];
        paymentMethods.value = data.paymentMethods || [];
        topDestinations.value = data.topDestinations || [];
        recentBookings.value = data.recentBookings || [];
        selectedPeriod.value = data.period || route.query.period || '30';
        
        // Re-initialize chart after data loads
        initChart();
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

// Animation on mount
onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.stat-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
        gsap.fromTo('.chart-card', 
            { opacity: 0, y: 30 }, 
            { opacity: 1, y: 0, duration: 0.6, stagger: 0.15, delay: 0.3, ease: 'power3.out' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

watch(() => route.query, () => {
    if (route.path === '/admin/analytics') fetchData();
}, { deep: true });

const changePeriod = () => {
    router.push(`/admin/analytics?period=${selectedPeriod.value}`);
};

const formatCurrency = (amount) => {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount || 0);
};

const formatCompactCurrency = (amount) => {
    if (amount >= 1000000000) return 'Rp ' + (amount / 1000000000).toFixed(1) + 'M';
    if (amount >= 1000000) return 'Rp ' + (amount / 1000000).toFixed(1) + 'jt';
    if (amount >= 1000) return 'Rp ' + (amount / 1000).toFixed(0) + 'rb';
    return 'Rp ' + amount;
};

const formatNumber = (num) => {
    return new Intl.NumberFormat('id-ID').format(num || 0);
};

const getStatusColor = (status) => {
    const colors = {
        paid: 'from-emerald-500 to-teal-600 text-white',
        pending: 'from-amber-500 to-orange-600 text-white',
        cancelled: 'from-red-500 to-rose-600 text-white',
        expired: 'from-gray-500 to-gray-600 text-white',
    };
    return colors[status] || 'from-gray-500 to-gray-600 text-white';
};

const statCards = computed(() => [
    {
        label: 'Total Pendapatan',
        value: formatCompactCurrency(stats.value?.revenue?.current),
        growth: stats.value?.revenue?.growth,
        icon: DollarSign,
        gradient: 'from-emerald-500 to-teal-600',
        shadowColor: 'shadow-emerald-500/30'
    },
    {
        label: 'Total Pemesanan',
        value: formatNumber(stats.value?.bookings?.current),
        growth: stats.value?.bookings?.growth,
        icon: ShoppingBag,
        gradient: 'from-blue-500 to-indigo-600',
        shadowColor: 'shadow-blue-500/30'
    },
    {
        label: 'Total Pengunjung',
        value: formatNumber(stats.value?.visitors?.current),
        growth: stats.value?.visitors?.growth,
        icon: Users,
        gradient: 'from-violet-500 to-purple-600',
        shadowColor: 'shadow-violet-500/30'
    },
    {
        label: 'Conversion Rate',
        value: (stats.value?.conversion_rate || 0) + '%',
        sub: 'Avg: ' + formatCompactCurrency(stats.value?.avg_order_value),
        icon: Percent,
        gradient: 'from-amber-500 to-orange-600',
        shadowColor: 'shadow-amber-500/30'
    }
]);

// Period options for dropdown
const periodOptions = computed(() => [
    { value: '7', label: '7 Hari Terakhir' },
    { value: '30', label: '30 Hari Terakhir' },
    { value: '90', label: '3 Bulan Terakhir' },
    { value: '365', label: '1 Tahun Ini' }
]);

// Chart initialization
const initChart = () => {
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
    
    if (typeof Chart !== 'undefined' && revenueChart.value?.length) {
        const ctxCanvas = document.getElementById('revenueChart')?.getContext('2d');
        if (ctxCanvas) {
            chartInstance = new Chart(ctxCanvas, {
                type: 'line',
                data: {
                    labels: revenueChart.value.map(d => d.date),
                    datasets: [{
                        label: 'Pendapatan',
                        data: revenueChart.value.map(d => d.total),
                        borderColor: 'rgb(16, 185, 129)',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => 'Rp ' + new Intl.NumberFormat('id-ID').format(ctx.raw)
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (v) => 'Rp ' + (v >= 1000000 ? (v/1000000).toFixed(0) + 'jt' : (v/1000).toFixed(0) + 'rb')
                            }
                        }
                    }
                }
            });
        }
    }
};

onUnmounted(() => {
    if (chartInstance) chartInstance.destroy();
});

const totalMethodRevenue = computed(() => {
    return (paymentMethods.value || []).reduce((sum, pm) => sum + (pm.total || 0), 0) || 1;
});
</script>

<template>
    <PageTransition type="slideUp">
    <div class="min-h-screen space-y-5">
        <!-- Loading State with TableSkeleton -->
        <TableSkeleton v-if="loading" :rows="5" />

        <template v-else>
            <!-- Premium Header with Glassmorphism -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-40 h-40 bg-white/5 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <BarChart3 class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Analytics & Pendapatan</h1>
                                <Sparkles class="w-4 h-4 text-amber-300" />
                            </div>
                            <p class="text-indigo-100/80 text-xs">Pantau performa bisnis dan pendapatan secara real-time</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-2 px-3 py-2 bg-white/10 backdrop-blur-xl rounded-xl border border-white/20">
                            <Calendar class="w-4 h-4 text-white/70" />
                            <select v-model="selectedPeriod" @change="changePeriod"
                                class="bg-transparent text-white text-xs font-semibold focus:outline-none cursor-pointer">
                                <option v-for="opt in periodOptions" :key="opt.value" :value="opt.value" class="text-gray-900">{{ opt.label }}</option>
                            </select>
                        </div>
                        <a :href="`/admin/export/revenue?from_date=${new Date(Date.now() - selectedPeriod * 24 * 60 * 60 * 1000).toISOString().split('T')[0]}`"
                            class="group inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-indigo-600 text-xs font-bold hover:bg-indigo-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                            <Download class="w-4 h-4" />
                            <span>Export</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div v-for="(card, index) in statCards" :key="index"
                    class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-24 h-24 opacity-5 group-hover:opacity-10 transition-opacity">
                        <component :is="card.icon" class="w-full h-full" />
                    </div>
                    <div class="relative">
                        <div :class="['flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br shadow-lg mb-3', card.gradient, card.shadowColor]">
                            <component :is="card.icon" class="w-5 h-5 text-white" />
                        </div>
                        <p class="text-[10px] text-gray-500 font-medium mb-1">{{ card.label }}</p>
                        <h3 class="text-xl font-black text-gray-900 tracking-tight">{{ card.value }}</h3>
                        <div v-if="card.growth !== undefined && card.growth !== null" class="flex items-center gap-1 mt-2">
                            <span :class="['inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold', card.growth >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700']">
                                <component :is="card.growth >= 0 ? TrendingUp : TrendingDown" class="w-3 h-3 mr-0.5" />
                                {{ Math.abs(card.growth) }}%
                            </span>
                            <span class="text-[10px] text-gray-400">vs periode lalu</span>
                        </div>
                        <p v-else-if="card.sub" class="text-[10px] text-gray-500 mt-2">{{ card.sub }}</p>
                    </div>
                </div>
            </div>

            <!-- Main Charts -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- Revenue Chart -->
                <div class="chart-card lg:col-span-2 rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <h3 class="font-bold text-gray-900 text-sm mb-5 flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-gradient-to-b from-emerald-500 to-teal-600 rounded-full"></span>
                        Tren Pendapatan
                    </h3>
                    <div class="h-[280px]">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <!-- Payment Methods -->
                <div class="chart-card rounded-xl bg-gradient-to-br from-indigo-900 via-purple-900 to-indigo-900 p-5 text-white shadow-xl relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-48 h-48 bg-purple-500 rounded-full blur-3xl -translate-y-1/2 translate-x-1/3 opacity-30"></div>
                    <div class="absolute bottom-0 left-0 w-32 h-32 bg-indigo-500 rounded-full blur-2xl translate-y-1/2 -translate-x-1/3 opacity-20"></div>
                    
                    <h3 class="font-bold text-base mb-5 relative z-10 flex items-center gap-2">
                        <CreditCard class="w-4 h-4" />
                        Metode Pembayaran
                    </h3>
                    <div class="space-y-4 relative z-10">
                        <div v-for="pm in paymentMethods" :key="pm.payment_type">
                            <div class="flex justify-between items-end mb-1.5">
                                <span class="text-indigo-200 font-medium text-xs">{{ pm.payment_type }}</span>
                                <span class="text-white font-bold text-sm">{{ ((pm.total / totalMethodRevenue) * 100).toFixed(1) }}%</span>
                            </div>
                            <div class="w-full bg-indigo-700/50 rounded-full h-2">
                                <div class="bg-gradient-to-r from-emerald-400 to-teal-400 h-2 rounded-full transition-all duration-500"
                                    :style="{ width: ((pm.total / totalMethodRevenue) * 100) + '%' }"></div>
                            </div>
                            <div class="flex justify-between mt-1 text-[10px] text-indigo-300">
                                <span>{{ pm.count }} transaksi</span>
                                <span>{{ formatCurrency(pm.total) }}</span>
                            </div>
                        </div>
                        <p v-if="!paymentMethods?.length" class="text-indigo-300 text-center py-8 text-xs">Belum ada data transaksi</p>
                    </div>
                </div>
            </div>

            <!-- Secondary Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <!-- Top Destinations -->
                <div class="chart-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <h3 class="font-bold text-gray-900 text-sm mb-5 flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-gradient-to-b from-blue-500 to-indigo-600 rounded-full"></span>
                        <MapPin class="w-4 h-4 text-blue-500" />
                        Destinasi Terlaris
                    </h3>
                    <div class="space-y-3">
                        <div v-for="(dest, index) in topDestinations" :key="dest.id"
                            class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 transition border border-transparent hover:border-gray-100 group">
                            <span class="text-lg font-black text-gray-300 w-6 group-hover:text-blue-500 transition-colors">#{{ index + 1 }}</span>
                            <img :src="dest.primary_image_url" class="w-10 h-10 rounded-lg object-cover shadow-sm">
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-gray-900 text-xs truncate">{{ dest.name }}</h4>
                                <p class="text-[10px] text-gray-500">{{ dest.bookings_count }} pemesanan</p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-emerald-600 text-xs">{{ formatCompactCurrency(dest.revenue) }}</p>
                            </div>
                        </div>
                        <div v-if="!topDestinations?.length" class="text-center py-10 text-gray-400 flex flex-col items-center">
                            <MapPin class="w-10 h-10 mb-2 opacity-50" />
                            <p class="text-xs">Belum ada data destinasi</p>
                        </div>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="chart-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <div class="flex items-center justify-between mb-5">
                        <h3 class="font-bold text-gray-900 text-sm flex items-center gap-2">
                            <span class="w-1.5 h-5 bg-gradient-to-b from-violet-500 to-purple-600 rounded-full"></span>
                            Transaksi Terbaru
                        </h3>
                        <RouterLink to="/admin/bookings" class="text-xs font-bold text-violet-600 hover:text-violet-700 flex items-center gap-1">
                            Lihat Semua <ExternalLink class="w-3 h-3" />
                        </RouterLink>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="text-[10px] text-gray-400 uppercase border-b border-gray-100">
                                    <th class="pb-3 pl-2">Customer</th>
                                    <th class="pb-3">Destinasi</th>
                                    <th class="pb-3 text-right">Total</th>
                                    <th class="pb-3 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <tr v-for="booking in recentBookings" :key="booking.id" class="hover:bg-gray-50/50 transition">
                                    <td class="py-3 pl-2">
                                        <div class="flex items-center gap-2">
                                            <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center text-[10px] font-bold text-gray-600">
                                                {{ (booking.user?.name || 'G').charAt(0) }}
                                            </div>
                                            <div>
                                                <p class="font-bold text-gray-900 text-xs">{{ booking.user?.name || 'Guest' }}</p>
                                                <p class="text-[10px] text-gray-400">{{ booking.created_at_human }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 text-xs text-gray-600">{{ booking.destination?.name }}</td>
                                    <td class="py-3 text-right font-medium text-gray-900 text-xs">{{ formatCurrency(booking.total_amount) }}</td>
                                    <td class="py-3 text-center">
                                        <span :class="['inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-gradient-to-r', getStatusColor(booking.status)]">
                                            {{ booking.status }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!recentBookings?.length">
                                    <td colspan="4" class="text-center py-8 text-gray-400 text-xs">Belum ada transaksi terbaru</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </template>
    </div>
    </PageTransition>
</template>
