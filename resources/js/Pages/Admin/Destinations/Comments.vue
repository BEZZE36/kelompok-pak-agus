<script setup>
/**
 * Admin Destination Comments - Moderation Shell
 * Redesigned to the TNLL design system: AdminPageShell + PageHeader +
 * StatCard + TableToolbar + DataTable + Pagination + StatusBadge +
 * ConfirmDialog for destructive actions. All fetch/optimistic-update
 * logic is preserved.
 */
import { ref, computed, watch, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import AdminToast from '@/components/Admin/AdminToast.vue';
import {
    AdminPageShell, PageHeader, TableToolbar, DataTable, Pagination,
    StatCard, StatusBadge, SearchField, AppSelect, AppButton, AppCard,
    AppIconButton, EmptyState, ErrorState, ConfirmDialog, Modal, AppTextarea,
} from '@/components/UI';
import {
    MessageSquare, MessageCircle, Eye, EyeOff, Pin, Reply, Trash2, Plus,
    RefreshCw, Star, BadgeCheck, MapPin, Clock, Heart, ThumbsDown,
    ChevronDown, ChevronUp,
} from '@/components/Icons';

const route = useRoute();

// Toast
const toast = ref(null);

// State
const loading = ref(true);
const error = ref(null);
const comments = ref([]);
const destinationList = ref([]);
const pagination = ref({ from: 0, to: 0, total: 0, last_page: 1, current_page: 1 });
const stats = ref({ total: 0, visible: 0, hidden: 0, pinned: 0 });

const searchQuery = ref(route.query.search || '');
const filterDestination = ref(route.query.destination_id || '');
const selectedIds = ref([]);

const showDeleteModal = ref(false);
const showAddModal = ref(false);
const deleteType = ref('');
const deleteId = ref(null);
const replyToComment = ref(null);
const isSubmitting = ref(false);
const isDeleting = ref(false);
const expandedReplies = ref({});

const newComment = ref({ destination_id: '', content: '', rating: 5 });

// Table columns
const columns = [
    { key: 'comment', label: 'Komentar' },
    { key: 'destination', label: 'Destinasi' },
    { key: 'rating', label: 'Rating', class: 'text-center', headerClass: 'text-center' },
    { key: 'created_at', label: 'Tanggal' },
    { key: 'status', label: 'Status', class: 'text-center', headerClass: 'text-center' },
];

const destinationOptions = computed(() => [
    { value: '', label: 'Semua Destinasi' },
    ...destinationList.value.map((d) => ({ value: d.id, label: d.name })),
]);

const isEmpty = computed(() => !loading.value && !error.value && !comments.value.length);

const currentPage = computed({
    get: () => pagination.value.current_page || 1,
    set: (page) => {
        pagination.value.current_page = page;
        fetchData();
    },
});

// Items per page derived from the payload (from/to on the current page)
const perPage = computed(() => {
    const { from, to, current_page } = pagination.value;
    if (from && to && current_page > 1) return to - from + 1;
    return to || 15;
});

// Fetch comments from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const params = new URLSearchParams();
        if (searchQuery.value) params.set('search', searchQuery.value);
        if (filterDestination.value) params.set('destination_id', filterDestination.value);
        params.set('page', pagination.value.current_page);

        const response = await fetch(`/admin/destinations/comments/api/list?${params.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Gagal memuat data komentar');
        const data = await response.json();

        if (data.comments) {
            comments.value = data.comments.data || [];
            pagination.value = {
                from: data.comments.from || 0,
                to: data.comments.to || 0,
                total: data.comments.total || 0,
                last_page: data.comments.last_page || 1,
                current_page: data.comments.current_page || 1
            };
        }
        destinationList.value = data.destinationList || [];

        // Calculate stats from comments (same as before)
        stats.value = {
            total: pagination.value.total,
            visible: comments.value.filter(c => c.is_visible).length,
            hidden: comments.value.filter(c => !c.is_visible).length,
            pinned: comments.value.filter(c => c.is_pinned).length
        };
    } catch (e) {
        error.value = e.message;
    }
    loading.value = false;
};

// Search with debounce
let searchTimeout;
watch(searchQuery, () => { clearTimeout(searchTimeout); searchTimeout = setTimeout(fetchData, 500); });
watch(filterDestination, fetchData);

onMounted(() => {
    fetchData();
});

// Row selection
const toggleSelect = (id) => {
    const index = selectedIds.value.indexOf(id);
    if (index > -1) selectedIds.value.splice(index, 1);
    else selectedIds.value.push(id);
};

// Open modals
const openAddModal = () => { replyToComment.value = null; newComment.value = { destination_id: '', content: '', rating: 5 }; showAddModal.value = true; };
const openReplyModal = (comment, reply = null) => {
    replyToComment.value = comment;
    const mentionName = reply ? reply.user?.name || reply.admin?.name : null;
    newComment.value = {
        destination_id: comment.destination_id,
        content: mentionName ? `@${mentionName} ` : ''
    };
    showAddModal.value = true;
};

// Submit comment/reply
const submitComment = async () => {
    if (!newComment.value.content.trim()) return;
    if (!replyToComment.value && !newComment.value.destination_id) return;

    isSubmitting.value = true;
    try {
        const url = replyToComment.value
            ? `/admin/destinations/comments/${replyToComment.value.id}/reply`
            : '/admin/destinations/comments';

        const body = replyToComment.value
            ? { content: newComment.value.content }
            : newComment.value;

        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
            body: JSON.stringify(body)
        });
        const data = await response.json();

        if (data.success) {
            showAddModal.value = false;
            toast.value?.success(data.message || 'Komentar berhasil ditambahkan');
            fetchData();
        } else {
            toast.value?.error(data.message || 'Gagal menambahkan komentar');
        }
    } catch (e) {
        toast.value?.error('Terjadi kesalahan saat mengirim komentar');
    }
    isSubmitting.value = false;
};

// Delete (single via ConfirmDialog, batch via ConfirmDialog)
const promptDelete = (id) => { deleteType.value = 'single'; deleteId.value = id; showDeleteModal.value = true; };
const promptDeleteSelected = () => { if (!selectedIds.value.length) return; deleteType.value = 'batch'; showDeleteModal.value = true; };

const confirmDelete = async () => {
    isDeleting.value = true;
    try {
        if (deleteType.value === 'single') {
            await fetch(`/admin/destinations/comments/${deleteId.value}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
            });
            toast.value?.deleted('Komentar berhasil dihapus');
        } else {
            await fetch('/admin/destinations/comments/batch-delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ ids: selectedIds.value })
            });
            toast.value?.deleted(`${selectedIds.value.length} komentar berhasil dihapus`);
            selectedIds.value = [];
        }
        showDeleteModal.value = false;
        fetchData();
    } catch (e) {
        toast.value?.error('Gagal menghapus komentar');
    }
    isDeleting.value = false;
};

// Toggle status/pin with optimistic update
const toggleStatus = async (comment) => {
    comment.is_visible = !comment.is_visible;
    try {
        await fetch(`/admin/destinations/comments/${comment.id}/toggle-status`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
    } catch (e) {
        comment.is_visible = !comment.is_visible;
        toast.value?.error('Gagal mengubah status komentar');
    }
};

const togglePin = async (comment) => {
    comment.is_pinned = !comment.is_pinned;
    try {
        await fetch(`/admin/destinations/comments/${comment.id}/toggle-pin`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
    } catch (e) {
        comment.is_pinned = !comment.is_pinned;
        toast.value?.error('Gagal menyematkan komentar');
    }
};

const toggleReplies = (id) => { expandedReplies.value[id] = !expandedReplies.value[id]; };

const formatDate = (date) => date ? new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';
const getInitials = (name) => name?.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase() || 'A';
const commentAuthor = (c) => c?.user?.name || c?.admin?.name || 'Admin';
</script>

<template>
    <AdminPageShell>
        <template #header>
            <PageHeader
                :breadcrumb="[
                    { label: 'Admin', to: '/admin/dashboard' },
                    { label: 'Destinasi', to: '/admin/destinations' },
                    { label: 'Komentar' },
                ]"
                title="Komentar Destinasi"
                description="Kelola dan moderasi komentar pengunjung pada destinasi wisata."
            >
                <template #actions>
                    <AppButton size="sm" @click="openAddModal">
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        Tambah Komentar
                    </AppButton>
                </template>
            </PageHeader>
        </template>

        <!-- Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <StatCard :icon="MessageSquare" label="Total Komentar" :value="stats.total" :loading="loading" />
            <StatCard :icon="Eye" label="Ditampilkan" :value="stats.visible" :loading="loading" />
            <StatCard :icon="EyeOff" label="Disembunyikan" :value="stats.hidden" :loading="loading" />
            <StatCard :icon="Pin" label="Disematkan" :value="stats.pinned" :loading="loading" />
        </div>

        <!-- Toolbar -->
        <TableToolbar :selected-count="selectedIds.length">
            <template #title>Daftar Komentar</template>
            <template #bulk-actions>
                <AppButton variant="danger" size="sm" @click="promptDeleteSelected">
                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                    Hapus terpilih
                </AppButton>
            </template>
            <template #search>
                <SearchField
                    v-model="searchQuery"
                    placeholder="Cari komentar atau nama pengunjung..."
                    :loading="loading"
                    name="comment-search"
                />
            </template>
            <template #filters>
                <AppSelect v-model="filterDestination" :options="destinationOptions" size="sm" name="filter-destination" />
            </template>
            <template #actions>
                <AppButton variant="secondary" size="sm" @click="fetchData">
                    <RefreshCw class="w-3.5 h-3.5" aria-hidden="true" />
                    Muat ulang
                </AppButton>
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
            :rows="comments"
            row-key="id"
            :loading="loading"
            selectable
            :selected-ids="selectedIds"
            @select="toggleSelect"
            @select-all="selectedIds = $event ? comments.map((c) => c.id) : []"
        >
            <template #cell-comment="{ row }">
                <div class="flex items-start gap-3 min-w-0">
                    <img
                        v-if="row.user?.avatar"
                        :src="row.user.avatar"
                        :alt="`Avatar ${commentAuthor(row)}`"
                        width="36" height="36" loading="lazy"
                        class="w-9 h-9 rounded-lg object-cover flex-shrink-0 border border-gray-100 dark:border-[#1d4335]"
                    >
                    <div v-else class="w-9 h-9 rounded-lg flex items-center justify-center text-[10px] font-bold flex-shrink-0 bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400" aria-hidden="true">
                        {{ getInitials(commentAuthor(row)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <span class="text-xs font-bold text-gray-900 dark:text-gray-100">{{ commentAuthor(row) }}</span>
                            <span v-if="row.admin" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400">
                                <BadgeCheck class="w-2.5 h-2.5" aria-hidden="true" /> Admin
                            </span>
                        </div>
                        <p class="text-xs text-gray-700 dark:text-gray-300 leading-relaxed mb-2">{{ row.content }}</p>
                        <div v-if="row.image" class="mb-2">
                            <img
                                :src="row.image"
                                :alt="`Foto lampiran komentar dari ${commentAuthor(row)}`"
                                loading="lazy"
                                class="max-h-24 rounded-lg object-cover border border-gray-100 dark:border-[#1d4335]"
                            >
                        </div>
                        <div class="flex items-center gap-3 flex-wrap text-[10px] text-gray-500 dark:text-gray-400">
                            <span class="flex items-center gap-1"><Clock class="w-3 h-3" aria-hidden="true" /> {{ formatDate(row.created_at) }}</span>
                            <span v-if="row.destination" class="flex items-center gap-1">
                                <MapPin class="w-3 h-3" aria-hidden="true" />
                                <span class="truncate">{{ row.destination.name }}</span>
                            </span>
                            <span class="flex items-center gap-1 text-status-danger"><Heart class="w-3 h-3 fill-current" aria-hidden="true" /> {{ row.likes_count || 0 }}</span>
                            <span class="flex items-center gap-1"><ThumbsDown class="w-3 h-3" aria-hidden="true" /> {{ row.dislikes_count || 0 }}</span>
                        </div>

                        <!-- Replies toggle -->
                        <button
                            v-if="row.replies?.length"
                            type="button"
                            class="mt-2 flex items-center gap-1 text-[10px] text-primary-700 dark:text-primary-400 font-semibold hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded px-0.5"
                            :aria-expanded="!!expandedReplies[row.id]"
                            @click="toggleReplies(row.id)"
                        >
                            <MessageCircle class="w-3 h-3" aria-hidden="true" />
                            {{ row.replies.length }} balasan
                            <ChevronDown v-if="!expandedReplies[row.id]" class="w-3 h-3" aria-hidden="true" />
                            <ChevronUp v-else class="w-3 h-3" aria-hidden="true" />
                        </button>

                        <!-- Replies -->
                        <div v-if="expandedReplies[row.id] && row.replies?.length" class="mt-2 pl-3 border-l-2 border-primary-100 dark:border-[#1d4335] space-y-2">
                            <div v-for="reply in row.replies" :key="reply.id" class="flex items-start gap-2 p-2 rounded-lg bg-gray-50 dark:bg-[#0e2620]">
                                <img
                                    v-if="reply.user?.avatar"
                                    :src="reply.user.avatar"
                                    :alt="`Avatar ${commentAuthor(reply)}`"
                                    width="24" height="24" loading="lazy"
                                    class="w-6 h-6 rounded-md object-cover flex-shrink-0 border border-gray-100 dark:border-[#1d4335]"
                                >
                                <div v-else class="w-6 h-6 rounded-md flex items-center justify-center text-[8px] font-bold flex-shrink-0 bg-primary-50 dark:bg-[#16342a] text-primary-700 dark:text-primary-400" aria-hidden="true">
                                    {{ getInitials(commentAuthor(reply)) }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                                        <span class="text-[10px] font-bold text-gray-900 dark:text-gray-100">{{ commentAuthor(reply) }}</span>
                                        <span v-if="reply.admin" class="px-1 py-0.5 rounded text-[8px] font-bold bg-primary-50 dark:bg-[#16342a] text-primary-700 dark:text-primary-400">Admin</span>
                                        <span v-if="reply.is_pinned" class="inline-flex items-center gap-0.5 px-1 py-0.5 rounded-full text-[8px] font-bold bg-status-warning/10 text-status-warning">
                                            <Pin class="w-2 h-2.5" aria-hidden="true" /> Disematkan
                                        </span>
                                        <span :class="['px-1 py-0.5 rounded-full text-[8px] font-bold', reply.is_visible !== false ? 'bg-status-success/10 text-status-success' : 'bg-status-warning/10 text-status-warning']">
                                            {{ reply.is_visible !== false ? 'Tampil' : 'Sembunyi' }}
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-gray-600 dark:text-gray-300">{{ reply.content }}</p>
                                    <div v-if="reply.image" class="mt-1">
                                        <img
                                            :src="reply.image"
                                            :alt="`Foto lampiran balasan dari ${commentAuthor(reply)}`"
                                            loading="lazy"
                                            class="max-h-16 rounded object-cover border border-gray-100 dark:border-[#1d4335]"
                                        >
                                    </div>
                                </div>
                                <!-- Reply actions -->
                                <div class="flex items-center gap-0.5 flex-shrink-0">
                                    <button type="button" class="w-6 h-6 flex items-center justify-center rounded-md text-gray-400 hover:text-primary-700 dark:hover:text-primary-400 hover:bg-primary-50 dark:hover:bg-[#16342a] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" title="Balas" aria-label="Balas balasan" @click="openReplyModal(row, reply)">
                                        <Reply class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                    <button type="button" :class="['w-6 h-6 flex items-center justify-center rounded-md transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500', reply.is_visible !== false ? 'text-status-warning hover:bg-status-warning/10' : 'text-status-success hover:bg-status-success/10']" :title="reply.is_visible !== false ? 'Sembunyikan' : 'Tampilkan'" :aria-label="reply.is_visible !== false ? `Sembunyikan balasan dari ${commentAuthor(reply)}` : `Tampilkan balasan dari ${commentAuthor(reply)}`" @click="toggleStatus(reply)">
                                        <component :is="reply.is_visible !== false ? EyeOff : Eye" class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                    <button type="button" :class="['w-6 h-6 flex items-center justify-center rounded-md transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500', reply.is_pinned ? 'text-status-warning bg-status-warning/10' : 'text-gray-400 hover:text-status-warning hover:bg-status-warning/10']" :title="reply.is_pinned ? 'Lepas sematan' : 'Sematkan'" :aria-label="reply.is_pinned ? `Lepas sematan balasan dari ${commentAuthor(reply)}` : `Sematkan balasan dari ${commentAuthor(reply)}`" @click="togglePin(reply)">
                                        <Pin class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                    <button type="button" class="w-6 h-6 flex items-center justify-center rounded-md text-status-danger hover:bg-status-danger/10 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" title="Hapus" aria-label="Hapus balasan" @click="promptDelete(reply.id)">
                                        <Trash2 class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <template #cell-destination="{ row }">
                <span v-if="row.destination" class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ row.destination.name }}</span>
                <span v-else class="text-xs text-gray-400 dark:text-gray-500">-</span>
            </template>

            <template #cell-rating="{ row }">
                <div v-if="row.rating" class="flex items-center gap-0.5 justify-center" :aria-label="`Rating ${row.rating} dari 5`">
                    <Star v-for="i in 5" :key="i" :class="['w-3 h-3', i <= row.rating ? 'text-amber-500 fill-amber-500' : 'text-gray-200 dark:text-gray-600']" aria-hidden="true" />
                </div>
                <span v-else class="text-xs text-gray-400 dark:text-gray-500">-</span>
            </template>

            <template #cell-created_at="{ row }">
                <span class="text-xs text-gray-600 dark:text-gray-300">{{ formatDate(row.created_at) }}</span>
            </template>

            <template #cell-status="{ row }">
                <div class="flex flex-col items-center gap-1.5">
                    <StatusBadge :status="row.is_visible ? 'approved' : 'rejected'" :label="row.is_visible ? 'Ditampilkan' : 'Disembunyikan'" />
                    <span v-if="row.is_pinned" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-status-warning/10 text-status-warning">
                        <Pin class="w-2.5 h-2.5" aria-hidden="true" /> Disematkan
                    </span>
                </div>
            </template>

            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-0.5">
                    <AppIconButton label="Balas komentar" size="sm" @click="openReplyModal(row)">
                        <Reply class="w-4 h-4" aria-hidden="true" />
                    </AppIconButton>
                    <button
                        type="button"
                        :class="['w-9 h-9 max-md:w-11 max-md:h-11 inline-flex items-center justify-center rounded-[10px] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500', row.is_visible ? 'text-status-warning hover:bg-status-warning/10' : 'text-status-success hover:bg-status-success/10']"
                        :title="row.is_visible ? 'Sembunyikan' : 'Tampilkan'"
                        :aria-label="row.is_visible ? `Sembunyikan komentar dari ${commentAuthor(row)}` : `Tampilkan komentar dari ${commentAuthor(row)}`"
                        @click="toggleStatus(row)"
                    >
                        <component :is="row.is_visible ? EyeOff : Eye" class="w-4 h-4" aria-hidden="true" />
                    </button>
                    <button
                        type="button"
                        :class="['w-9 h-9 max-md:w-11 max-md:h-11 inline-flex items-center justify-center rounded-[10px] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500', row.is_pinned ? 'text-status-warning bg-status-warning/10' : 'text-gray-400 hover:text-status-warning hover:bg-status-warning/10']"
                        :title="row.is_pinned ? 'Lepas sematan' : 'Sematkan'"
                        :aria-label="row.is_pinned ? `Lepas sematan komentar dari ${commentAuthor(row)}` : `Sematkan komentar dari ${commentAuthor(row)}`"
                        @click="togglePin(row)"
                    >
                        <Pin class="w-4 h-4" aria-hidden="true" />
                    </button>
                    <AppIconButton label="Hapus komentar" variant="danger" size="sm" @click="promptDelete(row.id)">
                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                    </AppIconButton>
                </div>
            </template>

            <!-- Mobile card -->
            <template #mobile="{ row }">
                <div class="flex items-start gap-3">
                    <img
                        v-if="row.user?.avatar"
                        :src="row.user.avatar"
                        :alt="`Avatar ${commentAuthor(row)}`"
                        width="36" height="36" loading="lazy"
                        class="w-9 h-9 rounded-lg object-cover flex-shrink-0 border border-gray-100 dark:border-[#1d4335]"
                    >
                    <div v-else class="w-9 h-9 rounded-lg flex items-center justify-center text-[10px] font-bold flex-shrink-0 bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400" aria-hidden="true">
                        {{ getInitials(commentAuthor(row)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <span class="text-xs font-bold text-gray-900 dark:text-gray-100">{{ commentAuthor(row) }}</span>
                            <span v-if="row.admin" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400">
                                <BadgeCheck class="w-2.5 h-2.5" aria-hidden="true" /> Admin
                            </span>
                            <StatusBadge :status="row.is_visible ? 'approved' : 'rejected'" :label="row.is_visible ? 'Ditampilkan' : 'Disembunyikan'" />
                            <span v-if="row.is_pinned" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-status-warning/10 text-status-warning">
                                <Pin class="w-2.5 h-2.5" aria-hidden="true" /> Disematkan
                            </span>
                        </div>
                        <div v-if="row.rating" class="flex items-center gap-0.5 mb-1" :aria-label="`Rating ${row.rating} dari 5`">
                            <Star v-for="i in 5" :key="i" :class="['w-3 h-3', i <= row.rating ? 'text-amber-500 fill-amber-500' : 'text-gray-200 dark:text-gray-600']" aria-hidden="true" />
                        </div>
                        <p class="text-xs text-gray-700 dark:text-gray-300 leading-relaxed mb-2">{{ row.content }}</p>
                        <div v-if="row.image" class="mb-2">
                            <img
                                :src="row.image"
                                :alt="`Foto lampiran komentar dari ${commentAuthor(row)}`"
                                loading="lazy"
                                class="max-h-24 rounded-lg object-cover border border-gray-100 dark:border-[#1d4335]"
                            >
                        </div>
                        <div class="flex items-center gap-3 flex-wrap text-[10px] text-gray-500 dark:text-gray-400">
                            <span class="flex items-center gap-1"><Clock class="w-3 h-3" aria-hidden="true" /> {{ formatDate(row.created_at) }}</span>
                            <span v-if="row.destination" class="flex items-center gap-1">
                                <MapPin class="w-3 h-3" aria-hidden="true" />
                                <span class="truncate">{{ row.destination.name }}</span>
                            </span>
                            <span class="flex items-center gap-1 text-status-danger"><Heart class="w-3 h-3 fill-current" aria-hidden="true" /> {{ row.likes_count || 0 }}</span>
                            <span class="flex items-center gap-1"><ThumbsDown class="w-3 h-3" aria-hidden="true" /> {{ row.dislikes_count || 0 }}</span>
                        </div>
                        <button
                            v-if="row.replies?.length"
                            type="button"
                            class="mt-2 flex items-center gap-1 text-[10px] text-primary-700 dark:text-primary-400 font-semibold hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded px-0.5"
                            :aria-expanded="!!expandedReplies[row.id]"
                            @click="toggleReplies(row.id)"
                        >
                            <MessageCircle class="w-3 h-3" aria-hidden="true" />
                            {{ row.replies.length }} balasan
                            <ChevronDown v-if="!expandedReplies[row.id]" class="w-3 h-3" aria-hidden="true" />
                            <ChevronUp v-else class="w-3 h-3" aria-hidden="true" />
                        </button>
                        <div v-if="expandedReplies[row.id] && row.replies?.length" class="mt-2 pl-3 border-l-2 border-primary-100 dark:border-[#1d4335] space-y-2">
                            <div v-for="reply in row.replies" :key="reply.id" class="p-2 rounded-lg bg-gray-50 dark:bg-[#0e2620]">
                                <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                                    <span class="text-[10px] font-bold text-gray-900 dark:text-gray-100">{{ commentAuthor(reply) }}</span>
                                    <span v-if="reply.admin" class="px-1 py-0.5 rounded text-[8px] font-bold bg-primary-50 dark:bg-[#16342a] text-primary-700 dark:text-primary-400">Admin</span>
                                    <span :class="['px-1 py-0.5 rounded-full text-[8px] font-bold', reply.is_visible !== false ? 'bg-status-success/10 text-status-success' : 'bg-status-warning/10 text-status-warning']">
                                        {{ reply.is_visible !== false ? 'Tampil' : 'Sembunyi' }}
                                    </span>
                                </div>
                                <p class="text-[10px] text-gray-600 dark:text-gray-300">{{ reply.content }}</p>
                                <div class="flex items-center gap-1 mt-1.5">
                                    <button type="button" class="w-7 h-7 flex items-center justify-center rounded-md text-gray-400 hover:text-primary-700 dark:hover:text-primary-400 hover:bg-primary-50 dark:hover:bg-[#16342a] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" aria-label="Balas balasan" @click="openReplyModal(row, reply)">
                                        <Reply class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                    <button type="button" :class="['w-7 h-7 flex items-center justify-center rounded-md transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500', reply.is_visible !== false ? 'text-status-warning hover:bg-status-warning/10' : 'text-status-success hover:bg-status-success/10']" :aria-label="reply.is_visible !== false ? 'Sembunyikan balasan' : 'Tampilkan balasan'" @click="toggleStatus(reply)">
                                        <component :is="reply.is_visible !== false ? EyeOff : Eye" class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                    <button type="button" :class="['w-7 h-7 flex items-center justify-center rounded-md transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500', reply.is_pinned ? 'text-status-warning bg-status-warning/10' : 'text-gray-400 hover:text-status-warning hover:bg-status-warning/10']" :aria-label="reply.is_pinned ? 'Lepas sematan balasan' : 'Sematkan balasan'" @click="togglePin(reply)">
                                        <Pin class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                    <button type="button" class="w-7 h-7 flex items-center justify-center rounded-md text-status-danger hover:bg-status-danger/10 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" aria-label="Hapus balasan" @click="promptDelete(reply.id)">
                                        <Trash2 class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-0.5 pt-2 mt-2 border-t border-gray-100 dark:border-[#16342a]">
                    <AppIconButton label="Balas komentar" size="sm" @click="openReplyModal(row)">
                        <Reply class="w-4 h-4" aria-hidden="true" />
                    </AppIconButton>
                    <button
                        type="button"
                        :class="['w-9 h-9 max-md:w-11 max-md:h-11 inline-flex items-center justify-center rounded-[10px] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500', row.is_visible ? 'text-status-warning hover:bg-status-warning/10' : 'text-status-success hover:bg-status-success/10']"
                        :aria-label="row.is_visible ? `Sembunyikan komentar dari ${commentAuthor(row)}` : `Tampilkan komentar dari ${commentAuthor(row)}`"
                        @click="toggleStatus(row)"
                    >
                        <component :is="row.is_visible ? EyeOff : Eye" class="w-4 h-4" aria-hidden="true" />
                    </button>
                    <button
                        type="button"
                        :class="['w-9 h-9 max-md:w-11 max-md:h-11 inline-flex items-center justify-center rounded-[10px] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500', row.is_pinned ? 'text-status-warning bg-status-warning/10' : 'text-gray-400 hover:text-status-warning hover:bg-status-warning/10']"
                        :aria-label="row.is_pinned ? `Lepas sematan komentar dari ${commentAuthor(row)}` : `Sematkan komentar dari ${commentAuthor(row)}`"
                        @click="togglePin(row)"
                    >
                        <Pin class="w-4 h-4" aria-hidden="true" />
                    </button>
                    <AppIconButton label="Hapus komentar" variant="danger" size="sm" @click="promptDelete(row.id)">
                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                    </AppIconButton>
                </div>
            </template>
        </DataTable>

        <!-- Empty state -->
        <AppCard v-if="isEmpty">
            <EmptyState
                :icon="MessageCircle"
                title="Belum Ada Komentar"
                description="Komentar dari pengunjung akan muncul di sini."
            >
                <AppButton size="sm" @click="openAddModal">
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Tambah Komentar
                </AppButton>
            </EmptyState>
        </AppCard>

        <!-- Pagination -->
        <div v-if="!error && pagination.total > 0" class="mt-4">
            <Pagination
                v-model="currentPage"
                :total="pagination.total"
                :per-page="perPage"
                :disabled="loading"
            />
        </div>

        <!-- Delete confirm -->
        <ConfirmDialog
            :show="showDeleteModal"
            title="Hapus Komentar"
            :message="deleteType === 'single' ? 'Komentar ini akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.' : `${selectedIds.length} komentar terpilih akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Ya, hapus"
            severity="danger"
            :loading="isDeleting"
            @confirm="confirmDelete"
            @close="showDeleteModal = false"
        />

        <!-- Add/Reply comment modal -->
        <Modal
            :show="showAddModal"
            :title="replyToComment ? 'Balas Komentar' : 'Tambah Komentar Admin'"
            :description="replyToComment ? 'Balasan akan ditampilkan pada halaman destinasi.' : 'Komentar admin akan langsung ditampilkan pada halaman destinasi.'"
            :closable="!isSubmitting"
            @close="!isSubmitting && (showAddModal = false)"
        >
            <div v-if="replyToComment" class="mb-4 p-2.5 rounded-lg bg-gray-50 dark:bg-[#0e2620] border border-gray-100 dark:border-[#1d4335]">
                <p class="text-[10px] text-gray-500 dark:text-gray-400 mb-1">Membalas:</p>
                <p class="text-xs text-gray-700 dark:text-gray-300">{{ replyToComment.content.substring(0, 100) }}{{ replyToComment.content.length > 100 ? '...' : '' }}</p>
            </div>

            <div v-if="!replyToComment" class="mb-4">
                <AppSelect
                    v-model="newComment.destination_id"
                    :options="[{ value: '', label: 'Pilih Destinasi' }, ...destinationList.map(d => ({ value: d.id, label: d.name }))]"
                    label="Destinasi"
                    required
                    name="new-comment-destination"
                />
            </div>

            <div v-if="!replyToComment" class="mb-4">
                <p class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">Rating</p>
                <div class="flex gap-1">
                    <button v-for="i in 5" :key="i" type="button" class="p-0.5 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" :aria-label="`Beri rating ${i} bintang`" :aria-pressed="newComment.rating === i" @click="newComment.rating = i">
                        <Star :class="['w-5 h-5 transition-colors', i <= newComment.rating ? 'text-amber-500 fill-amber-500' : 'text-gray-300 dark:text-gray-600']" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <AppTextarea
                v-model="newComment.content"
                label="Komentar"
                required
                placeholder="Tulis komentar..."
                :rows="3"
                name="new-comment-content"
            />

            <template #footer>
                <div class="flex justify-end gap-2.5">
                    <AppButton variant="secondary" :disabled="isSubmitting" @click="showAddModal = false">
                        Batal
                    </AppButton>
                    <AppButton
                        :loading="isSubmitting"
                        :disabled="!newComment.content.trim() || (!replyToComment && !newComment.destination_id)"
                        @click="submitComment"
                    >
                        Kirim
                    </AppButton>
                </div>
            </template>
        </Modal>

        <AdminToast ref="toast" />
    </AdminPageShell>
</template>
