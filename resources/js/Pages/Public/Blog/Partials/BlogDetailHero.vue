<script setup>
import PublicDetailHero from '@/components/UI/PublicDetailHero.vue';
defineProps({ article: { type: Object, required: true }, user: { type: Object, default: null } });
</script>
<template><PublicDetailHero :item="article" label="Cerita Lore Lindu" back-to="/blog" back-label="Blog" :image="article.featured_image || article.image_url" :subtitle="article.excerpt || article.short_description" :user="user" wishlist-type="article" :wishlist-endpoint="`/article/${article.slug}/wishlist`" /></template>
