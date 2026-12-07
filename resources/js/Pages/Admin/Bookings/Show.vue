<script setup>
/**
 * Admin Bookings Show - Premium Design (SPA Compatible)
 * Redesigned with Newsletter-style glassmorphism and animations
 */
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { gsap } from 'gsap';
import AdminToast from '@/components/Admin/AdminToast.vue';
import PageTransition from '@/components/Admin/PageTransition.vue';
import { 
    CalendarCheck, ArrowLeft, Edit, Mail, Phone, User, MapPin, Calendar, 
    CreditCard, Ticket, Send, Ban, Loader2, Hash, Users, Clock, CheckCircle,
    XCircle, QrCode, Download, Sparkles, AlertTriangle
} from '@/components/Icons';

const route = useRoute();
const router = useRouter();
const loading = ref(true);
const booking = ref({});
const toast = ref(null);

const sendingTicket = ref(false);
const cancelling = ref(false);
let ctx;

const fetchData = async () => {
    loading.value = true;
    try {
        const bookingId = route.params.id;
        const response = await fetch(`/admin/bookings/api/${bookingId}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        booking.value = data.booking || data;
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.info-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
        gsap.fromTo('.ticket-item', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.08, delay: 0.3, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

const getStatusInfo = (s) => {
    const info = {
        pending: { label: 'Pending', class: 'from-amber-500 to-orange-600', bgClass: 'bg-amber-50', icon: Clock },
        paid: { label: 'Paid', class: 'from-emerald-500 to-teal-600', bgClass: 'bg-emerald-50', icon: CheckCircle },
        confirmed: { label: 'Confirmed', class: 'from-blue-500 to-indigo-600', bgClass: 'bg-blue-50', icon: CheckCircle },
        used: { label: 'Used', class: 'from-gray-500 to-gray-600', bgClass: 'bg-gray-50', icon: Ticket },
        cancelled: { label: 'Cancelled', class: 'from-red-500 to-rose-600', bgClass: 'bg-red-50', icon: XCircle }
    };
    return info[s] || { label: s, class: 'from-gray-500 to-gray-600', bgClass: 'bg-gray-50', icon: Clock };
};

const formatRupiah = (amount) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount || 0);

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
};

const formatDateTime = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const sendTicket = async () => {
    if (!confirm('Kirim ulang tiket ke email?')) return;
    sendingTicket.value = true;
    try {
        await fetch(`/admin/bookings/${booking.value.id}/send-ticket`, { 
            method: 'POST', 
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' } 
        });
        toast.value?.success('Tiket berhasil dikirim');
        await fetchData();
    } catch (err) {
        toast.value?.error('Gagal mengirim tiket');
    }
    sendingTicket.value = false;
};

const cancelBooking = async () => {
    if (!confirm('Yakin ingin membatalkan booking ini?')) return;
    cancelling.value = true;
    try {
        await fetch(`/admin/bookings/${booking.value.id}/cancel`, { 
            method: 'POST', 
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' } 
        });
        toast.value?.success('Booking dibatalkan');
        await fetchData();
    } catch (err) {
        toast.value?.error('Gagal membatalkan booking');
    }
    cancelling.value = false;
};
</script>

<template>
    <PageTransition type="slideUp">
    <div class="min-h-screen space-y-5">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-blue-500 mb-4" />
            <p class="text-gray-500">Memuat data booking...</p>
        </div>

        <template v-else>
            <!-- Premium Header -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 via-indigo-600 to-violet-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <RouterLink to="/admin/bookings" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 hover:bg-white/30 transition-all">
                            <ArrowLeft class="h-5 w-5 text-white" />
                        </RouterLink>
                        <div>
                            <div class="flex items-center gap-3 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Detail Booking</h1>
                                <span :class="['inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-gradient-to-r text-white shadow-lg', getStatusInfo(booking.status).class]">
                                    <component :is="getStatusInfo(booking.status).icon" class="w-3 h-3" />
                                    {{ getStatusInfo(booking.status).label }}
                                </span>
                            </div>
                            <p class="text-blue-100/80 text-xs font-mono">{{ booking.order_number }}</p>
                        </div>
                    </div>
                    
                    <RouterLink :to="`/admin/bookings/${booking.id}/edit`" class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-blue-600 text-xs font-bold hover:bg-blue-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg">
                        <Edit class="w-4 h-4" />
                        <span>Edit Booking</span>
                    </RouterLink>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-5">
                    <!-- Visitor Info Card -->
                    <div class="info-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <h3 class="font-bold text-gray-900 text-sm mb-4 flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 shadow-md">
                                <CalendarCheck class="w-4 h-4 text-white" />
                            </div>
                            Informasi Kunjungan
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="p-4 bg-gradient-to-br from-gray-50 to-gray-100/50 rounded-xl border border-gray-100">
                                <p class="text-[10px] text-gray-500 uppercase font-bold mb-1.5 tracking-wider">Destinasi</p>
                                <p class="font-semibold text-gray-900 text-sm flex items-center gap-2">
                                    <MapPin class="w-4 h-4 text-blue-500" />{{ booking.destination?.name || '-' }}
                                </p>
                            </div>
                            <div class="p-4 bg-gradient-to-br from-gray-50 to-gray-100/50 rounded-xl border border-gray-100">
                                <p class="text-[10px] text-gray-500 uppercase font-bold mb-1.5 tracking-wider">Tanggal Kunjungan</p>
                                <p class="font-semibold text-gray-900 text-sm flex items-center gap-2">
                                    <Calendar class="w-4 h-4 text-blue-500" />{{ formatDate(booking.visit_date) }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-4 p-4 bg-gradient-to-br from-blue-50 to-indigo-50/50 rounded-xl border border-blue-100">
                            <p class="text-[10px] text-gray-500 uppercase font-bold mb-3 tracking-wider flex items-center gap-2">
                                <Users class="w-3.5 h-3.5" /> Rincian Pengunjung
                            </p>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                <div class="text-center p-3 bg-white rounded-lg shadow-sm">
                                    <p class="text-lg font-black text-gray-900">{{ booking.total_adults || 0 }}</p>
                                    <p class="text-[10px] text-gray-500">Dewasa</p>
                                </div>
                                <div class="text-center p-3 bg-white rounded-lg shadow-sm">
                                    <p class="text-lg font-black text-gray-900">{{ booking.total_children || 0 }}</p>
                                    <p class="text-[10px] text-gray-500">Anak</p>
                                </div>
                                <div class="text-center p-3 bg-white rounded-lg shadow-sm">
                                    <p class="text-lg font-black text-gray-900">{{ booking.total_seniors || 0 }}</p>
                                    <p class="text-[10px] text-gray-500">Pelajar</p>
                                </div>
                                <div class="text-center p-3 bg-white rounded-lg shadow-sm">
                                    <p class="text-lg font-black text-gray-900">{{ booking.total_motorcycles || 0 }}</p>
                                    <p class="text-[10px] text-gray-500">Motor</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tickets Section -->
                    <div v-if="booking.tickets?.length" class="info-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <h3 class="font-bold text-gray-900 text-sm mb-4 flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md">
                                <Ticket class="w-4 h-4 text-white" />
                            </div>
                            E-Tickets
                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full">{{ booking.tickets.length }}</span>
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div v-for="ticket in booking.tickets" :key="ticket.id"
                                class="ticket-item p-4 border border-gray-200 rounded-xl flex items-center justify-between hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 bg-gradient-to-r from-white to-gray-50">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                        <QrCode class="w-5 h-5 text-gray-600" />
                                    </div>
                                    <div>
                                        <p class="font-mono text-xs font-bold text-gray-900">{{ ticket.ticket_code }}</p>
                                        <p class="text-[10px] text-gray-500">{{ ticket.visitor_name || 'Pengunjung' }}</p>
                                    </div>
                                </div>
                                <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold', ticket.is_used ? 'bg-gray-100 text-gray-600' : 'bg-emerald-100 text-emerald-700']">
                                    {{ ticket.is_used ? 'Used' : 'Valid' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-5">
                    <!-- Contact Card -->
                    <div class="info-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <h3 class="font-bold text-gray-900 text-sm mb-4 flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md">
                                <User class="w-4 h-4 text-white" />
                            </div>
                            Data Pemesan
                        </h3>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                                <User class="w-4 h-4 text-gray-400" />
                                <span class="font-medium text-gray-900 text-xs">{{ booking.leader_name }}</span>
                            </div>
                            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                                <Mail class="w-4 h-4 text-gray-400" />
                                <a :href="`mailto:${booking.leader_email}`" class="text-blue-600 hover:underline text-xs">{{ booking.leader_email }}</a>
                            </div>
                            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                                <Phone class="w-4 h-4 text-gray-400" />
                                <a :href="`tel:${booking.leader_phone}`" class="text-blue-600 hover:underline text-xs">{{ booking.leader_phone }}</a>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Card -->
                    <div class="info-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <h3 class="font-bold text-gray-900 text-sm mb-4 flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md">
                                <CreditCard class="w-4 h-4 text-white" />
                            </div>
                            Pembayaran
                        </h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center p-3 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border border-blue-100">
                                <span class="text-xs text-gray-600">Total</span>
                                <span class="font-black text-lg text-blue-600">{{ formatRupiah(booking.total_amount) }}</span>
                            </div>
                            <div class="flex justify-between p-2">
                                <span class="text-xs text-gray-500">Metode</span>
                                <span class="text-xs font-medium text-gray-900">{{ booking.payment_type || 'Manual' }}</span>
                            </div>
                            <div class="flex justify-between p-2">
                                <span class="text-xs text-gray-500">Dibuat</span>
                                <span class="text-xs text-gray-700">{{ formatDateTime(booking.created_at) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions Card -->
                    <div class="info-card rounded-xl bg-white p-5 shadow-lg border border-gray-100 space-y-3">
                        <button v-if="['paid', 'confirmed'].includes(booking.status)" @click="sendTicket" :disabled="sendingTicket"
                            class="w-full py-3 bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-xs font-bold rounded-xl hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 flex items-center justify-center gap-2 disabled:opacity-50">
                            <Loader2 v-if="sendingTicket" class="w-4 h-4 animate-spin" />
                            <Send v-else class="w-4 h-4" />
                            {{ sendingTicket ? 'Mengirim...' : 'Kirim Ulang Tiket' }}
                        </button>
                        <button v-if="!['cancelled', 'used'].includes(booking.status)" @click="cancelBooking" :disabled="cancelling"
                            class="w-full py-3 bg-gradient-to-r from-red-50 to-rose-50 text-red-600 text-xs font-bold rounded-xl border border-red-200 hover:from-red-100 hover:to-rose-100 transition-all duration-200 flex items-center justify-center gap-2 disabled:opacity-50">
                            <Loader2 v-if="cancelling" class="w-4 h-4 animate-spin" />
                            <Ban v-else class="w-4 h-4" />
                            {{ cancelling ? 'Membatalkan...' : 'Batalkan Booking' }}
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <AdminToast ref="toast" />
    </div>
    </PageTransition>
</template>
