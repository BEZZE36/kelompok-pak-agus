<script setup>
/**
 * Admin Bookings Index - Premium Design (SPA Compatible)
 * Redesigned with Newsletter-style glassmorphism and animations
 */
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import AdminToast from '@/components/Admin/AdminToast.vue';
import DeleteModal from '@/components/Admin/DeleteModal.vue';
import PremiumSearch from '@/components/Admin/PremiumSearch.vue';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import TableSkeleton from '@/components/Admin/TableSkeleton.vue';
import PageTransition from '@/components/Admin/PageTransition.vue';
import PremiumPagination from '@/components/Admin/PremiumPagination.vue';
import { 
    CalendarCheck, Plus, Eye, Edit, Trash2, Download, User, MapPin, 
    ChevronLeft, ChevronRight, Ticket, Loader2, Users, DollarSign,
    Clock, CheckCircle, XCircle, TrendingUp, Sparkles, Filter, AlertTriangle, RefreshCw
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state - fetched from API
const bookings = ref({ data: [], total: 0 });
const destinations = ref([]);
const stats = ref({ total: 0, pending: 0, paid: 0, cancelled: 0, revenue: 0 });
const loading = ref(true);
const error = ref(null);

// UI state
const search = ref('');
const destination = ref('');
const status = ref('');

// Component refs
const toast = ref(null);
const deleteModal = ref(null);
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.search) queryParams.append('search', route.query.search);
        if (route.query.destination_id) queryParams.append('destination_id', route.query.destination_id);
        if (route.query.status) queryParams.append('status', route.query.status);
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);
        
        const response = await fetch(`/admin/bookings/api/list?${queryParams.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Gagal memuat data booking.');

        const data = await response.json();
        bookings.value = data.bookings || { data: [] };
        destinations.value = data.destinations || [];
        stats.value = data.stats || { total: 0, pending: 0, paid: 0, cancelled: 0, revenue: 0 };
        search.value = route.query.search || '';
        destination.value = route.query.destination_id || '';
        status.value = route.query.status || '';
    } catch (err) {
        console.error(err);
        error.value = err.message || 'Gagal memuat data booking.';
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
    if (route.path === '/admin/bookings') fetchData();
}, { deep: true });

let searchTimeout;
watch(search, () => { clearTimeout(searchTimeout); searchTimeout = setTimeout(() => applyFilters(), 300); });

const applyFilters = () => {
    router.push({
        path: '/admin/bookings',
        query: {
            search: search.value || undefined,
            destination_id: destination.value || undefined,
            status: status.value || undefined,
            per_page: route.query.per_page || undefined
        }
    });
};

// Pagination handlers
const handlePageChange = (page) => {
    router.push({
        path: '/admin/bookings',
        query: { ...route.query, page }
    });
};

const handlePerPageChange = (perPage) => {
    router.push({
        path: '/admin/bookings',
        query: { ...route.query, per_page: perPage, page: 1 }
    });
};

const confirmDelete = (item) => { 
    deleteModal.value?.open({ id: item.id, name: item.order_number }); 
};

const handleDelete = async (item) => {
    try {
        const response = await fetch(`/admin/bookings/${item.id}`, {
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
            toast.value?.deleted('Booking berhasil dihapus');
            await fetchData();
        } else {
            toast.value?.error('Gagal menghapus booking');
        }
    } catch (err) {
        deleteModal.value?.forceClose();
        toast.value?.error('Terjadi kesalahan');
    }
};

const exportBookings = () => {
    const params = new URLSearchParams();
    if (search.value) params.set('search', search.value);
    if (destination.value) params.set('destination_id', destination.value);
    if (status.value) params.set('status', status.value);
    window.location.href = `/admin/bookings/export${params.toString() ? '?' + params.toString() : ''}`;
};

const getStatusInfo = (s) => {
    const info = {
        pending: { label: 'Pending', class: 'from-amber-500 to-orange-600 text-white', icon: Clock },
        paid: { label: 'Paid', class: 'from-emerald-500 to-teal-600 text-white', icon: CheckCircle },
        confirmed: { label: 'Confirmed', class: 'from-blue-500 to-indigo-600 text-white', icon: CheckCircle },
        used: { label: 'Used', class: 'from-gray-500 to-gray-600 text-white', icon: Ticket },
        cancelled: { label: 'Cancelled', class: 'from-red-500 to-rose-600 text-white', icon: XCircle }
    };
    return info[s] || { label: s, class: 'from-gray-500 to-gray-600 text-white', icon: Clock };
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const formatDateTime = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
};

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount || 0);
};

// Computed dropdown options
const destinationOptions = computed(() => [
    { value: '', label: 'Semua Destinasi' },
    ...destinations.value.map(d => ({ value: d.id, label: d.name }))
]);
const statusFilterOptions = computed(() => [
    { value: '', label: 'Semua Status' },
    { value: 'pending', label: 'Pending' },
    { value: 'paid', label: 'Paid' },
    { value: 'confirmed', label: 'Confirmed' },
    { value: 'used', label: 'Used' },
    { value: 'cancelled', label: 'Cancelled' }
]);
</script>

<template>
    <PageTransition type="slideUp">
    <div class="min-h-screen space-y-5">
        <!-- Loading State with TableSkeleton -->
        <TableSkeleton v-if="loading" :rows="6" />

        <!-- Error State -->
        <div v-else-if="error" class="rounded-xl border border-red-100 bg-white p-8 text-center shadow-lg">
            <div class="flex flex-col items-center">
                <AlertTriangle class="mb-3 h-12 w-12 text-red-500" />
                <p class="mb-1 text-sm font-bold text-gray-900">Gagal memuat booking</p>
                <p class="mb-4 text-xs text-gray-500">{{ error }}</p>
                <button type="button" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700" @click="fetchData">
                    <RefreshCw class="h-3.5 w-3.5" />Coba lagi
                </button>
            </div>
        </div>

        <template v-else>
            <!-- Premium Header with Glassmorphism -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 via-indigo-600 to-violet-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-40 h-40 bg-white/5 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <CalendarCheck class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Manajemen Pemesanan</h1>
                                <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">{{ stats.total }} Total</span>
                            </div>
                            <p class="text-blue-100/80 text-xs">Kelola semua transaksi tiket dan reservasi pengunjung</p>
                        </div>
                    </div>
                    
                    <RouterLink to="/admin/bookings/create" class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-blue-600 text-xs font-bold hover:bg-blue-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                        <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform duration-300" />
                        <span>Buat Booking</span>
                        <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                    </RouterLink>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-500/10 to-transparent rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30">
                            <Ticket class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ stats.total }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Total Booking</p>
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
                            <p class="text-xl font-black text-gray-900">{{ stats.pending }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Pending</p>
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
                            <p class="text-xl font-black text-gray-900">{{ stats.paid }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Paid/Confirmed</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-violet-500/10 to-transparent rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 shadow-lg shadow-violet-500/30">
                            <DollarSign class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xl font-black text-gray-900">{{ formatCurrency(stats.revenue).replace('Rp', '').trim().split(',')[0] }}</p>
                            <p class="text-[10px] text-gray-500 font-medium">Pendapatan</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters & Actions Card -->
            <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
                <div class="flex flex-col lg:flex-row gap-3 justify-between">
                    <div class="flex flex-col sm:flex-row gap-3 flex-1">
                        <div class="flex-1 max-w-md">
                            <PremiumSearch v-model="search" placeholder="Cari order ID, nama, email..." />
                        </div>
                        <PremiumDropdown 
                            v-model="destination" 
                            :options="destinationOptions"
                            @change="applyFilters"
                            placeholder="Pilih Destinasi"
                            searchable
                        />
                        <PremiumDropdown 
                            v-model="status" 
                            :options="statusFilterOptions"
                            @change="applyFilters"
                            placeholder="Pilih Status"
                        />
                    </div>
                    <div class="flex gap-2">
                        <button @click="exportBookings"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-xs font-semibold hover:shadow-lg hover:-translate-y-0.5 transition-all">
                            <Download class="w-4 h-4" /><span>Export CSV</span>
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
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Order Info</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Tamu</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Destinasi</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Jadwal</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Total</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="booking in bookings.data" :key="booking.id" class="table-row group hover:bg-gradient-to-r hover:from-blue-50/50 hover:to-indigo-50/30 transition-all duration-200">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-[10px] shadow-sm">
                                            #{{ booking.order_number?.slice(-4) }}
                                        </div>
                                        <div>
                                            <p class="font-semibold text-gray-900 text-xs">{{ booking.order_number }}</p>
                                            <p class="text-[10px] text-gray-500">{{ formatDateTime(booking.created_at) }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center">
                                            <User class="w-3.5 h-3.5 text-gray-500" />
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900 text-xs">{{ booking.leader_name }}</p>
                                            <p class="text-[10px] text-gray-500">{{ booking.leader_phone }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[10px] font-medium bg-indigo-50 text-indigo-700">
                                        <MapPin class="w-3 h-3" />{{ booking.destination?.name || '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900 text-xs">{{ formatDate(booking.visit_date) }}</p>
                                    <p class="text-[10px] text-gray-500">{{ booking.total_visitors }} pax</p>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span :class="['inline-flex items-center gap-1 px-2 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r shadow-sm', getStatusInfo(booking.status).class]">
                                        <component :is="getStatusInfo(booking.status).icon" class="w-3 h-3" />
                                        {{ getStatusInfo(booking.status).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-gray-900 text-xs">{{ booking.formatted_total_amount }}</p>
                                    <p class="text-[10px] text-gray-500">{{ booking.payment_type || 'Unpaid' }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        <RouterLink :to="`/admin/bookings/${booking.id}`" class="p-2 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-all duration-200">
                                            <Eye class="w-4 h-4" />
                                        </RouterLink>
                                        <RouterLink :to="`/admin/bookings/${booking.id}/edit`" class="p-2 rounded-lg text-gray-400 hover:text-amber-600 hover:bg-amber-50 transition-all duration-200">
                                            <Edit class="w-4 h-4" />
                                        </RouterLink>
                                        <button @click="confirmDelete(booking)" class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-all duration-200">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!bookings.data?.length">
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                                            <Ticket class="w-8 h-8 text-gray-400" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada pemesanan</p>
                                        <p class="text-xs text-gray-400">Booking yang masuk akan muncul di sini</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Premium Pagination -->
                <PremiumPagination
                    v-if="bookings.total > 0"
                    :currentPage="bookings.current_page || 1"
                    :lastPage="bookings.last_page || 1"
                    :from="bookings.from || 0"
                    :to="bookings.to || 0"
                    :total="bookings.total || 0"
                    :perPage="bookings.per_page || 10"
                    itemName="booking"
                    theme="blue"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                />
            </div>
        </template>

        <!-- Reusable Components -->
        <DeleteModal 
            ref="deleteModal" 
            title="Hapus Booking" 
            description="Apakah Anda yakin ingin menghapus booking ini?"
            itemType="Booking"
            warningMessage="Data booking akan dihapus secara permanen."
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
