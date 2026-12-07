<script setup>
/**
 * Admin Admins Index - Premium Design (SPA Compatible)
 * Features: GSAP animations, glassmorphism, API fetching
 */
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import AdminToast from '@/components/Admin/AdminToast.vue';
import DeleteModal from '@/components/Admin/DeleteModal.vue';
import PremiumPagination from '@/components/Admin/PremiumPagination.vue';
import { 
    Users, Search, Plus, Edit, Trash2, Crown, Shield, Power,
    CheckCircle, XCircle, UserCheck, UserX, Calendar, Loader2, 
    AlertTriangle, ToggleLeft, ToggleRight, Sparkles, Mail, AtSign
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

// Data state - fetched from API
const admins = ref({ data: [], total: 0 });
const stats = ref({ total: 0, active: 0, inactive: 0, super_admin: 0 });
const loading = ref(true);

// UI state
const search = ref('');
const status = ref('');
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
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);
        
        const response = await fetch(`/admin/admins/api/list?${queryParams.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        admins.value = data.admins || { data: [] };
        stats.value = data.stats || { total: 0, active: 0, inactive: 0, super_admin: 0 };
        search.value = route.query.search || '';
        status.value = route.query.status || '';
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

watch(() => route.query, () => {
    if (route.path === '/admin/admins') fetchData();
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
watch(status, () => applyFilters());

const applyFilters = () => {
    router.push({ 
        path: '/admin/admins', 
        query: { 
            search: search.value || undefined, 
            status: status.value || undefined 
        } 
    });
};

// Pagination handlers
const handlePageChange = (page) => {
    router.push({
        path: '/admin/admins',
        query: { ...route.query, page }
    });
};

const handlePerPageChange = (perPage) => {
    router.push({
        path: '/admin/admins',
        query: { ...route.query, per_page: perPage, page: 1 }
    });
};

const toggleStatus = async (admin) => {
    if (admin.role === 'super_admin') return;
    isToggling.value = admin.id;
    
    try {
        const response = await fetch(`/admin/admins/${admin.id}/toggle`, {
            method: 'PATCH',
            headers: { 
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        if (response.ok) {
            toast.value?.updated(admin.is_active ? 'Admin dinonaktifkan' : 'Admin diaktifkan');
            await fetchData();
        } else {
            toast.value?.error('Gagal mengubah status');
        }
    } catch (e) {
        toast.value?.error('Terjadi kesalahan');
    } finally {
        isToggling.value = null;
    }
};

const confirmDelete = (item) => { 
    deleteModal.value?.open({ id: item.id, name: item.name }); 
};

const handleDelete = async (item) => {
    try {
        const response = await fetch(`/admin/admins/${item.id}`, {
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
            toast.value?.deleted('Admin berhasil dihapus');
            await fetchData();
        } else {
            toast.value?.error('Gagal menghapus admin');
        }
    } catch (err) {
        deleteModal.value?.forceClose();
        toast.value?.error('Terjadi kesalahan');
    }
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric', month: 'short', year: 'numeric'
    });
};
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Premium Header with Glassmorphism -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-600 via-purple-600 to-indigo-600 p-6 shadow-2xl">
            <!-- Animated Background -->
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
                            <Users class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Kelola Admin</h1>
                            <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">
                                {{ stats.total }} Total
                            </span>
                        </div>
                        <p class="text-indigo-100/80 text-xs">Manajemen akun dan akses administrator</p>
                    </div>
                </div>
                
                <RouterLink 
                    to="/admin/admins/create"
                    class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-indigo-600 text-xs font-bold hover:bg-indigo-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg"
                >
                    <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform" />
                    <span>Tambah Admin</span>
                    <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                </RouterLink>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30 group-hover:scale-110 transition-transform">
                        <Users class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.total }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Total Admin</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30 group-hover:scale-110 transition-transform">
                        <UserCheck class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.active }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Admin Aktif</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-red-100 to-rose-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-red-500 to-rose-600 shadow-lg shadow-red-500/30 group-hover:scale-110 transition-transform">
                        <UserX class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.inactive }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Non-Aktif</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-amber-100 to-yellow-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-yellow-600 shadow-lg shadow-amber-500/30 group-hover:scale-110 transition-transform">
                        <Crown class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.super_admin }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Super Admin</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
            <div class="flex flex-col lg:flex-row gap-3 justify-between">
                <div class="flex flex-col sm:flex-row gap-3 flex-1">
                    <div class="relative flex-1 max-w-md group">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 group-focus-within:text-indigo-500 transition-colors" />
                        <input 
                            type="text" 
                            v-model="search"
                            placeholder="Cari nama, email, username..."
                            class="w-full pl-10 pr-4 py-2.5 text-xs rounded-xl border-2 border-gray-200 bg-gray-50/50 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all duration-300"
                        />
                    </div>
                    <select 
                        v-model="status"
                        class="px-4 py-2.5 text-xs rounded-xl border-2 border-gray-200 bg-gray-50/50 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all cursor-pointer"
                    >
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Non-Aktif</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Admin</th>
                            <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Role</th>
                            <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Dibuat</th>
                            <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <!-- Loading State -->
                        <tr v-if="loading">
                            <td colspan="5" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center">
                                    <Loader2 class="w-8 h-8 animate-spin text-indigo-500 mb-4" />
                                    <p class="text-sm text-gray-500">Memuat data...</p>
                                </div>
                            </td>
                        </tr>
                        
                        <template v-else>
                            <tr 
                                v-for="admin in admins.data" 
                                :key="admin.id" 
                                class="group hover:bg-gradient-to-r hover:from-indigo-50/50 hover:to-purple-50/30 transition-all duration-200"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div :class="['w-10 h-10 rounded-xl flex items-center justify-center text-white font-bold text-sm shadow-lg', admin.role === 'super_admin' ? 'bg-gradient-to-br from-amber-400 to-yellow-500' : 'bg-gradient-to-br from-indigo-500 to-purple-500']">
                                            {{ admin.name.charAt(0).toUpperCase() }}
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">{{ admin.name }}</p>
                                            <div class="flex items-center gap-2 text-[10px] text-gray-500">
                                                <span class="flex items-center gap-0.5"><Mail class="w-3 h-3" /> {{ admin.email }}</span>
                                            </div>
                                            <span class="text-[10px] text-gray-400 flex items-center gap-0.5"><AtSign class="w-2.5 h-2.5" />{{ admin.username }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span v-if="admin.role === 'super_admin'" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r from-amber-500 to-yellow-500 text-white shadow-sm">
                                        <Crown class="w-3 h-3" /> Super Admin
                                    </span>
                                    <span v-else class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r from-blue-500 to-indigo-500 text-white shadow-sm">
                                        <Shield class="w-3 h-3" /> Admin
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span v-if="admin.is_active" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-sm">
                                        <CheckCircle class="w-3 h-3" /> Aktif
                                    </span>
                                    <span v-else class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r from-red-500 to-rose-600 text-white shadow-sm">
                                        <XCircle class="w-3 h-3" /> Non-Aktif
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5 text-[10px] text-gray-500">
                                        <Calendar class="w-3 h-3" />
                                        {{ formatDate(admin.created_at) }}
                                    </div>
                                    <p v-if="admin.creator" class="text-[9px] text-gray-400 mt-0.5">oleh {{ admin.creator.name }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        <!-- Toggle Status -->
                                        <button 
                                            v-if="admin.role !== 'super_admin'"
                                            @click="toggleStatus(admin)"
                                            :disabled="isToggling === admin.id"
                                            :class="[
                                                'p-2 rounded-lg transition-all duration-200',
                                                admin.is_active 
                                                    ? 'text-amber-600 hover:bg-amber-50 hover:shadow-sm' 
                                                    : 'text-emerald-600 hover:bg-emerald-50 hover:shadow-sm'
                                            ]"
                                            :title="admin.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                        >
                                            <Loader2 v-if="isToggling === admin.id" class="w-4 h-4 animate-spin" />
                                            <ToggleRight v-else-if="admin.is_active" class="w-4 h-4" />
                                            <ToggleLeft v-else class="w-4 h-4" />
                                        </button>
                                        
                                        <!-- Edit -->
                                        <RouterLink 
                                            v-if="admin.can_edit"
                                            :to="`/admin/admins/${admin.id}/edit`"
                                            class="p-2 rounded-lg text-indigo-500 hover:bg-indigo-50 hover:shadow-sm transition-all duration-200"
                                            title="Edit"
                                        >
                                            <Edit class="w-4 h-4" />
                                        </RouterLink>
                                        
                                        <!-- Delete -->
                                        <button 
                                            v-if="admin.can_delete"
                                            @click="confirmDelete(admin)"
                                            class="p-2 rounded-lg text-red-500 hover:bg-red-50 hover:shadow-sm transition-all duration-200"
                                            title="Hapus"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Empty State -->
                            <tr v-if="!admins.data?.length">
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                                            <Users class="w-8 h-8 text-gray-400" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada admin</p>
                                        <p class="text-xs text-gray-400 mb-4">Tambah admin pertama untuk mulai mengelola sistem</p>
                                        <RouterLink to="/admin/admins/create" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-500 to-purple-600 text-white text-xs font-bold shadow-lg">
                                            <Plus class="w-4 h-4" /> Tambah Admin
                                        </RouterLink>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Premium Pagination -->
            <PremiumPagination
                v-if="admins.total > 0"
                :currentPage="admins.current_page || 1"
                :lastPage="admins.last_page || 1"
                :from="admins.from || 0"
                :to="admins.to || 0"
                :total="admins.total || 0"
                :perPage="admins.per_page || 10"
                itemName="admin"
                theme="violet"
                @page-change="handlePageChange"
                @per-page-change="handlePerPageChange"
            />
        </div>

        <!-- Reusable Components -->
        <DeleteModal 
            ref="deleteModal" 
            title="Hapus Admin" 
            description="Apakah Anda yakin ingin menghapus admin ini?"
            itemType="Admin"
            warningMessage="Data admin akan dihapus secara permanen."
            @confirm="handleDelete"
        />
        <AdminToast ref="toast" />
    </div>
</template>
