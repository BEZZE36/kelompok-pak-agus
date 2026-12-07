<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { Bell, CheckCheck, Megaphone, CreditCard, Info, AlertTriangle, LogOut, User, Settings, MessageCircle } from '@/components/Icons';
import AdminChatPanel from './AdminChatPanel.vue';

const router = useRouter();

defineProps({
    admin: Object,
});

const notificationsOpen = ref(false);
const userMenuOpen = ref(false);
const chatPanelOpen = ref(false);
const loading = ref(false);
const unreadCount = ref(0);
const chatUnreadCount = ref(0);
const notifications = ref([]);
let chatPollingInterval = null;

// Check unread count on mount
onMounted(() => {
    checkUnread();
    checkChatUnread();
    setInterval(checkUnread, 60000);
    chatPollingInterval = setInterval(checkChatUnread, 15000);
});

onBeforeUnmount(() => {
    if (chatPollingInterval) {
        clearInterval(chatPollingInterval);
    }
});

const checkUnread = async () => {
    try {
        const response = await fetch('/admin/notifications/api');
        if (response.ok) {
            const data = await response.json();
            unreadCount.value = data.unread_count || 0;
        }
    } catch (e) {
        console.error('Failed to check notifications', e);
    }
};

const checkChatUnread = async () => {
    try {
        const response = await fetch('/api/admin/live-chat/unread-count', {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        if (response.ok) {
            const data = await response.json();
            // Show conversations with unread messages, not total messages
            chatUnreadCount.value = data.waiting_conversations || 0;
        }
    } catch (e) {
        // Silently fail on network errors
    }
};

const toggleChatPanel = () => {
    chatPanelOpen.value = !chatPanelOpen.value;
    notificationsOpen.value = false;
    userMenuOpen.value = false;
};

const loadNotifications = async () => {
    loading.value = true;
    try {
        const response = await fetch('/admin/notifications/api');
        if (response.ok) {
            const data = await response.json();
            notifications.value = data.notifications || [];
            unreadCount.value = data.unread_count || 0;
        }
    } catch (e) {
        console.error('Failed to load notifications', e);
    } finally {
        loading.value = false;
    }
};

const markAllRead = async () => {
    try {
        await fetch('/admin/notifications/api/mark-all-read', { 
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        });
        unreadCount.value = 0;
        notifications.value = notifications.value.map(n => ({ ...n, is_read: true }));
    } catch (e) {
        console.error('Failed to mark all as read', e);
    }
};

const toggleNotifications = () => {
    notificationsOpen.value = !notificationsOpen.value;
    userMenuOpen.value = false;
    chatPanelOpen.value = false;
    if (notificationsOpen.value) {
        loadNotifications();
    }
};

const toggleUserMenu = () => {
    userMenuOpen.value = !userMenuOpen.value;
    notificationsOpen.value = false;
    chatPanelOpen.value = false;
};

const logout = async () => {
    try {
        await fetch('/admin/logout', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        });
        router.push('/admin/login');
    } catch (e) {
        console.error('Logout failed:', e);
    }
};

const getIcon = (notification) => {
    const title = notification.title || '';
    if (title.includes('Booking') || notification.type === 'booking') return CreditCard;
    if (notification.type === 'announcement') return Megaphone;
    if (notification.type === 'error') return AlertTriangle;
    return Info;
};

// Semantic status colors only - no decorative palette
const getIconColor = (notification) => {
    const title = notification.title || '';
    if (title.includes('Berhasil') || notification.type === 'success') return 'bg-status-success/10 text-status-success';
    if (title.includes('Gagal') || notification.type === 'error') return 'bg-status-danger/10 text-status-danger';
    if (notification.type === 'booking') return 'bg-status-info/10 text-status-info';
    return 'bg-primary-500/10 text-primary-700';
};
</script>

<template>
    <div class="flex items-center gap-2 sm:gap-3">
        <!-- Live Chat -->
        <div class="relative">
            <button 
                @click="toggleChatPanel"
                :class="[
                    'relative p-2 rounded-lg transition-colors flex-shrink-0',
                    chatPanelOpen 
                        ? 'text-primary-700 bg-primary-50' 
                        : 'text-gray-500 hover:text-primary-700 hover:bg-primary-50'
                ]"
                title="Live Chat"
                aria-label="Live Chat"
            >
                <MessageCircle class="w-4 h-4" />
                <span 
                    v-if="chatUnreadCount > 0"
                    class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 bg-status-info text-white text-[10px] font-bold rounded-full flex items-center justify-center ring-2 ring-white px-1"
                >
                    {{ chatUnreadCount > 99 ? '99+' : chatUnreadCount }}
                </span>
            </button>
            
            <!-- Chat Panel -->
            <AdminChatPanel :visible="chatPanelOpen" @close="chatPanelOpen = false" />
        </div>

        <!-- Notifications -->
        <div class="relative" @mouseleave="notificationsOpen = false">
            <button 
                @click="toggleNotifications"
                class="relative p-2 rounded-lg text-gray-500 hover:text-primary-700 hover:bg-primary-50 transition-colors flex-shrink-0"
                aria-label="Notifikasi"
            >
                <Bell class="w-4 h-4" />
                <span 
                    v-if="unreadCount > 0"
                    class="absolute top-1 right-1 w-2 h-2 bg-status-danger rounded-full ring-2 ring-white"
                ></span>
            </button>

            <!-- Dropdown -->
            <Transition
                enter-active-class="transition ease-out duration-100"
                enter-from-class="opacity-0 translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition ease-in duration-75"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 translate-y-1"
            >
                <div 
                    v-if="notificationsOpen"
                    class="fixed left-2 right-2 top-14 sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-72 bg-white rounded-xl shadow-lg border border-gray-200 z-[100] overflow-hidden"
                >
                    <div class="flex items-center justify-between px-3 py-2.5 border-b border-gray-100 bg-gray-50">
                        <h3 class="text-sm font-bold text-gray-900">Notifikasi</h3>
                        <button 
                            v-if="unreadCount > 0"
                            @click="markAllRead"
                            class="text-xs text-primary-700 hover:text-primary-800 font-medium flex items-center gap-1"
                        >
                            <CheckCheck class="w-3.5 h-3.5" />
                            Tandai Dibaca
                        </button>
                    </div>

                    <div class="max-h-80 overflow-y-auto">
                        <div v-if="loading" class="flex items-center justify-center py-8">
                            <div class="w-6 h-6 border-2 border-primary-600 border-t-transparent rounded-full animate-spin" role="status" aria-label="Memuat notifikasi"></div>
                        </div>

                        <div v-else-if="notifications.length === 0" class="py-6 text-center">
                            <Bell class="w-10 h-10 mx-auto text-gray-300 mb-2" aria-hidden="true" />
                            <p class="text-xs text-gray-500">Tidak ada notifikasi</p>
                        </div>

                        <div v-else class="divide-y divide-gray-50">
                            <div 
                                v-for="notification in notifications"
                                :key="notification.id"
                                :class="[
                                    'flex items-start gap-3 px-4 py-3 transition-colors duration-200',
                                    notification.is_read ? 'bg-white' : 'bg-primary-50/60'
                                ]"
                            >
                                <div :class="['w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0', getIconColor(notification)]">
                                    <component :is="getIcon(notification)" class="w-4 h-4" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p :class="['text-xs truncate', notification.is_read ? 'text-gray-700' : 'text-gray-900 font-semibold']">
                                        {{ notification.title }}
                                    </p>
                                    <p class="text-[10px] text-gray-500 line-clamp-2 mt-0.5">{{ notification.message }}</p>
                                    <p class="text-[9px] text-gray-400 mt-0.5">{{ notification.time_ago }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </div>

        <!-- User Menu -->
        <div class="flex items-center gap-2 pl-2 border-l border-gray-200 flex-shrink-0" @mouseleave="userMenuOpen = false">
            <div class="hidden sm:block text-right">
                <p class="text-xs font-semibold text-gray-700">{{ admin?.name || 'Admin' }}</p>
                <p class="text-[10px] text-gray-400">{{ admin?.role?.replace('_', ' ')?.replace(/\b\w/g, l => l.toUpperCase()) || 'Admin' }}</p>
            </div>
            <div class="relative">
                <button @click="toggleUserMenu" class="group" aria-label="Menu akun admin">
                    <div class="w-8 h-8 rounded-lg bg-primary-700 flex items-center justify-center text-white text-sm font-bold ring-2 ring-white group-hover:bg-primary-800 transition-colors">
                        {{ admin?.name?.charAt(0)?.toUpperCase() || 'A' }}
                    </div>
                </button>

                <!-- Dropdown -->
                <Transition
                    enter-active-class="transition ease-out duration-100"
                    enter-from-class="opacity-0 translate-y-1"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition ease-in duration-75"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 translate-y-1"
                >
                    <div 
                        v-if="userMenuOpen"
                        class="absolute right-0 top-full mt-2 w-48 max-w-[calc(100vw-1.5rem)] bg-white rounded-lg shadow-lg border border-gray-200 z-[100] overflow-hidden p-1.5"
                    >
                        <RouterLink to="/admin/profile" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs text-gray-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                            <User class="w-3.5 h-3.5" />
                            Profil Saya
                        </RouterLink>
                        <RouterLink to="/admin/settings" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs text-gray-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                            <Settings class="w-3.5 h-3.5" />
                            Pengaturan
                        </RouterLink>
                        <div class="border-t border-gray-100 my-1"></div>
                        <button 
                            @click="logout"
                            class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs text-status-danger hover:bg-status-danger/10 transition-colors"
                        >
                            <LogOut class="w-3.5 h-3.5" />
                            Keluar
                        </button>
                    </div>
                </Transition>
            </div>
        </div>
    </div>
</template>
