<script setup>
/**
 * Create.vue - Premium Testimonial Create Page
 * Enhanced Design: Better form layout, premium styling, improved UX
 */
import { ref, onMounted, onBeforeUnmount, computed } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { ArrowLeft, Star, Send, AlertTriangle, MapPin, Info, PenLine, Loader2, Sparkles, CheckCircle } from '@/components/Icons';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';

gsap.registerPlugin(ScrollTrigger);

const router = useRouter();
const heroRef = ref(null);
const backgroundRef = ref(null);
const contentRef = ref(null);
const formRef = ref(null);
let ctx;

// API data
const hasBooking = ref(false);
const destinations = ref([]);
const loading = ref(true);
const error = ref(null);

// CSRF helper
const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

const rating = ref(5);
const hoveredRating = ref(0);
const form = ref({
    destination_id: '',
    rating: 5,
    message: '',
    is_anonymous: false,
    processing: false,
    errors: {},
});

const ratingLabels = ['', 'Sangat Buruk', 'Buruk', 'Cukup', 'Baik', 'Sangat Baik'];

// Computed options for PremiumDropdown
const destinationOptions = computed(() => {
    return [
        { value: '', label: 'Pilih destinasi...' },
        ...destinations.value.map(d => ({ value: d.id, label: d.name }))
    ];
});

const setRating = (value) => {
    rating.value = value;
    form.value.rating = value;
};

// Fetch create page data from API
const fetchCreateData = async () => {
    loading.value = true;
    error.value = null;
    
    try {
        const response = await fetch('/api/testimonials/create', {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'include',
        });
        
        if (response.status === 401) {
            router.push('/login');
            return;
        }
        
        if (!response.ok) {
            throw new Error('Gagal memuat data');
        }
        
        const data = await response.json();
        hasBooking.value = data.hasBooking;
        destinations.value = data.destinations || [];
    } catch (err) {
        console.error('Error fetching create data:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

const submit = async () => {
    form.value.processing = true;
    form.value.errors = {};
    
    try {
        const response = await fetch('/testimonials', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                destination_id: form.value.destination_id,
                rating: form.value.rating,
                message: form.value.message,
                is_anonymous: form.value.is_anonymous,
            }),
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            if (data.errors) {
                form.value.errors = data.errors;
            } else {
                form.value.errors = { message: data.message || 'Terjadi kesalahan' };
            }
        } else {
            router.push('/testimonials');
        }
    } catch (e) {
        form.value.errors = { message: 'Terjadi kesalahan jaringan' };
    } finally {
        form.value.processing = false;
    }
};

onMounted(() => {
    fetchCreateData();

    ctx = gsap.context(() => {
        gsap.fromTo('.hero-item', 
            { opacity: 0, y: 20 }, 
            { opacity: 1, y: 0, duration: 0.5, stagger: 0.1, ease: 'power3.out', delay: 0.3 }
        );

        gsap.to('.float-shape', {
            y: -15,
            duration: 3,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1,
            stagger: { each: 0.5, from: 'random' }
        });

        if (heroRef.value && backgroundRef.value) {
            gsap.to(backgroundRef.value, {
                yPercent: 30,
                ease: 'none',
                scrollTrigger: {
                    trigger: heroRef.value,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: true
                }
            });
        }
    }, heroRef.value);
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-gray-50 via-white to-gray-50">
        <!-- Hero Section -->
        <section ref="heroRef" class="relative pt-20 sm:pt-24 md:pt-28 pb-16 sm:pb-20 md:pb-24 overflow-hidden">
            <!-- Premium Gradient Background -->
            <div ref="backgroundRef" class="absolute inset-0">
                <div class="absolute inset-0 bg-gradient-to-br from-slate-950 via-emerald-950 to-slate-900"></div>
                
                <!-- Animated Mesh Gradient -->
                <div class="absolute inset-0 opacity-60">
                    <div class="absolute top-0 left-0 w-full h-full bg-[radial-gradient(ellipse_at_20%_30%,rgba(16,185,129,0.15),transparent_50%)]"></div>
                    <div class="absolute top-0 right-0 w-full h-full bg-[radial-gradient(ellipse_at_80%_60%,rgba(6,182,212,0.12),transparent_50%)]"></div>
                    <div class="absolute bottom-0 left-1/2 w-full h-full bg-[radial-gradient(ellipse_at_50%_100%,rgba(59,130,246,0.08),transparent_50%)]"></div>
                </div>

                <!-- Floating Geometric Shapes -->
                <div class="absolute inset-0 overflow-hidden pointer-events-none">
                    <div class="float-shape absolute top-[15%] left-[8%] w-16 h-16 sm:w-20 sm:h-20 border border-white/[0.06] rounded-2xl rotate-12"></div>
                    <div class="float-shape absolute top-[25%] right-[12%] w-12 h-12 sm:w-14 sm:h-14 border border-emerald-500/10 rounded-full"></div>
                    <div class="float-shape absolute top-[55%] left-[15%] w-10 h-10 bg-gradient-to-br from-cyan-500/5 to-teal-500/5 rounded-lg rotate-45"></div>
                    <div class="float-shape absolute bottom-[25%] right-[8%] w-14 h-14 sm:w-16 sm:h-16 border border-cyan-500/[0.08] rounded-xl -rotate-12"></div>
                </div>

                <!-- Subtle Grid Pattern -->
                <div class="absolute inset-0 opacity-[0.02]" style="background-image: linear-gradient(rgba(255,255,255,0.1) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.1) 1px, transparent 1px); background-size: 50px 50px;"></div>
                
                <!-- Wave SVG -->
                <svg class="absolute -bottom-1 left-0 right-0 w-full h-32 sm:h-40" viewBox="0 0 1440 200" fill="none" preserveAspectRatio="none">
                    <path d="M0,120L60,110C120,100,240,80,360,85C480,90,600,120,720,130C840,140,960,130,1080,115C1200,100,1320,80,1380,70L1440,60L1440,200L0,200Z" fill="rgba(255,255,255,0.02)"/>
                    <path d="M0,140L48,135C96,130,192,120,288,115C384,110,480,110,576,120C672,130,768,150,864,155C960,160,1056,150,1152,135C1248,120,1344,100,1392,90L1440,80L1440,200L0,200Z" fill="rgba(16,185,129,0.03)"/>
                    <path d="M0,160L60,155C120,150,240,140,360,145C480,150,600,170,720,175C840,180,960,170,1080,160C1200,150,1320,140,1380,135L1440,130L1440,200L0,200Z" fill="#f9fafb"/>
                </svg>
            </div>
            
            <div ref="contentRef" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <!-- Back Link - Left aligned -->
                <RouterLink 
                    to="/testimonials" 
                    class="hero-item inline-flex items-center gap-2 text-white/70 hover:text-white text-xs sm:text-sm mb-6 sm:mb-8 transition-colors group"
                >
                    <ArrowLeft class="w-3.5 h-3.5 sm:w-4 sm:h-4 group-hover:-translate-x-1 transition-transform" />
                    Kembali ke Testimoni
                </RouterLink>

                <div class="max-w-2xl mx-auto text-center">
                    <!-- Badge -->
                    <div class="hero-item flex justify-center mb-4">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white/90">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                            </span>
                            <span class="text-[10px] font-semibold tracking-wide">Tulis Ulasan</span>
                            <PenLine class="w-3 h-3 text-emerald-400" />
                        </div>
                    </div>

                    <!-- Title -->
                    <h1 class="hero-item text-xl sm:text-2xl md:text-3xl lg:text-4xl font-black text-white leading-tight mb-2">
                        Bagikan
                    </h1>
                    <h1 class="hero-item text-xl sm:text-2xl md:text-3xl lg:text-4xl font-black bg-gradient-to-r from-emerald-300 via-teal-200 to-cyan-300 bg-clip-text text-transparent mb-4">
                        Pengalaman Anda
                    </h1>

                    <!-- Description -->
                    <p class="hero-item text-xs sm:text-sm text-white/60 max-w-lg mx-auto leading-relaxed">
                        Bagikan pengalaman wisata Anda di Taman Nasional Lore Lindu dan bantu pengunjung lain merencanakan perjalanan mereka
                    </p>
                </div>
            </div>
        </section>

        <!-- Form Section -->
        <section class="py-10 sm:py-14 md:py-16 relative z-20">
            <div class="max-w-2xl mx-auto px-4 sm:px-6">
                <!-- Loading State -->
                <div v-if="loading" class="bg-white rounded-2xl sm:rounded-3xl shadow-xl shadow-gray-200/50 border border-gray-100 p-8 sm:p-10 text-center">
                    <div class="w-16 h-16 mx-auto bg-gradient-to-br from-emerald-100 to-teal-100 rounded-2xl flex items-center justify-center mb-4">
                        <Loader2 class="w-8 h-8 text-emerald-500 animate-spin" />
                    </div>
                    <p class="text-gray-500 text-sm">Memuat data...</p>
                </div>

                <!-- Error State -->
                <div v-else-if="error" class="bg-white rounded-2xl sm:rounded-3xl shadow-xl shadow-gray-200/50 border border-gray-100 p-8 sm:p-10 text-center">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 mx-auto mb-6 bg-red-100 rounded-2xl flex items-center justify-center">
                        <AlertTriangle class="w-8 h-8 sm:w-10 sm:h-10 text-red-600" />
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-gray-900 mb-2">Terjadi Kesalahan</h2>
                    <p class="text-sm text-gray-600 mb-6">{{ error }}</p>
                    <button 
                        @click="fetchCreateData"
                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-emerald-500 to-teal-600 text-white font-semibold text-sm rounded-xl hover:from-emerald-600 hover:to-teal-700 transition-all shadow-lg"
                    >
                        Coba Lagi
                    </button>
                </div>

                <!-- No Booking Warning -->
                <div v-else-if="!hasBooking" class="bg-white rounded-2xl sm:rounded-3xl shadow-xl shadow-gray-200/50 border border-gray-100 p-6 sm:p-10 text-center">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 mx-auto mb-6 bg-gradient-to-br from-amber-100 to-orange-100 rounded-2xl flex items-center justify-center shadow-lg">
                        <AlertTriangle class="w-8 h-8 sm:w-10 sm:h-10 text-amber-600" />
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-gray-900 mb-2">Belum Ada Riwayat Kunjungan</h2>
                    <p class="text-sm text-gray-600 mb-6 max-w-sm mx-auto">Anda perlu memiliki minimal satu pemesanan tiket yang sudah selesai untuk dapat memberikan ulasan.</p>
                    <RouterLink 
                        to="/destinations" 
                        class="inline-flex items-center gap-2 px-5 sm:px-6 py-2.5 sm:py-3 bg-gradient-to-r from-emerald-500 to-teal-600 text-white font-semibold text-sm rounded-xl hover:from-emerald-600 hover:to-teal-700 transition-all shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/40 hover:-translate-y-1"
                    >
                        <MapPin class="w-4 h-4 sm:w-5 sm:h-5" />
                        Booking Tiket Sekarang
                    </RouterLink>
                </div>

                <!-- Feedback Form -->
                <div v-else ref="formRef" class="bg-white rounded-2xl sm:rounded-3xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden">
                    <!-- Form Header -->
                    <div class="bg-gradient-to-r from-emerald-500 to-teal-600 px-6 sm:px-8 py-4 sm:py-5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center">
                                <Sparkles class="w-5 h-5 text-white" />
                            </div>
                            <div>
                                <h2 class="text-white font-bold text-sm sm:text-base">Formulir Ulasan</h2>
                                <p class="text-white/70 text-xs">Ceritakan pengalaman Anda</p>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="submit" class="p-6 sm:p-8 space-y-6">
                        <!-- Destination (Optional) -->
                        <div>
                            <label class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-gray-800 mb-2.5">
                                <MapPin class="w-4 h-4 text-emerald-500" />
                                Destinasi yang Dikunjungi
                                <span class="text-gray-400 font-normal">(Opsional)</span>
                            </label>
                            <PremiumDropdown
                                v-model="form.destination_id"
                                :options="destinationOptions"
                                placeholder="Pilih destinasi..."
                                :searchable="destinations.length > 5"
                                min-width="100%"
                            />
                        </div>

                        <!-- Rating -->
                        <div>
                            <label class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-gray-800 mb-2.5">
                                <Star class="w-4 h-4 text-amber-500" />
                                Rating Pengalaman Anda
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="bg-gradient-to-br from-gray-50 to-gray-100/50 rounded-2xl p-4 sm:p-5">
                                <div class="flex items-center justify-center gap-2 sm:gap-3">
                                    <div class="flex items-center gap-1.5 sm:gap-2">
                                        <button 
                                            v-for="i in 5" 
                                            :key="i" 
                                            type="button" 
                                            @click="setRating(i)"
                                            @mouseenter="hoveredRating = i"
                                            @mouseleave="hoveredRating = 0"
                                            :class="[
                                                'w-10 h-10 sm:w-12 sm:h-12 rounded-xl transition-all duration-300 flex items-center justify-center',
                                                (hoveredRating ? i <= hoveredRating : i <= rating)
                                                    ? 'bg-gradient-to-br from-amber-400 to-amber-500 text-white shadow-lg shadow-amber-500/40 scale-110' 
                                                    : 'bg-white text-gray-300 hover:bg-amber-50 hover:text-amber-400 border border-gray-200'
                                            ]"
                                        >
                                            <Star class="w-5 h-5 sm:w-6 sm:h-6" :fill="(hoveredRating ? i <= hoveredRating : i <= rating) ? 'currentColor' : 'none'" />
                                        </button>
                                    </div>
                                    <!-- Emoji Rating Badge -->
                                    <div class="flex items-center gap-1.5 px-3 py-2 bg-amber-50 rounded-xl border border-amber-100">
                                        <Star class="w-5 h-5 text-amber-500" fill="currentColor" />
                                        <span class="text-sm font-bold text-amber-600">{{ hoveredRating || rating }}/5</span>
                                    </div>
                                </div>
                                <p class="text-center text-xs sm:text-sm font-medium mt-3" :class="rating >= 4 ? 'text-emerald-600' : rating >= 3 ? 'text-amber-600' : 'text-red-500'">
                                    {{ ratingLabels[hoveredRating || rating] }}
                                </p>
                            </div>
                            <p v-if="form.errors.rating" class="text-red-500 text-xs mt-2">{{ form.errors.rating }}</p>
                        </div>

                        <!-- Message -->
                        <div>
                            <label class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-gray-800 mb-2.5">
                                <PenLine class="w-4 h-4 text-emerald-500" />
                                Ceritakan Pengalaman Anda
                                <span class="text-red-500">*</span>
                            </label>
                            <textarea 
                                v-model="form.message" 
                                rows="5" 
                                required
                                placeholder="Bagikan pengalaman wisata Anda di TNLL... Apa yang paling berkesan? Tips untuk pengunjung lain?"
                                :class="[
                                    'w-full px-4 py-3 rounded-xl border-2 transition-all resize-none text-sm leading-relaxed',
                                    form.errors.message 
                                        ? 'border-red-300 bg-red-50 focus:border-red-500' 
                                        : 'border-gray-100 bg-gray-50 focus:border-emerald-500 focus:bg-white focus:ring-0'
                                ]"
                            ></textarea>
                            <div class="flex items-center justify-between mt-2">
                                <p class="text-[10px] sm:text-xs text-gray-400">Minimal 20 karakter, maksimal 1000 karakter</p>
                                <p class="text-[10px] sm:text-xs" :class="form.message.length < 20 ? 'text-gray-400' : form.message.length > 1000 ? 'text-red-500' : 'text-emerald-500'">
                                    {{ form.message.length }}/1000
                                </p>
                            </div>
                            <p v-if="form.errors.message" class="text-red-500 text-xs mt-1">{{ form.errors.message }}</p>
                        </div>

                        <!-- Anonymous Toggle -->
                        <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-xl border border-gray-100">
                            <div class="relative">
                                <input 
                                    type="checkbox" 
                                    v-model="form.is_anonymous" 
                                    id="is_anonymous"
                                    class="sr-only peer"
                                >
                                <label 
                                    for="is_anonymous" 
                                    class="flex w-10 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500 cursor-pointer"
                                ></label>
                            </div>
                            <div>
                                <label for="is_anonymous" class="text-sm font-medium text-gray-800 cursor-pointer">
                                    Tampilkan sebagai Anonim
                                </label>
                                <p class="text-xs text-gray-500 mt-0.5">Nama Anda tidak akan ditampilkan ke publik</p>
                            </div>
                        </div>

                        <!-- Info Box -->
                        <div class="flex items-start gap-3 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl border border-blue-100">
                            <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <Info class="w-4 h-4 text-blue-600" />
                            </div>
                            <div>
                                <p class="text-xs sm:text-sm text-blue-800 font-medium">Moderasi Ulasan</p>
                                <p class="text-xs text-blue-600 mt-0.5 leading-relaxed">
                                    Ulasan Anda akan diverifikasi oleh admin sebelum ditampilkan ke publik. Proses moderasi biasanya memakan waktu 1-2 hari kerja.
                                </p>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button 
                            type="submit" 
                            :disabled="form.processing || form.message.length < 20"
                            class="w-full flex items-center justify-center gap-2 px-6 py-4 bg-gradient-to-r from-emerald-500 to-teal-600 text-white font-bold text-sm rounded-xl hover:from-emerald-600 hover:to-teal-700 transition-all shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/40 hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0 disabled:hover:shadow-emerald-500/25"
                        >
                            <template v-if="form.processing">
                                <Loader2 class="w-5 h-5 animate-spin" />
                                Mengirim...
                            </template>
                            <template v-else>
                                <Send class="w-5 h-5" />
                                Kirim Ulasan
                            </template>
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</template>
