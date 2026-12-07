<script setup>
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { Search, Image, Video } from '@/components/Icons';
const props = defineProps({ categories: { type: Array, default: () => [] }, destinations: { type: Array, default: () => [] }, filters: { type: Object, default: () => ({}) } });
const router = useRouter();
const search = ref(''); const type = ref(''); const category = ref(''); const destination = ref(''); const sort = ref('newest');
watch(() => props.filters, (value) => { search.value = value?.search || ''; type.value = value?.type || ''; category.value = value?.category || ''; destination.value = value?.destination || ''; sort.value = value?.sort || 'newest'; }, { immediate: true, deep: true });
const apply = () => router.push({ path: '/gallery', query: { search: search.value || undefined, type: type.value || undefined, category: category.value || undefined, destination: destination.value || undefined, sort: sort.value === 'newest' ? undefined : sort.value } });
const setType = (value) => { type.value = value; apply(); };
</script>
<template>
    <section class="public-filter-shell" aria-label="Filter galeri">
        <form @submit.prevent="apply">
            <label class="relative min-w-0 flex-1 md:max-w-sm"><span class="sr-only">Cari galeri</span><Search class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" /><input v-model="search" class="w-full py-2.5 pl-11 pr-4" type="search" placeholder="Cari galeri..."></label>
            <div class="flex flex-wrap gap-2" aria-label="Jenis media"><button class="public-filter-chip" type="button" :aria-pressed="!type" @click="setType('')">Semua</button><button class="public-filter-chip" type="button" :aria-pressed="type === 'image'" @click="setType('image')"><Image class="h-4 w-4" />Foto</button><button class="public-filter-chip" type="button" :aria-pressed="type === 'video'" @click="setType('video')"><Video class="h-4 w-4" />Video</button></div>
            <select v-model="category" class="px-4 py-2.5" aria-label="Kategori galeri" @change="apply"><option value="">Semua kategori</option><option v-for="cat in categories" :key="cat.id" :value="cat.slug">{{ cat.name }}</option></select>
            <select v-model="destination" class="px-4 py-2.5" aria-label="Destinasi" @change="apply"><option value="">Semua destinasi</option><option v-for="item in destinations" :key="item.id" :value="item.id">{{ item.name }}</option></select>
            <select v-model="sort" class="px-4 py-2.5" aria-label="Urutan galeri" @change="apply"><option value="newest">Terbaru</option><option value="popular">Terpopuler</option><option value="alphabetical">A–Z</option></select>
            <button class="public-filter-action" type="submit"><Search class="h-4 w-4" />Cari</button>
        </form>
    </section>
</template>
