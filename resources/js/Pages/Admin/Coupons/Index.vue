<script setup>
/**
 * Admin Coupons Index - Premium Design (SPA Compatible)
 * Redesigned with Newsletter-style glassmorphism and animations
 */
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { gsap } from 'gsap';
import AdminToast from '@/components/Admin/AdminToast.vue';
import DeleteModal from '@/components/Admin/DeleteModal.vue';
import PremiumSearch from '@/components/Admin/PremiumSearch.vue';
import TableSkeleton from '@/components/Admin/TableSkeleton.vue';
import PageTransition from '@/components/Admin/PageTransition.vue';
import PremiumPagination from '@/components/Admin/PremiumPagination.vue';
import { 
    Ticket, Plus, Edit, Trash2, ToggleLeft, ToggleRight, Percent, CircleDollarSign, 
    Users, Calendar, ChevronLeft, ChevronRight, Loader2, Sparkles, CheckCircle,
    XCircle, Clock, Tag, Gift, TrendingUp
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state - fetched from API
const coupons = ref({ data: [], total: 0 });
const loading = ref(true);
const search = ref('');

// Component refs
const toast = ref(null);
const deleteModal = ref(null);
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.search) queryParams.append('search', route.query.search);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);
        
        const response = await fetch(`/admin/coupons/api/list?${queryParams.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        coupons.value = data.coupons || { data: [] };
        search.value = route.query.search || '';
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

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

watch(() => route.query, () => {
    if (route.path === '/admin/coupons') fetchData();
}, { deep: true });

let searchTimeout;
watch(search, () => { 
    clearTimeout(searchTimeout); 
    searchTimeout = setTimeout(() => {
        router.push({
            path: '/admin/coupons',
            query: {
                search: search.value || undefined,
                per_page: route.query.per_page || undefined
            }
        });
    }, 300); 
});

// Pagination handlers
const handlePageChange = (page) => {
    router.push({
        path: '/admin/coupons',
        query: { ...route.query, page }
    });
};

const handlePerPageChange = (perPage) => {
    router.push({
        path: '/admin/coupons',
        query: { ...route.query, per_page: perPage, page: 1 }
    });
};

const confirmDelete = (c) => { 
    deleteModal.value?.open({ id: c.id, name: c.code }); 
};

const handleDelete = async (item) => {
    try {
        const response = await fetch(`/admin/coupons/${item.id}`, {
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
            toast.value?.deleted('Kupon berhasil dihapus');
            await fetchData();
        } else {
            toast.value?.error('Gagal menghapus kupon');
        }
    } catch (err) {
        deleteModal.value?.forceClose();
        toast.value?.error('Terjadi kesalahan');
    }
};

const toggleActive = async (coupon) => {
    try {
        const response = await fetch(`/admin/coupons/${coupon.id}/toggle`, {
            method: 'POST',
            headers: { 
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        if (response.ok) {
            toast.value?.updated(coupon.is_active ? 'Kupon dinonaktifkan' : 'Kupon diaktifkan');
            await fetchData();
        }
    } catch (err) {
        toast.value?.error('Terjadi kesalahan');
    }
};

const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';
const formatCurrency = (v) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v);

const stats = computed(() => ({
    total: coupons.value?.total || coupons.value?.data?.length || 0,
    active: coupons.value?.data?.filter(c => c.is_active).length || 0,
    expired: coupons.value?.data?.filter(c => c.end_date && new Date(c.end_date) < new Date()).length || 0
}));

const isExpired = (coupon) => coupon.end_date && new Date(coupon.end_date) < new Date();
</script>

<template>
    <PageTransition type="slideUp">
    <div class="min-h-screen space-y-5">
        <!-- Loading State with TableSkeleton -->
        <TableSkeleton v-if="loading" :rows="5" />

        <template v-else>
            <!-- Premium Header with Glassmorphism -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                    <div class="absolute top-1/2 left-1/3 w-40 h-40 bg-white/5 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <Tag class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Manajemen Kupon</h1>
                                <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">{{ stats.total }} Total</span>
                            </div>
                            <p class="text-emerald-100/80 text-xs">Kelola kode diskon dan promo untuk pengunjung</p>
                        </div>
                    </div>
                    
                    <RouterLink to="/admin/coupons/create" class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-emerald-600 text-xs font-bold hover:bg-emerald-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                        <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform duration-300" />
                        <span>Buat Kupon</span>
                        <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                    </RouterLink>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-3 gap-3">
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-emerald-500/10 to-transparent rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30">
                            <Gift class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ stats.total }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Total Kupon</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-500/10 to-transparent rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30">
                            <CheckCircle class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-emerald-600">{{ stats.active }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Aktif</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-red-500/10 to-transparent rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-red-500 to-rose-600 shadow-lg shadow-red-500/30">
                            <Clock class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-red-600">{{ stats.expired }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Expired</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search & Filters -->
            <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
                <div class="max-w-md">
                    <PremiumSearch v-model="search" placeholder="Cari kode atau nama kupon..." />
                </div>
            </div>

            <!-- Table -->
            <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Kode</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Diskon</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Penggunaan</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Periode</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="coupon in coupons.data" :key="coupon.id" class="table-row group hover:bg-gradient-to-r hover:from-emerald-50/50 hover:to-teal-50/30 transition-all duration-200">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm">
                                            <Tag class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-900 font-mono text-sm">{{ coupon.code }}</p>
                                            <p class="text-[10px] text-gray-500">{{ coupon.name }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div :class="['w-8 h-8 rounded-lg flex items-center justify-center', coupon.discount_type === 'percentage' ? 'bg-blue-100 text-blue-600' : 'bg-amber-100 text-amber-600']">
                                            <Percent v-if="coupon.discount_type === 'percentage'" class="w-4 h-4" />
                                            <CircleDollarSign v-else class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-900 text-sm">{{ coupon.discount_type === 'percentage' ? coupon.discount_value + '%' : formatCurrency(coupon.discount_value) }}</p>
                                            <p v-if="coupon.max_discount" class="text-[10px] text-gray-500">Max: {{ formatCurrency(coupon.max_discount) }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <Users class="w-3.5 h-3.5 text-gray-400" />
                                        <span class="font-bold text-gray-900 text-sm">{{ coupon.usages_count || 0 }}</span>
                                        <span v-if="coupon.usage_limit" class="text-gray-400 text-xs">/ {{ coupon.usage_limit }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5 text-xs text-gray-600">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ formatDate(coupon.start_date) }}</span>
                                        <span class="text-gray-400">-</span>
                                        <span>{{ formatDate(coupon.end_date) }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button @click="toggleActive(coupon)" 
                                        :class="['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold transition-all', 
                                            isExpired(coupon) ? 'bg-gray-100 text-gray-500 cursor-not-allowed' :
                                            coupon.is_active ? 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-sm hover:shadow-md' : 'bg-gray-100 text-gray-600 hover:bg-gray-200']"
                                        :disabled="isExpired(coupon)">
                                        <component :is="isExpired(coupon) ? Clock : (coupon.is_active ? CheckCircle : XCircle)" class="w-3 h-3" />
                                        {{ isExpired(coupon) ? 'Expired' : (coupon.is_active ? 'Aktif' : 'Nonaktif') }}
                                    </button>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        <RouterLink :to="`/admin/coupons/${coupon.id}`" class="p-2 rounded-lg text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 transition-all duration-200">
                                            <TrendingUp class="w-4 h-4" />
                                        </RouterLink>
                                        <RouterLink :to="`/admin/coupons/${coupon.id}/edit`" class="p-2 rounded-lg text-gray-400 hover:text-amber-600 hover:bg-amber-50 transition-all duration-200">
                                            <Edit class="w-4 h-4" />
                                        </RouterLink>
                                        <button @click="confirmDelete(coupon)" class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-all duration-200">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <tr v-if="!coupons.data?.length">
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                                            <Tag class="w-8 h-8 text-gray-400" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada kupon</p>
                                        <p class="text-xs text-gray-400">Buat kupon baru untuk memberikan diskon</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Premium Pagination -->
                <PremiumPagination
                    v-if="coupons.total > 0"
                    :currentPage="coupons.current_page || 1"
                    :lastPage="coupons.last_page || 1"
                    :from="coupons.from || 0"
                    :to="coupons.to || 0"
                    :total="coupons.total || 0"
                    :perPage="coupons.per_page || 10"
                    itemName="kupon"
                    theme="emerald"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                />
            </div>
        </template>

        <!-- Reusable Components -->
        <DeleteModal 
            ref="deleteModal" 
            title="Hapus Kupon" 
            description="Apakah Anda yakin ingin menghapus kupon ini?"
            itemType="Kupon"
            warningMessage="Kupon akan dihapus secara permanen."
            @confirm="handleDelete"
        />
        <AdminToast ref="toast" />
    </div>
    </PageTransition>
</template>

<style scoped>
.modal-enter-active, .modal-leave-active { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
.modal-enter-from, .modal-leave-to { opacity: 0; }
</style>
