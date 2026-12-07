<script setup>
import { ref, computed } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import {
    LayoutDashboard, FolderOpen, Settings2, BarChart3, Settings,
    MapPin, Leaf, Bird, Image, FileText, Newspaper, Megaphone, Mail, Quote,
    ClipboardList, Ticket, Users, QrCode, Clock, UserCircle, Shield, Database,
    X, ChevronRight, LogOut
} from '@/components/Icons';

const props = defineProps({
    admin: Object
});

const route = useRoute();
const router = useRouter();

// Sheet visibility
const showSheet = ref(false);
const activeSheet = ref(null); // 'konten', 'manajemen', 'laporan', 'pengaturan'

// Check if route is active
const isRouteActive = (path) => route.path === path || route.path.startsWith(path + '/');
const isExactRoute = (path) => route.path === path;

// Determine which bottom nav item is active
const activeNav = computed(() => {
    const path = route.path;
    if (path === '/admin/dashboard') return 'dashboard';
    if (path.startsWith('/admin/destinations') || path.startsWith('/admin/flora') ||
        path.startsWith('/admin/fauna') || path.startsWith('/admin/gallery') ||
        path.startsWith('/admin/announcements') || path.startsWith('/admin/articles') ||
        path.startsWith('/admin/news') || path.startsWith('/admin/newsletter') ||
        path.startsWith('/admin/testimonial') || path.startsWith('/admin/site-info')) return 'konten';
    if (path.startsWith('/admin/bookings') || path.startsWith('/admin/coupons') ||
        path.startsWith('/admin/users') || path.startsWith('/admin/tickets')) return 'manajemen';
    if (path.startsWith('/admin/activity-logs') || path.startsWith('/admin/analytics')) return 'laporan';
    if (path.startsWith('/admin/admins') || path.startsWith('/admin/roles') ||
        path.startsWith('/admin/database')) return 'pengaturan';
    return 'dashboard';
});

// Permission helpers
const isSuperAdmin = computed(() => props.admin?.role === 'super_admin');
const hasPermission = (permission) => {
    if (isSuperAdmin.value) return true;
    return props.admin?.permissions?.includes(permission) || false;
};

// Open sheet for specific section
const openSheet = (section) => {
    activeSheet.value = section;
    showSheet.value = true;
};

const closeSheet = () => {
    showSheet.value = false;
    setTimeout(() => activeSheet.value = null, 300);
};

// Navigate and close sheet
const navigateTo = (path) => {
    router.push(path);
    closeSheet();
};

// Logout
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

// Menu items for each section
const kontenItems = [
    { name: 'Destinasi', icon: MapPin, href: '/admin/destinations', permission: 'access-destinations' },
    { name: 'Flora', icon: Leaf, href: '/admin/flora', permission: 'access-flora' },
    { name: 'Fauna', icon: Bird, href: '/admin/fauna', permission: 'access-fauna' },
    { name: 'Gallery', icon: Image, href: '/admin/gallery', permission: 'access-gallery' },
    { name: 'Pengumuman', icon: Megaphone, href: '/admin/announcements', permission: 'access-announcements' },
    { name: 'Artikel', icon: FileText, href: '/admin/articles', permission: 'access-articles' },
    { name: 'Berita', icon: Newspaper, href: '/admin/news', permission: 'access-news' },
    { name: 'Newsletter', icon: Mail, href: '/admin/newsletter', permission: 'access-newsletter' },
    { name: 'Testimoni', icon: Quote, href: '/admin/testimonial', permission: 'access-testimonial' },
    { name: 'Edit Info', icon: Settings, href: '/admin/site-info', permission: 'access-site-info' },
];

const manajemenItems = [
    { name: 'Pemesanan', icon: ClipboardList, href: '/admin/bookings', permission: 'access-bookings' },
    { name: 'Kupon', icon: Ticket, href: '/admin/coupons', permission: 'access-coupons' },
    { name: 'Pengguna', icon: Users, href: '/admin/users', permission: 'access-users' },
    { name: 'Scan Tiket', icon: QrCode, href: '/admin/tickets', permission: 'access-tickets' },
];

const laporanItems = [
    { name: 'Activity Log', icon: Clock, href: '/admin/activity-logs', permission: 'access-activity-logs' },
    { name: 'Analytics', icon: BarChart3, href: '/admin/analytics', permission: 'access-analytics' },
];

const pengaturanItems = [
    { name: 'Kelola Admin', icon: UserCircle, href: '/admin/admins', permission: 'access-admins' },
    { name: 'Role & Akses', icon: Shield, href: '/admin/roles', permission: 'access-roles' },
    { name: 'Database', icon: Database, href: '/admin/database', permission: 'access-database' },
];

// Filter items based on permissions
const filteredKonten = computed(() => kontenItems.filter(i => hasPermission(i.permission)));
const filteredManajemen = computed(() => manajemenItems.filter(i => hasPermission(i.permission)));
const filteredLaporan = computed(() => laporanItems.filter(i => hasPermission(i.permission)));
const filteredPengaturan = computed(() => pengaturanItems.filter(i => hasPermission(i.permission)));

// Get current sheet items
const currentSheetItems = computed(() => {
    switch(activeSheet.value) {
        case 'konten': return filteredKonten.value;
        case 'manajemen': return filteredManajemen.value;
        case 'laporan': return filteredLaporan.value;
        case 'pengaturan': return filteredPengaturan.value;
        default: return [];
    }
});

const sheetTitle = computed(() => {
    switch(activeSheet.value) {
        case 'konten': return 'Konten';
        case 'manajemen': return 'Manajemen';
        case 'laporan': return 'Laporan';
        case 'pengaturan': return 'Pengaturan';
        default: return '';
    }
});
</script>

<template>
    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav fixed bottom-0 left-0 right-0 z-50 lg:hidden">
        <div class="absolute inset-0 bg-[#071b17] border-t border-[#1d4335]"></div>

        <!-- Safe Area Padding -->
        <div class="relative flex items-center justify-around h-16 px-2 pb-safe">
            <!-- Dashboard -->
            <RouterLink
                to="/admin/dashboard"
                :class="[
                    'nav-item group',
                    activeNav === 'dashboard' ? 'nav-active' : ''
                ]"
                aria-label="Dashboard"
            >
                <div class="nav-icon-wrap">
                    <LayoutDashboard class="w-5 h-5" />
                </div>
                <span class="nav-label">Dashboard</span>
            </RouterLink>

            <!-- Konten -->
            <button
                @click="openSheet('konten')"
                :class="[
                    'nav-item group',
                    activeNav === 'konten' ? 'nav-active' : ''
                ]"
                aria-label="Menu Konten"
            >
                <div class="nav-icon-wrap">
                    <FolderOpen class="w-5 h-5" />
                </div>
                <span class="nav-label">Konten</span>
            </button>

            <!-- Manajemen -->
            <button
                @click="openSheet('manajemen')"
                :class="[
                    'nav-item group',
                    activeNav === 'manajemen' ? 'nav-active' : ''
                ]"
                aria-label="Menu Manajemen"
            >
                <div class="nav-icon-wrap">
                    <Settings2 class="w-5 h-5" />
                </div>
                <span class="nav-label">Manajemen</span>
            </button>

            <!-- Laporan -->
            <button
                @click="openSheet('laporan')"
                :class="[
                    'nav-item group',
                    activeNav === 'laporan' ? 'nav-active' : ''
                ]"
                aria-label="Menu Laporan"
            >
                <div class="nav-icon-wrap">
                    <BarChart3 class="w-5 h-5" />
                </div>
                <span class="nav-label">Laporan</span>
            </button>

            <!-- Pengaturan -->
            <button
                @click="openSheet('pengaturan')"
                :class="[
                    'nav-item group',
                    activeNav === 'pengaturan' ? 'nav-active' : ''
                ]"
                aria-label="Menu Pengaturan"
            >
                <div class="nav-icon-wrap">
                    <Settings class="w-5 h-5" />
                </div>
                <span class="nav-label">Pengaturan</span>
            </button>
        </div>
    </nav>

    <!-- Bottom Sheet Modal -->
    <Teleport to="body">
        <Transition name="sheet">
            <div v-if="showSheet" class="fixed inset-0 z-[60] lg:hidden">
                <!-- Backdrop -->
                <div
                    @click="closeSheet"
                    class="absolute inset-0 bg-black/60"
                ></div>

                <!-- Sheet Content -->
                <div class="sheet-content absolute bottom-0 left-0 right-0 max-h-[80vh] overflow-hidden rounded-t-3xl bg-[#0c211b]">
                    <!-- Handle -->
                    <div class="relative flex justify-center pt-3 pb-2">
                        <div class="w-10 h-1 rounded-full bg-white/20"></div>
                    </div>

                    <!-- Header -->
                    <div class="relative flex items-center justify-between px-5 py-3 border-b border-[#1d4335]">
                        <h3 class="text-lg font-semibold text-white">{{ sheetTitle }}</h3>
                        <button
                            @click="closeSheet"
                            class="p-2 rounded-full text-[#9db5aa] hover:text-white hover:bg-white/10 transition-colors"
                            aria-label="Tutup menu"
                        >
                            <X class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Menu Items -->
                    <div class="relative max-h-[60vh] overflow-y-auto p-4 space-y-2 pb-safe">
                        <button
                            v-for="item in currentSheetItems"
                            :key="item.href"
                            @click="navigateTo(item.href)"
                            :class="[
                                'sheet-menu-item w-full flex items-center gap-3 px-4 py-3.5 rounded-xl transition-colors duration-200',
                                isRouteActive(item.href)
                                    ? 'bg-primary-500/25 border border-primary-500/40'
                                    : 'bg-[#123027] border border-transparent hover:bg-[#16342a]'
                            ]"
                        >
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-primary-600/25 text-[#8dc9a8]">
                                <component :is="item.icon" class="w-5 h-5" />
                            </div>
                            <span :class="[
                                'flex-1 text-left font-medium transition-colors',
                                isRouteActive(item.href) ? 'text-white' : 'text-[#e8f2ed]'
                            ]">{{ item.name }}</span>
                            <ChevronRight :class="[
                                'w-4 h-4 transition-colors',
                                isRouteActive(item.href) ? 'text-white' : 'text-[#9db5aa]'
                            ]" />
                        </button>

                        <!-- Empty State -->
                        <div v-if="currentSheetItems.length === 0" class="text-center py-8">
                            <p class="text-[#9db5aa]">Tidak ada akses ke menu ini</p>
                        </div>
                    </div>

                    <!-- Profile Section in Pengaturan -->
                    <div v-if="activeSheet === 'pengaturan'" class="relative border-t border-[#1d4335] p-4">
                        <div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-[#123027]">
                            <div class="w-10 h-10 bg-primary-700 rounded-lg flex items-center justify-center">
                                <span class="text-white font-bold text-sm">{{ admin?.name?.charAt(0)?.toUpperCase() || 'A' }}</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-white">{{ admin?.name || 'Admin' }}</p>
                                <p class="text-xs text-[#9db5aa]">{{ admin?.role?.replace('_', ' ')?.replace(/\b\w/g, l => l.toUpperCase()) }}</p>
                            </div>
                            <button
                                @click="logout"
                                class="p-2.5 rounded-lg text-status-danger hover:text-white hover:bg-status-danger/80 transition-colors"
                                aria-label="Keluar"
                            >
                                <LogOut class="w-5 h-5" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* Bottom Navigation Items */
.nav-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.25rem;
    padding: 0.5rem 0.375rem;
    border-radius: 0.75rem;
    transition: color 0.2s ease;
    color: rgb(157 181 170);
    min-width: 0;
    overflow: hidden;
}

@media (max-width: 380px) {
    .nav-item {
        padding: 0.5rem 0.25rem;
    }
}

.nav-active {
    color: white;
}

.nav-icon-wrap {
    position: relative;
    width: 2rem;
    height: 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nav-label {
    font-size: 0.625rem;
    font-weight: 500;
    letter-spacing: 0.02em;
    white-space: nowrap;
}

/* Sheet Animations */
.sheet-enter-active,
.sheet-leave-active {
    transition: all 0.3s ease;
}

.sheet-enter-active .sheet-content,
.sheet-leave-active .sheet-content {
    transition: transform 0.3s ease;
}

.sheet-enter-from,
.sheet-leave-to {
    opacity: 0;
}

.sheet-enter-from .sheet-content,
.sheet-leave-to .sheet-content {
    transform: translateY(100%);
}

/* Safe area for notched devices */
.pb-safe {
    padding-bottom: max(0.5rem, env(safe-area-inset-bottom));
}

@media (prefers-reduced-motion: reduce) {
    .sheet-enter-active,
    .sheet-leave-active,
    .sheet-enter-active .sheet-content,
    .sheet-leave-active .sheet-content {
        transition: none;
    }
}
</style>
