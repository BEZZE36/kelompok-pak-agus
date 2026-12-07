<script setup>
/**
 * Admin 2FA Verification Page
 * Shown after login when 2FA is enabled
 */
import { ref } from 'vue';
import { useRouter } from 'vue-router';

const router = useRouter();
const code = ref('');
const error = ref('');
const loading = ref(false);

const verify = async () => {
    if (code.value.length !== 6) {
        error.value = 'Masukkan 6 digit kode verifikasi.';
        return;
    }

    loading.value = true;
    error.value = '';

    try {
        const response = await fetch('/admin/two-factor/verify', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            },
            credentials: 'include',
            body: JSON.stringify({ code: code.value }),
        });

        const data = await response.json();

        if (response.ok && data.success) {
            window.location.href = data.redirect || '/admin';
        } else {
            error.value = data.error || 'Verifikasi gagal.';
            if (data.redirect) {
                setTimeout(() => { window.location.href = data.redirect; }, 1500);
            }
        }
    } catch (err) {
        error.value = 'Terjadi kesalahan jaringan.';
    } finally {
        loading.value = false;
    }
};

// Auto-submit when 6 digits entered
const onInput = () => {
    code.value = code.value.replace(/\D/g, '').slice(0, 6);
    if (code.value.length === 6) {
        verify();
    }
};

const goBack = () => { window.location.href = '/admin/login'; };
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 px-4">
        <!-- Background -->
        <div class="absolute inset-0 overflow-hidden">
            <div class="absolute top-0 left-1/4 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl animate-pulse"></div>
            <div class="absolute bottom-0 right-1/4 w-96 h-96 bg-violet-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s"></div>
        </div>

        <div class="relative z-10 w-full max-w-md">
            <!-- Glow -->
            <div class="absolute -inset-1 bg-gradient-to-r from-indigo-500/20 via-violet-500/20 to-indigo-500/20 rounded-3xl blur-xl animate-pulse"></div>

            <div class="relative bg-slate-900/90 backdrop-blur-2xl border border-slate-800/50 rounded-3xl p-8 shadow-2xl">
                <!-- Icon -->
                <div class="flex justify-center mb-6">
                    <div class="relative">
                        <div class="absolute inset-0 bg-indigo-500/30 blur-lg rounded-xl animate-pulse"></div>
                        <div class="relative bg-gradient-to-br from-indigo-500 to-violet-600 p-4 rounded-xl">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                    </div>
                </div>

                <h2 class="text-2xl font-bold text-white text-center mb-2">Verifikasi 2FA</h2>
                <p class="text-sm text-gray-400 text-center mb-6">Masukkan kode 6 digit dari aplikasi authenticator Anda.</p>

                <!-- Error -->
                <div v-if="error" class="mb-4 p-3 bg-red-500/10 border border-red-500/30 rounded-xl text-sm text-red-400 text-center">
                    {{ error }}
                </div>

                <!-- Code Input -->
                <div class="mb-6">
                    <input
                        v-model="code"
                        @input="onInput"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        placeholder="000000"
                        class="w-full text-center text-3xl font-mono tracking-[0.5em] py-4 px-6 bg-slate-800/50 border border-slate-700/50 rounded-xl text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500/50 focus:ring-2 focus:ring-indigo-500/20 transition-all duration-300"
                        :disabled="loading"
                        autofocus
                    />
                </div>

                <!-- Actions -->
                <div class="flex gap-3">
                    <button @click="goBack" class="flex-1 py-3 px-4 bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700/50 text-gray-300 font-medium rounded-xl text-sm transition-all duration-300">
                        ← Kembali
                    </button>
                    <button @click="verify" :disabled="loading || code.length !== 6" class="flex-1 py-3 px-4 bg-gradient-to-r from-indigo-500 to-violet-500 hover:from-indigo-600 hover:to-violet-600 disabled:opacity-50 disabled:cursor-not-allowed text-white font-medium rounded-xl text-sm transition-all duration-300">
                        {{ loading ? 'Memverifikasi...' : 'Verifikasi' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
