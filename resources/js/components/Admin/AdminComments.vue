<script setup>
/**
 * AdminComments.vue - Reusable Admin Comments Component
 * Used by Flora, Fauna, Gallery, Articles, News comment pages
 * Features: API data, likes/dislikes, images, replies, optimistic updates
 */
import { ref, computed, watch, onMounted } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import { 
    MessageCircle, Plus, Trash2, Pin, Reply, Eye, EyeOff, Heart, ThumbsDown, 
    Star, Loader2, Send, ChevronDown, ChevronUp, RefreshCw, Clock, BadgeCheck, Sparkles
} from '@/components/Icons';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import PremiumSearch from '@/components/Admin/PremiumSearch.vue';

const props = defineProps({
    contentType: { type: String, required: true }, // flora, fauna, gallery, article, news
    contentLabel: { type: String, required: true }, // Flora, Fauna, Galeri, Artikel, Berita
    apiPath: { type: String, required: true }, // /admin/flora/comments/api/list
    contentIdField: { type: String, required: true }, // flora_id, fauna_id, gallery_id, article_id
    contentNameField: { type: String, default: 'name' }, // name or title
    backRoute: { type: String, required: true }, // /admin/flora
    accentColor: { type: String, default: 'emerald' },
    showRating: { type: Boolean, default: false },
    icon: { type: Object, default: () => MessageCircle }
});

const router = useRouter();
const route = useRoute();

// State
const loading = ref(true);
const comments = ref([]);
const contentList = ref([]);
const pagination = ref({ from: 0, to: 0, total: 0, last_page: 1, current_page: 1 });
const stats = ref({ total: 0, visible: 0, hidden: 0, pinned: 0 });

const searchQuery = ref(route.query.search || '');
const filterContent = ref(route.query[props.contentIdField] || '');
const selectedIds = ref([]);
const selectAll = ref(false);

const showDeleteModal = ref(false);
const showAddModal = ref(false);
const deleteType = ref('');
const deleteId = ref(null);
const replyToComment = ref(null);
const isSubmitting = ref(false);
const isDeleting = ref(false);
const expandedReplies = ref({});

const newComment = ref({ [props.contentIdField]: '', content: '', rating: 5 });

// Gradients for avatars
const gradients = ['from-rose-400 to-pink-500', 'from-violet-400 to-purple-500', 'from-blue-400 to-cyan-500', 
    'from-emerald-400 to-teal-500', 'from-amber-400 to-orange-500', 'from-lime-400 to-green-500'];
const getGradient = (name) => gradients[(name || 'A').charCodeAt(0) % gradients.length];
const getInitials = (name) => (name || 'A').split(' ').slice(0, 2).map(n => n[0]).join('').toUpperCase();
const formatDate = (date) => new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

// Fetch comments from API
const fetchData = async () => {
    loading.value = true;
    try {
        const params = new URLSearchParams();
        if (searchQuery.value) params.set('search', searchQuery.value);
        if (filterContent.value) params.set(props.contentIdField, filterContent.value);
        params.set('page', pagination.value.current_page);
        
        const response = await fetch(`${props.apiPath}?${params.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        
        if (data.comments) {
            comments.value = data.comments.data || [];
            pagination.value = { ...pagination.value, ...data.comments, data: undefined };
        }
        
        // Handle different list names based on content type
        contentList.value = data.floraList || data.faunaList || data.galleryList || data.articleList || data.newsList || [];
        
        stats.value = {
            total: comments.value.length,
            visible: comments.value.filter(c => c.is_visible).length,
            hidden: comments.value.filter(c => !c.is_visible).length,
            pinned: comments.value.filter(c => c.is_pinned).length
        };
    } catch (e) {
        console.error('Failed to fetch comments:', e);
    }
    loading.value = false;
};

// Search with debounce
let searchTimeout;
watch(searchQuery, () => { clearTimeout(searchTimeout); searchTimeout = setTimeout(fetchData, 500); });
watch(filterContent, fetchData);
watch(selectAll, (val) => { selectedIds.value = val ? comments.value.map(c => c.id) : []; });

// Open modals
const openAddModal = () => { replyToComment.value = null; newComment.value = { [props.contentIdField]: '', content: '', rating: 5 }; showAddModal.value = true; };
const openReplyModal = (comment, reply = null) => { 
    replyToComment.value = comment; 
    const mentionName = reply ? reply.user?.name || reply.admin?.name : null;
    newComment.value = { [props.contentIdField]: comment[props.contentIdField], content: mentionName ? `@${mentionName} ` : '' }; 
    showAddModal.value = true; 
};

// Submit comment/reply
const submitComment = async () => {
    if (!newComment.value.content.trim()) return;
    if (!replyToComment.value && !newComment.value[props.contentIdField]) return;
    
    isSubmitting.value = true;
    try {
        const url = replyToComment.value 
            ? `${props.apiPath.replace('/api/list', '')}/${replyToComment.value.id}/reply`
            : props.apiPath.replace('/api/list', '');
        
        await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: JSON.stringify(newComment.value),
            credentials: 'include'
        });
        showAddModal.value = false;
        fetchData();
    } catch (e) { console.error(e); }
    isSubmitting.value = false;
};

// Delete
const promptDelete = (id) => { deleteType.value = 'single'; deleteId.value = id; showDeleteModal.value = true; };
const promptDeleteSelected = () => { if (!selectedIds.value.length) return; deleteType.value = 'batch'; showDeleteModal.value = true; };

const confirmDelete = async () => {
    isDeleting.value = true;
    try {
        if (deleteType.value === 'single') {
            await fetch(`${props.apiPath.replace('/api/list', '')}/${deleteId.value}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
            });
        } else {
            await fetch(`${props.apiPath.replace('/api/list', '')}/batch-delete`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ ids: selectedIds.value })
            });
            selectedIds.value = [];
            selectAll.value = false;
        }
        showDeleteModal.value = false;
        fetchData();
    } catch (e) { console.error(e); }
    isDeleting.value = false;
};

// Toggle status/pin with optimistic update
const toggleStatus = async (comment) => {
    comment.is_visible = !comment.is_visible;
    try {
        await fetch(`${props.apiPath.replace('/api/list', '')}/${comment.id}/toggle-status`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
    } catch (e) { comment.is_visible = !comment.is_visible; }
};

const togglePin = async (comment) => {
    comment.is_pinned = !comment.is_pinned;
    try {
        await fetch(`${props.apiPath.replace('/api/list', '')}/${comment.id}/toggle-pin`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
    } catch (e) { comment.is_pinned = !comment.is_pinned; }
};

const toggleReplies = (id) => { expandedReplies.value[id] = !expandedReplies.value[id]; };

// Get content name from comment
const getContentName = (comment) => {
    const content = comment[props.contentType] || comment.flora || comment.fauna || comment.gallery || comment.article;
    return content?.[props.contentNameField] || content?.title || content?.name || '';
};

// Animations
onMounted(() => {
    fetchData();
    setTimeout(() => {
        gsap.fromTo('.stat-card', 
            { opacity: 0, y: 20 }, 
            { opacity: 1, y: 0, duration: 0.4, stagger: 0.1, ease: 'power2.out', clearProps: 'all' }
        );
        gsap.fromTo('.comment-row', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.3, stagger: 0.05, ease: 'power2.out', delay: 0.3, clearProps: 'all' }
        );
    }, 100);
});
</script>

<template>
    <div class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div :class="['w-12 h-12 rounded-xl flex items-center justify-center shadow-xl bg-gradient-to-br', `from-${accentColor}-400 via-${accentColor}-500 to-${accentColor}-600 shadow-${accentColor}-500/30`]">
                    <component :is="icon" class="w-6 h-6 text-white" />
                </div>
                <div>
                    <h1 class="text-lg font-black text-gray-900">Komentar {{ contentLabel }}</h1>
                    <p class="text-[11px] text-gray-500">Kelola semua komentar {{ contentLabel.toLowerCase() }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <RouterLink :to="backRoute" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-gray-100 text-gray-700 text-[11px] font-medium hover:bg-gray-200 transition-all">
                    ← Kembali
                </RouterLink>
                <button @click="openAddModal" :class="['inline-flex items-center gap-1.5 px-4 py-2 rounded-lg font-semibold text-[11px] text-white shadow-lg transition-all hover:-translate-y-0.5 bg-gradient-to-r', `from-${accentColor}-500 to-${accentColor}-600 shadow-${accentColor}-500/30`]">
                    <Plus class="w-4 h-4" /> Tambah Komentar
                </button>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="stat-card bg-white rounded-xl p-3.5 shadow-md border border-gray-100 hover:shadow-lg transition-all">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-lg">
                        <MessageCircle class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.total }}</p>
                        <p class="text-[10px] text-gray-500">Total</p>
                    </div>
                </div>
            </div>
            <div class="stat-card bg-white rounded-xl p-3.5 shadow-md border border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-lg">
                        <Eye class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.visible }}</p>
                        <p class="text-[10px] text-gray-500">Visible</p>
                    </div>
                </div>
            </div>
            <div class="stat-card bg-white rounded-xl p-3.5 shadow-md border border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-lg">
                        <EyeOff class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.hidden }}</p>
                        <p class="text-[10px] text-gray-500">Hidden</p>
                    </div>
                </div>
            </div>
            <div class="stat-card bg-white rounded-xl p-3.5 shadow-md border border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 flex items-center justify-center shadow-lg">
                        <Pin class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ stats.pinned }}</p>
                        <p class="text-[10px] text-gray-500">Pinned</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
            <div class="flex flex-col lg:flex-row gap-3 justify-between">
                <div class="flex flex-col sm:flex-row gap-3 flex-1">
                    <PremiumSearch v-model="searchQuery" placeholder="Cari komentar..." :debounce="500" />
                    <PremiumDropdown
                        v-model="filterContent"
                        :options="[
                            { value: '', label: `Semua ${contentLabel}`, icon: icon, color: `text-${accentColor}-600`, bg: `bg-${accentColor}-100` },
                            ...contentList.map(d => ({ value: d.id, label: d.name || d.title, image: d.image }))
                        ]"
                        :placeholder="`Pilih ${contentLabel}`"
                        minWidth="180px"
                        :searchable="contentList.length > 5"
                    />
                </div>
                <div class="flex gap-2">
                    <button v-if="selectedIds.length" @click="promptDeleteSelected" :disabled="isDeleting"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-red-500 to-rose-600 text-white text-xs font-semibold hover:shadow-md transition-all disabled:opacity-50">
                        <Trash2 class="w-4 h-4" /> Hapus ({{ selectedIds.length }})
                    </button>
                    <button @click="fetchData" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-medium hover:bg-gray-200 transition-all">
                        <RefreshCw :class="['w-4 h-4', loading ? 'animate-spin' : '']" /> Refresh
                    </button>
                </div>
            </div>
        </div>

        <!-- Comments List -->
        <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
            <div v-if="loading" class="flex items-center justify-center py-20">
                <Loader2 class="w-8 h-8 animate-spin text-gray-400" />
            </div>
            
            <div v-else-if="comments.length" class="divide-y divide-gray-100">
                <div v-for="comment in comments" :key="comment.id" 
                    :class="['comment-row group p-4 hover:bg-gradient-to-r hover:from-gray-50/50 transition-all', comment.is_pinned ? 'bg-amber-50/30' : '']">
                    <div class="flex items-start gap-3">
                        <input type="checkbox" :value="comment.id" v-model="selectedIds" class="mt-1 w-4 h-4 rounded border-gray-300 text-emerald-500 focus:ring-emerald-500" />
                        
                        <!-- Avatar -->
                        <img v-if="comment.user?.avatar" :src="comment.user.avatar" :alt="comment.user.name" 
                            class="w-9 h-9 rounded-lg object-cover flex-shrink-0 shadow-md border border-gray-100" />
                        <div v-else :class="['w-9 h-9 rounded-lg flex items-center justify-center text-white font-bold text-[10px] flex-shrink-0 shadow-md bg-gradient-to-br', getGradient(comment.user?.name || comment.admin?.name)]">
                            {{ getInitials(comment.user?.name || comment.admin?.name) }}
                        </div>
                        
                        <div class="flex-1 min-w-0">
                            <!-- Header -->
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <span class="text-[11px] font-bold text-gray-900">{{ comment.user?.name || comment.admin?.name || 'Admin' }}</span>
                                <span v-if="comment.admin" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[8px] font-bold bg-gradient-to-r from-emerald-500 to-teal-500 text-white">
                                    <BadgeCheck class="w-2.5 h-2.5" /> Admin
                                </span>
                                <span v-if="comment.is_pinned" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-[8px] font-bold bg-amber-100 text-amber-700">
                                    <Pin class="w-2.5 h-2.5" /> Disematkan
                                </span>
                                <span :class="['px-1.5 py-0.5 rounded-full text-[8px] font-bold', comment.is_visible ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700']">
                                    {{ comment.is_visible ? 'Ditampilkan' : 'Disembunyikan' }}
                                </span>
                                <div v-if="showRating && comment.rating" class="flex items-center gap-0.5">
                                    <Star v-for="i in 5" :key="i" :class="['w-2.5 h-2.5', i <= comment.rating ? 'text-amber-400 fill-amber-400' : 'text-gray-200']" />
                                </div>
                            </div>
                            
                            <!-- Content -->
                            <p class="text-[11px] text-gray-700 leading-relaxed mb-2">{{ comment.content }}</p>
                            
                            <!-- Image -->
                            <div v-if="comment.image" class="mb-2">
                                <img :src="comment.image" alt="Image" class="max-h-24 rounded-lg object-cover border" />
                            </div>
                            
                            <!-- Meta -->
                            <div class="flex items-center gap-3 text-[9px] text-gray-400">
                                <span class="flex items-center gap-1"><Clock class="w-3 h-3" /> {{ formatDate(comment.created_at) }}</span>
                                <span v-if="getContentName(comment)" class="flex items-center gap-1">di <strong class="text-gray-600">{{ getContentName(comment) }}</strong></span>
                                <span class="flex items-center gap-1 text-rose-400"><Heart class="w-3 h-3 fill-current" /> {{ comment.likes_count || 0 }}</span>
                                <span class="flex items-center gap-1"><ThumbsDown class="w-3 h-3" /> {{ comment.dislikes_count || 0 }}</span>
                            </div>
                            
                            <!-- Replies Toggle -->
                            <button v-if="comment.replies?.length" @click="toggleReplies(comment.id)" class="mt-2 flex items-center gap-1 text-[10px] text-emerald-600 font-medium hover:text-emerald-700">
                                <MessageCircle class="w-3 h-3" /> {{ comment.replies.length }} balasan
                                <ChevronDown v-if="!expandedReplies[comment.id]" class="w-3 h-3" />
                                <ChevronUp v-else class="w-3 h-3" />
                            </button>
                            
                            <!-- Replies -->
                            <div v-if="expandedReplies[comment.id] && comment.replies?.length" class="mt-3 space-y-2 pl-4 border-l-2 border-emerald-200">
                                <div v-for="reply in comment.replies" :key="reply.id" class="group/reply flex items-start gap-2 p-2 rounded-lg bg-gray-50 hover:bg-gray-100/80 transition-all">
                                    <img v-if="reply.user?.avatar" :src="reply.user.avatar" :alt="reply.user.name" 
                                        class="w-6 h-6 rounded-md object-cover flex-shrink-0 border border-gray-100" />
                                    <div v-else :class="['w-6 h-6 rounded-md flex items-center justify-center text-white font-bold text-[8px] bg-gradient-to-br flex-shrink-0', getGradient(reply.user?.name || reply.admin?.name)]">
                                        {{ getInitials(reply.user?.name || reply.admin?.name) }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-1.5 mb-0.5">
                                            <span class="text-[10px] font-bold text-gray-900">{{ reply.user?.name || reply.admin?.name || 'Admin' }}</span>
                                            <span v-if="reply.admin" class="px-1 py-0.5 rounded text-[7px] font-bold bg-emerald-500 text-white">Admin</span>
                                            <span v-if="reply.is_pinned" class="px-1 py-0.5 rounded text-[7px] font-bold bg-amber-100 text-amber-700">Pin</span>
                                            <span :class="['px-1 py-0.5 rounded text-[7px] font-bold', reply.is_visible !== false ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700']">
                                                {{ reply.is_visible !== false ? 'Tampil' : 'Sembunyi' }}
                                            </span>
                                        </div>
                                        <p class="text-[10px] text-gray-600">{{ reply.content }}</p>
                                        <div v-if="reply.image" class="mt-1">
                                            <img :src="reply.image" class="max-h-16 rounded object-cover border" />
                                        </div>
                                    </div>
                                    <!-- Reply Actions -->
                                    <div class="flex items-center gap-0.5 flex-shrink-0 opacity-0 group-hover/reply:opacity-100 transition-opacity">
                                        <button @click="openReplyModal(comment, reply)" class="p-1 rounded text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-all" title="Balas">
                                            <Reply class="w-3 h-3" />
                                        </button>
                                        <button @click="toggleStatus(reply)" :class="['p-1 rounded transition-all', reply.is_visible !== false ? 'text-amber-500 hover:bg-amber-50' : 'text-emerald-500 hover:bg-emerald-50']" :title="reply.is_visible !== false ? 'Sembunyikan' : 'Tampilkan'">
                                            <component :is="reply.is_visible !== false ? EyeOff : Eye" class="w-3 h-3" />
                                        </button>
                                        <button @click="togglePin(reply)" :class="['p-1 rounded transition-all', reply.is_pinned ? 'text-violet-500 bg-violet-50' : 'text-gray-400 hover:text-violet-600 hover:bg-violet-50']" title="Pin">
                                            <Pin class="w-3 h-3" />
                                        </button>
                                        <button @click="promptDelete(reply.id)" class="p-1 rounded text-gray-400 hover:text-red-600 hover:bg-red-50 transition-all" title="Hapus">
                                            <Trash2 class="w-3 h-3" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Actions -->
                        <div class="flex items-center gap-1 flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button @click="openReplyModal(comment)" class="p-1.5 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-all" title="Balas">
                                <Reply class="w-4 h-4" />
                            </button>
                            <button @click="toggleStatus(comment)" :class="['p-1.5 rounded-lg transition-all', comment.is_visible ? 'text-amber-500 hover:bg-amber-50' : 'text-emerald-500 hover:bg-emerald-50']" :title="comment.is_visible ? 'Sembunyikan' : 'Tampilkan'">
                                <component :is="comment.is_visible ? EyeOff : Eye" class="w-4 h-4" />
                            </button>
                            <button @click="togglePin(comment)" :class="['p-1.5 rounded-lg transition-all', comment.is_pinned ? 'text-violet-500 bg-violet-50' : 'text-gray-400 hover:text-violet-600 hover:bg-violet-50']" title="Pin">
                                <Pin class="w-4 h-4" />
                            </button>
                            <button @click="promptDelete(comment.id)" class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-all" title="Hapus">
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Empty State -->
            <div v-else class="text-center py-16">
                <div class="w-16 h-16 bg-gradient-to-br from-gray-100 to-gray-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <MessageCircle class="w-8 h-8 text-gray-400" />
                </div>
                <h3 class="text-sm font-bold text-gray-600 mb-1">Belum ada komentar</h3>
                <p class="text-[11px] text-gray-400">Komentar akan muncul di sini</p>
            </div>
        </div>

        <!-- Delete Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="showDeleteModal = false"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-sm w-full p-5">
                        <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <Trash2 class="w-6 h-6 text-red-600" />
                        </div>
                        <h3 class="text-center text-sm font-bold text-gray-900 mb-2">Hapus Komentar?</h3>
                        <p class="text-center text-[11px] text-gray-500 mb-5">
                            {{ deleteType === 'batch' ? `${selectedIds.length} komentar akan dihapus permanen.` : 'Komentar ini akan dihapus permanen.' }}
                        </p>
                        <div class="flex gap-3">
                            <button @click="showDeleteModal = false" class="flex-1 px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-[11px] font-medium hover:bg-gray-200 transition-all">
                                Batal
                            </button>
                            <button @click="confirmDelete" :disabled="isDeleting" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-gradient-to-r from-red-500 to-rose-600 text-white text-[11px] font-semibold hover:shadow-lg transition-all disabled:opacity-50">
                                <Loader2 v-if="isDeleting" class="w-3.5 h-3.5 animate-spin" /><Trash2 v-else class="w-3.5 h-3.5" /> Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Add Comment Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showAddModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="showAddModal = false"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-5">
                        <h3 class="text-sm font-bold text-gray-900 mb-4">{{ replyToComment ? 'Balas Komentar' : 'Tambah Komentar Admin' }}</h3>
                        
                        <div v-if="replyToComment" class="mb-3 p-2.5 rounded-lg bg-gray-50 border border-gray-100">
                            <p class="text-[10px] text-gray-500 mb-1">Membalas:</p>
                            <p class="text-[11px] text-gray-700">{{ replyToComment.content.substring(0, 100) }}{{ replyToComment.content.length > 100 ? '...' : '' }}</p>
                        </div>
                        
                        <div v-if="!replyToComment" class="mb-3">
                            <label class="block text-[10px] font-medium text-gray-700 mb-1.5">{{ contentLabel }}</label>
                            <PremiumDropdown
                                v-model="newComment[contentIdField]"
                                :options="[
                                    { value: '', label: `Pilih ${contentLabel}...`, icon: icon, color: 'text-gray-500', bg: 'bg-gray-100' },
                                    ...contentList.map(d => ({ value: d.id, label: d.name || d.title, image: d.image }))
                                ]"
                                :placeholder="`Pilih ${contentLabel}`"
                                :searchable="contentList.length > 5"
                            />
                        </div>
                        
                        <div v-if="showRating && !replyToComment" class="mb-3">
                            <label class="block text-[10px] font-medium text-gray-700 mb-1.5">Rating</label>
                            <div class="flex gap-1">
                                <button v-for="i in 5" :key="i" type="button" @click="newComment.rating = i" class="p-0.5">
                                    <Star :class="['w-5 h-5 transition-colors', i <= newComment.rating ? 'text-amber-400 fill-amber-400' : 'text-gray-300']" />
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="block text-[10px] font-medium text-gray-700 mb-1.5">Komentar</label>
                            <textarea v-model="newComment.content" rows="4" placeholder="Tulis komentar..." 
                                class="w-full px-3 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white transition-all resize-none"></textarea>
                        </div>
                        
                        <div class="flex gap-3">
                            <button @click="showAddModal = false" class="flex-1 px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-[11px] font-medium hover:bg-gray-200 transition-all">
                                Batal
                            </button>
                            <button @click="submitComment" :disabled="isSubmitting || !newComment.content.trim()" 
                                :class="['flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-white text-[11px] font-semibold transition-all disabled:opacity-50 bg-gradient-to-r', `from-${accentColor}-500 to-${accentColor}-600`]">
                                <Loader2 v-if="isSubmitting" class="w-3.5 h-3.5 animate-spin" /><Send v-else class="w-3.5 h-3.5" /> Kirim
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.modal-enter-active, .modal-leave-active { transition: all 0.2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-from > div:last-child, .modal-leave-to > div:last-child { transform: scale(0.95); }
</style>
