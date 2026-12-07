<script setup>
/**
 * Guest Layout
 * For login/register pages
 */
import { RouterLink } from 'vue-router';
import GlobalToast from '@/components/GlobalToast.vue';
</script>

<template>
    <div class="min-h-screen bg-[#071b17] flex flex-col">
        <GlobalToast />

        <!-- Header -->
        <header class="py-6 px-8">
            <RouterLink to="/" class="flex items-center gap-3 w-fit">
                <img src="/assets/tnll-logo.png" alt="TNLL" class="h-10 w-10 object-contain">
                <span class="text-xl font-bold text-white">TNLL Explore</span>
            </RouterLink>
        </header>

        <!-- Main Content -->
        <main class="flex-1 flex items-center justify-center px-4 py-12">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="py-6 text-center">
            <p class="text-[#9db5aa] text-sm">
                &copy; {{ new Date().getFullYear() }} TNLL Explore. All rights reserved.
            </p>
        </footer>
    </div>
</template>
