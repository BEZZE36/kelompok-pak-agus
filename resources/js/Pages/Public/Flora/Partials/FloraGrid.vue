<script setup>
import EmptyState from '@/components/UI/EmptyState.vue';
import PublicPaginationLinks from '@/components/UI/PublicPaginationLinks.vue';
import ExploreCollectionHeader from '@/components/UI/ExploreCollectionHeader.vue';
import FloraCard from './FloraCard.vue';
defineProps({ flora: { type: Object, required: true } });
</script>
<template>
    <section id="flora-collection" class="public-listing-section scroll-mt-16">
        <div class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <ExploreCollectionHeader :count="flora.total || 0" count-label="Flora Tersedia" title-before="Kenali" title-accent="Flora" title-after="Lore Lindu" description="Pelajari identitas, nama ilmiah, dan status konservasi tumbuhan di kawasan." icon="Leaf" />
            <div v-if="flora.data?.length" class="public-card-grid"><FloraCard v-for="(item, index) in flora.data" :key="item.id" :flora="item" :index="index" /></div>
            <EmptyState v-else title="Flora tidak ditemukan" description="Coba gunakan nama atau kategori yang berbeda." />
            <PublicPaginationLinks v-if="flora.data?.length" :paginator="flora" base-path="/flora" />
        </div>
    </section>
</template>
