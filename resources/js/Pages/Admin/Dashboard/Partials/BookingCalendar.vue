<script setup>
/**
 * BookingCalendar - Newsletter-consistent styling
 */
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { Calendar, ChevronLeft, ChevronRight } from '@/components/Icons';

const props = defineProps({
    calendarBookings: Object,
    loading: Boolean
});

const containerRef = ref(null);
const currentMonth = ref(new Date().getMonth());
const currentYear = ref(new Date().getFullYear());
const shortMonthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

const getDaysInMonth = (year, month) => new Date(year, month + 1, 0).getDate();
const getFirstDayOfMonth = (year, month) => new Date(year, month, 1).getDay();

const calendarDays = computed(() => {
    const days = [];
    const daysInMonth = getDaysInMonth(currentYear.value, currentMonth.value);
    const firstDay = getFirstDayOfMonth(currentYear.value, currentMonth.value);
    const prevMonthDays = getDaysInMonth(currentYear.value, currentMonth.value - 1);
    
    for (let i = firstDay - 1; i >= 0; i--) days.push({ day: prevMonthDays - i, isCurrentMonth: false, bookings: 0 });
    
    for (let i = 1; i <= daysInMonth; i++) {
        const dateStr = `${currentYear.value}-${String(currentMonth.value + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
        days.push({ 
            day: i, isCurrentMonth: true, 
            bookings: props.calendarBookings?.[dateStr] || 0,
            date: dateStr,
            isToday: new Date().toISOString().split('T')[0] === dateStr
        });
    }
    
    const remaining = 35 - days.length;
    for (let i = 1; i <= remaining && days.length < 35; i++) days.push({ day: i, isCurrentMonth: false, bookings: 0 });
    return days;
});

const prevMonth = () => { if (currentMonth.value === 0) { currentMonth.value = 11; currentYear.value--; } else { currentMonth.value--; } };
const nextMonth = () => { if (currentMonth.value === 11) { currentMonth.value = 0; currentYear.value++; } else { currentMonth.value++; } };

const totalBookingsThisMonth = computed(() => {
    if (!props.calendarBookings) return 0;
    return Object.entries(props.calendarBookings)
        .filter(([date]) => { const d = new Date(date); return d.getMonth() === currentMonth.value && d.getFullYear() === currentYear.value; })
        .reduce((sum, [, count]) => sum + count, 0);
});
</script>

<template>
    <div ref="containerRef" class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-600">
                        <Calendar class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Kalender Booking</h3>
                        <p class="text-[10px] text-gray-500">{{ totalBookingsThisMonth }} booking bulan ini</p>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <button @click="prevMonth" type="button" class="p-1 rounded hover:bg-primary-100 text-gray-400 hover:text-primary-700 transition-colors">
                        <ChevronLeft class="w-4 h-4" />
                    </button>
                    <span class="text-[10px] font-bold text-gray-700 min-w-[70px] text-center">{{ shortMonthNames[currentMonth] }} {{ currentYear }}</span>
                    <button @click="nextMonth" type="button" class="p-1 rounded hover:bg-primary-100 text-gray-400 hover:text-primary-700 transition-colors">
                        <ChevronRight class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Calendar -->
        <div class="p-2">
            <div class="grid grid-cols-7 gap-0.5 mb-1">
                <div v-for="day in dayNames" :key="day" class="text-center text-[9px] font-bold text-gray-400 py-1">{{ day }}</div>
            </div>
            <div class="grid grid-cols-7 gap-0.5">
                <template v-if="loading">
                    <div v-for="i in 35" :key="'cal-skel-'+i" class="aspect-square rounded bg-gray-50 animate-pulse"></div>
                </template>
                <template v-else>
                    <RouterLink v-for="(day, index) in calendarDays" :key="index"
                        :to="day.isCurrentMonth && day.bookings > 0 ? `/admin/bookings?date=${day.date}` : '#'"
                        :class="['cal-day relative flex items-center justify-center aspect-square rounded text-[10px] font-medium transition-all',
                            day.isCurrentMonth 
                                ? day.isToday ? 'bg-primary-600 text-white font-bold' 
                                : day.bookings > 0 ? 'bg-emerald-100 text-emerald-700 font-semibold hover:bg-emerald-200 cursor-pointer' 
                                : 'bg-gray-50 text-gray-600 hover:bg-gray-100'
                                : 'text-gray-300 cursor-default']">
                        {{ day.day }}
                        <span v-if="day.isCurrentMonth && day.bookings > 0 && !day.isToday" 
                            class="absolute -top-0.5 -right-0.5 min-w-[12px] h-[12px] flex items-center justify-center rounded-full bg-emerald-500 text-white text-[7px] font-bold ring-1 ring-white">
                            {{ day.bookings }}
                        </span>
                    </RouterLink>
                </template>
            </div>
        </div>
        
        <div class="px-2 pb-2 flex items-center gap-3 text-[9px] text-gray-500">
            <div class="flex items-center gap-1"><div class="w-2 h-2 rounded-full bg-primary-600"></div>Hari ini</div>
            <div class="flex items-center gap-1"><div class="w-2 h-2 rounded-full bg-emerald-500"></div>Ada booking</div>
        </div>
    </div>
</template>
