<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import BlogHero from './Partials/BlogHero.vue';
import BlogFilter from './Partials/BlogFilter.vue';
import BlogGrid from './Partials/BlogGrid.vue';

const route = useRoute();
const articles = ref({ data: [], current_page: 1, last_page: 1 });
const featuredArticles = ref([]);
const categories = ref({});
const filters = ref({});
const stats = ref({ totalViews: 0, totalComments: 0 });
const loading = ref(true);
const error = ref('');

const fetchBlog = async () => {
    loading.value = true;
    error.value = '';
    try {
        const params = new URLSearchParams();
        ['search', 'category', 'page'].forEach((key) => route.query[key] && params.set(key, route.query[key]));
        const response = await fetch(`/api/blog${params.size ? `?${params}` : ''}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include',
        });
        if (!response.ok) throw new Error('Artikel belum dapat dimuat.');
        const data = await response.json();
        articles.value = data.articles || articles.value;
        featuredArticles.value = data.featuredArticles || [];
        categories.value = data.categories || {};
        filters.value = data.filters || {};
        stats.value = data.stats || stats.value;
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

onMounted(fetchBlog);
watch(() => route.query, fetchBlog, { deep: true });
</script>

<template>
    <main class="public-page">
        <BlogHero :total="articles.total || 0" :featured="featuredArticles.length" :views="stats.totalViews || 0" />
        <div v-if="loading" class="public-loading-grid" aria-label="Memuat artikel">
            <div v-for="item in 6" :key="item" class="h-80 animate-pulse rounded-2xl border border-gray-200 bg-white dark:border-slate-700 dark:bg-slate-900" />
        </div>
        <div v-else-if="error" class="public-error-state">
            <div class="public-error-state__panel">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Artikel belum dapat ditampilkan</h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ error }}</p>
                <button class="public-filter-action mt-5" type="button" @click="fetchBlog">Coba lagi</button>
            </div>
        </div>
        <template v-else>
            <BlogFilter :categories="categories" :filters="filters" />
            <BlogGrid :articles="articles" />
        </template>
    </main>
</template>
