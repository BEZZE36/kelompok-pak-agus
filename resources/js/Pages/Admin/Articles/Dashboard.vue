<script setup>
/**
 * Admin Articles Dashboard - Premium Modern Design
 */
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import {
    FileText, Eye, Heart, MessageCircle, Star, TrendingUp, BarChart3, Sparkles,
    Calendar, ChevronDown, Check, RefreshCw, Clock, PenTool
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state
const stats = ref({});
const viewsChart = ref({ data: [], labels: [] });
const topArticles = ref([]);
const recentArticles = ref([]);
const loading = ref(true);
const error = ref(null);
const refreshing = ref(false);

// Date filter state
const showDropdown = ref(false);
const customStart = ref('');
const customEnd = ref('');
const periodLabel = ref('30 Hari Terakhir');

const presetPeriods = [
    { label: 'Hari Ini', value: 'today' },
    { label: '7 Hari Terakhir', value: '7days' },
    { label: '30 Hari Terakhir', value: '30days' },
    { label: 'Bulan Ini', value: 'this_month' },
    { label: 'Bulan Lalu', value: 'last_month' },
];

let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.period) queryParams.append('period', route.query.period);
        if (route.query.start_date) queryParams.append('start_date', route.query.start_date);
        if (route.query.end_date) queryParams.append('end_date', route.query.end_date);
        
        const response = await fetch(`/admin/articles/api/dashboard?${queryParams.toString()}`, {
            headers: { 
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Failed to fetch dashboard data');
        
        const data = await response.json();
        stats.value = data.stats || {};
        viewsChart.value = data.viewsChart || { data: [], labels: [] };
        topArticles.value = data.topArticles || [];
        recentArticles.value = data.recentArticles || [];
        periodLabel.value = data.periodLabel || '30 Hari Terakhir';
    } catch (err) {
        console.error('Error fetching dashboard:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
        refreshing.value = false;
    }
};

watch(() => route.query, () => {
    if (route.path === '/admin/articles/dashboard') fetchData();
}, { deep: true });

onMounted(async () => {
    await fetchData();
    
    // Wait for DOM to update after loading state changes
    await nextTick();
    
    ctx = gsap.context(() => {
        gsap.fromTo('.header-content', { opacity: 0, y: -20 }, { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out' });
        gsap.fromTo('.stat-card', { opacity: 0, y: 20, scale: 0.95 }, { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, delay: 0.2, ease: 'back.out(1.7)' });
        gsap.fromTo('.status-card', { opacity: 0, scale: 0.9 }, { opacity: 1, scale: 1, duration: 0.5, stagger: 0.15, delay: 0.3, ease: 'back.out(1.5)' });
        gsap.fromTo('.chart-section', { opacity: 0, y: 30 }, { opacity: 1, y: 0, duration: 0.6, stagger: 0.2, delay: 0.4, ease: 'power2.out' });
        gsap.fromTo('.bottom-section', { opacity: 0, x: -20 }, { opacity: 1, x: 0, duration: 0.5, stagger: 0.15, delay: 0.6, ease: 'power2.out' });
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

// Date filter handlers
const openDropdown = () => { showDropdown.value = true; };
const closeDropdown = () => { showDropdown.value = false; };

const selectPeriod = (period) => {
    router.push(`/admin/articles/dashboard?period=${period.value}`);
    closeDropdown();
};

const applyCustomRange = () => {
    if (customStart.value && customEnd.value) {
        router.push(`/admin/articles/dashboard?start_date=${customStart.value}&end_date=${customEnd.value}`);
        closeDropdown();
    }
};

const refresh = () => {
    refreshing.value = true;
    fetchData();
};

const formatNumber = (num) => {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
    return num?.toString() || '0';
};

const viewsData = computed(() => viewsChart.value?.data || []);
const viewsLabels = computed(() => viewsChart.value?.labels || []);
const chartMax = computed(() => Math.max(...viewsData.value, 1));
</script>

<template>
    <div>
        <div class="min-h-screen space-y-5">
        <!-- Premium Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-500 via-indigo-500 to-violet-500 p-6 shadow-2xl">
            <div class="absolute inset-0 overflow-hidden pointer-events-none">
                <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
            </div>
            <div class="absolute top-6 left-20 w-2 h-2 bg-white/30 rounded-full animate-bounce"></div>
            <div class="absolute top-12 right-32 w-1.5 h-1.5 bg-blue-300/50 rounded-full animate-bounce" style="animation-delay: 0.4s"></div>
            
            <div class="header-content relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <BarChart3 class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Dashboard Artikel</h1>
                            <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">
                                {{ formatNumber(stats?.total || 0) }} Total
                            </span>
                        </div>
                        <p class="text-blue-100/80 text-xs">Statistik & analitik artikel</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-3">
                    <!-- Date Filter -->
                    <button @click.stop="openDropdown" type="button"
                        class="flex items-center gap-2 px-4 py-2 rounded-xl bg-white/15 backdrop-blur-xl ring-1 ring-white/25 text-white hover:bg-white/25 transition-all cursor-pointer">
                        <Calendar class="w-4 h-4" />
                        <span class="text-xs font-medium">{{ periodLabel }}</span>
                        <ChevronDown :class="['w-4 h-4 transition-transform', showDropdown ? 'rotate-180' : '']" />
                    </button>
                    
                    <!-- Refresh -->
                    <button @click="refresh" :disabled="refreshing" type="button"
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25 text-white hover:bg-white/25 transition-all disabled:opacity-50 cursor-pointer">
                        <RefreshCw :class="['w-4 h-4', refreshing ? 'animate-spin' : '']" />
                    </button>
                    
                    <!-- Manage Button -->
                    <RouterLink to="/admin/articles" class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-blue-600 text-xs font-bold hover:bg-blue-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                        <FileText class="w-4 h-4 group-hover:scale-110 transition-transform" />
                        <span>Kelola Artikel</span>
                        <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                    </RouterLink>
                </div>
            </div>
        </div>

        <!-- Loading Skeleton -->
        <div v-if="loading" class="space-y-5">
            <!-- Stats Grid Skeleton -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
                <div v-for="i in 5" :key="i" class="relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-gradient-to-br from-gray-200 to-gray-100 animate-pulse flex-shrink-0"></div>
                        <div class="flex-1 min-w-0">
                            <div class="h-6 w-16 bg-gray-200 rounded mb-2 animate-pulse"></div>
                            <div class="h-3 w-20 bg-gray-200 rounded animate-pulse"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Cards Skeleton -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div v-for="i in 3" :key="i" class="relative overflow-hidden rounded-xl bg-gradient-to-br from-gray-200 to-gray-300 p-4">
                    <div class="absolute -top-10 -right-10 w-24 h-24 bg-white/20 rounded-full blur-2xl"></div>
                    <div class="h-8 w-16 bg-white/30 rounded mb-2 animate-pulse"></div>
                    <div class="h-4 w-24 bg-white/30 rounded animate-pulse"></div>
                </div>
            </div>

            <!-- Charts Row Skeleton -->
            <div class="grid lg:grid-cols-2 gap-5">
                <div v-for="i in 2" :key="i" class="rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-gray-200 to-gray-100 animate-pulse flex-shrink-0"></div>
                        <div class="h-4 w-32 bg-gray-200 rounded animate-pulse"></div>
                    </div>
                    <div class="h-48 bg-gradient-to-t from-gray-100 to-gray-50 rounded-lg animate-pulse relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent animate-shimmer"></div>
                    </div>
                </div>
            </div>

            <!-- Recent Articles Skeleton -->
            <div class="rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                <div class="flex items-center gap-2 mb-4">
                    <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-gray-200 to-gray-100 animate-pulse flex-shrink-0"></div>
                    <div class="h-4 w-32 bg-gray-200 rounded animate-pulse"></div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 gap-3">
                    <div v-for="i in 8" :key="i" class="rounded-xl overflow-hidden border border-gray-100">
                        <div class="aspect-video bg-gradient-to-br from-gray-200 to-gray-100 animate-pulse relative overflow-hidden">
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent animate-shimmer"></div>
                        </div>
                        <div class="p-3">
                            <div class="h-4 w-full bg-gray-200 rounded mb-2 animate-pulse"></div>
                            <div class="h-3 w-24 bg-gray-200 rounded animate-pulse"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="rounded-xl bg-red-50 border border-red-200 p-4">
            <p class="text-sm text-red-600">{{ error }}</p>
        </div>

        <!-- Content -->
        <div v-else class="space-y-5">
            <!-- Stats Grid -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30 group-hover:scale-110 transition-transform">
                            <FileText class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ formatNumber(stats?.total || 0) }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Total Artikel</p>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-teal-100 to-cyan-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-teal-500 to-cyan-600 shadow-lg shadow-teal-500/30 group-hover:scale-110 transition-transform">
                            <Eye class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ formatNumber(stats?.total_views || 0) }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Total Views</p>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-pink-100 to-rose-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-pink-500 to-rose-600 shadow-lg shadow-pink-500/30 group-hover:scale-110 transition-transform">
                            <Heart class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ formatNumber(stats?.total_likes || 0) }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Total Likes</p>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-violet-100 to-purple-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 shadow-lg shadow-violet-500/30 group-hover:scale-110 transition-transform">
                            <MessageCircle class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ formatNumber(stats?.total_comments || 0) }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Komentar</p>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-amber-100 to-yellow-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-yellow-600 shadow-lg shadow-amber-500/30 group-hover:scale-110 transition-transform">
                            <Star class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ stats?.featured || 0 }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Unggulan</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="status-card group relative overflow-hidden bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl p-4 text-white shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute -top-10 -right-10 w-24 h-24 bg-white/10 rounded-full blur-2xl"></div>
                    <p class="text-2xl font-black">{{ stats?.published || 0 }}</p>
                    <p class="text-xs font-medium opacity-80">Dipublikasikan</p>
                </div>
                <div class="status-card group relative overflow-hidden bg-gradient-to-br from-yellow-500 to-orange-500 rounded-xl p-4 text-white shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute -top-10 -right-10 w-24 h-24 bg-white/10 rounded-full blur-2xl"></div>
                    <p class="text-2xl font-black">{{ stats?.draft || 0 }}</p>
                    <p class="text-xs font-medium opacity-80">Draft</p>
                </div>
                <div class="status-card group relative overflow-hidden bg-gradient-to-br from-blue-500 to-cyan-500 rounded-xl p-4 text-white shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute -top-10 -right-10 w-24 h-24 bg-white/10 rounded-full blur-2xl"></div>
                    <p class="text-2xl font-black">{{ stats?.scheduled || 0 }}</p>
                    <p class="text-xs font-medium opacity-80">Terjadwal</p>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="grid lg:grid-cols-2 gap-5">
                <!-- Views Chart -->
                <div class="chart-section rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 shadow-md">
                            <TrendingUp class="w-4 h-4 text-white" />
                        </div>
                        Views per Hari
                    </h3>
                    <div v-if="viewsData.length > 0" class="h-48 flex items-end gap-1 px-2">
                        <div v-for="(val, i) in viewsData" :key="i" 
                            class="flex-1 bg-gradient-to-t from-blue-500 to-indigo-400 rounded-t-md hover:from-blue-600 hover:to-indigo-500 transition-all cursor-pointer relative group min-w-[8px]"
                            :style="{ height: Math.max((val / chartMax) * 100, 2) + '%' }">
                            <div class="absolute -top-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white text-[10px] px-2 py-1 rounded opacity-0 group-hover:opacity-100 whitespace-nowrap z-10 shadow-lg pointer-events-none">
                                {{ viewsLabels[i] }}: {{ val }}
                            </div>
                        </div>
                    </div>
                    <div v-else class="h-48 flex items-center justify-center text-gray-400 text-sm">
                        Belum ada data views
                    </div>
                </div>

                <!-- Top Articles -->
                <div class="chart-section rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 shadow-md">
                            <Star class="w-4 h-4 text-white" />
                        </div>
                        Top 10 Artikel Populer
                    </h3>
                    <div class="space-y-2.5 max-h-48 overflow-y-auto">
                        <div v-for="(article, i) in topArticles" :key="article.id" class="flex items-center gap-3 group p-2 rounded-lg hover:bg-gray-50 transition-colors">
                            <span class="w-6 h-6 bg-gradient-to-br from-blue-500 to-indigo-600 text-white rounded-full flex items-center justify-center text-[10px] font-bold shadow-sm flex-shrink-0">{{ i + 1 }}</span>
                            <div class="flex-1 min-w-0">
                                <RouterLink :to="`/admin/articles/${article.id}/edit`" class="text-xs font-medium text-gray-900 group-hover:text-blue-600 truncate block transition-colors">
                                    {{ article.title }}
                                </RouterLink>
                                <p class="text-[10px] text-gray-400">{{ formatNumber(article.views_count || 0) }} views • {{ article.category }}</p>
                            </div>
                        </div>
                        <p v-if="!topArticles?.length" class="text-gray-400 text-xs text-center py-4">Belum ada data</p>
                    </div>
                </div>
            </div>

            <!-- Recent Articles -->
            <div class="bottom-section rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md">
                        <PenTool class="w-4 h-4 text-white" />
                    </div>
                    Artikel Terbaru
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 gap-3">
                    <div v-for="article in recentArticles" :key="article.id" class="group rounded-xl overflow-hidden border border-gray-100 hover:shadow-lg transition-all">
                        <div class="aspect-video bg-gray-100 relative overflow-hidden">
                            <img 
                                v-if="article.image_url" 
                                :src="article.image_url" 
                                :alt="article.title"
                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                                @error="$event.target.src = '/assets/tnll-logo.png'"
                            />
                            <div v-else class="w-full h-full flex items-center justify-center bg-gradient-to-br from-gray-100 to-gray-200">
                                <FileText class="w-8 h-8 text-gray-400" />
                            </div>
                            <div v-if="article.is_featured" class="absolute top-2 right-2">
                                <span class="px-1.5 py-0.5 rounded text-[8px] font-bold bg-amber-500 text-white shadow-md">Unggulan</span>
                            </div>
                            <div v-if="article.category" class="absolute top-2 left-2">
                                <span class="px-1.5 py-0.5 rounded text-[8px] font-bold bg-blue-500 text-white shadow-md">
                                    {{ article.category }}
                                </span>
                            </div>
                        </div>
                        <div class="p-3">
                            <RouterLink :to="`/admin/articles/${article.id}/edit`" class="text-xs font-bold text-gray-900 group-hover:text-blue-600 truncate block transition-colors">{{ article.title }}</RouterLink>
                            <div class="flex items-center gap-2 mt-1 text-[10px] text-gray-400">
                                <Clock class="w-3 h-3" />
                                <span>{{ article.reading_time || '5' }} menit baca</span>
                            </div>
                        </div>
                    </div>
                    <p v-if="!recentArticles?.length" class="col-span-full text-gray-400 text-xs text-center py-8">Belum ada artikel</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Date Filter Dropdown -->
    <Teleport to="body">
        <div v-if="showDropdown" class="fixed inset-0 z-[99998]" @click="closeDropdown"></div>
        <Transition 
            enter-active-class="transition ease-out duration-200" 
            enter-from-class="opacity-0 translate-y-2 scale-95" 
            enter-to-class="opacity-100 translate-y-0 scale-100" 
            leave-active-class="transition ease-in duration-150" 
            leave-from-class="opacity-100 translate-y-0 scale-100" 
            leave-to-class="opacity-0 translate-y-2 scale-95">
            <div v-if="showDropdown" class="fixed top-24 right-6 w-72 bg-white rounded-xl shadow-2xl border border-gray-100 overflow-hidden z-[99999]" @click.stop>
                <div class="p-3 border-b border-gray-100">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Pilih Periode</p>
                    <div class="space-y-1">
                        <button v-for="period in presetPeriods" :key="period.value" @click="selectPeriod(period)" type="button"
                            :class="['w-full flex items-center justify-between px-3 py-2 text-xs font-medium rounded-lg transition-all cursor-pointer', periodLabel === period.label ? 'bg-blue-100 text-blue-700' : 'text-gray-700 hover:bg-gray-50']">
                            {{ period.label }}
                            <Check v-if="periodLabel === period.label" class="w-4 h-4 text-blue-500" />
                        </button>
                    </div>
                </div>
                <div class="p-3 bg-gray-50">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Rentang Kustom</p>
                    <div class="grid grid-cols-2 gap-2 mb-2">
                        <div>
                            <label class="text-[10px] text-gray-500 mb-1 block">Dari</label>
                            <input type="date" v-model="customStart" class="w-full px-2 py-1.5 text-xs border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" />
                        </div>
                        <div>
                            <label class="text-[10px] text-gray-500 mb-1 block">Sampai</label>
                            <input type="date" v-model="customEnd" class="w-full px-2 py-1.5 text-xs border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" />
                        </div>
                    </div>
                    <button @click="applyCustomRange" :disabled="!customStart || !customEnd" type="button"
                        class="w-full py-2 bg-gradient-to-r from-blue-500 to-indigo-600 text-white text-xs font-semibold rounded-lg disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer hover:shadow-lg transition-all">
                        Terapkan
                    </button>
                </div>
            </div>
        </Transition>
    </Teleport>
    </div>
</template>

<style scoped>
@keyframes shimmer {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(100%);
    }
}

.animate-shimmer {
    animation: shimmer 2s ease-in-out infinite;
}
</style>
