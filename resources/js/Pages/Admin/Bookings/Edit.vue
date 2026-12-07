<script setup>
/**
 * Admin Bookings Edit - SPA Compatible
 */
import { ref, computed, onMounted } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import { CalendarCheck, ArrowLeft, Save, MapPin, User, Calendar, CreditCard, Loader2 } from '@/components/Icons';

const router = useRouter();
const route = useRoute();

const loading = ref(true);
const booking = ref({});
const destinations = ref([]);

const form = ref({
    visit_date: '',
    leader_name: '',
    leader_email: '',
    leader_phone: '',
    status: 'pending'
});
const processing = ref(false);
const errors = ref({});

// Fetch booking data
const fetchData = async () => {
    loading.value = true;
    try {
        const bookingId = route.params.id;
        const response = await fetch(`/admin/bookings/api/${bookingId}/edit`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        booking.value = data.booking || data;
        destinations.value = data.destinations || [];
        // Initialize form
        form.value = {
            visit_date: booking.value.visit_date?.split('T')[0] || '',
            leader_name: booking.value.leader_name || '',
            leader_email: booking.value.leader_email || '',
            leader_phone: booking.value.leader_phone || '',
            status: booking.value.status || 'pending'
        };
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

const formatRupiah = (amount) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount || 0);

const submit = async () => {
    processing.value = true;
    errors.value = {};
    try {
        const response = await fetch(`/admin/bookings/${booking.value.id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: JSON.stringify(form.value)
        });
        const data = await response.json();
        if (!response.ok) { errors.value = data.errors || {}; return; }
        router.push(`/admin/bookings/${booking.value.id}`);
    } finally { processing.value = false; }
};

onMounted(() => {
    fetchData();
});

// Computed options
const statusOptions = computed(() => [
    { value: 'pending', label: 'Pending' },
    { value: 'paid', label: 'Paid' },
    { value: 'confirmed', label: 'Confirmed' },
    { value: 'used', label: 'Used' },
    { value: 'cancelled', label: 'Cancelled' }
]);
</script>

<template>
    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-blue-500 mb-4" />
            <p class="text-gray-500">Memuat data booking...</p>
        </div>

        <template v-else>
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <RouterLink :to="`/admin/bookings/${booking.id}`" class="p-2 rounded-xl bg-blue-100 hover:bg-blue-200 transition-colors">
                        <ArrowLeft class="w-5 h-5 text-blue-600" />
                    </RouterLink>
                    <div>
                        <h1 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                            <CalendarCheck class="w-7 h-7 text-blue-600" />Edit Booking
                        </h1>
                        <p class="text-gray-500 text-sm font-mono">#{{ booking.order_number }}</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                <!-- Main Form -->
                <form @submit.prevent="submit" class="lg:col-span-2 space-y-6">
                    <!-- Visit Info -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-900 mb-4 border-b pb-2">Informasi Kunjungan</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Destinasi</label>
                                <input :value="booking.destination?.name" type="text" readonly
                                    class="w-full px-4 py-2.5 bg-gray-100 rounded-xl text-gray-500 cursor-not-allowed">
                                <p class="text-xs text-gray-400 mt-1">Destinasi tidak dapat diubah.</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1"><Calendar class="w-4 h-4 inline" /> Tanggal Kunjungan</label>
                                <input v-model="form.visit_date" type="date" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                            </div>
                        </div>
                    </div>

                    <!-- Contact Info -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-900 mb-4 border-b pb-2">Data Kontak (Ketua)</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                                <input v-model="form.leader_name" type="text" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                    <input v-model="form.leader_email" type="email" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">No. HP / WA</label>
                                    <input v-model="form.leader_phone" type="text" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-900 mb-4 border-b pb-2">Status & Pembayaran</h3>
                        <PremiumDropdown
                            v-model="form.status"
                            :options="statusOptions"
                            placeholder="Pilih Status"
                        />
                    </div>

                    <!-- Actions -->
                    <div class="flex gap-3">
                        <button type="submit" :disabled="processing"
                            class="flex-1 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white font-bold rounded-xl shadow-lg shadow-blue-500/30 hover:shadow-blue-500/50 transition-all flex items-center justify-center gap-2 disabled:opacity-50">
                            <Loader2 v-if="processing" class="w-5 h-5 animate-spin" />
                            <Save v-else class="w-5 h-5" />
                            {{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                        <RouterLink :to="`/admin/bookings/${booking.id}`"
                            class="px-6 py-3 bg-gray-100 text-gray-700 font-medium rounded-xl hover:bg-gray-200 transition-colors">
                            Batal
                        </RouterLink>
                    </div>
                </form>

                <!-- Sidebar -->
                <div class="space-y-4">
                    <div class="bg-blue-50 border border-blue-100 p-4 rounded-xl text-sm text-blue-800">
                        <p class="font-bold mb-1">Catatan:</p>
                        <p>Jumlah pengunjung tidak dapat diubah melalui menu Edit. Jika ada perubahan jumlah tamu, silakan buat booking baru.</p>
                    </div>

                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-900 mb-4">Rincian Saat Ini</h3>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Total Tamu</span>
                                <span class="font-medium">{{ booking.total_visitors || 0 }} pax</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Total Biaya</span>
                                <span class="font-bold text-lg text-blue-600">{{ formatRupiah(booking.total_amount) }}</span>
                            </div>
                            <div v-if="booking.items?.length" class="border-t pt-3 mt-2">
                                <div v-for="item in booking.items" :key="item.id" class="flex justify-between text-xs py-1">
                                    <span class="text-gray-500">{{ item.quantity }}x {{ item.label }}</span>
                                    <span>{{ formatRupiah(item.total_price) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
