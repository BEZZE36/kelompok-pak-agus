<script setup>
/**
 * Main App Component - Optimized for LCP
 * No blocking overlay on initial load; content visible immediately.
 * The layout stays blank until the first route has resolved so we never
 * flash the public layout (with its footer/iframe) on deep links.
 */
import { computed, ref, defineAsyncComponent } from 'vue';
import { useRoute } from 'vue-router';
import PublicLayout from '@/layouts/PublicLayout.vue';
import PageLoadingOverlay from '@/components/Skeleton/PageLoadingOverlay.vue';

const AdminLayout = defineAsyncComponent(() => import('@/layouts/AdminLayout.vue'));
const GuestLayout = defineAsyncComponent(() => import('@/layouts/GuestLayout.vue'));
const UserLayout = defineAsyncComponent(() => import('@/layouts/UserLayout.vue'));
const BlankLayout = defineAsyncComponent(() => import('@/layouts/BlankLayout.vue'));

const route = useRoute();

// Map layout names to components
const layoutComponents = {
    admin: AdminLayout,
    public: PublicLayout,
    guest: GuestLayout,
    user: UserLayout,
    blank: BlankLayout
};

// First navigation must finish before we commit to any layout
const routeReady = ref(false);
import { watch } from 'vue';
watch(
    () => route.matched.length > 0 || route.name !== undefined,
    (hasMatch) => {
        if (hasMatch) routeReady.value = true;
    },
    { immediate: true }
);

// Get the current layout based on route meta
const currentLayout = computed(() => {
    const layoutName = route.meta?.layout || 'public';
    return layoutComponents[layoutName] || PublicLayout;
});
</script>

<template>
    <!-- Lightweight top progress bar (non-blocking, never hides content) -->
    <PageLoadingOverlay />

    <component :is="currentLayout" v-if="routeReady">
        <router-view v-slot="{ Component, route }">
            <transition name="fade" mode="out-in">
                <component :is="Component" :key="route.path" />
            </transition>
        </router-view>
    </component>
</template>

<style>
/* Page transition animations */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-leave-to {
    opacity: 0;
}
</style>
