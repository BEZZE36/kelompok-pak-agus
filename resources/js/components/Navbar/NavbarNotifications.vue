<script setup>
import { ref, onMounted, onBeforeUnmount, computed, watch } from 'vue';
import { Bell, BellOff, CheckCheck, Megaphone, CreditCard, Info, AlertTriangle, Clock, ArrowRight, X } from '@/components/Icons';
import NotificationSkeleton from '@/components/Skeleton/NotificationSkeleton.vue';
import { usePublicStore } from '@/stores/public';
import { fetchJson } from '@/utils/fetchJson';

const props = defineProps({ scrolled: Boolean, user: Object });

const isOpen = ref(false);
const loading = ref(false);
const unreadCount = ref(0);
const notifications = ref([]);
const isGuest = computed(() => !props.user);
const publicStore = usePublicStore();
let unreadInterval = null;

onMounted(() => {
    checkUnread();
    unreadInterval = setInterval(checkUnread, 60000);
});
onBeforeUnmount(() => {
    if (unreadInterval) clearInterval(unreadInterval);
});
watch(() => publicStore.announcements, () => {
    if (isGuest.value) checkGuestNotifications();
}, { deep: true });

const checkUnread = async () => { isGuest.value ? checkGuestNotifications() : checkAuthNotifications(); };

const checkGuestNotifications = async () => {
    const readIds = JSON.parse(localStorage.getItem('read_announcements') || '[]');
    unreadCount.value = publicStore.announcements.filter(a => !readIds.includes(a.id)).length;
};

const checkAuthNotifications = async () => {
    try {
        const data = await fetchJson('/notifications/unread-count');
        unreadCount.value = data.count;
    } catch {}
};

const loadNotifications = async () => {
    loading.value = true;
    isGuest.value ? await loadGuestNotifications() : await loadAuthNotifications();
};

const loadGuestNotifications = async () => {
    const readIds = JSON.parse(localStorage.getItem('read_announcements') || '[]');
    notifications.value = publicStore.announcements.map(a => ({ ...a, is_read: readIds.includes(a.id), time_ago: a.created_at, link: a.link_url || '#' }));
    unreadCount.value = notifications.value.filter(n => !n.is_read).length;
    loading.value = false;
};

const loadAuthNotifications = async () => {
    try {
        const data = await fetchJson('/notifications/recent');
        notifications.value = data.notifications || [];
        unreadCount.value = data.unread_count || 0;
    } catch {}
    finally { loading.value = false; }
};

const handleMarkRead = (notification) => { isGuest.value ? markGuestRead(notification) : markAuthRead(notification); };

const markGuestRead = (notification) => {
    let readIds = JSON.parse(localStorage.getItem('read_announcements') || '[]');
    if (!readIds.includes(notification.id)) {
        readIds.push(notification.id);
        localStorage.setItem('read_announcements', JSON.stringify(readIds));
        unreadCount.value = Math.max(0, unreadCount.value - 1);
        notifications.value = notifications.value.map(n => n.id === notification.id ? { ...n, is_read: true } : n);
    }
    if (notification.link && notification.link !== '#') { window.location.href = notification.link; }
};

const markAuthRead = async (notification) => {
    try {
        await fetch(`/notifications/${notification.id}/read`, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Content-Type': 'application/json' } });
        unreadCount.value = Math.max(0, unreadCount.value - 1);
        notifications.value = notifications.value.map(n => n.id === notification.id ? { ...n, is_read: true } : n);
        if (notification.link) { window.location.href = notification.link; }
    } catch (e) { console.error('Failed to mark as read', e); }
};

const markAllRead = () => {
    if (isGuest.value) {
        const allIds = notifications.value.map(n => n.id);
        const existing = JSON.parse(localStorage.getItem('read_announcements') || '[]');
        localStorage.setItem('read_announcements', JSON.stringify([...new Set([...existing, ...allIds])]));
    } else { fetch('/notifications/mark-all-read', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' } }); }
    unreadCount.value = 0;
    notifications.value = notifications.value.map(n => ({ ...n, is_read: true }));
};

const getIcon = (n) => {
    const t = n.title || '';
    if (t.includes('Berhasil') || n.type === 'payment_success') return CreditCard;
    if (t.includes('Gagal') || n.type === 'payment_failed') return AlertTriangle;
    if (n.type === 'announcement') return Megaphone;
    return Info;
};

// Semantic status colors only
const getIconColor = (n) => {
    const t = n.title || '';
    if (t.includes('Berhasil') || n.type === 'payment_success') return 'bg-status-success/10 text-status-success';
    if (t.includes('Gagal') || n.type === 'payment_failed') return 'bg-status-danger/10 text-status-danger';
    if (n.type === 'announcement') return 'bg-status-warning/10 text-status-warning';
    return 'bg-status-info/10 text-status-info';
};

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) loadNotifications();
};

const closeDropdown = () => {
    isOpen.value = false;
};
</script>

<template>
    <div class="relative flex items-center">
        <!-- Trigger Button - Responsive -->
        <button
            @click="toggleDropdown"
            :class="[
                'relative w-7 h-7 sm:w-8 sm:h-8 lg:w-10 lg:h-10 rounded-lg sm:rounded-xl flex items-center justify-center transition-colors duration-200',
                scrolled
                    ? 'text-gray-600 hover:text-primary-700 hover:bg-gray-100'
                    : 'text-white hover:bg-white/10'
            ]"
            aria-label="Notifikasi"
        >
            <Bell class="w-4 h-4 sm:w-4.5 sm:h-4.5 lg:w-5 lg:h-5" />

            <!-- Badge - Responsive -->
            <span
                v-if="unreadCount > 0"
                class="absolute -top-0.5 -right-0.5 min-w-[14px] sm:min-w-[16px] lg:min-w-[18px] h-[14px] sm:h-[16px] lg:h-[18px] px-0.5 sm:px-1 bg-status-danger rounded-full flex items-center justify-center text-[8px] sm:text-[9px] lg:text-[10px] text-white font-bold ring-1 sm:ring-2 ring-white"
            >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <!-- Backdrop -->
        <div v-if="isOpen" @click="closeDropdown" class="fixed inset-0 z-[90]"></div>

        <!-- Dropdown Menu -->
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-2"
        >
            <div v-if="isOpen" class="absolute right-0 top-full mt-3 w-[250px] sm:w-[280px] md:w-[300px] lg:w-[320px] bg-white rounded-xl sm:rounded-2xl shadow-xl border border-gray-200 z-[100] overflow-hidden">

                <!-- Header - Responsive -->
                <div class="relative px-3 sm:px-4 py-3 sm:py-4 bg-[#071b17]">
                    <!-- Close button -->
                    <button
                        @click.stop="closeDropdown"
                        class="absolute top-2 sm:top-3 right-2 sm:right-3 w-6 h-6 sm:w-7 sm:h-7 rounded-lg bg-white/15 hover:bg-white/25 flex items-center justify-center text-white transition-colors z-10"
                        aria-label="Tutup notifikasi"
                    >
                        <X class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                    </button>

                    <div class="flex items-center justify-between pr-6 sm:pr-8">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg sm:rounded-xl bg-primary-600 flex items-center justify-center">
                                <Bell class="w-4 h-4 sm:w-5 sm:h-5 text-white" />
                            </div>
                            <div>
                                <h3 class="font-bold text-white text-sm sm:text-base">Notifikasi</h3>
                                <p v-if="unreadCount > 0" class="text-[9px] sm:text-[10px] text-[#9db5aa]">{{ unreadCount }} belum dibaca</p>
                                <p v-else class="text-[9px] sm:text-[10px] text-[#9db5aa]">Semua sudah dibaca</p>
                            </div>
                        </div>

                        <button
                            v-if="unreadCount > 0"
                            @click="markAllRead"
                            class="hidden sm:flex items-center gap-1 sm:gap-1.5 px-2 sm:px-3 py-1 sm:py-1.5 bg-white/15 hover:bg-white/25 rounded-lg text-[9px] sm:text-[10px] font-semibold text-white transition-colors"
                        >
                            <CheckCheck class="w-3 h-3 sm:w-3.5 sm:h-3.5" />
                            Tandai Dibaca
                        </button>
                    </div>
                </div>

                <!-- Content -->
                <div class="max-h-80 overflow-y-auto">
                    <!-- Loading State - Skeleton -->
                    <div v-if="loading">
                        <NotificationSkeleton :count="3" />
                    </div>

                    <!-- Empty State - Responsive -->
                    <div v-else-if="notifications.length === 0" class="py-8 sm:py-10 lg:py-12 text-center px-4 sm:px-6">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 lg:w-16 lg:h-16 mx-auto mb-3 sm:mb-4 rounded-xl sm:rounded-2xl bg-gray-100 flex items-center justify-center">
                            <BellOff class="w-5 h-5 sm:w-6 sm:h-6 lg:w-7 lg:h-7 text-gray-300" />
                        </div>
                        <p class="font-medium text-gray-600 text-sm sm:text-base">Tidak ada notifikasi</p>
                        <p class="text-[11px] sm:text-xs text-gray-400 mt-1">Kami akan memberitahu Anda saat ada yang baru</p>
                    </div>

                    <!-- Notifications List -->
                    <div v-else class="p-2">
                        <button
                            v-for="n in notifications"
                            :key="n.id"
                            @click="handleMarkRead(n)"
                            :class="[
                                'group w-full flex items-start gap-3 p-3 rounded-xl text-left transition-colors duration-200',
                                n.is_read
                                    ? 'bg-white hover:bg-gray-50'
                                    : 'bg-primary-50/70 hover:bg-primary-50 border border-primary-100'
                            ]"
                        >
                            <!-- Icon -->
                            <div class="relative flex-shrink-0">
                                <div :class="['w-10 h-10 rounded-xl flex items-center justify-center', getIconColor(n)]">
                                    <component :is="getIcon(n)" class="w-5 h-5" />
                                </div>
                                <!-- Unread dot -->
                                <div v-if="!n.is_read" class="absolute -top-0.5 -right-0.5 w-3 h-3 bg-status-info rounded-full border-2 border-white"></div>
                            </div>

                            <!-- Content -->
                            <div class="flex-1 min-w-0">
                                <p :class="['text-sm truncate', n.is_read ? 'text-gray-700' : 'text-gray-900 font-semibold']">
                                    {{ n.title }}
                                </p>
                                <p class="text-xs text-gray-500 line-clamp-2 mt-0.5">
                                    {{ n.message || n.content }}
                                </p>
                                <div class="flex items-center gap-2 mt-2">
                                    <Clock class="w-3 h-3 text-gray-300" />
                                    <span class="text-[10px] text-gray-400">{{ n.time_ago }}</span>
                                </div>
                            </div>

                            <!-- Arrow -->
                            <ArrowRight class="w-4 h-4 text-gray-300 group-hover:text-primary-600 group-hover:translate-x-0.5 transition-all duration-200 flex-shrink-0 mt-1" />
                        </button>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-4 py-3 bg-gray-50 border-t border-gray-100">
                    <a
                        href="/notifications"
                        class="group flex items-center justify-center gap-2 text-xs font-semibold text-primary-700 hover:text-primary-800 transition-colors"
                    >
                        Lihat Semua Notifikasi
                        <ArrowRight class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" />
                    </a>
                </div>
            </div>
        </Transition>
    </div>
</template>
