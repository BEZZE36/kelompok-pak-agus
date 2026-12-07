<script setup>
import { ref } from 'vue';
import { LayoutDashboard, Calendar, ChevronDown, Check, RefreshCw, CalendarDays } from '@/components/Icons';

const props = defineProps({
    periodLabel: String,
    todayBookings: Number,
    pendingBookings: Number,
    periodBookings: Number,
    refreshing: Boolean,
    loading: Boolean,
});

const emit = defineEmits(['changePeriod', 'refresh']);

const showDropdown = ref(false);
const customStart = ref('');
const customEnd = ref('');

const presetPeriods = [
    { label: 'Hari Ini', value: 'today' },
    { label: '7 Hari Terakhir', value: '7days' },
    { label: '30 Hari Terakhir', value: '30days' },
    { label: 'Bulan Ini', value: 'this_month' },
    { label: 'Bulan Lalu', value: 'last_month' },
];

const openDropdown = () => { showDropdown.value = true; };
const closeDropdown = () => { showDropdown.value = false; };

const selectPeriod = (period) => {
    emit('changePeriod', { type: period.value });
    closeDropdown();
};

const applyCustomRange = () => {
    if (customStart.value && customEnd.value) {
        emit('changePeriod', { type: 'custom', start: customStart.value, end: customEnd.value });
        closeDropdown();
    }
};
</script>

<template>
    <div class="relative rounded-2xl bg-primary-700 p-6 shadow-lg">
        <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Left: Title -->
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25">
                    <LayoutDashboard class="h-6 w-6 text-white" />
                </div>
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <div v-if="loading" class="h-7 w-48 bg-white/20 rounded-lg animate-pulse"></div>
                        <h1 v-else class="text-xl font-bold text-white tracking-tight">Dashboard Admin</h1>
                    </div>
                    <div v-if="loading" class="h-3 w-32 bg-white/20 rounded mt-1 animate-pulse"></div>
                    <p v-else class="text-primary-100/80 text-xs">TNLL Explore Management System</p>
                </div>
            </div>

            <!-- Right: Controls -->
            <div class="flex items-center gap-3">
                <!-- Date Filter -->
                <button @click.stop="openDropdown" type="button"
                    class="flex items-center gap-2 px-4 py-2 rounded-xl bg-white/10 ring-1 ring-white/25 text-white hover:bg-white/20 transition-colors cursor-pointer"
                    :aria-expanded="showDropdown"
                    aria-label="Pilih periode laporan">
                    <Calendar class="w-4 h-4" />
                    <span class="text-xs font-medium">{{ periodLabel }}</span>
                    <ChevronDown :class="['w-4 h-4 transition-transform', showDropdown ? 'rotate-180' : '']" />
                </button>

                <!-- Refresh -->
                <button @click="emit('refresh')" :disabled="refreshing" type="button"
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/25 text-white hover:bg-white/20 transition-colors disabled:opacity-50 cursor-pointer"
                    aria-label="Muat ulang data">
                    <RefreshCw :class="['w-4 h-4', refreshing ? 'animate-spin' : '']" />
                </button>

                <!-- Period Stats -->
                <div class="hidden md:flex items-center gap-4 px-4 py-2 rounded-xl bg-white/10 ring-1 ring-white/20">
                    <div class="text-center">
                        <div v-if="loading" class="h-6 w-8 bg-white/20 rounded animate-pulse mx-auto mb-1"></div>
                        <p v-else class="text-xl font-black text-white leading-none">{{ periodBookings || 0 }}</p>
                        <p class="text-[10px] text-primary-100/70 font-medium mt-0.5">Booking</p>
                    </div>
                    <div class="w-px h-8 bg-white/20"></div>
                    <div class="text-center">
                        <div v-if="loading" class="h-6 w-8 bg-white/20 rounded animate-pulse mx-auto mb-1"></div>
                        <p v-else class="text-xl font-black text-amber-300 leading-none">{{ pendingBookings || 0 }}</p>
                        <p class="text-[10px] text-primary-100/70 font-medium mt-0.5">Pending</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dropdown Portal -->
    <Teleport to="body">
        <div v-if="showDropdown" class="fixed inset-0 z-[99998]" @click="closeDropdown"></div>
        <Transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0 translate-y-2" enter-to-class="opacity-100 translate-y-0" leave-active-class="transition ease-in duration-150" leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 translate-y-2">
            <div v-if="showDropdown" class="fixed top-24 right-6 w-72 bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden z-[99999]" @click.stop>
                <div class="p-3 border-b border-gray-100">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Pilih Periode</p>
                    <div class="space-y-1">
                        <button v-for="period in presetPeriods" :key="period.value" @click="selectPeriod(period)" type="button"
                            :class="['w-full flex items-center justify-between px-3 py-2 text-xs font-medium rounded-lg transition-colors cursor-pointer', periodLabel === period.label ? 'bg-primary-100 text-primary-700' : 'text-gray-700 hover:bg-gray-50']">
                            {{ period.label }}
                            <Check v-if="periodLabel === period.label" class="w-4 h-4 text-primary-600" />
                        </button>
                    </div>
                </div>
                <div class="p-3 bg-gray-50">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Rentang Kustom</p>
                    <div class="grid grid-cols-2 gap-2 mb-2">
                        <div>
                            <label class="text-[10px] text-gray-500 mb-1 block">Dari</label>
                            <input type="date" v-model="customStart" class="w-full px-2 py-1.5 text-xs border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary-500 outline-none" />
                        </div>
                        <div>
                            <label class="text-[10px] text-gray-500 mb-1 block">Sampai</label>
                            <input type="date" v-model="customEnd" class="w-full px-2 py-1.5 text-xs border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary-500 outline-none" />
                        </div>
                    </div>
                    <button @click="applyCustomRange" :disabled="!customStart || !customEnd" type="button"
                        class="w-full py-2 bg-primary-600 hover:bg-primary-500 text-white text-xs font-semibold rounded-lg disabled:opacity-50 cursor-pointer transition-colors">
                        Terapkan
                    </button>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
