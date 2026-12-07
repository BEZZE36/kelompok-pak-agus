<script setup>
import { Newspaper } from '@/components/Icons';
import EmptyState from '@/components/UI/EmptyState.vue';
import PublicPaginationLinks from '@/components/UI/PublicPaginationLinks.vue';
import ExploreCollectionHeader from '@/components/UI/ExploreCollectionHeader.vue';
import BlogCard from './BlogCard.vue';

defineProps({ articles: { type: Object, required: true } });
</script>

<template>
    <section id="blog-collection" class="public-listing-section scroll-mt-16">
        <div class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <ExploreCollectionHeader
                :count="articles.total || 0"
                count-label="Artikel Tersedia"
                title-before="Temukan"
                title-accent="Cerita"
                title-after="Lore Lindu"
                description="Pilih cerita, panduan, dan wawasan konservasi untuk menemani perjalanan Anda."
                icon="BookOpen"
            />
            <div v-if="articles.data?.length" class="public-card-grid">
                <BlogCard v-for="(item, index) in articles.data" :key="item.id" :article="item" :index="index" />
            </div>
            <EmptyState v-else :icon="Newspaper" title="Artikel tidak ditemukan" description="Ubah kata kunci atau kategori untuk melihat cerita lainnya." />
            <PublicPaginationLinks v-if="articles.data?.length" :paginator="articles" base-path="/blog" />
        </div>
    </section>
</template>
