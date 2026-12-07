<script setup>
/**
 * Wishlist Page - Premium Redesign with Tabs
 * Supports: Destinations, Flora, Fauna, Gallery, Blog, News
 */
import { ref, computed, onMounted, onBeforeUnmount, nextTick, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { ScrollToPlugin } from 'gsap/ScrollToPlugin';
import { 
    Heart, MapPin, Trash2, ArrowRight, Compass, Star, Clock, 
    Bookmark, TrendingUp, HeartCrack, Search, Leaf, Bird, FileText, Newspaper, Image
} from '@/components/Icons';

gsap.registerPlugin(ScrollTrigger, ScrollToPlugin);

// Data from API
const destinations = ref({ data: [], links: [] });
const floraItems = ref([]);
const faunaItems = ref([]);
const galleryItems = ref([]);
const blogArticles = ref([]);
const newsArticles = ref([]);
const loading = ref(true);
const error = ref(null);
const activeTab = ref('destinations');

// Tab configuration
const tabs = [
    { key: 'destinations', label: 'Destinasi', icon: MapPin, color: 'rose' },
    { key: 'flora', label: 'Flora', icon: Leaf, color: 'emerald' },
    { key: 'fauna', label: 'Fauna', icon: Bird, color: 'amber' },
    { key: 'gallery', label: 'Galeri', icon: Image, color: 'violet' },
    { key: 'blog', label: 'Blog', icon: FileText, color: 'cyan' },
    { key: 'news', label: 'Berita', icon: Newspaper, color: 'red' },
];

// Fetch wishlist from API
const fetchWishlist = async () => {
    loading.value = true;
    error.value = null;
    
    try {
        const response = await fetch('/api/user/wishlist', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Gagal memuat wishlist');
        
        const data = await response.json();
        destinations.value = data.destinations || { data: [], links: [] };
        floraItems.value = data.floraItems || [];
        faunaItems.value = data.faunaItems || [];
        galleryItems.value = data.galleryItems || [];
        blogArticles.value = data.blogArticles || [];
        newsArticles.value = data.newsArticles || [];
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

const heroRef = ref(null);
const backgroundRef = ref(null);
const contentRef = ref(null);
const counters = ref({ total: 0 });
let ctx;

// Stats
const totalWishlist = computed(() => {
    return (destinations.value?.data?.length || 0) + 
           floraItems.value.length + 
           faunaItems.value.length + 
           galleryItems.value.length + 
           blogArticles.value.length + 
           newsArticles.value.length;
});

const currentItems = computed(() => {
    switch (activeTab.value) {
        case 'destinations': return destinations.value?.data || [];
        case 'flora': return floraItems.value;
        case 'fauna': return faunaItems.value;
        case 'gallery': return galleryItems.value;
        case 'blog': return blogArticles.value;
        case 'news': return newsArticles.value;
        default: return [];
    }
});

const getTabCount = (key) => {
    switch (key) {
        case 'destinations': return destinations.value?.data?.length || 0;
        case 'flora': return floraItems.value.length;
        case 'fauna': return faunaItems.value.length;
        case 'gallery': return galleryItems.value.length;
        case 'blog': return blogArticles.value.length;
        case 'news': return newsArticles.value.length;
        default: return 0;
    }
};

const scrollToContent = () => {
    gsap.to(window, { duration: 1, scrollTo: { y: '#wishlist-content', offsetY: 80 }, ease: 'power3.inOut' });
};

// Remove from wishlist
const removeFromWishlist = async (item, type) => {
    try {
        let url = '';
        if (type === 'destinations') {
            url = `/wishlist/${item.slug}`;
        } else if (type === 'flora') {
            url = `/flora/${item.slug}/wishlist`;
        } else if (type === 'fauna') {
            url = `/fauna/${item.slug}/wishlist`;
        } else if (type === 'gallery') {
            url = `/gallery/${item.id}/wishlist`;
        } else if (type === 'blog') {
            url = `/article/${item.slug}/wishlist`;
        } else if (type === 'news') {
            url = `/news/${item.slug}/wishlist`;
        }
        
        await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': getCsrfToken(), 'Accept': 'application/json' },
            credentials: 'same-origin',
        });
        
        // Remove from local state
        if (type === 'destinations') {
            destinations.value.data = destinations.value.data.filter(d => d.id !== item.id);
        } else if (type === 'flora') {
            floraItems.value = floraItems.value.filter(f => f.id !== item.id);
        } else if (type === 'fauna') {
            faunaItems.value = faunaItems.value.filter(f => f.id !== item.id);
        } else if (type === 'gallery') {
            galleryItems.value = galleryItems.value.filter(g => g.id !== item.id);
        } else if (type === 'blog') {
            blogArticles.value = blogArticles.value.filter(b => b.id !== item.id);
        } else if (type === 'news') {
            newsArticles.value = newsArticles.value.filter(n => n.id !== item.id);
        }
    } catch (e) {}
};

const formatPrice = (price) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(price || 0);

const getItemImage = (item, type) => {
    if (type === 'destinations') return item.primary_image_url || '/images/placeholder-no-image.svg';
    if (type === 'flora') return item.image_url || '/images/placeholder-flora.jpg';
    if (type === 'fauna') return item.image_url || '/images/placeholder-fauna.jpg';
    if (type === 'gallery') return item.cover_image_url || '/images/placeholder-gallery.jpg';
    if (type === 'blog' || type === 'news') return item.featured_image || '/images/placeholder-article.jpg';
    return '/images/placeholder-no-image.svg';
};

const getItemTitle = (item, type) => {
    if (type === 'destinations') return item.name;
    if (type === 'flora' || type === 'fauna') return item.name;
    if (type === 'gallery') return item.title;
    if (type === 'blog' || type === 'news') return item.title;
    return 'Untitled';
};

const getItemLink = (item, type) => {
    if (type === 'destinations') return `/destinations/${item.slug}`;
    if (type === 'flora') return `/flora/${item.slug}`;
    if (type === 'fauna') return `/fauna/${item.slug}`;
    if (type === 'gallery') return `/gallery?item=${encodeURIComponent(item.slug || item.id)}`;
    if (type === 'blog') return `/blog/${item.slug}`;
    if (type === 'news') return `/news/${item.slug}`;
    return '#';
};

const getItemDescription = (item, type) => {
    if (type === 'destinations') return item.short_description || 'Destinasi wisata alam yang menakjubkan.';
    if (type === 'flora') return item.short_description || `Flora endemik Taman Nasional Lore Lindu`;
    if (type === 'fauna') return item.short_description || `Fauna unik Taman Nasional Lore Lindu`;
    if (type === 'gallery') return item.description || 'Galeri foto alam';
    if (type === 'blog' || type === 'news') return item.excerpt || item.title;
    return '';
};

const initHeroAnimations = () => {
    const heroItems = document.querySelectorAll('.hero-item');
    if (heroItems.length) {
        gsap.timeline({ delay: 0.3 })
            .fromTo('.hero-item', { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.5, stagger: 0.1, ease: 'power3.out' });
    }
    
    gsap.to('.float-shape', { y: -15, duration: 3, ease: 'sine.inOut', yoyo: true, repeat: -1, stagger: { each: 0.5, from: 'random' } });
};

const initContentAnimations = async () => {
    await nextTick();
    gsap.to(counters.value, { total: totalWishlist.value, duration: 2, ease: 'power2.out', delay: 0.3 });
};

onMounted(async () => {
    await nextTick();
    ctx = gsap.context(() => initHeroAnimations(), heroRef.value);
    await fetchWishlist();
});

watch(loading, async (newVal, oldVal) => {
    if (oldVal === true && newVal === false) await initContentAnimations();
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Premium Hero Section -->
        <section ref="heroRef" class="relative min-h-[60vh] flex items-center justify-center overflow-hidden">
            <div ref="backgroundRef" class="absolute inset-0">
                <div class="absolute inset-0 bg-gradient-to-br from-slate-950 via-rose-950/80 to-slate-900"></div>
                <div class="absolute inset-0 opacity-60">
                    <div class="absolute top-0 left-0 w-full h-full bg-[radial-gradient(ellipse_at_20%_30%,rgba(244,63,94,0.15),transparent_50%)]"></div>
                    <div class="absolute top-0 right-0 w-full h-full bg-[radial-gradient(ellipse_at_80%_60%,rgba(236,72,153,0.12),transparent_50%)]"></div>
                </div>
                <div class="absolute inset-0 overflow-hidden pointer-events-none">
                    <div class="float-shape absolute top-[15%] left-[8%] w-16 h-16 border border-white/[0.06] rounded-2xl rotate-12"></div>
                    <div class="float-shape absolute top-[25%] right-[12%] w-10 h-10 border border-rose-500/10 rounded-full"></div>
                    <div class="float-shape absolute bottom-[25%] right-[8%] w-12 h-12 border border-pink-500/[0.08] rounded-xl -rotate-12"></div>
                </div>
                <svg class="wave-layer absolute -bottom-1 left-0 right-0 w-full h-32" viewBox="0 0 1440 200" fill="none" preserveAspectRatio="none">
                    <path d="M0,140L48,135C96,130,192,120,288,115C384,110,480,110,576,120C672,130,768,150,864,155C960,160,1056,150,1152,135C1248,120,1344,100,1392,90L1440,80L1440,200L0,200Z" fill="rgba(244,63,94,0.03)"/>
                    <path d="M0,160L60,155C120,150,240,140,360,145C480,150,600,170,720,175C840,180,960,170,1080,160C1200,150,1320,140,1380,135L1440,130L1440,200L0,200Z" fill="#f9fafb"/>
                </svg>
            </div>

            <div ref="contentRef" class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-20">
                <div class="text-center max-w-3xl mx-auto">
                    <div class="hero-item inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white/90 mb-4">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                        </span>
                        <span class="text-[10px] font-semibold tracking-wide">Koleksi Favorit</span>
                        <Heart class="w-3 h-3 text-rose-400 fill-rose-400" />
                    </div>

                    <h1 class="hero-item text-2xl md:text-4xl font-black text-white leading-tight mb-2">Wishlist</h1>
                    <h1 class="hero-item text-2xl md:text-4xl font-black bg-gradient-to-r from-rose-300 via-pink-200 to-purple-300 bg-clip-text text-transparent mb-4">Saya ❤️</h1>

                    <p class="hero-item text-white/60 text-xs md:text-sm max-w-xl mx-auto mb-6 leading-relaxed">
                        Koleksi konten favorit - <span class="text-rose-400 font-semibold">Destinasi, Flora, Fauna, Blog, Berita & Galeri</span>
                    </p>

                    <div class="hero-item flex items-center justify-center gap-4 mb-8">
                        <div class="group bg-white/10 backdrop-blur-md border border-white/15 rounded-xl p-3 hover:bg-rose-500/15 transition-all duration-300">
                            <div class="w-8 h-8 mx-auto mb-1.5 rounded-lg bg-rose-500/20 flex items-center justify-center">
                                <Heart class="w-4 h-4 text-rose-300 fill-rose-300" />
                            </div>
                            <p class="text-lg font-black text-white">{{ Math.round(counters.total) }}</p>
                            <p class="text-[8px] text-white/60 uppercase tracking-wider">Total Tersimpan</p>
                        </div>
                    </div>

                    <button @click="scrollToContent" class="hero-item flex flex-col items-center gap-1.5 group cursor-pointer mx-auto">
                        <span class="text-[9px] text-white/30 uppercase tracking-[0.15em] font-medium">Scroll</span>
                        <div class="relative w-5 h-8 rounded-full border border-white/20 flex justify-center pt-1.5 transition-colors">
                            <div class="w-1 h-2 bg-white/40 rounded-full animate-pulse"></div>
                        </div>
                    </button>
                </div>
            </div>
        </section>

        <!-- Wishlist Content -->
        <section id="wishlist-content" class="py-12 bg-gradient-to-b from-gray-50 to-white relative overflow-hidden">
            <div class="absolute top-0 right-0 w-96 h-96 bg-rose-500/5 rounded-full blur-3xl pointer-events-none"></div>
            
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <!-- Section Header -->
                <div class="text-center mb-8">
                    <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-2">
                        Konten <span class="bg-gradient-to-r from-rose-500 to-pink-500 bg-clip-text text-transparent">Favorit</span>
                    </h2>
                </div>

                <!-- Tabs -->
                <div class="flex flex-wrap justify-center gap-2 mb-8">
                    <button 
                        v-for="tab in tabs" 
                        :key="tab.key"
                        @click="activeTab = tab.key"
                        :class="[
                            'flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition-all duration-300',
                            activeTab === tab.key 
                                ? `bg-${tab.color}-500 text-white shadow-lg shadow-${tab.color}-500/30` 
                                : 'bg-white text-gray-600 hover:bg-gray-100 shadow-md'
                        ]"
                        :style="activeTab === tab.key ? { backgroundColor: tab.color === 'rose' ? '#f43f5e' : tab.color === 'emerald' ? '#10b981' : tab.color === 'amber' ? '#f59e0b' : tab.color === 'violet' ? '#8b5cf6' : tab.color === 'cyan' ? '#06b6d4' : tab.color === 'red' ? '#ef4444' : '#6b7280' } : {}"
                    >
                        <component :is="tab.icon" class="w-4 h-4" />
                        {{ tab.label }}
                        <span class="px-1.5 py-0.5 rounded-md text-xs" :class="activeTab === tab.key ? 'bg-white/20' : 'bg-gray-200'">
                            {{ getTabCount(tab.key) }}
                        </span>
                    </button>
                </div>

                <!-- Loading State -->
                <div v-if="loading" class="text-center py-12">
                    <div class="animate-spin rounded-full h-12 w-12 border-4 border-rose-500 border-t-transparent mx-auto"></div>
                    <p class="text-gray-500 mt-4">Memuat wishlist...</p>
                </div>

                <!-- Content Grid -->
                <template v-else-if="currentItems.length > 0">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        <div 
                            v-for="item in currentItems" 
                            :key="item.id"
                            class="wishlist-card group bg-white rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-500 border border-gray-100"
                        >
                            <!-- Image -->
                            <div class="relative h-48 overflow-hidden">
                                <img 
                                    :src="getItemImage(item, activeTab)" 
                                    :alt="getItemTitle(item, activeTab)"
                                    class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                                    loading="lazy"
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                                
                                <!-- Remove Button -->
                                <button 
                                    @click.prevent="removeFromWishlist(item, activeTab)"
                                    class="absolute top-3 right-3 z-20 w-9 h-9 rounded-xl bg-red-500/80 backdrop-blur-md border border-red-400/50 flex items-center justify-center text-white hover:bg-red-600 hover:scale-110 transition-all duration-300 shadow-lg"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>

                                <!-- Title Overlay -->
                                <div class="absolute bottom-0 left-0 right-0 p-4">
                                    <h3 class="text-base font-bold text-white line-clamp-1 mb-1">
                                        {{ getItemTitle(item, activeTab) }}
                                    </h3>
                                </div>
                            </div>

                            <!-- Content -->
                            <div class="p-4">
                                <p class="text-gray-600 text-xs leading-relaxed line-clamp-2 mb-4">
                                    {{ getItemDescription(item, activeTab) }}
                                </p>

                                <div class="flex items-center justify-between">
                                    <div v-if="activeTab === 'destinations' && item.prices?.length">
                                        <span class="text-[9px] text-gray-400 uppercase tracking-wider font-medium block">Mulai dari</span>
                                        <p class="text-sm font-bold text-rose-600">{{ formatPrice(item.prices[0]?.price) }}</p>
                                    </div>
                                    <div v-else-if="activeTab === 'flora' && item.scientific_name">
                                        <p class="text-xs text-gray-500 italic">{{ item.scientific_name }}</p>
                                    </div>
                                    <div v-else-if="activeTab === 'fauna' && item.scientific_name">
                                        <p class="text-xs text-gray-500 italic">{{ item.scientific_name }}</p>
                                    </div>
                                    <div v-else>
                                        <span class="text-xs text-gray-400">Lihat detail</span>
                                    </div>
                                    
                                    <RouterLink 
                                        :to="getItemLink(item, activeTab)"
                                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-gradient-to-r from-rose-500 to-pink-500 text-white text-[10px] font-semibold shadow-lg hover:shadow-rose-500/40 transition-all duration-300"
                                    >
                                        <span>Jelajahi</span>
                                        <ArrowRight class="w-3 h-3" />
                                    </RouterLink>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Empty State -->
                <div v-else class="empty-state text-center py-16">
                    <div class="relative w-28 h-28 mx-auto mb-6">
                        <div class="absolute inset-0 bg-gradient-to-br from-rose-100 to-pink-100 rounded-3xl rotate-6 animate-pulse"></div>
                        <div class="absolute inset-2 bg-gradient-to-br from-white to-rose-50 rounded-2xl shadow-xl flex items-center justify-center">
                            <HeartCrack class="w-12 h-12 text-rose-400" />
                        </div>
                    </div>
                    
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Belum Ada {{ tabs.find(t => t.key === activeTab)?.label }}</h3>
                    <p class="text-gray-500 text-sm mb-6 max-w-md mx-auto">
                        Anda belum menyimpan {{ tabs.find(t => t.key === activeTab)?.label.toLowerCase() }} apapun ke wishlist.
                    </p>
                    
                    <RouterLink 
                        :to="activeTab === 'destinations' ? '/destinations' : activeTab === 'flora' ? '/flora' : activeTab === 'fauna' ? '/fauna' : activeTab === 'gallery' ? '/gallery' : activeTab === 'blog' ? '/blog' : '/news'"
                        class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-rose-500 to-pink-500 text-white font-semibold text-sm rounded-xl shadow-lg hover:shadow-rose-500/40 transition-all duration-300"
                    >
                        <Compass class="w-5 h-5" />
                        Jelajahi {{ tabs.find(t => t.key === activeTab)?.label }}
                    </RouterLink>
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
@keyframes scroll-pulse {
    0%, 100% { opacity: 1; transform: translateY(0); }
    50% { opacity: 0.3; transform: translateY(4px); }
}
.animate-scroll-pulse { animation: scroll-pulse 1.5s ease-in-out infinite; }
.wishlist-card { will-change: transform, opacity; }
</style>
