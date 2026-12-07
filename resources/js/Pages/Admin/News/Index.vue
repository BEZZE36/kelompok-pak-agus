<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import AdminToast from '@/components/Admin/AdminToast.vue';
import DeleteModal from '@/components/Admin/DeleteModal.vue';
import TableSkeleton from '@/components/Admin/TableSkeleton.vue';
import PremiumPagination from '@/components/Admin/PremiumPagination.vue';
import { usePageLoading } from '@/composables/usePageLoading';
import { useAuthStore } from '@/stores/auth';
import { gsap } from 'gsap';
import { 
    Newspaper, Plus, Search, Grid3X3, List, Eye, Edit, Trash2, 
    ChevronLeft, ChevronRight, Star, Clock, RotateCcw, Loader2,
    CheckCircle, XCircle, Sparkles, ChevronDown
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();
const { startLoading, finishLoading, queueAnimation } = usePageLoading();

// Data state
const news = ref({ data: [], total: 0 });
const loading = ref(true);
const error = ref(null);
const authStore = useAuthStore();

// Filters
const search = ref('');
const status = ref('');
const viewMode = ref(typeof localStorage !== 'undefined' ? localStorage.getItem('newsView') || 'grid' : 'grid');
const showStatusDropdown = ref(false);

const statusOptions = [
    { value: '', label: 'Semua Status', icon: List, color: 'text-gray-500', bg: 'bg-gray-100' },
    { value: 'published', label: 'Terpublikasi', icon: CheckCircle, color: 'text-emerald-600', bg: 'bg-emerald-100' },
    { value: 'draft', label: 'Draft', icon: XCircle, color: 'text-gray-500', bg: 'bg-gray-100' }
];

const selectedStatus = computed(() => statusOptions.find(o => o.value === status.value) || statusOptions[0]);

// Component refs
const toast = ref(null);
const deleteModal = ref(null);
const dropdownRef = ref(null);
let ctx;

const handleClickOutside = (e) => {
    if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
        showStatusDropdown.value = false;
    }
};

let newsAbortController = null;

// Fetch data
const fetchData = async (isInitial = false) => {
    if (newsAbortController) {
        newsAbortController.abort();
    }
    newsAbortController = new AbortController();

    loading.value = true;
    error.value = null;
    if (isInitial) startLoading();
    try {
        const queryParams = new URLSearchParams();
        if (route.query.search) queryParams.append('search', route.query.search);
        if (route.query.status) queryParams.append('status', route.query.status);
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);
        
        const response = await fetch(`/admin/news/api/list?${queryParams.toString()}`, {
            signal: newsAbortController.signal,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Gagal memuat berita.');
        
        const data = await response.json();
        news.value = data.news || { data: [] };
        search.value = route.query.search || '';
        status.value = route.query.status || '';
    } catch (err) {
        if (err.name !== 'AbortError') {
            console.error(err);
            error.value = err.message || 'Gagal memuat berita.';
        }
    } finally {
        loading.value = false;
        if (isInitial) finishLoading();
        queueAnimation(() => animateElements());
    }
};

// Animations
const animateElements = () => {
    if (ctx) ctx.revert();
    ctx = gsap.context(() => {
        gsap.fromTo('.stat-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
        gsap.fromTo('.news-card', 
            { opacity: 0, y: 20 }, 
            { opacity: 1, y: 0, duration: 0.4, stagger: 0.05, delay: 0.3, ease: 'power2.out' }
        );
        gsap.fromTo('.table-row', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.05, delay: 0.3, ease: 'power2.out' }
        );
    });
};

onMounted(() => {
    fetchData(true);
    document.addEventListener('click', handleClickOutside);
    const flashToast = sessionStorage.getItem('flash_toast');
    if (flashToast) {
        try {
            const { type, message } = JSON.parse(flashToast);
            setTimeout(() => {
                if (type === 'created') toast.value?.created(message);
                else if (type === 'updated') toast.value?.updated(message);
                else if (type === 'deleted') toast.value?.deleted(message);
                else toast.value?.success(message);
            }, 500);
        } catch (e) {}
        sessionStorage.removeItem('flash_toast');
    }
});

onBeforeUnmount(() => { 
    if (ctx) ctx.revert(); 
    if (newsAbortController) newsAbortController.abort();
    document.removeEventListener('click', handleClickOutside);
});

watch(() => route.query, () => {
    if (route.path === '/admin/news') fetchData();
}, { deep: true });

let searchTimeout;
watch(search, () => { 
    clearTimeout(searchTimeout); 
    searchTimeout = setTimeout(() => applyFilters(), 350); 
});

const applyFilters = () => {
    router.push({ 
        path: '/admin/news', 
        query: { 
            search: search.value || undefined,
            status: status.value || undefined,
            per_page: route.query.per_page || undefined
        } 
    });
};

// Pagination handlers
const handlePageChange = (page) => {
    router.push({
        path: '/admin/news',
        query: { ...route.query, page }
    });
};

const handlePerPageChange = (perPage) => {
    router.push({
        path: '/admin/news',
        query: { ...route.query, per_page: perPage, page: 1 }
    });
};

const selectStatus = (val) => {
    status.value = val;
    showStatusDropdown.value = false;
    applyFilters();
};

const resetFilters = () => { search.value = ''; status.value = ''; applyFilters(); };
const setView = (m) => {
    viewMode.value = m;
    if (typeof localStorage !== 'undefined') localStorage.setItem('newsView', m);
};

const confirmDelete = (item) => { deleteModal.value?.open({ id: item.id, name: item.title }); };

const handleDelete = async (item) => {
    try {
        const response = await fetch(`/admin/news/${item.id}`, {
            method: 'DELETE',
            headers: { 
                'Accept': 'application/json', 
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 
                'X-Requested-With': 'XMLHttpRequest' 
            },
            credentials: 'include'
        });
        
        deleteModal.value?.forceClose();
        
        if (!response.ok) {
            setTimeout(() => toast.value?.error('Gagal menghapus berita'), 650);
            return;
        }
        
        await fetchData();
        setTimeout(() => toast.value?.deleted('Berita berhasil dihapus'), 500);
    } catch (err) {
        deleteModal.value?.forceClose();
        setTimeout(() => toast.value?.error('Terjadi kesalahan'), 500);
    }
};

const stats = computed(() => ({
    total: news.value?.total || 0,
    published: news.value?.data?.filter(a => a.is_published).length || 0,
    featured: news.value?.data?.filter(a => a.is_featured).length || 0
}));

const formatDate = (date) => date ? new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Premium Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-sky-500 via-cyan-500 to-teal-500 p-6 shadow-2xl">
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute top-10 right-40 w-32 h-32 bg-teal-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
            </div>
            
            <div class="absolute top-6 left-20 w-2 h-2 bg-white/30 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
            <div class="absolute top-12 right-32 w-1.5 h-1.5 bg-cyan-300/50 rounded-full animate-bounce" style="animation-delay: 0.4s"></div>
            
            <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <Newspaper class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Manajemen Berita</h1>
                            <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">
                                {{ stats.total }} Total
                            </span>
                        </div>
                        <p class="text-cyan-100/80 text-xs">Kelola berita dan update terkini</p>
                    </div>
                </div>
                
                <RouterLink 
                    v-if="authStore.hasPermission('manage-news')"
                    to="/admin/news/create"
                    class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-sky-600 text-xs font-bold hover:bg-sky-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg"
                >
                    <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform duration-300" />
                    <span>Tulis Berita Baru</span>
                    <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                </RouterLink>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-sky-100 to-cyan-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 shadow-lg shadow-sky-500/30 group-hover:scale-110 transition-transform">
                        <Newspaper class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.total }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Total Berita</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30 group-hover:scale-110 transition-transform">
                        <Eye class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.published }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Terpublikasi</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 col-span-2 lg:col-span-1">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-amber-100 to-yellow-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-yellow-600 shadow-lg shadow-amber-500/30 group-hover:scale-110 transition-transform">
                        <Star class="w-5 h-5 text-white fill-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.featured }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Headline</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Card -->
        <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
            <div class="flex flex-wrap gap-3 items-center">
                <div class="relative flex-1 min-w-[200px] max-w-md group">
                    <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 group-focus-within:text-sky-500 transition-colors" />
                    <input 
                        v-model="search" 
                        type="text" 
                        placeholder="Cari berita..."
                        class="w-full pl-10 pr-4 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50/50 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:bg-white transition-all"
                    >
                </div>
                
                <!-- Custom Status Dropdown -->
                <div class="relative" ref="dropdownRef">
                    <button 
                        type="button"
                        @click="showStatusDropdown = !showStatusDropdown"
                        class="flex items-center gap-2 pl-3.5 pr-3 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50/50 outline-none hover:border-sky-300 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:bg-white transition-all cursor-pointer min-w-[150px]"
                    >
                        <component :is="selectedStatus.icon" :class="['w-4 h-4', selectedStatus.color]" />
                        <span class="flex-1 text-left text-gray-700">{{ selectedStatus.label }}</span>
                        <ChevronDown :class="['w-4 h-4 text-gray-400 transition-transform', showStatusDropdown ? 'rotate-180' : '']" />
                    </button>
                    
                    <Transition
                        enter-active-class="transition ease-out duration-200"
                        enter-from-class="opacity-0 translate-y-1"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition ease-in duration-150"
                        leave-from-class="opacity-100 translate-y-0"
                        leave-to-class="opacity-0 translate-y-1"
                    >
                        <div v-if="showStatusDropdown" class="absolute top-full left-0 mt-1.5 w-full bg-white rounded-xl shadow-lg border border-gray-100 py-1.5 z-50">
                            <button
                                v-for="opt in statusOptions"
                                :key="opt.value"
                                @click="selectStatus(opt.value)"
                                :class="[
                                    'w-full flex items-center gap-2.5 px-3.5 py-2.5 text-xs transition-all',
                                    status === opt.value ? 'bg-sky-50 text-sky-700' : 'text-gray-600 hover:bg-gray-50'
                                ]"
                            >
                                <div :class="['w-7 h-7 rounded-lg flex items-center justify-center', opt.bg]">
                                    <component :is="opt.icon" :class="['w-4 h-4', opt.color]" />
                                </div>
                                <span class="font-medium">{{ opt.label }}</span>
                                <CheckCircle v-if="status === opt.value" class="w-4 h-4 text-sky-500 ml-auto" />
                            </button>
                        </div>
                    </Transition>
                </div>
                
                <button v-if="search || status" @click="resetFilters"
                    class="px-4 py-2.5 bg-gray-100 text-gray-700 font-medium text-xs rounded-xl hover:bg-gray-200 transition-colors flex items-center gap-2">
                    <RotateCcw class="w-4 h-4" />Reset
                </button>
                
                <div class="flex gap-1 border border-gray-200 rounded-xl p-1 ml-auto">
                    <button @click="setView('grid')" :class="['p-2 rounded-lg transition-colors', viewMode === 'grid' ? 'bg-sky-100 text-sky-600' : 'text-gray-400 hover:text-gray-600']">
                        <Grid3X3 class="w-4 h-4" />
                    </button>
                    <button @click="setView('list')" :class="['p-2 rounded-lg transition-colors', viewMode === 'list' ? 'bg-sky-100 text-sky-600' : 'text-gray-400 hover:text-gray-600']">
                        <List class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Loading Skeleton -->
        <TableSkeleton v-if="loading" :columns="4" :rows="6" />

        <!-- Error State -->
        <div v-else-if="error" class="rounded-xl border border-red-100 bg-white p-8 text-center shadow-lg">
            <div class="flex flex-col items-center">
                <XCircle class="mb-3 h-12 w-12 text-red-500" />
                <p class="mb-1 text-sm font-bold text-gray-900">Gagal memuat berita</p>
                <p class="mb-4 text-xs text-gray-500">{{ error }}</p>
                <button type="button" class="inline-flex items-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-700" @click="fetchData">
                    <RotateCcw class="h-3.5 w-3.5" />Coba lagi
                </button>
            </div>
        </div>

        <!-- Grid View -->
        <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
            <div v-for="item in news.data" :key="item.id"
                class="news-card bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden group hover:shadow-xl transition-all hover:-translate-y-1">
                <div class="aspect-video bg-gray-100 relative overflow-hidden">
                    <img :src="item.image_url" :alt="item.title" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" @error="(e) => e.target.src='/images/placeholder-no-image.svg'">
                    <div class="absolute top-3 left-3 flex gap-2">
                        <span v-if="item.is_featured" class="px-2 py-1 bg-amber-500 text-white text-[10px] font-bold rounded-lg flex items-center gap-1">
                            <Star class="w-3 h-3 fill-white" />Headline
                        </span>
                        <span :class="['px-2 py-1 text-[10px] font-bold rounded-lg', item.is_published ? 'bg-emerald-500 text-white' : 'bg-gray-500 text-white']">
                            {{ item.is_published ? 'Published' : 'Draft' }}
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <h3 class="text-sm font-bold text-gray-900 line-clamp-2 mb-2 group-hover:text-sky-600 transition-colors">{{ item.title }}</h3>
                    <p class="text-[10px] text-gray-500 flex items-center gap-1"><Clock class="w-3 h-3" />{{ formatDate(item.published_at) }}</p>
                    <div class="flex items-center justify-end gap-1 mt-3 pt-3 border-t border-gray-100">
                        <RouterLink v-if="authStore.hasPermission('manage-news')" :to="`/admin/news/${item.id}/edit`" class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                            <Edit class="w-4 h-4" />
                        </RouterLink>
                        <button v-if="authStore.hasPermission('manage-news')" @click="confirmDelete(item)" class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                            <Trash2 class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Empty State -->
            <div v-if="!news.data?.length" class="col-span-full py-16 text-center">
                <div class="flex flex-col items-center">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                        <Newspaper class="w-8 h-8 text-gray-400" />
                    </div>
                    <p class="text-sm font-semibold text-gray-600 mb-1">Tidak ada berita</p>
                    <p class="text-xs text-gray-400 mb-4">Mulai tulis berita pertama</p>
                    <RouterLink to="/admin/news/create" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-sky-500 to-cyan-600 text-white rounded-xl text-xs font-semibold hover:shadow-lg transition-all">
                        <Plus class="w-4 h-4" />Tulis Berita
                    </RouterLink>
                </div>
            </div>
        </div>

        <!-- List View -->
        <div v-else class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Berita</th>
                        <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Tanggal</th>
                        <th class="px-4 py-3.5 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="item in news.data" :key="item.id" class="table-row group hover:bg-gradient-to-r hover:from-sky-50/50 hover:to-cyan-50/30 transition-all">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img :src="item.image_url" class="w-16 h-10 rounded-lg object-cover ring-2 ring-gray-100 group-hover:ring-sky-200 transition-all" @error="(e) => e.target.src='/images/placeholder-no-image.svg'">
                                <div>
                                    <p class="text-xs font-bold text-gray-900 line-clamp-1 group-hover:text-sky-600 transition-colors">{{ item.title }}</p>
                                    <p class="text-[10px] text-gray-500 line-clamp-1">{{ item.excerpt }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span :class="['inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold', item.is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600']">
                                <span :class="['w-1.5 h-1.5 rounded-full', item.is_published ? 'bg-emerald-500' : 'bg-gray-400']"></span>
                                {{ item.is_published ? 'Published' : 'Draft' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ formatDate(item.published_at) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <RouterLink v-if="authStore.hasPermission('manage-news')" :to="`/admin/news/${item.id}/edit`" class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                    <Edit class="w-4 h-4" />
                                </RouterLink>
                                <button v-if="authStore.hasPermission('manage-news')" @click="confirmDelete(item)" class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            </div>
        </div>

        <!-- Premium Pagination -->
        <PremiumPagination
            v-if="!error && news.total > 0"
            :currentPage="news.current_page || 1"
            :lastPage="news.last_page || 1"
            :from="news.from || 0"
            :to="news.to || 0"
            :total="news.total || 0"
            :perPage="news.per_page || 10"
            itemName="berita"
            theme="blue"
            @page-change="handlePageChange"
            @per-page-change="handlePerPageChange"
        />

        <!-- Components -->
        <DeleteModal 
            ref="deleteModal" 
            title="Hapus Berita" 
            description="Apakah Anda yakin ingin menghapus berita ini?"
            itemType="Berita"
            warningMessage="Berita termasuk semua komentar terkait akan dihapus secara permanen."
            @confirm="handleDelete"
        />
        <AdminToast ref="toast" />
    </div>
</template>
