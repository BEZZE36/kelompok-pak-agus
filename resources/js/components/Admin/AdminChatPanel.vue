<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { MessageCircle, X, Send, Users, Clock, CheckCheck, ChevronRight, Search, MoreVertical, Archive, RefreshCw } from '@/components/Icons';
import { getEcho } from '@/bootstrap';

const props = defineProps({
    visible: { type: Boolean, default: false }
});

const emit = defineEmits(['close']);

// State
const conversations = ref([]);
const selectedConversation = ref(null);
const messages = ref([]);
const newMessage = ref('');
const loading = ref(false);
const sendingMessage = ref(false);
const searchQuery = ref('');
const activeTab = ref('waiting'); // 'active', 'waiting', 'closed'
const unreadCount = ref(0);
const waitingCount = ref(0);
const isTyping = ref(false);
const typingUser = ref('');
const quickReplies = ref([]);
const showQuickReplies = ref(false);
let pollingInterval = null;
let typingTimeout = null;
let adminChannel = null;
let conversationChannel = null;
let echo = null;
let isMounted = false;

// Computed
const filteredConversations = computed(() => {
    let filtered = conversations.value;
    
    if (activeTab.value === 'waiting') {
        filtered = filtered.filter(c => c.status === 'waiting');
    } else if (activeTab.value === 'active') {
        filtered = filtered.filter(c => c.status === 'active');
    } else if (activeTab.value === 'closed') {
        filtered = filtered.filter(c => c.status === 'closed');
    }
    
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(c => 
            c.participant_name?.toLowerCase().includes(query) ||
            c.last_message?.message?.toLowerCase().includes(query)
        );
    }
    
    return filtered;
});

const counts = computed(() => ({
    waiting: conversations.value.filter(c => c.status === 'waiting').length,
    active: conversations.value.filter(c => c.status === 'active').length,
    closed: conversations.value.filter(c => c.status === 'closed').length,
}));

const conversationsWithUnread = computed(() => 
    conversations.value.filter(c => c.unread_count > 0).length
);

// Methods
const fetchConversations = async () => {
    try {
        const response = await fetch('/api/admin/live-chat/conversations', {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        if (!response.ok) return;
        const data = await response.json();
        if (data.success) {
            conversations.value = data.conversations.map(c => ({
                ...c,
                participant_name: c.user?.name || c.guest_name || 'Guest',
                participant_avatar: c.user?.avatar_url || null,
            }));
            waitingCount.value = data.counts?.waiting || 0;
        }
    } catch (error) {
        console.error('Error fetching conversations:', error);
    }
};

const fetchUnreadCount = async () => {
    try {
        const response = await fetch('/api/admin/live-chat/unread-count', {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        if (!response.ok) return;
        const data = await response.json();
        if (data.success) {
            unreadCount.value = data.total;
            waitingCount.value = data.waiting_conversations;
        }
    } catch (error) {
        console.error('Error fetching unread count:', error);
    }
};

const selectConversation = async (conversation) => {
    selectedConversation.value = conversation;
    loading.value = true;
    
    try {
        const response = await fetch(`/api/admin/live-chat/conversation/${conversation.id}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        if (!response.ok) return;
        const data = await response.json();
        if (data.success) {
            messages.value = data.messages;
            selectedConversation.value = {
                ...selectedConversation.value,
                ...data.conversation,
            };
            // Update conversation in list
            const index = conversations.value.findIndex(c => c.id === conversation.id);
            if (index !== -1) {
                conversations.value[index].unread_count = 0;
            }
            // Subscribe to real-time channel for this conversation
            await subscribeToConversation(conversation.id);
        }
    } catch (error) {
        console.error('Error loading conversation:', error);
    } finally {
        loading.value = false;
        scrollToBottom();
    }
};

const sendMessage = async () => {
    if (!newMessage.value.trim() || !selectedConversation.value || sendingMessage.value) return;
    
    const messageText = newMessage.value;
    newMessage.value = '';
    sendingMessage.value = true;
    
    // Optimistic update
    const tempMessage = {
        id: Date.now(),
        sender_type: 'admin',
        sender_name: 'Admin',
        message: messageText,
        is_read: false,
        formatted_time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }),
        created_at: new Date().toISOString(),
    };
    messages.value.push(tempMessage);
    scrollToBottom();
    
    try {
        const response = await fetch('/api/admin/live-chat/message', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                conversation_id: selectedConversation.value.id,
                message: messageText,
            })
        });
        const data = await response.json();
        if (data.success) {
            // Replace temp message with real one
            const index = messages.value.findIndex(m => m.id === tempMessage.id);
            if (index !== -1) {
                messages.value[index] = data.message;
            }
        }
    } catch (error) {
        console.error('Error sending message:', error);
        // Remove temp message on error
        messages.value = messages.value.filter(m => m.id !== tempMessage.id);
    } finally {
        sendingMessage.value = false;
    }
};

const sendTypingIndicator = async (isTyping) => {
    if (!selectedConversation.value) return;
    
    try {
        await fetch('/api/admin/live-chat/typing', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                conversation_id: selectedConversation.value.id,
                is_typing: isTyping,
            })
        });
    } catch (error) {
        // Ignore typing errors
    }
};

const handleTyping = () => {
    sendTypingIndicator(true);
    clearTimeout(typingTimeout);
    typingTimeout = setTimeout(() => {
        sendTypingIndicator(false);
    }, 2000);
};

const closeConversation = async () => {
    if (!selectedConversation.value) return;
    
    try {
        const response = await fetch(`/api/admin/live-chat/close/${selectedConversation.value.id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        });
        const data = await response.json();
        if (data.success) {
            selectedConversation.value.status = 'closed';
            await fetchConversations();
        }
    } catch (error) {
        console.error('Error closing conversation:', error);
    }
};

const reopenConversation = async () => {
    if (!selectedConversation.value) return;
    
    try {
        const response = await fetch(`/api/admin/live-chat/reopen/${selectedConversation.value.id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        });
        const data = await response.json();
        if (data.success) {
            selectedConversation.value.status = 'waiting';
            await fetchConversations();
        }
    } catch (error) {
        console.error('Error reopening conversation:', error);
    }
};

const markAsCompleted = async (conv) => {
    try {
        const response = await fetch(`/api/admin/live-chat/close/${conv.id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        });
        const data = await response.json();
        if (data.success) {
            await fetchConversations();
        }
    } catch (error) {
        console.error('Error marking conversation as completed:', error);
    }
};

const fetchQuickReplies = async () => {
    try {
        const response = await fetch('/api/admin/live-chat/quick-replies', {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        if (!response.ok) return;
        const data = await response.json();
        if (data.success) {
            quickReplies.value = data.quick_replies;
        }
    } catch (error) {
        console.error('Error fetching quick replies:', error);
    }
};

const useQuickReply = (reply) => {
    newMessage.value = reply.message;
    showQuickReplies.value = false;
};

const scrollToBottom = () => {
    setTimeout(() => {
        const container = document.getElementById('admin-chat-messages');
        if (container) container.scrollTop = container.scrollHeight;
    }, 50);
};

const formatTime = (dateString) => {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) return 'Baru saja';
    if (diff < 3600000) return `${Math.floor(diff / 60000)} menit lalu`;
    if (diff < 86400000) return `${Math.floor(diff / 3600000)} jam lalu`;
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
};

const getStatusColor = (status) => {
    switch (status) {
        case 'waiting': return 'bg-amber-500';
        case 'active': return 'bg-emerald-500';
        case 'closed': return 'bg-gray-400';
        default: return 'bg-gray-400';
    }
};

const goBack = () => {
    leaveConversationChannel();
    selectedConversation.value = null;
    messages.value = [];
};

// =====================
// WEBSOCKET REAL-TIME
// =====================

const subscribeToAdminChannel = async () => {
    try {
        echo = await getEcho();
    } catch (error) {
        console.warn('Koneksi real-time tidak tersedia, polling tetap aktif.', error);
        return;
    }

    if (!isMounted || !echo) {
        return;
    }
    
    // Subscribe to the admin channel for new conversations
    adminChannel = echo.private('chat.admin')
        .listen('.conversation.new', (data) => {
            // Add new conversation to list
            const exists = conversations.value.some(c => c.id === data.id);
            if (!exists) {
                conversations.value.unshift({
                    ...data,
                    participant_name: data.guest_name || 'Guest',
                    unread_count: 1,
                });
                waitingCount.value++;
            }
        })
        .listen('.message.new', (data) => {
            // Update unread count and last message in conversation list
            const conv = conversations.value.find(c => c.id === data.conversation_id);
            if (conv && data.sender_type !== 'admin') {
                conv.unread_count = (conv.unread_count || 0) + 1;
                conv.last_message_at = data.created_at;
                unreadCount.value++;
            }
        });
    
    console.log('Subscribed to admin real-time channel');
};

const subscribeToConversation = async (convId) => {
    if (!echo) {
        try {
            echo = await getEcho();
        } catch (error) {
            return;
        }
    }

    if (!isMounted || !echo) return;
    
    leaveConversationChannel();
    
    conversationChannel = echo.private(`chat.conversation.${convId}`)
        .listen('.message.new', (data) => {
            // Only add if it's from user (not our own message)
            if (data.sender_type !== 'admin') {
                const exists = messages.value.some(m => m.id === data.id);
                if (!exists) {
                    messages.value.push(data);
                    scrollToBottom();
                }
            }
        })
        .listen('.typing', (data) => {
            if (data.typer_type !== 'admin') {
                isTyping.value = data.is_typing;
                typingUser.value = data.typer_name || 'User';
                if (data.is_typing) scrollToBottom();
            }
        })
        .listen('.message.read', (data) => {
            if (data.reader_type !== 'admin') {
                messages.value = messages.value.map(msg => {
                    if (data.message_ids.includes(msg.id)) {
                        return { ...msg, is_read: true };
                    }
                    return msg;
                });
            }
        });
    
    console.log('Subscribed to conversation channel: ' + convId);
};

const leaveConversationChannel = () => {
    if (conversationChannel && echo && selectedConversation.value) {
        echo.leave(`chat.conversation.${selectedConversation.value.id}`);
        conversationChannel = null;
    }
};

const leaveAdminChannel = () => {
    if (adminChannel && echo) {
        echo.leave('chat.admin');
        adminChannel = null;
    }
};

// Lifecycle
onMounted(() => {
    isMounted = true;
    fetchConversations();
    fetchUnreadCount();
    fetchQuickReplies();
    
    // Subscribe to real-time admin channel
    subscribeToAdminChannel();
    
    // Poll for updates (fallback when WebSocket fails)
    pollingInterval = setInterval(() => {
        if (props.visible) {
            fetchUnreadCount();
            if (!selectedConversation.value) {
                fetchConversations();
            }
        }
    }, 10000); // Increased interval since we have WebSocket
});

onBeforeUnmount(() => {
    isMounted = false;
    if (pollingInterval) clearInterval(pollingInterval);
    if (typingTimeout) clearTimeout(typingTimeout);
    leaveConversationChannel();
    leaveAdminChannel();
});

// Watch for visibility changes
watch(() => props.visible, (newVal) => {
    if (newVal) {
        fetchConversations();
        fetchUnreadCount();
    }
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0 translate-x-4 scale-95"
            enter-to-class="opacity-100 translate-x-0 scale-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100 translate-x-0 scale-100"
            leave-to-class="opacity-0 translate-x-4 scale-95"
        >
            <div v-if="visible" class="fixed top-16 right-4 z-[9999] w-[calc(100vw-2rem)] sm:w-[400px] max-w-[calc(100vw-2rem)] h-[calc(100vh-100px)] max-h-[700px] rounded-2xl overflow-hidden shadow-2xl border border-gray-200/50">
                <!-- Glassmorphism Background -->
                <div class="absolute inset-0 bg-white/98 backdrop-blur-xl"></div>
                <div class="absolute inset-0 bg-gradient-to-br from-emerald-50/30 via-white/50 to-purple-50/30"></div>
            
            <!-- Header -->
            <div class="relative z-10 p-4 bg-gradient-to-r from-slate-800 to-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div v-if="selectedConversation" @click="goBack" class="cursor-pointer hover:bg-white/10 p-1 rounded-lg transition">
                        <ChevronRight class="w-5 h-5 rotate-180" />
                    </div>
                    <MessageCircle class="w-6 h-6" />
                    <div>
                        <h3 class="font-semibold text-sm">
                            {{ selectedConversation ? selectedConversation.participant_name : 'Live Chat' }}
                        </h3>
                        <p class="text-xs text-white/70">
                            <template v-if="selectedConversation">
                                <span :class="getStatusColor(selectedConversation.status)" class="inline-block w-2 h-2 rounded-full mr-1"></span>
                                {{ selectedConversation.status === 'active' ? 'Aktif' : selectedConversation.status === 'waiting' ? 'Menunggu' : 'Selesai' }}
                            </template>
                            <template v-else>
                                {{ conversationsWithUnread }} Pesan belum dibaca
                            </template>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button v-if="selectedConversation && selectedConversation.status !== 'closed'" 
                            @click="closeConversation"
                            class="p-2 hover:bg-white/10 rounded-lg transition" title="Tutup percakapan">
                        <Archive class="w-4 h-4" />
                    </button>
                    <button v-else-if="selectedConversation && selectedConversation.status === 'closed'" 
                            @click="reopenConversation"
                            class="p-2 hover:bg-white/10 rounded-lg transition" title="Buka kembali">
                        <RefreshCw class="w-4 h-4" />
                    </button>
                    <button @click="$emit('close')" class="p-2 hover:bg-white/10 rounded-lg transition">
                        <X class="w-5 h-5" />
                    </button>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="relative z-10 flex flex-col h-[calc(100%-64px)]">
                <!-- Conversation List View -->
                <template v-if="!selectedConversation">
                    <!-- Tabs -->
                    <div class="flex border-b border-gray-100">
                        <button 
                            v-for="tab in ['active', 'waiting', 'closed']" 
                            :key="tab"
                            @click="activeTab = tab"
                            :class="[
                                'flex-1 py-3 px-4 text-xs font-medium transition-all relative',
                                activeTab === tab 
                                    ? 'text-emerald-600' 
                                    : 'text-gray-500 hover:text-gray-700'
                            ]"
                        >
                            <span class="flex items-center justify-center gap-1.5">
                                {{ tab === 'active' ? 'Online' : tab === 'waiting' ? 'Menunggu' : 'Selesai' }}
                                <span v-if="counts[tab] > 0" 
                                      :class="[
                                          'text-[10px] px-1.5 py-0.5 rounded-full',
                                          tab === 'waiting' ? 'bg-amber-100 text-amber-700' :
                                          tab === 'active' ? 'bg-emerald-100 text-emerald-700' :
                                          'bg-gray-100 text-gray-600'
                                      ]">
                                    {{ counts[tab] }}
                                </span>
                            </span>
                            <span v-if="activeTab === tab" class="absolute bottom-0 left-0 right-0 h-0.5 bg-emerald-500"></span>
                        </button>
                    </div>
                    
                    <!-- Search -->
                    <div class="p-3 border-b border-gray-100">
                        <div class="relative">
                            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                            <input 
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari percakapan..."
                                class="w-full pl-9 pr-4 py-2 bg-gray-50 rounded-lg text-sm border-0 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white transition"
                            >
                        </div>
                    </div>
                    
                    <!-- Conversation List -->
                    <div class="flex-1 overflow-y-auto">
                        <div v-if="filteredConversations.length === 0" class="flex flex-col items-center justify-center h-full text-gray-400 p-8">
                            <MessageCircle class="w-12 h-12 mb-3 opacity-30" />
                            <p class="text-sm">Tidak ada percakapan</p>
                        </div>
                        
                        <div v-else class="divide-y divide-gray-50">
                            <div 
                                v-for="conv in filteredConversations" 
                                :key="conv.id"
                                @click="selectConversation(conv)"
                                class="p-4 hover:bg-gray-50 cursor-pointer transition-colors"
                            >
                                <div class="flex items-start gap-3">
                                    <!-- Avatar -->
                                    <div class="relative flex-shrink-0">
                                        <img 
                                            v-if="conv.participant_avatar"
                                            :src="conv.participant_avatar"
                                            :alt="conv.participant_name"
                                            class="w-10 h-10 rounded-full object-cover"
                                        >
                                        <div v-else class="w-10 h-10 rounded-full bg-gradient-to-br from-emerald-400 to-teal-500 flex items-center justify-center text-white font-medium text-sm">
                                            {{ conv.participant_name?.charAt(0)?.toUpperCase() || '?' }}
                                        </div>
                                        <span :class="['absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-white', getStatusColor(conv.status)]"></span>
                                    </div>
                                    
                                    <!-- Content -->
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="font-medium text-sm text-gray-900 truncate">
                                                {{ conv.participant_name }}
                                            </span>
                                            <span class="text-[10px] text-gray-400 flex-shrink-0 ml-2">
                                                {{ formatTime(conv.last_message_at || conv.created_at) }}
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <p class="text-xs text-gray-500 truncate flex-1">
                                                {{ conv.last_message?.message || 'Percakapan baru' }}
                                            </p>
                                            <div class="flex items-center gap-1.5 ml-2 flex-shrink-0">
                                                <span v-if="conv.unread_count > 0" class="bg-emerald-500 text-white text-[10px] px-1.5 py-0.5 rounded-full">
                                                    {{ conv.unread_count }}
                                                </span>
                                                <button 
                                                    v-if="conv.status === 'waiting'" 
                                                    @click.stop="markAsCompleted(conv)"
                                                    class="bg-gray-100 hover:bg-emerald-100 text-gray-600 hover:text-emerald-600 text-[10px] px-2 py-0.5 rounded transition"
                                                    title="Tandai selesai"
                                                >
                                                    Selesai
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
                
                <!-- Chat View -->
                <template v-else>
                    <!-- Messages -->
                    <div id="admin-chat-messages" class="flex-1 overflow-y-auto p-4 space-y-4">
                        <div v-if="loading" class="flex items-center justify-center h-full">
                            <div class="animate-spin w-8 h-8 border-4 border-emerald-500 border-t-transparent rounded-full"></div>
                        </div>
                        
                        <template v-else>
                            <div 
                                v-for="msg in messages" 
                                :key="msg.id"
                                :class="['flex gap-2', msg.sender_type === 'admin' ? 'justify-end' : 'justify-start']"
                            >
                                <!-- User avatar -->
                                <div v-if="msg.sender_type !== 'admin'" class="flex-shrink-0 w-7 h-7 rounded-full bg-gradient-to-br from-violet-400 to-purple-500 flex items-center justify-center text-white text-xs">
                                    {{ msg.sender_name?.charAt(0)?.toUpperCase() || 'U' }}
                                </div>
                                
                                <div class="max-w-[70%]">
                                    <div :class="[
                                        'px-3 py-2 text-sm rounded-2xl',
                                        msg.sender_type === 'admin'
                                            ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white rounded-tr-md'
                                            : msg.sender_type === 'system'
                                                ? 'bg-gray-100 text-gray-500 text-center text-xs italic'
                                                : 'bg-white text-gray-700 border border-gray-100 rounded-tl-md shadow-sm'
                                    ]">
                                        {{ msg.message }}
                                    </div>
                                    <div :class="['text-[10px] text-gray-400 mt-1 flex items-center gap-1', msg.sender_type === 'admin' ? 'justify-end' : 'justify-start']">
                                        {{ msg.formatted_time }}
                                        <CheckCheck v-if="msg.sender_type === 'admin' && msg.is_read" class="w-3 h-3 text-emerald-500" />
                                    </div>
                                </div>
                                
                                <!-- Admin avatar -->
                                <div v-if="msg.sender_type === 'admin'" class="flex-shrink-0 w-7 h-7 rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white text-xs">
                                    A
                                </div>
                            </div>
                            
                            <!-- Typing indicator -->
                            <div v-if="isTyping" class="flex gap-2 justify-start">
                                <div class="w-7 h-7 rounded-full bg-gradient-to-br from-violet-400 to-purple-500 flex items-center justify-center text-white text-xs">
                                    {{ typingUser?.charAt(0)?.toUpperCase() || 'U' }}
                                </div>
                                <div class="bg-white border border-gray-100 rounded-2xl rounded-tl-md px-4 py-3 shadow-sm">
                                    <div class="flex gap-1">
                                        <span class="w-2 h-2 bg-gray-300 rounded-full animate-bounce" style="animation-delay: 0ms"></span>
                                        <span class="w-2 h-2 bg-gray-300 rounded-full animate-bounce" style="animation-delay: 150ms"></span>
                                        <span class="w-2 h-2 bg-gray-300 rounded-full animate-bounce" style="animation-delay: 300ms"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    
                    <!-- Quick Replies -->
                    <Transition
                        enter-active-class="transition-all duration-200"
                        enter-from-class="opacity-0 translate-y-2"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition-all duration-150"
                        leave-from-class="opacity-100 translate-y-0"
                        leave-to-class="opacity-0 translate-y-2"
                    >
                        <div v-if="showQuickReplies" class="border-t border-gray-100 bg-gray-50 max-h-32 overflow-y-auto">
                            <div class="p-2 space-y-1">
                                <template v-for="(replies, category) in quickReplies" :key="category">
                                    <div v-for="reply in replies" :key="reply.id"
                                         @click="useQuickReply(reply)"
                                         class="p-2 bg-white rounded-lg hover:bg-emerald-50 cursor-pointer transition text-xs border border-gray-100">
                                        <span class="font-medium text-emerald-600">{{ reply.title }}</span>
                                        <p class="text-gray-500 truncate">{{ reply.message }}</p>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </Transition>
                    
                    <!-- Input Area -->
                    <div v-if="selectedConversation.status !== 'closed'" class="p-3 border-t border-gray-100 bg-white/80">
                        <form @submit.prevent="sendMessage" class="flex items-center gap-2">
                            <button 
                                type="button"
                                @click="showQuickReplies = !showQuickReplies"
                                :class="['p-2 rounded-lg transition', showQuickReplies ? 'bg-emerald-100 text-emerald-600' : 'bg-gray-100 text-gray-500 hover:bg-gray-200']"
                                title="Template Cepat"
                            >
                                <MoreVertical class="w-4 h-4" />
                            </button>
                            <input 
                                v-model="newMessage"
                                @input="handleTyping"
                                type="text" 
                                placeholder="Ketik balasan..." 
                                class="flex-1 px-4 py-2.5 bg-gray-50 border-0 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500/20 focus:bg-white transition"
                            >
                            <button 
                                type="submit"
                                :disabled="!newMessage.trim() || sendingMessage"
                                class="p-2.5 bg-gradient-to-br from-emerald-500 to-teal-600 text-white rounded-xl shadow-lg shadow-emerald-500/20 hover:shadow-emerald-500/40 disabled:opacity-50 disabled:cursor-not-allowed transition-all hover:scale-105 active:scale-95"
                            >
                                <Send class="w-4 h-4" />
                            </button>
                        </form>
                    </div>
                    
                    <!-- Closed conversation notice -->
                    <div v-else class="p-4 border-t border-gray-100 bg-gray-50 text-center">
                        <p class="text-sm text-gray-500">Percakapan telah ditutup</p>
                        <button @click="reopenConversation" class="mt-2 text-sm text-emerald-600 hover:text-emerald-700 font-medium">
                            Buka Kembali
                        </button>
                    </div>
                </template>
            </div>
        </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* Custom scrollbar */
::-webkit-scrollbar {
    width: 4px;
}

::-webkit-scrollbar-track {
    background: transparent;
}

::-webkit-scrollbar-thumb {
    background: rgba(16, 185, 129, 0.2);
    border-radius: 20px;
}

::-webkit-scrollbar-thumb:hover {
    background: rgba(16, 185, 129, 0.4);
}
</style>
