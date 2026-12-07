<script setup>
/**
 * ForgotPassword.vue - Complete Forgot Password Flow
 * Step 1: Search by email/username/phone
 * Step 2: Show masked account info, send OTP
 * Step 3: Verify OTP inline
 * Step 4: Reset Password form
 */
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import { gsap } from 'gsap';
import { 
    Search, Mail, User, Phone, ArrowLeft, Send, Shield, AlertCircle, 
    Lock, Eye, EyeOff, CheckCircle, Clock, RefreshCw 
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();

const containerRef = ref(null);
let ctx;

// Internal state for step navigation (1-4)
const step = ref(1);
const account = ref(null);
const email = ref('');

// Step 1: Search form
const searchForm = ref({
    search: '',
    processing: false,
    errors: {}
});

// Step 2: OTP sending
const sendingOtp = ref(false);
const otpError = ref('');

// Step 3: OTP verification
const otpInputs = ref(['', '', '', '', '', '']);
const isVerifying = ref(false);
const isResending = ref(false);
const otpErrorMessage = ref('');
const otpSuccessMessage = ref('');
const countdown = ref(60);
const resendCountdown = ref(0);
let countdownInterval;
let resendInterval;

// Step 4: Reset password
const showPassword = ref(false);
const showConfirmPassword = ref(false);
const resetForm = ref({
    password: '',
    password_confirmation: '',
    processing: false,
    errors: {}
});

// Computed
const otpComplete = computed(() => otpInputs.value.every(digit => digit !== ''));
const otpValue = computed(() => otpInputs.value.join(''));

const passwordStrength = computed(() => {
    const password = resetForm.value.password;
    if (!password) return { score: 0, label: '', color: '' };
    
    let score = 0;
    if (password.length >= 8) score++;
    if (password.length >= 12) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[^A-Za-z0-9]/.test(password)) score++;
    
    const levels = [
        { score: 0, label: '', color: '' },
        { score: 1, label: 'Lemah', color: 'bg-red-500' },
        { score: 2, label: 'Kurang', color: 'bg-orange-500' },
        { score: 3, label: 'Cukup', color: 'bg-yellow-500' },
        { score: 4, label: 'Kuat', color: 'bg-emerald-500' },
        { score: 5, label: 'Sangat Kuat', color: 'bg-emerald-400' },
    ];
    
    return levels[Math.min(score, 5)];
});

const passwordsMatch = computed(() => {
    if (!resetForm.value.password_confirmation) return null;
    return resetForm.value.password === resetForm.value.password_confirmation;
});

// Get CSRF token
const getCsrfToken = () => {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
};

// Step 1: Submit search
const submitSearch = async () => {
    searchForm.value.processing = true;
    searchForm.value.errors = {};
    
    try {
        const response = await fetch('/forgot-password/find', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({ search: searchForm.value.search }),
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            searchForm.value.errors = data.errors || { search: data.message || 'Akun tidak ditemukan' };
        } else {
            step.value = 2;
            account.value = data.account;
        }
    } catch (e) {
        console.error('Search error:', e);
        searchForm.value.errors = { search: 'Terjadi kesalahan. Silakan coba lagi.' };
    } finally {
        searchForm.value.processing = false;
    }
};

// Step 2: Send OTP
const sendOtp = async () => {
    sendingOtp.value = true;
    otpError.value = '';
    
    try {
        const response = await fetch('/forgot-password/send-otp', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'include',
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            email.value = data.email || '';
            step.value = 3;
            countdown.value = data.expirySeconds || 60;
            resendCountdown.value = 60;
            startCountdown();
            startResendCountdown();
        } else if (response.status === 429) {
            otpError.value = data.message || 'Terlalu banyak permintaan. Silakan tunggu.';
        } else if (response.status === 400 && data.message?.includes('Sesi tidak valid')) {
            otpError.value = 'Sesi telah berakhir. Silakan cari akun Anda kembali.';
            setTimeout(() => resetToStep1(), 2000);
        } else {
            otpError.value = data.message || 'Gagal mengirim OTP. Silakan coba lagi.';
        }
    } catch (e) {
        console.error('Failed to send OTP:', e);
        otpError.value = 'Terjadi kesalahan. Silakan coba lagi.';
    } finally {
        sendingOtp.value = false;
    }
};

// Step 3: OTP handlers
const handleOtpInput = (index, event) => {
    const value = event.target.value;
    if (!/^\d*$/.test(value)) {
        otpInputs.value[index] = '';
        return;
    }
    if (value.length > 1) {
        const digits = value.split('').slice(0, 6);
        digits.forEach((digit, i) => {
            if (i < 6) otpInputs.value[i] = digit;
        });
        const nextIndex = Math.min(digits.length, 5);
        document.getElementById(`otp-${nextIndex}`)?.focus();
        return;
    }
    otpInputs.value[index] = value;
    if (value && index < 5) {
        document.getElementById(`otp-${index + 1}`)?.focus();
    }
};

const handleOtpKeydown = (index, event) => {
    if (event.key === 'Backspace' && !otpInputs.value[index] && index > 0) {
        document.getElementById(`otp-${index - 1}`)?.focus();
    }
};

const handleOtpPaste = (event) => {
    event.preventDefault();
    const pastedData = event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
    pastedData.split('').forEach((digit, i) => {
        if (i < 6) otpInputs.value[i] = digit;
    });
};

const verifyOtp = async () => {
    if (!otpComplete.value || !email.value) return;
    
    isVerifying.value = true;
    otpErrorMessage.value = '';
    
    try {
        const response = await fetch('/forgot-password/verify-otp', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({ email: email.value, otp: otpValue.value }),
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            otpErrorMessage.value = data.errors?.otp || data.message || 'Verifikasi gagal.';
            gsap.to('.otp-container', {
                x: [-10, 10, -10, 10, 0],
                duration: 0.4,
                ease: 'power2.out'
            });
        } else {
            // OTP verified - go to step 4
            clearInterval(countdownInterval);
            clearInterval(resendInterval);
            step.value = 4;
        }
    } catch (e) {
        otpErrorMessage.value = 'Terjadi kesalahan. Silakan coba lagi.';
    } finally {
        isVerifying.value = false;
    }
};

const resendOtp = async () => {
    if (resendCountdown.value > 0 || isResending.value || !email.value) return;
    
    isResending.value = true;
    otpErrorMessage.value = '';
    
    try {
        const response = await fetch('/forgot-password/resend-otp', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({ email: email.value }),
        });
        
        const data = await response.json();
        
        if (data.success) {
            otpSuccessMessage.value = 'OTP berhasil dikirim ulang!';
            countdown.value = Math.floor(data.expiry_seconds || 60);
            resendCountdown.value = Math.floor(data.next_cooldown || 60);
            startResendCountdown();
            startCountdown();
            otpInputs.value = ['', '', '', '', '', ''];
            document.getElementById('otp-0')?.focus();
            setTimeout(() => otpSuccessMessage.value = '', 4000);
        } else {
            otpErrorMessage.value = data.message || 'Gagal mengirim ulang OTP.';
            if (data.wait_seconds) {
                resendCountdown.value = Math.floor(data.wait_seconds);
                startResendCountdown();
            }
        }
    } catch (e) {
        otpErrorMessage.value = 'Sesi tidak valid. Silakan mulai ulang.';
    }
    
    isResending.value = false;
};

const startCountdown = () => {
    if (countdownInterval) clearInterval(countdownInterval);
    countdownInterval = setInterval(() => {
        if (countdown.value > 0) {
            countdown.value--;
        } else {
            clearInterval(countdownInterval);
        }
    }, 1000);
};

const startResendCountdown = () => {
    if (resendInterval) clearInterval(resendInterval);
    resendInterval = setInterval(() => {
        if (resendCountdown.value > 0) {
            resendCountdown.value--;
        } else {
            clearInterval(resendInterval);
        }
    }, 1000);
};

// Auto-verify when OTP complete
watch(otpComplete, (complete) => {
    if (complete && countdown.value > 0) {
        verifyOtp();
    }
});

// Step 4: Reset password
const submitResetPassword = async () => {
    if (!email.value) {
        resetForm.value.errors = { password: 'Sesi tidak valid.' };
        return;
    }
    
    resetForm.value.processing = true;
    resetForm.value.errors = {};
    
    try {
        const response = await fetch('/forgot-password/reset', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({
                email: email.value,
                password: resetForm.value.password,
                password_confirmation: resetForm.value.password_confirmation,
            }),
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            resetForm.value.errors = data.errors || { password: data.message || 'Reset gagal' };
            resetForm.value.password = '';
            resetForm.value.password_confirmation = '';
        } else {
            router.push('/login?reset=success');
        }
    } catch (e) {
        console.error('Reset password error:', e);
        resetForm.value.errors = { password: 'Terjadi kesalahan.' };
    } finally {
        resetForm.value.processing = false;
    }
};

// Reset to step 1
const resetToStep1 = () => {
    step.value = 1;
    account.value = null;
    email.value = '';
    searchForm.value.search = '';
    searchForm.value.errors = {};
    otpError.value = '';
    otpInputs.value = ['', '', '', '', '', ''];
    clearInterval(countdownInterval);
    clearInterval(resendInterval);
};

onMounted(() => {
    ctx = gsap.context(() => {
        gsap.fromTo('.forgot-card',
            { opacity: 0, y: 30, scale: 0.95 },
            { opacity: 1, y: 0, scale: 1, duration: 0.6, ease: 'power3.out' }
        );
        
        gsap.fromTo('.form-item',
            { opacity: 0, y: 20 },
            { opacity: 1, y: 0, duration: 0.4, stagger: 0.08, ease: 'power2.out', delay: 0.3 }
        );
    }, containerRef.value);
});

onBeforeUnmount(() => {
    if (ctx) ctx.revert();
    if (countdownInterval) clearInterval(countdownInterval);
    if (resendInterval) clearInterval(resendInterval);
});
</script>

<template>
    <div ref="containerRef" class="min-h-screen flex items-center justify-center bg-[#0a0f1a] p-4">
        <!-- Background Effects -->
        <div class="fixed inset-0 pointer-events-none">
            <div class="absolute inset-0 bg-gradient-to-br from-emerald-950/40 via-transparent to-teal-950/30"></div>
            <div class="absolute top-[20%] left-[20%] w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl"></div>
            <div class="absolute bottom-[20%] right-[20%] w-80 h-80 bg-teal-500/8 rounded-full blur-3xl"></div>
        </div>

        <div class="w-full max-w-md relative z-10">
            <!-- Logo -->
            <div class="text-center mb-8">
                <RouterLink to="/" class="inline-flex items-center gap-2 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-lg">
                        <img src="/assets/tnll-logo.png" alt="TNLL" class="w-6 h-6 object-contain">
                    </div>
                    <span class="text-lg font-bold text-white group-hover:text-emerald-300 transition-colors">TNLL Explore</span>
                </RouterLink>
            </div>

            <!-- Progress Indicator -->
            <div class="flex items-center justify-center gap-2 mb-6">
                <div v-for="i in 4" :key="i" 
                    class="w-2 h-2 rounded-full transition-all duration-300"
                    :class="i <= step ? 'bg-emerald-500 scale-125' : 'bg-white/20'"
                ></div>
            </div>

            <!-- Forgot Password Card -->
            <div class="forgot-card relative">
                <div class="absolute -inset-0.5 bg-gradient-to-r from-emerald-500/20 via-teal-500/10 to-cyan-500/20 rounded-2xl blur-xl opacity-60"></div>
                
                <div class="relative bg-white/[0.03] backdrop-blur-xl rounded-2xl border border-white/10 p-6 sm:p-8">
                    <div class="absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-emerald-400/50 to-transparent"></div>

                    <!-- Step 1: Search Account -->
                    <div v-if="step === 1">
                        <div class="form-item text-center mb-6">
                            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-gradient-to-br from-emerald-500/20 to-teal-500/10 flex items-center justify-center border border-emerald-500/20">
                                <Search class="w-8 h-8 text-emerald-400" />
                            </div>
                            <h1 class="text-xl font-bold text-white mb-2">Cari Akun Anda</h1>
                            <p class="text-gray-400 text-sm">Masukkan email, username, atau nomor HP</p>
                        </div>

                        <form @submit.prevent="submitSearch" class="space-y-4">
                            <div class="form-item">
                                <label for="search" class="block text-xs font-medium text-gray-300 mb-2">
                                    <span class="flex items-center gap-2">
                                        <Search class="w-3.5 h-3.5 text-gray-500" />
                                        Email / Username / No. HP
                                    </span>
                                </label>
                                <input 
                                    type="text" 
                                    id="search" 
                                    v-model="searchForm.search"
                                    class="w-full px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-white text-sm placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/50 transition-all"
                                    :class="{ 'border-red-500/50': searchForm.errors.search }"
                                    placeholder="contoh@email.com"
                                    required
                                    autofocus
                                />
                                <p v-if="searchForm.errors.search" class="text-red-400 text-[11px] mt-1.5 flex items-center gap-1">
                                    <AlertCircle class="w-3 h-3" />
                                    {{ searchForm.errors.search }}
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="searchForm.processing || !searchForm.search"
                                class="form-item w-full flex items-center justify-center gap-2 px-5 py-3 bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-sm font-semibold rounded-xl shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/40 hover:-translate-y-0.5 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0"
                            >
                                <Search class="w-4 h-4" />
                                {{ searchForm.processing ? 'Mencari...' : 'Cari Akun' }}
                            </button>
                        </form>
                    </div>

                    <!-- Step 2: Account Found -->
                    <div v-else-if="step === 2 && account">
                        <div class="form-item text-center mb-6">
                            <div class="w-20 h-20 mx-auto mb-4 rounded-full overflow-hidden border-2 border-emerald-500/30">
                                <img :src="account.avatar" alt="Avatar" class="w-full h-full object-cover" />
                            </div>
                            <h1 class="text-xl font-bold text-white mb-2">Akun Ditemukan</h1>
                            <p class="text-gray-400 text-sm">Konfirmasi ini adalah akun Anda</p>
                        </div>

                        <div class="form-item space-y-3 mb-6">
                            <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5 border border-white/10">
                                <div class="w-9 h-9 rounded-lg bg-emerald-500/10 flex items-center justify-center">
                                    <User class="w-4 h-4 text-emerald-400" />
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-500 uppercase">Username</p>
                                    <p class="text-white font-medium text-sm">{{ account.username }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5 border border-white/10">
                                <div class="w-9 h-9 rounded-lg bg-teal-500/10 flex items-center justify-center">
                                    <Mail class="w-4 h-4 text-teal-400" />
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-500 uppercase">Email</p>
                                    <p class="text-white font-medium text-sm">{{ account.email }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="form-item flex items-start gap-3 p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 mb-6">
                            <Shield class="w-5 h-5 text-emerald-400 flex-shrink-0 mt-0.5" />
                            <p class="text-emerald-300 text-xs">Kami akan mengirim kode OTP ke email Anda.</p>
                        </div>

                        <p v-if="otpError" class="form-item text-red-400 text-xs text-center mb-4 flex items-center justify-center gap-1">
                            <AlertCircle class="w-3 h-3" />
                            {{ otpError }}
                        </p>

                        <div class="form-item flex gap-3">
                            <button @click="resetToStep1" type="button" class="flex-1 flex items-center justify-center gap-2 px-4 py-3 bg-white/5 border border-white/10 text-gray-300 text-sm font-medium rounded-xl hover:bg-white/10 transition-all">
                                <ArrowLeft class="w-4 h-4" />
                                Bukan Saya
                            </button>
                            <button @click="sendOtp" :disabled="sendingOtp" class="flex-1 flex items-center justify-center gap-2 px-4 py-3 bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-sm font-semibold rounded-xl shadow-lg shadow-emerald-500/25 transition-all disabled:opacity-50">
                                {{ sendingOtp ? 'Mengirim...' : 'Kirim OTP' }}
                                <Send class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Verify OTP -->
                    <div v-else-if="step === 3">
                        <div class="text-center mb-6">
                            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-gradient-to-br from-emerald-500/20 to-teal-500/10 flex items-center justify-center border border-emerald-500/20">
                                <Shield class="w-8 h-8 text-emerald-400" />
                            </div>
                            <h1 class="text-xl font-bold text-white mb-2">Verifikasi OTP</h1>
                            <p class="text-gray-400 text-sm">Masukkan kode 6 digit yang dikirim ke email</p>
                        </div>

                        <div class="flex items-center justify-center gap-2 mb-6" :class="countdown <= 10 ? 'text-red-400' : 'text-gray-400'">
                            <Clock class="w-4 h-4" />
                            <span class="text-sm font-medium">Kode kedaluwarsa dalam <span class="font-bold">{{ countdown }}</span> detik</span>
                        </div>

                        <div class="otp-container flex justify-center gap-2 sm:gap-3 mb-6" @paste="handleOtpPaste">
                            <input
                                v-for="(digit, index) in otpInputs"
                                :key="index"
                                :id="`otp-${index}`"
                                type="text"
                                inputmode="numeric"
                                maxlength="6"
                                class="w-10 h-12 sm:w-12 sm:h-14 text-center text-xl font-bold bg-white/5 border border-white/10 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/50 transition-all"
                                :class="{ 'border-emerald-500/50 bg-emerald-500/10': digit }"
                                :value="digit"
                                @input="handleOtpInput(index, $event)"
                                @keydown="handleOtpKeydown(index, $event)"
                                :disabled="isVerifying || countdown <= 0"
                            />
                        </div>

                        <div v-if="otpErrorMessage" class="flex items-center gap-2 text-red-400 text-sm mb-4 justify-center">
                            <AlertCircle class="w-4 h-4" />
                            <span>{{ otpErrorMessage }}</span>
                        </div>

                        <div v-if="otpSuccessMessage" class="flex items-center gap-2 text-emerald-400 text-sm mb-4 justify-center">
                            <CheckCircle class="w-4 h-4" />
                            <span>{{ otpSuccessMessage }}</span>
                        </div>

                        <button
                            @click="verifyOtp"
                            :disabled="!otpComplete || isVerifying || countdown <= 0"
                            class="w-full flex items-center justify-center gap-2 px-5 py-3 bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-sm font-semibold rounded-xl shadow-lg shadow-emerald-500/25 transition-all disabled:opacity-50"
                        >
                            <CheckCircle class="w-4 h-4" />
                            {{ isVerifying ? 'Memverifikasi...' : 'Verifikasi' }}
                        </button>

                        <div class="text-center mt-6">
                            <p class="text-gray-400 text-sm mb-2">Tidak menerima kode?</p>
                            <button @click="resendOtp" :disabled="resendCountdown > 0 || isResending" class="inline-flex items-center gap-2 text-emerald-400 hover:text-emerald-300 text-sm font-medium transition-colors disabled:opacity-50">
                                <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': isResending }" />
                                <span v-if="resendCountdown > 0">Kirim ulang dalam {{ resendCountdown }}s</span>
                                <span v-else>Kirim Ulang OTP</span>
                            </button>
                        </div>
                    </div>

                    <!-- Step 4: Reset Password -->
                    <div v-else-if="step === 4">
                        <div class="form-item text-center mb-6">
                            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-gradient-to-br from-emerald-500/20 to-teal-500/10 flex items-center justify-center border border-emerald-500/20">
                                <Lock class="w-8 h-8 text-emerald-400" />
                            </div>
                            <h1 class="text-xl font-bold text-white mb-2">Buat Password Baru</h1>
                            <p class="text-gray-400 text-sm">Password baru harus berbeda dari sebelumnya</p>
                        </div>

                        <form @submit.prevent="submitResetPassword" class="space-y-4">
                            <div class="form-item">
                                <label for="password" class="block text-xs font-medium text-gray-300 mb-2">
                                    <span class="flex items-center gap-2">
                                        <Lock class="w-3.5 h-3.5 text-gray-500" />
                                        Password Baru
                                    </span>
                                </label>
                                <div class="relative">
                                    <input 
                                        :type="showPassword ? 'text' : 'password'" 
                                        id="password" 
                                        v-model="resetForm.password"
                                        class="w-full px-4 py-3 pr-11 bg-white/5 border border-white/10 rounded-xl text-white text-sm placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/50 transition-all"
                                        :class="{ 'border-red-500/50': resetForm.errors.password }"
                                        placeholder="Minimal 8 karakter"
                                        required
                                    />
                                    <button type="button" @click="showPassword = !showPassword" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-300">
                                        <component :is="showPassword ? EyeOff : Eye" class="w-4 h-4" />
                                    </button>
                                </div>
                                
                                <div v-if="resetForm.password" class="mt-2">
                                    <div class="flex gap-1 mb-1">
                                        <div v-for="i in 5" :key="i" class="h-1 flex-1 rounded-full transition-all" :class="i <= passwordStrength.score ? passwordStrength.color : 'bg-white/10'"></div>
                                    </div>
                                    <p class="text-[10px]" :class="{ 'text-red-400': passwordStrength.score <= 2, 'text-yellow-400': passwordStrength.score === 3, 'text-emerald-400': passwordStrength.score >= 4 }">{{ passwordStrength.label }}</p>
                                </div>
                                
                                <p v-if="resetForm.errors.password" class="text-red-400 text-[11px] mt-1.5">{{ resetForm.errors.password }}</p>
                            </div>

                            <div class="form-item">
                                <label for="password_confirmation" class="block text-xs font-medium text-gray-300 mb-2">
                                    <span class="flex items-center gap-2">
                                        <Lock class="w-3.5 h-3.5 text-gray-500" />
                                        Konfirmasi Password
                                    </span>
                                </label>
                                <div class="relative">
                                    <input 
                                        :type="showConfirmPassword ? 'text' : 'password'" 
                                        id="password_confirmation" 
                                        v-model="resetForm.password_confirmation"
                                        class="w-full px-4 py-3 pr-11 bg-white/5 border border-white/10 rounded-xl text-white text-sm placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/50 transition-all"
                                        :class="{ 'border-red-500/50': passwordsMatch === false, 'border-emerald-500/50': passwordsMatch === true }"
                                        placeholder="Ulangi password baru"
                                        required
                                    />
                                    <button type="button" @click="showConfirmPassword = !showConfirmPassword" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-300">
                                        <component :is="showConfirmPassword ? EyeOff : Eye" class="w-4 h-4" />
                                    </button>
                                </div>
                                
                                <div v-if="resetForm.password_confirmation" class="flex items-center gap-1 mt-1.5">
                                    <CheckCircle v-if="passwordsMatch" class="w-3 h-3 text-emerald-400" />
                                    <span class="text-[10px]" :class="passwordsMatch ? 'text-emerald-400' : 'text-red-400'">
                                        {{ passwordsMatch ? 'Password cocok' : 'Password tidak cocok' }}
                                    </span>
                                </div>
                            </div>

                            <button
                                type="submit"
                                :disabled="resetForm.processing || !passwordsMatch"
                                class="form-item w-full flex items-center justify-center gap-2 px-5 py-3 bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-sm font-semibold rounded-xl shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/40 hover:-translate-y-0.5 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0"
                            >
                                <CheckCircle class="w-4 h-4" />
                                {{ resetForm.processing ? 'Menyimpan...' : 'Simpan Password Baru' }}
                            </button>
                        </form>
                    </div>

                    <!-- Back to Login -->
                    <div class="form-item text-center mt-6 pt-6 border-t border-white/10">
                        <RouterLink to="/login" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-300 text-sm transition-colors min-h-[44px] px-2">
                            <ArrowLeft class="w-4 h-4" />
                            Kembali ke Login
                        </RouterLink>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.otp-container input::-webkit-outer-spin-button,
.otp-container input::-webkit-inner-spin-button {
    appearance: none;
    -webkit-appearance: none;
    margin: 0;
}
</style>
