<script setup>
import ArticleCard from '@/components/Article/ArticleCard.vue';
defineProps({ featuredArticles: { type: Array, default: () => [] } });
</script>

<template>
    <section v-if="featuredArticles.length" class="border-b border-gray-200 bg-white py-10 dark:border-slate-700 dark:bg-slate-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-primary-700 dark:text-emerald-400">Pilihan editor</p>
            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-gray-950 dark:text-white">Cerita unggulan dari Lore Lindu</h2>
            <div class="mt-6 grid gap-5 md:grid-cols-3">
                <ArticleCard v-for="(item, index) in featuredArticles.slice(0, 3)" :key="item.id" :article="item" :index="index" />
            </div>
        </div>
    </section>
</template>
