<script setup>
import { ref, computed, onMounted, onUnmounted, defineAsyncComponent } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { Menu, X, LogIn } from '@/components/Icons';
import GlobalToast from '@/components/GlobalToast.vue';
import { useAuthStore } from '@/stores/auth';
import { usePublicStore } from '@/stores/public';

// Accessibility: Escape key handler
const handleEscapeKey = (e) => {
    if (e.key === 'Escape' && mobileMenuOpen.value) {
        mobileMenuOpen.value = false;
    }
};
// Import navbar partials
import NavbarDesktopMenu from '@/components/Navbar/NavbarDesktopMenu.vue';
import NavbarSearchButton from '@/components/Navbar/NavbarSearchButton.vue';
import NavbarLanguageSwitcher from '@/components/Navbar/NavbarLanguageSwitcher.vue';
import NavbarNotifications from '@/components/Navbar/NavbarNotifications.vue';
import NavbarUserMenu from '@/components/Navbar/NavbarUserMenu.vue';
import NavbarMobileMenu from '@/components/Navbar/NavbarMobileMenu.vue';
import NavbarThemeToggle from '@/components/Navbar/NavbarThemeToggle.vue';

// Async components for lazy loading & smaller initial bundle
const SearchModal = defineAsyncComponent(() => import('@/components/SearchModal.vue'));
const FloatingChatbot = defineAsyncComponent(() => import('@/components/FloatingUI/FloatingChatbot.vue'));
const AnnouncementModal = defineAsyncComponent(() => import('@/components/AnnouncementModal.vue'));
const GalleryDetailModal = defineAsyncComponent(() => import('@/components/Gallery/GalleryDetailModal.vue'));

// Dark mode
import { useTheme } from '@/composables/useTheme.js';
const { theme } = useTheme();

// Import FloatingUI components
import ScrollProgressBar from '@/components/FloatingUI/ScrollProgressBar.vue';

// Import Block Detector for real-time block notification
import BlockDetector from '@/components/BlockDetector.vue';

// Import Announcement Components
import AnnouncementBanner from '@/components/AnnouncementBanner.vue';

// Import Footer partials
import FooterBrand from '@/components/Footer/FooterBrand.vue';
import FooterLinks from '@/components/Footer/FooterLinks.vue';
import FooterContact from '@/components/Footer/FooterContact.vue';
import FooterMap from '@/components/Footer/FooterMap.vue';
import FooterNewsletter from '@/components/Footer/FooterNewsletter.vue';
import FooterCopyright from '@/components/Footer/FooterCopyright.vue';




const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const publicStore = usePublicStore();

// User state - from Pinia auth store (single source of truth)
const user = computed(() => authStore.user);
const siteInfo = computed(() => publicStore.siteInfo);
const newsletterSubscription = computed(() => publicStore.newsletterSubscription);
const activeGallerySlug = computed(() => typeof route.query.item === 'string' ? route.query.item : '');
const setGalleryModal = (slug = '') => {
    const query = { ...route.query };
    if (slug) query.item = slug;
    else delete query.item;
    router.replace({ path: route.path, query });
};

// Fetch current user via Pinia auth store (force no-cache to fix stale login bug)
const fetchCurrentUser = async (force = false) => {
    await authStore.fetchUser(force);
};

// Mobile menu state
const mobileMenuOpen = ref(false);
const scrolled = ref(false);
const footerRef = ref(null);
let sessionCheckInterval = null;

// Session check via Pinia auth store
const checkSessionValidity = () => authStore.checkSession();

// Handle scroll — throttled with requestAnimationFrame so we only update once
// per frame, and registered as a passive listener so scrolling never blocks.
let scrollTicking = false;
const handleScroll = () => {
    if (scrollTicking) return;
    scrollTicking = true;
    requestAnimationFrame(() => {
        scrolled.value = window.scrollY > 50;
        scrollTicking = false;
    });
};

const handleFocus = () => {
    if (!authStore.isAuthenticated) fetchCurrentUser(true);
};
const handleVisibilityChange = () => {
    if (document.visibilityState === 'visible' && !authStore.isAuthenticated) fetchCurrentUser(true);
};
const handleAuthChanged = () => publicStore.bootstrap(true).catch(() => {});

onMounted(() => {
    // One request supplies site info, announcements, auth, and newsletter state.
    publicStore.bootstrap().catch(() => {});
    
    // Re-validate auth when tab becomes visible or window regains focus (fixes stale after login)
    window.addEventListener('focus', handleFocus);
    document.addEventListener('visibilitychange', handleVisibilityChange);
    // Also listen for custom auth event dispatched after login
    window.addEventListener('auth:changed', handleAuthChanged);

    // Start session check interval (every 60s, reduced frequency for performance)
    sessionCheckInterval = setInterval(checkSessionValidity, 60000);
    
    window.addEventListener('scroll', handleScroll, { passive: true });
    window.addEventListener('keydown', handleEscapeKey);
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('keydown', handleEscapeKey);
    window.removeEventListener('focus', handleFocus);
    window.removeEventListener('auth:changed', handleAuthChanged);
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    // Clear session check interval
    if (sessionCheckInterval) {
        clearInterval(sessionCheckInterval);
        sessionCheckInterval = null;
    }
});

// Toggle mobile menu
const toggleMobileMenu = () => {
    mobileMenuOpen.value = !mobileMenuOpen.value;
};

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;
};
</script>

<template>
    <div class="min-h-screen bg-[#f6f8f6]">
        <!-- Skip to Content -->
        <a href="#main-content" class="skip-to-content">Langsung ke konten utama</a>
        
        <!-- Block Detector - checks if user has been blocked -->
        <BlockDetector :user="user" />
        
        <!-- Navbar -->
        <nav 
            aria-label="Navigasi utama"
            :class="[
                'fixed top-0 left-0 right-0 z-50 transition-[background,backdrop-filter,box-shadow] duration-300 ease-out',
                scrolled 
                    ? 'bg-white/95 backdrop-blur-xl shadow-[0_1px_3px_rgba(0,0,0,0.05),0_1px_0_rgba(0,0,0,0.03)]' 
                    : 'bg-gradient-to-b from-black/30 via-black/15 to-transparent backdrop-blur-[2px] shadow-none'
            ]"
        >
            <div class="w-full px-2 xs:px-3 sm:px-4 md:px-5 lg:px-6 xl:px-8 mx-auto max-w-[1920px]">
                <!-- Grid Layout - Responsive for all devices -->
                <div class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-2 sm:gap-3 lg:gap-6 h-12 sm:h-14">
                    <!-- Logo - Click to toggle mobile menu on mobile/tablet, normal link on desktop -->
                    <div class="flex items-center gap-1.5 sm:gap-2.5 group flex-shrink-0">
                        <!-- Mobile: Button to toggle menu - Shows logo or X based on menu state -->
                        <button 
                            @click="toggleMobileMenu"
                            class="lg:hidden flex items-center gap-1.5 sm:gap-2.5"
                            :aria-expanded="mobileMenuOpen"
                            aria-label="Menu navigasi"
                        >
                            <div class="relative flex-shrink-0">
                                <!-- Logo when menu is closed -->
                                <Transition
                                    enter-active-class="transition-all duration-300 ease-out"
                                    enter-from-class="opacity-0 scale-75"
                                    enter-to-class="opacity-100 scale-100"
                                    leave-active-class="transition-all duration-200 ease-in"
                                    leave-from-class="opacity-100 scale-100"
                                    leave-to-class="opacity-0 scale-75"
                                    mode="out-in"
                                >
                                    <img 
                                        v-if="!mobileMenuOpen"
                                        src="/assets/tnll-logo.png" 
                                        alt="TNLL" 
                                        class="relative h-8 w-8 sm:h-9 sm:w-9 object-contain"
                                    >
                                    <!-- Close icon when menu is open -->
                                    <div 
                                        v-else
                                        :class="[
                                            'relative h-8 w-8 sm:h-9 sm:w-9 rounded-lg flex items-center justify-center transition-colors duration-300',
                                            scrolled ? 'bg-gray-100 text-gray-700' : 'bg-white/20 text-white'
                                        ]"
                                    >
                                        <X class="w-5 h-5 sm:w-6 sm:h-6" />
                                    </div>
                                </Transition>
                            </div>
                        </button>
                        
                        <!-- Desktop: Normal link to homepage -->
                        <RouterLink to="/" class="hidden lg:flex items-center gap-2.5" aria-label="TNLL Explore - Beranda">
                            <img 
                                src="/assets/tnll-logo.png" 
                                alt="TNLL" 
                                class="relative h-9 w-9 sm:h-10 sm:w-10 object-contain"
                            >
                            <div class="flex flex-col leading-tight">
                                <div class="flex items-baseline gap-1">
                                    <span :class="['text-base font-extrabold tracking-tight transition-colors duration-300', scrolled ? 'text-gray-900' : 'text-white']">TNLL</span>
                                    <span :class="['text-[10px] font-bold uppercase tracking-widest transition-colors duration-300', scrolled ? 'text-primary-700' : 'text-primary-300']">EXPLORE</span>
                                </div>
                                <span :class="['text-[9px] font-medium tracking-wide transition-colors duration-300', scrolled ? 'text-primary-800/80' : 'text-primary-300/85']">Taman Nasional Lore Lindu</span>
                            </div>
                        </RouterLink>
                    </div>

                    <!-- Desktop Menu -->
                    <div class="min-w-0">
                        <NavbarDesktopMenu :scrolled="scrolled" />
                    </div>

                    <!-- Column 3: Right Side Actions - Now visible on all screen sizes -->
                    <div class="flex items-center justify-end flex-shrink-0 gap-1.5 sm:gap-2 lg:gap-3">
                        <!-- Search Button -->
                        <NavbarSearchButton :scrolled="scrolled" />
                        
                        <!-- Divider -->
                        <div :class="['w-px h-3 sm:h-4 transition-colors duration-300', scrolled ? 'bg-gray-300' : 'bg-white/40']"></div>
                        
                        <!-- Dark Mode Toggle -->
                        <NavbarThemeToggle :scrolled="scrolled" />
                        
                        <!-- Divider -->
                        <div :class="['w-px h-3 sm:h-4 transition-colors duration-300', scrolled ? 'bg-gray-300' : 'bg-white/40']"></div>
                        
                        <!-- Language Switcher -->
                        <NavbarLanguageSwitcher :scrolled="scrolled" />
                        
                        <!-- Divider -->
                        <div :class="['w-px h-3 sm:h-4 transition-colors duration-300', scrolled ? 'bg-gray-300' : 'bg-white/40']"></div>
                        
                        <!-- Notifications -->
                        <NavbarNotifications :scrolled="scrolled" :user="user" />
                        
                        <!-- Auth -->
                        <template v-if="!user">
                            <!-- Divider - Visible on all sizes -->
                            <div :class="['w-px h-3 sm:h-4 transition-colors duration-300', scrolled ? 'bg-gray-300' : 'bg-white/40']"></div>
                            
                            <!-- Login Button - Text hidden on mobile -->
                            <RouterLink
                                to="/login"
                                aria-label="Masuk ke akun"
                                :class="[
                                    'h-8 sm:h-9 px-2 sm:px-3 flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm font-semibold transition-colors duration-200 rounded-lg',
                                    scrolled ? 'text-gray-700 hover:text-primary-700 hover:bg-primary-50' : 'text-white hover:bg-white/20'
                                ]"
                            >
                                <LogIn class="w-4 h-4" />
                                <span class="hidden sm:inline">Masuk</span>
                            </RouterLink>
                        </template>
                        <template v-else>
                            <!-- Divider - Visible on all sizes -->
                            <div :class="['w-px h-3 sm:h-4 transition-colors duration-300', scrolled ? 'bg-gray-300' : 'bg-white/40']"></div>
                            
                            <!-- User Menu -->
                            <NavbarUserMenu :scrolled="scrolled" :user="user" />
                        </template>
                    </div>
                </div>
            </div>

            <!-- Mobile Menu -->
            <NavbarMobileMenu :open="mobileMenuOpen" :user="user" @close="closeMobileMenu" />
        </nav>

        <!-- Search Modal -->
        <SearchModal :user="user" />

        <!-- Floating UI Components (Vue) -->
        <ScrollProgressBar />
        <FloatingChatbot />

        <!-- Announcement Modal (Popup) -->
        <AnnouncementModal />

        <GalleryDetailModal v-if="activeGallerySlug" :slug="activeGallerySlug" :user="user" @close="setGalleryModal()" @open-related="setGalleryModal" />

        <!-- Main Content -->
        <main id="main-content" :key="route.path">
            <!-- Announcement Banner (Fixed below navbar) -->
            <AnnouncementBanner />
            
            <slot />
        </main>





        <!-- Footer -->
        <footer ref="footerRef" aria-label="Footer" class="mt-12 border-t border-forest-border bg-[#071b17] text-white">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
                <div class="grid gap-9 sm:grid-cols-2 lg:grid-cols-12 lg:gap-10">
                    <div class="sm:col-span-2 lg:col-span-5">
                        <FooterBrand :siteInfo="siteInfo" />
                    </div>
                    <div class="lg:col-span-3">
                        <FooterContact :siteInfo="siteInfo" />
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <FooterMap :siteInfo="siteInfo" />
                    </div>
                </div>
                <div class="mt-9 border-t border-white/10 pt-7">
                    <FooterNewsletter :user="user" :newsletter-subscription="newsletterSubscription" />
                </div>
                <FooterCopyright />
            </div>
        </footer>
        <GlobalToast />
    </div>
</template>
