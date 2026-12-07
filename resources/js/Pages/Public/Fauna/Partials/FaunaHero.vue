<script setup>
import ExploreIndexHero from '@/components/UI/ExploreIndexHero.vue';

defineProps({
    total: { type: Number, default: 0 },
    endemic: { type: Number, default: 0 },
    endangered: { type: Number, default: 0 },
});
</script>
<template>
    <ExploreIndexHero
        eyebrow="Satwa Endemik Sulawesi"
        title="Fauna"
        accent-title="Lore Lindu"
        lead="Temui satwa endemik yang menjadikan hutan, danau, dan pegunungan Lore Lindu sebagai rumah."
        target-id="fauna-collection"
        :stats="[
            { label: 'Fauna', value: total, icon: 'PawPrint' },
            { label: 'Endemik', value: endemic, icon: 'Sparkles' },
            { label: 'Dilindungi', value: endangered, icon: 'Shield' },
        ]"
    />
</template>
