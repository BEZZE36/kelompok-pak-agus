<script setup>
import ContentCard from '@/components/UI/ContentCard.vue';
defineProps({ flora: { type: Object, required: true }, index: { type: Number, default: 0 } });
</script>
<template>
    <ContentCard
        :to="`/flora/${flora.slug || flora.id}`"
        :image="flora.image_url || '/images/placeholder-no-image.svg'"
        :image-alt="flora.name"
        :tag="flora.category_label || 'Flora'"
        :title="flora.name"
        :meta="flora.scientific_name || flora.local_name"
        :description="flora.description || flora.short_description"
        action-label="Kenali flora"
        :eager="index < 3"
    />
</template>
