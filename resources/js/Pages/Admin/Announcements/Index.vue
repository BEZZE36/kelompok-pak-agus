<script setup>
/**
 * Admin Announcements Index - Premium Redesign
 */
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import PremiumSearch from '@/components/Admin/PremiumSearch.vue';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import { 
    Bell, Plus, Edit, Trash2, ChevronLeft, ChevronRight, Copy, 
    BarChart2, RotateCcw, Loader2, Megaphone, Eye, MousePointer,
    CheckCircle, XCircle, Sparkles, AlertTriangle, Zap
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state
const announcements = ref({ data: [], current_page: 1, last_page: 1 });
const stats = ref({ total: 0, active: 0, total_views: 0, total_clicks: 0 });
const loading = ref(true);
const error = ref(null);

// Filters
const search = ref('');
const type = ref('');
const status = ref('');
const showDeleteModal = ref(false);
const deleteTarget = ref(null);
const isDeleting = ref(false);
const isToggling = ref(null);

let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const params = new URLSearchParams();
        if (route.query.search) params.set('search', route.query.search);
        if (route.query.type) params.set('type', route.query.type);
        if (route.query.status) params.set('status', route.query.status);
        if (route.query.page) params.set('page', route.query.page);
        
        const response = await fetch(`/admin/announcements/api/list?${params.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Failed to fetch data');
        
        const data = await response.json();
        announcements.value = data.announcements || { data: [], current_page: 1, last_page: 1 };
        stats.value = data.stats || { total: 0, active: 0, total_views: 0, total_clicks: 0 };
        
        search.value = route.query.search || '';
        type.value = route.query.type || '';
        status.value = route.query.status || '';
    } catch (err) {
        console.error('Error fetching announcements:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

// Watch route changes
watch(() => route.query, () => {
    if (route.path === '/admin/announcements') fetchData();
}, { deep: true });

// Animation on mount
onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.stat-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
        gsap.fromTo('.table-row', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.05, delay: 0.3, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

let searchTimeout;
watch(search, () => { clearTimeout(searchTimeout); searchTimeout = setTimeout(() => applyFilters(), 300); });

const applyFilters = () => {
    const params = new URLSearchParams();
    if (search.value) params.set('search', search.value);
    if (type.value) params.set('type', type.value);
    if (status.value) params.set('status', status.value);
    router.push(`/admin/announcements${params.toString() ? '?' + params.toString() : ''}`);
};

const resetFilters = () => { search.value = ''; type.value = ''; status.value = ''; applyFilters(); };

const confirmDelete = (item) => { deleteTarget.value = item; showDeleteModal.value = true; };
const closeModal = () => { showDeleteModal.value = false; deleteTarget.value = null; };

const deleteItem = async () => {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    try {
        await fetch(`/admin/announcements/${deleteTarget.value.id}`, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        closeModal();
        fetchData();
    } finally {
        isDeleting.value = false;
    }
};

const toggleStatus = async (item) => {
    isToggling.value = item.id;
    try {
        await fetch(`/admin/announcements/${item.id}/toggle`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        fetchData();
    } finally {
        isToggling.value = null;
    }
};

const duplicate = async (item) => {
    await fetch(`/admin/announcements/${item.id}/duplicate`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
    });
    fetchData();
};

const typeLabels = { banner: 'Banner', fullscreen: 'Fullscreen' };
const typeColors = { 
    banner: 'from-blue-500 to-indigo-600', 
    fullscreen: 'from-purple-500 to-fuchsia-600' 
};

// Computed dropdown options
const typeFilterOptions = computed(() => [
    { value: '', label: 'Semua Tipe' },
    { value: 'banner', label: 'Banner' },
    { value: 'fullscreen', label: 'Fullscreen' }
]);
const statusFilterOptions = computed(() => [
    { value: '', label: 'Semua Status' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' }
]);
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-amber-500 mb-4" />
            <p class="text-gray-500">Memuat data pengumuman...</p>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-2xl p-6">
            <p class="text-red-600">{{ error }}</p>
            <button @click="fetchData" class="mt-3 px-4 py-2 bg-red-100 text-red-700 rounded-xl hover:bg-red-200 transition-colors">
                Coba Lagi
            </button>
        </div>

        <template v-else>
            <!-- Premium Header with Glassmorphism -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-yellow-500 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-40 h-40 bg-white/10 rounded-full blur-2xl"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <Megaphone class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Manajemen Pengumuman</h1>
                                <Zap class="w-4 h-4 text-yellow-200" />
                            </div>
                            <p class="text-amber-100/80 text-xs">Kelola banner, popup, dan notifikasi website</p>
                        </div>
                    </div>
                    
                    <div class="flex gap-2">
                        <RouterLink to="/admin/announcements/statistics" class="group inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/20 backdrop-blur-xl text-white text-xs font-bold hover:bg-white/30 transition-all ring-2 ring-white/20">
                            <BarChart2 class="w-4 h-4" />
                            <span>Statistik</span>
                        </RouterLink>
                        <RouterLink to="/admin/announcements/create" class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-amber-600 text-xs font-bold hover:bg-amber-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                            <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform duration-300" />
                            <span>Buat Baru</span>
                            <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                        </RouterLink>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                            <Megaphone class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ stats.total || 0 }}</p><p class="text-[10px] text-gray-500 font-medium">Total Pengumuman</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30">
                            <CheckCircle class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ stats.active || 0 }}</p><p class="text-[10px] text-gray-500 font-medium">Aktif</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30">
                            <Eye class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ stats.total_views || 0 }}</p><p class="text-[10px] text-gray-500 font-medium">Total Views</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 shadow-lg shadow-violet-500/30">
                            <MousePointer class="w-5 h-5 text-white" />
                        </div>
                        <div><p class="text-xl font-black text-gray-900">{{ stats.total_clicks || 0 }}</p><p class="text-[10px] text-gray-500 font-medium">Total Clicks</p></div>
                    </div>
                </div>
            </div>

            <!-- Filters & Actions Card -->
            <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
                <div class="flex flex-col lg:flex-row gap-3 justify-between">
                    <div class="flex flex-col sm:flex-row gap-3 flex-1">
                        <div class="flex-1 max-w-md">
                            <PremiumSearch v-model="search" placeholder="Cari pengumuman..." />
                        </div>
                        <PremiumDropdown 
                            v-model="type" 
                            :options="typeFilterOptions"
                            @change="applyFilters"
                            placeholder="Pilih Tipe"
                        />
                        <PremiumDropdown 
                            v-model="status" 
                            :options="statusFilterOptions"
                            @change="applyFilters"
                            placeholder="Pilih Status"
                        />
                    </div>
                    <button v-if="search || type || status" @click="resetFilters"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all">
                        <RotateCcw class="w-4 h-4" />Reset
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Pengumuman</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Tipe</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Views</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="item in announcements.data" :key="item.id" class="table-row group hover:bg-gradient-to-r hover:from-amber-50/50 hover:to-orange-50/30 transition-all duration-200">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div :style="{ backgroundColor: item.bg_color || '#f59e0b' }" class="w-10 h-10 rounded-xl flex items-center justify-center shadow-lg">
                                            <Bell class="w-5 h-5 text-white" />
                                        </div>
                                        <div>
                                            <p class="text-xs font-semibold text-gray-900 group-hover:text-amber-700 transition-colors line-clamp-1">{{ item.title }}</p>
                                            <p class="text-[10px] text-gray-500 line-clamp-1 mt-0.5">{{ item.message }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="['inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold text-white bg-gradient-to-r shadow-sm', typeColors[item.type] || 'from-gray-500 to-gray-600']">
                                        {{ typeLabels[item.type] || item.type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button @click="toggleStatus(item)" :disabled="isToggling === item.id"
                                        :class="['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold transition-all', 
                                            item.is_active 
                                                ? 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-sm hover:shadow-lg' 
                                                : 'bg-gray-100 text-gray-600 hover:bg-gray-200']">
                                        <Loader2 v-if="isToggling === item.id" class="w-3 h-3 animate-spin" />
                                        <CheckCircle v-else-if="item.is_active" class="w-3 h-3" />
                                        <XCircle v-else class="w-3 h-3" />
                                        {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="text-xs font-semibold text-gray-700">{{ item.view_count || 0 }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        <button @click="duplicate(item)" class="p-2 rounded-lg text-blue-600 hover:bg-blue-50 transition-all" title="Duplikat">
                                            <Copy class="w-4 h-4" />
                                        </button>
                                        <RouterLink :to="`/admin/announcements/${item.id}/edit`" class="p-2 rounded-lg text-amber-600 hover:bg-amber-50 transition-all" title="Edit">
                                            <Edit class="w-4 h-4" />
                                        </RouterLink>
                                        <button @click="confirmDelete(item)" class="p-2 rounded-lg text-red-500 hover:bg-red-50 transition-all" title="Hapus">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!announcements.data?.length">
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-amber-100 to-orange-100 flex items-center justify-center mb-4">
                                            <Megaphone class="w-8 h-8 text-amber-400" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada pengumuman</p>
                                        <RouterLink to="/admin/announcements/create" class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-amber-600 hover:text-amber-700 hover:bg-amber-50 rounded-lg transition-all">
                                            <Plus class="w-4 h-4" />Buat Pengumuman
                                        </RouterLink>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div v-if="announcements.last_page > 1" class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/50">
                    <p class="text-[10px] text-gray-500 font-medium">Halaman {{ announcements.current_page }} dari {{ announcements.last_page }}</p>
                    <div class="flex gap-2">
                        <RouterLink v-if="announcements.current_page > 1" :to="`/admin/announcements?page=${announcements.current_page - 1}`" 
                            class="p-2 rounded-lg border border-gray-200 hover:bg-gray-100 transition-all">
                            <ChevronLeft class="w-4 h-4" />
                        </RouterLink>
                        <RouterLink v-if="announcements.current_page < announcements.last_page" :to="`/admin/announcements?page=${announcements.current_page + 1}`" 
                            class="p-2 rounded-lg border border-gray-200 hover:bg-gray-100 transition-all">
                            <ChevronRight class="w-4 h-4" />
                        </RouterLink>
                    </div>
                </div>
            </div>
        </template>

        <!-- Delete Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeModal"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 transform transition-all">
                        <div class="flex items-center gap-4 mb-5">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-red-100 to-rose-100">
                                <AlertTriangle class="w-6 h-6 text-red-600" />
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Hapus Pengumuman</h3>
                                <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan</p>
                            </div>
                        </div>
                        <p class="text-sm text-gray-600 mb-6">Apakah Anda yakin ingin menghapus pengumuman <strong class="text-amber-600">"{{ deleteTarget?.title }}"</strong>?</p>
                        <div class="flex gap-3 justify-end">
                            <button @click="closeModal" class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all">Batal</button>
                            <button @click="deleteItem" :disabled="isDeleting" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-red-500 to-rose-600 text-white text-xs font-semibold hover:shadow-lg transition-all disabled:opacity-50 flex items-center gap-2">
                                <Loader2 v-if="isDeleting" class="w-4 h-4 animate-spin" /><Trash2 v-else class="w-4 h-4" />Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.modal-enter-active, .modal-leave-active { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
.modal-enter-from, .modal-leave-to { opacity: 0; }
</style>
