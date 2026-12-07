<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { Menu, Search, Clock } from '@/components/Icons';

// Import admin partials
import SidebarNavKonten from '@/components/Admin/SidebarNavKonten.vue';
import SidebarNavManajemen from '@/components/Admin/SidebarNavManajemen.vue';
import SidebarNavLaporan from '@/components/Admin/SidebarNavLaporan.vue';
import SidebarNavPengaturan from '@/components/Admin/SidebarNavPengaturan.vue';
import AdminHeaderControls from '@/components/Admin/AdminHeaderControls.vue';
import GlobalSearchModal from '@/components/Admin/GlobalSearchModal.vue';
import PageTransition from '@/components/Admin/PageTransition.vue';
import MobileBottomNav from '@/components/Admin/MobileBottomNav.vue';
import GlobalToast from '@/components/GlobalToast.vue';

// Reactive state for admin data
const admin = ref(null);
const layoutLoading = ref(true);
let sessionCheckInterval = null;

const route = useRoute();
const router = useRouter();

// Session check for real-time updates and auto-logout
const checkSessionValidity = async () => {
    if (!admin.value) return;

    try {
        const response = await fetch('/admin/api/session-check', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'include',
        });

        const data = await response.json();

        if (!response.ok || !data.valid) {
            // Session invalid or password changed
            if (data.reason === 'password_changed') {
                alert(data.message || 'Password Anda telah diubah. Silakan login kembali.');
            }
            // Redirect to login
            window.location.href = data.redirect || '/admin/login';
            return;
        }

        // Update admin data if changed
        if (data.admin) {
            admin.value = data.admin;
        }
    } catch (e) {
        // Silently fail on network errors
        console.warn('Admin session check failed', e);
    }
};

// Fetch admin data from API
const fetchAdminData = async () => {
    try {
        const response = await fetch('/admin/api/me', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });

        if (!response.ok) {
            // Not authenticated, redirect to login
            if (response.status === 401) {
                router.push('/admin/login');
                return;
            }
            throw new Error('Failed to fetch admin data');
        }

        admin.value = await response.json();
    } catch (err) {
        console.error('Error fetching admin:', err);
    } finally {
        layoutLoading.value = false;
    }
};

const sidebarOpen = ref(true);
const sidebarCollapsed = ref(false);
const isMobile = ref(false);

// Global Search
const showGlobalSearch = ref(false);

const openGlobalSearch = () => {
    showGlobalSearch.value = true;
};

const closeGlobalSearch = () => {
    showGlobalSearch.value = false;
};

// Keyboard shortcut for global search
const handleKeydown = (e) => {
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault();
        openGlobalSearch();
    }
    if (e.key === 'Escape' && showGlobalSearch.value) {
        closeGlobalSearch();
    }
};

// Check if mobile on mount
const checkMobile = () => {
    isMobile.value = window.innerWidth < 1024;
    if (isMobile.value) {
        sidebarOpen.value = false;
    } else {
        sidebarOpen.value = true;
    }
};

onMounted(() => {
    fetchAdminData(); // Fetch admin data from API
    checkMobile();
    window.addEventListener('resize', checkMobile);
    window.addEventListener('keydown', handleKeydown);

    // Start session check interval (every 30 seconds) for real-time updates
    sessionCheckInterval = setInterval(checkSessionValidity, 30000);

    updateTime();
    setInterval(updateTime, 60000);
});

onUnmounted(() => {
    window.removeEventListener('resize', checkMobile);
    window.removeEventListener('keydown', handleKeydown);
    // Clear session check interval
    if (sessionCheckInterval) {
        clearInterval(sessionCheckInterval);
        sessionCheckInterval = null;
    }
});

// Toggle sidebar via logo click (desktop only)
const toggleSidebarViaLogo = () => {
    if (!isMobile.value) {
        sidebarCollapsed.value = !sidebarCollapsed.value;
    }
};

const toggleSidebar = () => {
    if (isMobile.value) {
        sidebarOpen.value = !sidebarOpen.value;
    } else {
        sidebarCollapsed.value = !sidebarCollapsed.value;
    }
};

const closeSidebar = () => {
    if (isMobile.value) {
        sidebarOpen.value = false;
    }
};

// Current time for footer
const currentTime = ref('');
const updateTime = () => {
    const now = new Date();
    currentTime.value = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
};

// Computed sidebar width
const sidebarWidth = computed(() => {
    if (isMobile.value) return 'w-[280px]';
    return sidebarCollapsed.value ? 'w-[70px]' : 'w-[260px]';
});

const mainMargin = computed(() => {
    if (isMobile.value) return '';
    return sidebarCollapsed.value ? 'lg:ml-[70px]' : 'lg:ml-[260px]';
});
</script>

<template>
    <div class="min-h-screen bg-[#f6f8f6]">
        <!-- Skip to Content -->
        <a href="#main-content" class="skip-to-content">Langsung ke konten utama</a>

        <!-- Global Search Modal -->
        <GlobalSearchModal :show="showGlobalSearch" @close="closeGlobalSearch" />

        <div class="flex min-h-screen w-full">
            <!-- Sidebar (hidden on mobile - using bottom nav) -->
            <aside
                v-if="!isMobile"
                aria-label="Sidebar admin"
                :class="[
                    'fixed inset-y-0 left-0 z-50 flex flex-col bg-[#071b17] border-r border-[#1d4335]',
                    sidebarWidth,
                    'transition-[width] duration-200 ease-out',
                ]"
            >
                <!-- Logo Header - clickable to toggle sidebar -->
                <div class="h-16 px-3 flex items-center justify-between border-b border-[#1d4335]">
                    <!-- Expanded Logo - Click to collapse -->
                    <button
                        v-if="!sidebarCollapsed || isMobile"
                        @click="toggleSidebarViaLogo"
                        class="flex items-center gap-2.5 cursor-pointer text-left"
                        :title="sidebarCollapsed ? 'Perluas Sidebar' : 'Ciutkan Sidebar'"
                    >
                        <img src="/assets/tnll-logo.png" alt="TNLL" class="w-9 h-9 rounded-xl bg-[#0c211b] p-1 object-contain ring-1 ring-[#1d4335]">
                        <span class="text-sm font-bold text-white">TNLL <span class="text-[#9db5aa] font-semibold">Admin</span></span>
                    </button>

                    <!-- Collapsed Logo - Click to expand -->
                    <button
                        v-else
                        @click="toggleSidebarViaLogo"
                        class="w-full flex justify-center cursor-pointer"
                        title="Perluas Sidebar"
                    >
                        <img src="/assets/tnll-logo.png" alt="TNLL" class="w-9 h-9 rounded-xl bg-[#0c211b] p-1 object-contain ring-1 ring-[#1d4335]">
                    </button>
                </div>

                <!-- Navigation Sections -->
                <nav aria-label="Menu admin" class="flex-1 px-2 py-3 space-y-0.5 overflow-y-auto sidebar-scroll">
                    <SidebarNavKonten :collapsed="sidebarCollapsed && !isMobile" :admin="admin" @navigate="closeSidebar" />
                    <SidebarNavManajemen :collapsed="sidebarCollapsed && !isMobile" :admin="admin" @navigate="closeSidebar" />
                    <SidebarNavLaporan :collapsed="sidebarCollapsed && !isMobile" :admin="admin" @navigate="closeSidebar" />
                    <SidebarNavPengaturan :collapsed="sidebarCollapsed && !isMobile" :admin="admin" @navigate="closeSidebar" />
                </nav>

                <!-- Footer -->
                <div v-if="!sidebarCollapsed || isMobile" class="px-3 py-2.5 border-t border-[#1d4335]">
                    <div class="flex items-center justify-end gap-1.5 text-[10px] text-[#9db5aa]">
                        <Clock class="w-3 h-3" aria-hidden="true" />
                        <span>{{ currentTime }}</span>
                    </div>
                </div>
            </aside>

            <!-- Main Content Area -->
            <main
                id="main-content"
                :class="[
                    'flex-1 transition-[margin] duration-200 ease-out min-h-screen overflow-x-hidden',
                    mainMargin
                ]"
            >
                <!-- Header -->
                <header class="admin-header sticky top-0 z-30 bg-[#f6f8f6]/95 backdrop-blur-sm border-b border-gray-200">
                    <div class="flex items-center justify-between h-12 sm:h-14 px-3 sm:px-4 lg:px-6">
                        <div class="flex items-center gap-3 sm:gap-4">
                            <!-- Mobile Logo (visible only on mobile) -->
                            <RouterLink v-if="isMobile" to="/admin/dashboard" class="flex items-center gap-2">
                                <img src="/assets/tnll-logo.png" alt="TNLL" class="w-8 h-8 rounded-lg bg-[#071b17] p-1 object-contain ring-1 ring-[#1d4335]">
                                <span class="text-sm font-bold text-gray-800">TNLL Admin</span>
                            </RouterLink>

                            <!-- Desktop Menu Toggle (hidden on mobile - bottom nav used instead) -->
                            <button
                                v-if="!isMobile"
                                @click="toggleSidebar"
                                aria-label="Buka atau tutup sidebar"
                                class="p-2 rounded-xl text-gray-500 hover:text-primary-700 hover:bg-primary-50 transition-colors"
                            >
                                <Menu class="w-5 h-5" />
                            </button>

                            <!-- Search Button -->
                            <button @click="openGlobalSearch" aria-label="Pencarian global" class="flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 transition-colors flex-shrink-0">
                                <Search class="w-4 h-4 text-gray-400" />
                                <span class="hidden sm:inline text-xs text-gray-500">Cari...</span>
                                <span class="hidden md:flex text-[10px] text-gray-500 bg-gray-100 px-1.5 py-0.5 rounded ml-2 sm:ml-6">Ctrl+K</span>
                            </button>
                        </div>

                        <!-- Header Controls -->
                        <AdminHeaderControls :admin="admin" />
                    </div>
                </header>

                <!-- Page Content (with bottom padding on mobile for bottom nav) -->
                <div :class="['p-3 sm:p-4 lg:p-6 overflow-x-hidden max-w-full', isMobile ? 'pb-24' : '']">
                    <PageTransition :key="route.path">
                        <slot />
                    </PageTransition>
                </div>
            </main>
        </div>

        <!-- Mobile Bottom Navigation -->
        <MobileBottomNav v-if="isMobile" :admin="admin" />
        <GlobalToast />
    </div>
</template>

<style scoped>
/* Custom scrollbar */
.sidebar-scroll::-webkit-scrollbar {
    width: 3px;
}
.sidebar-scroll::-webkit-scrollbar-track {
    background: transparent;
}
.sidebar-scroll::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.08);
    border-radius: 10px;
}
.sidebar-scroll::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.15);
}
</style>
