<script setup>
/**
 * Events/Index.vue - Public Events Listing
 * Premium design with category filters and time-based sections
 */
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import LazyImage from '@/components/LazyImage.vue';
import Skeleton from '@/components/Skeleton.vue';
import { ArrowRight, ArrowLeft } from '@/components/Icons';

gsap.registerPlugin(ScrollTrigger);

// State
const events = ref([]);
const stats = ref({ total: 0, upcoming: 0, ongoing: 0, categories: {} });
const loading = ref(true);
const error = ref(null);
const currentPage = ref(1);
const lastPage = ref(1);
const selectedCategory = ref('all');
const selectedTime = ref('upcoming');
const searchQuery = ref('');
const searchTimeout = ref(null);

const categories = computed(() => {
    return [
        { key: 'all', label: 'Semua', icon: 'grid' },
        ...Object.entries(stats.value.categories || {}).map(([key, label]) => ({ key, label }))
    ];
});

const timeFilters = [
    { key: 'upcoming', label: 'Akan Datang', icon: 'calendar-clock' },
    { key: 'past', label: 'Selesai', icon: 'history' },
];

// Fetch events
const fetchEvents = async (page = 1) => {
    loading.value = true;
    error.value = null;
    try {
        const params = new URLSearchParams({
            page: page.toString(),
            ...(selectedCategory.value !== 'all' && { category: selectedCategory.value }),
            ...(selectedTime.value && { time: selectedTime.value }),
            ...(searchQuery.value && { search: searchQuery.value }),
        });

        const response = await fetch(`/api/events?${params}`, {
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) throw new Error('Gagal memuat data event');
        const data = await response.json();
        events.value = data.events?.data || [];
        currentPage.value = data.events?.current_page || 1;
        lastPage.value = data.events?.last_page || 1;
        stats.value = data.stats || stats.value;
    } catch (err) {
        error.value = err.message;
        console.error('[Events] Error:', err);
    } finally {
        loading.value = false;
    }
};

// Watchers for filters
watch([selectedCategory, selectedTime], () => {
    currentPage.value = 1;
    fetchEvents(1);
});

const handleSearch = () => {
    clearTimeout(searchTimeout.value);
    searchTimeout.value = setTimeout(() => {
        currentPage.value = 1;
        fetchEvents(1);
    }, 400);
};

const changePage = (page) => {
    if (page < 1 || page > lastPage.value) return;
    fetchEvents(page);
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

// Date formatting
const formatDate = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric', month: 'short', year: 'numeric'
    });
};

const getEventTimeBadge = (event) => {
    if (event.is_ongoing) return { text: 'Sedang Berlangsung', color: 'bg-emerald-500' };
    if (event.is_upcoming) return { text: 'Akan Datang', color: 'bg-blue-500' };
    return { text: 'Selesai', color: 'bg-gray-500' };
};

// Animations
const mainRef = ref(null);
let ctx;

onMounted(async () => {
    await fetchEvents();
    ctx = gsap.context(() => {
        gsap.fromTo('.event-card',
            { opacity: 0, y: 40 },
            { opacity: 1, y: 0, duration: 0.5, stagger: 0.08, ease: 'power2.out', delay: 0.2 }
        );
    }, mainRef.value);
});

onBeforeUnmount(() => {
    if (ctx) ctx.revert();
    clearTimeout(searchTimeout.value);
});
</script>

<template>
    <div>
        <!-- Hero Section -->
        <section class="relative bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900 py-16 sm:py-20 md:py-24 overflow-hidden">
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute top-10 -right-20 w-72 h-72 bg-emerald-600/20 rounded-full blur-3xl"></div>
                <div class="absolute bottom-10 -left-20 w-56 h-56 bg-teal-500/15 rounded-full blur-3xl"></div>
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-emerald-500/5 rounded-full blur-3xl"></div>
            </div>
            <div class="container mx-auto px-4 relative z-10 text-center">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-sm text-emerald-200 text-sm mb-6">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    {{ stats.upcoming }} event mendatang
                </div>
                <h1 class="text-3xl sm:text-4xl md:text-5xl font-bold text-white mb-4 tracking-tight">
                    Event & Kegiatan
                </h1>
                <p class="text-lg text-emerald-100/80 max-w-2xl mx-auto">
                    Temukan berbagai kegiatan menarik di Taman Nasional Lore Lindu — festival, workshop, hiking, dan program konservasi
                </p>
            </div>
        </section>

        <!-- Main Content -->
        <section ref="mainRef" class="relative py-10 sm:py-14 bg-gradient-to-b from-gray-50 to-white dark:from-gray-900 dark:to-gray-950 min-h-[60vh]">
            <div class="container mx-auto px-4">
                <!-- Search & Filters -->
                <div class="flex flex-col md:flex-row gap-4 mb-8">
                    <!-- Search -->
                    <div class="relative flex-1 max-w-md">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input
                            v-model="searchQuery"
                            @input="handleSearch"
                            type="text"
                            placeholder="Cari event..."
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 transition-all"
                        />
                    </div>

                    <!-- Time Filter -->
                    <div class="flex gap-2">
                        <button
                            v-for="filter in timeFilters"
                            :key="filter.key"
                            @click="selectedTime = selectedTime === filter.key ? '' : filter.key"
                            :class="[
                                'px-4 py-2.5 rounded-xl text-sm font-medium transition-all duration-200',
                                selectedTime === filter.key
                                    ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/25'
                                    : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:border-emerald-300'
                            ]"
                        >
                            {{ filter.label }}
                        </button>
                    </div>
                </div>

                <!-- Category Tabs -->
                <div class="flex gap-2 overflow-x-auto pb-4 mb-6 scrollbar-hide">
                    <button
                        v-for="cat in categories"
                        :key="cat.key"
                        @click="selectedCategory = cat.key"
                        :class="[
                            'px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition-all duration-200',
                            selectedCategory === cat.key
                                ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/25'
                                : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:border-emerald-300'
                        ]"
                    >
                        {{ cat.label }}
                    </button>
                </div>

                <!-- Loading State -->
                <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <Skeleton v-for="i in 6" :key="i" type="card" height="250px" class="shadow-sm" />
                </div>

                <!-- Error State -->
                <div v-else-if="error" class="text-center py-16">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-red-100 dark:bg-red-900/30 mb-4">
                        <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-gray-600 dark:text-gray-400 mb-4">{{ error }}</p>
                    <button @click="fetchEvents()" class="px-6 py-2 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors">Coba Lagi</button>
                </div>

                <!-- Empty State -->
                <div v-else-if="events.length === 0" class="text-center py-16">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-800 mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Belum ada event</h3>
                    <p class="text-gray-500 dark:text-gray-400">Event yang sesuai filter belum tersedia saat ini.</p>
                </div>

                <!-- Events Grid -->
                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <router-link
                        v-for="event in events"
                        :key="event.id"
                        :to="`/events/${event.slug}`"
                        class="event-card group bg-white dark:bg-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 border border-gray-100 dark:border-gray-700/50 hover:border-emerald-200 dark:hover:border-emerald-700/50 hover:-translate-y-1"
                    >
                        <!-- Image -->
                        <div class="relative h-48 overflow-hidden">
                            <LazyImage
                                :src="event.image_url"
                                :alt="event.title"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            />
                            <!-- Time Badge -->
                            <span :class="['absolute top-3 left-3 px-3 py-1 rounded-full text-xs font-semibold text-white', getEventTimeBadge(event).color]">
                                {{ getEventTimeBadge(event).text }}
                            </span>
                            <!-- Category -->
                            <span class="absolute top-3 right-3 px-3 py-1 rounded-full text-xs font-medium bg-white/90 dark:bg-gray-900/90 text-gray-700 dark:text-gray-200 backdrop-blur-sm">
                                {{ event.category_label }}
                            </span>
                            <!-- Price -->
                            <div class="absolute bottom-3 right-3 px-3 py-1 rounded-lg bg-emerald-600/90 text-white text-sm font-bold backdrop-blur-sm">
                                {{ event.formatted_price }}
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="p-5">
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2 line-clamp-2 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                                {{ event.title }}
                            </h3>

                            <!-- Date -->
                            <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-2">
                                <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span class="truncate">{{ event.formatted_date_range }}</span>
                            </div>

                            <!-- Location -->
                            <div v-if="event.location" class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-3">
                                <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span class="truncate">{{ event.location }}</span>
                            </div>

                            <!-- Description -->
                            <p v-if="event.description" class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2">
                                {{ event.description }}
                            </p>

                            <!-- Footer -->
                            <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-100 dark:border-gray-700/50">
                                <span v-if="event.capacity" class="text-xs text-gray-400 dark:text-gray-500">
                                    Kapasitas: {{ event.capacity }} orang
                                </span>
                                <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400 group-hover:underline ml-auto inline-flex items-center gap-1">
                                    Lihat Detail <ArrowRight class="w-3 h-3" />
                                </span>
                            </div>
                        </div>
                    </router-link>
                </div>

                <!-- Pagination -->
                <div v-if="lastPage > 1" class="flex flex-wrap justify-center items-center gap-2 mt-10">
                    <button
                        @click="changePage(currentPage - 1)"
                        :disabled="currentPage === 1"
                        class="px-4 py-2 rounded-xl text-sm font-medium bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-emerald-300 disabled:opacity-40 disabled:cursor-not-allowed transition-all inline-flex items-center gap-1.5"
                    >
                        <ArrowLeft class="w-4 h-4" /> Sebelumnya
                    </button>
                    <span class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ currentPage }} / {{ lastPage }}
                    </span>
                    <button
                        @click="changePage(currentPage + 1)"
                        :disabled="currentPage === lastPage"
                        class="px-4 py-2 rounded-xl text-sm font-medium bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-emerald-300 disabled:opacity-40 disabled:cursor-not-allowed transition-all inline-flex items-center gap-1.5"
                    >
                        Selanjutnya <ArrowRight class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
.event-card { will-change: transform, opacity; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
.scrollbar-hide::-webkit-scrollbar { display: none; }
.line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>
