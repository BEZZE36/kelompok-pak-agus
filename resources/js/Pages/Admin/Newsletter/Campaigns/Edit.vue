<script setup>
/**
 * Admin Newsletter Campaigns Edit - SPA Compatible
 */
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import TinyMceEditor from '@/components/Admin/TinyMceEditor.vue';
import { gsap } from 'gsap';
import { 
    Send, Save, Eye, ArrowLeft, Mail, Users, AlertCircle, CheckCircle, 
    Loader2, Sparkles, Zap, TestTube
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

const loading = ref(true);
const campaign = ref({});
const activeSubscribers = ref(0);

const showSuccess = ref(false);
const showError = ref(false);
const errorMessage = ref('');
let ctx;

// Fetch data from API
const fetchData = async () => {
    loading.value = true;
    try {
        const campaignId = route.params.id;
        const response = await fetch(`/admin/newsletter/campaigns/api/${campaignId}/edit`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        campaign.value = data.campaign || data;
        activeSubscribers.value = data.activeSubscribers || 0;
        form.value.subject = campaign.value.subject || '';
        form.value.content = campaign.value.content || '';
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
            { opacity: 0, y: 20 }, 
            { opacity: 1, y: 0, duration: 0.5, stagger: 0.1, delay: 0.2, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

const form = ref({ subject: '', content: '' });
const processing = ref(false);
const errors = ref({});

const testEmailForm = ref({ email: '' });
const testEmailProcessing = ref(false);
const testEmailErrors = ref({});

const showTestEmailModal = ref(false);
const isSending = ref(false);

const submit = async () => {
    processing.value = true;
    errors.value = {};
    try {
        const res = await fetch(`/admin/newsletter/campaigns/${route.params.id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(form.value)
        });
        if (res.ok) {
            showSuccess.value = true;
            setTimeout(() => showSuccess.value = false, 3000);
        } else {
            const data = await res.json();
            errors.value = data.errors || {};
        }
    } catch (e) {}
    processing.value = false;
};

const sendTestEmail = async () => {
    testEmailProcessing.value = true;
    testEmailErrors.value = {};
    try {
        const res = await fetch(`/admin/newsletter/campaigns/${route.params.id}/test-email`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(testEmailForm.value)
        });
        if (res.ok) {
            showTestEmailModal.value = false;
            testEmailForm.value.email = '';
            showSuccess.value = true;
            setTimeout(() => showSuccess.value = false, 3000);
        } else {
            const data = await res.json();
            testEmailErrors.value = data.errors || {};
        }
    } catch (e) {}
    testEmailProcessing.value = false;
};

const sendCampaign = async () => {
    if (!confirm(`Kirim campaign ke ${activeSubscribers.value} subscriber?`)) return;
    isSending.value = true;
    try {
        const res = await fetch(`/admin/newsletter/campaigns/${route.params.id}/send`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        if (res.ok) {
            router.push('/admin/newsletter/campaigns');
        } else {
            showError.value = true;
            errorMessage.value = 'Gagal mengirim campaign';
            setTimeout(() => showError.value = false, 3000);
        }
    } catch (e) {}
    isSending.value = false;
};
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-purple-500 mb-4" />
            <p class="text-gray-500">Memuat data campaign...</p>
        </div>

        <template v-else>
            <!-- Premium Header -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 p-6 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                </div>
                
                <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <RouterLink to="/admin/newsletter/campaigns" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 hover:bg-white/30 transition-all">
                            <ArrowLeft class="h-5 w-5 text-white" />
                        </RouterLink>
                        <div class="relative">
                            <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                                <Send class="h-6 w-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Edit Campaign</h1>
                                <Sparkles class="w-4 h-4 text-amber-400" />
                            </div>
                            <p class="text-purple-100/80 text-xs line-clamp-1">{{ campaign.subject }}</p>
                        </div>
                    </div>
                    
                    <a :href="`/admin/newsletter/campaigns/${campaign.id}/preview`" target="_blank"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/20 text-white text-xs font-semibold hover:bg-white/30 transition-all backdrop-blur-sm">
                        <Eye class="w-4 h-4" />Preview
                    </a>
                </div>
            </div>

            <!-- Flash Messages -->
            <Transition name="slide">
                <div v-if="showSuccess" class="flex items-center gap-3 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/60 px-5 py-3.5 shadow-lg">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 to-teal-500 shadow-lg"><CheckCircle class="h-4 w-4 text-white" /></div>
                    <p class="text-xs font-semibold text-emerald-800">Berhasil disimpan!</p>
                </div>
            </Transition>
            <Transition name="slide">
                <div v-if="showError" class="flex items-center gap-3 rounded-xl bg-gradient-to-r from-red-50 to-rose-50 border border-red-200/60 px-5 py-3.5 shadow-lg">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-red-400 to-rose-500 shadow-lg"><AlertCircle class="h-4 w-4 text-white" /></div>
                    <p class="text-xs font-semibold text-red-800">{{ errorMessage }}</p>
                </div>
            </Transition>

            <!-- Info Card -->
            <div class="form-card rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200/60 p-5 shadow-lg">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30">
                            <Users class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="font-bold text-blue-800 text-sm">{{ activeSubscribers }} Subscriber Aktif</p>
                            <p class="text-xs text-blue-600">Newsletter akan dikirim ke semua subscriber aktif</p>
                        </div>
                    </div>
                    <button @click="showTestEmailModal = true" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-100 text-blue-700 text-xs font-semibold hover:bg-blue-200 transition-all">
                        <TestTube class="w-4 h-4" />Kirim Test
                    </button>
                </div>
            </div>

            <!-- Form -->
            <form @submit.prevent="submit" class="space-y-4">
                <!-- Subject -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 p-5 hover:shadow-xl transition-shadow">
                    <label class="block text-xs font-bold text-gray-700 mb-3 flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-purple-500 to-indigo-600 flex items-center justify-center"><Mail class="w-3.5 h-3.5 text-white" /></div>
                        Subjek Email
                    </label>
                    <input type="text" v-model="form.subject" placeholder="Masukkan subjek email..." required
                        class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 focus:bg-white transition-all text-sm font-medium bg-gray-50/50"
                        :class="{ 'border-red-400': errors.subject }" />
                    <p v-if="errors.subject" class="mt-2 text-xs text-red-600 flex items-center gap-1"><AlertCircle class="w-3.5 h-3.5" />{{ errors.subject }}</p>
                </div>

                <!-- Content -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 p-5 hover:shadow-xl transition-shadow">
                    <label class="block text-xs font-bold text-gray-700 mb-3 flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center"><Zap class="w-3.5 h-3.5 text-white" /></div>
                        Konten Newsletter
                    </label>
                    <TinyMceEditor v-model="form.content" :height="400" placeholder="Tulis konten newsletter Anda di sini..." />
                    <p v-if="errors.content" class="mt-2 text-xs text-red-600 flex items-center gap-1"><AlertCircle class="w-3.5 h-3.5" />{{ errors.content }}</p>
                </div>

                <!-- Actions -->
                <div class="form-card flex flex-col sm:flex-row gap-3 justify-end">
                    <RouterLink to="/admin/newsletter/campaigns" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all">Kembali</RouterLink>
                    <button type="submit" :disabled="processing"
                        class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-gradient-to-r from-purple-500 to-indigo-600 text-white text-xs font-bold hover:shadow-xl hover:-translate-y-0.5 transition-all disabled:opacity-50 shadow-lg">
                        <Loader2 v-if="processing" class="w-4 h-4 animate-spin" /><Save v-else class="w-4 h-4" />
                        <span>{{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                    </button>
                </div>
            </form>
        </template>

        <!-- Test Email Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showTestEmailModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="showTestEmailModal = false"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
                        <div class="flex items-center gap-4 mb-5">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-purple-100 to-indigo-100"><TestTube class="w-6 h-6 text-purple-600" /></div>
                            <div><h3 class="text-lg font-bold text-gray-900">Kirim Email Test</h3><p class="text-xs text-gray-500">Preview newsletter ke email Anda</p></div>
                        </div>
                        
                        <form @submit.prevent="sendTestEmail">
                            <input type="email" v-model="testEmailForm.email" placeholder="Masukkan email..." required
                                class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 transition-all text-sm mb-4" />
                            <p v-if="testEmailErrors.email" class="text-red-600 text-xs mb-4 flex items-center gap-1"><AlertCircle class="w-3.5 h-3.5" />{{ testEmailErrors.email }}</p>
                            
                            <div class="flex gap-3 justify-end">
                                <button type="button" @click="showTestEmailModal = false" class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all">Batal</button>
                                <button type="submit" :disabled="testEmailProcessing"
                                    class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-purple-500 to-indigo-600 text-white text-xs font-semibold hover:shadow-lg transition-all disabled:opacity-50 flex items-center gap-2">
                                    <Loader2 v-if="testEmailProcessing" class="w-4 h-4 animate-spin" /><Send v-else class="w-4 h-4" />Kirim Test
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.slide-enter-active, .slide-leave-active { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
.slide-enter-from, .slide-leave-to { opacity: 0; transform: translateY(-16px); }
.modal-enter-active, .modal-leave-active { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
.modal-enter-from, .modal-leave-to { opacity: 0; }
</style>
