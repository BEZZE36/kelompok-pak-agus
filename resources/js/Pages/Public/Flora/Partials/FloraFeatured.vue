<script setup>
import FloraCard from './FloraCard.vue';
defineProps({ featuredFlora: { type: Array, default: () => [] } });
</script>
<template>
    <section v-if="featuredFlora.length" class="border-t border-gray-200 bg-white py-12 dark:border-slate-700 dark:bg-slate-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"><p class="text-xs font-bold uppercase tracking-[0.14em] text-primary-700 dark:text-emerald-400">Pilihan konservasi</p><h2 class="mt-2 text-2xl font-extrabold text-gray-950 dark:text-white">Flora unggulan</h2><div class="mt-6 grid gap-5 md:grid-cols-3"><FloraCard v-for="(item, index) in featuredFlora.slice(0, 3)" :key="item.id" :flora="item" :index="index" /></div></div>
    </section>
</template>
