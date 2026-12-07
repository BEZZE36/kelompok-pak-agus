<script setup>
import { Megaphone } from '@/components/Icons';
import EmptyState from '@/components/UI/EmptyState.vue';
import PublicPaginationLinks from '@/components/UI/PublicPaginationLinks.vue';
import ExploreCollectionHeader from '@/components/UI/ExploreCollectionHeader.vue';
import NewsCard from './NewsCard.vue';

defineProps({ news: { type: Object, required: true } });
</script>

<template>
    <section id="news-collection" class="public-listing-section scroll-mt-16">
        <div class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <ExploreCollectionHeader
                :count="news.total || 0"
                count-label="Berita Tersedia"
                title-before="Ikuti"
                title-accent="Kabar"
                title-after="dari Kawasan"
                description="Dapatkan informasi resmi mengenai konservasi, pelayanan, kegiatan, dan kondisi kawasan."
                icon="Megaphone"
            />
            <div v-if="news.data?.length" class="public-card-grid">
                <NewsCard v-for="(item, index) in news.data" :key="item.id" :article="item" :index="index" />
            </div>
            <EmptyState v-else :icon="Megaphone" title="Berita tidak ditemukan" description="Belum ada berita yang cocok dengan pencarian Anda." />
            <PublicPaginationLinks v-if="news.data?.length" :paginator="news" base-path="/news" />
        </div>
    </section>
</template>
