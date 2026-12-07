<script setup>
import { RouterLink } from 'vue-router';
import { Plus } from '@/components/Icons';
import EmptyState from '@/components/UI/EmptyState.vue';
import PublicPaginationLinks from '@/components/UI/PublicPaginationLinks.vue';
import TestimonialCard from './TestimonialCard.vue';
defineProps({ feedbacks: { type: Object, required: true }, user: { type: Object, default: null } });
</script>
<template>
    <section class="public-listing-section"><div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"><div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.14em] text-primary-700 dark:text-emerald-400">Suara pengunjung</p><h2 class="mt-2 text-2xl font-extrabold text-gray-950 dark:text-white">Kesan yang mereka bagikan</h2></div><RouterLink :to="user ? '/testimonials/create' : '/login'" class="public-filter-action"><Plus class="h-4 w-4" />{{ user ? 'Bagikan pengalaman' : 'Login untuk menulis ulasan' }}</RouterLink></div><div v-if="feedbacks.data?.length" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3"><TestimonialCard v-for="item in feedbacks.data" :key="item.id" :feedback="item" /></div><EmptyState v-else title="Belum ada testimoni" description="Jadilah pengunjung pertama yang membagikan pengalaman." /><PublicPaginationLinks v-if="feedbacks.data?.length" :paginator="feedbacks" base-path="/testimonials" /></div></section>
</template>
