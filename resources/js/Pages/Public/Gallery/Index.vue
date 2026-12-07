<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import GalleryHero from './Partials/GalleryHero.vue';
import GalleryFilter from './Partials/GalleryFilter.vue';
import GalleryGrid from './Partials/GalleryGrid.vue';
import { fetchJson } from '@/utils/fetchJson';
const route = useRoute();
const galleries = ref({ data: [], current_page: 1, last_page: 1 }); const categories = ref([]); const destinations = ref([]); const filters = ref({}); const loading = ref(true); const error = ref('');
const fetchGallery = async () => { loading.value = true; error.value = ''; try { const params = new URLSearchParams(); ['search','type','category','destination','sort','page'].forEach((key) => route.query[key] && params.set(key, route.query[key])); const data = await fetchJson(`/api/gallery${params.size ? `?${params}` : ''}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'include' }); galleries.value = data.galleries || galleries.value; categories.value = data.categories || []; destinations.value = data.destinations || []; filters.value = data.filters || {}; } catch (err) { error.value = err.message; } finally { loading.value = false; } };
onMounted(fetchGallery); watch(() => route.query, fetchGallery, { deep: true });
</script>
<template><main class="public-page"><GalleryHero /><div v-if="loading" class="public-loading-grid"><div v-for="item in 6" :key="item" class="h-72 animate-pulse rounded-2xl border border-gray-200 bg-white dark:border-slate-700 dark:bg-slate-900" /></div><div v-else-if="error" class="public-error-state"><div class="public-error-state__panel"><h2 class="text-lg font-bold dark:text-white">Galeri belum dapat ditampilkan</h2><p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ error }}</p><button class="public-filter-action mt-5" @click="fetchGallery">Coba lagi</button></div></div><template v-else><GalleryFilter :categories="categories" :destinations="destinations" :filters="filters" /><GalleryGrid :galleries="galleries" /></template></main></template>
