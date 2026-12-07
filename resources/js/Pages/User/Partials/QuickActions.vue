<script setup>
import { RouterLink } from 'vue-router';
import { Ticket, ClipboardList, ArrowRight } from '@/components/Icons';
const actions = [
    { to: '/destinations', title: 'Pesan tiket baru', description: 'Pilih destinasi dan rencanakan kunjungan berikutnya.', icon: Ticket, primary: true },
    { to: '/my-bookings', title: 'Lihat pemesanan', description: 'Kelola tiket aktif dan riwayat perjalanan Anda.', icon: ClipboardList, primary: false },
];
</script>
<template>
    <div class="grid gap-4 sm:grid-cols-2"><RouterLink v-for="item in actions" :key="item.to" :to="item.to" :class="['group rounded-2xl border p-5 shadow-sm transition-shadow hover:shadow-md', item.primary ? 'border-slate-800 bg-slate-900 text-white dark:border-emerald-400/20' : 'border-gray-200 bg-white text-gray-950 dark:border-slate-700 dark:bg-slate-900 dark:text-white']"><span :class="['grid h-11 w-11 place-items-center rounded-xl', item.primary ? 'bg-emerald-500 text-white' : 'bg-primary-50 text-primary-700 dark:bg-slate-800 dark:text-emerald-400']"><component :is="item.icon" class="h-5 w-5" /></span><h3 class="mt-5 text-lg font-extrabold">{{ item.title }}</h3><p :class="['mt-2 text-sm leading-6', item.primary ? 'text-slate-300' : 'text-gray-600 dark:text-gray-300']">{{ item.description }}</p><span :class="['mt-5 inline-flex items-center gap-2 text-sm font-bold', item.primary ? 'text-emerald-400' : 'text-primary-700 dark:text-emerald-400']">Buka halaman <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" /></span></RouterLink></div>
</template>
