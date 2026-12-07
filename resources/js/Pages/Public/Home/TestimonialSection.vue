<script setup>
import { ref, onMounted, onBeforeUnmount, computed, watch, nextTick } from 'vue';
import { RouterLink } from 'vue-router';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { 
    Quote, Star, ArrowRight, MessageSquare, 
    ChevronRight, Sparkles, Heart, MapPin
} from '@/components/Icons';

gsap.registerPlugin(ScrollTrigger);

const props = defineProps({
    testimonials: { type: Array, default: () => [] },
    avgRating: { type: [Number, String], default: 4.8 },
    totalReviews: { type: Number, default: 0 }
});

const sectionRef = ref(null);
const scrollContainerRef = ref(null);
const scrollProgress = ref(0);
const counters = ref({ rating: 4.8, reviews: 0 });
let motion;

// Computed stats
const parsedRating = computed(() => {
    const val = parseFloat(props.avgRating);
    return isNaN(val) || val <= 0 ? 4.8 : val;
});
const displayTotalReviews = computed(() => Number(props.totalReviews) || props.testimonials?.length || 0);
const displayTestimonials = computed(() => props.testimonials?.slice(0, 8) || []);

// Optimized scroll handler
const handleScroll = (e) => {
    const container = e?.target || scrollContainerRef.value;
    if (!container) return;
    const scrollWidth = container.scrollWidth - container.clientWidth;
    if (scrollWidth > 0) {
        scrollProgress.value = Math.min(100, Math.max(0, (container.scrollLeft / scrollWidth) * 100));
    }
};

// Watch and animate counters when data loads
watch(
    [parsedRating, displayTotalReviews],
    ([rating, reviews]) => {
        gsap.to(counters.value, { 
            rating, 
            reviews, 
            duration: 1.2, 
            ease: 'power2.out',
            snap: { reviews: 1 }
        });
    },
    { immediate: true }
);

// Get star rating display
const getStars = (rating) => Math.round(rating) || 5;

// Format date
const formatDate = (date) => {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

// Get initials from name
const getInitials = (name) => {
    if (!name) return 'U';
    return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase();
};

const animateCounters = () => {
    gsap.to(counters.value, { rating: parsedRating.value, duration: 1.2, ease: 'power2.out' });
    gsap.to(counters.value, { reviews: displayTotalReviews.value, duration: 1.5, ease: 'power2.out', snap: { reviews: 1 } });
};

const initAnimations = () => {
    if (!sectionRef.value) return;
    if (motion) motion.revert();
    motion = gsap.matchMedia();
    motion.add({ reduceMotion: '(prefers-reduced-motion: reduce)' }, (context) => {
        if (context.conditions.reduceMotion) return;
        const headerItems = gsap.utils.toArray('.testi-header > *', sectionRef.value);
        const stats = gsap.utils.toArray('.testi-stat', sectionRef.value);
        const cards = gsap.utils.toArray('.testi-card', sectionRef.value);

        if (headerItems.length) {
            gsap.fromTo(headerItems,
                { opacity: 0, y: 25, scale: 0.98 },
                {
                    opacity: 1, y: 0, scale: 1,
                    duration: 0.6, stagger: 0.1,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: sectionRef.value,
                        start: 'top 85%',
                        toggleActions: 'play none none none',
                        onEnter: animateCounters,
                        onEnterBack: animateCounters,
                    },
                },
            );
        }

        if (stats.length) {
            gsap.fromTo(stats,
                { opacity: 0, y: 20, scale: 0.95 },
                { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.08, ease: 'power3.out', scrollTrigger: { trigger: sectionRef.value, start: 'top 80%', toggleActions: 'play none none none' } },
            );
        }

        if (cards.length) {
            gsap.fromTo(cards,
                { opacity: 0, y: 30 },
                { opacity: 1, y: 0, duration: 0.5, stagger: 0.08, ease: 'power2.out', scrollTrigger: { trigger: scrollContainerRef.value || sectionRef.value, start: 'top 85%', toggleActions: 'play none none none' } },
            );
        }
    }, sectionRef.value);
};

onMounted(() => {
    nextTick(initAnimations);
});

watch(() => props.testimonials.length, () => nextTick(initAnimations));

onBeforeUnmount(() => { 
    if (motion) motion.revert();
});
</script>

<template>
    <section ref="sectionRef" class="relative py-16 md:py-20 lg:py-24 bg-gradient-to-b from-white via-primary-50/30 to-white overflow-hidden">
        <!-- Background Elements -->
        <div class="absolute inset-0 pointer-events-none"></div>

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="testi-header text-left mb-8 sm:mb-10">
                <!-- Badge -->
                <div class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-primary-50 border border-primary-200/50 text-primary-700 mb-2 sm:mb-3 shadow-sm hover:shadow-md hover:scale-105 transition-all duration-300">
                    <span class="relative flex h-1.5 w-1.5 sm:h-2 sm:w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary-500 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 sm:h-2 sm:w-2 bg-primary-500"></span>
                    </span>
                    <span class="text-[10px] sm:text-[11px] font-semibold tracking-wide">Testimoni</span>
                    <Quote class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-primary-600" />
                </div>
                
                <!-- Title -->
                <h2 class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-black text-gray-900 tracking-tight mb-1.5 sm:mb-2">
                    Cerita 
                    <span class="block mt-0.5 sm:mt-1 text-primary-700">
                        Pengunjung
                    </span>
                </h2>
                <p class="text-xs sm:text-sm text-gray-500 max-w-lg">Pengalaman menakjubkan dari pengunjung yang telah menjelajahi Taman Nasional</p>
            </div>

            <!-- Stats Row -->
            <div class="grid grid-cols-3 gap-2 sm:gap-3 max-w-sm mb-6 sm:mb-8">
                <!-- Rating -->
                <div class="testi-stat group bg-white rounded-xl p-2.5 sm:p-3 shadow-md border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-gradient-to-br from-amber-100 to-amber-50 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <Star class="w-4 h-4 text-amber-500 fill-amber-500" />
                        </div>
                        <div>
                            <p class="text-base sm:text-lg font-black text-gray-900">{{ (counters.rating || parsedRating).toFixed(1) }}</p>
                            <p class="text-[8px] sm:text-[9px] text-gray-500 font-medium">Rating</p>
                        </div>
                    </div>
                </div>

                <!-- Total Reviews -->
                <div class="testi-stat group bg-white rounded-xl p-2.5 sm:p-3 shadow-md border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-primary-100 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <MessageSquare class="w-4 h-4 text-primary-600" />
                        </div>
                        <div>
                            <p class="text-base sm:text-lg font-black text-gray-900">{{ Math.round(counters.reviews || displayTotalReviews) }}</p>
                            <p class="text-[8px] sm:text-[9px] text-gray-500 font-medium">Ulasan</p>
                        </div>
                    </div>
                </div>

                <!-- Satisfaction -->
                <div class="testi-stat group bg-white rounded-xl p-2.5 sm:p-3 shadow-md border border-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-primary-100 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <Heart class="w-4 h-4 text-primary-600 fill-primary-600" />
                        </div>
                        <div>
                            <p class="text-base sm:text-lg font-black text-gray-900">98%</p>
                            <p class="text-[8px] sm:text-[9px] text-gray-500 font-medium">Puas</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Testimonials Content -->
            <div v-if="displayTestimonials.length > 0" class="space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm sm:text-base font-bold text-gray-900">Ulasan Terbaru</h3>
                    <div class="flex items-center gap-1.5 text-[10px] sm:text-xs text-gray-400">
                        <span>Swipe untuk melihat</span>
                        <ChevronRight class="w-3 h-3" />
                    </div>
                </div>

                <!-- Testimonial Cards Horizontal Scroll -->
                <div 
                    ref="scrollContainerRef"
                    @scroll.passive="handleScroll"
                    class="flex gap-3 overflow-x-auto pb-4 snap-x snap-mandatory scrollbar-hide"
                    style="-webkit-overflow-scrolling: touch;"
                >
                    <div 
                        v-for="testimonial in displayTestimonials" 
                        :key="testimonial.id" 
                        class="testi-card group flex-shrink-0 snap-start w-[280px] sm:w-[320px]"
                    >
                        <div class="h-full bg-white rounded-xl sm:rounded-2xl p-4 sm:p-5 shadow-md hover:shadow-lg border border-gray-100 hover:border-primary-200 hover:-translate-y-1 transition-all duration-300">
                            <!-- Header: Avatar, Name, Stars -->
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex items-center gap-2.5">
                                    <!-- Avatar -->
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-primary-600 flex items-center justify-center text-white font-bold text-xs sm:text-sm shadow-md">
                                        {{ getInitials(testimonial.name) }}
                                    </div>
                                    <div>
                                        <h4 class="text-xs sm:text-sm font-bold text-gray-900 line-clamp-1">{{ testimonial.name }}</h4>
                                        <p v-if="testimonial.destination" class="flex items-center gap-0.5 text-[9px] sm:text-[10px] text-gray-400">
                                            <MapPin class="w-2.5 h-2.5" />
                                            {{ testimonial.destination }}
                                        </p>
                                    </div>
                                </div>
                                <!-- Stars -->
                                <div class="flex gap-0.5">
                                    <Star 
                                        v-for="i in 5" 
                                        :key="i" 
                                        :class="['w-3 h-3', i <= getStars(testimonial.rating) ? 'text-amber-400 fill-amber-400' : 'text-gray-200']" 
                                    />
                                </div>
                            </div>

                            <!-- Quote Content -->
                            <div class="relative mb-3">
                                <Quote class="absolute -top-1 -left-1 w-5 h-5 text-primary-200/50" />
                                <p class="text-gray-600 text-[11px] sm:text-xs leading-relaxed line-clamp-4 pl-4">
                                    {{ testimonial.content || testimonial.message }}
                                </p>
                            </div>

                            <!-- Footer: Date -->
                            <div class="flex items-center justify-between pt-2.5 border-t border-gray-100">
                                <span class="text-[9px] text-gray-400">{{ formatDate(testimonial.created_at) }}</span>
                                <div v-if="testimonial.is_verified" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-green-50 text-green-600 text-[8px] font-medium">
                                    <Sparkles class="w-2 h-2" />
                                    Terverifikasi
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress Bar & CTA -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <div class="relative w-28 h-1.5 bg-gray-200 rounded-full overflow-hidden">
                            <div 
                                class="absolute top-0 left-0 h-full bg-primary-500 rounded-full transition-all duration-150"
                                :style="{ width: `${Math.max(scrollProgress, 14)}%` }"
                            ></div>
                        </div>
                    </div>
                    <RouterLink to="/testimonials" class="group inline-flex items-center gap-1.5 px-4 sm:px-5 py-2 sm:py-2.5 rounded-full bg-primary-600 text-white font-medium text-[11px] sm:text-xs shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                        <span>Lihat Semua Ulasan</span>
                        <ArrowRight class="w-3 h-3 sm:w-3.5 sm:h-3.5" />
                    </RouterLink>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-12 bg-white/50 backdrop-blur-sm rounded-xl border border-gray-100">
                <div class="w-14 h-14 rounded-xl bg-primary-100 flex items-center justify-center mx-auto mb-3">
                    <Quote class="w-6 h-6 text-primary-500" />
                </div>
                <h3 class="text-sm font-bold text-gray-700 mb-1">Belum Ada Ulasan</h3>
                <p class="text-gray-500 text-xs max-w-xs mx-auto mb-4">Jadilah yang pertama berbagi pengalaman Anda!</p>
                <RouterLink to="/testimonials/create" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-primary-600 text-white font-medium text-xs shadow-md hover:shadow-lg transition-all">
                    <MessageSquare class="w-3.5 h-3.5" />
                    <span>Tulis Ulasan</span>
                </RouterLink>
            </div>
        </div>
    </section>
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
