<script setup>
import ContentCard from '@/components/UI/ContentCard.vue';
defineProps({ fauna: { type: Object, required: true }, index: { type: Number, default: 0 } });
</script>
<template>
    <ContentCard
        :to="`/fauna/${fauna.slug || fauna.id}`"
        :image="fauna.image_url || '/images/placeholder-no-image.svg'"
        :image-alt="fauna.name"
        :tag="fauna.category_label || 'Fauna'"
        :badge="fauna.conservation_status_label || fauna.conservation_status"
        :title="fauna.name"
        :meta="fauna.scientific_name || fauna.local_name"
        :description="fauna.description || fauna.short_description"
        action-label="Kenali fauna"
        :eager="index < 3"
    />
</template>
