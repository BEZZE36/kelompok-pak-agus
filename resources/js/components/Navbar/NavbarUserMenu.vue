<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ChevronDown, LayoutDashboard, Heart, Star, User, LogOut, Ticket, ArrowRight } from '@/components/Icons';

const props = defineProps({ scrolled: Boolean, user: Object });

const router = useRouter();
const isOpen = ref(false);
const dropdownRef = ref(null);
const triggerRef = ref(null);
let closeTimeout = null;

const menuItems = [
    {
        name: 'Dashboard',
        href: '/dashboard',
        icon: LayoutDashboard,
        description: 'Beranda akun Anda',
        hoverBg: 'hover:bg-primary-50'
    },
    {
        name: 'Tiket Saya',
        href: '/my-bookings',
        icon: Ticket,
        description: 'Kelola tiket kunjungan',
        hoverBg: 'hover:bg-primary-50'
    },
    {
        name: 'Wishlist',
        href: '/wishlist',
        icon: Heart,
        description: 'Konten favorit Anda',
        hoverBg: 'hover:bg-primary-50'
    },
    {
        name: 'Ulasan Saya',
        href: '/my-reviews',
        icon: Star,
        description: 'Review yang Anda buat',
        hoverBg: 'hover:bg-primary-50'
    },
    {
        name: 'Edit Profile',
        href: '/profile',
        icon: User,
        description: 'Kelola data profil Anda',
        hoverBg: 'hover:bg-primary-50'
    },
];

// Hover logic with short delay
const handleMouseEnter = () => {
    if (closeTimeout) {
        clearTimeout(closeTimeout);
        closeTimeout = null;
    }
    isOpen.value = true;
};

const handleMouseLeave = () => {
    closeTimeout = setTimeout(() => {
        isOpen.value = false;
    }, 150);
};

const closeDropdown = () => {
    if (closeTimeout) clearTimeout(closeTimeout);
    isOpen.value = false;
};

const logout = async () => {
    closeDropdown();
    try {
        await fetch('/logout', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        });
        // Use full page reload to clear all client state
        window.location.href = '/';
    } catch (e) {
        console.error('Logout failed:', e);
    }
};

const getInitials = (name) => {
    if (!name) return 'U';
    const parts = name.split(' ');
    if (parts.length >= 2) {
        return parts[0].charAt(0).toUpperCase() + parts[1].charAt(0).toUpperCase();
    }
    return name.charAt(0).toUpperCase();
};

// Click outside to close
const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target) &&
        triggerRef.value && !triggerRef.value.contains(event.target)) {
        closeDropdown();
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
    if (closeTimeout) clearTimeout(closeTimeout);
});
</script>

<template>
    <div
        class="relative"
        @mouseenter="handleMouseEnter"
        @mouseleave="handleMouseLeave"
    >
        <!-- Trigger Button - Responsive Avatar Style -->
        <button
            ref="triggerRef"
            :class="[
                'group flex items-center gap-1 sm:gap-2 p-0.5 sm:p-1 pr-1.5 sm:pr-2 lg:pr-3 rounded-full transition-colors duration-200',
                scrolled
                    ? 'bg-gray-100/80 hover:bg-gray-200/80 text-gray-700'
                    : 'bg-white/10 hover:bg-white/20 text-white'
            ]"
            aria-haspopup="true"
            :aria-expanded="isOpen"
            aria-label="Menu akun pengguna"
        >
            <!-- Avatar - Responsive sizes -->
            <img
                v-if="user?.avatar"
                :src="user.avatar"
                :alt="user?.name"
                class="w-6 h-6 sm:w-7 sm:h-7 lg:w-8 lg:h-8 rounded-full object-cover ring-1 sm:ring-2 ring-white/40"
                @error="(e) => e.target.src = `https://ui-avatars.com/api/?name=${encodeURIComponent(user?.name || 'U')}&background=157a57&color=fff`"
            >
            <div
                v-else
                class="w-6 h-6 sm:w-7 sm:h-7 lg:w-8 lg:h-8 rounded-full bg-primary-700 flex items-center justify-center text-white text-[10px] sm:text-xs font-bold ring-1 sm:ring-2 ring-white/40"
            >
                {{ getInitials(user?.name) }}
            </div>

            <!-- Name - Hidden on mobile -->
            <span class="hidden lg:block max-w-16 lg:max-w-20 truncate text-[10px] sm:text-xs font-semibold">
                {{ user?.name?.split(' ')[0] || 'User' }}
            </span>

            <!-- Chevron -->
            <ChevronDown :class="['w-2.5 h-2.5 sm:w-3 sm:h-3 lg:w-3.5 lg:h-3.5 transition-transform duration-200', isOpen ? 'rotate-180' : '']" />
        </button>

        <!-- Backdrop for mobile -->
        <div v-if="isOpen" @click="closeDropdown" class="fixed inset-0 z-[90] lg:hidden"></div>

        <!-- Dropdown Menu -->
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-2"
        >
            <div
                v-if="isOpen"
                ref="dropdownRef"
                class="absolute right-0 top-full mt-3 w-[230px] sm:w-[260px] md:w-[280px] lg:w-[288px] bg-white rounded-xl sm:rounded-2xl shadow-xl border border-gray-200 z-[100] overflow-hidden"
                @mouseenter="handleMouseEnter"
                @mouseleave="handleMouseLeave"
            >
                <!-- Header - Responsive -->
                <div class="px-3 sm:px-4 lg:px-5 py-3 sm:py-4 lg:py-5 bg-[#071b17]">
                    <div class="flex items-center gap-2.5 sm:gap-3 lg:gap-4">
                        <img
                            v-if="user?.avatar"
                            :src="user.avatar"
                            :alt="user?.name"
                            class="w-10 h-10 sm:w-12 sm:h-12 lg:w-14 lg:h-14 rounded-lg sm:rounded-xl object-cover ring-2 ring-white/30"
                            @error="(e) => e.target.src = `https://ui-avatars.com/api/?name=${encodeURIComponent(user?.name || 'U')}&background=157a57&color=fff&size=56`"
                        >
                        <div
                            v-else
                            class="w-10 h-10 sm:w-12 sm:h-12 lg:w-14 lg:h-14 rounded-lg sm:rounded-xl bg-primary-700 flex items-center justify-center text-white text-sm sm:text-base lg:text-lg font-bold ring-2 ring-white/30"
                        >
                            {{ getInitials(user?.name) }}
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-sm sm:text-base font-bold text-white truncate">{{ user?.name || 'User' }}</p>
                            <p class="text-[10px] sm:text-[11px] text-[#9db5aa] truncate">{{ user?.email || '' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Main Menu -->
                <div class="p-2">
                    <RouterLink
                        v-for="item in menuItems"
                        :key="item.name"
                        :to="item.href"
                        @click="closeDropdown"
                        :class="[
                            'group flex items-center gap-3 px-3 py-3 rounded-xl transition-colors duration-200',
                            item.hoverBg
                        ]"
                    >
                        <!-- Icon -->
                        <div class="w-10 h-10 rounded-xl bg-primary-50 flex items-center justify-center">
                            <component :is="item.icon" class="w-5 h-5 text-primary-700" />
                        </div>

                        <!-- Content -->
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-700 group-hover:text-gray-900">{{ item.name }}</p>
                            <p class="text-[10px] text-gray-400">{{ item.description }}</p>
                        </div>

                        <!-- Arrow -->
                        <ArrowRight class="w-4 h-4 text-gray-300 group-hover:text-gray-500 group-hover:translate-x-0.5 transition-all opacity-0 group-hover:opacity-100" />
                    </RouterLink>
                </div>

                <!-- Logout Button -->
                <div class="p-2 pt-0">
                    <div class="border-t border-gray-100 pt-2">
                        <button
                            @click="logout"
                            class="group w-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-status-danger/10 hover:bg-status-danger/15 border border-status-danger/20 text-status-danger transition-colors duration-200"
                        >
                            <div class="w-8 h-8 rounded-lg bg-status-danger flex items-center justify-center">
                                <LogOut class="w-4 h-4 text-white" />
                            </div>
                            <span class="font-semibold text-sm">Keluar dari Akun</span>
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
