<script setup>
/**
 * Admin Destinations Dashboard
 * Redesigned to the TNLL design system: AdminPageShell + PageHeader +
 * StatCard + AppCard sections + Chart.js (forest palette). All fetch,
 * period-filter, and refresh logic is preserved.
 */
import { ref, computed, watch, onMounted } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import {
    AdminPageShell, PageHeader, StatCard, AppCard, AppButton, AppIconButton,
    AppSelect, AppInput, ErrorState,
} from '@/components/UI';
import { Chart, registerables } from 'chart.js';
import { Bar } from 'vue-chartjs';
import {
    MapPin, Eye, Ticket, Users, Star, CheckCircle, XCircle, Banknote,
    TrendingUp, RefreshCw,
} from '@/components/Icons';

Chart.register(...registerables);

const router = useRouter();
const route = useRoute();

// Data state
const stats = ref({});
const viewsChart = ref({ data: [], labels: [] });
const topDestinations = ref([]);
const recentDestinations = ref([]);
const bookingStats = ref({});
const loading = ref(true);
const error = ref(null);
const refreshing = ref(false);

// Date filter state
const customStart = ref('');
const customEnd = ref('');
const periodLabel = ref('30 Hari Terakhir');

// Period options (same values/labels as the previous dropdown)
const periodOptions = [
    { value: 'today', label: 'Hari Ini' },
    { value: '7days', label: '7 Hari Terakhir' },
    { value: '30days', label: '30 Hari Terakhir' },
    { value: 'this_month', label: 'Bulan Ini' },
    { value: 'last_month', label: 'Bulan Lalu' },
    { value: 'custom', label: 'Rentang Kustom' },
];

// Current period reflected from the query params the API consumes
const periodValue = computed(() => {
    if (route.query.start_date && route.query.end_date) return 'custom';
    return route.query.period || '30days';
});

// Local select value, kept in sync with the active route period
const periodChoice = ref(periodValue.value);
watch(periodValue, (value) => { periodChoice.value = value; });

const onPeriodChange = (value) => {
    if (!value || value === 'custom') return; // custom range applied via the date inputs
    router.push({ path: '/admin/destinations/dashboard', query: { period: value } });
};

const applyCustomRange = () => {
    if (!customStart.value || !customEnd.value) return;
    router.push({
        path: '/admin/destinations/dashboard',
        query: { start_date: customStart.value, end_date: customEnd.value },
    });
};

const refresh = () => {
    refreshing.value = true;
    fetchData();
};

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.period) queryParams.append('period', route.query.period);
        if (route.query.start_date) queryParams.append('start_date', route.query.start_date);
        if (route.query.end_date) queryParams.append('end_date', route.query.end_date);

        const response = await fetch(`/admin/destinations/api/dashboard?${queryParams.toString()}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });

        if (!response.ok) throw new Error('Gagal memuat data dashboard');

        const data = await response.json();
        stats.value = data.stats || {};
        viewsChart.value = data.viewsChart || { data: [], labels: [] };
        topDestinations.value = data.topDestinations || [];
        recentDestinations.value = data.recentDestinations || [];
        bookingStats.value = data.bookingStats || {};
        periodLabel.value = data.periodLabel || '30 Hari Terakhir';
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
        refreshing.value = false;
    }
};

// Watch route changes (period navigation)
watch(() => route.query, () => {
    if (route.path === '/admin/destinations/dashboard') fetchData();
}, { deep: true });

onMounted(() => {
    fetchData();
});

const formatNumber = (num) => {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
    return num?.toString() || '0';
};

const formatCurrency = (num) => {
    if (num >= 1000000) return 'Rp ' + (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return 'Rp ' + (num / 1000).toFixed(1) + 'K';
    return 'Rp ' + (num?.toString() || '0');
};

const viewsData = computed(() => viewsChart.value?.data || []);
const viewsLabels = computed(() => viewsChart.value?.labels || []);

// Views bar chart (forest palette)
const viewsChartData = computed(() => ({
    labels: viewsLabels.value,
    datasets: [{
        label: 'Views',
        data: viewsData.value,
        backgroundColor: (ctx) => {
            const gradient = ctx.chart.ctx.createLinearGradient(0, 0, 0, 200);
            gradient.addColorStop(0, 'rgba(21, 122, 87, 0.9)');
            gradient.addColorStop(1, 'rgba(21, 122, 87, 0.5)');
            return gradient;
        },
        borderRadius: 6,
        maxBarThickness: 24,
        borderSkipped: false,
    }]
}));

const viewsChartOptions = {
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
            callbacks: { label: (ctx) => `${ctx.parsed.y} views` }
        }
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: { font: { size: 10, weight: '500' }, color: '#64748b', maxRotation: 0, autoSkip: true, maxTicksLimit: 10 },
            border: { display: false }
        },
        y: {
            grid: { color: 'rgba(148, 163, 184, 0.1)' },
            ticks: { font: { size: 10 }, color: '#94a3b8', padding: 8 },
            border: { display: false },
            beginAtZero: true
        }
    }
};
</script>

<template>
    <AdminPageShell>
        <template #header>
            <PageHeader
                :breadcrumb="[
                    { label: 'Admin', to: '/admin/dashboard' },
                    { label: 'Destinasi', to: '/admin/destinations' },
                    { label: 'Dashboard' },
                ]"
                title="Dashboard Destinasi"
                description="Statistik dan analitik destinasi wisata Taman Nasional Lore Lindu."
            >
                <template #actions>
                    <AppButton to="/admin/destinations" size="sm">
                        <MapPin class="w-4 h-4" aria-hidden="true" />
                        Kelola Destinasi
                    </AppButton>
                </template>
            </PageHeader>
        </template>

        <!-- Period filter -->
        <AppCard padding="sm" class="mb-4">
            <div class="flex flex-col lg:flex-row lg:items-end gap-3">
                <div class="w-full sm:w-56">
                    <AppSelect
                        v-model="periodChoice"
                        :options="periodOptions"
                        label="Periode"
                        name="dashboard-period"
                        @update:model-value="onPeriodChange"
                    />
                </div>
                <div class="flex flex-wrap items-end gap-2 lg:ml-auto">
                    <div class="w-full sm:w-40">
                        <AppInput v-model="customStart" type="date" label="Dari" name="custom-start" />
                    </div>
                    <div class="w-full sm:w-40">
                        <AppInput v-model="customEnd" type="date" label="Sampai" name="custom-end" />
                    </div>
                    <AppButton variant="secondary" :disabled="!customStart || !customEnd" @click="applyCustomRange">
                        Terapkan
                    </AppButton>
                    <AppIconButton label="Muat ulang data" :disabled="refreshing" @click="refresh">
                        <RefreshCw :class="['w-4 h-4', refreshing ? 'animate-spin' : '']" aria-hidden="true" />
                    </AppIconButton>
                </div>
            </div>
        </AppCard>

        <!-- Error state -->
        <AppCard v-if="error">
            <ErrorState title="Gagal Memuat Data" :description="error" @retry="fetchData" />
        </AppCard>

        <template v-else>
            <!-- Stats grid -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
                <StatCard :icon="MapPin" label="Total Destinasi" :value="formatNumber(stats?.total || 0)" :loading="loading" />
                <StatCard :icon="Eye" label="Total Views" :value="formatNumber(stats?.total_views || 0)" :loading="loading" />
                <StatCard :icon="Ticket" label="Total Booking" :value="formatNumber(bookingStats?.total_bookings || 0)" :loading="loading" />
                <StatCard :icon="Users" label="Pengunjung" :value="formatNumber(bookingStats?.total_visitors || 0)" :loading="loading" />
                <StatCard :icon="Star" label="Unggulan" :value="stats?.featured || 0" :loading="loading" />
            </div>

            <!-- Status summary -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                <AppCard>
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-[10px] bg-status-success/10 text-status-success">
                            <CheckCircle class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div v-if="loading" class="h-7 w-20 rounded-md bg-gray-100 dark:bg-[#16342a] animate-pulse" aria-hidden="true"></div>
                        <div v-else class="min-w-0">
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-50 tabular-nums">{{ stats?.published || 0 }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Destinasi Aktif</p>
                        </div>
                    </div>
                </AppCard>
                <AppCard>
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-[10px] bg-gray-100 text-gray-600 dark:bg-[#16342a] dark:text-gray-300">
                            <XCircle class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div v-if="loading" class="h-7 w-20 rounded-md bg-gray-100 dark:bg-[#16342a] animate-pulse" aria-hidden="true"></div>
                        <div v-else class="min-w-0">
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-50 tabular-nums">{{ stats?.draft || 0 }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Destinasi Nonaktif</p>
                        </div>
                    </div>
                </AppCard>
                <AppCard>
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-[10px] bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400">
                            <Banknote class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div v-if="loading" class="h-7 w-20 rounded-md bg-gray-100 dark:bg-[#16342a] animate-pulse" aria-hidden="true"></div>
                        <div v-else class="min-w-0">
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-50 tabular-nums">{{ formatCurrency(bookingStats?.revenue || 0) }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Pendapatan</p>
                        </div>
                    </div>
                </AppCard>
            </div>

            <!-- Charts row -->
            <div class="grid lg:grid-cols-2 gap-4 mb-4">
                <!-- Views chart -->
                <AppCard>
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-[10px] bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400">
                            <TrendingUp class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-gray-900 dark:text-gray-100">Views per Hari</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ periodLabel }}</p>
                        </div>
                    </div>
                    <div v-if="loading" class="h-56 rounded-xl bg-gray-100 dark:bg-[#16342a] animate-pulse" aria-hidden="true"></div>
                    <div v-else-if="viewsData.length" class="h-56">
                        <Bar :key="'views-' + periodLabel" :data="viewsChartData" :options="viewsChartOptions" />
                    </div>
                    <div v-else class="h-56 flex items-center justify-center text-sm text-gray-400 dark:text-gray-500">
                        Belum ada data views
                    </div>
                </AppCard>

                <!-- Top destinations -->
                <AppCard>
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-[10px] bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400">
                            <Star class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-gray-900 dark:text-gray-100">Top 10 Destinasi Populer</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Berdasarkan jumlah views</p>
                        </div>
                    </div>
                    <div v-if="loading" class="space-y-2.5" aria-hidden="true">
                        <div v-for="i in 5" :key="i" class="h-10 rounded-lg bg-gray-100 dark:bg-[#16342a] animate-pulse"></div>
                    </div>
                    <div v-else class="space-y-1 max-h-64 overflow-y-auto">
                        <div
                            v-for="(dest, i) in topDestinations"
                            :key="dest.id"
                            class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-[#0e2620] transition-colors"
                        >
                            <span class="w-6 h-6 rounded-full bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400 flex items-center justify-center text-[10px] font-bold flex-shrink-0" aria-hidden="true">{{ i + 1 }}</span>
                            <div class="flex-1 min-w-0">
                                <RouterLink
                                    :to="`/admin/destinations/${dest.id}/edit`"
                                    class="text-xs font-semibold text-gray-900 dark:text-gray-100 hover:text-primary-700 dark:hover:text-primary-400 truncate block transition-colors"
                                >
                                    {{ dest.name }}
                                </RouterLink>
                                <p class="text-[10px] text-gray-500 dark:text-gray-400">{{ formatNumber(dest.views_count || 0) }} views &bull; {{ dest.city }}</p>
                            </div>
                        </div>
                        <p v-if="!topDestinations.length" class="text-gray-400 dark:text-gray-500 text-xs text-center py-4">Belum ada data</p>
                    </div>
                </AppCard>
            </div>

            <!-- Recent destinations -->
            <AppCard>
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-[10px] bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400">
                        <MapPin class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-gray-900 dark:text-gray-100">Destinasi Terbaru</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">8 destinasi terakhir ditambahkan</p>
                    </div>
                </div>
                <div v-if="loading" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3" aria-hidden="true">
                    <div v-for="i in 4" :key="i" class="rounded-xl overflow-hidden border border-gray-200 dark:border-[#1d4335]">
                        <div class="aspect-video bg-gray-100 dark:bg-[#16342a] animate-pulse"></div>
                        <div class="p-3 space-y-2">
                            <div class="h-3.5 w-full bg-gray-100 dark:bg-[#16342a] rounded animate-pulse"></div>
                            <div class="h-3 w-24 bg-gray-100 dark:bg-[#16342a] rounded animate-pulse"></div>
                        </div>
                    </div>
                </div>
                <div v-else class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                    <div
                        v-for="dest in recentDestinations"
                        :key="dest.id"
                        class="group rounded-xl overflow-hidden border border-gray-200 dark:border-[#1d4335] bg-white dark:bg-[#10281f] transition-colors hover:border-primary-300 dark:hover:border-primary-700"
                    >
                        <div class="aspect-video bg-gray-100 dark:bg-[#16342a] relative overflow-hidden">
                            <img
                                v-if="dest.cover_url"
                                :src="dest.cover_url"
                                :alt="`Foto destinasi ${dest.name}`"
                                loading="lazy"
                                class="w-full h-full object-cover"
                                @error="$event.target.src = '/images/placeholder-no-image.svg'"
                            >
                            <div v-else class="w-full h-full flex items-center justify-center">
                                <MapPin class="w-8 h-8 text-gray-300 dark:text-gray-600" aria-hidden="true" />
                            </div>
                            <span
                                v-if="dest.is_featured"
                                class="absolute top-2 right-2 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-status-warning/15 text-status-warning text-[9px] font-bold"
                            >
                                <Star class="w-2.5 h-2.5 fill-current" aria-hidden="true" /> Unggulan
                            </span>
                        </div>
                        <div class="p-3">
                            <RouterLink
                                :to="`/admin/destinations/${dest.id}/edit`"
                                class="text-xs font-bold text-gray-900 dark:text-gray-100 hover:text-primary-700 dark:hover:text-primary-400 truncate block transition-colors"
                            >
                                {{ dest.name }}
                            </RouterLink>
                            <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-1">
                                <MapPin class="w-2.5 h-2.5 flex-shrink-0" aria-hidden="true" />
                                <span class="truncate">{{ dest.city }}</span>
                            </p>
                        </div>
                    </div>
                    <p v-if="!recentDestinations.length" class="col-span-full text-gray-400 dark:text-gray-500 text-xs text-center py-8">Belum ada destinasi</p>
                </div>
            </AppCard>
        </template>
    </AdminPageShell>
</template>
