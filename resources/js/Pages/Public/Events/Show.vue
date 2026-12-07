<script setup>
/**
 * Events/Show.vue - Event Detail Page
 * Premium design with hero image, event info, and related events
 */
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import { gsap } from 'gsap';
import LazyImage from '@/components/LazyImage.vue';
import { useSeo, eventSchema } from '@/composables/useSeo.js';
import { ArrowLeft } from '@/components/Icons';

const route = useRoute();
const { updateSeo } = useSeo();

const event = ref(null);
const relatedEvents = ref([]);
const loading = ref(true);
const error = ref(null);

const fetchEvent = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch(`/api/events/${route.params.slug}`, {
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) {
            if (response.status === 404) throw new Error('Event tidak ditemukan');
            throw new Error('Gagal memuat data event');
        }
        const data = await response.json();
        event.value = data.event;
        relatedEvents.value = data.relatedEvents || [];

        // Update SEO with event data
        const ev = event.value;
        updateSeo({
            title: ev.title,
            description: ev.description?.replace(/<[^>]*>/g, '').substring(0, 160) || `Event: ${ev.title}`,
            image: ev.image_url,
            type: 'article',
            jsonLd: eventSchema(ev),
        });

    } catch (err) {
        error.value = err.message;
        console.error('[Event Show] Error:', err);
    } finally {
        loading.value = false;
    }
};

const getTimeBadge = () => {
    if (!event.value) return {};
    if (event.value.is_ongoing) return { text: 'Sedang Berlangsung', color: 'bg-emerald-500', textColor: 'text-emerald-700 dark:text-emerald-300', bgLight: 'bg-emerald-50 dark:bg-emerald-900/30' };
    if (event.value.is_upcoming) return { text: 'Akan Datang', color: 'bg-blue-500', textColor: 'text-blue-700 dark:text-blue-300', bgLight: 'bg-blue-50 dark:bg-blue-900/30' };
    return { text: 'Selesai', color: 'bg-gray-500', textColor: 'text-gray-700 dark:text-gray-300', bgLight: 'bg-gray-50 dark:bg-gray-800' };
};

const mainRef = ref(null);
let ctx;

onMounted(async () => {
    await fetchEvent();
    ctx = gsap.context(() => {
        gsap.fromTo('.detail-section',
            { opacity: 0, y: 30 },
            { opacity: 1, y: 0, duration: 0.5, stagger: 0.1, ease: 'power2.out', delay: 0.2 }
        );
    }, mainRef.value);
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });
</script>

<template>
    <div ref="mainRef">
        <!-- Loading -->
        <div v-if="loading" class="min-h-screen flex items-center justify-center">
            <div class="w-12 h-12 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin"></div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="min-h-screen flex items-center justify-center">
            <div class="text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-red-100 dark:bg-red-900/30 mb-4">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="text-gray-600 dark:text-gray-400 mb-4">{{ error }}</p>
                <router-link to="/events" class="px-6 py-2 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors inline-flex items-center gap-1.5">
                    <ArrowLeft class="w-4 h-4" /> Kembali ke Events
                </router-link>
            </div>
        </div>

        <!-- Content -->
        <template v-else-if="event">
            <!-- Hero Image -->
            <section class="relative h-[40vh] sm:h-[50vh] md:h-[55vh] overflow-hidden">
                <LazyImage
                    :src="event.image_url"
                    :alt="event.title"
                    class="w-full h-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent"></div>

                <!-- Back Button -->
                <router-link
                    to="/events"
                    class="absolute top-4 left-4 sm:top-6 sm:left-6 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white/10 backdrop-blur-md text-white hover:bg-white/20 transition-all"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    Kembali
                </router-link>

                <!-- Title Area -->
                <div class="absolute bottom-0 left-0 right-0 p-6 sm:p-8 md:p-12">
                    <div class="container mx-auto">
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <span :class="['px-3 py-1 rounded-full text-xs font-semibold text-white', getTimeBadge().color]">
                                {{ getTimeBadge().text }}
                            </span>
                            <span class="px-3 py-1 rounded-full text-xs font-medium bg-white/15 backdrop-blur-sm text-white">
                                {{ event.category_label }}
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold text-white tracking-tight">
                            {{ event.title }}
                        </h1>
                    </div>
                </div>
            </section>

            <!-- Event Info -->
            <section class="relative py-10 sm:py-14 bg-gradient-to-b from-gray-50 to-white dark:from-gray-900 dark:to-gray-950">
                <div class="container mx-auto px-4">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        <!-- Main Content -->
                        <div class="lg:col-span-2 space-y-6">
                            <!-- Description -->
                            <div class="detail-section bg-white dark:bg-gray-800 rounded-2xl p-6 sm:p-8 shadow-sm border border-gray-100 dark:border-gray-700/50">
                                <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Tentang Event</h2>
                                <p v-if="event.description" class="text-gray-600 dark:text-gray-300 leading-relaxed mb-6">
                                    {{ event.description }}
                                </p>
                                <div v-if="event.content" class="prose prose-emerald dark:prose-invert max-w-none" v-html="event.content"></div>
                                <p v-if="!event.description && !event.content" class="text-gray-400 dark:text-gray-500 italic">
                                    Deskripsi belum tersedia.
                                </p>
                            </div>

                            <!-- Related Events -->
                            <div v-if="relatedEvents.length > 0" class="detail-section">
                                <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Event Terkait</h2>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <router-link
                                        v-for="related in relatedEvents"
                                        :key="related.id"
                                        :to="`/events/${related.slug}`"
                                        class="group flex gap-4 bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700/50 hover:border-emerald-200 dark:hover:border-emerald-700/50 transition-all"
                                    >
                                        <LazyImage
                                            :src="related.image_url"
                                            :alt="related.title"
                                            class="w-20 h-20 rounded-lg object-cover shrink-0"
                                        />
                                        <div class="min-w-0">
                                            <h4 class="font-semibold text-gray-900 dark:text-white text-sm line-clamp-2 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                                                {{ related.title }}
                                            </h4>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                                {{ related.formatted_date_range }}
                                            </p>
                                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                                {{ related.formatted_price }}
                                            </span>
                                        </div>
                                    </router-link>
                                </div>
                            </div>
                        </div>

                        <!-- Sidebar -->
                        <div class="space-y-6">
                            <!-- Info Card -->
                            <div class="detail-section bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-sm border border-gray-100 dark:border-gray-700/50 sticky top-24">
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-5">Informasi Event</h3>

                                <!-- Price -->
                                <div class="flex items-center gap-3 mb-5 p-3 rounded-xl" :class="getTimeBadge().bgLight">
                                    <div class="w-10 h-10 rounded-xl bg-emerald-500 flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Harga Tiket</p>
                                        <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400">{{ event.formatted_price }}</p>
                                    </div>
                                </div>

                                <!-- Details List -->
                                <div class="space-y-4">
                                    <!-- Date -->
                                    <div class="flex items-start gap-3">
                                        <svg class="w-5 h-5 text-emerald-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Tanggal & Waktu</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ event.formatted_date_range }}</p>
                                        </div>
                                    </div>

                                    <!-- Location -->
                                    <div v-if="event.location" class="flex items-start gap-3">
                                        <svg class="w-5 h-5 text-emerald-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Lokasi</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ event.location }}</p>
                                        </div>
                                    </div>

                                    <!-- Capacity -->
                                    <div v-if="event.capacity" class="flex items-start gap-3">
                                        <svg class="w-5 h-5 text-emerald-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Kapasitas</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ event.capacity }} orang</p>
                                        </div>
                                    </div>

                                    <!-- Category -->
                                    <div class="flex items-start gap-3">
                                        <svg class="w-5 h-5 text-emerald-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Kategori</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ event.category_label }}</p>
                                        </div>
                                    </div>

                                    <!-- Status -->
                                    <div class="flex items-start gap-3">
                                        <svg class="w-5 h-5 text-emerald-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Status</p>
                                            <span :class="['px-2 py-0.5 rounded-full text-xs font-semibold text-white', getTimeBadge().color]">
                                                {{ getTimeBadge().text }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </template>
    </div>
</template>

<style scoped>
.detail-section { will-change: transform, opacity; }
.line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.prose { font-size: 0.95rem; line-height: 1.75; }
.prose h2 { font-size: 1.25rem; margin-top: 1.5em; margin-bottom: 0.5em; }
.prose h3 { font-size: 1.1rem; margin-top: 1.25em; margin-bottom: 0.5em; }
.prose p { margin-bottom: 1em; }
.prose ul, .prose ol { margin-bottom: 1em; padding-left: 1.5em; }
.prose li { margin-bottom: 0.25em; }
.prose img { border-radius: 0.75rem; margin: 1em 0; }
</style>
