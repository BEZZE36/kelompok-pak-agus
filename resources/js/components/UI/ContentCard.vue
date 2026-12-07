<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowRight } from '@/components/Icons';

const props = defineProps({
    to: { type: [String, Object], default: null },
    image: { type: String, default: '' },
    imageAlt: { type: String, default: '' },
    tag: { type: String, default: '' },
    badge: { type: String, default: '' },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    meta: { type: String, default: '' },
    eager: { type: Boolean, default: false },
    actionLabel: { type: String, default: 'Jelajahi' },
});

const hasMedia = computed(() => Boolean(props.image));
const fallback = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 4 3%22%3E%3Crect width=%224%22 height=%223%22 fill=%22%23d7dce2%22/%3E%3C/svg%3E';
</script>

<template>
    <component
        :is="to ? RouterLink : 'article'"
        :to="to"
        :class="[
            'content-card group relative flex h-[360px] flex-col overflow-hidden rounded-2xl border border-gray-100/80 bg-white shadow-lg sm:h-[380px]',
            'transition-[transform,box-shadow,border-color] duration-300 ease-[cubic-bezier(0.2,0,0,1)]',
            to ? 'hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500' : '',
        ]"
    >
        <div v-if="hasMedia" class="relative h-[55%] w-full flex-none overflow-hidden bg-gray-100">
            <img
                :src="image.includes('/images/placeholder') ? fallback : image"
                :alt="imageAlt || title"
                :loading="eager ? 'eager' : 'lazy'"
                :fetchpriority="eager ? 'high' : undefined"
                decoding="async"
                class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-110 motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                @error="$event.target.src = fallback"
            >
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-transparent" aria-hidden="true"></div>
            <div class="absolute left-3 top-3 z-10 flex max-w-[70%] flex-wrap items-center gap-1.5">
                <span v-if="tag" class="rounded-lg border border-white/10 bg-black/45 px-2.5 py-1 text-[10px] font-semibold text-white backdrop-blur-md">{{ tag }}</span>
            </div>
            <span v-if="badge" class="absolute right-3 top-3 z-10 max-w-[44%] truncate rounded-lg bg-white/95 px-2 py-1 text-[9px] font-bold text-gray-900 shadow-lg">{{ badge }}</span>
            <div class="absolute inset-x-0 bottom-0 p-4">
                <h3 class="line-clamp-2 text-base font-bold leading-snug text-white transition-colors group-hover:text-emerald-200">{{ title }}</h3>
                <p v-if="meta" class="mt-1 line-clamp-1 text-[10px] italic text-white/70">{{ meta }}</p>
            </div>
        </div>

        <div class="flex h-[45%] flex-col p-4">
            <p class="line-clamp-4 flex-1 text-[11px] leading-relaxed text-gray-600">
                {{ description || 'Temukan informasi lengkap mengenai kekayaan hayati Taman Nasional Lore Lindu.' }}
            </p>
            <div class="mt-auto flex items-center justify-end border-t border-gray-100 pt-3">
                <span class="content-card__action inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 px-3 py-1.5 text-[10px] font-semibold text-white shadow-lg shadow-emerald-500/20">
                    {{ actionLabel }}
                    <ArrowRight class="h-3 w-3 transition-transform duration-300 group-hover:translate-x-0.5" />
                </span>
            </div>
        </div>
    </component>
</template>

<style scoped>
:global(html.dark) .content-card { background: #0a0a0a; border-color: rgba(255,255,255,.13); box-shadow: 0 12px 30px rgba(0,0,0,.45); }
:global(html.dark) .content-card:hover { border-color: rgba(255,255,255,.24); }
:global(html.dark) .content-card__action { background: #f5f5f5; color: #050505; box-shadow: none; }
@media (prefers-reduced-motion: reduce) {
    .content-card, .content-card img, .content-card svg { transition: none; }
}
</style>
