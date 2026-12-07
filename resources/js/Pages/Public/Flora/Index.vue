<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import FloraHero from './Partials/FloraHero.vue';
import FloraFilter from './Partials/FloraFilter.vue';
import FloraGrid from './Partials/FloraGrid.vue';
const route = useRoute();
const flora = ref({ data: [], current_page: 1, last_page: 1 });
const categories = ref({});
const featuredFlora = ref([]);
const filters = ref({});
const stats = ref({ totalFlora: 0, totalEndemik: 0, totalLangka: 0, totalViews: 0 });
const loading = ref(true);
const error = ref('');
const fetchFlora = async () => { loading.value = true; error.value = ''; try { const params = new URLSearchParams(); ['search','category','sort','page'].forEach((key) => route.query[key] && params.set(key, route.query[key])); const response = await fetch(`/api/flora${params.size ? `?${params}` : ''}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'include' }); if (!response.ok) throw new Error('Data flora belum dapat dimuat.'); const data = await response.json(); flora.value = data.flora || flora.value; categories.value = data.categories || {}; featuredFlora.value = data.featuredFlora || []; filters.value = data.filters || {}; stats.value = data.stats || stats.value; } catch (err) { error.value = err.message; } finally { loading.value = false; } };
onMounted(fetchFlora); watch(() => route.query, fetchFlora, { deep: true });
</script>
<template><main class="public-page"><FloraHero :total="stats.totalFlora || flora.total || 0" :endemic="stats.totalEndemik || 0" :rare="stats.totalLangka || 0" /><div v-if="loading" class="public-loading-grid"><div v-for="item in 6" :key="item" class="h-80 animate-pulse rounded-2xl border border-gray-200 bg-white dark:border-slate-700 dark:bg-slate-900" /></div><div v-else-if="error" class="public-error-state"><div class="public-error-state__panel"><h2 class="text-lg font-bold dark:text-white">Flora belum dapat ditampilkan</h2><p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ error }}</p><button class="public-filter-action mt-5" @click="fetchFlora">Coba lagi</button></div></div><template v-else><FloraFilter :categories="categories" :filters="filters" /><FloraGrid :flora="flora" /></template></main></template>
