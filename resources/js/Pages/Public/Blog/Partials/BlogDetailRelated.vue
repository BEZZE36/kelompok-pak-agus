<script setup>
import { RouterLink } from 'vue-router';
import ArticleCard from '@/components/Article/ArticleCard.vue';
defineProps({ relatedArticles: { type: Array, default: () => [] } });
</script>
<template><section v-if="relatedArticles.length" class="border-t border-gray-200 bg-white py-12 dark:border-slate-700 dark:bg-slate-950"><div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8"><div class="flex items-end justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.14em] text-primary-700 dark:text-emerald-400">Lanjut membaca</p><h2 class="mt-2 text-2xl font-extrabold text-gray-950 dark:text-white">Artikel terkait</h2></div><RouterLink to="/blog" class="text-sm font-bold text-primary-700 dark:text-emerald-400">Semua artikel →</RouterLink></div><div class="mt-6 grid gap-5 md:grid-cols-3"><ArticleCard v-for="(item, index) in relatedArticles.slice(0, 3)" :key="item.id" :article="item" :index="index" /></div></div></section></template>
