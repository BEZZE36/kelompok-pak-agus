<script setup>
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { Search } from '@/components/Icons';

const props = defineProps({
    categories: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});
const router = useRouter();
const search = ref('');
const category = ref('');

watch(() => props.filters, (value) => {
    search.value = value?.search || '';
    category.value = value?.category || '';
}, { immediate: true, deep: true });

const apply = () => router.push({ path: '/blog', query: { search: search.value || undefined, category: category.value || undefined } });
</script>

<template>
    <section class="public-filter-shell" aria-label="Filter artikel">
        <form @submit.prevent="apply">
            <label class="relative min-w-0 flex-1 md:max-w-md">
                <span class="sr-only">Cari artikel</span>
                <Search class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                <input v-model="search" class="w-full py-2.5 pl-11 pr-4" type="search" placeholder="Cari cerita atau panduan...">
            </label>
            <label>
                <span class="sr-only">Kategori artikel</span>
                <select v-model="category" class="w-full px-4 py-2.5" @change="apply">
                    <option value="">Semua kategori</option>
                    <option v-for="(label, key) in categories" :key="key" :value="key">{{ label }}</option>
                </select>
            </label>
            <button class="public-filter-action" type="submit"><Search class="h-4 w-4" />Cari</button>
        </form>
    </section>
</template>
