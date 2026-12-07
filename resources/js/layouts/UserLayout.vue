<script setup>
/**
 * User Layout
 * For user dashboard, profile, bookings pages
 */
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { useUIStore } from '@/stores/ui';
import { useAuthStore } from '@/stores/auth';
import GlobalToast from '@/components/GlobalToast.vue';

// Accessibility: Escape key handler
const handleEscapeKey = (e) => {
    if (e.key === 'Escape' && mobileMenuOpen.value) {
        mobileMenuOpen.value = false;
    }
};
import {
    User, Home, Calendar, Heart, Star, Bell, Settings, LogOut, Menu, X,
    ChevronRight, Ticket, MapPin
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();
const ui = useUIStore();
const authStore = useAuthStore();

const user = computed(() => authStore.user);
const mobileMenuOpen = ref(false);
const isLoading = ref(true);

// Fetch current user via Pinia auth store
onMounted(async () => {
    try {
        await authStore.fetchUser();
        if (!authStore.isAuthenticated) {
            router.push({ name: 'login' });
        }
    } catch (e) {
        router.push({ name: 'login' });
    } finally {
        isLoading.value = false;
    }
});

onMounted(() => {
    window.addEventListener('keydown', handleEscapeKey);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleEscapeKey);
});

const menuItems = [
    { name: 'Dashboard', icon: Home, route: 'user.dashboard' },
    { name: 'Booking Saya', icon: Ticket, route: 'user.bookings.index' },
    { name: 'Wishlist', icon: Heart, route: 'user.wishlist' },
    { name: 'Ulasan', icon: Star, route: 'user.reviews' },
    { name: 'Notifikasi', icon: Bell, route: 'user.notifications' },
    { name: 'Profil', icon: User, route: 'user.profile' },
];

const isActive = (routeName) => route.name === routeName;

const logout = async () => {
    try {
        await authStore.logout();
    } catch (e) {
        ui.error('Gagal logout');
    }
};
</script>

<template>
    <div class="min-h-screen bg-[#f6f8f6]">
        <!-- Skip to Content -->
        <a href="#main-content" class="skip-to-content">Langsung ke konten utama</a>

        <GlobalToast />

        <!-- Loading State -->
        <div v-if="isLoading" class="min-h-screen flex items-center justify-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600" role="status" aria-label="Memuat"></div>
        </div>

        <template v-else>
            <!-- Mobile Header -->
            <header aria-label="Header mobile" class="lg:hidden sticky top-0 z-40 bg-white border-b border-gray-100 px-4 py-3">
                <div class="flex items-center justify-between">
                    <RouterLink to="/" class="flex items-center gap-2">
                        <img src="/assets/tnll-logo.png" alt="TNLL" class="h-8 w-8 object-contain">
                        <span class="font-bold text-gray-900">TNLL</span>
                    </RouterLink>
                    <button
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="p-2 rounded-lg hover:bg-gray-100"
                        :aria-expanded="mobileMenuOpen"
                        aria-label="Menu navigasi"
                    >
                        <component :is="mobileMenuOpen ? X : Menu" class="w-6 h-6 text-gray-600" />
                    </button>
                </div>
            </header>

            <div class="flex">
                <!-- Sidebar -->
                <aside :class="[
                    'fixed lg:sticky top-0 left-0 z-50 lg:z-auto h-screen w-64 bg-white border-r border-gray-100 transition-transform duration-200 lg:translate-x-0',
                    mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'
                ]" aria-label="Sidebar pengguna">
                    <!-- Logo -->
                    <div class="hidden lg:flex items-center gap-3 px-6 py-6 border-b border-gray-100">
                        <RouterLink to="/" class="flex items-center gap-3">
                            <img src="/assets/tnll-logo.png" alt="TNLL" class="h-10 w-10 object-contain">
                            <div>
                                <p class="font-bold text-gray-900">TNLL Explore</p>
                                <p class="text-xs text-gray-500">User Dashboard</p>
                            </div>
                        </RouterLink>
                    </div>

                    <!-- User Info -->
                    <div class="px-6 py-4 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <img :src="user?.avatar || `https://ui-avatars.com/api/?name=${user?.name}&background=157a57&color=fff`"
                                 :alt="user?.name" class="w-10 h-10 rounded-full">
                            <div class="min-w-0">
                                <p class="font-semibold text-gray-900 truncate">{{ user?.name || 'User' }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ user?.email }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Menu -->
                    <nav aria-label="Menu pengguna" class="p-4 space-y-1">
                        <RouterLink v-for="item in menuItems" :key="item.route"
                            :to="{ name: item.route }"
                            :class="[
                                'sidebar-item flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-colors',
                                isActive(item.route)
                                    ? 'bg-primary-600 text-white'
                                    : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'
                            ]"
                            @click="mobileMenuOpen = false"
                        >
                            <component :is="item.icon" class="w-5 h-5" />
                            <span>{{ item.name }}</span>
                            <ChevronRight v-if="isActive(item.route)" class="w-4 h-4 ml-auto" />
                        </RouterLink>
                    </nav>

                    <!-- Logout -->
                    <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-100">
                        <button @click="logout" aria-label="Keluar dari akun" class="flex items-center gap-3 w-full px-4 py-3 rounded-xl text-sm font-medium text-status-danger hover:bg-status-danger/10 transition-colors">
                            <LogOut class="w-5 h-5" />
                            <span>Logout</span>
                        </button>
                    </div>
                </aside>

                <!-- Overlay -->
                <div v-if="mobileMenuOpen" @click="mobileMenuOpen = false" aria-hidden="true" class="fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

                <!-- Main Content -->
                <main id="main-content" class="flex-1 min-h-screen lg:min-h-[calc(100vh)] p-4 lg:p-8">
                    <slot />
                </main>
            </div>
        </template>
    </div>
</template>
