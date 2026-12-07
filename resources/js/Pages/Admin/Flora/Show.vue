<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { usePageLoading } from '@/composables/usePageLoading';
import { gsap } from 'gsap';
import { 
    Flower2, ArrowLeft, Pencil, Info, FileText, Image, 
    CheckCircle, XCircle, Eye, Calendar, Loader2, AlertCircle, 
    Sparkles, Tag, Shield, Globe
} from '@/components/Icons';

const route = useRoute();
const { startLoading, finishLoading, queueAnimation } = usePageLoading();
const flora = ref({});
const loading = ref(true);
const error = ref(null);
let ctx;

const categoryLabels = { umum: 'Umum', langka: 'Langka', endemik: 'Endemik' };
const categoryClasses = { 
    umum: 'bg-green-100 text-green-700', 
    langka: 'bg-amber-100 text-amber-700', 
    endemik: 'bg-purple-100 text-purple-700' 
};

const conservationLabels = { 
    LC: 'Risiko Rendah (Least Concern)', 
    NT: 'Hampir Terancam (Near Threatened)', 
    VU: 'Rentan (Vulnerable)', 
    EN: 'Terancam (Endangered)', 
    CR: 'Kritis (Critically Endangered)',
    EW: 'Punah di Alam Liar (Extinct in the Wild)',
    EX: 'Punah (Extinct)'
};

const conservationClasses = {
    LC: 'bg-emerald-100 text-emerald-700',
    NT: 'bg-blue-100 text-blue-700',
    VU: 'bg-yellow-100 text-yellow-700',
    EN: 'bg-orange-100 text-orange-700',
    CR: 'bg-red-100 text-red-700',
    EW: 'bg-gray-100 text-gray-700',
    EX: 'bg-gray-800 text-white'
};

const animateElements = () => {
    if (ctx) ctx.revert();
    ctx = gsap.context(() => {
        gsap.fromTo('.form-card', 
            { opacity: 0, y: 30, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.08, ease: 'back.out(1.4)' }
        );
        gsap.fromTo('.sidebar-card', 
            { opacity: 0, x: 30 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.1, delay: 0.2, ease: 'power2.out' }
        );
    });
};

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

onMounted(async () => {
    startLoading();
    try {
        const id = route.params.id;
        const response = await fetch(`/admin/flora/${id}/show-data`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) {
            // Fallback for direct resource standard
            const res2 = await fetch(`/admin/flora/${id}`, {
                headers: { 'Accept': 'application/json' },
                credentials: 'include'
            });
            if (!res2.ok) throw new Error('Failed to fetch flora data');
            const data = await res2.json();
             flora.value = data.flora || data;
        } else {
             const data = await response.json();
             flora.value = data.flora || data;
        }
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
        finishLoading();
        queueAnimation(() => animateElements());
    }
});
</script>

<template>
    <div class="min-h-screen space-y-5 pb-10">
        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-20">
            <div class="flex flex-col items-center gap-3">
                <Loader2 class="w-8 h-8 animate-spin text-green-500" />
                <p class="text-xs text-gray-500">Memuat data flora...</p>
            </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="rounded-xl bg-white shadow-lg border border-red-100 p-8 text-center">
            <div class="flex flex-col items-center">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-red-100 to-rose-100 flex items-center justify-center mb-4">
                    <AlertCircle class="w-8 h-8 text-red-500" />
                </div>
                <p class="text-sm font-semibold text-gray-900 mb-1">Gagal Memuat Data</p>
                <p class="text-xs text-gray-500 mb-4">{{ error }}</p>
                <RouterLink to="/admin/flora" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl text-xs font-semibold hover:shadow-lg transition-all">
                    <ArrowLeft class="w-4 h-4" /> Kembali
                </RouterLink>
            </div>
        </div>

        <template v-else>
            <!-- Premium Header -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-green-600 via-emerald-600 to-teal-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                </div>
                
                <div class="absolute top-6 left-20 w-2 h-2 bg-white/30 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
                <div class="absolute bottom-8 right-1/4 w-2 h-2 bg-white/40 rounded-full animate-bounce" style="animation-delay: 0.6s"></div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <RouterLink to="/admin/flora" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl hover:bg-white/30 transition-all">
                            <ArrowLeft class="w-5 h-5 text-white" />
                        </RouterLink>
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <Eye class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Detail Flora</h1>
                                <Sparkles class="w-4 h-4 text-amber-300" />
                            </div>
                            <p class="text-green-100/80 text-xs">{{ flora.name }}</p>
                        </div>
                    </div>
                    
                    <RouterLink 
                        :to="`/admin/flora/${flora.id}/edit`"
                        class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-green-600 text-xs font-bold hover:bg-green-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg"
                    >
                        <Pencil class="w-4 h-4 group-hover:rotate-12 transition-transform duration-300" />
                        <span>Edit Flora</span>
                    </RouterLink>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
                <!-- Main Content -->
                <div class="xl:col-span-2 space-y-5">
                    <!-- Basic Info -->
                    <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-green-500 to-emerald-600 shadow-lg shadow-green-500/30">
                                <Info class="w-5 h-5 text-white" />
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900">Informasi Dasar</h2>
                                <p class="text-[10px] text-gray-500">Data identitas flora</p>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Flora</label>
                                <input :value="flora.name" type="text" readonly class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50 text-gray-700 cursor-not-allowed">
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Lokal</label>
                                    <input :value="flora.local_name || '-'" type="text" readonly class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50 text-gray-700 cursor-not-allowed">
                                </div>
                                <div>
                                    <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Ilmiah</label>
                                    <input :value="flora.scientific_name || '-'" type="text" readonly class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50 text-gray-700 cursor-not-allowed italic">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Classification -->
                    <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                                <Tag class="w-5 h-5 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Klasifikasi</h2>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Kategori</label>
                                <div class="px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50">
                                    <span :class="['inline-flex px-2 py-0.5 text-[10px] font-bold rounded', categoryClasses[flora.category] || 'bg-gray-200 text-gray-700']">
                                        {{ categoryLabels[flora.category] || flora.category }}
                                    </span>
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Status Konservasi</label>
                                <div class="px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50">
                                    <span :class="['inline-flex items-center gap-1.5 px-2 py-0.5 text-[10px] font-bold rounded', conservationClasses[flora.conservation_status] || 'bg-gray-200 text-gray-700']">
                                        <Shield class="w-3 h-3" />
                                        {{ conservationLabels[flora.conservation_status] || flora.conservation_status || 'Tidak diketahui' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-purple-500 to-violet-600 shadow-lg shadow-purple-500/30">
                                <FileText class="w-5 h-5 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Deskripsi Lengkap</h2>
                        </div>
                        <div class="prose prose-sm max-w-none text-xs text-gray-700 bg-gray-50 rounded-xl p-4 border border-gray-200" v-html="flora.description || '<p class=\'text-gray-400 italic\'>Tidak ada deskripsi</p>'"></div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-5">
                    <!-- Status -->
                    <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <h2 class="text-sm font-bold text-gray-900 mb-4">Status</h2>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center"><CheckCircle class="w-4 h-4" /></div>
                                    <span class="text-xs font-semibold text-gray-700">Aktif</span>
                                </div>
                                <div :class="['w-5 h-5 rounded border-2 flex items-center justify-center', flora.is_active ? 'bg-emerald-500 border-emerald-500' : 'border-gray-300']">
                                    <CheckCircle v-if="flora.is_active" class="w-3 h-3 text-white" />
                                </div>
                            </div>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center">⭐</div>
                                    <span class="text-xs font-semibold text-gray-700">Unggulan</span>
                                </div>
                                <div :class="['w-5 h-5 rounded border-2 flex items-center justify-center', flora.is_featured ? 'bg-amber-500 border-amber-500' : 'border-gray-300']">
                                    <CheckCircle v-if="flora.is_featured" class="w-3 h-3 text-white" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <h2 class="text-sm font-bold text-gray-900 mb-4">Statistik</h2>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between py-2.5 px-3 bg-gradient-to-r from-blue-50 to-blue-100/50 rounded-lg">
                                <div class="flex items-center gap-2">
                                    <Eye class="w-4 h-4 text-blue-500" />
                                    <span class="text-xs text-gray-600">Dilihat</span>
                                </div>
                                <span class="text-xs font-bold text-blue-600">{{ flora.views || 0 }}x</span>
                            </div>
                        </div>
                    </div>

                    <!-- Cover Image -->
                    <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-teal-500 to-green-600 shadow-md">
                                <Image class="w-4 h-4 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Gambar Utama</h2>
                        </div>
                        <div class="relative aspect-video bg-gray-100 rounded-lg overflow-hidden group shadow-md">
                            <img :src="flora.image_url" class="w-full h-full object-cover" @error="(e) => e.target.src='/images/placeholder-no-image.svg'">
                        </div>
                    </div>

                    <!-- Gallery -->
                    <div v-if="flora.images?.length" class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 shadow-md">
                                <Image class="w-4 h-4 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Galeri</h2>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div v-for="img in flora.images" :key="img.id" class="relative aspect-video bg-gray-100 rounded-lg overflow-hidden group">
                                <img :src="img.image_url" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            </div>
                        </div>
                    </div>

                    <!-- Timestamps -->
                    <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-gray-500 to-slate-600 shadow-md">
                                <Calendar class="w-4 h-4 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Waktu</h2>
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between py-2 px-3 bg-gray-50 rounded-lg">
                                <span class="text-gray-500">Dibuat</span>
                                <span class="text-gray-700 font-medium">{{ flora.created_at ? new Date(flora.created_at).toLocaleString('id') : '-' }}</span>
                            </div>
                            <div class="flex justify-between py-2 px-3 bg-gray-50 rounded-lg">
                                <span class="text-gray-500">Diupdate</span>
                                <span class="text-gray-700 font-medium">{{ flora.updated_at ? new Date(flora.updated_at).toLocaleString('id') : '-' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
