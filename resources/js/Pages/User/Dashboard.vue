<script setup>
import { ref, onMounted, inject } from 'vue';
import HeroBanner from './Partials/HeroBanner.vue';
import QuickActions from './Partials/QuickActions.vue';
import RecentBookings from './Partials/RecentBookings.vue';
import NewsArticles from './Partials/NewsArticles.vue';
import Sidebar from './Partials/Sidebar.vue';
const auth = inject('auth', ref(null)); const stats = ref({ totalBookings: 0, activeTickets: 0, pendingPayments: 0 }); const recentBookings = ref([]); const recentNews = ref([]); const recentArticles = ref([]); const error = ref('');
const fetchData = async () => { error.value = ''; try { const response = await fetch('/dashboard', { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'include' }); if (!response.ok) throw new Error('Dashboard belum dapat dimuat.'); const data = await response.json(); stats.value = data.stats || stats.value; recentBookings.value = data.recentBookings || []; recentNews.value = data.recentNews || []; recentArticles.value = data.recentArticles || []; } catch (err) { error.value = err.message; } };
onMounted(fetchData);
</script>
<template><main class="min-h-screen bg-gray-50 dark:bg-[#0b111b]"><HeroBanner :stats="stats" :auth="{ user: auth }" /><section id="dashboard-content" class="py-10 sm:py-12"><div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"><div v-if="error" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300">{{ error }}</div><div class="grid gap-7 lg:grid-cols-[minmax(0,2fr)_minmax(17rem,1fr)]"><div class="space-y-6"><QuickActions /><RecentBookings :bookings="recentBookings" /><NewsArticles :news="recentNews" :articles="recentArticles" /></div><Sidebar /></div></div></section></main></template>
