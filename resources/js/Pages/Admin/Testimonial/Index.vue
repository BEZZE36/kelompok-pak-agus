<script setup>
/**
 * Admin Feedback Index - Premium Design (SPA Compatible)
 * Features: GSAP animations, glassmorphism, API fetching
 */
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import AdminToast from '@/components/Admin/AdminToast.vue';
import DeleteModal from '@/components/Admin/DeleteModal.vue';
import PremiumSearch from '@/components/Admin/PremiumSearch.vue';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import PremiumPagination from '@/components/Admin/PremiumPagination.vue';
import { 
    MessageSquare, Search, Plus, Eye, Edit, Archive, Star, Filter,
    ChevronLeft, ChevronRight, CheckCircle, XCircle, Loader2, AlertTriangle,
    Quote, MapPin, User, Calendar, ToggleLeft, ToggleRight, Trash2, Sparkles,
    MessageCircle, StarOff, TrendingUp
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state - fetched from API
const feedbacks = ref({ data: [], total: 0 });
const stats = ref({ unread: 0, total: 0, published: 0, avgRating: 0 });
const loading = ref(true);

// UI state
const search = ref('');
const status = ref('');
const rating = ref('');
const isToggling = ref(null);

// Component refs
const toast = ref(null);
const deleteModal = ref(null);

let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.search) queryParams.append('search', route.query.search);
        if (route.query.status) queryParams.append('status', route.query.status);
        if (route.query.rating) queryParams.append('rating', route.query.rating);
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);
        
        const response = await fetch(`/admin/testimonial/api/list?${queryParams.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        feedbacks.value = data.feedbacks || { data: [] };
        stats.value = data.stats || { unread: 0, total: 0, published: 0, avgRating: 0 };
        search.value = route.query.search || '';
        status.value = route.query.status || '';
        rating.value = route.query.rating || '';
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

watch(() => route.query, () => {
    if (route.path === '/admin/testimonial') fetchData();
}, { deep: true });

onMounted(() => {
    fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.stat-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

let searchTimeout;
watch(search, () => { clearTimeout(searchTimeout); searchTimeout = setTimeout(() => applyFilters(), 500); });
watch([status, rating], () => applyFilters());

const applyFilters = () => {
    router.push({ 
        path: '/admin/testimonial', 
        query: { 
            search: search.value || undefined, 
            status: status.value || undefined, 
            rating: rating.value || undefined 
        } 
    });
};

// Pagination handlers
const handlePageChange = (page) => {
    router.push({
        path: '/admin/testimonial',
        query: { ...route.query, page }
    });
};

const handlePerPageChange = (perPage) => {
    router.push({
        path: '/admin/testimonial',
        query: { ...route.query, per_page: perPage, page: 1 }
    });
};

const togglePublish = async (fb) => {
    isToggling.value = fb.id;
    try {
        const response = await fetch(`/admin/testimonial/${fb.id}/status`, {
            method: 'PATCH',
            headers: { 
                'Accept': 'application/json', 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: JSON.stringify({ is_published: !fb.is_published })
        });
        
        if (response.ok) {
            toast.value?.updated(fb.is_published ? 'Testimoni disembunyikan' : 'Testimoni dipublikasi');
            await fetchData();
        } else {
            toast.value?.error('Gagal mengubah status');
        }
    } catch (err) {
        toast.value?.error('Terjadi kesalahan');
    } finally {
        isToggling.value = null;
    }
};

const confirmDelete = (item) => { 
    deleteModal.value?.open({ id: item.id, name: item.display_name || 'Anonim' }); 
};

const handleDelete = async (item) => {
    try {
        const response = await fetch(`/admin/testimonial/${item.id}`, {
            method: 'DELETE',
            headers: { 
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        deleteModal.value?.forceClose();
        
        if (response.ok) {
            toast.value?.deleted('Ulasan berhasil dihapus');
            await fetchData();
        } else {
            toast.value?.error('Gagal menghapus ulasan');
        }
    } catch (err) {
        deleteModal.value?.forceClose();
        toast.value?.error('Terjadi kesalahan');
    }
};

const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';

const statusBadge = (s) => {
    const badges = {
        unread: { class: 'from-red-500 to-rose-600 text-white', label: 'Belum Dibaca', icon: XCircle },
        read: { class: 'from-blue-500 to-indigo-600 text-white', label: 'Sudah Dibaca', icon: Eye },
        replied: { class: 'from-emerald-500 to-teal-600 text-white', label: 'Dibalas', icon: MessageCircle },
        archived: { class: 'from-gray-500 to-slate-600 text-white', label: 'Diarsipkan', icon: Archive }
    };
    return badges[s] || badges.unread;
};

const getStarColor = (i, r) => i <= r ? 'text-amber-400 fill-amber-400' : 'text-gray-200';

// Computed dropdown options
const statusFilterOptions = computed(() => [
    { value: '', label: 'Semua Status' },
    { value: 'unread', label: 'Belum Dibaca' },
    { value: 'read', label: 'Sudah Dibaca' },
    { value: 'replied', label: 'Sudah Dibalas' },
    { value: 'archived', label: 'Diarsipkan' }
]);
const ratingFilterOptions = computed(() => [
    { value: '', label: 'Semua Rating' },
    { value: '5', label: '⭐⭐⭐⭐⭐ (5)' },
    { value: '4', label: '⭐⭐⭐⭐ (4)' },
    { value: '3', label: '⭐⭐⭐ (3)' },
    { value: '2', label: '⭐⭐ (2)' },
    { value: '1', label: '⭐ (1)' }
]);
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Premium Header with Glassmorphism -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-pink-600 via-fuchsia-600 to-purple-600 p-6 shadow-2xl">
            <!-- Animated Background Elements -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute top-10 right-40 w-32 h-32 bg-purple-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
            </div>
            
            <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <Quote class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Testimoni & Ulasan</h1>
                            <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">
                                {{ stats.total }} Total
                            </span>
                        </div>
                        <p class="text-pink-100/80 text-xs">Kelola ulasan dan testimoni pengunjung</p>
                    </div>
                </div>
                
                <RouterLink 
                    to="/admin/testimonial/create"
                    class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-pink-600 text-xs font-bold hover:bg-pink-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg"
                >
                    <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform" />
                    <span>Tambah Manual</span>
                    <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                </RouterLink>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-red-100 to-rose-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-red-500 to-rose-600 shadow-lg shadow-red-500/30 group-hover:scale-110 transition-transform">
                        <MessageSquare class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.unread }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Belum Dibaca</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-pink-100 to-fuchsia-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-pink-500 to-fuchsia-600 shadow-lg shadow-pink-500/30 group-hover:scale-110 transition-transform">
                        <Quote class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.total }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Total Ulasan</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30 group-hover:scale-110 transition-transform">
                        <CheckCircle class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.published }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Dipublikasikan</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-amber-100 to-yellow-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-yellow-600 shadow-lg shadow-amber-500/30 group-hover:scale-110 transition-transform">
                        <Star class="w-5 h-5 text-white fill-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ Number(stats.avgRating || 0).toFixed(1) }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Rating Rata-rata</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
            <div class="flex flex-col lg:flex-row gap-3 justify-between">
                <div class="flex flex-col sm:flex-row gap-3 flex-1">
                    <div class="flex-1 max-w-md">
                        <PremiumSearch v-model="search" placeholder="Cari nama atau pesan..." />
                    </div>
                    <PremiumDropdown 
                        v-model="status" 
                        :options="statusFilterOptions"
                        placeholder="Pilih Status"
                    />
                    <PremiumDropdown 
                        v-model="rating" 
                        :options="ratingFilterOptions"
                        placeholder="Pilih Rating"
                    />
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Pengirim</th>
                            <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Pesan</th>
                            <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Rating</th>
                            <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Publik</th>
                            <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <!-- Loading State -->
                        <tr v-if="loading">
                            <td colspan="6" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center">
                                    <Loader2 class="w-8 h-8 animate-spin text-pink-500 mb-4" />
                                    <p class="text-sm text-gray-500">Memuat data...</p>
                                </div>
                            </td>
                        </tr>
                        
                        <template v-else>
                            <tr 
                                v-for="fb in feedbacks.data" 
                                :key="fb.id" 
                                class="group hover:bg-gradient-to-r hover:from-pink-50/50 hover:to-fuchsia-50/30 transition-all duration-200"
                            >
                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-pink-400 to-fuchsia-500 flex items-center justify-center text-white text-xs font-bold shadow-lg">
                                            {{ fb.is_anonymous ? '?' : (fb.display_name?.[0] || 'A') }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-xs text-gray-900">{{ fb.is_anonymous ? 'Anonim' : fb.display_name }}</p>
                                            <div class="flex items-center gap-1 text-[10px] text-gray-500">
                                                <Calendar class="w-3 h-3" />
                                                {{ formatDate(fb.created_at) }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="text-xs text-gray-700 line-clamp-2 max-w-xs">{{ fb.message }}</p>
                                    <div v-if="fb.destination" class="flex items-center gap-1 text-[10px] text-pink-600 mt-1">
                                        <MapPin class="w-3 h-3" />
                                        {{ fb.destination.name }}
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex justify-center gap-0.5">
                                        <Star 
                                            v-for="i in 5" 
                                            :key="i" 
                                            :class="['w-3.5 h-3.5 transition-transform group-hover:scale-110', getStarColor(i, fb.rating)]" 
                                        />
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span 
                                        :class="['inline-flex items-center gap-1 px-2 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r shadow-sm', statusBadge(fb.status).class]"
                                    >
                                        <component :is="statusBadge(fb.status).icon" class="w-3 h-3" />
                                        {{ statusBadge(fb.status).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <button 
                                        @click="togglePublish(fb)"
                                        :disabled="isToggling === fb.id"
                                        :class="[
                                            'p-2 rounded-lg transition-all duration-200',
                                            fb.is_published 
                                                ? 'text-emerald-600 hover:bg-emerald-50' 
                                                : 'text-gray-400 hover:bg-gray-50'
                                        ]"
                                        :title="fb.is_published ? 'Klik untuk unpublish' : 'Klik untuk publish'"
                                    >
                                        <Loader2 v-if="isToggling === fb.id" class="w-4 h-4 animate-spin" />
                                        <ToggleRight v-else-if="fb.is_published" class="w-5 h-5" />
                                        <ToggleLeft v-else class="w-5 h-5" />
                                    </button>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-center gap-1">
                                        <RouterLink 
                                            :to="`/admin/testimonial/${fb.id}`" 
                                            class="p-2 rounded-lg text-blue-600 hover:bg-blue-50 hover:shadow-sm transition-all"
                                            title="Lihat"
                                        >
                                            <Eye class="w-4 h-4" />
                                        </RouterLink>
                                        <RouterLink 
                                            :to="`/admin/testimonial/${fb.id}/edit`" 
                                            class="p-2 rounded-lg text-amber-600 hover:bg-amber-50 hover:shadow-sm transition-all"
                                            title="Edit"
                                        >
                                            <Edit class="w-4 h-4" />
                                        </RouterLink>
                                        <button 
                                            @click="confirmDelete(fb)" 
                                            class="p-2 rounded-lg text-red-500 hover:bg-red-50 hover:shadow-sm transition-all"
                                            title="Hapus"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Empty State -->
                            <tr v-if="!feedbacks.data?.length">
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-pink-100 to-fuchsia-200 flex items-center justify-center mb-4 shadow-lg">
                                            <Quote class="w-8 h-8 text-pink-500" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada ulasan</p>
                                        <p class="text-xs text-gray-400">Ulasan dari pengunjung akan muncul di sini</p>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Premium Pagination -->
            <PremiumPagination
                v-if="feedbacks.total > 0"
                :currentPage="feedbacks.current_page || 1"
                :lastPage="feedbacks.last_page || 1"
                :from="feedbacks.from || 0"
                :to="feedbacks.to || 0"
                :total="feedbacks.total || 0"
                :perPage="feedbacks.per_page || 10"
                itemName="ulasan"
                theme="rose"
                @page-change="handlePageChange"
                @per-page-change="handlePerPageChange"
            />
        </div>

        <!-- Reusable Components -->
        <DeleteModal 
            ref="deleteModal" 
            title="Hapus Ulasan" 
            description="Apakah Anda yakin ingin menghapus ulasan ini?"
            itemType="Ulasan"
            warningMessage="Data ulasan akan dihapus secara permanen."
            @confirm="handleDelete"
        />
        <AdminToast ref="toast" />
    </div>
</template>
