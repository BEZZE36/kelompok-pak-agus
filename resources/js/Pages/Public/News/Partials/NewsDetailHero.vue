<script setup>
import PublicDetailHero from '@/components/UI/PublicDetailHero.vue';
defineProps({ article: { type: Object, required: true }, user: { type: Object, default: null } });
</script>
<template><PublicDetailHero :item="article" label="Kabar TNLL" back-to="/news" back-label="Berita" :image="article.featured_image || article.image_url" :subtitle="article.excerpt || article.short_description" :user="user" wishlist-type="news" :wishlist-endpoint="`/news/${article.slug}/wishlist`" /></template>
