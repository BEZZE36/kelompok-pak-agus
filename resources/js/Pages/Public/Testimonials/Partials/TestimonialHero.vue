<script setup>
import PublicHero from '@/components/UI/PublicHero.vue';
import { Star } from '@/components/Icons';
defineProps({ avgRating: { type: [Number, String], default: 0 }, totalReviews: { type: Number, default: 0 } });
</script>
<template>
    <PublicHero eyebrow="Cerita pengunjung" title="Pengalaman dari Lore Lindu" lead="Baca kesan, catatan perjalanan, dan saran langsung dari mereka yang pernah berkunjung." image="/assets/destinations/lembah-bada.webp" image-alt="Pengunjung menikmati bentang Lore Lindu" position="center 60%">
        <div class="mt-6 flex flex-wrap gap-3"><div class="rounded-xl border border-white/20 bg-black/25 px-4 py-3 backdrop-blur"><p class="flex items-center gap-2 text-xl font-extrabold text-white"><Star class="h-5 w-5 fill-amber-300 text-amber-300" />{{ Number(avgRating || 0).toFixed(1) }}</p><p class="mt-0.5 text-xs text-white/70">Rating pengunjung</p></div><div class="rounded-xl border border-white/20 bg-black/25 px-4 py-3 backdrop-blur"><p class="text-xl font-extrabold text-white">{{ totalReviews }}</p><p class="mt-0.5 text-xs text-white/70">Ulasan diterbitkan</p></div></div>
    </PublicHero>
</template>
