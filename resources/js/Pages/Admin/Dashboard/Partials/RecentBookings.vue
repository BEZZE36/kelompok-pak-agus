<script setup>
/**
 * RecentBookings - Newsletter-consistent styling
 */
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { ShoppingCart, MapPin, CheckCircle, Clock, XCircle, CreditCard, ArrowRight, Users } from '@/components/Icons';

defineProps({
    bookings: { type: Array, default: () => [] },
    loading: Boolean
});

const containerRef = ref(null);

const getStatusConfig = (status) => {
    const configs = {
        used: { bg: 'bg-blue-500', ring: 'ring-blue-200', label: 'Selesai', icon: CheckCircle },
        confirmed: { bg: 'bg-emerald-500', ring: 'ring-emerald-200', label: 'Konfirmasi', icon: CheckCircle },
        pending: { bg: 'bg-amber-500', ring: 'ring-amber-200', label: 'Pending', icon: Clock },
        cancelled: { bg: 'bg-red-500', ring: 'ring-red-200', label: 'Batal', icon: XCircle },
        paid: { bg: 'bg-emerald-500', ring: 'ring-emerald-200', label: 'Dibayar', icon: CreditCard },
    };
    return configs[status] || { bg: 'bg-gray-500', ring: 'ring-gray-200', label: status, icon: Clock };
};

const formatCurrency = (amount) => {
    if (!amount) return 'Rp 0';
    if (amount >= 1000000) return `Rp ${(amount / 1000000).toFixed(1)}jt`;
    if (amount >= 1000) return `Rp ${Math.round(amount / 1000)}rb`;
    return `Rp ${amount}`;
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
};
</script>

<template>
    <div ref="containerRef" class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden h-full flex flex-col">
        <!-- Header -->
        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-600">
                        <ShoppingCart class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Booking Terbaru</h3>
                        <p class="text-[10px] text-gray-500">5 transaksi terakhir</p>
                    </div>
                </div>
                <RouterLink to="/admin/bookings" class="flex items-center gap-1 px-2 py-1 rounded-lg bg-primary-100 text-primary-700 hover:bg-primary-200 text-[10px] font-semibold transition-colors">
                    Semua <ArrowRight class="w-3 h-3" />
                </RouterLink>
            </div>
        </div>
        
        <!-- List -->
        <div class="flex-1 overflow-y-auto p-2 space-y-1">
            <template v-if="loading">
                <div v-for="i in 5" :key="'skel-'+i" class="flex items-center gap-3 p-2 rounded-lg bg-white border border-gray-100 animate-pulse">
                     <div class="h-9 w-9 rounded-lg bg-gray-100 flex-shrink-0"></div>
                     <div class="flex-1">
                        <div class="h-4 w-24 bg-gray-100 rounded mb-1"></div>
                        <div class="h-3 w-16 bg-gray-100 rounded"></div>
                     </div>
                     <div class="h-4 w-12 bg-gray-100 rounded"></div>
                </div>
            </template>
            <template v-else>
                <RouterLink v-for="booking in bookings?.slice(0, 5)" :key="booking.id" :to="`/admin/bookings/${booking.id}`"
                    class="booking-item group flex items-center gap-3 p-2 rounded-lg bg-gray-50 hover:bg-primary-50 border border-gray-100 hover:border-primary-200 transition-all">
                    
                    <div class="relative flex-shrink-0">
                        <div :class="['h-9 w-9 rounded-lg bg-primary-600 flex items-center justify-center text-white text-xs font-bold shadow ring-2', getStatusConfig(booking.status).ring]">
                            {{ booking.user?.name?.charAt(0)?.toUpperCase() || '?' }}
                        </div>
                        <div :class="['absolute -bottom-0.5 -right-0.5 w-4 h-4 rounded flex items-center justify-center ring-1 ring-white shadow', getStatusConfig(booking.status).bg]">
                            <component :is="getStatusConfig(booking.status).icon" class="w-2.5 h-2.5 text-white" />
                        </div>
                    </div>
                    
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="text-xs font-semibold text-gray-900 truncate group-hover:text-primary-700 transition-colors">{{ booking.user?.name || 'Unknown' }}</p>
                            <span :class="['px-1.5 py-0.5 rounded text-[9px] font-bold text-white', getStatusConfig(booking.status).bg]">{{ getStatusConfig(booking.status).label }}</span>
                        </div>
                        <div class="flex items-center gap-2 mt-0.5 text-[10px] text-gray-500">
                            <span class="flex items-center gap-0.5 truncate max-w-[80px]"><MapPin class="w-2.5 h-2.5" />{{ booking.destination?.name || 'N/A' }}</span>
                            <span class="flex items-center gap-0.5"><Users class="w-2.5 h-2.5" />{{ booking.number_of_people || 0 }}</span>
                        </div>
                    </div>
                    
                    <div class="text-right flex-shrink-0">
                        <p class="text-xs font-bold text-gray-900">{{ formatCurrency(booking.total_amount || booking.total_price) }}</p>
                        <p class="text-[10px] text-gray-400">{{ formatDate(booking.visit_date) }}</p>
                    </div>
                </RouterLink>
                
                <div v-if="!bookings?.length" class="flex flex-col items-center justify-center py-8">
                    <ShoppingCart class="w-8 h-8 text-gray-300 mb-2" />
                    <p class="text-xs text-gray-500">Belum ada booking</p>
                </div>
            </template>
        </div>
    </div>
</template>
