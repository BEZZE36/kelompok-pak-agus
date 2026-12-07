<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import TestimonialHero from './Partials/TestimonialHero.vue';
import TestimonialGrid from './Partials/TestimonialGrid.vue';
const route = useRoute(); const feedbacks = ref({ data: [], current_page: 1, last_page: 1 }); const avgRating = ref(0); const totalReviews = ref(0); const user = ref(null); const loading = ref(true); const error = ref('');
const fetchUser = async () => { try { const response = await fetch('/api/auth/user', { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'include' }); if (response.ok) user.value = await response.json(); } catch {} };
const fetchTestimonials = async () => { loading.value = true; error.value = ''; try { const response = await fetch(`/api/testimonials?page=${route.query.page || 1}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'include' }); if (!response.ok) throw new Error('Testimoni belum dapat dimuat.'); const data = await response.json(); feedbacks.value = data.feedbacks || feedbacks.value; avgRating.value = data.avgRating || 0; totalReviews.value = data.totalReviews || 0; } catch (err) { error.value = err.message; } finally { loading.value = false; } };
onMounted(() => { fetchUser(); fetchTestimonials(); }); watch(() => route.query.page, fetchTestimonials);
</script>
<template><main class="public-page"><TestimonialHero :avg-rating="avgRating" :total-reviews="totalReviews" /><div v-if="loading" class="public-loading-grid"><div v-for="item in 6" :key="item" class="h-64 animate-pulse rounded-2xl border border-gray-200 bg-white dark:border-slate-700 dark:bg-slate-900" /></div><div v-else-if="error" class="public-error-state"><div class="public-error-state__panel"><h2 class="text-lg font-bold dark:text-white">Testimoni belum dapat ditampilkan</h2><p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ error }}</p><button class="public-filter-action mt-5" @click="fetchTestimonials">Coba lagi</button></div></div><TestimonialGrid v-else :feedbacks="feedbacks" :user="user" /></main></template>
