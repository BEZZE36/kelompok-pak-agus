<script setup>
import ExploreIndexHero from '@/components/UI/ExploreIndexHero.vue';

defineProps({
    total: { type: Number, default: 0 },
    endemic: { type: Number, default: 0 },
    rare: { type: Number, default: 0 },
});
</script>
<template>
    <ExploreIndexHero
        eyebrow="Biodiversitas Lore Lindu"
        title="Flora"
        accent-title="Lore Lindu"
        lead="Kenali tumbuhan endemik dan langka yang menjaga keseimbangan ekosistem Taman Nasional Lore Lindu."
        target-id="flora-collection"
        :stats="[
            { label: 'Flora', value: total, icon: 'Leaf' },
            { label: 'Endemik', value: endemic, icon: 'Sparkles' },
            { label: 'Langka', value: rare, icon: 'Shield' },
        ]"
    />
</template>
