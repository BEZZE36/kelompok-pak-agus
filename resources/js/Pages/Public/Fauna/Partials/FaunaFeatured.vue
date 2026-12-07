<script setup>
import FaunaCard from './FaunaCard.vue';
defineProps({ featuredFauna: { type: Array, default: () => [] } });
</script>
<template>
    <section v-if="featuredFauna.length" class="border-t border-gray-200 bg-white py-12 dark:border-slate-700 dark:bg-slate-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"><p class="text-xs font-bold uppercase tracking-[0.14em] text-primary-700 dark:text-emerald-400">Satwa yang perlu dikenal</p><h2 class="mt-2 text-2xl font-extrabold text-gray-950 dark:text-white">Fauna unggulan</h2><div class="mt-6 grid gap-5 md:grid-cols-3"><FaunaCard v-for="(item, index) in featuredFauna.slice(0, 3)" :key="item.id" :fauna="item" :index="index" /></div></div>
    </section>
</template>
