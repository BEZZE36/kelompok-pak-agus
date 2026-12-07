<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import NavbarExploreDropdown from './NavbarExploreDropdown.vue';

defineProps({ scrolled: Boolean });

const route = useRoute();
const navItems = [
    { name: 'Beranda', href: '/', routeMatch: 'home' },
    { name: 'Destinasi', href: '/destinations', routeMatch: 'destinations' },
];
const navItemsAfterExplore = [
    { name: 'Tentang', href: '/about', routeMatch: 'about' },
    { name: 'Blog', href: '/blog', routeMatch: 'blog' },
    { name: 'Berita', href: '/news', routeMatch: 'news' },
    { name: 'FAQ', href: '/faq', routeMatch: 'faq' },
    { name: 'Kontak', href: '/contact', routeMatch: 'contact' },
];

const isActive = (href, routeMatch) => {
    if (href === '/') return route.path === '/';
    return route.path.startsWith(`/${routeMatch}`);
};
</script>

<template>
    <div class="hidden lg:flex items-center justify-center gap-0.5 max-w-full overflow-visible">
        <!-- First group -->
        <RouterLink 
            v-for="item in navItems" 
            :key="item.name"
            :to="item.href"
            :class="[
                'nav-link group px-3.5 py-2 text-[13px] font-semibold transition-all duration-200 relative rounded-lg',
                isActive(item.href, item.routeMatch)
                    ? (scrolled ? 'text-emerald-700 bg-emerald-50/80' : 'text-white bg-white/15')
                    : (scrolled ? 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' : 'text-white/80 hover:text-white hover:bg-white/10')
            ]"
            :aria-current="isActive(item.href, item.routeMatch) ? 'page' : undefined"
        >
            <span>{{ item.name }}</span>
            <!-- Active underline — emerald brand color -->
            <span v-if="isActive(item.href, item.routeMatch)" class="absolute bottom-0.5 left-2 right-2 h-0.5 bg-primary-600 rounded-full"></span>
            <!-- Hover underline -->
            <span v-else class="absolute bottom-0.5 left-2 right-2 h-0.5 bg-primary-500 rounded-full scale-x-0 group-hover:scale-x-100 transition-transform duration-300 origin-center"></span>
        </RouterLink>

        <!-- Jelajahi Dropdown -->
        <div>
            <NavbarExploreDropdown :scrolled="scrolled" />
        </div>

        <!-- Second group -->
        <RouterLink 
            v-for="item in navItemsAfterExplore" 
            :key="item.name"
            :to="item.href"
            :class="[
                'nav-link group px-3.5 py-2 text-[13px] font-semibold transition-all duration-200 relative rounded-lg',
                isActive(item.href, item.routeMatch)
                    ? (scrolled ? 'text-emerald-700 bg-emerald-50/80' : 'text-white bg-white/15')
                    : (scrolled ? 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' : 'text-white/80 hover:text-white hover:bg-white/10')
            ]"
            :aria-current="isActive(item.href, item.routeMatch) ? 'page' : undefined"
        >
            <span>{{ item.name }}</span>
            <!-- Active underline — emerald brand color -->
            <span v-if="isActive(item.href, item.routeMatch)" class="absolute bottom-0.5 left-2 right-2 h-0.5 bg-primary-600 rounded-full"></span>
            <!-- Hover underline -->
            <span v-else class="absolute bottom-0.5 left-2 right-2 h-0.5 bg-primary-500 rounded-full scale-x-0 group-hover:scale-x-100 transition-transform duration-300 origin-center"></span>
        </RouterLink>
    </div>
</template>
