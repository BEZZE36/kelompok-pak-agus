<script setup>
/**
 * Contact.vue - Premium Contact Page
 * Redesigned with modern UI, animations, and responsive design
 * Following Destinations hero design pattern
 */
import { ref, onMounted, onBeforeUnmount, computed, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { ScrollToPlugin } from 'gsap/ScrollToPlugin';
import { 
    MapPin, Phone, Mail, Clock, Send, User, MessageSquare, 
    CheckCircle, AlertCircle, ChevronDown, Headphones, Globe,
    ArrowRight, Loader2, ExternalLink, Building
} from '@/components/Icons';

gsap.registerPlugin(ScrollTrigger, ScrollToPlugin);

// Refs for animations
const heroRef = ref(null);
const backgroundRef = ref(null);
const contentRef = ref(null);
let ctx;

// Data from API
const contactInfo = ref({});
const mapEmbed = ref('');
const loading = ref(true);

// Fetch contact data from API
const fetchContactData = async () => {
    try {
        const response = await fetch('/api/contact', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (response.ok) {
            const data = await response.json();
            contactInfo.value = data.contactInfo || {};
            mapEmbed.value = data.mapEmbed || '';
        }
    } catch (err) {
        console.error('Error fetching contact data:', err);
    } finally {
        loading.value = false;
    }
};

// CSRF helper
const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

// Form state
const form = ref({
    name: '', email: '', phone: '', subject: '', message: '',
    processing: false,
    errors: {},
});

const successMessage = ref('');
const subjects = ['Informasi Umum', 'Pemesanan Tiket', 'Kerjasama', 'Keluhan', 'Lainnya'];

// Custom dropdown state
const subjectDropdownOpen = ref(false);
const selectSubject = (subject) => {
    form.value.subject = subject;
    subjectDropdownOpen.value = false;
};
const toggleSubjectDropdown = () => {
    subjectDropdownOpen.value = !subjectDropdownOpen.value;
};
const closeDropdown = () => {
    subjectDropdownOpen.value = false;
};

// Format phone number to +62 XXX XXXX XXXX
const formatPhoneNumber = (value) => {
    if (!value) return '';
    // Remove all non-digits
    let digits = value.replace(/[^\d]/g, '');
    
    // Remove leading 0 or 62
    if (digits.startsWith('0')) digits = digits.substring(1);
    else if (digits.startsWith('62')) digits = digits.substring(2);
    
    // Limit to 12 digits (Indonesian mobile)
    digits = digits.substring(0, 12);
    
    // Format: XXX XXXX XXXX
    let formatted = '+62';
    if (digits.length > 0) formatted += ' ' + digits.substring(0, 3);
    if (digits.length > 3) formatted += ' ' + digits.substring(3, 7);
    if (digits.length > 7) formatted += ' ' + digits.substring(7);
    
    return formatted.trim();
};

// Watch phone input for auto-formatting
watch(() => form.value.phone, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        const formatted = formatPhoneNumber(newVal);
        if (formatted !== newVal) {
            form.value.phone = formatted;
        }
    }
});

const submit = async () => {
    form.value.processing = true;
    form.value.errors = {};
    successMessage.value = '';
    
    try {
        const response = await fetch('/contact', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                name: form.value.name,
                email: form.value.email,
                phone: form.value.phone,
                subject: form.value.subject,
                message: form.value.message,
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
            successMessage.value = data.message || 'Pesan berhasil dikirim!';
            form.value.name = '';
            form.value.email = '';
            form.value.phone = '';
            form.value.subject = '';
            form.value.message = '';
        }
    } catch (e) {
        form.value.errors = { message: 'Terjadi kesalahan jaringan' };
    } finally {
        form.value.processing = false;
    }
};

// WhatsApp
const getWhatsAppLink = () => {
    const phone = contactInfo.value?.whatsapp?.replace(/[^\d]/g, '')?.replace(/^0/, '62') || '';
    return phone ? `https://wa.me/${phone}` : null;
};

// Scroll to form
const scrollToForm = () => {
    gsap.to(window, { duration: 1, scrollTo: { y: '#contact-form', offsetY: 80 }, ease: 'power3.inOut' });
};

onMounted(() => {
    fetchContactData();
    
    ctx = gsap.context(() => {
        const tl = gsap.timeline({ delay: 0.3 });
        
        tl.fromTo('.hero-item', 
            { opacity: 0, y: 20 }, 
            { opacity: 1, y: 0, duration: 0.5, stagger: 0.1, ease: 'power3.out' }
        );

        // Floating shapes
        gsap.to('.float-shape', {
            y: -15,
            duration: 3,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1,
            stagger: { each: 0.5, from: 'random' }
        });

        // Parallax wave
        gsap.to('.wave-layer', {
            yPercent: 20,
            ease: 'none',
            scrollTrigger: { trigger: heroRef.value, start: 'top top', end: 'bottom top', scrub: 1.5 }
        });

        // Parallax background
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

        // Parallax content
        gsap.to(contentRef.value, {
            yPercent: -20,
            opacity: 0,
            ease: 'none',
            scrollTrigger: {
                trigger: heroRef.value,
                start: 'top top',
                end: 'bottom top',
                scrub: true
            }
        });

        // Form section animations
        gsap.fromTo('.form-card',
            { opacity: 0, y: 40 },
            { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out',
              scrollTrigger: { trigger: '#contact-form', start: 'top 80%' }
            }
        );

        gsap.fromTo('.info-card',
            { opacity: 0, x: 30 },
            { opacity: 1, x: 0, duration: 0.5, stagger: 0.1, ease: 'power3.out',
              scrollTrigger: { trigger: '.info-cards', start: 'top 85%' }
            }
        );

        gsap.fromTo('.map-section',
            { opacity: 0, scale: 0.95 },
            { opacity: 1, scale: 1, duration: 0.6, ease: 'power3.out',
              scrollTrigger: { trigger: '.map-section', start: 'top 85%' }
            }
        );
    }, heroRef.value);
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Premium Hero Section -->
        <section ref="heroRef" class="relative min-h-[70vh] flex items-center justify-center overflow-hidden pt-16 pb-12">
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
                    <div class="float-shape absolute top-[25%] right-[12%] w-10 h-10 sm:w-14 sm:h-14 border border-emerald-500/10 rounded-full"></div>
                    <div class="float-shape absolute top-[55%] left-[15%] w-8 h-8 sm:w-10 sm:h-10 bg-gradient-to-br from-cyan-500/5 to-teal-500/5 rounded-lg rotate-45"></div>
                    <div class="float-shape absolute bottom-[25%] right-[8%] w-12 h-12 sm:w-16 sm:h-16 border border-cyan-500/[0.08] rounded-xl -rotate-12"></div>
                </div>

                <!-- Subtle Grid Pattern -->
                <div class="absolute inset-0 opacity-[0.02]" style="background-image: linear-gradient(rgba(255,255,255,0.1) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.1) 1px, transparent 1px); background-size: 50px 50px;"></div>

                <!-- Premium Wave SVG -->
                <svg class="wave-layer absolute -bottom-1 left-0 right-0 w-full h-32 sm:h-44" viewBox="0 0 1440 200" fill="none" preserveAspectRatio="none">
                    <path d="M0,120L60,110C120,100,240,80,360,85C480,90,600,120,720,130C840,140,960,130,1080,115C1200,100,1320,80,1380,70L1440,60L1440,200L0,200Z" fill="rgba(255,255,255,0.02)"/>
                    <path d="M0,140L48,135C96,130,192,120,288,115C384,110,480,110,576,120C672,130,768,150,864,155C960,160,1056,150,1152,135C1248,120,1344,100,1392,90L1440,80L1440,200L0,200Z" fill="rgba(16,185,129,0.03)"/>
                    <path d="M0,160L60,155C120,150,240,140,360,145C480,150,600,170,720,175C840,180,960,170,1080,160C1200,150,1320,140,1380,135L1440,130L1440,200L0,200Z" fill="#f9fafb"/>
                </svg>
            </div>

            <!-- Content -->
            <div ref="contentRef" class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-3xl mx-auto">
                    <!-- Badge -->
                    <div class="hero-item inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white/90 mb-4 hover:bg-white/15 hover:border-white/30 hover:scale-105 transition-all duration-300">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span class="text-[10px] font-semibold tracking-wide">Tim Kami Online — Respon dalam 24 Jam</span>
                        <Headphones class="w-3 h-3 text-emerald-400" />
                    </div>

                    <!-- Title -->
                    <h1 class="hero-item text-xl sm:text-2xl md:text-3xl lg:text-4xl font-black text-white leading-tight mb-2">
                        Hubungi
                    </h1>
                    <h1 class="hero-item text-xl sm:text-2xl md:text-3xl lg:text-4xl font-black bg-gradient-to-r from-emerald-300 via-teal-200 to-cyan-300 bg-clip-text text-transparent mb-4">
                        Kami
                    </h1>

                    <!-- Description -->
                    <p class="hero-item text-xs sm:text-sm text-white/60 max-w-xl mx-auto mb-6 leading-relaxed px-4">
                        Kami siap membantu setiap pertanyaan Anda tentang <span class="text-emerald-400 font-medium">Taman Nasional Lore Lindu</span>
                    </p>

                    <!-- Quick Action Buttons -->
                    <div class="hero-item flex flex-wrap justify-center gap-2 sm:gap-3 mb-8">
                        <a 
                            v-if="getWhatsAppLink()" 
                            :href="getWhatsAppLink()" 
                            target="_blank"
                            class="group inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#20BD5A] text-white font-semibold text-xs sm:text-sm transition-all hover:shadow-lg hover:shadow-emerald-500/30 hover:-translate-y-0.5"
                        >
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            <span>WhatsApp</span>
                        </a>
                        <button 
                            @click="scrollToForm"
                            class="group inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 backdrop-blur-md border border-white/20 text-white font-semibold text-xs sm:text-sm transition-all hover:bg-white/15 hover:border-white/30 hover:-translate-y-0.5"
                        >
                            <Mail class="w-4 h-4" />
                            <span>Kirim Pesan</span>
                        </button>
                    </div>

                    <!-- Scroll Hint -->
                    <button @click="scrollToForm" class="hero-item flex flex-col items-center gap-1.5 group cursor-pointer mx-auto">
                        <span class="text-[9px] text-white/30 uppercase tracking-[0.15em] font-medium group-hover:text-white/50 transition-colors">Scroll</span>
                        <div class="relative w-5 h-8 rounded-full border border-white/20 group-hover:border-white/40 flex justify-center pt-1.5 transition-colors">
                            <div class="w-1 h-2 bg-white/40 group-hover:bg-white/60 rounded-full animate-scroll-pulse transition-colors"></div>
                        </div>
                    </button>
                </div>
            </div>
        </section>

        <!-- Form Section -->
        <section id="contact-form" class="relative py-12 sm:py-16 lg:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Section Header -->
                <div class="text-center mb-8 sm:mb-12">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 mb-4 text-[10px] font-semibold uppercase tracking-[0.15em] text-emerald-700 bg-emerald-50 rounded-full border border-emerald-100">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Kontak
                    </div>
                    <h2 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-gray-900 tracking-tight">Pilih Cara Menghubungi Kami</h2>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 lg:gap-8">
                    <!-- Contact Form Card -->
                    <div class="lg:col-span-3 form-card">
                        <div class="bg-white rounded-2xl shadow-xl shadow-gray-200/50 p-5 sm:p-6 lg:p-8 border border-gray-100">
                            <!-- Success Message -->
                            <div v-if="successMessage" class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center flex-shrink-0">
                                    <CheckCircle class="w-4 h-4 text-white" />
                                </div>
                                <span class="text-emerald-700 font-medium text-sm">{{ successMessage }}</span>
                            </div>

                            <form @submit.prevent="submit" class="space-y-4 sm:space-y-5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                                    <!-- Name -->
                                    <div>
                                        <label class="flex items-center gap-2 text-xs font-semibold text-gray-700 mb-2">
                                            <User class="w-3.5 h-3.5 text-emerald-500" /> Nama Lengkap
                                        </label>
                                        <input 
                                            v-model="form.name" 
                                            type="text" 
                                            class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white transition-all text-sm" 
                                            placeholder="Masukkan nama Anda"
                                        >
                                        <p v-if="form.errors.name" class="mt-1 text-xs text-red-500">{{ form.errors.name }}</p>
                                    </div>
                                    <!-- Email -->
                                    <div>
                                        <label class="flex items-center gap-2 text-xs font-semibold text-gray-700 mb-2">
                                            <Mail class="w-3.5 h-3.5 text-emerald-500" /> Email
                                        </label>
                                        <input 
                                            v-model="form.email" 
                                            type="email" 
                                            class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white transition-all text-sm" 
                                            placeholder="email@example.com"
                                        >
                                        <p v-if="form.errors.email" class="mt-1 text-xs text-red-500">{{ form.errors.email }}</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                                    <!-- Phone -->
                                    <div>
                                        <label class="flex items-center gap-2 text-xs font-semibold text-gray-700 mb-2">
                                            <Phone class="w-3.5 h-3.5 text-emerald-500" /> No. WhatsApp
                                        </label>
                                        <input 
                                            v-model="form.phone" 
                                            type="tel" 
                                            class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white transition-all text-sm" 
                                            placeholder="+62 812 3456 7890"
                                        >
                                        <p v-if="form.errors.phone" class="mt-1 text-xs text-red-500">{{ form.errors.phone }}</p>
                                    </div>
                                    <!-- Subject - Custom Dropdown -->
                                    <div class="relative">
                                        <label class="flex items-center gap-2 text-xs font-semibold text-gray-700 mb-2">
                                            <MessageSquare class="w-3.5 h-3.5 text-emerald-500" /> Subjek
                                        </label>
                                        <div class="relative">
                                            <button 
                                                type="button"
                                                @click="toggleSubjectDropdown"
                                                class="w-full px-4 py-3 rounded-xl border-2 bg-gray-50/50 text-left flex items-center justify-between transition-all text-sm"
                                                :class="subjectDropdownOpen ? 'border-emerald-500 ring-4 ring-emerald-500/10 bg-white' : 'border-gray-200 hover:border-gray-300'"
                                            >
                                                <span :class="form.subject ? 'text-gray-900' : 'text-gray-400'">{{ form.subject || 'Pilih subjek...' }}</span>
                                                <ChevronDown class="w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': subjectDropdownOpen }" />
                                            </button>
                                            
                                            <!-- Dropdown Menu -->
                                            <Transition
                                                enter-active-class="transition duration-200 ease-out"
                                                enter-from-class="opacity-0 -translate-y-2 scale-95"
                                                enter-to-class="opacity-100 translate-y-0 scale-100"
                                                leave-active-class="transition duration-150 ease-in"
                                                leave-from-class="opacity-100 translate-y-0 scale-100"
                                                leave-to-class="opacity-0 -translate-y-2 scale-95"
                                            >
                                                <div 
                                                    v-if="subjectDropdownOpen" 
                                                    class="absolute z-50 w-full mt-2 py-2 bg-white rounded-xl border border-gray-100 shadow-xl shadow-gray-200/50"
                                                >
                                                    <button
                                                        v-for="s in subjects"
                                                        :key="s"
                                                        type="button"
                                                        @click="selectSubject(s)"
                                                        class="w-full px-4 py-2.5 text-left text-sm transition-all flex items-center gap-3 group"
                                                        :class="form.subject === s ? 'bg-emerald-50 text-emerald-700' : 'text-gray-700 hover:bg-gray-50'"
                                                    >
                                                        <span class="w-2 h-2 rounded-full transition-all" :class="form.subject === s ? 'bg-emerald-500' : 'bg-gray-200 group-hover:bg-gray-300'"></span>
                                                        {{ s }}
                                                    </button>
                                                </div>
                                            </Transition>
                                        </div>
                                        <p v-if="form.errors.subject" class="mt-1 text-xs text-red-500">{{ form.errors.subject }}</p>
                                    </div>
                                </div>

                                <!-- Message -->
                                <div>
                                    <label class="flex items-center gap-2 text-xs font-semibold text-gray-700 mb-2">
                                        <MessageSquare class="w-3.5 h-3.5 text-emerald-500" /> Pesan
                                    </label>
                                    <textarea 
                                        v-model="form.message" 
                                        rows="4" 
                                        class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white transition-all resize-none text-sm" 
                                        placeholder="Tulis pesan Anda..."
                                    ></textarea>
                                    <p v-if="form.errors.message" class="mt-1 text-xs text-red-500">{{ form.errors.message }}</p>
                                </div>

                                <!-- Submit Button -->
                                <button 
                                    type="submit" 
                                    :disabled="form.processing" 
                                    class="w-full inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 text-white font-semibold text-sm shadow-lg shadow-emerald-500/30 hover:shadow-emerald-500/50 hover:-translate-y-0.5 transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                                    <Send v-else class="w-4 h-4" />
                                    {{ form.processing ? 'Mengirim...' : 'Kirim Pesan' }}
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Info Cards -->
                    <div class="lg:col-span-2 info-cards space-y-4">
                        <!-- Address -->
                        <div class="info-card group p-4 sm:p-5 rounded-xl bg-white border border-gray-100 shadow-lg hover:shadow-xl transition-all hover:-translate-y-1">
                            <div class="flex items-start gap-3 sm:gap-4">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform flex-shrink-0">
                                    <MapPin class="w-5 h-5 sm:w-6 sm:h-6 text-white" />
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-900 text-sm mb-1">Alamat</h3>
                                    <p class="text-gray-500 text-xs leading-relaxed">{{ contactInfo?.address || 'Sulawesi Tengah, Indonesia' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Phone -->
                        <div class="info-card group p-4 sm:p-5 rounded-xl bg-white border border-gray-100 shadow-lg hover:shadow-xl transition-all hover:-translate-y-1">
                            <div class="flex items-start gap-3 sm:gap-4">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform flex-shrink-0">
                                    <Phone class="w-5 h-5 sm:w-6 sm:h-6 text-white" />
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-900 text-sm mb-1">Telepon</h3>
                                    <p class="text-gray-500 text-xs">{{ contactInfo?.phone || '(0451) 483942' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="info-card group p-4 sm:p-5 rounded-xl bg-white border border-gray-100 shadow-lg hover:shadow-xl transition-all hover:-translate-y-1">
                            <div class="flex items-start gap-3 sm:gap-4">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-red-500 to-pink-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform flex-shrink-0">
                                    <Mail class="w-5 h-5 sm:w-6 sm:h-6 text-white" />
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-900 text-sm mb-1">Email</h3>
                                    <p class="text-gray-500 text-xs">{{ contactInfo?.email || 'info@tnll.id' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Hours -->
                        <div class="info-card group p-4 sm:p-5 rounded-xl bg-white border border-gray-100 shadow-lg hover:shadow-xl transition-all hover:-translate-y-1">
                            <div class="flex items-start gap-3 sm:gap-4">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform flex-shrink-0">
                                    <Clock class="w-5 h-5 sm:w-6 sm:h-6 text-white" />
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-900 text-sm mb-1">Jam Operasional</h3>
                                    <p class="text-gray-500 text-xs">{{ contactInfo?.hours || 'Senin - Jumat: 08:00 - 17:00' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Map Section -->
        <section v-if="mapEmbed" class="map-section relative py-12 sm:py-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Section Header -->
                <div class="text-center mb-6 sm:mb-8">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 mb-3 text-[10px] font-semibold uppercase tracking-[0.15em] text-blue-700 bg-blue-50 rounded-full border border-blue-100">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                        Lokasi
                    </div>
                    <h2 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-900">Temukan Kami di Peta</h2>
                </div>
                
                <div class="rounded-2xl overflow-hidden shadow-2xl border border-gray-100">
                    <div v-html="mapEmbed" class="w-full h-[300px] sm:h-[400px]"></div>
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
@keyframes scroll-pulse {
    0%, 100% { opacity: 1; transform: translateY(0); }
    50% { opacity: 0.3; transform: translateY(6px); }
}
.animate-scroll-pulse { animation: scroll-pulse 1.5s ease-in-out infinite; }
</style>
