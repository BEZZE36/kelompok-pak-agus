<script setup>
/**
 * Admin Announcements Edit - Premium Redesign
 */
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { gsap } from 'gsap';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import { 
    Bell, ArrowLeft, Save, Type, Palette, Link as LinkIcon, 
    Eye, Loader2, Megaphone, Sparkles, Calendar, AlertCircle, 
    ToggleRight, Settings, Edit
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();
let ctx;

// Data state
const announcement = ref(null);
const form = ref({
    title: '', message: '', type: 'banner', notification_type: 'info',
    bg_color: '#f59e0b', text_color: '#ffffff', link_url: '', link_text: '',
    is_dismissible: true, is_active: false, start_date: '', end_date: ''
});
const loading = ref(true);
const processing = ref(false);
const errors = ref({});
const error = ref(null);

// Fetch announcement data
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const id = route.params.id;
        const response = await fetch(`/admin/announcements/api/${id}/edit`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Failed to fetch data');
        
        const data = await response.json();
        announcement.value = data.announcement;
        
        // Populate form
        form.value = {
            title: data.announcement.title || '',
            message: data.announcement.message || '',
            type: data.announcement.type || 'banner',
            notification_type: data.announcement.notification_type || 'info',
            bg_color: data.announcement.bg_color || '#f59e0b',
            text_color: data.announcement.text_color || '#ffffff',
            link_url: data.announcement.link_url || '',
            link_text: data.announcement.link_text || '',
            is_dismissible: data.announcement.is_dismissible ?? true,
            is_active: data.announcement.is_active || false,
            start_date: data.announcement.start_date?.split('T')[0] || '',
            end_date: data.announcement.end_date?.split('T')[0] || ''
        };
    } catch (err) {
        console.error('Error fetching announcement:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

// Computed options
const typeOptions = computed(() => [
    { value: 'banner', label: 'Banner' },
    { value: 'fullscreen', label: 'Fullscreen' }
]);
const notificationOptions = computed(() => [
    { value: 'info', label: 'Info' },
    { value: 'warning', label: 'Warning' },
    { value: 'success', label: 'Success' },
    { value: 'danger', label: 'Danger' }
]);

// Animation on mount
onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.form-card', 
            { opacity: 0, y: 20 }, 
            { opacity: 1, y: 0, duration: 0.5, stagger: 0.1, delay: 0.2, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

const submit = async () => {
    processing.value = true;
    errors.value = {};
    try {
        const response = await fetch(`/admin/announcements/${announcement.value.id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: JSON.stringify(form.value)
        });
        const data = await response.json();
        if (!response.ok) { errors.value = data.errors || {}; return; }
        router.push('/admin/announcements');
    } finally { processing.value = false; }
};
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-amber-500 mb-4" />
            <p class="text-gray-500">Memuat data pengumuman...</p>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-2xl p-6">
            <p class="text-red-600">{{ error }}</p>
            <button @click="fetchData" class="mt-3 px-4 py-2 bg-red-100 text-red-700 rounded-xl hover:bg-red-200 transition-colors">
                Coba Lagi
            </button>
        </div>

        <template v-else>
            <!-- Premium Header with Glassmorphism -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-yellow-500 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                </div>
                
                <div class="relative flex items-center gap-4">
                    <RouterLink to="/admin/announcements" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 hover:bg-white/30 transition-all">
                        <ArrowLeft class="h-5 w-5 text-white" />
                    </RouterLink>
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <Edit class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Edit Pengumuman</h1>
                            <Sparkles class="w-4 h-4 text-yellow-200" />
                        </div>
                        <p class="text-amber-100/80 text-xs line-clamp-1">{{ announcement?.title || 'Memuat...' }}</p>
                    </div>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- Content Card -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 p-5 hover:shadow-xl transition-shadow">
                    <label class="block text-xs font-bold text-gray-700 mb-4 flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center">
                            <Type class="w-3.5 h-3.5 text-white" />
                        </div>
                        Konten Pengumuman
                    </label>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">Judul *</label>
                            <input v-model="form.title" type="text" required placeholder="Masukkan judul pengumuman..."
                                class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 focus:bg-white transition-all text-sm font-medium bg-gray-50/50"
                                :class="{ 'border-red-400': errors.title }" />
                            <p v-if="errors.title" class="mt-2 text-xs text-red-600 flex items-center gap-1"><AlertCircle class="w-3.5 h-3.5" />{{ errors.title[0] }}</p>
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">Pesan *</label>
                            <textarea v-model="form.message" rows="3" required placeholder="Tulis pesan pengumuman..."
                                class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 focus:bg-white transition-all text-sm font-medium bg-gray-50/50 resize-none"
                                :class="{ 'border-red-400': errors.message }"></textarea>
                            <p v-if="errors.message" class="mt-2 text-xs text-red-600 flex items-center gap-1"><AlertCircle class="w-3.5 h-3.5" />{{ errors.message[0] }}</p>
                        </div>
                    </div>
                </div>

                <!-- Type & Style Card -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 p-5 hover:shadow-xl transition-shadow">
                    <label class="block text-xs font-bold text-gray-700 mb-4 flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-purple-500 to-indigo-600 flex items-center justify-center">
                            <Palette class="w-3.5 h-3.5 text-white" />
                        </div>
                        Tipe & Tampilan
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">Tipe Pengumuman *</label>
                            <PremiumDropdown v-model="form.type" :options="typeOptions" placeholder="Pilih Tipe" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">Jenis Notifikasi</label>
                            <PremiumDropdown v-model="form.notification_type" :options="notificationOptions" placeholder="Pilih Jenis" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">Warna Background</label>
                            <div class="flex items-center gap-3">
                                <input v-model="form.bg_color" type="color" class="w-12 h-12 rounded-xl border-2 border-gray-200 cursor-pointer p-1 hover:border-amber-500 transition-colors">
                                <input v-model="form.bg_color" type="text" class="flex-1 px-3 py-2.5 rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 text-xs font-mono bg-gray-50/50 uppercase">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">Warna Teks</label>
                            <div class="flex items-center gap-3">
                                <input v-model="form.text_color" type="color" class="w-12 h-12 rounded-xl border-2 border-gray-200 cursor-pointer p-1 hover:border-amber-500 transition-colors">
                                <input v-model="form.text_color" type="text" class="flex-1 px-3 py-2.5 rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 text-xs font-mono bg-gray-50/50 uppercase">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preview Card -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 p-5 hover:shadow-xl transition-shadow">
                    <label class="block text-xs font-bold text-gray-700 mb-4 flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-600 flex items-center justify-center">
                            <Eye class="w-3.5 h-3.5 text-white" />
                        </div>
                        Preview
                    </label>
                    <div :style="{ backgroundColor: form.bg_color, color: form.text_color }" class="rounded-xl p-4 shadow-lg">
                        <div class="flex items-center gap-3">
                            <Bell class="w-5 h-5" />
                            <div>
                                <p class="font-bold text-sm">{{ form.title || 'Judul Pengumuman' }}</p>
                                <p class="text-xs opacity-90">{{ form.message || 'Pesan pengumuman akan muncul di sini...' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Link & Schedule Card -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 p-5 hover:shadow-xl transition-shadow">
                    <label class="block text-xs font-bold text-gray-700 mb-4 flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center">
                            <LinkIcon class="w-3.5 h-3.5 text-white" />
                        </div>
                        Link & Jadwal
                    </label>
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">URL Link</label>
                                <input v-model="form.link_url" type="url" placeholder="https://..."
                                    class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 focus:bg-white transition-all text-sm font-medium bg-gray-50/50" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">Teks Link</label>
                                <input v-model="form.link_text" type="text" placeholder="Selengkapnya"
                                    class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 focus:bg-white transition-all text-sm font-medium bg-gray-50/50" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5 flex items-center gap-1">
                                    <Calendar class="w-3 h-3" /> Tanggal Mulai
                                </label>
                                <input v-model="form.start_date" type="date"
                                    class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 focus:bg-white transition-all text-sm font-medium bg-gray-50/50" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5 flex items-center gap-1">
                                    <Calendar class="w-3 h-3" /> Tanggal Selesai
                                </label>
                                <input v-model="form.end_date" type="date"
                                    class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 focus:bg-white transition-all text-sm font-medium bg-gray-50/50" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Settings Card -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 p-5 hover:shadow-xl transition-shadow">
                    <label class="block text-xs font-bold text-gray-700 mb-4 flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-gray-500 to-slate-600 flex items-center justify-center">
                            <Settings class="w-3.5 h-3.5 text-white" />
                        </div>
                        Pengaturan
                    </label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <label class="flex items-center gap-3 p-4 bg-gray-50 rounded-xl cursor-pointer flex-1 hover:bg-gray-100 transition-colors group">
                            <input v-model="form.is_dismissible" type="checkbox" class="w-5 h-5 rounded text-amber-500 focus:ring-amber-500 cursor-pointer">
                            <div>
                                <span class="font-semibold text-gray-700 text-xs group-hover:text-gray-900">Dapat ditutup</span>
                                <p class="text-[10px] text-gray-500">Pengguna dapat menutup pengumuman</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 p-4 rounded-xl cursor-pointer flex-1 transition-colors group"
                            :class="form.is_active ? 'bg-emerald-50 hover:bg-emerald-100' : 'bg-gray-50 hover:bg-gray-100'">
                            <input v-model="form.is_active" type="checkbox" class="w-5 h-5 rounded text-emerald-500 focus:ring-emerald-500 cursor-pointer">
                            <div>
                                <span class="font-semibold text-xs flex items-center gap-1" :class="form.is_active ? 'text-emerald-700' : 'text-gray-700'">
                                    <ToggleRight class="w-4 h-4" /> Aktifkan Sekarang
                                </span>
                                <p class="text-[10px]" :class="form.is_active ? 'text-emerald-600' : 'text-gray-500'">Pengumuman langsung tayang</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="form-card flex flex-col sm:flex-row gap-3 justify-end">
                    <RouterLink to="/admin/announcements" class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all">
                        Batal
                    </RouterLink>
                    <button type="submit" :disabled="processing"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 text-white text-xs font-bold hover:shadow-xl hover:-translate-y-0.5 transition-all disabled:opacity-50 shadow-lg">
                        <Loader2 v-if="processing" class="w-4 h-4 animate-spin" /><Save v-else class="w-4 h-4" />
                        <span>{{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                        <Sparkles class="w-3.5 h-3.5 text-amber-200" />
                    </button>
                </div>
            </form>
        </template>
    </div>
</template>
