<script setup>
/**
 * DetailHero.vue - Premium Hero with COVER IMAGE Background
 * Fixed: Uses destination cover image, not satellite map
 * Enhanced animations, glassmorphism, modern aesthetics
 */
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink } from 'vue-router';
import { gsap } from 'gsap';
import { MapPin, Star, Bookmark, Share2, ChevronRight, Ticket, Clock, Navigation, Phone, Mail, ExternalLink, Calendar, Users, X, Link, Copy } from '@/components/Icons';

const props = defineProps({ 
    destination: { type: Object, required: true },
    user: { type: Object, default: null }
});

const heroRef = ref(null);
let ctx;

const wishlisted = ref(false);
const shareToast = ref(false);
const shareToastMessage = ref('');
const shareDialogOpen = ref(false);
const isWishlisted = computed(() => wishlisted.value || props.user?.wishlisted_destination_ids?.includes(props.destination.id));
const lat = computed(() => parseFloat(props.destination.latitude) || -1.5);
const lng = computed(() => parseFloat(props.destination.longitude) || 120.5);
const hasNativeShare = computed(() => typeof navigator !== 'undefined' && !!navigator.share);

// Social media platforms configuration
const socialPlatforms = computed(() => {
    const url = encodeURIComponent(window.location.href);
    const title = encodeURIComponent(props.destination.name);
    const description = encodeURIComponent(props.destination.short_description || `Kunjungi ${props.destination.name} di Taman Nasional Lore Lindu`);
    const imageUrl = encodeURIComponent(props.destination.primary_image_url || '');
    
    return [
        {
            name: 'WhatsApp',
            icon: 'whatsapp',
            color: 'from-green-500 to-green-600',
            hoverColor: 'hover:bg-green-500/20',
            url: `https://api.whatsapp.com/send?text=${title}%20-%20${description}%20${url}`
        },
        {
            name: 'Facebook',
            icon: 'facebook',
            color: 'from-blue-600 to-blue-700',
            hoverColor: 'hover:bg-blue-600/20',
            url: `https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${title}`
        },
        {
            name: 'Twitter / X',
            icon: 'twitter',
            color: 'from-gray-800 to-black',
            hoverColor: 'hover:bg-gray-800/20',
            url: `https://twitter.com/intent/tweet?text=${title}&url=${url}`
        },
        {
            name: 'Instagram',
            icon: 'instagram',
            color: 'from-pink-500 via-purple-500 to-orange-400',
            hoverColor: 'hover:bg-pink-500/20',
            url: null, // Instagram doesn't support direct sharing via URL
            action: 'copyForInstagram'
        },
        {
            name: 'TikTok',
            icon: 'tiktok',
            color: 'from-gray-900 to-black',
            hoverColor: 'hover:bg-gray-900/20',
            url: null, // TikTok doesn't support direct sharing via URL
            action: 'copyForTikTok'
        },
        {
            name: 'Telegram',
            icon: 'telegram',
            color: 'from-blue-400 to-blue-500',
            hoverColor: 'hover:bg-blue-400/20',
            url: `https://t.me/share/url?url=${url}&text=${title}`
        },
        {
            name: 'LinkedIn',
            icon: 'linkedin',
            color: 'from-blue-700 to-blue-800',
            hoverColor: 'hover:bg-blue-700/20',
            url: `https://www.linkedin.com/sharing/share-offsite/?url=${url}`
        },
        {
            name: 'Pinterest',
            icon: 'pinterest',
            color: 'from-red-600 to-red-700',
            hoverColor: 'hover:bg-red-600/20',
            url: `https://pinterest.com/pin/create/button/?url=${url}&media=${imageUrl}&description=${title}`
        },
        {
            name: 'Line',
            icon: 'line',
            color: 'from-green-400 to-green-500',
            hoverColor: 'hover:bg-green-400/20',
            url: `https://social-plugins.line.me/lineit/share?url=${url}`
        },
        {
            name: 'Reddit',
            icon: 'reddit',
            color: 'from-orange-500 to-orange-600',
            hoverColor: 'hover:bg-orange-500/20',
            url: `https://www.reddit.com/submit?url=${url}&title=${title}`
        },
        {
            name: 'Tumblr',
            icon: 'tumblr',
            color: 'from-indigo-800 to-indigo-900',
            hoverColor: 'hover:bg-indigo-800/20',
            url: `https://www.tumblr.com/widgets/share/tool?canonicalUrl=${url}&title=${title}`
        },
        {
            name: 'Email',
            icon: 'email',
            color: 'from-gray-600 to-gray-700',
            hoverColor: 'hover:bg-gray-600/20',
            url: `mailto:?subject=${title}&body=${description}%20${url}`
        }
    ];
});

// Get today's operating hours
const todayHours = computed(() => {
    const hours = props.destination.operating_hours;
    if (!hours) return null;
    
    let parsed = hours;
    if (typeof hours === 'string') {
        try { parsed = JSON.parse(hours); } catch (e) { return null; }
    }
    if (typeof hours !== 'object' && typeof parsed !== 'object') return null;
    
    const dayNames = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
    const dayLabels = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const todayIndex = new Date().getDay();
    const today = dayNames[todayIndex];
    const todayData = parsed[today];
    
    if (!todayData) return null;
    
    return {
        day: dayLabels[todayIndex],
        isOpen: todayData.active,
        open: todayData.open,
        close: todayData.close
    };
});

// Initialize wishlist state
const initWishlist = () => {
    wishlisted.value = props.user?.wishlisted_destination_ids?.includes(props.destination.id) || false;
};

const toggleWishlist = async () => {
    if (!props.user) { 
        // Open login modal or redirect
        window.location.href = '/login'; 
        return; 
    }
    
    // Optimistic update
    wishlisted.value = !wishlisted.value;
    
    try {
        const response = await fetch(`/wishlist/${props.destination.slug}`, { 
            method: 'POST', 
            headers: { 
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            credentials: 'include'
        });
        
        console.log('Wishlist response status:', response.status);
        
        if (!response.ok) {
            const errorData = await response.text();
            console.error('Wishlist error response:', response.status, errorData);
            throw new Error(`Failed to toggle wishlist: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('Wishlist success:', data);
    } catch (e) {
        console.error('Wishlist toggle error:', e);
        // Revert on error
        wishlisted.value = !wishlisted.value;
    }
};

const showShareToast = (message) => {
    shareToastMessage.value = message;
    shareToast.value = true;
    setTimeout(() => {
        shareToast.value = false;
    }, 3000);
};

// Function to copy to clipboard
const copyToClipboard = async (text) => {
    try {
        await navigator.clipboard.writeText(text);
        showShareToast('Link berhasil disalin!');
    } catch (e) {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-9999px';
        textArea.style.top = '-9999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            showShareToast('Link berhasil disalin!');
        } catch (err) {
            showShareToast('Gagal menyalin link');
        }
        document.body.removeChild(textArea);
    }
};

const shareDestination = () => {
    shareDialogOpen.value = true;
};

const closeShareDialog = () => {
    shareDialogOpen.value = false;
};

const handleSharePlatform = async (platform) => {
    if (platform.url) {
        // Open share URL in new window
        window.open(platform.url, '_blank', 'width=600,height=500,scrollbars=yes');
        closeShareDialog();
    } else if (platform.action === 'copyForInstagram') {
        const url = window.location.href;
        const text = `${props.destination.name}\n\n${props.destination.short_description || `Kunjungi ${props.destination.name} di Taman Nasional Lore Lindu`}\n\n${url}`;
        await copyToClipboard(text);
        closeShareDialog();
        showShareToast('Link disalin! Paste di caption Instagram Anda');
    } else if (platform.action === 'copyForTikTok') {
        const url = window.location.href;
        const text = `${props.destination.name} - ${props.destination.short_description || `Kunjungi ${props.destination.name} di Taman Nasional Lore Lindu`} ${url}`;
        await copyToClipboard(text);
        closeShareDialog();
        showShareToast('Link disalin! Paste di caption TikTok Anda');
    }
};

const copyLinkDirect = async () => {
    await copyToClipboard(window.location.href);
    closeShareDialog();
};

// Close dialog when clicking outside or pressing Escape
const handleDialogBackdropClick = (e) => {
    if (e.target === e.currentTarget) {
        closeShareDialog();
    }
};

const handleEscapeKey = (e) => {
    if (e.key === 'Escape' && shareDialogOpen.value) {
        closeShareDialog();
    }
};

// Native share for mobile (optional alternative)
const useNativeShare = async () => {
    const url = window.location.href;
    if (navigator.share) {
        try { 
            await navigator.share({
                title: props.destination.name,
                text: props.destination.short_description || `Kunjungi ${props.destination.name} di TNLL`,
                url: url
            });
            closeShareDialog();
        } catch (e) {
            if (e.name !== 'AbortError') {
                showShareToast('Gagal membuka share native');
            }
        }
    }
};

onMounted(() => {
    // Add keyboard listener for Escape key
    document.addEventListener('keydown', handleEscapeKey);
    
    ctx = gsap.context(() => {
        const tl = gsap.timeline({ delay: 0.2 });
        tl.fromTo('.hero-breadcrumb', { opacity: 0, y: -15 }, { opacity: 1, y: 0, duration: 0.4, ease: 'power2.out' })
          .fromTo('.hero-badges > *', { opacity: 0, scale: 0.7, y: 10 }, { opacity: 1, scale: 1, y: 0, duration: 0.4, stagger: 0.08, ease: 'back.out(3)' }, '-=0.2')
          .fromTo('.hero-title', { opacity: 0, y: 25, filter: 'blur(8px)' }, { opacity: 1, y: 0, filter: 'blur(0px)', duration: 0.5, ease: 'power3.out' }, '-=0.2')
          .fromTo('.hero-meta > *', { opacity: 0, x: -10 }, { opacity: 1, x: 0, duration: 0.3, stagger: 0.06 }, '-=0.2')
          .fromTo('.hero-actions > *', { opacity: 0, scale: 0.8 }, { opacity: 1, scale: 1, duration: 0.3, stagger: 0.06, ease: 'back.out(2)' }, '-=0.1');

        // Ken Burns effect on background
        gsap.to('.hero-bg-image', {
            scale: 1.1,
            duration: 15,
            ease: 'none',
            repeat: -1,
            yoyo: true
        });
    }, heroRef.value);
});

onBeforeUnmount(() => { 
    document.removeEventListener('keydown', handleEscapeKey);
    if (ctx) ctx.revert(); 
});
</script>

<template>
    <section ref="heroRef" class="relative min-h-[55vh] overflow-hidden">
        <!-- COVER IMAGE Background (Not Maps) -->
        <div class="absolute inset-0">
            <img 
                :src="destination.primary_image_url || '/images/placeholder-no-image.svg'" 
                :alt="destination.name"
                class="hero-bg-image w-full h-full object-cover"
                @error="(e) => e.target.src = '/images/placeholder-no-image.svg'"
            >
            <!-- Premium Gradient Overlays -->
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900 via-slate-900/60 to-slate-900/30"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-slate-900/50 to-transparent"></div>
        </div>

        <!-- Floating Decorative Elements -->
        <div class="absolute inset-0 pointer-events-none overflow-hidden">
            <div class="absolute top-[15%] right-[10%] w-24 h-24 border border-white/5 rounded-full animate-pulse-slow"></div>
            <div class="absolute bottom-[25%] left-[5%] w-16 h-16 border border-emerald-500/10 rounded-2xl rotate-12 animate-float"></div>
        </div>

        <!-- Wave Transition -->
        <svg class="absolute bottom-0 left-0 right-0 w-full h-24" viewBox="0 0 1440 100" fill="none" preserveAspectRatio="none">
            <path d="M0,50L60,45C120,40,240,30,360,35C480,40,600,60,720,65C840,70,960,60,1080,50C1200,40,1320,30,1380,25L1440,20L1440,100L0,100Z" fill="white"/>
        </svg>

        <!-- Content -->
        <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-24 pb-28">
            <!-- Breadcrumb -->
            <nav class="hero-breadcrumb flex items-center gap-1.5 text-[10px] text-white/60 mb-5 font-medium flex-wrap">
                <RouterLink to="/" class="hover:text-white transition-colors">Beranda</RouterLink>
                <ChevronRight class="w-3 h-3" />
                <RouterLink to="/destinations" class="hover:text-white transition-colors">Destinasi</RouterLink>
                <ChevronRight class="w-3 h-3" />
                <template v-if="destination.category">
                    <RouterLink :to="`/destinations?category=${destination.category.slug}`" class="hover:text-white transition-colors">{{ destination.category.name }}</RouterLink>
                    <ChevronRight class="w-3 h-3" />
                </template>
                <span class="text-white/90 truncate max-w-[200px]">{{ destination.name }}</span>
            </nav>

            <div class="flex flex-col lg:flex-row gap-6 lg:items-end lg:justify-between">
                <div class="flex-1">
                    <!-- Badges -->
                    <div class="hero-badges flex flex-wrap items-center gap-2 mb-4">
                        <span v-if="destination.category" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 backdrop-blur-xl border border-white/15 text-white text-[10px] font-semibold">
                            {{ destination.category.name }}
                        </span>
                        <span v-if="destination.is_featured" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 text-white text-[9px] font-bold uppercase shadow-lg shadow-amber-500/30">
                            <Star class="w-3 h-3 fill-current" />
                            Unggulan
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/95 text-gray-900 text-[10px] font-bold shadow-lg">
                            <Star class="w-3.5 h-3.5 text-amber-500 fill-amber-500" />
                            {{ (parseFloat(destination.rating) || 4.8).toFixed(1) }}
                            <span class="text-gray-500 font-normal">({{ destination.review_count || 0 }})</span>
                        </span>
                    </div>

                    <!-- Title -->
                    <h1 class="hero-title text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-black text-white leading-tight mb-4">
                        {{ destination.name }}
                    </h1>

                    <!-- Meta Info -->
                    <div class="hero-meta flex flex-wrap items-center gap-2 text-white/70 text-[11px]">
                        <span class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 backdrop-blur-sm">
                            <MapPin class="w-3.5 h-3.5 text-emerald-400" />
                            {{ destination.address || destination.city || 'Sulawesi Tengah' }}
                        </span>
                        <!-- Today's Operating Hours -->
                        <span v-if="todayHours" :class="['flex items-center gap-1.5 px-3 py-1.5 rounded-xl backdrop-blur-sm', todayHours.isOpen ? 'bg-emerald-500/20 border border-emerald-500/30' : 'bg-red-500/20 border border-red-500/30']">
                            <Clock :class="['w-3.5 h-3.5', todayHours.isOpen ? 'text-emerald-400' : 'text-red-400']" />
                            <span v-if="todayHours.isOpen">{{ todayHours.day }}: {{ todayHours.open }} - {{ todayHours.close }}</span>
                            <span v-else class="text-red-300">{{ todayHours.day }}: Tutup</span>
                        </span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="hero-actions flex flex-wrap items-center gap-2">
                    <button @click="shareDestination" class="w-11 h-11 rounded-xl bg-white/10 backdrop-blur-xl border border-white/20 hover:bg-white/25 flex items-center justify-center text-white transition-all duration-300 group">
                        <Share2 class="w-4.5 h-4.5 group-hover:scale-110 transition-transform" />
                    </button>
                    <button v-if="props.user" @click="toggleWishlist" class="w-11 h-11 rounded-xl bg-white/10 backdrop-blur-xl border border-white/20 hover:bg-white/25 flex items-center justify-center transition-all duration-300 group">
                        <Bookmark :class="['w-4.5 h-4.5 group-hover:scale-110 transition-all', isWishlisted ? 'fill-amber-400 text-amber-400' : 'text-white fill-none']" />
                    </button>
                    <a :href="`https://www.google.com/maps/search/?api=1&query=${lat},${lng}`" target="_blank" class="w-11 h-11 rounded-xl bg-white/10 backdrop-blur-xl border border-white/20 hover:bg-white/25 flex items-center justify-center text-white transition-all duration-300 group" title="Lihat di Google Maps">
                        <Navigation class="w-4.5 h-4.5 group-hover:scale-110 transition-transform" />
                    </a>
                    <RouterLink :to="`/book/${destination.slug}`" class="h-11 px-6 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-white font-bold text-xs flex items-center gap-2.5 shadow-xl shadow-emerald-900/30 hover:shadow-emerald-500/40 transition-all duration-300 group">
                        <Ticket class="w-4.5 h-4.5 group-hover:rotate-12 transition-transform" />
                        <span>Pesan Tiket</span>
                    </RouterLink>
                </div>
            </div>
        </div>

        <!-- Share Toast Notification -->
        <Transition
            enter-active-class="transform transition duration-300 ease-out"
            enter-from-class="translate-y-4 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transform transition duration-200 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-4 opacity-0"
        >
            <div 
                v-if="shareToast" 
                class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 flex items-center gap-3 px-5 py-3 rounded-2xl bg-slate-900/95 backdrop-blur-xl border border-white/20 shadow-2xl shadow-emerald-900/30"
            >
                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 flex items-center justify-center">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <span class="text-white font-semibold text-sm">{{ shareToastMessage }}</span>
            </div>
        </Transition>

        <!-- Share Dialog Modal -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div 
                    v-if="shareDialogOpen" 
                    class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
                    @click="handleDialogBackdropClick"
                >
                    <Transition
                        enter-active-class="transition duration-300 ease-out"
                        enter-from-class="opacity-0 scale-95 translate-y-4"
                        enter-to-class="opacity-100 scale-100 translate-y-0"
                        leave-active-class="transition duration-200 ease-in"
                        leave-from-class="opacity-100 scale-100 translate-y-0"
                        leave-to-class="opacity-0 scale-95 translate-y-4"
                    >
                        <div 
                            v-if="shareDialogOpen" 
                            class="relative w-full max-w-md bg-gradient-to-br from-slate-900/95 via-slate-800/95 to-slate-900/95 backdrop-blur-2xl rounded-3xl border border-white/10 shadow-2xl shadow-black/50 overflow-hidden"
                            @click.stop
                        >
                            <!-- Header -->
                            <div class="relative px-6 pt-6 pb-4">
                                <div class="absolute inset-0 bg-gradient-to-b from-white/5 to-transparent pointer-events-none"></div>
                                <div class="relative flex items-center justify-between">
                                    <div>
                                        <h3 class="text-xl font-bold text-white">Bagikan Destinasi</h3>
                                        <p class="text-sm text-white/60 mt-0.5">{{ destination.name }}</p>
                                    </div>
                                    <button 
                                        @click="closeShareDialog" 
                                        class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-white/70 hover:text-white transition-all duration-200"
                                    >
                                        <X class="w-5 h-5" />
                                    </button>
                                </div>
                            </div>

                            <!-- Social Media Grid -->
                            <div class="px-6 pb-4">
                                <div class="grid grid-cols-4 gap-3">
                                    <button 
                                        v-for="platform in socialPlatforms" 
                                        :key="platform.name"
                                        @click="handleSharePlatform(platform)"
                                        :class="[
                                            'group flex flex-col items-center justify-center gap-2 p-3 rounded-2xl border border-white/10 transition-all duration-300',
                                            platform.hoverColor,
                                            'hover:border-white/20 hover:scale-105'
                                        ]"
                                    >
                                        <!-- Social Icons -->
                                        <div :class="['w-11 h-11 rounded-xl bg-gradient-to-br flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow', platform.color]">
                                            <!-- WhatsApp -->
                                            <svg v-if="platform.icon === 'whatsapp'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                            </svg>
                                            <!-- Facebook -->
                                            <svg v-else-if="platform.icon === 'facebook'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                            </svg>
                                            <!-- Twitter/X -->
                                            <svg v-else-if="platform.icon === 'twitter'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                                            </svg>
                                            <!-- Instagram -->
                                            <svg v-else-if="platform.icon === 'instagram'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                                            </svg>
                                            <!-- TikTok -->
                                            <svg v-else-if="platform.icon === 'tiktok'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/>
                                            </svg>
                                            <!-- Telegram -->
                                            <svg v-else-if="platform.icon === 'telegram'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
                                            </svg>
                                            <!-- LinkedIn -->
                                            <svg v-else-if="platform.icon === 'linkedin'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
                                            </svg>
                                            <!-- Pinterest -->
                                            <svg v-else-if="platform.icon === 'pinterest'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.401.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.354-.629-2.758-1.379l-.749 2.848c-.269 1.045-1.004 2.352-1.498 3.146 1.123.345 2.306.535 3.55.535 6.607 0 11.985-5.365 11.985-11.987C23.97 5.39 18.592.026 11.985.026L12.017 0z"/>
                                            </svg>
                                            <!-- Line -->
                                            <svg v-else-if="platform.icon === 'line'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/>
                                            </svg>
                                            <!-- Reddit -->
                                            <svg v-else-if="platform.icon === 'reddit'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0zm5.01 4.744c.688 0 1.25.561 1.25 1.249a1.25 1.25 0 0 1-2.498.056l-2.597-.547-.8 3.747c1.824.07 3.48.632 4.674 1.488.308-.309.73-.491 1.207-.491.968 0 1.754.786 1.754 1.754 0 .716-.435 1.333-1.01 1.614a3.111 3.111 0 0 1 .042.52c0 2.694-3.13 4.87-7.004 4.87-3.874 0-7.004-2.176-7.004-4.87 0-.183.015-.366.043-.534A1.748 1.748 0 0 1 4.028 12c0-.968.786-1.754 1.754-1.754.463 0 .898.196 1.207.49 1.207-.883 2.878-1.43 4.744-1.487l.885-4.182a.342.342 0 0 1 .14-.197.35.35 0 0 1 .238-.042l2.906.617a1.214 1.214 0 0 1 1.108-.701zM9.25 12C8.561 12 8 12.562 8 13.25c0 .687.561 1.248 1.25 1.248.687 0 1.248-.561 1.248-1.249 0-.688-.561-1.249-1.249-1.249zm5.5 0c-.687 0-1.248.561-1.248 1.25 0 .687.561 1.248 1.249 1.248.688 0 1.249-.561 1.249-1.249 0-.687-.562-1.249-1.25-1.249zm-5.466 3.99a.327.327 0 0 0-.231.094.33.33 0 0 0 0 .463c.842.842 2.484.913 2.961.913.477 0 2.105-.056 2.961-.913a.361.361 0 0 0 .029-.463.33.33 0 0 0-.464 0c-.547.533-1.684.73-2.512.73-.828 0-1.979-.196-2.512-.73a.326.326 0 0 0-.232-.095z"/>
                                            </svg>
                                            <!-- Tumblr -->
                                            <svg v-else-if="platform.icon === 'tumblr'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M14.563 24c-5.093 0-7.031-3.756-7.031-6.411V9.747H5.116V6.648c3.63-1.313 4.512-4.596 4.71-6.469C9.84.05 9.941 0 9.999 0h3.517v6.114h4.801v3.633h-4.82v7.47c.016 1.001.375 2.371 2.207 2.371h.09c.631-.02 1.486-.205 1.936-.419l1.156 3.425c-.436.636-2.4 1.374-4.156 1.404h-.168l.001.002z"/>
                                            </svg>
                                            <!-- Email -->
                                            <svg v-else-if="platform.icon === 'email'" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="2" y="4" width="20" height="16" rx="2"/>
                                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                                            </svg>
                                        </div>
                                        <span class="text-[10px] font-medium text-white/70 text-center leading-tight">{{ platform.name }}</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Copy Link Section -->
                            <div class="px-6 pb-6">
                                <div class="flex items-center gap-3 p-3 rounded-2xl bg-white/5 border border-white/10">
                                    <div class="flex-1 flex items-center gap-2 min-w-0">
                                        <Link class="w-4 h-4 text-white/50 flex-shrink-0" />
                                        <span class="text-sm text-white/70 truncate">{{ destination.name }}</span>
                                    </div>
                                    <button 
                                        @click="copyLinkDirect" 
                                        class="flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-white font-semibold text-xs shadow-lg shadow-emerald-500/30 transition-all duration-200 hover:scale-105"
                                    >
                                        <Copy class="w-3.5 h-3.5" />
                                        <span>Salin</span>
                                    </button>
                                </div>

                                <!-- Native Share Button for Mobile -->
                                <button 
                                    v-if="hasNativeShare"
                                    @click="useNativeShare" 
                                    class="mt-3 w-full flex items-center justify-center gap-2 px-4 py-3 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/10 text-white font-semibold text-sm transition-all duration-200"
                                >
                                    <Share2 class="w-4 h-4" />
                                    <span>Gunakan Share Bawaan Perangkat</span>
                                </button>
                            </div>
                        </div>
                    </Transition>
                </div>
            </Transition>
        </Teleport>
    </section>
</template>

<style scoped>
@keyframes pulse-slow {
    0%, 100% { opacity: 0.3; transform: scale(1); }
    50% { opacity: 0.6; transform: scale(1.1); }
}
.animate-pulse-slow { animation: pulse-slow 4s ease-in-out infinite; }

@keyframes float {
    0%, 100% { transform: translateY(0) rotate(12deg); }
    50% { transform: translateY(-15px) rotate(12deg); }
}
.animate-float { animation: float 6s ease-in-out infinite; }
</style>
