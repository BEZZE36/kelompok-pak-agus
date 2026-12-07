<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowRight, Calendar, Clock, User } from '@/components/Icons';

const props = defineProps({
    article: { type: Object, required: true },
    index: { type: Number, default: 0 },
    basePath: { type: String, default: '/blog' },
});

const categoryFallbacks = {
    wisata: '/assets/destinations/danau-tambing.webp',
    budaya: '/assets/articles/cagar-biosfer.webp',
    konservasi: '/assets/articles/maleo-endemik.webp',
    edukasi: '/assets/articles/biodiversitas.webp',
    event: '/assets/articles/pemuda-pelestari.webp',
    pengumuman: '/assets/articles/kawasan-tnll.webp',
    berita: '/assets/articles/hutan-hujan.webp',
};

const rawImage = computed(() => props.article.featured_image || props.article.image_url || props.article.image || '');
const image = computed(() => rawImage.value && !rawImage.value.includes('/images/placeholder')
    ? rawImage.value
    : categoryFallbacks[props.article.category] || '/assets/articles/kawasan-tnll.webp');
const category = computed(() => props.article.category_label || props.article.category?.name || props.article.category || 'Artikel');
const excerpt = computed(() => props.article.excerpt || props.article.short_description || 'Baca informasi selengkapnya dari Taman Nasional Lore Lindu.');
const author = computed(() => props.article.author_name || props.article.author?.name || props.article.author || 'Balai Besar TNLL');
const readingTime = computed(() => props.article.reading_time_text || props.article.read_time || props.article.reading_time || '1 menit baca');
const publishedDate = computed(() => {
    if (props.article.formatted_date) return props.article.formatted_date;
    const value = props.article.published_at || props.article.created_at;
    if (!value) return '';
    const parsed = new Date(value);
    return Number.isNaN(parsed.getTime()) ? value : parsed.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
});
</script>

<template>
    <RouterLink
        :to="`${basePath}/${article.slug}`"
        class="article-card group relative flex h-[360px] flex-col overflow-hidden rounded-2xl border border-gray-100/80 bg-white shadow-lg transition-[transform,box-shadow,border-color] duration-300 hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 sm:h-[380px]"
        :style="{ '--article-delay': `${index * 45}ms` }"
    >
        <div class="relative h-[55%] flex-none overflow-hidden bg-gray-100">
            <img :src="image" :alt="article.title" class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-110" :loading="index < 3 ? 'eager' : 'lazy'" @error="event => event.target.src = '/assets/articles/kawasan-tnll.webp'">
            <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent" aria-hidden="true"></div>

            <div class="absolute left-3 top-3 z-10 flex items-center gap-1.5">
                <span class="rounded-lg border border-white/10 bg-black/45 px-2.5 py-1 text-[10px] font-semibold text-white backdrop-blur-md">{{ category }}</span>
                <span v-if="article.is_featured" class="rounded-lg bg-white/95 px-2 py-1 text-[9px] font-bold uppercase text-gray-900 shadow-lg">Pilihan</span>
            </div>

            <div class="absolute inset-x-0 bottom-0 p-4">
                <h3 class="line-clamp-2 text-base font-bold leading-snug text-white transition-colors group-hover:text-emerald-200">{{ article.title }}</h3>
                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] text-white/70">
                    <span v-if="publishedDate" class="flex items-center gap-1"><Calendar class="h-3 w-3" />{{ publishedDate }}</span>
                    <span class="flex items-center gap-1"><Clock class="h-3 w-3" />{{ readingTime }}</span>
                </div>
            </div>
        </div>

        <div class="flex h-[45%] flex-col p-4">
            <p class="line-clamp-3 flex-1 text-[11px] leading-relaxed text-gray-600">{{ excerpt }}</p>
            <div class="mt-auto flex items-center justify-between gap-3 border-t border-gray-100 pt-3">
                <span class="flex min-w-0 items-center gap-1.5 text-[10px] font-medium text-gray-500"><User class="h-3.5 w-3.5 flex-none" /><span class="truncate">{{ author }}</span></span>
                <span class="article-card__action inline-flex flex-none items-center gap-1.5 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 px-3 py-1.5 text-[10px] font-semibold text-white shadow-lg shadow-emerald-500/20">
                    Baca
                    <ArrowRight class="h-3 w-3 transition-transform duration-300 group-hover:translate-x-0.5" />
                </span>
            </div>
        </div>
    </RouterLink>
</template>

<style scoped>
.article-card { animation: article-in .45s cubic-bezier(.22,1,.36,1) var(--article-delay) both; }
:global(html.dark) .article-card { background: #0a0a0a; border-color: rgba(255,255,255,.13); box-shadow: 0 12px 30px rgba(0,0,0,.45); }
:global(html.dark) .article-card:hover { border-color: rgba(255,255,255,.24); }
:global(html.dark) .article-card__action { background: #f5f5f5; color: #050505; box-shadow: none; }
@keyframes article-in { from { opacity: 0; transform: translateY(14px); } }
@media (prefers-reduced-motion: reduce) {
    .article-card { animation: none; transition: none; }
    .article-card img, .article-card svg { transition: none; }
}
</style>
