<script setup>
/**
 * Admin Newsletter Campaigns Index - SPA Compatible
 */
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { gsap } from 'gsap';
import { 
    Mail, Plus, Send, Edit, Trash2, Eye, Clock, CheckCircle, 
    XCircle, Loader2, Users, FileText, AlertCircle, AlertTriangle, 
    Sparkles, TrendingUp, ArrowLeft, Zap, MessageSquare, Filter
} from '@/components/Icons';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';

// Status filter options
const statusOptions = [
    { value: '', label: 'Semua Status', icon: Filter, bg: 'bg-gray-100', color: 'text-gray-500' },
    { value: 'draft', label: 'Draft', icon: FileText, bg: 'bg-gray-100', color: 'text-gray-500' },
    { value: 'sending', label: 'Mengirim', icon: Loader2, bg: 'bg-blue-100', color: 'text-blue-500' },
    { value: 'sent', label: 'Terkirim', icon: CheckCircle, bg: 'bg-emerald-100', color: 'text-emerald-500' },
    { value: 'failed', label: 'Gagal', icon: XCircle, bg: 'bg-red-100', color: 'text-red-500' },
];

const router = useRouter();
const route = useRoute();

const loading = ref(true);
const campaigns = ref({ data: [], links: [], last_page: 1 });
const stats = ref({ total: 0, draft: 0, sent: 0, activeSubscribers: 0 });

const showSuccess = ref(false);
const showError = ref(false);
const errorMessage = ref('');

// Local state
const status = ref(route.query.status || '');
const isDeleting = ref(null);
const isSending = ref(null);
const showDeleteModal = ref(false);
const showSendModal = ref(false);
const selectedCampaign = ref(null);
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    try {
        const queryParams = new URLSearchParams();
        if (status.value) queryParams.set('status', status.value);
        
        const response = await fetch(`/admin/newsletter/campaigns/api/list?${queryParams.toString()}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        campaigns.value = data.campaigns || { data: [], links: [], last_page: 1 };
        stats.value = data.stats || { total: 0, draft: 0, sent: 0, activeSubscribers: 0 };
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
        gsap.fromTo('.campaign-row', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.08, delay: 0.3, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

watch(status, () => { fetchData(); });

// Modal handlers
const openDeleteModal = (campaign) => { selectedCampaign.value = campaign; showDeleteModal.value = true; };
const openSendModal = (campaign) => { selectedCampaign.value = campaign; showSendModal.value = true; };
const closeModals = () => { showDeleteModal.value = false; showSendModal.value = false; selectedCampaign.value = null; };

const confirmDelete = async () => {
    if (!selectedCampaign.value) return;
    isDeleting.value = selectedCampaign.value.id;
    try {
        const res = await fetch(`/admin/newsletter/campaigns/${selectedCampaign.value.id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        if (res.ok) await fetchData();
    } catch (e) {}
    isDeleting.value = null;
    closeModals();
};

const confirmSend = async () => {
    if (!selectedCampaign.value) return;
    isSending.value = selectedCampaign.value.id;
    try {
        const res = await fetch(`/admin/newsletter/campaigns/${selectedCampaign.value.id}/send`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        if (res.ok) {
            showSuccess.value = true;
            setTimeout(() => showSuccess.value = false, 3000);
            await fetchData();
        } else {
            showError.value = true;
            errorMessage.value = 'Gagal mengirim campaign';
            setTimeout(() => showError.value = false, 3000);
        }
    } catch (e) {}
    isSending.value = null;
    closeModals();
};

const cancelCampaign = async (campaign) => {
    if (!confirm('Batalkan pengiriman campaign ini?')) return;
    try {
        await fetch(`/admin/newsletter/campaigns/${campaign.id}/cancel`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        await fetchData();
    } catch (e) {}
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const getStatusBadge = (status) => {
    const badges = {
        draft: { class: 'from-gray-400 to-gray-500', icon: FileText, text: 'Draft', pulse: false },
        sending: { class: 'from-blue-500 to-indigo-600', icon: Loader2, text: 'Mengirim...', pulse: true },
        sent: { class: 'from-emerald-500 to-teal-600', icon: CheckCircle, text: 'Terkirim', pulse: false },
        failed: { class: 'from-red-500 to-rose-600', icon: XCircle, text: 'Gagal', pulse: false },
    };
    return badges[status] || badges.draft;
};
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-purple-500 mb-4" />
            <p class="text-gray-500">Memuat data campaigns...</p>
        </div>

        <template v-else>
            <!-- Premium Header -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <RouterLink to="/admin/newsletter" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 hover:bg-white/30 transition-all">
                            <ArrowLeft class="h-5 w-5 text-white" />
                        </RouterLink>
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <Send class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Newsletter Campaigns</h1>
                                <Zap class="w-4 h-4 text-amber-400" />
                            </div>
                            <p class="text-purple-100/80 text-xs">Buat dan kirim newsletter ke subscriber Anda</p>
                        </div>
                    </div>
                    
                    <RouterLink to="/admin/newsletter/campaigns/create" class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-purple-600 text-xs font-bold hover:bg-purple-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                        <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform duration-300" />
                        <span>Buat Campaign</span>
                        <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                    </RouterLink>
                </div>
            </div>

            <!-- Flash Messages -->
            <Transition name="slide">
                <div v-if="showSuccess" class="flex items-center gap-3 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/60 px-5 py-3.5 shadow-lg">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 to-teal-500 shadow-lg"><CheckCircle class="h-4 w-4 text-white" /></div>
                    <p class="text-xs font-semibold text-emerald-800">Berhasil!</p>
                </div>
            </Transition>
            <Transition name="slide">
                <div v-if="showError" class="flex items-center gap-3 rounded-xl bg-gradient-to-r from-red-50 to-rose-50 border border-red-200/60 px-5 py-3.5 shadow-lg">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-red-400 to-rose-500 shadow-lg"><AlertCircle class="h-4 w-4 text-white" /></div>
                    <p class="text-xs font-semibold text-red-800">{{ errorMessage }}</p>
                </div>
            </Transition>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 shadow-lg shadow-violet-500/30"><MessageSquare class="w-5 h-5 text-white" /></div>
                        <div><p class="text-xl font-black text-gray-900">{{ stats.total }}</p><p class="text-[10px] text-gray-500 font-medium">Total Campaign</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-gray-500 to-slate-600 shadow-lg shadow-gray-500/30"><FileText class="w-5 h-5 text-white" /></div>
                        <div><p class="text-xl font-black text-gray-900">{{ stats.draft }}</p><p class="text-[10px] text-gray-500 font-medium">Draft</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30"><CheckCircle class="w-5 h-5 text-white" /></div>
                        <div><p class="text-xl font-black text-gray-900">{{ stats.sent }}</p><p class="text-[10px] text-gray-500 font-medium">Terkirim</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30"><Users class="w-5 h-5 text-white" /></div>
                        <div><p class="text-xl font-black text-gray-900">{{ stats.activeSubscribers }}</p><p class="text-[10px] text-gray-500 font-medium">Subscriber</p></div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="rounded-xl bg-white p-4 shadow-lg border border-gray-100">
                <div class="flex flex-col sm:flex-row gap-3 justify-between items-center">
                    <PremiumDropdown
                        v-model="status"
                        :options="statusOptions"
                        placeholder="Semua Status"
                        min-width="180px"
                    />
                    <RouterLink to="/admin/newsletter" class="text-purple-600 hover:text-purple-700 text-xs font-medium flex items-center gap-1.5 hover:underline">
                        <Mail class="w-3.5 h-3.5" />Kelola Subscriber
                    </RouterLink>
                </div>
            </div>

            <!-- Campaigns Table -->
            <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Subject</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Statistik</th>
                                <th class="px-4 py-3.5 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Dibuat</th>
                                <th class="px-4 py-3.5 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="campaign in campaigns.data" :key="campaign.id" class="campaign-row group hover:bg-gradient-to-r hover:from-purple-50/50 hover:to-indigo-50/30 transition-all duration-200">
                                <td class="px-4 py-3">
                                    <div>
                                        <p class="text-xs font-semibold text-gray-900 group-hover:text-purple-700 transition-colors">{{ campaign.subject }}</p>
                                        <p v-if="campaign.creator" class="text-[10px] text-gray-500 mt-0.5">oleh {{ campaign.creator.name }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold text-white bg-gradient-to-r shadow-sm', getStatusBadge(campaign.status).class]">
                                        <component :is="getStatusBadge(campaign.status).icon" class="w-3 h-3" :class="{ 'animate-spin': getStatusBadge(campaign.status).pulse }" />
                                        {{ getStatusBadge(campaign.status).text }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div v-if="campaign.status !== 'draft'" class="text-[10px]">
                                        <p class="text-gray-900 font-medium">{{ campaign.sent_count }} / {{ campaign.total_recipients }}</p>
                                        <p class="text-gray-500">Terkirim | <span class="text-red-500">Gagal: {{ campaign.failed_count }}</span></p>
                                    </div>
                                    <span v-else class="text-gray-400 text-[10px]">—</span>
                                </td>
                                <td class="px-4 py-3"><div class="flex items-center gap-1.5 text-[10px] text-gray-500"><Clock class="w-3 h-3" />{{ formatDate(campaign.created_at) }}</div></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        <a :href="`/admin/newsletter/campaigns/${campaign.id}/preview`" target="_blank" class="p-2 rounded-lg text-blue-600 hover:bg-blue-50 transition-all" title="Preview"><Eye class="w-4 h-4" /></a>
                                        <RouterLink v-if="campaign.status === 'draft'" :to="`/admin/newsletter/campaigns/${campaign.id}/edit`" class="p-2 rounded-lg text-amber-600 hover:bg-amber-50 transition-all" title="Edit"><Edit class="w-4 h-4" /></RouterLink>
                                        <button v-if="campaign.status === 'draft' || campaign.status === 'failed'" @click="openSendModal(campaign)" class="p-2 rounded-lg text-emerald-600 hover:bg-emerald-50 transition-all" title="Kirim"><Send class="w-4 h-4" /></button>
                                        <button v-if="campaign.status === 'sending'" @click="cancelCampaign(campaign)" class="p-2 rounded-lg text-orange-600 hover:bg-orange-50 transition-all" title="Batalkan"><XCircle class="w-4 h-4" /></button>
                                        <button v-if="campaign.status === 'draft'" @click="openDeleteModal(campaign)" :disabled="isDeleting === campaign.id" class="p-2 rounded-lg text-red-500 hover:bg-red-50 transition-all disabled:opacity-50" title="Hapus">
                                            <Loader2 v-if="isDeleting === campaign.id" class="w-4 h-4 animate-spin" /><Trash2 v-else class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="campaigns.data.length === 0">
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-purple-100 to-indigo-100 flex items-center justify-center mb-4"><Send class="w-8 h-8 text-purple-400" /></div>
                                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada campaign</p>
                                        <RouterLink to="/admin/newsletter/campaigns/create" class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-purple-600 hover:text-purple-700 hover:bg-purple-50 rounded-lg transition-all"><Plus class="w-4 h-4" />Buat Campaign</RouterLink>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <!-- Delete Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeModals"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
                        <div class="flex items-center gap-4 mb-5">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-red-100 to-rose-100"><AlertTriangle class="w-6 h-6 text-red-600" /></div>
                            <div><h3 class="text-lg font-bold text-gray-900">Hapus Campaign</h3><p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan</p></div>
                        </div>
                        <p class="text-sm text-gray-600 mb-6">Hapus campaign <strong>"{{ selectedCampaign?.subject }}"</strong>?</p>
                        <div class="flex gap-3 justify-end">
                            <button @click="closeModals" class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all">Batal</button>
                            <button @click="confirmDelete" :disabled="isDeleting" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-red-500 to-rose-600 text-white text-xs font-semibold hover:shadow-lg transition-all disabled:opacity-50 flex items-center gap-2">
                                <Loader2 v-if="isDeleting" class="w-4 h-4 animate-spin" /><Trash2 v-else class="w-4 h-4" />Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Send Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showSendModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeModals"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
                        <div class="flex items-center gap-4 mb-5">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 to-teal-100"><Send class="w-6 h-6 text-emerald-600" /></div>
                            <div><h3 class="text-lg font-bold text-gray-900">Kirim Campaign</h3><p class="text-xs text-gray-500">Konfirmasi pengiriman newsletter</p></div>
                        </div>
                        <p class="text-sm text-gray-600 mb-4">Kirim <strong>"{{ selectedCampaign?.subject }}"</strong> ke <strong class="text-emerald-600">{{ stats.activeSubscribers }}</strong> subscriber aktif?</p>
                        <div class="bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/60 rounded-xl p-4 mb-6">
                            <p class="text-amber-800 text-xs"><strong>Catatan:</strong> Pastikan konten sudah benar. Email akan segera dikirim.</p>
                        </div>
                        <div class="flex gap-3 justify-end">
                            <button @click="closeModals" class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all">Batal</button>
                            <button @click="confirmSend" :disabled="isSending" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-xs font-semibold hover:shadow-lg transition-all disabled:opacity-50 flex items-center gap-2">
                                <Loader2 v-if="isSending" class="w-4 h-4 animate-spin" /><Send v-else class="w-4 h-4" />Kirim Sekarang
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.slide-enter-active, .slide-leave-active { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
.slide-enter-from, .slide-leave-to { opacity: 0; transform: translateY(-16px); }
.modal-enter-active, .modal-leave-active { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
.modal-enter-from, .modal-leave-to { opacity: 0; }
</style>
