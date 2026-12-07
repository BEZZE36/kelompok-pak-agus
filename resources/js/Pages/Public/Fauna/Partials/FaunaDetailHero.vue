<script setup>
import PublicDetailHero from '@/components/UI/PublicDetailHero.vue';
defineProps({ fauna: { type: Object, required: true }, user: { type: Object, default: null } });
</script>
<template><PublicDetailHero :item="fauna" label="Fauna TNLL" back-to="/fauna" back-label="Fauna" :image="fauna.image_url || fauna.primary_image_url" :subtitle="fauna.scientific_name || fauna.short_description" :user="user" wishlist-type="fauna" :wishlist-endpoint="`/fauna/${fauna.slug}/wishlist`" /></template>
