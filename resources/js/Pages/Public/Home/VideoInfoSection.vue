<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { Trees, Bird, Award, Play, Sparkles, Globe, Shield } from '@/components/Icons';

const counters = ref({ hectares: 217, birds: 267, unesco: 1977 });
const sectionRef = ref(null);
let observer = null;
let countAnimated = false;

const animateCounters = () => {
    if (countAnimated) return;
    countAnimated = true;
    const targets = { hectares: 217, birds: 267, unesco: 1977 };
    const duration = 1200;
    const start = performance.now();
    const tick = (now) => {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        counters.value.hectares = Math.round(targets.hectares * eased);
        counters.value.birds = Math.round(targets.birds * eased);
        counters.value.unesco = Math.round(targets.unesco * eased);
        if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
};

onMounted(() => {
    if ('IntersectionObserver' in window && sectionRef.value) {
        observer = new IntersectionObserver((entries) => {
            entries.forEach(e => {
                if (e.isIntersecting) {
                    e.target.classList.add('is-visible');
                    animateCounters();
                    observer.unobserve(e.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -10% 0px' });
        sectionRef.value.querySelectorAll('.reveal').forEach(el => observer.observe(el));
        setTimeout(() => {
            if (sectionRef.value && !countAnimated) {
                const rect = sectionRef.value.getBoundingClientRect();
                if (rect.top < window.innerHeight) animateCounters();
            }
        }, 400);
    } else {
        animateCounters();
    }
});
onBeforeUnmount(() => { if (observer) observer.disconnect(); });
</script>

<template>
    <section id="video-info-section" ref="sectionRef" class="relative py-16 md:py-20 lg:py-24 bg-gradient-to-b from-white via-emerald-50/30 to-white overflow-hidden">
        <div class="absolute inset-0 pointer-events-none"></div>
        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 sm:gap-8 lg:gap-16 items-center">
                <div class="order-1 reveal opacity-100 translate-y-0 transition-all duration-700">
                    <div class="mb-3 sm:mb-4">
                        <span class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/50 text-emerald-700 shadow-sm">
                            <span class="relative flex h-1.5 w-1.5 sm:h-2 sm:w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 sm:h-2 sm:w-2 bg-emerald-500"></span>
                            </span>
                            <span class="text-[10px] sm:text-[11px] font-semibold tracking-wide">Jantung Wallacea</span>
                            <Globe class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-emerald-500" />
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-black text-gray-900 leading-tight mb-3 sm:mb-4">
                        Taman Nasional 
                        <span class="block mt-0.5 sm:mt-1 text-primary-700">Lore Lindu</span>
                    </h2>
                    <div class="space-y-2 sm:space-y-3 mb-4 sm:mb-6">
                        <div class="p-3 sm:p-4 rounded-lg sm:rounded-xl bg-white/60 backdrop-blur-sm border border-white/80 shadow-sm">
                            <p class="text-gray-700 text-xs sm:text-sm leading-relaxed">
                                Terletak di jantung Sulawesi, TNLL adalah rumah bagi kekayaan hayati yang tidak ditemukan di tempat lain di dunia. Lebih dari <span class="font-bold text-emerald-600">217.000 hektar</span> hutan hujan tropis menyimpan misteri evolusi ribuan tahun.
                            </p>
                        </div>
                        <p class="text-gray-500 text-[10px] sm:text-xs leading-relaxed pl-1">
                            Dari Anoa yang pemalu hingga Maleo yang misterius, dari patung megalith purba hingga danau-danau biru yang memukau.
                        </p>
                    </div>
                </div>
                <div class="order-2 reveal transition-all duration-700 delay-100">
                    <div class="relative">
                        <div class="relative rounded-xl sm:rounded-2xl overflow-hidden shadow-xl sm:shadow-2xl ring-1 ring-gray-100">
                            <div class="relative bg-gray-900 rounded-2xl overflow-hidden">
                                <div class="aspect-video">
                                    <iframe class="w-full h-full" src="https://www.youtube-nocookie.com/embed/JGue71f1lBM?rel=0&modestbranding=1&playsinline=1" title="Video Profil Taman Nasional Lore Lindu" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-center gap-1.5 sm:gap-2 mt-3 sm:mt-4">
                            <div class="h-px flex-1 max-w-8 sm:max-w-12 bg-gradient-to-r from-transparent to-gray-200"></div>
                            <p class="flex items-center gap-1 sm:gap-1.5 text-[9px] sm:text-[10px] text-gray-400 font-medium">
                                <Play class="w-2.5 h-2.5 sm:w-3 sm:h-3" />
                                <span>Video by National Geographic</span>
                            </p>
                            <div class="h-px flex-1 max-w-8 sm:max-w-12 bg-gradient-to-l from-transparent to-gray-200"></div>
                        </div>
                    </div>
                </div>
                <div class="order-3 lg:col-span-1 reveal transition-all duration-700 delay-200">
                    <div class="grid grid-cols-3 gap-2 sm:gap-3 mb-4 sm:mb-6">
                        <div class="group relative p-2.5 sm:p-3 lg:p-4 rounded-lg sm:rounded-xl bg-gradient-to-br from-white to-emerald-50/50 border border-emerald-100/60 shadow-sm hover:shadow-md transition-shadow">
                            <div class="w-7 h-7 sm:w-8 sm:h-8 lg:w-10 lg:h-10 rounded-lg sm:rounded-xl bg-gradient-to-br from-emerald-100 to-emerald-50 flex items-center justify-center mb-1.5 sm:mb-2">
                                <Trees class="w-3.5 h-3.5 sm:w-4 sm:h-4 lg:w-5 lg:h-5 text-emerald-600" />
                            </div>
                            <p class="text-lg sm:text-xl lg:text-2xl font-black bg-gradient-to-r from-emerald-600 to-teal-600 bg-clip-text text-transparent">{{ counters.hectares }}K</p>
                            <p class="text-[9px] sm:text-[10px] text-gray-500 font-medium uppercase tracking-wide">Hektar</p>
                        </div>
                        <div class="group relative p-2.5 sm:p-3 lg:p-4 rounded-lg sm:rounded-xl bg-primary-50 border border-primary-100 shadow-sm hover:shadow-md transition-shadow">
                            <div class="w-7 h-7 sm:w-8 sm:h-8 lg:w-10 lg:h-10 rounded-lg sm:rounded-xl bg-primary-100 flex items-center justify-center mb-1.5 sm:mb-2">
                                <Bird class="w-3.5 h-3.5 sm:w-4 sm:h-4 lg:w-5 lg:h-5 text-cyan-600" />
                            </div>
                            <p class="text-lg sm:text-xl lg:text-2xl font-black bg-gradient-to-r from-cyan-600 to-blue-600 bg-clip-text text-transparent">{{ counters.birds }}+</p>
                            <p class="text-[9px] sm:text-[10px] text-gray-500 font-medium uppercase tracking-wide">Spesies</p>
                        </div>
                        <div class="group relative p-2.5 sm:p-3 lg:p-4 rounded-lg sm:rounded-xl bg-gradient-to-br from-white to-amber-50/50 border border-amber-100/60 shadow-sm hover:shadow-md transition-shadow">
                            <div class="w-7 h-7 sm:w-8 sm:h-8 lg:w-10 lg:h-10 rounded-lg sm:rounded-xl bg-gradient-to-br from-amber-100 to-amber-50 flex items-center justify-center mb-1.5 sm:mb-2">
                                <Award class="w-3.5 h-3.5 sm:w-4 sm:h-4 lg:w-5 lg:h-5 text-amber-600" />
                            </div>
                            <p class="text-lg sm:text-xl lg:text-2xl font-black bg-gradient-to-r from-amber-600 to-orange-600 bg-clip-text text-transparent">{{ counters.unesco }}</p>
                            <p class="text-[9px] sm:text-[10px] text-gray-500 font-medium uppercase tracking-wide">UNESCO</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5 sm:gap-2">
                        <div class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-full bg-white border border-gray-200 shadow-sm">
                            <div class="w-5 h-5 sm:w-6 sm:h-6 lg:w-7 lg:h-7 rounded-full bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center">
                                <Globe class="w-2.5 h-2.5 sm:w-3 sm:h-3 lg:w-3.5 lg:h-3.5 text-white" />
                            </div>
                            <span class="text-[10px] sm:text-xs font-semibold text-gray-700">UNESCO Biosphere</span>
                        </div>
                        <div class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-full bg-white border border-gray-200 shadow-sm">
                            <div class="w-5 h-5 sm:w-6 sm:h-6 lg:w-7 lg:h-7 rounded-full bg-gradient-to-br from-teal-500 to-emerald-600 flex items-center justify-center">
                                <Shield class="w-2.5 h-2.5 sm:w-3 sm:h-3 lg:w-3.5 lg:h-3.5 text-white" />
                            </div>
                            <span class="text-[10px] sm:text-xs font-semibold text-gray-700">ASEAN Heritage</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.reveal { opacity: 1; transform: translateY(0); }
@media (prefers-reduced-motion: no-preference) {
    .reveal:not(.is-visible) { opacity: 0; transform: translateY(14px); }
    .reveal.is-visible { opacity: 1; transform: translateY(0); }
}
</style>
