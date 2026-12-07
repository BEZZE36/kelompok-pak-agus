<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { MapPin, ExternalLink } from '@/components/Icons';

const props = defineProps({ siteInfo: Object });
const mapLoaded = ref(false);
const mapContainer = ref(null);
let observer = null;

const hasMapEmbed = computed(() => props.siteInfo?.google_maps_embed && props.siteInfo.google_maps_embed.includes('iframe'));
const mapSrc = computed(() => {
    if (!hasMapEmbed.value) return null;
    return props.siteInfo.google_maps_embed.match(/src="([^"]+)"/)?.[1];
});
const defaultMapSrc = computed(() => {
    const lat = props.siteInfo?.contact_latitude || '-1.4293';
    const lng = props.siteInfo?.contact_longitude || '120.4356';
    return `https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d50000!2d${lng}!3d${lat}!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e1!3m2!1sen!2sid!4v1704000000000!5m2!1sen!2sid`;
});
const googleMapsLink = computed(() => {
    const lat = props.siteInfo?.contact_latitude || '-1.4293';
    const lng = props.siteInfo?.contact_longitude || '120.4356';
    return `https://www.google.com/maps?q=${lat},${lng}`;
});

onMounted(() => {
    if (!mapContainer.value) return;
    observer = new IntersectionObserver((entries) => {
        entries.forEach((e) => { if (e.isIntersecting) { mapLoaded.value = true; observer.disconnect(); }});
    }, { rootMargin: '120px' });
    observer.observe(mapContainer.value);
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div ref="mapContainer" class="footer-map">
        <h3 class="text-white font-semibold text-sm mb-4 tracking-wide">Lokasi</h3>

        <div class="group relative overflow-hidden rounded-xl border border-white/10 bg-slate-800/40">
            <div v-if="mapLoaded" class="relative">
                <iframe v-if="hasMapEmbed" :src="mapSrc" class="h-[148px] w-full border-0 grayscale-[0.15] transition-[filter] duration-300 group-hover:grayscale-0" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi TNLL"></iframe>
                <iframe v-else :src="defaultMapSrc" class="h-[148px] w-full border-0 grayscale-[0.15] transition-[filter] duration-300 group-hover:grayscale-0" loading="lazy" title="Lokasi TNLL"></iframe>
                <!-- top fade -->
                <div class="absolute inset-x-0 top-0 h-10 bg-gradient-to-b from-black/20 to-transparent pointer-events-none"></div>
            </div>
            <div v-else class="flex h-[148px] flex-col items-center justify-center gap-2 bg-slate-800/50">
                <MapPin class="w-6 h-6 text-slate-500 animate-pulse" />
                <span class="text-[11px] text-slate-500">Memuat peta…</span>
            </div>

            <a :href="googleMapsLink" target="_blank" rel="noopener noreferrer"
                class="absolute bottom-3 right-3 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white text-slate-900 text-xs font-semibold shadow-lg hover:bg-emerald-500 hover:text-white transition-colors">
                <ExternalLink class="w-3.5 h-3.5" />
                Buka Maps
            </a>
        </div>

        <p class="mt-3 flex items-start gap-2 text-[12.5px] leading-relaxed text-slate-400">
            <MapPin class="w-3.5 h-3.5 mt-0.5 text-slate-500 flex-shrink-0" />
            <span class="line-clamp-3">{{ siteInfo?.contact_address || 'Jl. Prof. Dr. Yamin No. 17, Kel. Besusu Barat, Kec. Palu Timur, Kota Palu, Sulawesi Tengah 94111' }}</span>
        </p>
    </div>
</template>
