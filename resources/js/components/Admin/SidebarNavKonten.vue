<script setup>
import { ref, computed } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import {
    LayoutDashboard, MapPin, Leaf, Bird, Image, Megaphone,
    FileText, Newspaper, Settings, ChevronDown, Mail, Lock, ChevronRight, Quote
} from '@/components/Icons';

const emit = defineEmits(['navigate']);
const route = useRoute();
const router = useRouter();

const props = defineProps({
    admin: { type: Object, default: null },
    collapsed: { type: Boolean, default: false },
});

// Permissions (unchanged logic)
const admin = computed(() => props.admin);
const isSuperAdmin = computed(() => admin.value?.role === 'super_admin');
const hasPermission = (permission) => {
    if (isSuperAdmin.value) return true;
    return admin.value?.permissions?.includes(permission) || false;
};

const canAccessDashboard = computed(() => hasPermission('access-dashboard'));
const canAccessDestinations = computed(() => hasPermission('access-destinations'));
const canAccessFlora = computed(() => hasPermission('access-flora'));
const canAccessFauna = computed(() => hasPermission('access-fauna'));
const canAccessGallery = computed(() => hasPermission('access-gallery'));
const canAccessAnnouncements = computed(() => hasPermission('access-announcements'));
const canAccessArticles = computed(() => hasPermission('access-articles'));
const canAccessNews = computed(() => hasPermission('access-news'));
const canAccessNewsletter = computed(() => hasPermission('access-newsletter'));
const canAccessSiteInfo = computed(() => hasPermission('access-site-info'));
const canAccessTestimonial = computed(() => hasPermission('access-testimonial'));

const canOpenDashboard = computed(() => hasPermission('read-dashboard') || hasPermission('write-dashboard'));
const canOpenDestinations = computed(() => hasPermission('read-destinations') || hasPermission('write-destinations'));
const canOpenFlora = computed(() => hasPermission('read-flora') || hasPermission('write-flora'));
const canOpenFauna = computed(() => hasPermission('read-fauna') || hasPermission('write-fauna'));
const canOpenGallery = computed(() => hasPermission('read-gallery') || hasPermission('write-gallery'));
const canOpenAnnouncements = computed(() => hasPermission('read-announcements') || hasPermission('write-announcements'));
const canOpenArticles = computed(() => hasPermission('read-articles') || hasPermission('write-articles'));
const canOpenNews = computed(() => hasPermission('read-news') || hasPermission('write-news'));
const canOpenNewsletter = computed(() => hasPermission('read-newsletter') || hasPermission('write-newsletter'));
const canOpenSiteInfo = computed(() => hasPermission('read-site-info') || hasPermission('write-site-info'));
const canOpenTestimonial = computed(() => hasPermission('read-testimonial') || hasPermission('write-testimonial'));

const showKontenSection = computed(() => {
    return canAccessDestinations.value || canAccessFlora.value || canAccessFauna.value ||
        canAccessGallery.value || canAccessAnnouncements.value || canAccessArticles.value ||
        canAccessNews.value || canAccessNewsletter.value || canAccessSiteInfo.value ||
        canAccessTestimonial.value;
});

const isActiveExact = (path) => route.path === path;
const isActivePrefix = (path) => route.path.startsWith(path);

// Menu sections: single visual family — icon + label, no per-module colors
const sections = [
    {
        key: 'destinations',
        label: 'Destinasi',
        icon: MapPin,
        prefix: '/admin/destinations',
        access: canAccessDestinations,
        open: canOpenDestinations,
        children: [
            { name: 'Dashboard', href: '/admin/destinations/dashboard' },
            { name: 'Daftar Destinasi', href: '/admin/destinations' },
            { name: 'Lihat Komentar', href: '/admin/destinations/comments' },
        ],
    },
    {
        key: 'flora',
        label: 'Flora',
        icon: Leaf,
        prefix: '/admin/flora',
        access: canAccessFlora,
        open: canOpenFlora,
        children: [
            { name: 'Dashboard', href: '/admin/flora/dashboard' },
            { name: 'Daftar Flora', href: '/admin/flora' },
            { name: 'Lihat Komentar', href: '/admin/flora/comments' },
        ],
    },
    {
        key: 'fauna',
        label: 'Fauna',
        icon: Bird,
        prefix: '/admin/fauna',
        access: canAccessFauna,
        open: canOpenFauna,
        children: [
            { name: 'Dashboard', href: '/admin/fauna/dashboard' },
            { name: 'Daftar Fauna', href: '/admin/fauna' },
            { name: 'Lihat Komentar', href: '/admin/fauna/comments' },
        ],
    },
    {
        key: 'gallery',
        label: 'Galeri',
        icon: Image,
        prefix: '/admin/gallery',
        access: canAccessGallery,
        open: canOpenGallery,
        children: [
            { name: 'Dashboard', href: '/admin/gallery/dashboard' },
            { name: 'Daftar Foto', href: '/admin/gallery' },
            { name: 'Lihat Komentar', href: '/admin/gallery/comments' },
        ],
    },
    {
        key: 'articles',
        label: 'Artikel',
        icon: FileText,
        prefix: '/admin/articles',
        access: canAccessArticles,
        open: canOpenArticles,
        children: [
            { name: 'Dashboard', href: '/admin/articles/dashboard' },
            { name: 'Daftar Artikel', href: '/admin/articles' },
            { name: 'Lihat Komentar', href: '/admin/articles/comments' },
            { name: 'Tag Artikel', href: '/admin/articles/tags' },
        ],
    },
    {
        key: 'news',
        label: 'Berita',
        icon: Newspaper,
        prefix: '/admin/news',
        access: canAccessNews,
        open: canOpenNews,
        children: [
            { name: 'Dashboard', href: '/admin/news/dashboard' },
            { name: 'Daftar Berita', href: '/admin/news' },
            { name: 'Lihat Komentar', href: '/admin/news/comments' },
            { name: 'Tag Berita', href: '/admin/news/tags' },
        ],
    },
    {
        key: 'siteInfo',
        label: 'Edit Info',
        icon: Settings,
        prefix: '/admin/site-info',
        access: canAccessSiteInfo,
        open: canOpenSiteInfo,
        children: [
            { name: 'Pengaturan & AI', href: '/admin/site-info/general' },
            { name: 'Detail Web', href: '/admin/site-info/detail-web' },
            { name: 'FAQ', href: '/admin/site-info/faq' },
            { name: 'Kebijakan Privasi', href: '/admin/site-info/privacy' },
            { name: 'Syarat & Ketentuan', href: '/admin/site-info/terms' },
        ],
    },
];

// Simple links (no submenu)
const simpleItems = [
    { key: 'announcements', label: 'Pengumuman', icon: Megaphone, href: '/admin/announcements', access: canAccessAnnouncements, open: canOpenAnnouncements },
    { key: 'newsletter', label: 'Newsletter', icon: Mail, href: '/admin/newsletter', access: canAccessNewsletter, open: canOpenNewsletter },
    { key: 'testimonial', label: 'Testimoni', icon: Quote, href: '/admin/testimonial', access: canAccessTestimonial, open: canOpenTestimonial },
];

const visibleSections = computed(() => sections.filter((s) => s.access.value));
const visibleSimpleItems = computed(() => simpleItems.filter((s) => s.access.value));

// Expanded menus: auto-expand active section
const expandedMenus = ref({});
visibleSections.value.forEach((s) => {
    if (isActivePrefix(s.prefix)) expandedMenus.value[s.key] = true;
});

const toggleMenu = (key) => {
    expandedMenus.value[key] = !expandedMenus.value[key];
};

const handleNavigate = () => emit('navigate');
</script>

<template>
    <div>
        <!-- Dashboard -->
        <div v-if="canAccessDashboard && !canOpenDashboard" class="nav-item nav-locked" aria-disabled="true">
            <span class="nav-icon"><LayoutDashboard class="w-[18px] h-[18px]" /><Lock class="lock-chip" /></span>
            <span v-if="!collapsed" class="nav-label">Dashboard</span>
            <Lock v-if="!collapsed" class="w-3 h-3 ml-auto opacity-60" />
        </div>
        <RouterLink v-else-if="canAccessDashboard" to="/admin/dashboard" class="nav-item" :class="{ 'nav-active': isActiveExact('/admin/dashboard'), 'nav-collapsed': collapsed }" @click="handleNavigate">
            <span class="nav-icon"><LayoutDashboard class="w-[18px] h-[18px]" /></span>
            <span v-if="!collapsed" class="nav-label">Dashboard</span>
        </RouterLink>

        <!-- Konten section -->
        <div v-if="showKontenSection && !collapsed" class="nav-section-label" aria-hidden="true">Konten</div>

        <!-- Expandable sections -->
        <template v-for="section in visibleSections" :key="section.key">
            <!-- Locked -->
            <div v-if="!section.open.value" class="nav-item nav-locked" :title="collapsed ? section.label : undefined" aria-disabled="true">
                <span class="nav-icon"><component :is="section.icon" class="w-[18px] h-[18px]" /><Lock class="lock-chip" /></span>
                <span v-if="!collapsed" class="nav-label">{{ section.label }}</span>
                <Lock v-if="!collapsed" class="w-3 h-3 ml-auto opacity-60" />
            </div>
            <!-- Expandable -->
            <div v-else>
                <button
                    type="button"
                    class="nav-item w-full"
                    :class="{ 'nav-active': isActivePrefix(section.prefix), 'nav-collapsed': collapsed }"
                    :aria-expanded="collapsed ? undefined : !!expandedMenus[section.key]"
                    :title="collapsed ? section.label : undefined"
                    @click="collapsed ? router.push(section.prefix) : toggleMenu(section.key)"
                >
                    <span class="nav-icon"><component :is="section.icon" class="w-[18px] h-[18px]" /></span>
                    <span v-if="!collapsed" class="nav-label flex-1 text-left">{{ section.label }}</span>
                    <ChevronDown v-if="!collapsed" :class="['w-4 h-4 transition-transform duration-200', expandedMenus[section.key] ? 'rotate-180' : '']" aria-hidden="true" />
                </button>
                <div v-if="!collapsed && expandedMenus[section.key]" class="nav-submenu">
                    <RouterLink
                        v-for="item in section.children"
                        :key="item.name"
                        :to="item.href"
                        class="nav-subitem"
                        :class="{ 'nav-subactive': isActivePrefix(item.href) }"
                        @click="handleNavigate"
                    >
                        {{ item.name }}
                    </RouterLink>
                </div>
            </div>
        </template>

        <!-- Simple links -->
        <template v-for="item in visibleSimpleItems" :key="item.key">
            <div v-if="!item.open.value" class="nav-item nav-locked" aria-disabled="true">
                <span class="nav-icon"><component :is="item.icon" class="w-[18px] h-[18px]" /><Lock class="lock-chip" /></span>
                <span v-if="!collapsed" class="nav-label">{{ item.label }}</span>
                <Lock v-if="!collapsed" class="w-3 h-3 ml-auto opacity-60" />
            </div>
            <RouterLink
                v-else
                :to="item.href"
                class="nav-item"
                :class="{ 'nav-active': isActivePrefix(item.href), 'nav-collapsed': collapsed }"
                @click="handleNavigate"
            >
                <span class="nav-icon"><component :is="item.icon" class="w-[18px] h-[18px]" /></span>
                <span v-if="!collapsed" class="nav-label">{{ item.label }}</span>
                <ChevronRight v-if="!collapsed" class="w-3.5 h-3.5 ml-auto opacity-0 group-hover:opacity-100 transition-opacity" aria-hidden="true" />
            </RouterLink>
        </template>
    </div>
</template>

<style scoped>
/* One navigation family: neutral items, single accent for the active state */
.nav-item {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    width: 100%;
    padding: 0.6rem 0.65rem;
    margin-bottom: 0.15rem;
    border-radius: 0.6rem;
    color: #9db5aa;
    font-size: 0.82rem;
    font-weight: 500;
    cursor: pointer;
    transition: background-color 150ms cubic-bezier(0.2, 0, 0, 1), color 150ms cubic-bezier(0.2, 0, 0, 1);
    text-align: left;
    border: none;
    background: transparent;
    position: relative;
}

.nav-item:hover {
    background: rgba(141, 175, 157, 0.1);
    color: #e8f2ed;
}

.nav-item:focus-visible {
    outline: none;
    box-shadow: 0 0 0 2px rgba(44, 138, 99, 0.55);
}

.nav-active {
    background: rgba(21, 122, 87, 0.28);
    color: #ffffff;
    font-weight: 600;
}

.nav-active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 20%;
    bottom: 20%;
    width: 3px;
    border-radius: 9999px;
    background: #2c8a63;
}

.nav-collapsed {
    justify-content: center;
    padding: 0.6rem 0;
}

.nav-locked {
    cursor: not-allowed;
    opacity: 0.55;
}

.nav-icon {
    position: relative;
    width: 1.6rem;
    height: 1.6rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: currentColor;
}

.lock-chip {
    position: absolute;
    bottom: -3px;
    right: -4px;
    width: 12px;
    height: 12px;
    padding: 1.5px;
    border-radius: 9999px;
    background: #123027;
    color: #9db5aa;
}

.nav-label {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.nav-section-label {
    padding: 0.8rem 0.65rem 0.35rem;
    font-size: 0.62rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.14em;
    color: rgba(157, 181, 170, 0.65);
}

.nav-submenu {
    margin: 0.1rem 0 0.25rem 1.75rem;
    padding-left: 0.6rem;
    border-left: 1px solid rgba(141, 175, 157, 0.18);
    display: flex;
    flex-direction: column;
    gap: 0.05rem;
}

.nav-subitem {
    display: block;
    padding: 0.42rem 0.65rem;
    border-radius: 0.45rem;
    font-size: 0.78rem;
    color: #9db5aa;
    transition: background-color 150ms cubic-bezier(0.2, 0, 0, 1), color 150ms cubic-bezier(0.2, 0, 0, 1);
}

.nav-subitem:hover {
    color: #e8f2ed;
    background: rgba(141, 175, 157, 0.1);
}

.nav-subitem:focus-visible {
    outline: none;
    box-shadow: 0 0 0 2px rgba(44, 138, 99, 0.55);
}

.nav-subactive {
    color: #dcefe3;
    background: rgba(21, 122, 87, 0.18);
    font-weight: 600;
}
</style>
