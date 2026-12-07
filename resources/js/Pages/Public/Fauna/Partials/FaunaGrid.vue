<script setup>
import EmptyState from '@/components/UI/EmptyState.vue';
import PublicPaginationLinks from '@/components/UI/PublicPaginationLinks.vue';
import ExploreCollectionHeader from '@/components/UI/ExploreCollectionHeader.vue';
import FaunaCard from './FaunaCard.vue';
defineProps({ fauna: { type: Object, required: true } });
</script>
<template>
    <section id="fauna-collection" class="public-listing-section scroll-mt-16">
        <div class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <ExploreCollectionHeader :count="fauna.total || 0" count-label="Fauna Tersedia" title-before="Kenali" title-accent="Fauna" title-after="Lore Lindu" description="Pelajari identitas, habitat, dan status konservasi satwa yang hidup di kawasan." icon="PawPrint" />
            <div v-if="fauna.data?.length" class="public-card-grid"><FaunaCard v-for="(item, index) in fauna.data" :key="item.id" :fauna="item" :index="index" /></div>
            <EmptyState v-else title="Fauna tidak ditemukan" description="Coba gunakan nama, kategori, atau status konservasi yang berbeda." />
            <PublicPaginationLinks v-if="fauna.data?.length" :paginator="fauna" base-path="/fauna" />
        </div>
    </section>
</template>
