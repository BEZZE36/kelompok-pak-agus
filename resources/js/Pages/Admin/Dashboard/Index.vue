<script setup>
/**
 * Admin Dashboard - Premium Modern Design
 * With PageTransition animations, AdminToast, and Loading Skeleton
 */
import { ref, computed, onMounted, provide } from 'vue';
import PageTransition from '@/components/Admin/PageTransition.vue';
import AdminToast from '@/components/Admin/AdminToast.vue';
import WelcomeHeader from './Partials/WelcomeHeader.vue';
import PrimaryStats from './Partials/PrimaryStats.vue';
import RevenueChart from './Partials/RevenueChart.vue';
import RecentBookings from './Partials/RecentBookings.vue';
import TopDestinations from './Partials/TopDestinations.vue';
import BookingCalendar from './Partials/BookingCalendar.vue';
import RecentActivities from './Partials/RecentActivities.vue';
import SystemStatus from './Partials/SystemStatus.vue';
import QuickActions from './Partials/QuickActions.vue';
import { 
    Wallet, CalendarCheck, Clock, Users, MapPin, Flower2, Bird, Image,
    FileText, Mail, MessageSquare, RefreshCw, Loader2, BarChart3, PieChart, 
    CheckCircle, XCircle, TrendingUp
} from '@/components/Icons';
import { Chart, registerables } from 'chart.js';
import { Bar, Doughnut } from 'vue-chartjs';

Chart.register(...registerables);

// Toast ref
const toast = ref(null);
provide('toast', toast);

// Reactive state
const loading = ref(true);
const refreshing = ref(false);
const error = ref(null);
const stats = ref({});
const labels = ref([]);
const revenueData = ref([]);
const visitorData = ref([]);
const bookingData = ref([]);
const bookingStatus = ref({});
const topDestinations = ref([]);
const recentBookings = ref([]);
const recentActivities = ref([]);
const calendarBookings = ref({});
const systemStatus = ref({});
const contentStats = ref({});
const periodLabel = ref('7 Hari Terakhir');

// Fetch dashboard data
const fetchDashboardData = async (isRefresh = false, periodConfig = null) => {
    if (isRefresh) {
        refreshing.value = true;
    } else {
        loading.value = true;
    }
    error.value = null;
    
    try {
        let url = '/admin/api/dashboard';
        if (periodConfig) {
            const params = new URLSearchParams();
            if (periodConfig.type) params.append('period', periodConfig.type);
            if (periodConfig.start) params.append('start_date', periodConfig.start);
            if (periodConfig.end) params.append('end_date', periodConfig.end);
            url += '?' + params.toString();
        }
        
        const response = await fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Gagal memuat data dashboard');
        
        const data = await response.json();
        stats.value = data.stats || {};
        labels.value = data.labels || [];
        revenueData.value = data.revenueData || [];
        visitorData.value = data.visitorData || [];
        bookingData.value = data.bookingData || [];
        bookingStatus.value = data.bookingStatus || {};
        topDestinations.value = data.topDestinations || [];
        recentBookings.value = data.recentBookings || [];
        recentActivities.value = data.recentActivities || [];
        calendarBookings.value = data.calendarBookings || {};
        systemStatus.value = data.systemStatus || {};
        contentStats.value = data.contentStats || {};
        periodLabel.value = data.periodLabel || '7 Hari Terakhir';
        
        if (isRefresh && toast.value) {
            toast.value.success('Data berhasil diperbarui');
        }
    } catch (err) {
        console.error('Error fetching dashboard:', err);
        error.value = err.message;
        if (toast.value) {
            toast.value.error('Gagal memuat data: ' + err.message);
        }
    } finally {
        loading.value = false;
        refreshing.value = false;
    }
};

const handlePeriodChange = (config) => {
    fetchDashboardData(true, config);
};

const handleRefresh = () => {
    fetchDashboardData(true);
};

onMounted(async () => {
    await fetchDashboardData();
});

// Format helpers
const formatCurrency = (amount) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount || 0);
const formatNumber = (num) => new Intl.NumberFormat('id-ID').format(num || 0);

// Primary stats config
const primaryStats = computed(() => [
    { title: 'Pendapatan', value: formatCurrency(stats.value?.periodRevenue), subLabel: 'Total', subValue: formatCurrency(stats.value?.totalRevenue), icon: Wallet, gradient: 'primary' },
    { title: 'Pemesanan', value: formatNumber(stats.value?.periodBookings), subLabel: 'Total', subValue: formatNumber(stats.value?.totalBookings), icon: CalendarCheck, gradient: 'primary' },
    { title: 'Pending', value: formatNumber(stats.value?.pendingBookings), linkHref: '/admin/bookings?status=pending', linkText: 'Lihat', icon: Clock, gradient: 'warning' },
    { title: 'Pengguna', value: formatNumber(stats.value?.totalUsers), subLabel: 'Baru', subValue: formatNumber(stats.value?.newUsersThisMonth), icon: Users, gradient: 'primary' },
]);

// Content stats
const contentStatsConfig = computed(() => [
    { title: 'Destinasi', value: contentStats.value?.destinations || 0, icon: MapPin, gradient: 'primary' },
    { title: 'Flora', value: contentStats.value?.flora || 0, icon: Flower2, gradient: 'primary' },
    { title: 'Fauna', value: contentStats.value?.fauna || 0, icon: Bird, gradient: 'primary' },
    { title: 'Gallery', value: contentStats.value?.gallery || 0, icon: Image, gradient: 'primary' },
    { title: 'Artikel', value: contentStats.value?.articles || 0, icon: FileText, gradient: 'primary' },
    { title: 'Newsletter', value: contentStats.value?.subscribers || 0, icon: Mail, gradient: 'primary' },
    { title: 'Testimonial', value: contentStats.value?.testimonials || 0, icon: MessageSquare, gradient: 'primary' },
]);

// Bar Chart
const bookingChartData = computed(() => ({
    labels: labels.value,
    datasets: [{ 
        label: 'Booking', 
        data: bookingData.value, 
        backgroundColor: (ctx) => {
            const gradient = ctx.chart.ctx.createLinearGradient(0, 0, 0, 200);
            gradient.addColorStop(0, 'rgba(44, 138, 99, 0.9)');
            gradient.addColorStop(1, 'rgba(21, 122, 87, 0.55)');
            return gradient;
        },
        borderRadius: 8, 
        barThickness: 24,
        borderSkipped: false,
    }]
}));

const barChartOptions = {
    responsive: true, 
    maintainAspectRatio: false,
    animation: { duration: 800, easing: 'easeOutQuart' },
    plugins: { 
        legend: { display: false }, 
        tooltip: { 
            backgroundColor: 'rgba(15, 23, 42, 0.95)', 
            padding: 12, 
            cornerRadius: 10,
            titleFont: { size: 12, weight: '600' },
            bodyFont: { size: 11 },
            callbacks: { label: (ctx) => `${ctx.parsed.y} booking` }
        } 
    },
    scales: { 
        x: { grid: { display: false }, ticks: { font: { size: 10, weight: '500' }, color: '#64748b', maxRotation: 0 }, border: { display: false } }, 
        y: { grid: { color: 'rgba(148, 163, 184, 0.1)' }, ticks: { font: { size: 10 }, color: '#94a3b8', padding: 8, stepSize: 1 }, border: { display: false }, beginAtZero: true } 
    }
};

// Doughnut Chart - using actual database status values
const statusChartData = computed(() => ({
    labels: ['Selesai', 'Pending', 'Konfirmasi', 'Batal'],
    datasets: [{ 
        data: [
            bookingStatus.value.used || 0, 
            bookingStatus.value.pending || 0, 
            bookingStatus.value.confirmed || 0, 
            bookingStatus.value.cancelled || 0
        ], 
        backgroundColor: ['#1d64b8', '#a05f00', '#1e7d46', '#c0322b'], 
        borderWidth: 0, 
        spacing: 2,
        borderRadius: 4,
    }]
}));

const doughnutOptions = { 
    responsive: true, 
    maintainAspectRatio: false, 
    cutout: '65%', 
    animation: { duration: 800, easing: 'easeOutQuart' },
    plugins: { legend: { display: false }, tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.95)', padding: 8, cornerRadius: 6, titleFont: { size: 11 }, bodyFont: { size: 10 } } } 
};

const totalBookingsInPeriod = computed(() => 
    (bookingStatus.value.used || 0) + (bookingStatus.value.pending || 0) + 
    (bookingStatus.value.confirmed || 0) + (bookingStatus.value.cancelled || 0)
);

const statusItems = computed(() => [
    { label: 'Selesai', value: bookingStatus.value.used || 0, color: '#1d64b8' },
    { label: 'Pending', value: bookingStatus.value.pending || 0, color: '#a05f00' },
    { label: 'Konfirmasi', value: bookingStatus.value.confirmed || 0, color: '#1e7d46' },
    { label: 'Batal', value: bookingStatus.value.cancelled || 0, color: '#c0322b' },
]);
</script>

<template>
    <div class="dashboard-page">
        <!-- Toast Component -->
        <AdminToast ref="toast" />
        
        <!-- Dashboard Main Content -->
        <PageTransition type="slideUp" :stagger="true" stagger-selector=".animate-item">
            <!-- Error State -->
            <div v-if="error" class="min-h-[60vh] flex items-center justify-center">
                <div class="text-center bg-white rounded-2xl shadow-xl p-8 max-w-md">
                    <div class="w-16 h-16 rounded-2xl bg-red-100 flex items-center justify-center mx-auto mb-4">
                        <XCircle class="w-8 h-8 text-red-500" />
                    </div>
                    <p class="text-gray-900 font-semibold mb-2">Terjadi Kesalahan</p>
                    <p class="text-gray-500 text-sm mb-4">{{ error }}</p>
                    <button @click="fetchDashboardData" class="px-6 py-2.5 bg-primary-600 hover:bg-primary-500 text-white rounded-xl text-sm font-semibold transition-colors">
                        Coba Lagi
                    </button>
                </div>
            </div>

            <!-- Dashboard Content -->
            <div v-else class="space-y-4" style="overflow: visible;">
            <!-- Header - No wrapper to prevent dropdown clipping -->
            <WelcomeHeader 
                :period-label="periodLabel" 
                :today-bookings="stats?.todayBookings" 
                :pending-bookings="stats?.pendingBookings"
                :period-bookings="stats?.periodBookings"
                :refreshing="refreshing"
                :loading="loading"
                @change-period="handlePeriodChange"
                @refresh="handleRefresh" />

            <!-- Primary Stats -->
            <div class="animate-item">
                <PrimaryStats :stats="primaryStats" :loading="loading" />
            </div>

            <!-- Content Stats -->
            <div class="animate-item grid grid-cols-4 sm:grid-cols-7 gap-2">
                <template v-if="loading">
                    <div v-for="i in 7" :key="'cs-skel-'+i" class="p-3 rounded-xl bg-white border border-gray-100 animate-pulse">
                        <div class="w-9 h-9 rounded-xl bg-gray-100 mx-auto mb-2"></div>
                        <div class="h-5 w-8 bg-gray-100 mx-auto rounded mb-1"></div>
                        <div class="h-3 w-12 bg-gray-100 mx-auto rounded"></div>
                    </div>
                </template>
                <template v-else>
                    <div 
                        v-for="(stat, i) in contentStatsConfig" 
                        :key="i" 
                        class="group p-3 rounded-xl bg-white border border-gray-100 hover:shadow-lg hover:border-primary-200 transition-colors text-center">
                        <div :class="['w-9 h-9 rounded-xl flex items-center justify-center mx-auto mb-2 bg-primary-50 group-hover:bg-primary-100 transition-colors']">
                            <component :is="stat.icon" class="w-4 h-4 text-primary-700" />
                        </div>
                        <p class="text-lg font-bold text-gray-900">{{ stat.value }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">{{ stat.title }}</p>
                    </div>
                </template>
            </div>

            <!-- Quick Actions -->
            <div class="animate-item">
                <QuickActions :loading="loading" />
            </div>

            <!-- Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="animate-item">
                    <RevenueChart :labels="labels" :revenue-data="revenueData" :visitor-data="visitorData" :period-label="periodLabel" :loading="loading" />
                </div>
                
                <!-- Booking Bar Chart -->
                <div class="animate-item bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden flex flex-col">
                    <template v-if="loading">
                        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="h-10 w-10 rounded-xl bg-gray-100 animate-pulse"></div>
                                <div>
                                    <div class="h-4 w-24 bg-gray-100 rounded mb-1 animate-pulse"></div>
                                    <div class="h-3 w-16 bg-gray-100 rounded animate-pulse"></div>
                                </div>
                            </div>
                            <div class="flex flex-col items-end">
                                <div class="h-6 w-12 bg-gray-100 rounded mb-1 animate-pulse"></div>
                                <div class="h-3 w-10 bg-gray-100 rounded animate-pulse"></div>
                            </div>
                        </div>
                        <div class="flex-1 p-3 min-h-0">
                            <div class="h-full min-h-[160px] bg-gray-50 rounded-lg animate-pulse"></div>
                        </div>
                    </template>
                    <template v-else>
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 flex-shrink-0">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-600">
                                        <BarChart3 class="w-5 h-5 text-white" />
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-gray-900">Statistik Booking</h3>
                                        <p class="text-[10px] text-gray-500">{{ periodLabel }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-xl font-black text-primary-700">{{ formatNumber(stats.periodBookings) }}</p>
                                    <p class="text-[10px] text-gray-500">booking</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex-1 p-3 min-h-0">
                            <div class="h-full min-h-[160px]">
                                <Bar :key="'bar-' + periodLabel" :data="bookingChartData" :options="barChartOptions" />
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Bookings & Status Row -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <!-- Recent Bookings -->
                <div class="lg:col-span-2 animate-item">
                    <RecentBookings :bookings="recentBookings" :loading="loading" />
                </div>

                <!-- Status Booking - Vertical Layout -->
                <div class="animate-item bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden h-full flex flex-col">
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 flex-shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-600">
                                <PieChart class="w-5 h-5 text-white" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">Status Booking</h3>
                                <p class="text-[10px] text-gray-500">{{ periodLabel }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Content - Vertical Layout -->
                    <div class="flex-1 p-4 flex flex-col items-center justify-center">
                        <template v-if="loading">
                             <div class="w-32 h-32 rounded-full border-[12px] border-gray-100 animate-pulse mb-4"></div>
                             <div class="w-full grid grid-cols-2 gap-2">
                                <div v-for="i in 4" :key="i" class="h-8 bg-gray-50 rounded animate-pulse"></div>
                             </div>
                        </template>
                        <template v-else>
                            <!-- Doughnut Chart - Centered -->
                            <div class="relative w-32 h-32 mb-4">
                                <Doughnut :key="'doughnut-' + totalBookingsInPeriod" :data="statusChartData" :options="doughnutOptions" />
                                <div class="absolute inset-0 flex flex-col items-center justify-center">
                                    <p class="text-2xl font-black text-gray-900">{{ totalBookingsInPeriod }}</p>
                                    <p class="text-[10px] text-gray-500">Total</p>
                                </div>
                            </div>
                            
                            <!-- Legend - Grid Below -->
                            <div class="w-full grid grid-cols-2 gap-2">
                                <div v-for="item in statusItems" :key="item.label" 
                                    class="flex items-center justify-between p-2 rounded-lg bg-gray-50 hover:bg-gray-100 transition-colors">
                                    <div class="flex items-center gap-2">
                                        <div class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: item.color }"></div>
                                        <span class="text-[11px] text-gray-600 font-medium">{{ item.label }}</span>
                                    </div>
                                    <span class="text-sm font-bold text-gray-900">{{ item.value }}</span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Activities, Destinations & Calendar -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
                <div class="xl:col-span-2 animate-item">
                    <RecentActivities :activities="recentActivities" :loading="loading" />
                </div>
                <div class="space-y-4">
                    <div class="animate-item">
                        <TopDestinations :destinations="topDestinations" :loading="loading" />
                    </div>
                    <div class="animate-item">
                        <BookingCalendar :calendar-bookings="calendarBookings" :loading="loading" />
                    </div>
                </div>
            </div>

            <!-- System Status -->
            <div class="animate-item">
                <SystemStatus :system-status="systemStatus" :loading="loading" />
            </div>
        </div>
    </PageTransition>
    </div>
</template>

<style scoped>
.animate-item {
    will-change: opacity, transform;
}
</style>
