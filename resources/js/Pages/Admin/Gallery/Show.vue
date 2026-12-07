<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { usePageLoading } from '@/composables/usePageLoading';
import { gsap } from 'gsap';
import { 
    Image, ArrowLeft, Edit, Calendar, MapPin, Tag, Eye, 
    Loader2, AlertCircle, CheckCircle, XCircle, Star, Play, Folder 
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();
const { startLoading, finishLoading, queueAnimation } = usePageLoading();

const gallery = ref(null);
const loading = ref(true);
const error = ref(null);
let ctx;

const fetchGallery = async () => {
    loading.value = true;
    error.value = null;
    startLoading();
    try {
        const id = route.params.id;
        const response = await fetch(`/admin/gallery/${id}/show-data`, {
            headers: { 
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Failed to fetch gallery');
        
        const data = await response.json();
        gallery.value = data.gallery;
    } catch (err) {
        console.error('Error fetching gallery:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
        finishLoading();
        queueAnimation(() => animateElements());
    }
};

const animateElements = () => {
    if (ctx) ctx.revert();
    ctx = gsap.context(() => {
        gsap.fromTo('.info-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.5)' }
        );
        gsap.fromTo('.media-item', 
            { opacity: 0, scale: 0.9 }, 
            { opacity: 1, scale: 1, duration: 0.4, stagger: 0.05, delay: 0.3, ease: 'power2.out' }
        );
    });
};

onMounted(() => fetchGallery());
onBeforeUnmount(() => { if (ctx) ctx.revert(); });

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
};

const imageMedia = computed(() => gallery.value?.media?.filter(m => m.type === 'image') || []);
const videoUrls = computed(() => gallery.value?.video_urls || []);

const getYoutubeId = (url) => {
    const match = url?.match(/(?:youtu\.be\/|youtube\.com\/(?:embed\/|watch\?v=))([^?&]+)/);
    return match ? match[1] : null;
};
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Premium Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-violet-600 via-purple-600 to-fuchsia-600 p-6 shadow-2xl">
            <!-- Animated Background Elements -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute top-10 right-40 w-32 h-32 bg-fuchsia-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                <div class="absolute bottom-10 left-1/3 w-24 h-24 bg-purple-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 1s"></div>
            </div>
            
            <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <Image class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Detail Album</h1>
                        </div>
                        <p class="text-purple-100/80 text-xs">Lihat informasi album galeri</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-2">
                    <RouterLink 
                        to="/admin/gallery"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 backdrop-blur-xl text-white text-xs font-semibold hover:bg-white/20 transition-all ring-1 ring-white/20"
                    >
                        <ArrowLeft class="w-4 h-4" />
                        <span>Kembali</span>
                    </RouterLink>
                    <RouterLink 
                        v-if="gallery"
                        :to="`/admin/gallery/${gallery.id}/edit`"
                        class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-violet-600 text-xs font-bold hover:bg-violet-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg"
                    >
                        <Edit class="w-4 h-4" />
                        <span>Edit Album</span>
                    </RouterLink>
                </div>
            </div>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="flex items-center justify-center py-20">
            <div class="flex flex-col items-center gap-4">
                <div class="relative">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-violet-500 to-purple-600 flex items-center justify-center animate-pulse">
                        <Loader2 class="w-7 h-7 text-white animate-spin" />
                    </div>
                </div>
                <p class="text-xs font-medium text-gray-500">Memuat data album...</p>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="rounded-2xl bg-white shadow-lg border border-red-100 p-8">
            <div class="flex flex-col items-center text-center">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-red-100 to-rose-100 flex items-center justify-center mb-4">
                    <AlertCircle class="w-8 h-8 text-red-500" />
                </div>
                <p class="text-sm font-semibold text-gray-900 mb-1">Gagal Memuat Data</p>
                <p class="text-xs text-gray-500 mb-4">{{ error }}</p>
                <button @click="fetchGallery" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-violet-500 to-purple-600 text-white rounded-xl text-xs font-semibold hover:shadow-lg transition-all">
                    Coba Lagi
                </button>
            </div>
        </div>

        <!-- Content -->
        <template v-else-if="gallery">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- Main Info -->
                <div class="lg:col-span-2 space-y-5">
                    <!-- Cover Image -->
                    <div class="info-card rounded-2xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                        <div class="aspect-video relative">
                            <img 
                                :src="gallery.cover_url || '/images/placeholder-no-image.svg'" 
                                class="w-full h-full object-cover"
                                @error="(e) => e.target.src='/images/placeholder-no-image.svg'"
                            >
                            <div v-if="gallery.is_featured" class="absolute top-3 right-3 px-2.5 py-1 bg-amber-500 text-white text-[10px] font-bold rounded-full flex items-center gap-1 shadow-lg">
                                <Star class="w-3 h-3 fill-white" />
                                Unggulan
                            </div>
                        </div>
                        <div class="p-5">
                            <h2 class="text-lg font-bold text-gray-900 mb-2">{{ gallery.title }}</h2>
                            <p class="text-xs text-gray-600 leading-relaxed" v-html="gallery.description || 'Tidak ada deskripsi'"></p>
                        </div>
                    </div>

                    <!-- Media Gallery -->
                    <div class="info-card rounded-2xl bg-white shadow-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <Image class="w-4 h-4 text-violet-500" />
                            Media Galeri ({{ imageMedia.length }})
                        </h3>
                        
                        <div v-if="imageMedia.length > 0" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2">
                            <div v-for="(media, index) in imageMedia" :key="media.id" class="media-item aspect-square rounded-xl overflow-hidden relative group cursor-pointer">
                                <img :src="media.file_url" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" @error="(e) => e.target.src='/images/placeholder-no-image.svg'">
                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition-colors flex items-center justify-center">
                                    <Eye class="w-5 h-5 text-white opacity-0 group-hover:opacity-100 transition-opacity" />
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-8 text-gray-400 text-xs">
                            Tidak ada gambar
                        </div>
                    </div>

                    <!-- Video URLs -->
                    <div v-if="videoUrls.length > 0" class="info-card rounded-2xl bg-white shadow-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <Play class="w-4 h-4 text-red-500" />
                            Video ({{ videoUrls.length }})
                        </h3>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div v-for="(url, index) in videoUrls" :key="index" class="media-item aspect-video rounded-xl overflow-hidden bg-gray-100">
                                <iframe 
                                    v-if="getYoutubeId(url)"
                                    :src="`https://www.youtube.com/embed/${getYoutubeId(url)}`" 
                                    class="w-full h-full"
                                    frameborder="0" 
                                    allowfullscreen
                                ></iframe>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-5">
                    <!-- Status -->
                    <div class="info-card rounded-2xl bg-white shadow-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-bold text-gray-900 mb-4">Status</h3>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-500">Status Aktif</span>
                                <span :class="['inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold', gallery.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600']">
                                    <component :is="gallery.is_active ? CheckCircle : XCircle" class="w-3 h-3" />
                                    {{ gallery.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-500">Unggulan</span>
                                <span :class="['inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold', gallery.is_featured ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600']">
                                    <Star :class="['w-3 h-3', gallery.is_featured ? 'fill-amber-500' : '']" />
                                    {{ gallery.is_featured ? 'Ya' : 'Tidak' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Info -->
                    <div class="info-card rounded-2xl bg-white shadow-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-bold text-gray-900 mb-4">Informasi</h3>
                        <div class="space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-violet-100 flex items-center justify-center flex-shrink-0">
                                    <Folder class="w-4 h-4 text-violet-600" />
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase tracking-wider">Kategori</p>
                                    <p class="text-xs font-semibold text-gray-900">{{ gallery.category?.name || '-' }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center flex-shrink-0">
                                    <MapPin class="w-4 h-4 text-blue-600" />
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase tracking-wider">Lokasi</p>
                                    <p class="text-xs font-semibold text-gray-900">{{ gallery.location || '-' }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0">
                                    <Calendar class="w-4 h-4 text-emerald-600" />
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase tracking-wider">Tanggal Pengambilan</p>
                                    <p class="text-xs font-semibold text-gray-900">{{ formatDate(gallery.capture_date) }}</p>
                                </div>
                            </div>
                            <div v-if="gallery.destination" class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center flex-shrink-0">
                                    <MapPin class="w-4 h-4 text-rose-600" />
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase tracking-wider">Destinasi Terkait</p>
                                    <p class="text-xs font-semibold text-gray-900">{{ gallery.destination?.name }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tags -->
                    <div v-if="gallery.tags?.length" class="info-card rounded-2xl bg-white shadow-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <Tag class="w-4 h-4 text-violet-500" />
                            Tags
                        </h3>
                        <div class="flex flex-wrap gap-1.5">
                            <span 
                                v-for="tag in gallery.tags" 
                                :key="tag" 
                                class="px-2.5 py-1 bg-violet-100 text-violet-700 rounded-full text-[10px] font-medium"
                            >
                                {{ tag }}
                            </span>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="info-card rounded-2xl bg-white shadow-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-bold text-gray-900 mb-4">Statistik</h3>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3 rounded-xl bg-gradient-to-br from-violet-50 to-purple-50 border border-violet-100">
                                <Eye class="w-5 h-5 text-violet-500 mb-2" />
                                <p class="text-lg font-black text-gray-900">{{ gallery.view_count || 0 }}</p>
                                <p class="text-[10px] text-gray-500">Views</p>
                            </div>
                            <div class="p-3 rounded-xl bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-100">
                                <Image class="w-5 h-5 text-blue-500 mb-2" />
                                <p class="text-lg font-black text-gray-900">{{ gallery.media_count || imageMedia.length }}</p>
                                <p class="text-[10px] text-gray-500">Media</p>
                            </div>
                        </div>
                    </div>

                    <!-- Timestamps -->
                    <div class="info-card rounded-2xl bg-white shadow-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-bold text-gray-900 mb-4">Waktu</h3>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Dibuat</span>
                                <span class="font-medium text-gray-700">{{ formatDate(gallery.created_at) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Diperbarui</span>
                                <span class="font-medium text-gray-700">{{ formatDate(gallery.updated_at) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
