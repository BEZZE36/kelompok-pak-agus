<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { Compass, ChevronDown, Map, Leaf, Bird, Image, Star } from '@/components/Icons';

defineProps({ scrolled: Boolean });

const route = useRoute();
const isOpen = ref(false);
const dropdownRef = ref(null);
const triggerRef = ref(null);
let closeTimeout = null;

const exploreItems = [
    { name: 'Peta Interaktif', href: '/explore/map', icon: Map, description: 'Lihat lokasi tujuan wisata' },
    { name: 'Flora', href: '/flora', icon: Leaf, description: 'Kenali tumbuhan khas Lore Lindu' },
    { name: 'Fauna', href: '/fauna', icon: Bird, description: 'Temui satwa endemik Sulawesi' },
    { name: 'Galeri', href: '/gallery', icon: Image, description: 'Foto dan video dari kawasan TNLL' },
    { name: 'Testimoni', href: '/testimonials', icon: Star, description: 'Cerita dari para pengunjung' },
];

const isExploreActive = () => exploreItems.some(item => route.path.startsWith(item.href));

// Hover logic with 1-second delay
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

const toggleDropdown = () => {
    if (closeTimeout) clearTimeout(closeTimeout);
    isOpen.value = !isOpen.value;
};

// Click outside to close
const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target) && 
        triggerRef.value && !triggerRef.value.contains(event.target)) {
        closeDropdown();
    }
};

// Keyboard Accessibility
const handleKeydown = (e) => {
    if (!isOpen.value) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
            e.preventDefault();
            isOpen.value = true;
            // focus trap later
        }
        return;
    }

    if (e.key === 'Escape') {
        closeDropdown();
        triggerRef.value?.focus();
    } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        const focusable = dropdownRef.value?.querySelectorAll('a');
        if (!focusable || focusable.length === 0) return;
        
        const activeItem = document.activeElement;
        const index = Array.from(focusable).indexOf(activeItem);

        if (e.key === 'ArrowDown') {
            if (index < focusable.length - 1) focusable[index + 1].focus();
            else focusable[0].focus(); // loop
        } else {
            if (index > 0) focusable[index - 1].focus();
            else focusable[focusable.length - 1].focus(); // loop backwards
        }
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
        <!-- Trigger Button -->
        <button 
            ref="triggerRef"
            type="button"
            @click.stop="toggleDropdown"
            @keydown="handleKeydown"
            :class="[
                'nav-link group px-3 py-1.5 text-xs font-semibold transition-colors duration-200 flex items-center gap-1.5 rounded-lg relative',
                isExploreActive() 
                    ? (scrolled ? 'text-slate-800 bg-slate-100/80' : 'text-white bg-white/15') 
                    : (scrolled ? 'text-slate-600 hover:text-slate-800 hover:bg-slate-50' : 'text-white/80 hover:text-white hover:bg-white/10')
            ]"
            aria-haspopup="true"
            :aria-expanded="isOpen"
            aria-controls="explore-dropdown-menu"
        >
            <Compass class="w-3.5 h-3.5" aria-hidden="true" />
            <span>Jelajahi</span>
            <ChevronDown :class="['w-2.5 h-2.5 transition-transform duration-300', isOpen ? 'rotate-180' : '']" aria-hidden="true" />
            <!-- Active underline -->
            <span v-if="isExploreActive()" class="absolute bottom-0 left-1.5 right-1.5 h-0.5 bg-primary-600 rounded-full"></span>
            <!-- Hover underline (hidden when active) -->
            <span v-if="!isExploreActive()" class="absolute bottom-0 left-1.5 right-1.5 h-0.5 bg-primary-500 rounded-full scale-x-0 group-hover:scale-x-100 transition-transform duration-300 origin-center"></span>
        </button>

        <!-- Backdrop for mobile -->
        <div v-if="isOpen" @click="closeDropdown" class="fixed inset-0 z-[90] lg:hidden"></div>

        <!-- Dropdown Menu -->
        <Transition 
            enter-active-class="transition ease-out duration-200" 
            enter-from-class="opacity-0 -translate-y-2 scale-95" 
            enter-to-class="opacity-100 translate-y-0 scale-100" 
            leave-active-class="transition ease-in duration-150" 
            leave-from-class="opacity-100 translate-y-0 scale-100" 
            leave-to-class="opacity-0 -translate-y-2 scale-95"
        >
            <div 
                v-if="isOpen" 
                ref="dropdownRef"
                class="absolute left-1/2 -translate-x-1/2 top-[calc(100%+0.5rem)] w-72 bg-white/98 dark:bg-slate-900/98 backdrop-blur-xl rounded-2xl shadow-lg shadow-slate-950/10 border border-slate-200/80 dark:border-slate-700 z-[100] overflow-visible p-2"
                @mouseenter="handleMouseEnter"
                @mouseleave="handleMouseLeave"
            >
                <!-- Arrow -->
                <div class="absolute -top-2 left-1/2 -translate-x-1/2 w-4 h-4 bg-white dark:bg-slate-900 border-l border-t border-slate-200/80 dark:border-slate-700 rotate-45 rounded-tl"></div>
                
                <div 
                    id="explore-dropdown-menu"
                    role="menu"
                    aria-label="Jelajahi Menu"
                    class="relative space-y-1"
                >
                    <RouterLink 
                        v-for="item in exploreItems" 
                        :key="item.name" 
                        :to="item.href" 
                        @click="closeDropdown"
                        @keydown="handleKeydown"
                        role="menuitem"
                        :class="[
                            'flex items-center gap-3 px-3 py-3 rounded-xl text-xs text-slate-700 dark:text-slate-200 group/item transition-colors duration-200 hover:bg-primary-50 hover:text-primary-700 dark:hover:bg-emerald-400/10 dark:hover:text-emerald-200 focus:outline-none focus:ring-2 focus:ring-primary-500 dark:focus:ring-amber-400 focus:bg-slate-50 dark:focus:bg-slate-800'
                        ]"
                    >
                        <div class="w-9 h-9 rounded-xl bg-primary-50 dark:bg-emerald-400/10 flex items-center justify-center transition-colors duration-200">
                            <component :is="item.icon" class="w-4 h-4 text-primary-700 dark:text-emerald-400" />
                        </div>
                        <div class="flex-1">
                            <span class="font-semibold block text-[11px]">{{ item.name }}</span>
                            <span class="text-[10px] leading-4 text-slate-500 dark:text-slate-400 transition-colors">{{ item.description }}</span>
                        </div>
                    </RouterLink>
                </div>
            </div>
        </Transition>
    </div>
</template>
