<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import AdminToast from '@/components/Admin/AdminToast.vue';
import PremiumPagination from '@/components/Admin/PremiumPagination.vue';
import DeleteModal from '@/components/Admin/DeleteModal.vue';
import TableSkeleton from '@/components/Admin/TableSkeleton.vue';
import { usePageLoading } from '@/composables/usePageLoading';
import { useAuthStore } from '@/stores/auth';
import { gsap } from 'gsap';
import { 
    Plus, Search, Edit, Trash2, Eye, Flower2, Star, 
    Filter, ChevronLeft, ChevronRight, CheckCircle, XCircle, 
    Copy, Sparkles, TrendingUp, Loader2, List, ChevronDown, Sprout 
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();
const { startLoading, finishLoading, queueAnimation } = usePageLoading();

// Data state
const flora = ref({ data: [], total: 0 });
const filters = ref({});
const loading = ref(true);
const error = ref(null);
const authStore = useAuthStore();

// UI state
const search = ref('');
const status = ref('');
const selectedIds = ref([]);
const selectAll = ref(false);
const showStatusDropdown = ref(false);

const statusOptions = [
    { value: '', label: 'Semua Status', icon: List, color: 'text-gray-500', bg: 'bg-gray-100' },
    { value: 'active', label: 'Aktif', icon: CheckCircle, color: 'text-emerald-600', bg: 'bg-emerald-100' },
    { value: 'inactive', label: 'Nonaktif', icon: XCircle, color: 'text-red-500', bg: 'bg-red-100' }
];

const selectedStatus = computed(() => statusOptions.find(o => o.value === status.value) || statusOptions[0]);

const selectStatus = (val) => {
    status.value = val;
    showStatusDropdown.value = false;
};

// Category Filter State
const category = ref('');
const showCategoryDropdown = ref(false);
const categoryDropdownRef = ref(null);
const categoriesFromApi = ref({});

const categoryOptions = computed(() => {
    const opts = [
        { value: '', label: 'Semua Kategori', icon: Sprout, color: 'text-gray-500', bg: 'bg-gray-100' }
    ];
    
    // Map API categories provided as object { slug: label }
    Object.entries(categoriesFromApi.value).forEach(([key, label]) => {
        let color = 'text-gray-600';
        let bg = 'bg-gray-100';
        if (key === 'langka') { color = 'text-amber-600'; bg = 'bg-amber-100'; }
        if (key === 'endemik') { color = 'text-purple-600'; bg = 'bg-purple-100'; }
        if (key === 'umum') { color = 'text-green-600'; bg = 'bg-green-100'; }
        
        opts.push({ value: key, label: label, icon: Sprout, color, bg });
    });
    
    return opts;
});

const selectedCategoryDisplay = computed(() => categoryOptions.value.find(o => o.value === category.value) || categoryOptions.value[0]);

const selectCategory = (val) => {
    category.value = val;
    showCategoryDropdown.value = false;
};

// Close dropdown on outside click
const dropdownRef = ref(null);
const handleClickOutside = (e) => {
    if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
        showStatusDropdown.value = false;
    }
    if (categoryDropdownRef.value && !categoryDropdownRef.value.contains(e.target)) {
        showCategoryDropdown.value = false;
    }
};

// Component refs
const toast = ref(null);
const deleteModal = ref(null);
let ctx;

// Fetch data from API
const fetchData = async (isInitial = false) => {
    loading.value = true;
    error.value = null;
    if (isInitial) startLoading(); 
    try {
        const queryParams = new URLSearchParams();
        if (route.query.search) queryParams.append('search', route.query.search);
        if (route.query.status) queryParams.append('status', route.query.status);
        if (route.query.category) queryParams.append('category', route.query.category);
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);
        
        const response = await fetch(`/admin/flora/api/list?${queryParams.toString()}`, {
            headers: { 
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Failed to fetch flora');
        
        const data = await response.json();
        flora.value = data.flora || { data: [] };
        filters.value = data.filters || {};
        search.value = data.filters?.search || '';
        status.value = data.filters?.status || '';
        category.value = data.filters?.category || '';
        categoriesFromApi.value = data.categories || {};
    } catch (err) {
        console.error('Error fetching flora:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
        if (isInitial) finishLoading(); 
        queueAnimation(() => animateElements());
    }
};

// GSAP Animations
const animateElements = () => {
    if (ctx) ctx.revert();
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
};

onBeforeUnmount(() => { 
    if (ctx) ctx.revert(); 
    document.removeEventListener('click', handleClickOutside);
});

// Watch route changes
watch(() => route.query, () => {
    if (route.path === '/admin/flora') fetchData();
}, { deep: true });

// Mount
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
                else if (type === 'error') toast.value?.error(message);
                else toast.value?.success(message);
            }, 500);
        } catch (e) {}
        sessionStorage.removeItem('flash_toast');
    }
});

// Search debounce
let searchTimeout;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 500);
});

watch(status, () => applyFilters());
watch(category, () => applyFilters());

const applyFilters = () => {
    router.push({ 
        path: '/admin/flora', 
        query: { 
            search: search.value || undefined, 
            status: status.value || undefined,
            category: category.value || undefined,
            per_page: route.query.per_page || undefined
        } 
    });
};

// Pagination handlers
const handlePageChange = (page) => {
    router.push({ path: '/admin/flora', query: { ...route.query, page } });
};

const handlePerPageChange = (perPage) => {
    router.push({ path: '/admin/flora', query: { ...route.query, per_page: perPage, page: 1 } });
};

const toggleSelectAll = () => {
    selectedIds.value = selectAll.value ? flora.value.data.map(d => d.id) : [];
};

const toggleSelect = (id) => {
    const index = selectedIds.value.indexOf(id);
    if (index > -1) selectedIds.value.splice(index, 1);
    else selectedIds.value.push(id);
};

const confirmDelete = (item) => {
    deleteModal.value?.open({ id: item.id, name: item.name });
};

const handleDelete = async (item) => {
    try {
        const response = await fetch(`/admin/flora/${item.id}`, {
            method: 'DELETE',
            headers: { 
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        deleteModal.value?.forceClose();
        
        if (!response.ok) {
            const error = await response.json().catch(() => ({}));
            setTimeout(() => toast.value?.error(error.message || 'Gagal menghapus flora'), 650);
            return;
        }
        
        await fetchData();
        setTimeout(() => toast.value?.deleted('Flora berhasil dihapus'), 500);
    } catch (err) {
        deleteModal.value?.forceClose();
        setTimeout(() => toast.value?.error('Terjadi kesalahan saat menghapus'), 500);
    }
};

const bulkDelete = async () => {
    if (selectedIds.value.length === 0) return;
    if (!confirm(`Hapus ${selectedIds.value.length} flora?`)) return;
    try {
        const response = await fetch('/admin/flora/bulk-delete', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json', 
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: JSON.stringify({ ids: selectedIds.value })
        });

        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            throw new Error(data.message || 'Gagal menghapus flora.');
        }

        toast.value?.deleted(`${selectedIds.value.length} flora berhasil dihapus`);
        selectedIds.value = [];
        await fetchData();
    } catch (err) {
        toast.value?.error(err.message || 'Gagal menghapus flora');
    }
};

const toggleActive = async (item) => {
    await fetch(`/admin/flora/${item.id}/toggle-active`, { 
        method: 'POST', 
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        credentials: 'include'
    });
    toast.value?.updated(item.is_active ? 'Flora dinonaktifkan' : 'Flora diaktifkan');
    await fetchData();
};

const toggleFeatured = async (item) => {
    await fetch(`/admin/flora/${item.id}/toggle-featured`, { 
        method: 'POST', 
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        credentials: 'include'
    });
    toast.value?.updated(item.is_featured ? 'Dihapus dari unggulan' : 'Ditambahkan ke unggulan');
    await fetchData();
};

const duplicate = async (item) => {
    const res = await fetch(`/admin/flora/${item.id}/duplicate`, { 
        method: 'POST', 
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        credentials: 'include'
    });
    const data = await res.json();
    toast.value?.created('Flora berhasil diduplikasi');
    if (data.redirect) {
        const url = new URL(data.redirect, window.location.origin);
        router.push(url.pathname);
    }
};

const getCategoryLabel = (cat) => ({ umum: 'Umum', langka: 'Langka', endemik: 'Endemik' }[cat] || cat || 'Umum');
const getCategoryClass = (cat) => ({ umum: 'bg-green-100 text-green-700', langka: 'bg-amber-100 text-amber-700', endemik: 'bg-purple-100 text-purple-700' }[cat] || 'bg-gray-100 text-gray-700');

// Stats
const totalFlora = computed(() => flora.value?.total || flora.value?.data?.length || 0);
const activeCount = computed(() => flora.value?.data?.filter(d => d.is_active).length || 0);
const featuredCount = computed(() => flora.value?.data?.filter(d => d.is_featured).length || 0);
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Premium Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-green-600 via-emerald-600 to-teal-600 p-6 shadow-2xl">
            <!-- Animated Background Elements -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute top-10 right-40 w-32 h-32 bg-teal-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                <div class="absolute bottom-10 left-1/3 w-24 h-24 bg-green-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 1s"></div>
            </div>
            
            <!-- Floating Particles -->
            <div class="absolute top-6 left-20 w-2 h-2 bg-white/30 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
            <div class="absolute top-12 right-32 w-1.5 h-1.5 bg-green-300/50 rounded-full animate-bounce" style="animation-delay: 0.4s"></div>
            <div class="absolute bottom-8 right-1/4 w-2 h-2 bg-white/40 rounded-full animate-bounce" style="animation-delay: 0.6s"></div>
            
            <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <Flower2 class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Flora</h1>
                            <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">
                                {{ totalFlora }} Total
                            </span>
                        </div>
                        <p class="text-green-100/80 text-xs">Kelola semua data flora dan konservasi</p>
                    </div>
                </div>
                
                <RouterLink 
                    v-if="authStore.hasPermission('manage-flora')"
                    to="/admin/flora/create"
                    class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-green-600 text-xs font-bold hover:bg-green-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg"
                >
                    <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform duration-300" />
                    <span>Tambah Flora</span>
                    <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                </RouterLink>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-green-100 to-emerald-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-green-500 to-emerald-600 shadow-lg shadow-green-500/30 group-hover:scale-110 transition-transform">
                        <Flower2 class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ totalFlora }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Total Flora</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-teal-100 to-blue-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-teal-500 to-blue-600 shadow-lg shadow-teal-500/30 group-hover:scale-110 transition-transform">
                        <CheckCircle class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ activeCount }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Flora Aktif</p>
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
                        <p class="text-xl font-black text-gray-900">{{ featuredCount }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Unggulan</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Card -->
        <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
            <div class="flex flex-col lg:flex-row gap-3 justify-between">
                <div class="flex flex-col sm:flex-row gap-3 flex-1">
                    <div class="relative flex-1 max-w-md group">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 group-focus-within:text-green-500 transition-colors" />
                        <input 
                            v-model="search"
                            type="text" 
                            placeholder="Cari flora berdasarkan nama atau nama ilmiah..."
                            class="w-full pl-10 pr-4 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50/50 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:bg-white transition-all duration-300"
                        />
                    </div>

                    <!-- Custom Dropdown: Category -->
                    <div class="relative" ref="categoryDropdownRef">
                        <button 
                            type="button"
                            @click="showCategoryDropdown = !showCategoryDropdown"
                            class="flex items-center gap-2 pl-3.5 pr-3 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50/50 outline-none hover:border-green-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:bg-white transition-all cursor-pointer min-w-[160px]"
                        >
                            <component :is="selectedCategoryDisplay.icon" :class="['w-4 h-4', selectedCategoryDisplay.color]" />
                            <span class="flex-1 text-left text-gray-700">{{ selectedCategoryDisplay.label }}</span>
                            <ChevronDown :class="['w-4 h-4 text-gray-400 transition-transform', showCategoryDropdown ? 'rotate-180' : '']" />
                        </button>
                        
                        <Transition
                            enter-active-class="transition ease-out duration-200"
                            enter-from-class="opacity-0 translate-y-1"
                            enter-to-class="opacity-100 translate-y-0"
                            leave-active-class="transition ease-in duration-150"
                            leave-from-class="opacity-100 translate-y-0"
                            leave-to-class="opacity-0 translate-y-1"
                        >
                            <div v-if="showCategoryDropdown" class="absolute top-full left-0 mt-1.5 w-full bg-white rounded-xl shadow-lg border border-gray-100 py-1.5 z-50 overflow-hidden">
                                <button
                                    v-for="opt in categoryOptions"
                                    :key="opt.value"
                                    @click="selectCategory(opt.value)"
                                    :class="[
                                        'w-full flex items-center gap-2.5 px-3.5 py-2.5 text-xs transition-all',
                                        category === opt.value 
                                            ? 'bg-green-50 text-green-700' 
                                            : 'text-gray-600 hover:bg-gray-50'
                                    ]"
                                >
                                    <div :class="['w-7 h-7 rounded-lg flex items-center justify-center', opt.bg]">
                                        <component :is="opt.icon" :class="['w-4 h-4', opt.color]" />
                                    </div>
                                    <span class="font-medium">{{ opt.label }}</span>
                                    <CheckCircle v-if="category === opt.value" class="w-4 h-4 text-green-500 ml-auto" />
                                </button>
                            </div>
                        </Transition>
                    </div>

                    <!-- Custom Dropdown: Status -->
                    <div class="relative" ref="dropdownRef">
                        <button 
                            type="button"
                            @click="showStatusDropdown = !showStatusDropdown"
                            class="flex items-center gap-2 pl-3.5 pr-3 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50/50 outline-none hover:border-green-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:bg-white transition-all cursor-pointer min-w-[160px]"
                        >
                            <component :is="selectedStatus.icon" :class="['w-4 h-4', selectedStatus.color]" />
                            <span class="flex-1 text-left text-gray-700">{{ selectedStatus.label }}</span>
                            <ChevronDown :class="['w-4 h-4 text-gray-400 transition-transform', showStatusDropdown ? 'rotate-180' : '']" />
                        </button>
                        
                        <!-- Dropdown Menu -->
                        <Transition
                            enter-active-class="transition ease-out duration-200"
                            enter-from-class="opacity-0 translate-y-1"
                            enter-to-class="opacity-100 translate-y-0"
                            leave-active-class="transition ease-in duration-150"
                            leave-from-class="opacity-100 translate-y-0"
                            leave-to-class="opacity-0 translate-y-1"
                        >
                            <div v-if="showStatusDropdown" class="absolute top-full left-0 mt-1.5 w-full bg-white rounded-xl shadow-lg border border-gray-100 py-1.5 z-50 overflow-hidden">
                                <button
                                    v-for="opt in statusOptions"
                                    :key="opt.value"
                                    @click="selectStatus(opt.value)"
                                    :class="[
                                        'w-full flex items-center gap-2.5 px-3.5 py-2.5 text-xs transition-all',
                                        status === opt.value 
                                            ? 'bg-green-50 text-green-700' 
                                            : 'text-gray-600 hover:bg-gray-50'
                                    ]"
                                >
                                    <div :class="['w-7 h-7 rounded-lg flex items-center justify-center', opt.bg]">
                                        <component :is="opt.icon" :class="['w-4 h-4', opt.color]" />
                                    </div>
                                    <span class="font-medium">{{ opt.label }}</span>
                                    <CheckCircle v-if="status === opt.value" class="w-4 h-4 text-green-500 ml-auto" />
                                </button>
                            </div>
                        </Transition>
                    </div>
                </div>
                <button 
                    v-if="selectedIds.length > 0 && authStore.hasPermission('manage-flora')"
                    @click="bulkDelete"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-red-500 to-rose-600 text-white text-xs font-semibold hover:shadow-lg hover:-translate-y-0.5 transition-all"
                >
                    <Trash2 class="w-4 h-4" />
                    <span>Hapus ({{ selectedIds.length }})</span>
                </button>
            </div>
        </div>

        <!-- Table Skeleton Loading -->
        <TableSkeleton v-if="loading" :columns="6" :rows="5" :showCheckbox="true" />

        <!-- Table -->
        <div v-else-if="!error" class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3.5 text-left">
                                <input type="checkbox" v-model="selectAll" @change="toggleSelectAll" class="w-4 h-4 rounded border-gray-300 text-green-600 focus:ring-green-500 cursor-pointer">
                            </th>
                            <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Flora</th>
                            <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Kategori</th>
                            <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Unggulan</th>
                            <th class="px-4 py-3.5 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="item in flora.data" :key="item.id" class="table-row group hover:bg-gradient-to-r hover:from-green-50/50 hover:to-emerald-50/30 transition-all duration-200">
                            <td class="px-4 py-3">
                                <input type="checkbox" :checked="selectedIds.includes(item.id)" @change="toggleSelect(item.id)" class="w-4 h-4 rounded border-gray-300 text-green-600 focus:ring-green-500 cursor-pointer">
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="relative">
                                        <img :src="item.image_url || '/images/placeholder-no-image.svg'" class="w-24 aspect-video rounded-xl object-cover shadow-md ring-2 ring-gray-100 group-hover:ring-green-200 transition-all" @error="(e) => e.target.src='/images/placeholder-no-image.svg'">
                                        <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 rounded-md flex items-center justify-center shadow" v-if="item.images?.length > 1">
                                            <span class="text-[8px] text-white font-bold">{{ item.images.length - 1 }}</span>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900 group-hover:text-green-600 transition-colors">{{ item.name }}</p>
                                        <p class="text-xs text-gray-500 italic mt-0.5">{{ item.scientific_name || '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold', getCategoryClass(item.category)]">
                                    {{ getCategoryLabel(item.category) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button @click="toggleActive(item)" :class="['inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold transition-all', item.is_active ? 'bg-gradient-to-r from-green-500 to-emerald-600 text-white shadow-sm' : 'bg-gray-100 text-gray-500 hover:bg-gray-200']">
                                    <span :class="['w-1.5 h-1.5 rounded-full', item.is_active ? 'bg-white' : 'bg-gray-400']"></span>
                                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button @click="toggleFeatured(item)" :class="['p-2 rounded-lg transition-all', item.is_featured ? 'bg-amber-100 text-amber-600 hover:bg-amber-200 shadow-sm' : 'text-gray-300 hover:bg-gray-100 hover:text-gray-400']">
                                    <Star :class="['w-4 h-4', item.is_featured ? 'fill-amber-500' : '']" />
                                </button>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <!-- Show button now links to Admin Show page -->
                                    <RouterLink :to="`/admin/flora/${item.id}`" class="p-2 rounded-lg text-gray-400 hover:text-violet-600 hover:bg-violet-50 transition-all" title="Lihat Detail">
                                        <Eye class="w-4 h-4" />
                                    </RouterLink>
                                    <RouterLink v-if="authStore.hasPermission('manage-flora')" :to="`/admin/flora/${item.id}/edit`" class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-all" title="Edit">
                                        <Edit class="w-4 h-4" />
                                    </RouterLink>
                                    <button v-if="authStore.hasPermission('manage-flora')" @click="duplicate(item)" class="p-2 rounded-lg text-gray-400 hover:text-green-600 hover:bg-green-50 transition-all" title="Duplikat">
                                        <Copy class="w-4 h-4" />
                                    </button>
                                    <button v-if="authStore.hasPermission('manage-flora')" @click="confirmDelete(item)" class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-all" title="Hapus">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Empty State -->
                        <tr v-if="!flora.data?.length">
                            <td colspan="6" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                                        <Sprout class="w-8 h-8 text-gray-400" />
                                    </div>
                                    <p class="text-sm font-semibold text-gray-600 mb-1">Belum Ada Flora</p>
                                    <p class="text-xs text-gray-400 mb-4">Mulai tambahkan data flora pertama</p>
                                    <RouterLink to="/admin/flora/create" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl text-xs font-semibold hover:shadow-lg transition-all">
                                        <Plus class="w-4 h-4" />Tambah Flora
                                    </RouterLink>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Premium Pagination -->
            <PremiumPagination
                v-if="flora.total > 0"
                :currentPage="flora.current_page || 1"
                :lastPage="flora.last_page || 1"
                :from="flora.from || 0"
                :to="flora.to || 0"
                :total="flora.total || 0"
                :perPage="flora.per_page || 10"
                itemName="flora"
                theme="emerald"
                @page-change="handlePageChange"
                @per-page-change="handlePerPageChange"
            />
        </div>

        <!-- Error State -->
        <div v-if="error" class="rounded-xl bg-white shadow-lg border border-red-100 p-8 text-center">
            <div class="flex flex-col items-center">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-red-100 to-rose-100 flex items-center justify-center mb-4">
                    <XCircle class="w-8 h-8 text-red-500" />
                </div>
                <p class="text-sm font-semibold text-gray-900 mb-1">Gagal Memuat Data</p>
                <p class="text-xs text-gray-500 mb-4">{{ error }}</p>
                <button @click="fetchData" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl text-xs font-semibold hover:shadow-lg transition-all">
                    Coba Lagi
                </button>
            </div>
        </div>

        <!-- Components -->
        <DeleteModal 
            ref="deleteModal" 
            title="Hapus Flora" 
            description="Apakah Anda yakin ingin menghapus flora ini?"
            itemType="Flora"
            warningMessage="Data flora termasuk gambar dan semua informasi terkait akan dihapus secara permanen."
            @confirm="handleDelete"
        />
        <AdminToast ref="toast" />
    </div>
</template>
