<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import FaunaHero from './Partials/FaunaHero.vue';
import FaunaFilter from './Partials/FaunaFilter.vue';
import FaunaGrid from './Partials/FaunaGrid.vue';
const route = useRoute();
const fauna = ref({ data: [], current_page: 1, last_page: 1 });
const categories = ref({});
const conservationStatuses = ref({});
const featuredFauna = ref([]);
const filters = ref({});
const stats = ref({ totalFauna: 0, totalEndemic: 0, totalEndangered: 0, totalViews: 0 });
const loading = ref(true);
const error = ref('');
const fetchFauna = async () => { loading.value = true; error.value = ''; try { const params = new URLSearchParams(); ['search','category','status','page'].forEach((key) => route.query[key] && params.set(key, route.query[key])); const response = await fetch(`/api/fauna${params.size ? `?${params}` : ''}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'include' }); if (!response.ok) throw new Error('Data fauna belum dapat dimuat.'); const data = await response.json(); fauna.value = data.fauna || fauna.value; categories.value = data.categories || {}; conservationStatuses.value = data.conservationStatuses || {}; featuredFauna.value = data.featuredFauna || []; filters.value = data.filters || {}; stats.value = data.stats || stats.value; } catch (err) { error.value = err.message; } finally { loading.value = false; } };
onMounted(fetchFauna); watch(() => route.query, fetchFauna, { deep: true });
</script>
<template><main class="public-page"><FaunaHero :total="stats.totalFauna || fauna.total || 0" :endemic="stats.totalEndemic || 0" :endangered="stats.totalEndangered || 0" /><div v-if="loading" class="public-loading-grid"><div v-for="item in 6" :key="item" class="h-80 animate-pulse rounded-2xl border border-gray-200 bg-white dark:border-slate-700 dark:bg-slate-900" /></div><div v-else-if="error" class="public-error-state"><div class="public-error-state__panel"><h2 class="text-lg font-bold dark:text-white">Fauna belum dapat ditampilkan</h2><p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ error }}</p><button class="public-filter-action mt-5" @click="fetchFauna">Coba lagi</button></div></div><template v-else><FaunaFilter :categories="categories" :conservation-statuses="conservationStatuses" :filters="filters" /><FaunaGrid :fauna="fauna" /></template></main></template>
