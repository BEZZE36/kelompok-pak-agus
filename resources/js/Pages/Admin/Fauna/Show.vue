<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { usePageLoading } from '@/composables/usePageLoading';
import { 
    ArrowLeft, Edit, MapPin, Tag, Info, Image, Bird, Trash2, 
    Copy, Star, CheckCircle, XCircle, Calendar, Clock, Globe, 
    Sparkles, FileText, AlertCircle, Loader2
} from '@/components/Icons';
import AdminToast from '@/components/Admin/AdminToast.vue';
import DeleteModal from '@/components/Admin/DeleteModal.vue';
import { gsap } from 'gsap';

const route = useRoute();
const router = useRouter();
const { startLoading, finishLoading, queueAnimation } = usePageLoading();

const fauna = ref(null);
const loading = ref(true);
const error = ref(null);
const activeImage = ref(null);
const toast = ref(null);
const deleteModal = ref(null);
let ctx;

const fetchData = async () => {
    startLoading();
    try {
        const response = await fetch(`/admin/fauna/${route.params.id}/show-data`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Failed to fetch data');
        const data = await response.json();
        fauna.value = data.fauna;
        activeImage.value = data.fauna.image_url;
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
        finishLoading();
        queueAnimation(() => animateElements());
    }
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

onMounted(fetchData);
onBeforeUnmount(() => { if (ctx) ctx.revert(); });

const formatDate = (date) => new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const getCategoryLabel = (cat) => ({ umum: 'Umum', langka: 'Langka', endemik: 'Endemik' }[cat] || cat || 'Umum');
const getCategoryClass = (cat) => ({ umum: 'bg-orange-100 text-orange-700', langka: 'bg-red-100 text-red-700', endemik: 'bg-purple-100 text-purple-700' }[cat] || 'bg-gray-100 text-gray-700');

const confirmDelete = () => deleteModal.value?.open({ id: fauna.value.id, name: fauna.value.name });
const handleDelete = async () => {
    try {
        await fetch(`/admin/fauna/${fauna.value.id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        deleteModal.value?.forceClose();
        router.push('/admin/fauna');
    } catch (e) {
        toast.value?.error('Gagal menghapus');
    }
};
</script>

<template>
    <div class="min-h-screen space-y-5 pb-10">
        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-20">
            <div class="flex flex-col items-center gap-3">
                <Loader2 class="w-8 h-8 animate-spin text-amber-500" />
                <p class="text-xs text-gray-500">Memuat data fauna...</p>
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
                <RouterLink to="/admin/fauna" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-amber-500 to-orange-600 text-white rounded-xl text-xs font-semibold hover:shadow-lg transition-all">
                    <ArrowLeft class="w-4 h-4" /> Kembali
                </RouterLink>
            </div>
        </div>

        <template v-else>
            <!-- Premium Header -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-rose-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                </div>
                
                <div class="absolute top-6 left-20 w-2 h-2 bg-white/30 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
                <div class="absolute bottom-8 right-1/4 w-2 h-2 bg-white/40 rounded-full animate-bounce" style="animation-delay: 0.6s"></div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <RouterLink to="/admin/fauna" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl hover:bg-white/30 transition-all">
                            <ArrowLeft class="w-5 h-5 text-white" />
                        </RouterLink>
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <Bird class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Detail Fauna</h1>
                                <Sparkles class="w-4 h-4 text-yellow-300" />
                            </div>
                            <p class="text-amber-100/80 text-xs">{{ fauna.name }}</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <RouterLink 
                            :to="`/admin/fauna/${fauna.id}/edit`"
                            class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-amber-600 text-xs font-bold hover:bg-amber-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg"
                        >
                            <Edit class="w-4 h-4 group-hover:rotate-12 transition-transform duration-300" />
                            <span>Edit Fauna</span>
                        </RouterLink>
                        <button 
                            @click="confirmDelete"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-rose-500/20 backdrop-blur-md border border-rose-500/30 text-white text-xs font-bold hover:bg-rose-500 hover:border-rose-500 transition-all shadow-lg"
                        >
                            <Trash2 class="w-4 h-4" />
                            <span>Hapus</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
                <!-- Main Content -->
                <div class="xl:col-span-2 space-y-5">
                    <!-- Basic Info -->
                    <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                                <Info class="w-5 h-5 text-white" />
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900">Informasi Dasar</h2>
                                <p class="text-[10px] text-gray-500">Identitas utama fauna</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Fauna</label>
                                <input :value="fauna.name" type="text" readonly class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50 text-gray-700 cursor-not-allowed">
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Ilmiah</label>
                                <input :value="fauna.scientific_name || '-'" type="text" readonly class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50 text-gray-700 italic cursor-not-allowed">
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Lokal</label>
                                <input :value="fauna.local_name || '-'" type="text" readonly class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50 text-gray-700 cursor-not-allowed">
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Kategori</label>
                                <div class="px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50">
                                    <span :class="['px-2 py-0.5 rounded text-[10px] font-bold', getCategoryClass(fauna.category)]">{{ getCategoryLabel(fauna.category) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-orange-500 to-rose-600 shadow-lg shadow-orange-500/30">
                                <FileText class="w-5 h-5 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Deskripsi & Bioekologi</h2>
                        </div>
                        <div class="prose prose-sm max-w-none text-xs text-gray-700 bg-gray-50 rounded-xl p-4 border border-gray-200" v-html="fauna.description || '<p class=\'text-gray-400 italic\'>Tidak ada deskripsi</p>'"></div>
                    </div>

                    <!-- Habitat & Conservation -->
                    <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-green-600 shadow-lg shadow-emerald-500/30">
                                <Globe class="w-5 h-5 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Habitat & Sebaran</h2>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Habitat</label>
                                <textarea :value="fauna.habitat || '-'" rows="2" readonly class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50 text-gray-700 cursor-not-allowed resize-none"></textarea>
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Status Konservasi</label>
                                <input :value="fauna.conservation_status || 'Tidak diketahui'" type="text" readonly class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50 text-gray-700 cursor-not-allowed">
                            </div>
                        </div>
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
                                    <span class="text-xs font-semibold text-gray-700">Publikasi</span>
                                </div>
                                <div :class="['w-5 h-5 rounded border-2 flex items-center justify-center', fauna.is_active ? 'bg-emerald-500 border-emerald-500' : 'border-gray-300']">
                                    <CheckCircle v-if="fauna.is_active" class="w-3 h-3 text-white" />
                                </div>
                            </div>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center">⭐</div>
                                    <span class="text-xs font-semibold text-gray-700">Unggulan</span>
                                </div>
                                <div :class="['w-5 h-5 rounded border-2 flex items-center justify-center', fauna.is_featured ? 'bg-amber-500 border-amber-500' : 'border-gray-300']">
                                    <CheckCircle v-if="fauna.is_featured" class="w-3 h-3 text-white" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Gallery -->
                    <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 shadow-md">
                                <Image class="w-4 h-4 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Galeri</h2>
                        </div>
                        
                        <div class="relative aspect-video rounded-lg overflow-hidden bg-gray-100 group mb-2 shadow-sm border border-gray-200">
                            <img :src="activeImage || '/images/placeholder-no-image.svg'" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" @error="(e) => e.target.src='/images/placeholder-no-image.svg'">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-3">
                                <span class="text-white text-[10px] font-medium flex items-center gap-1.5">
                                    <Image class="w-3 h-3" /> Preview
                                </span>
                            </div>
                        </div>

                        <div v-if="fauna.images?.length" class="grid grid-cols-4 gap-2">
                            <button 
                                @click="activeImage = fauna.image_url" 
                                :class="['relative aspect-video rounded-lg overflow-hidden border-2 transition-all', activeImage === fauna.image_url ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-transparent hover:border-amber-300']"
                                title="Cover Utama"
                            >
                                <img :src="fauna.image_url" class="w-full h-full object-cover">
                            </button>
                            <button 
                                v-for="img in fauna.images" 
                                :key="img.id"
                                @click="activeImage = img.image_url"
                                :class="['relative aspect-video rounded-lg overflow-hidden border-2 transition-all', activeImage === img.image_url ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-transparent hover:border-amber-300']"
                            >
                                <img :src="img.image_url" class="w-full h-full object-cover">
                            </button>
                        </div>
                        <p v-else-if="!fauna.image_url" class="text-center py-4 text-gray-400 text-xs italic">Tidak ada gambar gallery</p>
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
                                <span class="text-gray-700 font-medium">{{ formatDate(fauna.created_at) }}</span>
                            </div>
                            <div class="flex justify-between py-2 px-3 bg-gray-50 rounded-lg">
                                <span class="text-gray-500">Update</span>
                                <span class="text-gray-700 font-medium">{{ formatDate(fauna.updated_at) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
        
        <DeleteModal ref="deleteModal" title="Hapus Fauna" description="Hapus fauna ini secara permanen?" @confirm="handleDelete" />
        <AdminToast ref="toast" />
    </div>
</template>
