<script setup>
/**
 * Admin Users Edit - SPA Compatible
 */
import { ref, watch, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import ReadOnlyBanner from '@/components/Admin/ReadOnlyBanner.vue';
import { useReadOnly } from '@/composables/useReadOnly';
import { gsap } from 'gsap';
import { 
    Users, ArrowLeft, Save, User, Mail, Phone, Lock, Shield, ShieldOff,
    Eye, EyeOff, AtSign, MapPin, CheckCircle, AlertCircle, Sparkles, Globe,
    Settings, Key, Info, Loader2
} from '@/components/Icons';
import { useAuthStore } from '@/stores/auth';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();

// Read-only mode check
const { isReadOnly, canWrite, readOnlyMessage } = useReadOnly();

const pageRef = ref(null);
const showPassword = ref(false);
const showConfirmPassword = ref(false);
const loading = ref(true);

// User data from API
const user = ref({});

const isGoogleUser = computed(() => !!user.value.google_id);

// Phone formatting
const formatPhoneNumber = (phone) => {
    if (!phone) return '';
    let digits = phone.replace(/\D/g, '');
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    if (!digits.startsWith('62')) digits = '62' + digits;
    const countryCode = '+62';
    const rest = digits.slice(2);
    if (rest.length === 0) return countryCode;
    let formatted = countryCode;
    if (rest.length > 0) formatted += ' ' + rest.slice(0, 3);
    if (rest.length > 3) formatted += ' ' + rest.slice(3, 7);
    if (rest.length > 7) formatted += ' ' + rest.slice(7, 11);
    return formatted;
};

const parsePhoneToDigits = (formatted) => formatted.replace(/\D/g, '');
const phoneDisplay = ref('');

const form = ref({
    name: '', username: '', email: '', phone: '', 
    password: '', password_confirmation: '', status: 'active'
});

const errors = ref({});
const processing = ref(false);

// Fetch user data
const fetchUser = async () => {
    loading.value = true;
    try {
        const userId = route.params.id;
        const response = await fetch(`/admin/users/api/${userId}/edit`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        user.value = data.user || data;
        // Initialize form with user data
        form.value = {
            name: user.value.name || '',
            username: user.value.username || '',
            email: user.value.email || '',
            phone: user.value.phone || '',
            password: '',
            password_confirmation: '',
            status: user.value.status || 'active'
        };
        phoneDisplay.value = formatPhoneNumber(user.value.phone || '');
    } catch (err) {
        console.error(err);
    } finally {
        loading.value = false;
    }
};

watch(phoneDisplay, (newVal) => { form.value.phone = parsePhoneToDigits(newVal); });
const handlePhoneInput = (e) => { phoneDisplay.value = formatPhoneNumber(e.target.value); };

const submit = async () => {
    if (isReadOnly.value) {
        alert('Mode Baca Saja - Tidak dapat melakukan perubahan.');
        return;
    }
    if (processing.value) return;
    processing.value = true;
    errors.value = {};
    try {
        const res = await fetch(`/admin/users/${user.value.id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(form.value)
        });
        const data = await res.json();
        if (!res.ok) {
            errors.value = data.errors || {};
        } else {
            router.push('/admin/users');
        }
    } catch (e) {}
    processing.value = false;
};

const getInitials = (name) => {
    if (!name) return 'U';
    const parts = name.split(' ');
    return parts.length >= 2 ? parts[0].charAt(0) + parts[1].charAt(0) : name.charAt(0);
};

const isPasswordConfirmationMismatch = computed(() => {
    return form.value.password && form.value.password_confirmation && form.value.password !== form.value.password_confirmation;
});

const isPasswordStrong = computed(() => {
    const p = form.value.password;
    if (!p) return true;
    return p.length >= 8 && /[A-Z]/.test(p) && /[a-z]/.test(p) && /[0-9]/.test(p) && /[@#?!$%^&*_\-+=]/.test(p);
});

const isPasswordValid = computed(() => {
    if (!form.value.password) return true;
    return isPasswordStrong.value && form.value.password === form.value.password_confirmation;
});

const canSubmitForm = computed(() => {
    if (isReadOnly.value) return false;
    return form.value.name && form.value.username && form.value.email && isPasswordValid.value;
});

let ctx;
onMounted(async () => {
    if (!authStore.hasPermission('manage-users')) {
        router.replace('/admin/users');
        setTimeout(() => alert('Anda tidak memiliki izin untuk halaman ini'), 300);
        return;
    }
    await fetchUser();
    ctx = gsap.context(() => {
        gsap.fromTo('.form-card', 
            { opacity: 0, y: 20 }, 
            { opacity: 1, y: 0, duration: 0.4, stagger: 0.1, ease: 'power2.out' }
        );
    }, pageRef.value);
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });
</script>

<template>
    <div ref="pageRef" class="max-w-3xl mx-auto space-y-5">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-orange-500 mb-4" />
            <p class="text-gray-500">Memuat data user...</p>
        </div>

        <template v-else>
            <!-- Header -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-orange-600 via-amber-600 to-yellow-600 p-5 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                </div>
                
                <div class="relative flex items-start gap-3">
                    <RouterLink to="/admin/users" class="p-2.5 rounded-lg bg-white/20 backdrop-blur-sm hover:bg-white/30 transition-colors">
                        <ArrowLeft class="w-4 h-4 text-white" />
                    </RouterLink>
                    <div class="flex items-center gap-3 flex-1">
                        <div class="relative">
                            <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white text-lg font-bold shadow-lg overflow-hidden">
                                <img v-if="user.avatar_url && !user.avatar_url.includes('ui-avatars')" 
                                    :src="user.avatar_url" :alt="user.name" class="w-full h-full object-cover">
                                <span v-else>{{ getInitials(user.name) }}</span>
                            </div>
                            <div v-if="isGoogleUser" class="absolute -bottom-1 -right-1 w-5 h-5 rounded bg-white shadow flex items-center justify-center">
                                <svg class="w-3 h-3" viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-0.5">
                                <h1 class="text-lg font-bold text-white">Edit User</h1>
                                <span :class="['px-2 py-0.5 rounded-full text-[9px] font-bold', user.status === 'active' ? 'bg-emerald-500/20 text-white' : 'bg-red-500/20 text-white']">
                                    {{ user.status === 'active' ? '✓ Aktif' : '✕ Diblokir' }}
                                </span>
                            </div>
                            <p class="text-orange-100/80 text-[11px]">@{{ user.username }} · {{ user.email }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Read Only Banner -->
            <ReadOnlyBanner />

            <form @submit.prevent="submit" :class="{ 'opacity-70 pointer-events-none': isReadOnly }" class="space-y-4">
                <!-- User Info Card -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                    <div class="px-5 py-3.5 bg-gradient-to-r from-orange-50 via-amber-50 to-orange-50 border-b border-orange-100/50">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-orange-500 to-amber-600 flex items-center justify-center shadow-lg shadow-orange-500/25">
                                <User class="w-4 h-4 text-white" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">Informasi Akun</h3>
                                <p class="text-[10px] text-gray-500">Detail profil pengguna</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-5 space-y-4">
                        <div>
                            <label class="block text-[10px] font-bold text-gray-600 mb-1.5 flex items-center gap-1">
                                <User class="w-3 h-3" /> Nama Lengkap <span class="text-red-500">*</span>
                            </label>
                            <input v-model="form.name" type="text" required 
                                class="w-full px-3.5 py-2.5 text-xs rounded-xl border-2 border-gray-200 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 transition-all bg-gray-50/50"
                                :class="{ 'border-red-400': errors.name }">
                            <p v-if="errors.name" class="text-red-500 text-[10px] mt-1 flex items-center gap-1">
                                <AlertCircle class="w-3 h-3" /> {{ errors.name }}
                            </p>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-600 mb-1.5 flex items-center gap-1">
                                    <AtSign class="w-3 h-3" /> Username <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs">@</span>
                                    <input v-model="form.username" type="text" required 
                                        class="w-full pl-7 pr-3.5 py-2.5 text-xs rounded-xl border-2 border-gray-200 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 transition-all bg-gray-50/50"
                                        :class="{ 'border-red-400': errors.username }">
                                </div>
                                <p v-if="errors.username" class="text-red-500 text-[10px] mt-1 flex items-center gap-1">
                                    <AlertCircle class="w-3 h-3" /> {{ errors.username }}
                                </p>
                            </div>
                            
                            <div>
                                <label class="block text-[10px] font-bold text-gray-600 mb-1.5 flex items-center gap-1">
                                    <Mail class="w-3 h-3" /> Email <span class="text-red-500">*</span>
                                    <span v-if="isGoogleUser" class="ml-1 text-[9px] font-medium text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">🔒 Google</span>
                                </label>
                                <input v-model="form.email" type="email" required 
                                    :readonly="isGoogleUser"
                                    :class="[
                                        'w-full px-3.5 py-2.5 text-xs rounded-xl border-2 transition-all',
                                        isGoogleUser ? 'border-gray-200 bg-gray-100 text-gray-500 cursor-not-allowed' : 'border-gray-200 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 bg-gray-50/50',
                                        errors.email ? 'border-red-400' : ''
                                    ]">
                                <p v-if="errors.email" class="text-red-500 text-[10px] mt-1 flex items-center gap-1">
                                    <AlertCircle class="w-3 h-3" /> {{ errors.email }}
                                </p>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-[10px] font-bold text-gray-600 mb-1.5 flex items-center gap-1">
                                <Phone class="w-3 h-3" /> Telepon
                            </label>
                            <input v-model="phoneDisplay" @input="handlePhoneInput" type="text" placeholder="+62 877 5169 0646"
                                class="w-full px-3.5 py-2.5 text-xs rounded-xl border-2 border-gray-200 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 transition-all bg-gray-50/50"
                                :class="{ 'border-red-400': errors.phone }">
                            <p v-if="errors.phone" class="text-red-500 text-[10px] mt-1 flex items-center gap-1">
                                <AlertCircle class="w-3 h-3" /> {{ errors.phone }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Password Card -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                    <div class="px-5 py-3.5 bg-gradient-to-r from-amber-50 via-yellow-50 to-amber-50 border-b border-amber-100/50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-lg shadow-amber-500/25">
                                    <Lock class="w-4 h-4 text-white" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900">Ubah Password</h3>
                                    <p class="text-[10px] text-gray-500">Kosongkan jika tidak ingin mengubah</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-600 mb-1.5">Password Baru</label>
                                <div class="relative">
                                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password"
                                        class="w-full px-3.5 py-2.5 pr-10 text-xs rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 transition-all bg-gray-50/50"
                                        :class="{ 'border-red-400': errors.password }">
                                    <button type="button" @click="showPassword = !showPassword" 
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                        <component :is="showPassword ? EyeOff : Eye" class="w-4 h-4" />
                                    </button>
                                </div>
                                <p v-if="errors.password" class="text-red-500 text-[10px] mt-1 flex items-center gap-1">
                                    <AlertCircle class="w-3 h-3" /> {{ errors.password }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-600 mb-1.5">Konfirmasi Password</label>
                                <div class="relative">
                                    <input v-model="form.password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" 
                                        class="w-full px-3.5 py-2.5 pr-10 text-xs rounded-xl border-2 border-gray-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 transition-all bg-gray-50/50"
                                        :class="{ 'border-red-400': isPasswordConfirmationMismatch }">
                                    <button type="button" @click="showConfirmPassword = !showConfirmPassword" 
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                        <component :is="showConfirmPassword ? EyeOff : Eye" class="w-4 h-4" />
                                    </button>
                                </div>
                                <p v-if="isPasswordConfirmationMismatch" class="text-red-500 text-[10px] mt-1 flex items-center gap-1">
                                    <AlertCircle class="w-3 h-3" /> Konfirmasi password tidak cocok
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status Card -->
                <div class="form-card rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
                    <div class="px-5 py-3.5 bg-gradient-to-r from-gray-50 via-white to-gray-50 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-gray-600 to-gray-700 flex items-center justify-center shadow-lg">
                                <Shield class="w-4 h-4 text-white" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">Status Akun</h3>
                                <p class="text-[10px] text-gray-500">Atur status akses pengguna</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-2 gap-3">
                            <label :class="['relative p-4 rounded-xl border-2 cursor-pointer transition-all flex items-center gap-3', form.status === 'active' ? 'border-emerald-500 bg-emerald-50/50 shadow-lg shadow-emerald-500/10' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50']">
                                <input type="radio" v-model="form.status" value="active" class="sr-only">
                                <div :class="['w-10 h-10 rounded-lg flex items-center justify-center transition-all', form.status === 'active' ? 'bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg' : 'bg-gray-200']">
                                    <CheckCircle :class="['w-5 h-5', form.status === 'active' ? 'text-white' : 'text-gray-400']" />
                                </div>
                                <div>
                                    <p :class="['text-xs font-bold', form.status === 'active' ? 'text-emerald-700' : 'text-gray-700']">Aktif</p>
                                    <p class="text-[9px] text-gray-500">User dapat login</p>
                                </div>
                            </label>
                            <label :class="['relative p-4 rounded-xl border-2 cursor-pointer transition-all flex items-center gap-3', form.status === 'blocked' ? 'border-red-500 bg-red-50/50 shadow-lg shadow-red-500/10' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50']">
                                <input type="radio" v-model="form.status" value="blocked" class="sr-only">
                                <div :class="['w-10 h-10 rounded-lg flex items-center justify-center transition-all', form.status === 'blocked' ? 'bg-gradient-to-br from-red-500 to-rose-600 shadow-lg' : 'bg-gray-200']">
                                    <ShieldOff :class="['w-5 h-5', form.status === 'blocked' ? 'text-white' : 'text-gray-400']" />
                                </div>
                                <div>
                                    <p :class="['text-xs font-bold', form.status === 'blocked' ? 'text-red-700' : 'text-gray-700']">Diblokir</p>
                                    <p class="text-[9px] text-gray-500">User tidak dapat login</p>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex gap-3">
                    <button type="submit" :disabled="processing || !canSubmitForm"
                        class="flex-1 py-3 bg-gradient-to-r from-orange-500 to-amber-600 text-white font-bold text-xs rounded-xl shadow-lg shadow-orange-500/25 hover:shadow-xl hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0">
                        <Loader2 v-if="processing" class="w-4 h-4 animate-spin" />
                        <Save v-else class="w-4 h-4" />
                        {{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                    <RouterLink to="/admin/users" class="px-6 py-3 bg-gray-100 text-gray-700 font-bold text-xs rounded-xl hover:bg-gray-200 transition-colors">
                        Batal
                    </RouterLink>
                </div>
            </form>
        </template>
    </div>
</template>
