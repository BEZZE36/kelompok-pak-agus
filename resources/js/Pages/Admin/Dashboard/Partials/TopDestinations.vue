<script setup>
/**
 * TopDestinations - Newsletter-consistent styling
 */
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { MapPin, ChevronRight, TrendingUp, Crown, Medal, Award, Star, ImageIcon } from '@/components/Icons';

const props = defineProps({
    destinations: { type: Array, default: () => [] },
    loading: Boolean
});

const containerRef = ref(null);

const getRankBadge = (index) => {
    if (index === 0) return { icon: Crown, bg: 'bg-status-warning' };
    if (index === 1) return { icon: Medal, bg: 'bg-gray-400' };
    if (index === 2) return { icon: Award, bg: 'bg-[#b45309]' };
    return { icon: null, bg: 'bg-primary-600' };
};

const getImageUrl = (dest) => {
    if (dest.primary_image_url && !dest.primary_image_url.includes('tnll-logo.png') && !dest.primary_image_url.includes('placeholder')) {
        return dest.primary_image_url;
    }
    if (dest.images && Array.isArray(dest.images) && dest.images.length > 0) {
        const primaryImg = dest.images.find(img => img.is_primary);
        const img = primaryImg || dest.images[0];
        if (img) {
            if (img.url && !img.url.includes('placeholder')) return img.url;
            if (img.image_url && !img.image_url.includes('placeholder')) return img.image_url;
            if (img.image_path && img.image_path.startsWith('http')) return img.image_path;
        }
    }
    return null;
};

onMounted(() => {
    // Entrance handled by CSS; no animation needed
});
</script>

<template>
    <div ref="containerRef" class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="px-4 py-3 border-b border-gray-100 bg-gradient-to-r from-emerald-50 to-teal-50">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30">
                        <MapPin class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Destinasi Populer</h3>
                        <p class="text-[10px] text-gray-500">Top 5 destinasi</p>
                    </div>
                </div>
                <span class="px-2 py-1 rounded-lg bg-emerald-100 text-emerald-600 text-[10px] font-semibold flex items-center gap-1">
                    <TrendingUp class="w-3 h-3" /> Trending
                </span>
            </div>
        </div>
        
        <!-- List -->
        <div class="p-2 space-y-1">
            <template v-if="loading">
                <div v-for="i in 5" :key="'skel-'+i" class="flex items-center gap-3 p-2 rounded-lg hover:bg-emerald-50 transition-all animate-pulse">
                     <div class="w-6 h-6 rounded-lg bg-gray-100 shadow"></div>
                     <div class="w-16 aspect-video rounded-lg bg-gray-100 ring-1 ring-gray-200"></div>
                     <div class="flex-1 min-w-0">
                        <div class="h-3 w-32 bg-gray-100 rounded mb-1"></div>
                        <div class="h-2 w-20 bg-gray-100 rounded"></div>
                     </div>
                </div>
            </template>
            <template v-else>
                <RouterLink v-for="(dest, index) in destinations?.slice(0, 5)" :key="dest.id" :to="`/admin/destinations/${dest.id}/edit`"
                    class="dest-item group flex items-center gap-3 p-2 rounded-lg hover:bg-emerald-50 transition-all">
                    
                    <div :class="['w-6 h-6 rounded-lg flex items-center justify-center text-[10px] font-bold text-white shadow', getRankBadge(index).bg]">
                        <component v-if="getRankBadge(index).icon" :is="getRankBadge(index).icon" class="w-3.5 h-3.5" />
                        <span v-else>{{ index + 1 }}</span>
                    </div>

                    <div class="relative w-16 aspect-video rounded-lg overflow-hidden flex-shrink-0 shadow ring-1 ring-gray-100 bg-gray-100">
                        <img v-if="getImageUrl(dest)" :src="getImageUrl(dest)" :alt="dest.name"
                            class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" loading="lazy" />
                        <div v-else class="absolute inset-0 w-full h-full bg-gradient-to-br from-emerald-400 to-teal-500 flex items-center justify-center">
                            <ImageIcon class="w-5 h-5 text-white/80" />
                        </div>
                    </div>
                    
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-gray-900 truncate group-hover:text-emerald-600 transition-colors">{{ dest.name }}</p>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-[10px] text-gray-500">{{ dest.bookings_count || 0 }} booking</span>
                            <div v-if="index < 3" class="flex items-center">
                                <Star v-for="s in (3 - index)" :key="s" class="w-2.5 h-2.5 text-amber-400 fill-amber-400" />
                            </div>
                        </div>
                    </div>
                    
                    <ChevronRight class="w-4 h-4 text-gray-300 group-hover:text-emerald-500 transition-all flex-shrink-0" />
                </RouterLink>
                
                <div v-if="!destinations?.length" class="flex flex-col items-center justify-center py-6">
                    <MapPin class="w-8 h-8 text-gray-300 mb-2" />
                    <p class="text-xs text-gray-500">Belum ada data</p>
                </div>
            </template>
        </div>
    </div>
</template>
