<script setup>
import { ref, onMounted } from 'vue';
import { MapPin, Phone, Mail, Clock, Save, MessageCircle, Loader2, AlertCircle } from '@/components/Icons';

// State
const loading = ref(true);
const saving = ref(false);
const error = ref(null);
const showSuccess = ref(false);

const form = ref({
    address: '',
    phone: '',
    whatsapp: '',
    email: '',
    maps_embed: '',
    operational_hours: ''
});

// Fetch data on mount
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch('/admin/site-info/api/contact', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Failed to fetch contact info');
        const data = await response.json();
        
        if (data.contact) {
            form.value.address = data.contact.address || '';
            form.value.phone = data.contact.phone || '';
            form.value.whatsapp = data.contact.whatsapp || '';
            form.value.email = data.contact.email || '';
            form.value.maps_embed = data.contact.maps_embed || '';
            form.value.operational_hours = data.contact.operational_hours || '';
        }
    } catch (err) {
        error.value = err.message;
        console.error(err);
    } finally {
        loading.value = false;
    }
};

onMounted(fetchData);

const submit = async () => {
    saving.value = true;
    try {
        const res = await fetch('/admin/site-info/contact', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: JSON.stringify(form.value)
        });
        if (res.ok) {
            showSuccess.value = true;
            setTimeout(() => showSuccess.value = false, 3000);
        } else {
            throw new Error('Failed to save');
        }
    } catch (e) {
        console.error(e);
    }
    saving.value = false;
};
</script>

<template>
    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Premium Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-600 p-5 shadow-xl">
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute -bottom-10 -left-10 w-60 h-60 bg-white/5 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s"></div>
            </div>
            <div class="relative flex items-center gap-3">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                    <Phone class="w-5 h-5 text-white" />
                </div>
                <div>
                    <h1 class="text-3xl font-extrabold text-white tracking-tight drop-shadow-lg">Informasi Kontak</h1>
                    <p class="mt-1 text-emerald-100/90 text-lg">Kelola alamat, telepon, dan informasi kontak</p>
                </div>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-20">
            <div class="flex flex-col items-center gap-4">
                <Loader2 class="w-10 h-10 text-emerald-500 animate-spin" />
                <p class="text-xs text-gray-500">Memuat data kontak...</p>
            </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="rounded-2xl bg-white shadow-lg border border-red-100 p-8 text-center">
            <div class="flex flex-col items-center">
                <AlertCircle class="w-12 h-12 text-red-500 mb-4" />
                <p class="text-sm font-semibold text-gray-900 mb-2">Gagal Memuat Data</p>
                <p class="text-xs text-gray-500 mb-4">{{ error }}</p>
                <button @click="fetchData" class="px-4 py-2 bg-emerald-500 text-white rounded-xl text-xs font-semibold hover:bg-emerald-600 transition-colors">
                    Coba Lagi
                </button>
            </div>
        </div>

        <template v-else>
            <!-- Success Alert -->
            <div v-if="showSuccess" class="flex items-center gap-4 rounded-2xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/60 px-6 py-5 shadow-lg">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 to-teal-500 shadow-lg">
                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div><p class="font-bold text-emerald-800">Berhasil!</p><p class="text-emerald-600 text-sm">Informasi Kontak berhasil diperbarui!</p></div>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- Contact Info Card -->
                <div class="rounded-3xl bg-white shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden">
                    <div class="relative px-8 py-6 bg-gradient-to-r from-emerald-50 via-teal-50 to-emerald-50 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 shadow-lg shadow-emerald-500/30">
                                <MapPin class="w-7 h-7 text-white" />
                            </div>
                            <div><h2 class="text-xl font-bold text-gray-900">Detail Kontak</h2><p class="text-gray-500 text-sm">Informasi kontak utama</p></div>
                        </div>
                    </div>
                    <div class="p-8 space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2"><MapPin class="w-4 h-4 text-emerald-500" />Alamat</label>
                            <textarea v-model="form.address" rows="3" placeholder="Masukkan alamat lengkap..."
                                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"></textarea>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                                    <Phone class="w-4 h-4 text-emerald-500" />Telepon
                                </label>
                                <input v-model="form.phone" type="text" placeholder="+62 xxx xxxx xxxx"
                                    class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                                    <MessageCircle class="w-4 h-4 text-green-500" />WhatsApp
                                </label>
                                <input v-model="form.whatsapp" type="text" placeholder="62xxxxxxxxxx"
                                    class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                                    <Mail class="w-4 h-4 text-red-500" />Email
                                </label>
                                <input v-model="form.email" type="email" placeholder="email@domain.com"
                                    class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                                    <Clock class="w-4 h-4 text-blue-500" />Jam Operasional
                                </label>
                                <input v-model="form.operational_hours" type="text" placeholder="Senin - Jumat: 08:00 - 16:00"
                                    class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Maps Embed Card -->
                <div class="rounded-3xl bg-white shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden">
                    <div class="relative px-8 py-6 bg-gradient-to-r from-blue-50 via-indigo-50 to-blue-50 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-400 to-indigo-500 shadow-lg shadow-blue-500/30">
                                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none">
                                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#4285F4"/>
                                    <circle cx="12" cy="9" r="2.5" fill="white"/>
                                </svg>
                            </div>
                            <div><h2 class="text-xl font-bold text-gray-900">Google Maps Embed</h2><p class="text-gray-500 text-sm">Kode embed peta lokasi</p></div>
                        </div>
                    </div>
                    <div class="p-8">
                        <textarea v-model="form.maps_embed" rows="5" placeholder='<iframe src="https://www.google.com/maps/embed?..." ...></iframe>'
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 font-mono text-sm"></textarea>
                        <div v-if="form.maps_embed" class="mt-4 aspect-video rounded-xl overflow-hidden border border-gray-200" v-html="form.maps_embed"></div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" :disabled="saving"
                        class="group inline-flex items-center gap-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 px-10 py-5 text-white font-bold text-lg shadow-2xl shadow-emerald-500/30 hover:shadow-emerald-500/50 hover:-translate-y-1 transition-all duration-500 disabled:opacity-50">
                        <Loader2 v-if="saving" class="w-6 h-6 animate-spin" />
                        <Save v-else class="w-6 h-6" />
                        <span>{{ saving ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                    </button>
                </div>
            </form>
        </template>
    </div>
</template>
