<script setup>
/**
 * Admin Tickets Index - Premium Design (SPA Compatible)
 * Redesigned with Newsletter-style glassmorphism and animations
 */
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import AdminToast from '@/components/Admin/AdminToast.vue';
import PremiumSearch from '@/components/Admin/PremiumSearch.vue';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import PremiumPagination from '@/components/Admin/PremiumPagination.vue';
import TableSkeleton from '@/components/Admin/TableSkeleton.vue';
import PageTransition from '@/components/Admin/PageTransition.vue';
import { 
    Ticket, QrCode, Calendar, Check, Clock, XCircle, Eye, ChevronLeft, ChevronRight, 
    RotateCcw, Loader2, Sparkles, CheckCircle, Users, MapPin, AlertTriangle
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state - fetched from API
const tickets = ref({ data: [], total: 0 });
const todayStats = ref({ total: 0, validated: 0, pending: 0 });
const loading = ref(true);
const error = ref(null);

// UI state
const search = ref('');
const status = ref('');
const date = ref('');

// Component refs
const toast = ref(null);
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.search) queryParams.append('search', route.query.search);
        if (route.query.status) queryParams.append('status', route.query.status);
        if (route.query.date) queryParams.append('date', route.query.date);
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);
        
        const response = await fetch(`/admin/tickets/api/list?${queryParams.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Gagal memuat data tiket.');

        const data = await response.json();
        tickets.value = data.tickets || { data: [] };
        todayStats.value = data.todayStats || { total: 0, validated: 0, pending: 0 };
        search.value = route.query.search || '';
        status.value = route.query.status || '';
        date.value = route.query.date || '';
    } catch (err) {
        console.error(err);
        error.value = err.message || 'Gagal memuat data tiket.';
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
    if (route.path === '/admin/tickets') fetchData();
}, { deep: true });

let searchTimeout;
watch(search, () => { clearTimeout(searchTimeout); searchTimeout = setTimeout(() => applyFilters(), 300); });

const buildQuery = (params) => {
    const query = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') query.append(key, value);
    });
    return query.toString() ? `?${query.toString()}` : '';
};

const applyFilters = () => {
    router.push({
        path: '/admin/tickets',
        query: {
            search: search.value || undefined,
            status: status.value || undefined,
            date: date.value || undefined,
            per_page: route.query.per_page || undefined
        }
    });
};

const resetFilters = () => { search.value = ''; status.value = ''; date.value = ''; applyFilters(); };

const handlePageChange = (page) => {
    router.push({ path: '/admin/tickets', query: { ...route.query, page } });
};
const handlePerPageChange = (perPage) => {
    router.push({ path: '/admin/tickets', query: { ...route.query, per_page: perPage, page: 1 } });
};

const manualValidate = async (ticket) => {
    if (!confirm('Validasi tiket ini secara manual?')) return;
    try {
        const response = await fetch(`/admin/tickets/${ticket.id}/manual-validate`, {
            method: 'POST',
            headers: { 
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        if (response.ok) {
            toast.value?.success('Tiket berhasil divalidasi');
            await fetchData();
        } else {
            toast.value?.error('Gagal memvalidasi tiket');
        }
    } catch (err) {
        toast.value?.error('Terjadi kesalahan');
    }
};

const getStatusInfo = (s) => {
    const info = {
        valid: { label: 'Valid', class: 'from-emerald-500 to-teal-600 text-white', icon: CheckCircle },
        used: { label: 'Used', class: 'from-blue-500 to-indigo-600 text-white', icon: Check },
        expired: { label: 'Expired', class: 'from-gray-500 to-gray-600 text-white', icon: Clock },
        cancelled: { label: 'Cancelled', class: 'from-red-500 to-rose-600 text-white', icon: XCircle }
    };
    return info[s] || { label: s, class: 'from-gray-500 to-gray-600 text-white', icon: Ticket };
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const formatDateTime = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

// Computed dropdown options
const statusFilterOptions = computed(() => [
    { value: '', label: 'Semua Status' },
    { value: 'valid', label: 'Valid' },
    { value: 'used', label: 'Sudah Digunakan' },
    { value: 'expired', label: 'Expired' },
    { value: 'cancelled', label: 'Dibatalkan' }
]);
</script>

<template>
    <PageTransition type="slideUp">
    <div class="min-h-screen space-y-5">
        <!-- Loading State with TableSkeleton -->
        <TableSkeleton v-if="loading" :rows="5" />

        <!-- Error State -->
        <div v-else-if="error" class="rounded-xl border border-red-100 bg-white p-8 text-center shadow-lg">
            <div class="flex flex-col items-center">
                <AlertTriangle class="mb-3 h-12 w-12 text-red-500" />
                <p class="mb-1 text-sm font-bold text-gray-900">Gagal memuat tiket</p>
                <p class="mb-4 text-xs text-gray-500">{{ error }}</p>
                <button type="button" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-700" @click="fetchData">
                    <RotateCcw class="h-3.5 w-3.5" />Coba lagi
                </button>
            </div>
        </div>

        <template v-else>
            <!-- Premium Header with Glassmorphism -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-teal-600 via-cyan-600 to-sky-600 p-6 shadow-2xl">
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
                                <Ticket class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Manajemen Tiket</h1>
                                <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">{{ tickets.total || tickets.data?.length || 0 }} Total</span>
                            </div>
                            <p class="text-teal-100/80 text-xs">Kelola dan validasi tiket pengunjung</p>
                        </div>
                    </div>
                    
                    <RouterLink to="/admin/tickets/validate" class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-teal-600 text-xs font-bold hover:bg-teal-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                        <QrCode class="w-4 h-4 group-hover:scale-110 transition-transform duration-300" />
                        <span>Scan QR Code</span>
                        <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                    </RouterLink>
                </div>
            </div>

            <!-- Today Stats Cards -->
            <div class="grid grid-cols-3 gap-3">
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-500/10 to-transparent rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30">
                            <Ticket class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ todayStats.total }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Tiket Hari Ini</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-emerald-500/10 to-transparent rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30">
                            <CheckCircle class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-emerald-600">{{ todayStats.validated }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Sudah Divalidasi</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-amber-500/10 to-transparent rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                            <Clock class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-amber-600">{{ todayStats.pending }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Belum Digunakan</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters Card -->
            <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
                <div class="flex flex-col lg:flex-row gap-3 justify-between">
                    <div class="flex flex-col sm:flex-row gap-3 flex-1">
                        <div class="flex-1 max-w-md">
                            <PremiumSearch v-model="search" placeholder="Cari kode tiket..." />
                        </div>
                        <PremiumDropdown 
                            v-model="status" 
                            :options="statusFilterOptions"
                            @change="applyFilters"
                            placeholder="Pilih Status"
                        />
                        <input v-model="date" type="date" @change="applyFilters"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 text-xs">
                    </div>
                    <div>
                        <button v-if="search || status || date" @click="resetFilters"
                            class="px-4 py-2.5 bg-gray-100 text-gray-700 font-medium rounded-xl hover:bg-gray-200 transition-colors flex items-center gap-2 text-xs">
                            <RotateCcw class="w-4 h-4" />Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Kode Tiket</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Booking</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Tanggal Valid</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Divalidasi</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="ticket in tickets.data" :key="ticket.id" class="table-row group hover:bg-gradient-to-r hover:from-teal-50/50 hover:to-cyan-50/30 transition-all duration-200">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-teal-500 to-cyan-600 text-white flex items-center justify-center shadow-sm">
                                            <QrCode class="w-4 h-4" />
                                        </div>
                                        <span class="font-mono font-bold text-teal-600 text-xs">{{ ticket.ticket_code }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div>
                                        <p class="font-medium text-gray-900 text-xs flex items-center gap-1">
                                            <MapPin class="w-3 h-3 text-gray-400" />
                                            {{ ticket.destination_name || '-' }}
                                        </p>
                                        <p class="text-[10px] text-gray-500 font-mono">{{ ticket.order_number }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5 text-xs text-gray-600">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                        {{ formatDate(ticket.valid_date) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span :class="['inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r shadow-sm', getStatusInfo(ticket.status).class]">
                                        <component :is="getStatusInfo(ticket.status).icon" class="w-3 h-3" />
                                        {{ getStatusInfo(ticket.status).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <template v-if="ticket.used_at">
                                        <p class="text-xs text-gray-700">{{ formatDateTime(ticket.used_at) }}</p>
                                        <p class="text-[10px] text-gray-500">oleh {{ ticket.validator_name || '-' }}</p>
                                    </template>
                                    <span v-else class="text-xs text-gray-400">-</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        <button v-if="ticket.status === 'valid'" @click="manualValidate(ticket)"
                                            class="px-2.5 py-1.5 bg-gradient-to-r from-emerald-500 to-teal-600 text-white font-bold text-[10px] rounded-lg hover:shadow-md hover:-translate-y-0.5 transition-all flex items-center gap-1">
                                            <Check class="w-3 h-3" />Validasi
                                        </button>
                                        <RouterLink :to="`/admin/tickets/${ticket.id}`" class="p-2 rounded-lg text-gray-400 hover:text-teal-600 hover:bg-teal-50 transition-all duration-200">
                                            <Eye class="w-4 h-4" />
                                        </RouterLink>
                                    </div>
                                </td>
                            </tr>
                            
                            <tr v-if="!tickets.data?.length">
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                                            <Ticket class="w-8 h-8 text-gray-400" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Tidak ada tiket ditemukan</p>
                                        <p class="text-xs text-gray-400">Tiket akan muncul setelah ada pemesanan</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Premium Pagination -->
                <PremiumPagination
                    v-if="tickets.total > 0"
                    :currentPage="tickets.current_page || 1"
                    :lastPage="tickets.last_page || 1"
                    :from="tickets.from || 0"
                    :to="tickets.to || 0"
                    :total="tickets.total || 0"
                    :perPage="tickets.per_page || 10"
                    itemName="tiket"
                    theme="teal"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                />
            </div>
        </template>

        <!-- Toast -->
        <AdminToast ref="toast" />
    </div>
    </PageTransition>
</template>

<style scoped>
.modal-enter-active, .modal-leave-active { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
.modal-enter-from, .modal-leave-to { opacity: 0; }
</style>
