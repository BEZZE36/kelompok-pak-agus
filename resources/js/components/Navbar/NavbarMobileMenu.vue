<script setup>
import { ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { 
    Home, MapPin, Compass, Info, FileText, Newspaper, 
    HelpCircle, Mail, LogIn, UserPlus, ChevronDown, LogOut,
    Map, Leaf, Bird, Image, Star, LayoutDashboard, Heart, User,
    Sun, Moon
} from '@/components/Icons';
import { useTheme } from '@/composables/useTheme.js';

const { theme, toggleTheme, isDark } = useTheme();

const props = defineProps({
    open: Boolean,
    user: Object,
});

const emit = defineEmits(['close']);

const route = useRoute();
const router = useRouter();
const exploreOpen = ref(false);

// Main navigation items (simple - no gradients/descriptions)
const navItems = [
    { name: 'Beranda', href: '/', icon: Home },
    { name: 'Destinasi', href: '/destinations', icon: MapPin },
    { name: 'Tentang', href: '/about', icon: Info },
    { name: 'Blog', href: '/blog', icon: FileText },
    { name: 'Berita', href: '/news', icon: Newspaper },
    { name: 'FAQ', href: '/faq', icon: HelpCircle },
    { name: 'Kontak', href: '/contact', icon: Mail },
];

// Explore sub-menu items with descriptions (matching desktop)
const exploreItems = [
    { name: 'Explore Map', href: '/explore/map', icon: Map, description: 'Interactive explore' },
    { name: 'Flora', href: '/flora', icon: Leaf, description: 'Plant diversity' },
    { name: 'Fauna', href: '/fauna', icon: Bird, description: 'Endemic wildlife' },
    { name: 'Galeri', href: '/gallery', icon: Image, description: 'Photos & videos' },
    { name: 'Testimoni', href: '/testimonials', icon: Star, description: 'Visitor reviews' },
];

// User menu items
const userMenuItems = [
    { name: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
    { name: 'Wishlist Saya', href: '/wishlist', icon: Heart },
    { name: 'Ulasan Saya', href: '/my-reviews', icon: Star },
    { name: 'Profil Saya', href: '/profile', icon: User },
];

// Check if route is active
const isActive = (href) => {
    if (href === '/') return route.path === '/';
    return route.path.startsWith(href);
};

const handleNavClick = () => {
    emit('close');
};

const logout = async () => {
    try {
        await fetch('/logout', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        });
        router.push('/login');
    } catch (e) {
        console.error('Logout failed:', e);
    }
    emit('close');
};
</script>

<template>
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="opacity-0 -translate-y-4"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-4"
    >
        <div 
            v-if="open" 
            class="lg:hidden absolute top-full left-0 right-0 bg-white/98 dark:bg-slate-900/98 backdrop-blur-xl border-b border-gray-100 dark:border-slate-700/50 shadow-2xl max-h-[85vh] sm:max-h-[80vh] overflow-y-auto"
        >
            <!-- Responsive padding for different screen sizes -->
            <div class="px-3 sm:px-4 md:px-6 py-4 sm:py-5 space-y-1 sm:space-y-1.5">
                <!-- Dark Mode Toggle Row -->
                <button
                    @click="toggleTheme"
                    class="w-full flex items-center justify-between gap-2.5 sm:gap-3 px-3 sm:px-4 py-2.5 sm:py-3 rounded-lg sm:rounded-xl font-medium transition-all duration-300 text-sm sm:text-base text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-primary-900/25 hover:text-primary-700 dark:hover:text-primary-300"
                >
                    <div class="flex items-center gap-2.5 sm:gap-3">
                        <Moon v-if="!isDark()" class="w-4 h-4 sm:w-5 sm:h-5" />
                        <Sun v-else class="w-4 h-4 sm:w-5 sm:h-5 text-primary-600" />
                        <span>{{ isDark() ? 'Mode Terang' : 'Mode Gelap' }}</span>
                    </div>
                    <div :class="[
                        'w-9 h-5 rounded-full relative transition-all duration-300',
                        isDark() ? 'bg-primary-600' : 'bg-gray-300 dark:bg-gray-600'
                    ]">
                        <div :class="[
                            'absolute top-0.5 w-4 h-4 rounded-full bg-white shadow transition-transform duration-300',
                            isDark() ? 'translate-x-4' : 'translate-x-0.5'
                        ]"></div>
                    </div>
                </button>

                <div class="h-px bg-gray-100 dark:bg-slate-700/50 my-1"></div>
                <!-- Main Nav Items (First 2) - Simple style -->
                <RouterLink 
                    v-for="item in navItems.slice(0, 2)" 
                    :key="item.name"
                    :to="item.href"
                    :class="[
                        'flex items-center gap-2.5 sm:gap-3 px-3 sm:px-4 py-2.5 sm:py-3 rounded-lg sm:rounded-xl font-medium transition-all duration-300 text-sm sm:text-base',
                        isActive(item.href)
                            ? 'bg-primary-600 text-white'
                            : 'text-gray-700 hover:bg-primary-50 hover:text-primary-700'
                    ]"
                    @click="handleNavClick"
                >
                    <component :is="item.icon" class="w-4 h-4 sm:w-5 sm:h-5" />
                    {{ item.name }}
                </RouterLink>

                <!-- Jelajahi Accordion - With styled dropdown -->
                <div class="space-y-1">
                    <button 
                        @click="exploreOpen = !exploreOpen"
                        :class="[
                            'w-full flex items-center justify-between gap-2.5 sm:gap-3 px-3 sm:px-4 py-2.5 sm:py-3 rounded-lg sm:rounded-xl font-medium transition-all duration-300 text-sm sm:text-base',
                            exploreOpen ? 'bg-primary-50 text-primary-700' : 'text-gray-700 hover:bg-primary-50 hover:text-primary-700'
                        ]"
                    >
                        <div class="flex items-center gap-2.5 sm:gap-3">
                            <Compass class="w-4 h-4 sm:w-5 sm:h-5" />
                            <span>Jelajahi</span>
                        </div>
                        <ChevronDown :class="['w-4 h-4 transition-transform duration-300', exploreOpen ? 'rotate-180' : '']" />
                    </button>
                    
                    <Transition
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="opacity-0 max-h-0"
                        enter-to-class="opacity-100 max-h-[500px]"
                        leave-active-class="transition-all duration-200 ease-in"
                        leave-from-class="opacity-100 max-h-[500px]"
                        leave-to-class="opacity-0 max-h-0"
                    >
                        <!-- Jelajahi Submenu -->
                        <div v-if="exploreOpen" class="overflow-hidden ml-3 sm:ml-4 pl-3 sm:pl-4 border-l-2 border-primary-200 space-y-1.5 sm:space-y-2 mt-1.5">
                            <RouterLink 
                                v-for="item in exploreItems" 
                                :key="item.name"
                                :to="item.href"
                                :class="[
                                    'group flex items-center gap-3 px-3 sm:px-4 py-2.5 sm:py-3 rounded-xl sm:rounded-2xl transition-all duration-300',
                                    isActive(item.href)
                                        ? 'bg-primary-100'
                                        : 'hover:bg-gray-50'
                                ]"
                                @click="handleNavClick"
                            >
                                <!-- Icon -->
                                <div class="[
                                    'flex-shrink-0 w-8 h-8 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl flex items-center justify-center bg-primary-600'
                                ]">
                                    <component :is="item.icon" class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white" />
                                </div>
                                <!-- Text Content with Description -->
                                <div class="flex-1 min-w-0">
                                    <p :class="[
                                        'font-semibold text-xs sm:text-sm',
                                        isActive(item.href) ? 'text-primary-700' : 'text-gray-700'
                                    ]">{{ item.name }}</p>
                                    <p :class="[
                                        'text-[9px] sm:text-[10px] truncate',
                                        isActive(item.href) ? 'text-primary-500' : 'text-gray-400'
                                    ]">{{ item.description }}</p>
                                </div>
                            </RouterLink>
                        </div>
                    </Transition>
                </div>

                <!-- Rest of Nav Items - Simple style -->
                <RouterLink 
                    v-for="item in navItems.slice(2)" 
                    :key="item.name"
                    :to="item.href"
                    :class="[
                        'flex items-center gap-2.5 sm:gap-3 px-3 sm:px-4 py-2.5 sm:py-3 rounded-lg sm:rounded-xl font-medium transition-all duration-300 text-sm sm:text-base',
                        isActive(item.href)
                            ? 'bg-primary-600 text-white'
                            : 'text-gray-700 hover:bg-primary-50 hover:text-primary-700'
                    ]"
                    @click="handleNavClick"
                >
                    <component :is="item.icon" class="w-4 h-4 sm:w-5 sm:h-5" />
                    {{ item.name }}
                </RouterLink>
            </div>
        </div>
    </Transition>
</template>
