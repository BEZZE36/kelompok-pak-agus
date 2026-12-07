<script setup>
import { RouterLink } from 'vue-router';
import { BookOpen, ArrowRight, Sparkles } from '@/components/Icons';
import ArticleCard from '@/components/Article/ArticleCard.vue';

defineProps({ articles: { type: Array, default: () => [] } });
</script>

<template>
    <section class="relative overflow-hidden bg-gradient-to-b from-white via-emerald-50/20 to-white py-16 md:py-20 lg:py-24">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mb-10 flex flex-col items-start justify-between gap-4 md:flex-row md:items-end">
                <div class="max-w-xl">
                    <div class="mb-3 inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-emerald-800">
                        <BookOpen class="h-3.5 w-3.5" />
                        <span class="text-[11px] font-semibold">Blog & Artikel</span>
                        <Sparkles class="h-3 w-3 text-emerald-600" />
                    </div>
                    <h2 class="text-balance text-2xl font-black tracking-[-.03em] text-slate-900 sm:text-3xl md:text-4xl">
                        Jelajahi <span class="text-emerald-700">Inspirasi Wisata</span>
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Tips perjalanan dan cerita petualangan dari Lore Lindu.</p>
                </div>
                <RouterLink to="/blog" class="group hidden items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold text-emerald-700 transition-colors hover:bg-emerald-50 md:inline-flex">
                    Lihat Semua
                    <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                </RouterLink>
            </div>

            <div v-if="articles.length" class="grid grid-cols-1 items-stretch gap-5 md:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                <ArticleCard v-for="(article, index) in articles" :key="article.id" :article="article" :index="index" />
            </div>

            <div v-else class="py-12 text-center">
                <div class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-slate-100"><BookOpen class="h-7 w-7 text-slate-400" /></div>
                <p class="text-sm text-slate-500">Belum ada artikel tersedia</p>
            </div>

            <div class="mt-8 text-center md:hidden">
                <RouterLink to="/blog" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-3 text-sm font-semibold text-white">
                    Lihat Semua Artikel <ArrowRight class="h-4 w-4" />
                </RouterLink>
            </div>
        </div>
    </section>
</template>
