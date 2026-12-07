<script setup>
/**
 * DetailComments.vue - Premium Compact Comment System
 * Design: Modern, Premium, Professional - COMPACT SIZES
 */
import { ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { 
    MessageSquare, Star, Send, Heart, ThumbsDown, User, Reply, Pin,
    X, ChevronDown, ChevronUp, Clock, CheckCircle, AlertCircle,
    MessageCircle, Camera, AtSign, BadgeCheck
} from '@/components/Icons';

gsap.registerPlugin(ScrollTrigger);

const props = defineProps({ 
    destination: { type: Object, required: true },
    user: { type: Object, default: null }
});

// Robust auth check - must have user with valid id
const isLoggedIn = computed(() => !!(props.user && props.user.id));

const emit = defineEmits(['commentAdded']);

const sectionRef = ref(null);
let ctx;

// Comments state
const comments = ref([]);
const loading = ref(false);
const hasMore = ref(false);
const total = ref(0);
const page = ref(1);

// Main form state
const mainForm = ref({ content: '', rating: 5, image: null });
const mainImagePreview = ref(null);
const mainProcessing = ref(false);
const successMessage = ref('');
const errorMessage = ref('');

// Inline reply state
const activeReplyId = ref(null);
const replyForm = ref({ content: '', image: null });
const replyImagePreview = ref(null);
const replyProcessing = ref(false);
const replyToUser = ref(null);

const showReplies = ref({});

// Fetch comments
const fetchComments = async (loadMore = false) => {
    if (loading.value) return;
    loading.value = true;
    try {
        const response = await fetch(`/destinations/${props.destination.slug}/comments?page=${loadMore ? page.value + 1 : 1}`);
        const data = await response.json();
        if (data.success) {
            if (loadMore) { comments.value = [...comments.value, ...data.comments]; page.value++; }
            else { comments.value = data.comments; page.value = 1; }
            hasMore.value = data.has_more;
            total.value = data.total;
        }
    } catch (e) { console.error('Failed to fetch comments:', e); }
    loading.value = false;
};

// Submit main comment
const submitMain = async () => {
    if (mainProcessing.value || !mainForm.value.content.trim()) return;
    mainProcessing.value = true;
    successMessage.value = ''; errorMessage.value = '';
    try {
        const formData = new FormData();
        formData.append('content', mainForm.value.content);
        formData.append('rating', mainForm.value.rating);
        if (mainForm.value.image) formData.append('image', mainForm.value.image);
        
        const response = await fetch(`/destinations/${props.destination.slug}/comments`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            comments.value.unshift(data.comment);
            total.value++;
            mainForm.value = { content: '', rating: 5, image: null };
            mainImagePreview.value = null;
            successMessage.value = data.message;
            setTimeout(() => successMessage.value = '', 3000);
            emit('commentAdded');
        } else { errorMessage.value = data.message || 'Gagal menambah komentar.'; }
    } catch (e) { errorMessage.value = 'Terjadi kesalahan. Coba lagi.'; }
    mainProcessing.value = false;
};

// Submit reply
const submitReply = async (parentComment) => {
    if (replyProcessing.value || !replyForm.value.content.trim()) return;
    replyProcessing.value = true;
    try {
        const formData = new FormData();
        let content = replyForm.value.content;
        if (replyToUser.value && !content.startsWith('@')) content = `@${replyToUser.value} ${content}`;
        formData.append('content', content);
        formData.append('parent_id', parentComment.id);
        if (replyForm.value.image) formData.append('image', replyForm.value.image);
        
        const response = await fetch(`/destinations/${props.destination.slug}/comments`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            if (!parentComment.replies) parentComment.replies = [];
            parentComment.replies.push(data.comment);
            parentComment.replies_count = (parentComment.replies_count || 0) + 1;
            showReplies.value[parentComment.id] = true;
            activeReplyId.value = null;
            replyForm.value = { content: '', image: null };
            replyImagePreview.value = null;
            replyToUser.value = null;
        }
    } catch (e) { console.error('Failed to submit reply:', e); }
    replyProcessing.value = false;
};

const startReply = (comment, mentionUser = null) => {
    activeReplyId.value = comment.id;
    replyToUser.value = mentionUser;
    replyForm.value = { content: mentionUser ? `@${mentionUser} ` : '', image: null };
    replyImagePreview.value = null;
    showReplies.value[comment.id] = true;
    nextTick(() => document.querySelector(`#reply-input-${comment.id}`)?.focus());
};

const cancelReply = () => { activeReplyId.value = null; replyForm.value = { content: '', image: null }; replyImagePreview.value = null; replyToUser.value = null; };

const toggleLike = async (comment) => {
    if (!isLoggedIn.value) { window.location.href = '/login'; return; }
    if (comment.is_disliked) { comment.is_disliked = false; comment.dislikes_count = Math.max(0, (comment.dislikes_count || 0) - 1); }
    comment.is_liked = !comment.is_liked;
    comment.likes_count = comment.is_liked ? (comment.likes_count || 0) + 1 : Math.max(0, (comment.likes_count || 0) - 1);
    try { await fetch(`/destinations/comments/${comment.id}/toggle-like`, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' } }); }
    catch (e) { comment.is_liked = !comment.is_liked; comment.likes_count = comment.is_liked ? (comment.likes_count || 0) + 1 : Math.max(0, (comment.likes_count || 0) - 1); }
};

const toggleDislike = async (comment) => {
    if (!isLoggedIn.value) { window.location.href = '/login'; return; }
    if (comment.is_liked) { comment.is_liked = false; comment.likes_count = Math.max(0, (comment.likes_count || 0) - 1); }
    comment.is_disliked = !comment.is_disliked;
    comment.dislikes_count = comment.is_disliked ? (comment.dislikes_count || 0) + 1 : Math.max(0, (comment.dislikes_count || 0) - 1);
    try { await fetch(`/destinations/comments/${comment.id}/toggle-dislike`, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' } }); }
    catch (e) { comment.is_disliked = !comment.is_disliked; comment.dislikes_count = comment.is_disliked ? (comment.dislikes_count || 0) + 1 : Math.max(0, (comment.dislikes_count || 0) - 1); }
};

const onMainImageSelect = (e) => { const file = e.target.files[0]; if (file && file.size <= 5 * 1024 * 1024) { mainForm.value.image = file; mainImagePreview.value = URL.createObjectURL(file); } };
const onReplyImageSelect = (e) => { const file = e.target.files[0]; if (file && file.size <= 5 * 1024 * 1024) { replyForm.value.image = file; replyImagePreview.value = URL.createObjectURL(file); } };
const removeMainImage = () => { mainForm.value.image = null; mainImagePreview.value = null; };
const removeReplyImage = () => { replyForm.value.image = null; replyImagePreview.value = null; };
const toggleReplies = (id) => { showReplies.value[id] = !showReplies.value[id]; };
const getInitials = (name) => name?.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase() || 'U';
const getAvatarGradient = (name) => ['from-violet-500 to-purple-600', 'from-emerald-500 to-teal-600', 'from-blue-500 to-indigo-600', 'from-rose-500 to-pink-600', 'from-amber-500 to-orange-600', 'from-cyan-500 to-sky-600'][(name?.charCodeAt(0) || 0) % 6];
const formatTime = (c) => c.created_at_formatted || c.created_at || '';

onMounted(async () => { await fetchComments(); await nextTick(); const items = sectionRef.value?.querySelectorAll('.comment-item') || []; if (!items.length) return; ctx = gsap.context(() => { gsap.fromTo(items, { opacity: 0, y: 15 }, { opacity: 1, y: 0, duration: 0.4, stagger: 0.06, ease: 'power2.out', scrollTrigger: { trigger: sectionRef.value, start: 'top 85%' } }); }, sectionRef.value); });
onBeforeUnmount(() => { if (ctx) ctx.revert(); });
</script>

<template>
    <div ref="sectionRef" class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="px-4 py-3 border-b border-gray-100 bg-gradient-to-r from-emerald-50/80 via-white to-teal-50/80">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 flex items-center justify-center shadow-sm">
                        <MessageSquare class="w-4 h-4 text-white" />
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">Komentar & Ulasan</h2>
                        <p class="text-[10px] text-gray-500">{{ total }} pengalaman</p>
                    </div>
                </div>
                <div v-if="destination.rating" class="flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 border border-amber-100">
                    <Star class="w-3.5 h-3.5 text-amber-500 fill-amber-500" />
                    <span class="text-sm font-bold text-amber-700">{{ (parseFloat(destination.rating) || 0).toFixed(1) }}</span>
                </div>
            </div>
        </div>

        <!-- Comment Form Section -->
        <div class="p-3 bg-gray-50/50 border-b border-gray-100">
            <!-- Login Alert for Unauthenticated Users -->
            <div v-if="!isLoggedIn" class="mb-3 p-3 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <AlertCircle class="w-4 h-4 text-amber-500" />
                    <span class="text-[11px] font-medium text-amber-700">Silakan login untuk memberi komentar</span>
                </div>
                <a href="/login" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-500 text-white text-[10px] font-bold hover:bg-emerald-600 transition-colors">Login Sekarang</a>
            </div>

            <div v-if="successMessage" class="mb-2 p-2 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center gap-2">
                <CheckCircle class="w-3.5 h-3.5 text-emerald-500" />
                <span class="text-[11px] font-medium text-emerald-700">{{ successMessage }}</span>
            </div>
            <div v-if="errorMessage" class="mb-2 p-2 rounded-lg bg-red-50 border border-red-200 flex items-center gap-2">
                <AlertCircle class="w-3.5 h-3.5 text-red-500" />
                <span class="text-[11px] font-medium text-red-600">{{ errorMessage }}</span>
            </div>
            
            <form @submit.prevent="submitMain" class="space-y-2">
                <div class="flex items-center gap-2">
                    <span :class="['text-[10px]', isLoggedIn ? 'text-gray-500' : 'text-gray-400']">Rating:</span>
                    <div class="flex items-center gap-0.5">
                        <button 
                            v-for="i in 5" 
                            :key="i" 
                            type="button" 
                            @click="isLoggedIn && (mainForm.rating = i)" 
                            :disabled="!isLoggedIn"
                            :class="['p-0.5', !isLoggedIn ? 'cursor-not-allowed opacity-50' : '']"
                        >
                            <Star :class="['w-4 h-4 transition-colors', i <= mainForm.rating ? 'text-amber-400 fill-amber-400' : 'text-gray-300 hover:text-amber-200']" />
                        </button>
                    </div>
                </div>
                <textarea 
                    v-model="mainForm.content" 
                    :placeholder="isLoggedIn ? 'Tulis komentar atau ulasan...' : 'Login untuk menulis komentar...'" 
                    rows="2" 
                    :disabled="!isLoggedIn"
                    :class="['w-full px-3 py-2 rounded-lg border text-[11px] focus:outline-none resize-none transition-all', 
                        isLoggedIn 
                            ? 'border-gray-200 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-50 bg-white' 
                            : 'border-gray-200 bg-gray-100 text-gray-400 cursor-not-allowed']"
                    required
                ></textarea>
                <div v-if="mainImagePreview && isLoggedIn" class="relative inline-block">
                    <img :src="mainImagePreview" alt="Preview" class="h-16 w-auto rounded-lg object-cover border" />
                    <button type="button" @click="removeMainImage" class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 text-white rounded-full flex items-center justify-center text-[8px]"><X class="w-2.5 h-2.5" /></button>
                </div>
                <div class="flex items-center justify-between">
                    <label :class="['flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[10px] font-medium transition-colors', 
                        isLoggedIn 
                            ? 'cursor-pointer bg-gray-100 hover:bg-gray-200 text-gray-600' 
                            : 'cursor-not-allowed bg-gray-100 text-gray-400']">
                        <Camera class="w-3 h-3" /><span>Foto</span>
                        <input v-if="isLoggedIn" type="file" accept="image/*" @change="onMainImageSelect" class="hidden" />
                    </label>
                    <button 
                        type="submit" 
                        :disabled="!isLoggedIn || mainProcessing || !mainForm.content.trim()" 
                        :class="['px-3 py-1.5 rounded-lg text-[10px] font-bold flex items-center gap-1 transition-all', 
                            isLoggedIn 
                                ? 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white shadow-sm hover:shadow-md disabled:opacity-50' 
                                : 'bg-gray-300 text-gray-500 cursor-not-allowed']"
                        :title="!isLoggedIn ? 'Login terlebih dahulu untuk mengirim komentar' : ''"
                    >
                        <Send class="w-3 h-3" />{{ !isLoggedIn ? 'Login dulu' : (mainProcessing ? 'Mengirim...' : 'Kirim') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Comments List -->
        <div class="p-3 space-y-3 max-h-[500px] overflow-y-auto">
            <div v-if="loading && !comments.length" class="flex items-center justify-center py-8">
                <div class="w-5 h-5 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
            </div>
            
            <template v-for="comment in comments" :key="comment.id">
                <div class="comment-item">
                    <!-- Main Comment -->
                    <div class="group p-3 rounded-xl bg-gray-50/80 border border-gray-100 hover:border-gray-200 hover:shadow-sm transition-all">
                        <div v-if="comment.is_pinned" class="mb-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 text-[9px] font-bold">
                            <Pin class="w-2.5 h-2.5" /> Disematkan
                        </div>
                        <div class="flex gap-2.5">
                            <div :class="['w-8 h-8 rounded-lg flex items-center justify-center text-white font-bold text-[10px] flex-shrink-0 shadow-sm bg-gradient-to-br', getAvatarGradient(comment.user?.name)]">
                                <img v-if="comment.user?.avatar_url" :src="comment.user.avatar_url" class="w-full h-full rounded-lg object-cover" />
                                <span v-else>{{ getInitials(comment.user?.name) }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-[11px] font-semibold text-gray-900">{{ comment.user?.name }}</span>
                                        <span v-if="comment.is_admin" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[8px] font-bold bg-emerald-500 text-white"><BadgeCheck class="w-2.5 h-2.5" />Admin</span>
                                        <span class="text-[9px] text-gray-400">{{ formatTime(comment) }}</span>
                                    </div>
                                    <div v-if="comment.rating" class="flex items-center gap-0.5">
                                        <Star v-for="i in 5" :key="i" :class="['w-2.5 h-2.5', i <= comment.rating ? 'text-amber-400 fill-amber-400' : 'text-gray-200']" />
                                    </div>
                                </div>
                                <p class="text-[11px] text-gray-700 leading-relaxed mb-2">{{ comment.content }}</p>
                                <div v-if="comment.image" class="mb-2">
                                    <img :src="comment.image" alt="Image" class="max-h-40 rounded-lg object-cover border" />
                                </div>
                                <!-- Actions -->
                                <div class="flex items-center gap-2 text-[9px]">
                                    <button @click="toggleLike(comment)" :class="['flex items-center gap-1 px-2 py-1 rounded-md transition-all', comment.is_liked ? 'bg-red-50 text-red-500' : 'hover:bg-gray-100 text-gray-500']">
                                        <Heart :class="['w-3 h-3', comment.is_liked ? 'fill-current' : '']" />{{ comment.likes_count || 0 }}
                                    </button>
                                    <button @click="toggleDislike(comment)" :class="['flex items-center gap-1 px-2 py-1 rounded-md transition-all', comment.is_disliked ? 'bg-gray-200 text-gray-700' : 'hover:bg-gray-100 text-gray-500']">
                                        <ThumbsDown class="w-3 h-3" />{{ comment.dislikes_count || 0 }}
                                    </button>
                                    <button v-if="isLoggedIn" @click="startReply(comment)" class="flex items-center gap-1 px-2 py-1 rounded-md hover:bg-blue-50 text-gray-500 hover:text-blue-500 transition-all">
                                        <Reply class="w-3 h-3" />Balas
                                    </button>
                                    <button v-if="comment.replies_count > 0" @click="toggleReplies(comment.id)" class="flex items-center gap-1 px-2 py-1 rounded-md bg-emerald-50 text-emerald-600">
                                        <MessageCircle class="w-3 h-3" />{{ comment.replies_count }}
                                        <ChevronDown v-if="!showReplies[comment.id]" class="w-2.5 h-2.5" />
                                        <ChevronUp v-else class="w-2.5 h-2.5" />
                                    </button>
                                </div>
                                
                                <!-- Inline Reply Form -->
                                <div v-if="activeReplyId === comment.id && isLoggedIn" class="mt-2 p-2 rounded-lg bg-blue-50/80 border border-blue-100">
                                    <div v-if="replyToUser" class="mb-1.5 flex items-center gap-1 text-[9px] text-blue-600">
                                        <AtSign class="w-2.5 h-2.5" />Membalas <strong>{{ replyToUser }}</strong>
                                    </div>
                                    <div class="flex gap-1.5">
                                        <input :id="`reply-input-${comment.id}`" v-model="replyForm.content" type="text" placeholder="Tulis balasan..." class="flex-1 px-2.5 py-1.5 rounded-md border border-blue-200 text-[10px] focus:outline-none focus:border-blue-400 bg-white" @keyup.enter="submitReply(comment)" />
                                        <label class="cursor-pointer flex items-center justify-center w-7 h-7 rounded-md bg-white border border-blue-200 text-blue-500">
                                            <Camera class="w-3 h-3" /><input type="file" accept="image/*" @change="onReplyImageSelect" class="hidden" />
                                        </label>
                                        <button @click="submitReply(comment)" :disabled="replyProcessing" class="px-2 py-1.5 rounded-md bg-blue-500 text-white text-[10px] font-bold disabled:opacity-50"><Send class="w-3 h-3" /></button>
                                        <button @click="cancelReply" class="px-2 py-1.5 rounded-md bg-gray-200 text-gray-600"><X class="w-3 h-3" /></button>
                                    </div>
                                    <div v-if="replyImagePreview" class="mt-1.5 relative inline-block">
                                        <img :src="replyImagePreview" class="h-12 rounded object-cover border" />
                                        <button @click="removeReplyImage" class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 text-white rounded-full text-[8px]"><X class="w-2 h-2" /></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Replies -->
                    <div v-if="showReplies[comment.id] && comment.replies?.length" class="ml-6 mt-1.5 space-y-1.5 pl-3 border-l-2 border-emerald-100">
                        <div v-for="reply in comment.replies" :key="reply.id" class="p-2 rounded-lg bg-white border border-gray-100">
                            <div class="flex gap-2">
                                <div :class="['w-6 h-6 rounded-md flex items-center justify-center text-white font-bold text-[8px] flex-shrink-0 bg-gradient-to-br', getAvatarGradient(reply.user?.name)]">
                                    <img v-if="reply.user?.avatar_url" :src="reply.user.avatar_url" class="w-full h-full rounded-md object-cover" />
                                    <span v-else>{{ getInitials(reply.user?.name) }}</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
                                        <span class="text-[10px] font-semibold text-gray-900">{{ reply.user?.name }}</span>
                                        <span v-if="reply.is_admin" class="px-1 py-0.5 rounded text-[7px] font-bold bg-emerald-500 text-white">Admin</span>
                                        <span class="text-[8px] text-gray-400">{{ formatTime(reply) }}</span>
                                    </div>
                                    <p class="text-[10px] text-gray-600 leading-relaxed">{{ reply.content }}</p>
                                    <div v-if="reply.image" class="mt-1"><img :src="reply.image" class="max-h-28 rounded object-cover border" /></div>
                                    <div class="flex items-center gap-1.5 mt-1 text-[8px]">
                                        <button @click="toggleLike(reply)" :class="['flex items-center gap-0.5 px-1.5 py-0.5 rounded transition-all', reply.is_liked ? 'bg-red-50 text-red-500' : 'hover:bg-gray-100 text-gray-500']">
                                            <Heart :class="['w-2.5 h-2.5', reply.is_liked ? 'fill-current' : '']" />{{ reply.likes_count || 0 }}
                                        </button>
                                        <button @click="toggleDislike(reply)" :class="['flex items-center gap-0.5 px-1.5 py-0.5 rounded transition-all', reply.is_disliked ? 'bg-gray-200 text-gray-700' : 'hover:bg-gray-100 text-gray-500']">
                                            <ThumbsDown class="w-2.5 h-2.5" />{{ reply.dislikes_count || 0 }}
                                        </button>
                                        <button v-if="isLoggedIn" @click="startReply(comment, reply.user?.name)" class="flex items-center gap-0.5 px-1.5 py-0.5 rounded hover:bg-blue-50 text-gray-500 hover:text-blue-500">
                                            <Reply class="w-2.5 h-2.5" />Balas
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <div v-if="!loading && !comments.length" class="text-center py-8">
                <MessageSquare class="w-10 h-10 text-gray-200 mx-auto mb-2" />
                <p class="text-[11px] font-medium text-gray-400">Belum ada komentar</p>
                <p class="text-[10px] text-gray-300">Jadilah yang pertama!</p>
            </div>
            
            <div v-if="hasMore" class="text-center pt-2">
                <button @click="fetchComments(true)" :disabled="loading" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-[10px] font-medium disabled:opacity-50">
                    {{ loading ? 'Memuat...' : 'Muat Lebih Banyak' }}
                </button>
            </div>
        </div>
    </div>
</template>
