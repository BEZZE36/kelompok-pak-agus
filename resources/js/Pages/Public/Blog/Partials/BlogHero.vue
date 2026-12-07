<script setup>
import ExploreIndexHero from '@/components/UI/ExploreIndexHero.vue';

defineProps({
    total: { type: Number, default: 0 },
    featured: { type: Number, default: 0 },
    views: { type: Number, default: 0 },
});

const compactNumber = value => new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }).format(value || 0);
</script>

<template>
    <ExploreIndexHero
        eyebrow="Cerita dari Lore Lindu"
        title="Blog"
        accent-title="TNLL"
        lead="Temukan panduan perjalanan, pengetahuan konservasi, dan kisah dari jantung Sulawesi Tengah."
        target-id="blog-collection"
        :stats="[
            { label: 'Artikel', value: total, icon: 'BookOpen' },
            { label: 'Unggulan', value: featured, icon: 'Sparkles' },
            { label: 'Dibaca', value: compactNumber(views), icon: 'Eye' },
        ]"
    />
</template>
