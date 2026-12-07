<script setup>
import { computed } from 'vue';
import { LayoutGrid, Ticket, CheckCircle, Clock } from '@/components/Icons';
const props = defineProps({ auth: { type: Object, default: () => ({}) }, stats: { type: Object, default: () => ({}) } });
const user = computed(() => props.auth?.user || {});
const greeting = computed(() => { const hour = new Date().getHours(); if (hour < 12) return 'Selamat pagi'; if (hour < 15) return 'Selamat siang'; if (hour < 18) return 'Selamat sore'; return 'Selamat malam'; });
const metrics = computed(() => [
    { label: 'Total pesanan', value: props.stats?.totalBookings || 0, icon: Ticket },
    { label: 'Tiket aktif', value: props.stats?.activeTickets || 0, icon: CheckCircle },
    { label: 'Menunggu', value: props.stats?.pendingPayments || 0, icon: Clock },
]);
</script>
<template>
    <section class="relative isolate overflow-hidden bg-slate-950 pt-24 text-white sm:pt-28">
        <img src="/assets/destinations/danau-lindu.webp" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover opacity-30" aria-hidden="true">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-slate-950 via-slate-950/92 to-slate-900/70" aria-hidden="true" />
        <div class="mx-auto max-w-7xl px-4 pb-10 sm:px-6 sm:pb-12 lg:px-8">
            <div class="max-w-3xl"><p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.14em] text-amber-300"><LayoutGrid class="h-4 w-4" />Dashboard pengguna</p><h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ greeting }}, {{ user?.name || 'Pengunjung' }}</h1><p class="mt-3 max-w-2xl text-sm leading-6 text-slate-300 sm:text-base">Kelola pemesanan, cek tiket aktif, dan lanjutkan rencana perjalanan Anda di Taman Nasional Lore Lindu.</p></div>
            <dl class="mt-8 grid overflow-hidden rounded-2xl border border-white/15 bg-white/[0.07] backdrop-blur sm:max-w-2xl sm:grid-cols-3"><div v-for="item in metrics" :key="item.label" class="flex items-center gap-3 border-b border-white/10 p-4 last:border-b-0 sm:border-b-0 sm:border-r sm:last:border-r-0"><span class="grid h-10 w-10 place-items-center rounded-xl bg-amber-400/15 text-amber-300"><component :is="item.icon" class="h-5 w-5" /></span><div><dd class="text-2xl font-extrabold tabular-nums">{{ item.value }}</dd><dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ item.label }}</dt></div></div></dl>
        </div>
    </section>
</template>
