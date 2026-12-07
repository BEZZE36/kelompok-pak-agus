<script setup>
/**
 * Admin Testimonial Show - SPA Compatible
 */
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { gsap } from 'gsap';
import { ArrowLeft, MessageSquare, Send, Star, MapPin, Reply, Clock, Edit, Trash2, Eye, Loader2, Power, CheckCircle } from '@/components/Icons';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const feedback = ref({});

// Form states
const replyForm = ref({ message: '', is_public: false, processing: false });
const editingReply = ref(null);
const editForm = ref({ reply_message: '', is_public: false });
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    try {
        const feedbackId = route.params.id;
        const response = await fetch(`/admin/testimonial/api/${feedbackId}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        feedback.value = data.feedback || data.testimonial || data;
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.detail-card', 
            { opacity: 0, y: 20, scale: 0.98 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.4)' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

const submitReply = async () => {
    replyForm.value.processing = true;
    try {
        await fetch(`/admin/testimonial/${route.params.id}/reply`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                message: replyForm.value.message,
                is_public: replyForm.value.is_public
            })
        });
        replyForm.value.message = '';
        await fetchData();
    } catch (err) {
        console.error(err);
    } finally {
        replyForm.value.processing = false;
    }
};

const startEditReply = (r) => {
    editingReply.value = r.id;
    editForm.value.reply_message = r.reply_message;
    editForm.value.is_public = r.is_public;
};

const cancelEditReply = () => {
    editingReply.value = null;
    editForm.value = { reply_message: '', is_public: false };
};

const updateReply = async (r) => {
    await fetch(`/admin/testimonial/reply/${r.id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify(editForm.value)
    });
    cancelEditReply();
    await fetchData();
};

const deleteReply = async (r) => {
    if (confirm('Hapus balasan ini?')) {
        await fetch(`/admin/testimonial/reply/${r.id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        await fetchData();
    }
};

const formatDate = (d) => {
    return d ? new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';
};

const getStatusConfig = (status) => {
    const configs = {
        unread: { class: 'bg-red-100 text-red-700', label: 'Belum Dibaca' },
        read: { class: 'bg-blue-100 text-blue-700', label: 'Sudah Dibaca' },
        replied: { class: 'bg-green-100 text-green-700', label: 'Sudah Dibalas' },
        archived: { class: 'bg-gray-100 text-gray-600', label: 'Diarsipkan' }
    };
    return configs[status] || configs.unread;
};
</script>

<template>
    <div class="max-w-2xl mx-auto space-y-4">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-amber-500 mb-4" />
            <p class="text-gray-500 text-sm">Memuat data testimonial...</p>
        </div>

        <template v-else>
            <!-- Premium Header -->
            <div class="detail-card relative overflow-hidden rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 p-4 shadow-xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-10 -right-10 w-32 h-32 bg-white/10 rounded-full blur-2xl animate-pulse"></div>
                </div>
                
                <div class="relative flex items-center gap-3">
                    <RouterLink to="/admin/testimonial" class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 backdrop-blur-sm text-white hover:bg-white/30 transition-all hover:scale-105">
                        <ArrowLeft class="w-4 h-4" />
                    </RouterLink>
                    <div class="flex items-center gap-3 flex-1">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-sm shadow-lg">
                            <Eye class="h-5 w-5 text-white" />
                        </div>
                        <div>
                            <h1 class="text-lg font-bold text-white tracking-tight">Detail Testimonial</h1>
                            <p class="text-[10px] text-amber-100/80">Dari {{ feedback.display_name }}</p>
                        </div>
                    </div>
                    <RouterLink :to="`/admin/testimonial/${feedback.id}/edit`" class="inline-flex items-center gap-1.5 px-3 py-2 bg-white/20 text-white rounded-lg text-xs font-semibold hover:bg-white/30 transition-all">
                        <Edit class="w-3.5 h-3.5" />Edit
                    </RouterLink>
                </div>
            </div>

            <!-- Feedback Info Card -->
            <div class="detail-card bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="px-4 py-3 bg-gradient-to-r from-amber-50 to-orange-50 border-b border-gray-100">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center text-white font-bold text-sm shadow-md">
                                {{ feedback.display_name?.charAt(0)?.toUpperCase() || '?' }}
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900">{{ feedback.display_name }}</h2>
                                <div class="flex items-center gap-2 text-[10px] text-gray-500">
                                    <span class="flex items-center gap-0.5"><Clock class="w-3 h-3" />{{ formatDate(feedback.created_at) }}</span>
                                    <span v-if="feedback.destination" class="flex items-center gap-0.5 text-amber-600"><MapPin class="w-3 h-3" />{{ feedback.destination.name }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-0.5">
                            <Star v-for="i in 5" :key="i" :class="['w-4 h-4', i <= feedback.rating ? 'text-amber-400 fill-amber-400' : 'text-gray-200']" />
                        </div>
                    </div>
                </div>
                <div class="p-4">
                    <p class="text-gray-700 text-xs leading-relaxed whitespace-pre-wrap">{{ feedback.message }}</p>
                    <div class="flex items-center gap-2 mt-4 pt-3 border-t border-gray-100">
                        <span :class="['px-2 py-1 rounded-full text-[10px] font-semibold', getStatusConfig(feedback.status).class]">
                            {{ getStatusConfig(feedback.status).label }}
                        </span>
                        <span :class="['px-2 py-1 rounded-full text-[10px] font-semibold flex items-center gap-1', feedback.is_published ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500']">
                            <Eye class="w-3 h-3" />{{ feedback.is_published ? 'Publik' : 'Privat' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Replies Card -->
            <div class="detail-card bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="px-4 py-3 bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-gray-100">
                    <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <Reply class="w-4 h-4 text-blue-500" />Balasan ({{ feedback.replies?.length || 0 }})
                    </h2>
                </div>
                <div class="p-4 space-y-3">
                    <div v-for="reply in feedback.replies" :key="reply.id" class="bg-blue-50/50 rounded-lg p-3 border border-blue-100">
                        <template v-if="editingReply === reply.id">
                            <textarea v-model="editForm.reply_message" rows="2" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 mb-2"></textarea>
                            <div class="flex items-center justify-between">
                                <label class="flex items-center gap-1.5 text-[10px]"><input type="checkbox" v-model="editForm.is_public" class="rounded w-3 h-3">Tampilkan publik</label>
                                <div class="flex gap-1.5">
                                    <button @click="cancelEditReply" class="px-2.5 py-1.5 bg-gray-100 text-gray-700 rounded-lg text-[10px] font-medium hover:bg-gray-200 transition-colors">Batal</button>
                                    <button @click="updateReply(reply)" class="px-2.5 py-1.5 bg-blue-500 text-white rounded-lg text-[10px] font-medium hover:bg-blue-600 transition-colors">Simpan</button>
                                </div>
                            </div>
                        </template>
                        <template v-else>
                            <div class="flex items-start justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-blue-500 text-white flex items-center justify-center text-[10px] font-bold">{{ reply.admin?.name?.charAt(0) || 'A' }}</div>
                                    <div>
                                        <p class="font-semibold text-gray-900 text-xs">{{ reply.admin?.name || 'Admin' }}</p>
                                        <p class="text-[10px] text-gray-500">{{ formatDate(reply.created_at) }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-0.5">
                                    <span v-if="reply.is_public" class="px-1.5 py-0.5 bg-green-100 text-green-700 text-[9px] rounded-full mr-1">Publik</span>
                                    <button @click="startEditReply(reply)" class="p-1 rounded-md hover:bg-blue-100 text-gray-500 hover:text-blue-600 transition-colors"><Edit class="w-3 h-3" /></button>
                                    <button @click="deleteReply(reply)" class="p-1 rounded-md hover:bg-red-100 text-gray-500 hover:text-red-600 transition-colors"><Trash2 class="w-3 h-3" /></button>
                                </div>
                            </div>
                            <p class="mt-2 text-gray-700 text-xs">{{ reply.reply_message }}</p>
                        </template>
                    </div>
                    <div v-if="!feedback.replies?.length" class="text-center py-6 text-gray-400 text-xs">Belum ada balasan</div>
                </div>
            </div>

            <!-- Reply Form Card -->
            <div class="detail-card bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="px-4 py-3 bg-gradient-to-r from-green-50 to-teal-50 border-b border-gray-100">
                    <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <Send class="w-4 h-4 text-green-500" />Kirim Balasan
                    </h2>
                </div>
                <form @submit.prevent="submitReply" class="p-4 space-y-3">
                    <textarea v-model="replyForm.message" rows="3" required placeholder="Tulis balasan..." 
                        class="w-full px-3 py-2 text-xs rounded-lg border-2 border-gray-200 bg-gray-50/50 focus:border-green-500 focus:ring-2 focus:ring-green-500/10 focus:bg-white transition-all resize-none"></textarea>
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-xs text-gray-600 cursor-pointer">
                            <input type="checkbox" v-model="replyForm.is_public" class="rounded border-gray-300 text-green-500 focus:ring-green-500 w-3.5 h-3.5">
                            Tampilkan balasan ini ke publik
                        </label>
                        <button type="submit" :disabled="replyForm.processing"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-green-500 to-teal-500 text-white text-xs font-semibold rounded-lg shadow-md hover:shadow-lg transition-all disabled:opacity-50">
                            <Loader2 v-if="replyForm.processing" class="w-3.5 h-3.5 animate-spin" /><Send v-else class="w-3.5 h-3.5" />
                            {{ replyForm.processing ? 'Mengirim...' : 'Kirim Balasan' }}
                        </button>
                    </div>
                </form>
            </div>
        </template>
    </div>
</template>
