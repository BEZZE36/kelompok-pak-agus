<script setup>
/**
 * DetailGallery.vue - Ultra Modern Smart Gallery Slider
 * Premium design with intelligent navigation and animations
 */
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { Images, ChevronLeft, ChevronRight, Play, Pause } from '@/components/Icons';

const props = defineProps({ destination: { type: Object, required: true } });

const currentIndex = ref(0);
const thumbnailContainer = ref(null);
const isAutoPlay = ref(false);
const isHovering = ref(false);
let autoPlayInterval = null;

// Computed
const currentImage = computed(() => props.destination.images?.[currentIndex.value]);
const totalImages = computed(() => props.destination.images?.length || 0);
const progressPercent = computed(() => totalImages.value > 1 ? ((currentIndex.value + 1) / totalImages.value) * 100 : 100);

// Select image
const selectImage = (idx) => {
    currentIndex.value = idx;
    scrollToThumbnail(idx);
};

// Navigation
const next = () => {
    currentIndex.value = currentIndex.value < totalImages.value - 1 ? currentIndex.value + 1 : 0;
    scrollToThumbnail(currentIndex.value);
};

const prev = () => {
    currentIndex.value = currentIndex.value > 0 ? currentIndex.value - 1 : totalImages.value - 1;
    scrollToThumbnail(currentIndex.value);
};

// Auto play toggle
const toggleAutoPlay = () => {
    isAutoPlay.value = !isAutoPlay.value;
    if (isAutoPlay.value) {
        startAutoPlay();
    } else {
        stopAutoPlay();
    }
};

const startAutoPlay = () => {
    stopAutoPlay();
    autoPlayInterval = setInterval(() => {
        next();
    }, 3000);
};

const stopAutoPlay = () => {
    if (autoPlayInterval) {
        clearInterval(autoPlayInterval);
        autoPlayInterval = null;
    }
};

// Scroll thumbnail into view
const scrollToThumbnail = (idx) => {
    if (!thumbnailContainer.value) return;
    const buttons = thumbnailContainer.value.querySelectorAll('button');
    if (buttons[idx]) {
        buttons[idx].scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }
};

// Keyboard navigation
const handleKeydown = (e) => {
    if (e.key === 'ArrowLeft') prev();
    if (e.key === 'ArrowRight') next();
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
    stopAutoPlay();
});
</script>

<template>
    <div v-if="destination.images?.length > 0" class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden" role="region" aria-label="Galeri foto destinasi">
        <!-- Preview Section -->
        <div 
            class="relative"
            @mouseenter="isHovering = true"
            @mouseleave="isHovering = false"
        >
            <!-- Main Image Container -->
            <div class="relative aspect-video bg-gray-100 overflow-hidden">
                <Transition 
                    mode="out-in"
                    enter-active-class="transition-all duration-500 ease-out" 
                    enter-from-class="opacity-0 translate-x-4" 
                    enter-to-class="opacity-100 translate-x-0"
                    leave-active-class="transition-all duration-300 ease-in" 
                    leave-from-class="opacity-100" 
                    leave-to-class="opacity-0 -translate-x-4"
                >
                    <img 
                        :key="currentIndex"
                        :src="currentImage?.url || currentImage?.image_url" 
                        :alt="`${destination.name} - Foto ${currentIndex + 1}`"
                        class="w-full h-full object-cover"
                        @error="(e) => e.target.src = '/images/placeholder-no-image.svg'"
                    >
                </Transition>

                <!-- Gradient Overlay -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-black/20 pointer-events-none"></div>
            </div>

            <!-- Top Controls -->
            <div class="absolute top-4 left-4 right-4 flex items-center justify-between z-10">
                <!-- Gallery Badge -->
                <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-white/90 backdrop-blur-md shadow-lg">
                    <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 flex items-center justify-center">
                        <Images class="w-3.5 h-3.5 text-white" />
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-800">Galeri Foto</p>
                        <p class="text-[8px] text-gray-500">{{ totalImages }} foto tersedia</p>
                    </div>
                </div>

                <!-- Auto Play Button -->
                <button 
                    v-if="totalImages > 1"
                    @click="toggleAutoPlay"
                    :class="[
                        'w-10 h-10 rounded-xl flex items-center justify-center transition-all duration-300 shadow-lg backdrop-blur-md',
                        isAutoPlay 
                            ? 'bg-violet-500 text-white' 
                            : 'bg-white/90 text-gray-700 hover:bg-violet-500 hover:text-white'
                    ]"
                    :aria-label="isAutoPlay ? 'Hentikan putar otomatis' : 'Putar otomatis galeri'"
                >
                    <Play v-if="!isAutoPlay" class="w-4 h-4" />
                    <Pause v-else class="w-4 h-4" />
                </button>
            </div>

            <!-- Navigation Arrows - Always visible on sides -->
            <template v-if="totalImages > 1">
                <button 
                    @click="prev"
                    aria-label="Foto sebelumnya"
                    class="absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/90 hover:bg-white shadow-xl backdrop-blur-md flex items-center justify-center text-gray-700 hover:text-violet-600 transition-all duration-300 hover:scale-110 z-10"
                >
                    <ChevronLeft class="w-6 h-6" />
                </button>
                
                <button 
                    @click="next"
                    aria-label="Foto berikutnya"
                    class="absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/90 hover:bg-white shadow-xl backdrop-blur-md flex items-center justify-center text-gray-700 hover:text-violet-600 transition-all duration-300 hover:scale-110 z-10"
                >
                    <ChevronRight class="w-6 h-6" />
                </button>
            </template>

            <!-- Bottom Progress Bar & Counter -->
            <div class="absolute bottom-0 left-0 right-0 z-10">
                <!-- Progress Bar -->
                <div class="h-1 bg-white/30">
                    <div 
                        class="h-full bg-gradient-to-r from-violet-400 to-purple-500 transition-all duration-500 ease-out"
                        :style="{ width: `${progressPercent}%` }"
                    ></div>
                </div>
                
                <!-- Counter & Dots -->
                <div class="flex items-center justify-between px-4 py-3 bg-gradient-to-t from-black/60 to-transparent">
                    <div class="flex items-center gap-2">
                        <span class="text-white font-bold text-sm">{{ String(currentIndex + 1).padStart(2, '0') }}</span>
                        <span class="text-white/50 text-xs">/</span>
                        <span class="text-white/70 text-xs">{{ String(totalImages).padStart(2, '0') }}</span>
                    </div>
                    
                    <!-- Mini Dots -->
                    <div class="flex items-center gap-1.5">
                        <button 
                            v-for="(_, idx) in destination.images.slice(0, 8)" 
                            :key="idx"
                            @click="selectImage(idx)"
                            :aria-label="`Lihat foto ${idx + 1}`"
                            :class="[
                                'transition-all duration-300 rounded-full',
                                idx === currentIndex 
                                    ? 'w-6 h-2 bg-white' 
                                    : 'w-2 h-2 bg-white/40 hover:bg-white/70'
                            ]"
                        ></button>
                        <span v-if="totalImages > 8" class="text-white/50 text-[10px] ml-1">+{{ totalImages - 8 }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Thumbnail Strip -->
        <div v-if="totalImages > 1" class="p-4 pt-3 bg-gray-50/50">
            <div 
                ref="thumbnailContainer"
                class="flex items-center gap-2 overflow-x-auto py-1 scrollbar-hide"
                style="-webkit-overflow-scrolling: touch;"
            >
                <button 
                    v-for="(img, idx) in destination.images" 
                    :key="img.id || idx"
                    @click="selectImage(idx)"
                    :aria-label="`Pilih foto ${idx + 1} dari ${totalImages}`"
                    :class="[
                        'relative flex-shrink-0 w-16 sm:w-20 aspect-video rounded-lg overflow-hidden transition-all duration-300',
                        idx === currentIndex 
                            ? 'ring-2 ring-violet-500 ring-offset-2 shadow-md scale-105' 
                            : 'opacity-50 hover:opacity-100 hover:shadow-sm grayscale-[40%] hover:grayscale-0'
                    ]"
                >
                    <img 
                        :src="img.url || img.image_url" 
                        :alt="`Foto ${idx + 1}`"
                        class="w-full h-full object-cover"
                        loading="lazy"
                        @error="(e) => e.target.src = '/images/placeholder-no-image.svg'"
                    >
                    <!-- Number -->
                    <div 
                        v-if="idx === currentIndex"
                        class="absolute bottom-0.5 right-0.5 w-4 h-4 rounded bg-violet-500 text-white text-[8px] font-bold flex items-center justify-center"
                    >
                        {{ idx + 1 }}
                    </div>
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}
</style>
