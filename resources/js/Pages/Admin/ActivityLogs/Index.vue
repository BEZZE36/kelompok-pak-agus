<script setup>
/**
 * Admin Activity Logs Index - Premium Design (SPA Compatible)
 * Redesigned with Newsletter-style glassmorphism and animations
 */
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import AdminToast from '@/components/Admin/AdminToast.vue';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import TableSkeleton from '@/components/Admin/TableSkeleton.vue';
import PageTransition from '@/components/Admin/PageTransition.vue';
import PremiumPagination from '@/components/Admin/PremiumPagination.vue';
import { 
    Activity, Trash2, RefreshCw, Filter, Calendar, Search, 
    Plus, Edit, Trash as TrashIcon, LogIn, LogOut, Eye, Upload, Download,
    FileText, ChevronLeft, ChevronRight, RotateCcw, Loader2, Clock,
    Sparkles, User, Shield, Settings
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state - fetched from API
const logs = ref({ data: [], meta: {} });
const actions = ref({});
const loading = ref(true);
const clearingLogs = ref(false);

// Filters state
const action = ref('');
const fromDate = ref('');
const toDate = ref('');
const modelType = ref('');

// Component refs
const toast = ref(null);
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.action) queryParams.append('action', route.query.action);
        if (route.query.from_date) queryParams.append('from_date', route.query.from_date);
        if (route.query.to_date) queryParams.append('to_date', route.query.to_date);
        if (route.query.model_type) queryParams.append('model_type', route.query.model_type);
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);
        
        const response = await fetch(`/admin/activity-logs/api/list?${queryParams.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        logs.value = data.logs || { data: [], meta: {} };
        actions.value = data.actions || {};
        action.value = route.query.action || '';
        fromDate.value = route.query.from_date || '';
        toDate.value = route.query.to_date || '';
        modelType.value = route.query.model_type || '';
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
        gsap.fromTo('.log-row', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.03, delay: 0.2, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

watch(() => route.query, () => {
    if (route.path === '/admin/activity-logs') fetchData();
}, { deep: true });

// Apply filters
const applyFilters = () => {
    const params = new URLSearchParams();
    if (action.value) params.set('action', action.value);
    if (fromDate.value) params.set('from_date', fromDate.value);
    if (toDate.value) params.set('to_date', toDate.value);
    if (modelType.value) params.set('model_type', modelType.value);
    router.push(`/admin/activity-logs${params.toString() ? '?' + params.toString() : ''}`);
};

const resetFilters = () => {
    action.value = '';
    fromDate.value = '';
    toDate.value = '';
    modelType.value = '';
    router.push('/admin/activity-logs');
};

// Pagination handlers
const handlePageChange = (page) => {
    router.push({
        path: '/admin/activity-logs',
        query: { ...route.query, page }
    });
};

const handlePerPageChange = (perPage) => {
    router.push({
        path: '/admin/activity-logs',
        query: { ...route.query, per_page: perPage, page: 1 }
    });
};

const clearOldLogs = async () => {
    if (!confirm('Hapus log lebih dari 30 hari? Aksi ini tidak dapat dibatalkan.')) return;
    clearingLogs.value = true;
    try {
        await fetch('/admin/activity-logs/clear', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json', 
                'Accept': 'application/json', 
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ days: 30 }),
            credentials: 'include'
        });
        toast.value?.success('Log lama berhasil dihapus');
        await fetchData();
    } catch (err) {
        toast.value?.error('Terjadi kesalahan');
    } finally {
        clearingLogs.value = false;
    }
};

// Action icons and colors
const getActionIcon = (actionType) => {
    const icons = {
        create: Plus,
        update: Edit,
        delete: TrashIcon,
        login: LogIn,
        logout: LogOut,
        view: Eye,
        export: Upload,
        import: Download,
    };
    return icons[actionType] || FileText;
};

const getActionColor = (actionType) => {
    const colors = {
        create: { bg: 'from-emerald-500 to-teal-600', text: 'text-white' },
        update: { bg: 'from-blue-500 to-indigo-600', text: 'text-white' },
        delete: { bg: 'from-red-500 to-rose-600', text: 'text-white' },
        login: { bg: 'from-violet-500 to-purple-600', text: 'text-white' },
        logout: { bg: 'from-gray-500 to-gray-600', text: 'text-white' },
        view: { bg: 'from-cyan-500 to-teal-600', text: 'text-white' },
        export: { bg: 'from-orange-500 to-amber-600', text: 'text-white' },
        import: { bg: 'from-yellow-500 to-amber-600', text: 'text-white' },
    };
    return colors[actionType] || { bg: 'from-gray-500 to-gray-600', text: 'text-white' };
};

const formatDate = (date) => {
    if (!date) return '-';
    const d = new Date(date);
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const formatTime = (date) => {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
};

const getModelBasename = (modelType) => {
    if (!modelType) return '';
    const parts = modelType.split('\\');
    return parts[parts.length - 1];
};

const truncate = (str, len = 50) => {
    if (!str) return '';
    return str.length > len ? str.substring(0, len) + '...' : str;
};

// Computed action options for dropdown
const actionOptions = [
    { value: '', label: 'Semua Aksi' },
    ...Object.entries(actions.value).map(([key, label]) => ({ value: key, label }))
];
</script>

<template>
    <PageTransition type="slideUp">
    <div class="min-h-screen space-y-5">
        <!-- Loading State with TableSkeleton -->
        <TableSkeleton v-if="loading" :rows="6" />

        <template v-else>
            <!-- Premium Header with Glassmorphism -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-700 via-slate-800 to-slate-900 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-indigo-500/20 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-purple-500/10 rounded-full blur-3xl"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/20 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 backdrop-blur-xl ring-2 ring-white/20 shadow-xl">
                                <Activity class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Activity Log</h1>
                                <span class="px-2 py-0.5 bg-white/10 rounded-full text-[10px] font-bold text-white/80 backdrop-blur-sm">{{ logs.meta?.total || logs.data?.length || 0 }} Log</span>
                            </div>
                            <p class="text-slate-300/80 text-xs">Riwayat aktivitas sistem dan pengguna</p>
                        </div>
                    </div>
                    
                    <button @click="clearOldLogs" :disabled="clearingLogs"
                        class="group inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-500/20 text-red-300 text-xs font-bold border border-red-500/30 hover:bg-red-500/30 transition-all duration-300 disabled:opacity-50">
                        <Loader2 v-if="clearingLogs" class="w-4 h-4 animate-spin" />
                        <Trash2 v-else class="w-4 h-4" />
                        <span>Bersihkan Log Lama</span>
                    </button>
                </div>
            </div>

            <!-- Filters Card -->
            <div class="rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                <div class="flex items-center gap-2 mb-4">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md">
                        <Filter class="w-4 h-4 text-white" />
                    </div>
                    <h3 class="font-bold text-gray-900 text-sm">Filter</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div>
                        <label class="block text-[10px] text-gray-500 uppercase font-bold mb-1.5 tracking-wider">Aksi</label>
                        <select v-model="action"
                            class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                            <option value="">Semua Aksi</option>
                            <option v-for="(label, key) in actions" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 uppercase font-bold mb-1.5 tracking-wider">Dari Tanggal</label>
                        <input type="date" v-model="fromDate"
                            class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 uppercase font-bold mb-1.5 tracking-wider">Sampai Tanggal</label>
                        <input type="date" v-model="toDate"
                            class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 uppercase font-bold mb-1.5 tracking-wider">Model</label>
                        <input type="text" v-model="modelType" placeholder="Destination, Booking..."
                            class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                    </div>
                    <div class="flex items-end gap-2">
                        <button @click="applyFilters"
                            class="flex-1 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl text-xs font-bold hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                            <Search class="w-3.5 h-3.5" />
                            Filter
                        </button>
                        <button @click="resetFilters"
                            class="px-3 py-2.5 bg-gray-100 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-200 transition-all">
                            <RotateCcw class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Logs Table -->
            <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Waktu</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Deskripsi</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">User/Admin</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="log in logs.data" :key="log.id" 
                                class="log-row group hover:bg-gradient-to-r hover:from-indigo-50/50 hover:to-purple-50/30 transition-all duration-200">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center">
                                            <Clock class="w-4 h-4 text-gray-500" />
                                        </div>
                                        <div>
                                            <div class="text-xs font-medium text-gray-900">{{ formatDate(log.created_at) }}</div>
                                            <div class="text-[10px] text-gray-500">{{ formatTime(log.created_at) }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r shadow-sm', getActionColor(log.action).bg, getActionColor(log.action).text]">
                                        <component :is="getActionIcon(log.action)" class="w-3 h-3" />
                                        {{ log.action_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-xs text-gray-900">{{ truncate(log.description) }}</p>
                                    <p v-if="log.model_type" class="text-[10px] text-gray-500 mt-0.5 flex items-center gap-1">
                                        <Settings class="w-3 h-3" />
                                        {{ getModelBasename(log.model_type) }} #{{ log.model_id }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div v-if="log.admin" class="flex items-center gap-1.5">
                                            <div class="w-6 h-6 rounded-full bg-purple-100 flex items-center justify-center">
                                                <Shield class="w-3 h-3 text-purple-600" />
                                            </div>
                                            <span class="text-xs font-medium text-purple-600">{{ log.admin.name }}</span>
                                        </div>
                                        <div v-else-if="log.user" class="flex items-center gap-1.5">
                                            <div class="w-6 h-6 rounded-full bg-gray-100 flex items-center justify-center">
                                                <User class="w-3 h-3 text-gray-600" />
                                            </div>
                                            <span class="text-xs font-medium text-gray-700">{{ log.user.name }}</span>
                                        </div>
                                        <span v-else class="text-xs text-gray-400">System</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-xs text-gray-500 font-mono bg-gray-100 px-2 py-1 rounded">{{ log.ip_address || '-' }}</span>
                                </td>
                            </tr>
                            
                            <tr v-if="!logs.data?.length">
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                                            <FileText class="w-8 h-8 text-gray-400" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada activity log</p>
                                        <p class="text-xs text-gray-400">Aktivitas pengguna akan muncul di sini</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Premium Pagination -->
                <PremiumPagination
                    v-if="logs.total > 0"
                    :currentPage="logs.current_page || 1"
                    :lastPage="logs.last_page || 1"
                    :from="logs.from || 0"
                    :to="logs.to || 0"
                    :total="logs.total || 0"
                    :perPage="logs.per_page || 15"
                    itemName="log"
                    theme="violet"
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
