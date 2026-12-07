<script setup>
/**
 * Admin Testimonial Edit - SPA Compatible
 */
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import { gsap } from 'gsap';
import { 
    ArrowLeft, Save, Quote, Star, MapPin, Power, Eye, 
    User, MessageSquare, Sparkles, Loader2, Edit
} from '@/components/Icons';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const feedback = ref({});
const destinations = ref([]);

// Reactive form
const form = ref({
    display_name: '',
    destination_id: '',
    message: '',
    rating: 5,
    status: 'unread',
    is_published: false,
    processing: false,
    errors: {}
});

const hoverRating = ref(0);
let ctx;

// Computed options
const destinationOptions = computed(() =>
    destinations.value.map(d => ({ value: d.id, label: d.name }))
);
const statusOptions = computed(() => [
    { value: 'unread', label: 'Belum Dibaca' },
    { value: 'read', label: 'Sudah Dibaca' },
    { value: 'replied', label: 'Sudah Dibalas' },
    { value: 'archived', label: 'Diarsipkan' }
]);

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    try {
        const feedbackId = route.params.id;
        const response = await fetch(`/admin/testimonial/api/${feedbackId}/edit`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        feedback.value = data.feedback || data.testimonial || data;
        destinations.value = data.destinations || [];
        
        // Initialize form with fetched data
        form.value.display_name = feedback.value.display_name || '';
        form.value.destination_id = feedback.value.destination_id || '';
        form.value.message = feedback.value.message || '';
        form.value.rating = feedback.value.rating || 5;
        form.value.status = feedback.value.status || 'unread';
        form.value.is_published = feedback.value.is_published ?? false;
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.form-card', 
            { opacity: 0, y: 20, scale: 0.98 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.4)' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

const setRating = (value) => { form.value.rating = value; };

const submit = async () => {
    form.value.processing = true;
    form.value.errors = {};
    try {
        const response = await fetch(`/admin/testimonial/${route.params.id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                display_name: form.value.display_name,
                destination_id: form.value.destination_id,
                message: form.value.message,
                rating: form.value.rating,
                status: form.value.status,
                is_published: form.value.is_published
            })
        });
        if (response.ok) {
            router.push('/admin/testimonial');
        } else {
            const data = await response.json();
            form.value.errors = data.errors || {};
        }
    } catch (err) {
        console.error(err);
    } finally {
        form.value.processing = false;
    }
};

const getRatingEmoji = (rating) => {
    const emojis = ['😞', '😕', '😐', '🙂', '😍'];
    return emojis[rating - 1] || '😐';
};
</script>

<template>
    <div class="max-w-2xl mx-auto space-y-4">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-amber-500 mb-4" />
            <p class="text-gray-500">Memuat data testimonial...</p>
        </div>

        <template v-else>
            <!-- Premium Header -->
            <div class="form-card relative overflow-hidden rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 p-4 shadow-xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-10 -right-10 w-32 h-32 bg-white/10 rounded-full blur-2xl animate-pulse"></div>
                </div>
                
                <div class="header-content relative flex items-center gap-3">
                    <RouterLink to="/admin/testimonial" class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 backdrop-blur-sm text-white hover:bg-white/30 transition-all hover:scale-105">
                        <ArrowLeft class="w-4 h-4" />
                    </RouterLink>
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-sm shadow-lg">
                            <Edit class="h-5 w-5 text-white" />
                        </div>
                        <div>
                            <h1 class="text-lg font-bold text-white tracking-tight">Edit Testimonial</h1>
                            <p class="text-[10px] text-amber-100/80">{{ feedback.display_name }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-3">
                <!-- Info Card -->
                <div class="form-card bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="px-4 py-3 bg-gradient-to-r from-amber-50 to-orange-50 border-b border-gray-100">
                        <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <MessageSquare class="w-4 h-4 text-amber-500" />Informasi Testimonial
                        </h2>
                    </div>
                    <div class="p-4 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">
                                    <User class="w-3 h-3 inline mr-1" />Nama Pengirim <span class="text-red-500">*</span>
                                </label>
                                <input v-model="form.display_name" type="text" required placeholder="Nama pengunjung"
                                    class="w-full px-3 py-2 text-xs rounded-lg border-2 border-gray-200 bg-gray-50/50 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/10 focus:bg-white transition-all">
                                <p v-if="form.errors.display_name" class="text-[10px] text-red-500 mt-1">{{ form.errors.display_name }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">
                                    <MapPin class="w-3 h-3 inline mr-1" />Destinasi
                                </label>
                            <PremiumDropdown 
                                v-model="form.destination_id" 
                                :options="destinationOptions"
                                placeholder="Pilih Destinasi (Opsional)"
                                searchable
                            />
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Pesan Testimonial <span class="text-red-500">*</span></label>
                            <textarea v-model="form.message" rows="3" required placeholder="Tulis pesan testimonial..."
                                class="w-full px-3 py-2 text-xs rounded-lg border-2 border-gray-200 bg-gray-50/50 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/10 focus:bg-white transition-all resize-none"></textarea>
                        </div>
                        
                        <!-- Interactive Star Rating -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-2"><Star class="w-3 h-3 inline mr-1" />Rating <span class="text-red-500">*</span></label>
                            <div class="flex items-center gap-4">
                                <div class="flex gap-1">
                                    <button v-for="i in 5" :key="i" type="button" @click="setRating(i)" @mouseenter="hoverRating = i" @mouseleave="hoverRating = 0" class="group relative p-1 transition-all duration-200 hover:scale-125">
                                        <Star :class="['w-6 h-6 transition-all duration-200', i <= (hoverRating || form.rating) ? 'text-amber-400 fill-amber-400 drop-shadow-lg' : 'text-gray-300 group-hover:text-amber-200']" />
                                    </button>
                                </div>
                                <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-amber-50 to-yellow-50 rounded-lg border border-amber-100">
                                    <span class="text-lg">{{ getRatingEmoji(hoverRating || form.rating) }}</span>
                                    <span class="text-xs font-bold text-amber-700">{{ hoverRating || form.rating }}/5</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status Card -->
                <div class="form-card bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="px-4 py-3 bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-gray-100">
                        <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2"><Power class="w-4 h-4 text-blue-500" />Status & Publikasi</h2>
                    </div>
                    <div class="p-4 space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Status</label>
                        <PremiumDropdown
                            v-model="form.status"
                            :options="statusOptions"
                            placeholder="Pilih Status"
                        />
                        </div>
                        
                        <label :class="['flex items-center gap-3 p-3 rounded-xl border-2 cursor-pointer transition-all duration-300', form.is_published ? 'border-emerald-300 bg-gradient-to-r from-emerald-50 to-teal-50 shadow-lg shadow-emerald-100' : 'border-gray-200 bg-gray-50/50 hover:border-gray-300']">
                            <div :class="['relative w-10 h-5 rounded-full transition-all duration-300', form.is_published ? 'bg-gradient-to-r from-emerald-500 to-teal-500' : 'bg-gray-300']">
                                <div :class="['absolute top-0.5 w-4 h-4 bg-white rounded-full shadow-md transition-all duration-300', form.is_published ? 'left-5' : 'left-0.5']"></div>
                            </div>
                            <input type="checkbox" v-model="form.is_published" class="sr-only">
                            <Eye :class="['w-4 h-4 transition-colors', form.is_published ? 'text-emerald-500' : 'text-gray-400']" />
                            <div>
                                <span :class="['text-xs font-semibold', form.is_published ? 'text-emerald-700' : 'text-gray-600']">Tampilkan ke Publik</span>
                                <p class="text-[10px] text-gray-500">Testimonial akan ditampilkan di website</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="form-card flex items-center justify-between pt-2">
                    <RouterLink to="/admin/testimonial" class="px-4 py-2 text-xs font-medium text-gray-600 hover:text-gray-900 transition-colors">Batal</RouterLink>
                    <button type="submit" :disabled="form.processing"
                        class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-bold shadow-lg shadow-amber-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 disabled:opacity-50">
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" /><Save v-else class="w-4 h-4" />
                        <span>{{ form.processing ? 'Menyimpan...' : 'Perbarui Testimonial' }}</span>
                    </button>
                </div>
            </form>
        </template>
    </div>
</template>
