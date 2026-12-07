<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Play, Heart, Eye } from '@/components/Icons';
const props = defineProps({ gallery: { type: Object, required: true } });
const route = useRoute(); const router = useRouter();
const isVideo = computed(() => props.gallery.type === 'video' || props.gallery.media?.some((item) => item.type === 'video'));
const thumbnail = computed(() => props.gallery.thumbnail_url || props.gallery.cover_image_url || props.gallery.media?.[0]?.url || '/images/placeholder-no-image.svg');
const openGallery = () => router.push({ path: route.path, query: { ...route.query, item: props.gallery.slug } });
</script>
<template>
    <button type="button" class="group overflow-hidden rounded-2xl border border-gray-200 bg-white text-left shadow-xs transition-shadow hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 dark:border-slate-700 dark:bg-slate-900 dark:focus-visible:ring-amber-400" @click="openGallery">
        <div class="relative aspect-[4/3] overflow-hidden bg-slate-200 dark:bg-slate-800"><img :src="thumbnail" :alt="gallery.title" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04] motion-reduce:transition-none" loading="lazy" @error="$event.target.src = '/images/placeholder-no-image.svg'"><span v-if="isVideo" class="absolute inset-0 grid place-items-center"><span class="grid h-12 w-12 place-items-center rounded-full bg-black/60 text-white backdrop-blur"><Play class="h-5 w-5 fill-current" /></span></span></div>
        <div class="p-4"><p class="text-[11px] font-bold uppercase tracking-[0.1em] text-primary-700 dark:text-emerald-400">{{ gallery.category?.name || (isVideo ? 'Video' : 'Foto') }}</p><h3 class="mt-2 line-clamp-2 text-base font-bold text-gray-950 dark:text-white">{{ gallery.title }}</h3><div class="mt-3 flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400"><span v-if="gallery.destination" class="mr-auto truncate">{{ gallery.destination.name }}</span><span class="flex items-center gap-1"><Eye class="h-3.5 w-3.5" />{{ gallery.view_count || 0 }}</span><span class="flex items-center gap-1"><Heart class="h-3.5 w-3.5" />{{ gallery.likes_count || 0 }}</span></div></div>
    </button>
</template>
