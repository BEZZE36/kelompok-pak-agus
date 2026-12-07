<script setup>
import { useRoute, useRouter } from 'vue-router';
import { Camera, Images, MapPin } from '@/components/Icons';

defineProps({ galleries: { type: Array, default: () => [] } });
const route = useRoute();
const router = useRouter();

const openGallery = (slug) => router.push({ path: route.path, query: { ...route.query, item: slug } });
</script>

<template>
    <section class="bg-slate-50 py-16 md:py-20 lg:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mb-10 max-w-2xl">
                <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-3 py-1.5 text-emerald-800">
                    <Camera class="h-3.5 w-3.5" />
                    <span class="text-[11px] font-semibold">Galeri Foto</span>
                </div>
                <h2 class="text-balance text-3xl font-black tracking-[-.035em] text-slate-900 sm:text-4xl">
                    Momen Indah di <span class="text-emerald-700">Taman Nasional</span>
                </h2>
                <p class="mt-4 max-w-[64ch] text-sm leading-7 text-slate-600 sm:text-base">
                    Abadikan kenangan dari keindahan alam Lore Lindu—danau mistis, lembah megalitik, dan hutan yang memikat.
                </p>
            </div>

            <div v-if="galleries.length" class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <button
                    v-for="gallery in galleries.slice(0, 6)"
                    :key="gallery.id"
                    type="button"
                    class="group relative block w-full aspect-[4/3] overflow-hidden rounded-2xl bg-slate-900 text-left shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2"
                    @click="openGallery(gallery.slug)"
                >
                    <img 
                        :src="gallery.image || gallery.image_url" 
                        :alt="gallery.title" 
                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" 
                        loading="lazy" 
                        @error="(event) => event.target.src = '/images/placeholder-no-image.svg'"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent" aria-hidden="true"></div>
                    <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-1 text-[10px] font-bold text-white backdrop-blur-md shadow-sm">
                            <Images class="h-3 w-3" />
                            {{ gallery.category || 'Umum' }}
                        </span>
                        <h3 class="mt-2.5 line-clamp-2 text-base sm:text-lg font-bold text-white group-hover:text-emerald-300 transition-colors">{{ gallery.title }}</h3>
                        <p v-if="gallery.location" class="mt-1 flex items-center gap-1.5 text-xs text-white/80"><MapPin class="h-3.5 w-3.5 flex-shrink-0" />{{ gallery.location }}</p>
                    </div>
                </button>
            </div>

            <div v-else class="grid min-h-64 place-items-center rounded-2xl border border-dashed border-slate-300 bg-white text-center">
                <div><Camera class="mx-auto h-8 w-8 text-slate-300" /><p class="mt-3 text-sm text-slate-500">Belum ada koleksi galeri.</p></div>
            </div>
        </div>
    </section>
</template>

<style scoped>
@media (prefers-reduced-motion:reduce) { button img { transition:none; } }
</style>
