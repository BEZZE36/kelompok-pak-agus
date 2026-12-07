<script setup>
import PublicDetailHero from '@/components/UI/PublicDetailHero.vue';
defineProps({ flora: { type: Object, required: true }, user: { type: Object, default: null } });
</script>
<template><PublicDetailHero :item="flora" label="Flora TNLL" back-to="/flora" back-label="Flora" :image="flora.image_url || flora.primary_image_url" :subtitle="flora.scientific_name || flora.short_description" :user="user" wishlist-type="flora" :wishlist-endpoint="`/flora/${flora.slug}/wishlist`" /></template>
