<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Search } from '@/components/Icons';
import NewsHero from './Partials/NewsHero.vue';
import NewsGrid from './Partials/NewsGrid.vue';

const route = useRoute();
const router = useRouter();
const news = ref({ data: [], current_page: 1, last_page: 1 });
const featuredNews = ref([]);
const filters = ref({});
const stats = ref({ totalViews: 0, totalComments: 0 });
const search = ref('');
const loading = ref(true);
const error = ref('');

const fetchNews = async () => {
    loading.value = true;
    error.value = '';
    search.value = route.query.search || '';
    try {
        const params = new URLSearchParams();
        ['search', 'page'].forEach((key) => route.query[key] && params.set(key, route.query[key]));
        const response = await fetch(`/api/news${params.size ? `?${params}` : ''}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include',
        });
        if (!response.ok) throw new Error('Berita belum dapat dimuat.');
        const data = await response.json();
        news.value = data.news || news.value;
        featuredNews.value = data.featuredNews || [];
        filters.value = data.filters || {};
        stats.value = data.stats || stats.value;
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};
const apply = () => router.push({ path: '/news', query: { search: search.value || undefined } });
onMounted(fetchNews);
watch(() => route.query, fetchNews, { deep: true });
</script>

<template>
    <main class="public-page">
        <NewsHero :total="news.total || 0" :featured="featuredNews.length" :views="stats.totalViews || 0" />
        <section class="public-filter-shell" aria-label="Pencarian berita">
            <form @submit.prevent="apply">
                <label class="relative min-w-0 flex-1 md:max-w-md">
                    <span class="sr-only">Cari berita</span>
                    <Search class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" class="w-full py-2.5 pl-11 pr-4" type="search" placeholder="Cari pengumuman atau kabar terbaru...">
                </label>
                <button class="public-filter-action" type="submit"><Search class="h-4 w-4" />Cari berita</button>
            </form>
        </section>
        <div v-if="loading" class="public-loading-grid" aria-label="Memuat berita">
            <div v-for="item in 6" :key="item" class="h-80 animate-pulse rounded-2xl border border-gray-200 bg-white dark:border-slate-700 dark:bg-slate-900" />
        </div>
        <div v-else-if="error" class="public-error-state">
            <div class="public-error-state__panel">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Berita belum dapat ditampilkan</h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ error }}</p>
                <button class="public-filter-action mt-5" type="button" @click="fetchNews">Coba lagi</button>
            </div>
        </div>
        <NewsGrid v-else :news="news" />
    </main>
</template>
