<script setup>
import EmptyState from '@/components/UI/EmptyState.vue';
import PublicPaginationLinks from '@/components/UI/PublicPaginationLinks.vue';
import GalleryCard from './GalleryCard.vue';
defineProps({ galleries: { type: Object, required: true } });
</script>
<template>
    <section class="public-listing-section"><div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"><div v-if="galleries.data?.length" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3"><GalleryCard v-for="item in galleries.data" :key="item.id" :gallery="item" /></div><EmptyState v-else title="Galeri tidak ditemukan" description="Coba ubah jenis media, destinasi, atau kata pencarian." /><PublicPaginationLinks v-if="galleries.data?.length" :paginator="galleries" base-path="/gallery" /></div></section>
</template>
