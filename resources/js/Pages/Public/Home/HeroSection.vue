<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { MapPin, Trees, Compass, Bird, Users, Mountain, Leaf, Shield } from '@/components/Icons';
import HeroBackground from './Partials/HeroBackground.vue';

defineProps({ stats: Object });

const heroRef = ref(null);

/* Smooth scroll without GSAP dependency (reduces bundle & INP) */
const scrollToContent = () => {
    const nextSection = document.querySelector('#video-info-section');
    if (nextSection) {
        nextSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
        window.scrollTo({ top: window.innerHeight, behavior: 'smooth' });
    }
};
</script>

<template>
    <section 
        ref="heroRef"
        class="relative min-h-[92vh] sm:min-h-screen flex items-center justify-center overflow-hidden pt-14 sm:pt-16"
    >
        <div class="absolute inset-0">
            <HeroBackground />
        </div>
        <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
            <div class="text-center max-w-3xl mx-auto">
                <div class="inline-flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white/90 mb-3 sm:mb-4">
                    <span class="relative flex h-1.5 w-1.5 sm:h-2 sm:w-2">
                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 sm:h-2 sm:w-2 bg-primary-400"></span>
                    </span>
                    <span class="text-[9px] sm:text-[10px] font-semibold tracking-wide">Selamat Datang di TNLL Explore</span>
                </div>
                <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl xl:text-4xl font-black text-white leading-tight mb-2 sm:mb-3">
                    Jelajahi Keindahan
                    <span class="block mt-0.5 sm:mt-1 text-primary-300">
                        Taman Nasional Lore Lindu
                    </span>
                </h1>
                <p class="text-white/85 text-[11px] sm:text-xs md:text-sm max-w-xl sm:max-w-2xl mx-auto mb-4 sm:mb-5 leading-relaxed px-2 sm:px-0">
                    Taman Nasional Lore Lindu merupakan cagar biosfer UNESCO yang terletak di Sulawesi Tengah dengan luas 217.991,18 hektar. 
                    Kawasan ini menjadi habitat bagi satwa endemik langka seperti Anoa, Babirusa, dan Maleo, serta menyimpan 
                    peninggalan megalitik misterius berupa patung-patung batu kuno yang tersebar di Lembah Bada, Besoa, dan Napu.
                </p>
                <div class="flex flex-wrap justify-center gap-1.5 sm:gap-2 mb-4 sm:mb-5 px-2 sm:px-0">
                    <div class="inline-flex items-center gap-0.5 sm:gap-1 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full bg-white/10 backdrop-blur border border-white/15 text-white/80">
                        <Shield class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-primary-300" />
                        <span class="text-[8px] sm:text-[9px] font-medium">UNESCO Biosphere Reserve</span>
                    </div>
                    <div class="inline-flex items-center gap-0.5 sm:gap-1 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full bg-white/10 backdrop-blur border border-white/15 text-white/80">
                        <Mountain class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-primary-300" />
                        <span class="text-[8px] sm:text-[9px] font-medium">217.991 Hektar</span>
                    </div>
                    <div class="inline-flex items-center gap-0.5 sm:gap-1 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full bg-white/10 backdrop-blur border border-white/15 text-white/80">
                        <Leaf class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-primary-300" />
                        <span class="text-[8px] sm:text-[9px] font-medium">Zona Wallacea</span>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-3 mb-5 sm:mb-6">
                    <RouterLink to="/destinations" class="group inline-flex items-center gap-1 sm:gap-1.5 px-4 sm:px-5 py-2 sm:py-2.5 bg-primary-600 hover:bg-primary-500 text-white font-medium text-[11px] sm:text-xs rounded-full transition-colors">
                        <Compass class="w-3 h-3 sm:w-3.5 sm:h-3.5" />
                        <span>Jelajahi Destinasi</span>
                    </RouterLink>
                    <RouterLink to="/about" class="group inline-flex items-center gap-1 sm:gap-1.5 px-4 sm:px-5 py-2 sm:py-2.5 bg-white/10 backdrop-blur-md border border-white/25 text-white font-medium text-[11px] sm:text-xs rounded-full hover:bg-white/20 transition-colors">
                        <Users class="w-3 h-3 sm:w-3.5 sm:h-3.5" />
                        <span>Tentang Kami</span>
                    </RouterLink>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-2.5 max-w-xl sm:max-w-2xl mx-auto px-2 sm:px-0">
                    <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-lg sm:rounded-xl p-2 sm:p-3">
                        <div class="w-6 h-6 sm:w-8 sm:h-8 mx-auto mb-1 sm:mb-1.5 rounded-md sm:rounded-lg bg-primary-500/25 flex items-center justify-center">
                            <MapPin class="w-3 h-3 sm:w-4 sm:h-4 text-primary-300" />
                        </div>
                        <p class="text-base sm:text-lg lg:text-xl font-black text-white">{{ stats?.destinations || 6 }}+</p>
                        <p class="text-[8px] sm:text-[9px] text-white/60">Destinasi</p>
                    </div>
                    <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-lg sm:rounded-xl p-2 sm:p-3">
                        <div class="w-6 h-6 sm:w-8 sm:h-8 mx-auto mb-1 sm:mb-1.5 rounded-md sm:rounded-lg bg-primary-500/25 flex items-center justify-center">
                            <Trees class="w-3 h-3 sm:w-4 sm:h-4 text-primary-300" />
                        </div>
                        <p class="text-base sm:text-lg lg:text-xl font-black text-white">{{ stats?.flora || 15 }}+</p>
                        <p class="text-[8px] sm:text-[9px] text-white/60">Jenis Flora</p>
                    </div>
                    <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-lg sm:rounded-xl p-2 sm:p-3">
                        <div class="w-6 h-6 sm:w-8 sm:h-8 mx-auto mb-1 sm:mb-1.5 rounded-md sm:rounded-lg bg-primary-500/25 flex items-center justify-center">
                            <Bird class="w-3 h-3 sm:w-4 sm:h-4 text-primary-300" />
                        </div>
                        <p class="text-base sm:text-lg lg:text-xl font-black text-white">{{ stats?.fauna || 24 }}+</p>
                        <p class="text-[8px] sm:text-[9px] text-white/60">Jenis Fauna</p>
                    </div>
                    <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-lg sm:rounded-xl p-2 sm:p-3">
                        <div class="w-6 h-6 sm:w-8 sm:h-8 mx-auto mb-1 sm:mb-1.5 rounded-md sm:rounded-lg bg-white/15 flex items-center justify-center">
                            <Users class="w-3 h-3 sm:w-4 sm:h-4 text-white/80" />
                        </div>
                        <p class="text-base sm:text-lg lg:text-xl font-black text-white">{{ stats?.visitors ? Math.round(stats.visitors / 1000) : 20 }}K+</p>
                        <p class="text-[8px] sm:text-[9px] text-white/60">Pengunjung</p>
                    </div>
                </div>
            </div>
        </div>
        <button @click="scrollToContent" class="absolute bottom-4 sm:bottom-6 left-1/2 -translate-x-1/2 z-10 flex flex-col items-center gap-1 text-white/70 hover:text-white transition-colors group" aria-label="Scroll ke bagian selanjutnya">
            <span class="text-[8px] sm:text-[9px] uppercase tracking-widest font-medium">Scroll</span>
            <div class="w-4 h-6 sm:w-5 sm:h-8 rounded-full border-2 border-white/30 flex items-start justify-center p-1">
                <div class="w-0.5 h-1.5 sm:w-1 sm:h-2 bg-white/60 rounded-full animate-scroll-wheel"></div>
            </div>
        </button>
    </section>
</template>

<style scoped>
@keyframes scroll-wheel { 0%,100%{opacity:.6;transform:translateY(0)} 50%{opacity:1;transform:translateY(3px)} }
.animate-scroll-wheel{ animation:scroll-wheel 1.5s ease-in-out infinite }
</style>
