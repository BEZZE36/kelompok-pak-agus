<script setup>
import { ref, computed, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { Mail, Send, CheckCircle, Loader2, Bell, LogIn, Lock, X, ShieldOff, RefreshCw } from '@/components/Icons';

const props = defineProps({ user: Object, newsletterSubscription: Object });
const isLoggedIn = computed(() => !!props.user);

const localSubscriptionState = ref({
    is_active: props.newsletterSubscription?.is_active ?? false,
    disabled_by_admin: props.newsletterSubscription?.disabled_by_admin ?? false,
    email: props.newsletterSubscription?.email ?? '',
});
watch(() => props.newsletterSubscription, (newVal) => {
    if (newVal) {
        localSubscriptionState.value = {
            is_active: newVal.is_active ?? false,
            disabled_by_admin: newVal.disabled_by_admin ?? false,
            email: newVal.email ?? '',
        };
    }
}, { deep: true });

const isSubscribed = computed(() => localSubscriptionState.value.is_active);
const isDisabledByAdmin = computed(() => localSubscriptionState.value.disabled_by_admin);
const hasSubscription = computed(() => !!props.newsletterSubscription || localSubscriptionState.value.email);

const form = ref({ email: '', processing: false, errors: {} });
const isSuccess = ref(false);
const showUnsubscribeModal = ref(false);
const isProcessing = ref(false);

const submit = async () => {
    form.value.processing = true; form.value.errors = {}; isProcessing.value = true;
    try {
        const response = await fetch('/newsletter/subscribe', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
            body: JSON.stringify({ email: form.value.email })
        });
        if (response.ok) {
            isSuccess.value = true;
            localSubscriptionState.value.is_active = true;
            localSubscriptionState.value.disabled_by_admin = false;
            localSubscriptionState.value.email = form.value.email;
            form.value.email = '';
            setTimeout(() => { isSuccess.value = false; }, 5000);
        } else {
            const data = await response.json();
            form.value.errors = data.errors || {};
        }
    } catch (e) { console.error('Subscribe error:', e); }
    finally { form.value.processing = false; isProcessing.value = false; }
};
const openUnsubscribeModal = () => { showUnsubscribeModal.value = true; };
const closeUnsubscribeModal = () => { showUnsubscribeModal.value = false; };
const confirmUnsubscribe = async () => {
    localSubscriptionState.value.is_active = false;
    try {
        const response = await fetch('/newsletter/unsubscribe', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' }
        });
        if (!response.ok) localSubscriptionState.value.is_active = true;
    } catch (e) { localSubscriptionState.value.is_active = true; }
    closeUnsubscribeModal();
};
const resubscribe = async () => {
    localSubscriptionState.value.is_active = true;
    localSubscriptionState.value.disabled_by_admin = false;
    try {
        const response = await fetch('/newsletter/resubscribe', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' }
        });
        if (!response.ok) localSubscriptionState.value.is_active = false;
    } catch (e) { localSubscriptionState.value.is_active = false; }
};
</script>

<template>
    <div class="footer-newsletter">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Text -->
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-emerald-500/10 border border-emerald-500/15 flex items-center justify-center flex-shrink-0">
                    <Bell class="w-5 h-5 text-emerald-400" />
                </div>
                <div>
                    <h3 class="text-white font-semibold text-[13px]">Dapatkan Update Terbaru</h3>
                    <p class="text-slate-400 text-[12px] mt-0.5 leading-relaxed">Berlangganan newsletter untuk info destinasi & promo terbaru</p>
                </div>
            </div>

            <!-- Subscribed -->
            <template v-if="isLoggedIn && isSubscribed">
                <div class="flex items-center gap-2.5 w-full lg:w-auto">
                    <div class="relative flex-1 lg:w-64">
                        <Lock class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-emerald-400/70" />
                        <input type="email" :value="localSubscriptionState.email" disabled
                            class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-[13px] font-medium cursor-not-allowed" />
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl font-semibold text-xs bg-emerald-500 text-white shadow-lg shadow-emerald-500/20 flex items-center gap-1.5">
                        <CheckCircle class="w-4 h-4" />
                        Aktif
                    </div>
                    <button @click="openUnsubscribeModal" class="h-10 w-10 rounded-xl bg-white/5 border border-white/10 text-slate-400 hover:text-red-400 hover:bg-red-500/10 hover:border-red-500/20 flex items-center justify-center transition-colors" aria-label="Berhenti berlangganan">
                        <X class="w-4 h-4" />
                    </button>
                </div>
            </template>

            <!-- Inactive -->
            <template v-else-if="isLoggedIn && hasSubscription && !isSubscribed">
                <div class="flex items-center gap-2.5 w-full lg:w-auto">
                    <div v-if="isDisabledByAdmin" class="px-4 py-2.5 rounded-xl font-semibold text-xs bg-red-500/10 text-red-300 border border-red-500/20 flex items-center gap-1.5">
                        <ShieldOff class="w-4 h-4" />
                        Dinonaktifkan Admin
                    </div>
                    <div v-else class="flex items-center gap-2">
                        <span class="text-slate-400 text-xs px-2">Tidak aktif</span>
                        <button @click="resubscribe" class="px-4 py-2.5 rounded-xl font-semibold text-xs bg-white text-slate-900 hover:bg-emerald-500 hover:text-white transition-colors flex items-center gap-1.5">
                            <RefreshCw class="w-3.5 h-3.5" />
                            Aktifkan Kembali
                        </button>
                    </div>
                </div>
            </template>

            <!-- Form -->
            <template v-else-if="isLoggedIn">
                <form @submit.prevent="submit" class="flex flex-col sm:flex-row gap-2.5 w-full lg:w-auto">
                    <div class="relative flex-1 lg:w-72">
                        <Mail class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" />
                        <input type="email" v-model="form.email" :disabled="form.processing || isSuccess || isProcessing" placeholder="Masukkan email Anda"
                            aria-label="Alamat email untuk newsletter"
                            class="w-full pl-10 pr-3 py-2.5 rounded-xl bg-white/[0.06] border border-white/10 text-white placeholder-slate-500 focus:border-emerald-500/50 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white/[0.08] transition-all text-[13px] disabled:opacity-50 outline-none"
                            required />
                    </div>
                    <button type="submit" :disabled="form.processing || isSuccess || !form.email || isProcessing"
                        class="px-5 py-2.5 rounded-xl font-semibold text-[13px] transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-1.5 whitespace-nowrap"
                        :class="isSuccess ? 'bg-emerald-500 text-white' : 'bg-white text-slate-900 hover:bg-emerald-500 hover:text-white shadow-lg'">
                        <CheckCircle v-if="isSuccess" class="w-4 h-4" />
                        <Loader2 v-else-if="form.processing || isProcessing" class="w-4 h-4 animate-spin" />
                        <Send v-else class="w-4 h-4" />
                        <span>{{ isSuccess ? 'Berhasil!' : 'Langganan' }}</span>
                    </button>
                </form>
            </template>

            <!-- Login prompt -->
            <template v-else>
                <div class="flex items-center gap-4 w-full lg:w-auto bg-white/[0.06] backdrop-blur rounded-2xl px-4 py-3 border border-white/10">
                    <div class="flex-1 min-w-0">
                        <p class="text-white text-[13px] font-semibold">Ingin dapat update?</p>
                        <p class="text-slate-400 text-xs">Login untuk berlangganan newsletter</p>
                    </div>
                    <RouterLink to="/login" class="px-4 py-2.5 rounded-xl font-semibold text-xs bg-white text-slate-900 hover:bg-emerald-500 hover:text-white shadow-md transition-colors flex items-center gap-1.5 flex-shrink-0">
                        <LogIn class="w-3.5 h-3.5" />
                        Login
                    </RouterLink>
                </div>
            </template>
        </div>

        <p v-if="form.errors.email" class="mt-2 text-red-400 text-xs">{{ form.errors.email }}</p>

        <!-- Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showUnsubscribeModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
                    <div @click="closeUnsubscribeModal" class="absolute inset-0 bg-slate-950/70 backdrop-blur-sm"></div>
                    <div class="relative bg-white rounded-[20px] shadow-2xl max-w-sm w-full p-6" role="dialog" aria-labelledby="unsubscribe-title">
                        <div class="flex justify-center mb-4">
                            <div class="w-14 h-14 rounded-2xl bg-status-danger/10 flex items-center justify-center">
                                <Mail class="w-7 h-7 text-status-danger" />
                            </div>
                        </div>
                        <h3 id="unsubscribe-title" class="text-[16px] font-bold text-slate-900 text-center mb-1.5">Berhenti Berlangganan?</h3>
                        <p class="text-[13px] leading-relaxed text-slate-500 text-center mb-5">Anda tidak akan menerima update terbaru & promo dari kami.</p>
                        <div class="flex gap-2.5">
                            <button @click="closeUnsubscribeModal" class="flex-1 px-4 py-2.5 bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-200 transition-colors">Batal</button>
                            <button @click="confirmUnsubscribe" class="flex-1 px-4 py-2.5 bg-status-danger text-white text-sm font-semibold rounded-xl hover:bg-[#a52b24] transition-colors">Ya, Berhenti</button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.modal-enter-active { transition: all 0.3s ease-out; }
.modal-leave-active { transition: all 0.2s ease-in; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-from .relative, .modal-leave-to .relative { transform: scale(0.96) translateY(8px); }
</style>
