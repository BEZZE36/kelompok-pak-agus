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
        eyebrow="Informasi Resmi Kawasan"
        title="Berita"
        accent-title="TNLL"
        lead="Ikuti kegiatan konservasi, layanan pengunjung, dan perkembangan terbaru Taman Nasional Lore Lindu."
        target-id="news-collection"
        :stats="[
            { label: 'Berita', value: total, icon: 'Megaphone' },
            { label: 'Pilihan', value: featured, icon: 'Sparkles' },
            { label: 'Dibaca', value: compactNumber(views), icon: 'Eye' },
        ]"
    />
</template>
