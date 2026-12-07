<script setup>
/**
 * User Activity Log Page
 * Shows the user's activity history (login, logout, profile updates, etc.)
 */
import { ref, onMounted, computed } from 'vue';

const activities = ref([]);
const pagination = ref({});
const loading = ref(true);
const currentPage = ref(1);

const fetchActivities = async (page = 1) => {
    loading.value = true;
    try {
        const res = await fetch(`/api/activity-log?page=${page}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include',
        });
        if (res.ok) {
            const data = await res.json();
            activities.value = data.data || [];
            pagination.value = data;
            currentPage.value = data.current_page;
        }
    } catch (e) { /* silently fail */ }
    finally { loading.value = false; }
};

const actionIcons = {
    login: '🔑', logout: '🚪', password_change: '🔒',
    profile_update: '👤', avatar_update: '🖼️',
    booking: '🎫', wishlist: '❤️', create: '➕',
    update: '✏️', delete: '🗑️', view: '👁️',
};

const actionColors = {
    login: 'from-purple-500/20 to-purple-600/10 border-purple-500/30',
    logout: 'from-gray-500/20 to-gray-600/10 border-gray-500/30',
    password_change: 'from-amber-500/20 to-amber-600/10 border-amber-500/30',
    profile_update: 'from-teal-500/20 to-teal-600/10 border-teal-500/30',
    avatar_update: 'from-pink-500/20 to-pink-600/10 border-pink-500/30',
    booking: 'from-indigo-500/20 to-indigo-600/10 border-indigo-500/30',
    wishlist: 'from-rose-500/20 to-rose-600/10 border-rose-500/30',
};

const getIcon = (action) => actionIcons[action] || '📌';
const getColor = (action) => actionColors[action] || 'from-slate-500/20 to-slate-600/10 border-slate-500/30';

const formatDate = (dateStr) => {
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const totalPages = computed(() => pagination.value.last_page || 1);

onMounted(() => fetchActivities());
</script>

<template>
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-white mb-2">Riwayat Aktivitas</h1>
            <p class="text-gray-400 text-sm">Catatan semua aktivitas akun Anda</p>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="space-y-3">
            <div v-for="i in 5" :key="i" class="h-16 bg-slate-800/50 rounded-xl animate-pulse"></div>
        </div>

        <!-- Empty -->
        <div v-else-if="!activities.length" class="text-center py-16">
            <div class="text-4xl mb-4">📋</div>
            <h3 class="text-lg font-semibold text-white mb-1">Belum ada aktivitas</h3>
            <p class="text-gray-400 text-sm">Aktivitas Anda akan muncul di sini.</p>
        </div>

        <!-- Activity List -->
        <div v-else class="space-y-3">
            <div v-for="log in activities" :key="log.id"
                 class="bg-gradient-to-r border rounded-xl p-4 transition-all duration-300 hover:scale-[1.01]"
                 :class="getColor(log.action)">
                <div class="flex items-start gap-3">
                    <div class="text-2xl flex-shrink-0 mt-0.5">{{ getIcon(log.action) }}</div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-white font-medium">{{ log.description }}</p>
                        <div class="flex flex-wrap items-center gap-2 mt-1">
                            <span class="text-xs text-gray-400">{{ formatDate(log.created_at) }}</span>
                            <span v-if="log.ip_address" class="text-xs text-gray-500">• IP: {{ log.ip_address }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="totalPages > 1" class="flex justify-center gap-2 mt-8">
            <button v-for="page in totalPages" :key="page"
                    @click="fetchActivities(page)"
                    :class="page === currentPage ? 'bg-indigo-500 text-white' : 'bg-slate-800/50 text-gray-400 hover:bg-slate-700/50'"
                    class="w-10 h-10 rounded-lg text-sm font-medium transition-all duration-200">
                {{ page }}
            </button>
        </div>
    </div>
</template>
