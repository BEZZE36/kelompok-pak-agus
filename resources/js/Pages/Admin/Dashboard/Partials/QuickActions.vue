<script setup>
/**
 * QuickActions - Newsletter-consistent styling
 */
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Plus, CalendarCheck, Image, Mail, Download, Ticket, Zap } from '@/components/Icons';

const containerRef = ref(null);

defineProps({
    loading: Boolean
});

const quickActions = [
    { name: 'Buat Booking', href: '/admin/bookings/create', icon: CalendarCheck, gradient: 'primary' },
    { name: 'Tambah Destinasi', href: '/admin/destinations/create', icon: Plus, gradient: 'from-emerald-500 to-green-600' },
    { name: 'Upload Gallery', href: '/admin/gallery/create', icon: Image, gradient: 'primary' },
    { name: 'Kirim Newsletter', href: '/admin/newsletter/campaigns/create', icon: Mail, gradient: 'primary' },
    { name: 'Export Laporan', href: '/admin/bookings/export', icon: Download, gradient: 'primary' },
    { name: 'Scan Tiket', href: '/admin/tickets', icon: Ticket, gradient: 'primary' },
];
</script>

<template>
    <div ref="containerRef" class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <!-- Header -->
        <!-- Header -->
        <template v-if="loading">
            <div class="px-4 py-3 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl bg-gray-100 animate-pulse"></div>
                    <div>
                        <div class="h-4 w-24 bg-gray-100 rounded mb-1 animate-pulse"></div>
                        <div class="h-3 w-16 bg-gray-100 rounded animate-pulse"></div>
                    </div>
                </div>
            </div>
        </template>
        <template v-else>
            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-600">
                        <Zap class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Aksi Cepat</h3>
                        <p class="text-[10px] text-gray-500">Pintasan navigasi</p>
                    </div>
                </div>
            </div>
        </template>
        
        <!-- Actions Grid -->
        <div class="p-3 grid grid-cols-3 sm:grid-cols-6 gap-2">
            <template v-if="loading">
                <div v-for="i in 6" :key="'qa-skel-'+i" class="flex flex-col items-center p-2.5 rounded-lg bg-gray-50 border border-gray-100 animate-pulse">
                    <div class="w-9 h-9 rounded-lg bg-gray-200 shadow mb-1.5"></div>
                    <div class="h-2 w-16 bg-gray-200 rounded"></div>
                </div>
            </template>
            <template v-else>
                <RouterLink v-for="action in quickActions" :key="action.name" :to="action.href"
                    class="action-item group flex flex-col items-center p-2.5 rounded-lg bg-gray-50 border border-gray-100 hover:border-primary-200 hover:bg-white hover:shadow-md transition-all">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-primary-50 group-hover:bg-primary-100 transition-colors">
                        <component :is="action.icon" class="w-4 h-4 text-primary-700" />
                    </div>
                    <p class="text-[10px] font-medium text-gray-600 text-center mt-1.5 group-hover:text-primary-700 transition-colors leading-tight">{{ action.name }}</p>
                </RouterLink>
            </template>
        </div>
    </div>
</template>
