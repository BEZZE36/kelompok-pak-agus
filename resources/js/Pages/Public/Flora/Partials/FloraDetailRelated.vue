<script setup>
/**
 * FloraDetailRelated.vue - Related Flora using Premium Card Style
 * Uses same card design as Index page for consistency
 */
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink } from 'vue-router';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { Leaf, ArrowRight, Tag, Shield, Sparkles } from '@/components/Icons';

gsap.registerPlugin(ScrollTrigger);

const props = defineProps({
    flora: { type: Object, required: true },
    relatedFlora: { type: Array, default: () => [] }
});

const sectionRef = ref(null);
let ctx;

// Get cover image with fallback
const getCoverImage = (item) => {
    if (item.image_url) return item.image_url;
    if (item.images?.length) {
        const primary = item.images.find(img => img.is_primary);
        if (primary) return primary.image_url;
        return item.images[0].image_url;
    }
    return '/images/placeholder-flora.jpg';
};

// Get category badge class
const getCategoryClass = (category) => {
    switch (category) {
        case 'endemik': return 'from-purple-500 to-violet-500';
        case 'langka': return 'from-red-500 to-rose-500';
        case 'dilindungi': return 'from-amber-500 to-orange-500';
        default: return 'from-green-500 to-emerald-500';
    }
};

// Get category label
const getCategoryLabel = (item) => {
    return item.category_label || item.category || 'Flora';
};

// Get conservation status badge
const getConservationClass = (status) => {
    switch (status) {
        case 'critically_endangered': return 'bg-red-500';
        case 'endangered': return 'bg-orange-500';
        case 'vulnerable': return 'bg-amber-500';
        case 'near_threatened': return 'bg-yellow-500';
        default: return 'bg-green-500';
    }
};

onMounted(() => {
    ctx = gsap.context(() => {
        gsap.fromTo('.related-header', { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.5, ease: 'power3.out', scrollTrigger: { trigger: sectionRef.value, start: 'top 85%' } });
        gsap.fromTo('.related-card', { opacity: 0, y: 30, scale: 0.95 }, { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.5)', scrollTrigger: { trigger: sectionRef.value, start: 'top 80%' } });
    }, sectionRef.value);
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });
</script>

<template>
    <section v-if="relatedFlora?.length > 0" ref="sectionRef" class="py-14 bg-gradient-to-b from-white via-gray-50/80 to-gray-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="related-header flex items-center justify-between mb-8">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-green-500 to-emerald-500 flex items-center justify-center shadow-lg shadow-green-500/25">
                        <Leaf class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold text-gray-900">Flora Lainnya</h2>
                        <p class="text-[11px] text-gray-500">Jelajahi keanekaragaman flora di Taman Nasional</p>
                    </div>
                </div>
                <RouterLink to="/flora" class="hidden sm:flex items-center gap-1.5 px-4 py-2 rounded-full bg-gray-100 hover:bg-green-100 text-gray-700 hover:text-green-700 text-[11px] font-semibold transition-all group">
                    Lihat Semua
                    <ArrowRight class="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform" />
                </RouterLink>
            </div>

            <!-- Grid - Premium Card Style -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <RouterLink v-for="related in relatedFlora.slice(0, 4)" :key="related.id" :to="`/flora/${related.slug}`" class="related-card group block">
                    <div class="relative h-[340px] rounded-2xl overflow-hidden bg-white shadow-lg hover:shadow-2xl transition-all duration-500 border border-gray-100/80 hover:-translate-y-1">
                        <!-- Image Section -->
                        <div class="relative h-[55%] overflow-hidden">
                            <img :src="getCoverImage(related)" :alt="related.name" class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" loading="lazy" @error="(e) => e.target.src = '/images/placeholder-flora.jpg'">
                            
                            <!-- Gradient Overlay -->
                            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/30 to-transparent"></div>
                            
                            <!-- Top Badges -->
                            <div class="absolute top-2.5 left-2.5 flex flex-wrap items-center gap-1.5 z-10">
                                <span :class="['inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-gradient-to-r text-white text-[9px] font-semibold shadow-lg', getCategoryClass(related.category)]">
                                    <Tag class="w-2.5 h-2.5" />
                                    {{ getCategoryLabel(related) }}
                                </span>
                                <span v-if="related.is_endemic || related.category === 'endemik'" class="inline-flex items-center gap-0.5 px-2 py-1 rounded-lg bg-gradient-to-r from-purple-500 to-violet-500 text-white text-[8px] font-bold uppercase shadow-lg">
                                    <Sparkles class="w-2.5 h-2.5" />
                                    Endemik
                                </span>
                            </div>

                            <!-- Conservation Status -->
                            <div v-if="related.conservation_status" class="absolute top-2.5 right-2.5 z-10">
                                <div :class="['flex items-center gap-1 px-2 py-1 rounded-lg text-white text-[10px] font-bold shadow-lg', getConservationClass(related.conservation_status)]">
                                    <Shield class="w-3 h-3" />
                                    {{ related.conservation_status_label || related.conservation_status }}
                                </div>
                            </div>

                            <!-- Title Overlay -->
                            <div class="absolute bottom-0 left-0 right-0 p-3">
                                <h3 class="text-sm font-bold text-white line-clamp-1 mb-1 group-hover:text-green-200 transition-colors">{{ related.name }}</h3>
                                <p v-if="related.scientific_name" class="text-white/70 text-[9px] italic line-clamp-1">{{ related.scientific_name }}</p>
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="p-3 h-[45%] flex flex-col">
                            <!-- Local Name -->
                            <div v-if="related.local_name" class="flex items-center gap-1.5 mb-2">
                                <span class="text-[8px] text-gray-400 uppercase tracking-wider font-medium">Nama Lokal:</span>
                                <span class="text-[10px] text-gray-700 font-medium">{{ related.local_name }}</span>
                            </div>
                            
                            <p class="flex-1 text-gray-600 text-[10px] leading-relaxed line-clamp-3">{{ related.short_description || 'Salah satu flora unik yang dapat ditemukan di Taman Nasional Lore Lindu.' }}</p>
                            
                            <div class="flex items-center justify-between pt-2.5 mt-auto border-t border-gray-100">
                                <div class="flex items-center gap-2">
                                    <div v-if="related.family" class="flex items-center gap-1 text-[9px] text-gray-500">
                                        <Leaf class="w-3 h-3 text-green-500" />
                                        {{ related.family }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 px-2.5 py-1 rounded-full bg-gradient-to-r from-green-500 to-emerald-500 text-white text-[9px] font-semibold shadow-lg group-hover:shadow-green-500/30">
                                    <span>Lihat</span>
                                    <ArrowRight class="w-3 h-3 group-hover:translate-x-0.5 transition-transform" />
                                </div>
                            </div>
                        </div>
                    </div>
                </RouterLink>
            </div>

            <!-- Mobile CTA -->
            <div class="sm:hidden flex justify-center mt-6">
                <RouterLink to="/flora" class="flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-gradient-to-r from-green-500 to-emerald-500 text-white text-[11px] font-bold shadow-lg group">
                    Lihat Semua Flora
                    <ArrowRight class="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform" />
                </RouterLink>
            </div>
        </div>
    </section>
</template>
