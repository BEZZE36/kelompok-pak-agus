<script setup>
/**
 * Admin Destinations Index
 * Redesigned to the TNLL design system: AdminPageShell + PageHeader +
 * TableToolbar + DataTable + Pagination + StatusBadge-style toggles +
 * ConfirmDialog. All fetch/filter/toggle/delete logic is preserved.
 */
import { ref, computed, watch, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import AdminToast from '@/components/Admin/AdminToast.vue';
import { useAuthStore } from '@/stores/auth';
import {
    AdminPageShell, PageHeader, TableToolbar, DataTable, Pagination,
    StatCard, SearchField, AppSelect, AppButton, AppCard,
    AppIconButton, EmptyState, ErrorState, ConfirmDialog,
} from '@/components/UI';
import {
    Plus, MapPin, Star, CheckCircle, Eye, Edit, Trash2, Copy,
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();

// Toast
const toast = ref(null);

// Data state
const destinations = ref({ data: [], total: 0 });
const filters = ref({});
const loading = ref(true);
const error = ref(null);

// UI state
const search = ref('');
const status = ref('');
const sortPrice = ref('');
const featured = ref('');
const category = ref('');
const sortDate = ref('');
const sortRating = ref('');
const selectedIds = ref([]);

// Confirm dialogs
const deleteConfirm = ref({ show: false, id: null, name: '', loading: false });
const bulkConfirm = ref({ show: false, loading: false });

// Filter options (same values/labels as the previous dropdowns)
const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
];
const priceSortOptions = [
    { value: '', label: 'Urutkan harga' },
    { value: 'low', label: 'Harga terendah' },
    { value: 'high', label: 'Harga tertinggi' },
];
const featuredOptions = [
    { value: '', label: 'Semua destinasi' },
    { value: 'yes', label: 'Unggulan' },
    { value: 'no', label: 'Non-unggulan' },
];
const dateSortOptions = [
    { value: '', label: 'Urutkan tanggal' },
    { value: 'newest', label: 'Terbaru' },
    { value: 'oldest', label: 'Terlama' },
];
const ratingSortOptions = [
    { value: '', label: 'Urutkan rating' },
    { value: 'high', label: 'Rating tertinggi' },
    { value: 'low', label: 'Rating terendah' },
];
const categories = ref([]);
const categoryOptions = computed(() => [
    { value: '', label: 'Semua kategori' },
    ...categories.value.map((c) => ({ value: c.id, label: c.name })),
]);

// Table columns
const columns = [
    { key: 'name', label: 'Destinasi' },
    { key: 'city', label: 'Lokasi' },
    { key: 'formatted_adult_price', label: 'Harga' },
    { key: 'rating', label: 'Rating', class: 'text-center' },
    { key: 'views_count', label: 'Views', class: 'text-center' },
    { key: 'is_active', label: 'Status', class: 'text-center' },
    { key: 'is_featured', label: 'Unggulan', class: 'text-center' },
];

const totalDestinations = computed(() => destinations.value?.total || destinations.value?.data?.length || 0);
const activeCount = computed(() => destinations.value?.data?.filter((d) => d.is_active).length || 0);
const featuredCount = computed(() => destinations.value?.data?.filter((d) => d.is_featured).length || 0);
const isEmpty = computed(() => !loading.value && !error.value && !destinations.value.data?.length);

const currentPage = computed({
    get: () => destinations.value.current_page || 1,
    set: (page) => {
        router.push({ path: '/admin/destinations', query: { ...route.query, page } });
    },
});
const perPage = computed(() => destinations.value.per_page || 10);

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const queryParams = new URLSearchParams();
        if (route.query.search) queryParams.append('search', route.query.search);
        if (route.query.status) queryParams.append('status', route.query.status);
        if (route.query.sort_price) queryParams.append('sort_price', route.query.sort_price);
        if (route.query.featured) queryParams.append('featured', route.query.featured);
        if (route.query.category) queryParams.append('category', route.query.category);
        if (route.query.sort_date) queryParams.append('sort_date', route.query.sort_date);
        if (route.query.sort_rating) queryParams.append('sort_rating', route.query.sort_rating);
        if (route.query.page) queryParams.append('page', route.query.page);
        if (route.query.per_page) queryParams.append('per_page', route.query.per_page);

        const response = await fetch(`/admin/destinations/api/list?${queryParams.toString()}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });

        if (!response.ok) throw new Error('Gagal memuat data destinasi');

        const data = await response.json();
        destinations.value = data.destinations || { data: [] };
        filters.value = data.filters || {};
        categories.value = data.categories || [];
        search.value = data.filters?.search || '';
        status.value = data.filters?.status || '';
        sortPrice.value = data.filters?.sort_price || '';
        featured.value = data.filters?.featured || '';
        category.value = data.filters?.category || '';
        sortDate.value = data.filters?.sort_date || '';
        sortRating.value = data.filters?.sort_rating || '';
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

// Watch route changes (filter/pagination navigation)
watch(() => route.query, () => {
    if (route.path === '/admin/destinations') fetchData();
}, { deep: true });

onMounted(() => {
    fetchData();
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
watch(sortPrice, () => applyFilters());
watch(featured, () => applyFilters());
watch(category, () => applyFilters());
watch(sortDate, () => applyFilters());
watch(sortRating, () => applyFilters());

const applyFilters = () => {
    router.push({
        path: '/admin/destinations',
        query: {
            search: search.value || undefined,
            status: status.value || undefined,
            sort_price: sortPrice.value || undefined,
            featured: featured.value || undefined,
            category: category.value || undefined,
            sort_date: sortDate.value || undefined,
            sort_rating: sortRating.value || undefined,
            per_page: route.query.per_page || undefined
        }
    });
};

// Row selection
const toggleSelect = (id) => {
    const index = selectedIds.value.indexOf(id);
    if (index > -1) selectedIds.value.splice(index, 1);
    else selectedIds.value.push(id);
};

// Delete single via ConfirmDialog
const confirmDelete = (dest) => {
    deleteConfirm.value = { show: true, id: dest.id, name: dest.name, loading: false };
};

const handleDelete = async () => {
    const item = { id: deleteConfirm.value.id, name: deleteConfirm.value.name };
    deleteConfirm.value.loading = true;
    try {
        const response = await fetch(`/admin/destinations/${item.id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });

        if (!response.ok) {
            const err = await response.json().catch(() => ({}));
            toast.value?.error(err.message || 'Gagal menghapus destinasi');
            return;
        }

        toast.value?.deleted('Destinasi berhasil dihapus');
        await fetchData();
    } catch (err) {
        toast.value?.error('Terjadi kesalahan saat menghapus');
    } finally {
        deleteConfirm.value = { show: false, id: null, name: '', loading: false };
    }
};

// Bulk delete via ConfirmDialog (replaces window.confirm)
const openBulkConfirm = () => {
    bulkConfirm.value = { show: true, loading: false };
};

const handleBulkDelete = async () => {
    if (selectedIds.value.length === 0) return;
    bulkConfirm.value.loading = true;
    try {
        const response = await fetch('/admin/destinations/bulk-delete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: JSON.stringify({ ids: selectedIds.value })
        });
        if (!response.ok) throw new Error();
        toast.value?.deleted(`${selectedIds.value.length} destinasi berhasil dihapus`);
        selectedIds.value = [];
        await fetchData();
    } catch (err) {
        toast.value?.error('Gagal menghapus destinasi');
    } finally {
        bulkConfirm.value = { show: false, loading: false };
    }
};

const toggleActive = async (dest) => {
    await fetch(`/admin/destinations/${dest.id}/toggle-active`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        credentials: 'include'
    });
    toast.value?.updated(dest.is_active ? 'Destinasi dinonaktifkan' : 'Destinasi diaktifkan');
    await fetchData();
};

const toggleFeatured = async (dest) => {
    await fetch(`/admin/destinations/${dest.id}/toggle-featured`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        credentials: 'include'
    });
    toast.value?.updated(dest.is_featured ? 'Dihapus dari unggulan' : 'Ditambahkan ke unggulan');
    await fetchData();
};

const duplicate = async (dest) => {
    const res = await fetch(`/admin/destinations/${dest.id}/duplicate`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        credentials: 'include'
    });
    const data = await res.json();
    toast.value?.created('Destinasi berhasil diduplikasi');
    if (data.redirect) {
        const url = new URL(data.redirect, window.location.origin);
        router.push(url.pathname);
    }
};
</script>

<template>
    <AdminPageShell>
        <template #header>
            <PageHeader
                :breadcrumb="[
                    { label: 'Admin', to: '/admin/dashboard' },
                    { label: 'Destinasi' },
                ]"
                title="Destinasi Wisata"
                description="Kelola semua destinasi wisata Taman Nasional Lore Lindu."
            >
                <template #actions>
                    <AppButton
                        v-if="authStore.hasPermission('manage-destinations')"
                        to="/admin/destinations/create"
                        size="sm"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        Tambah Destinasi
                    </AppButton>
                </template>
            </PageHeader>
        </template>

        <!-- Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 mb-4">
            <StatCard :icon="MapPin" label="Total Destinasi" :value="totalDestinations" :loading="loading" />
            <StatCard :icon="CheckCircle" label="Destinasi Aktif" :value="activeCount" :loading="loading" />
            <StatCard :icon="Star" label="Unggulan" :value="featuredCount" :loading="loading" />
        </div>

        <!-- Toolbar -->
        <TableToolbar :selected-count="selectedIds.length">
            <template #title>Daftar Destinasi</template>
            <template #bulk-actions>
                <AppButton
                    v-if="authStore.hasPermission('manage-destinations')"
                    variant="danger"
                    size="sm"
                    @click="openBulkConfirm"
                >
                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                    Hapus terpilih
                </AppButton>
            </template>
            <template #search>
                <SearchField
                    v-model="search"
                    placeholder="Cari destinasi berdasarkan nama atau kota..."
                    :loading="loading"
                    name="destination-search"
                />
            </template>
            <template #filters>
                <AppSelect v-model="status" :options="statusOptions" size="sm" name="filter-status" />
                <AppSelect v-model="sortPrice" :options="priceSortOptions" size="sm" name="filter-price" />
                <AppSelect v-model="sortRating" :options="ratingSortOptions" size="sm" name="filter-rating" />
                <AppSelect v-model="category" :options="categoryOptions" size="sm" name="filter-category" />
                <AppSelect v-model="sortDate" :options="dateSortOptions" size="sm" name="filter-date" />
                <AppSelect v-model="featured" :options="featuredOptions" size="sm" name="filter-featured" />
            </template>
        </TableToolbar>

        <!-- Error state -->
        <AppCard v-if="error">
            <ErrorState title="Gagal Memuat Data" :description="error" @retry="fetchData" />
        </AppCard>

        <!-- Table -->
        <DataTable
            v-else-if="!isEmpty"
            :columns="columns"
            :rows="destinations.data"
            row-key="id"
            :loading="loading"
            selectable
            :selected-ids="selectedIds"
            @select="toggleSelect"
            @select-all="selectedIds = $event ? destinations.data.map((d) => d.id) : []"
        >
            <template #cell-name="{ row }">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="relative flex-shrink-0">
                        <img
                            :src="row.cover_url || row.images?.[0]?.image_url || '/images/placeholder-no-image.svg'"
                            :alt="`Foto ${row.name}`"
                            width="96" height="64" loading="lazy"
                            class="w-24 aspect-video rounded-lg object-cover border border-gray-100"
                            @error="(e) => e.target.src = '/images/placeholder-no-image.svg'"
                        >
                        <span
                            v-if="row.images?.length > 1"
                            class="absolute -bottom-1 -right-1 min-w-4 h-4 px-1 rounded-md bg-primary-700 text-[8px] font-bold text-white flex items-center justify-center"
                            :aria-label="`${row.images.length - 1} foto lainnya`"
                        >{{ row.images.length - 1 }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-gray-900 dark:text-gray-100 truncate">{{ row.name }}</p>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5">{{ row.category?.name || 'Umum' }}</p>
                    </div>
                </div>
            </template>

            <template #cell-city="{ row }">
                <div class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-300">
                    <MapPin class="w-3 h-3 text-gray-400" aria-hidden="true" />
                    <span>{{ row.city }}</span>
                </div>
            </template>

            <template #cell-formatted_adult_price="{ row }">
                <span class="text-xs font-semibold text-gray-900 dark:text-gray-100">{{ row.formatted_adult_price }}</span>
            </template>

            <template #cell-rating="{ row }">
                <span class="inline-flex items-center gap-1 justify-center">
                    <Star class="w-3.5 h-3.5 text-amber-500 fill-amber-500" aria-hidden="true" />
                    <span class="text-xs font-bold text-gray-900 dark:text-gray-100">{{ row.rating || '0.0' }}</span>
                </span>
            </template>

            <template #cell-views_count="{ row }">
                <span class="text-xs font-semibold text-gray-600 dark:text-gray-300">{{ row.views_count?.toLocaleString() || '0' }}</span>
            </template>

            <template #cell-is_active="{ row }">
                <button
                    type="button"
                    :class="[
                        'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                        row.is_active
                            ? 'bg-status-success/10 text-status-success border-status-success/25 hover:bg-status-success/20'
                            : 'bg-gray-100 text-gray-500 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335] hover:bg-gray-200',
                    ]"
                    :aria-pressed="row.is_active ? 'true' : 'false'"
                    @click="toggleActive(row)"
                >
                    <span :class="['w-1.5 h-1.5 rounded-full', row.is_active ? 'bg-status-success' : 'bg-gray-400']" aria-hidden="true"></span>
                    {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                </button>
            </template>

            <template #cell-is_featured="{ row }">
                <button
                    type="button"
                    :class="[
                        'inline-flex items-center justify-center rounded-[10px] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                        row.is_featured
                            ? 'w-7 h-7 bg-status-warning/15 text-status-warning hover:bg-status-warning/25'
                            : 'w-7 h-7 text-gray-300 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-[#16342a] hover:text-gray-400',
                    ]"
                    :aria-pressed="row.is_featured ? 'true' : 'false'"
                    :aria-label="row.is_featured ? `Hapus ${row.name} dari unggulan` : `Jadikan ${row.name} unggulan`"
                    @click="toggleFeatured(row)"
                >
                    <Star :class="['w-4 h-4', row.is_featured ? 'fill-current' : '']" aria-hidden="true" />
                </button>
            </template>

            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-0.5">
                    <AppIconButton :to="`/admin/destinations/${row.id}`" label="Lihat detail" size="sm">
                        <Eye class="w-4 h-4" aria-hidden="true" />
                    </AppIconButton>
                    <AppIconButton
                        v-if="authStore.hasPermission('manage-destinations')"
                        :to="`/admin/destinations/${row.id}/edit`"
                        label="Edit destinasi"
                        size="sm"
                    >
                        <Edit class="w-4 h-4" aria-hidden="true" />
                    </AppIconButton>
                    <AppIconButton
                        v-if="authStore.hasPermission('manage-destinations')"
                        label="Duplikat destinasi"
                        size="sm"
                        @click="duplicate(row)"
                    >
                        <Copy class="w-4 h-4" aria-hidden="true" />
                    </AppIconButton>
                    <AppIconButton
                        v-if="authStore.hasPermission('manage-destinations')"
                        label="Hapus destinasi"
                        variant="danger"
                        size="sm"
                        @click="confirmDelete(row)"
                    >
                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                    </AppIconButton>
                </div>
            </template>
        </DataTable>

        <!-- Empty state -->
        <AppCard v-if="isEmpty">
            <EmptyState
                :icon="MapPin"
                title="Belum Ada Destinasi"
                description="Mulai tambahkan destinasi wisata pertama."
            >
                <AppButton
                    v-if="authStore.hasPermission('manage-destinations')"
                    to="/admin/destinations/create"
                    size="sm"
                >
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Tambah Destinasi
                </AppButton>
            </EmptyState>
        </AppCard>

        <!-- Pagination -->
        <div v-if="!error && destinations.total > 0" class="mt-4">
            <Pagination
                v-model="currentPage"
                :total="destinations.total"
                :per-page="perPage"
                :disabled="loading"
            />
        </div>

        <!-- Confirm dialogs -->
        <ConfirmDialog
            :show="deleteConfirm.show"
            title="Hapus Destinasi"
            :message="`Apakah Anda yakin ingin menghapus destinasi '${deleteConfirm.name}'? Data destinasi termasuk gambar dan semua informasi terkait akan dihapus secara permanen.`"
            confirm-label="Ya, hapus"
            severity="danger"
            :loading="deleteConfirm.loading"
            @confirm="handleDelete"
            @close="deleteConfirm.show = false"
        />
        <ConfirmDialog
            :show="bulkConfirm.show"
            title="Hapus Destinasi Terpilih"
            :message="`Hapus ${selectedIds.length} destinasi terpilih secara permanen? Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Ya, hapus semua"
            severity="danger"
            :loading="bulkConfirm.loading"
            @confirm="handleBulkDelete"
            @close="bulkConfirm.show = false"
        />

        <AdminToast ref="toast" />
    </AdminPageShell>
</template>
