<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { Mail, Lock, LogIn, Eye, EyeOff, ArrowLeft, Shield } from '@/components/Icons';

// SEO handled by app.blade.php

const router = useRouter();
const route = useRoute();
const showPassword = ref(false);

const form = ref({
    email: '',
    password: '',
    remember: false,
});
const processing = ref(false);
const errors = ref({});

const submit = async () => {
    processing.value = true;
    errors.value = {};
    try {
        const response = await fetch('/admin/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: JSON.stringify(form.value)
        });
        const data = await response.json();
        if (!response.ok) {
            errors.value = data.errors || {};
            form.value.password = '';
            return;
        }

        // Get redirect URL from query parameter, response, or default to dashboard
        const redirectUrl = route.query.redirect || data.redirect || '/admin/dashboard';
        // Make sure redirect is within admin area for security
        const safeRedirect = redirectUrl.startsWith('/admin') ? redirectUrl : '/admin/dashboard';
        window.location.href = safeRedirect;
    } finally { processing.value = false; }
};

onMounted(() => {
    // Autofocus email on load
    document.querySelector('input[type="email"]')?.focus();
});
</script>

<template>
    <div class="min-h-screen flex bg-[#071b17]">
        <!-- Left Side - Branding (desktop only) -->
        <div class="hidden lg:flex lg:w-1/2 items-center justify-center p-8">
            <div class="max-w-sm text-center">
                <img src="/assets/tnll-logo.png" alt="TNLL" class="h-24 mx-auto mb-6">

                <h1 class="text-2xl font-bold text-white mb-1">Taman Nasional</h1>
                <h2 class="text-xl font-bold text-primary-400 mb-3">Lore Lindu</h2>
                <p class="text-[11px] text-[#9db5aa] mb-6 leading-relaxed">
                    Sistem Administrasi Pengelolaan<br/>Wisata & Konservasi Alam
                </p>

                <div class="flex justify-center gap-3">
                    <div class="bg-[#0c211b] rounded-xl px-3 py-2.5 border border-[#1d4335]">
                        <div class="w-7 h-7 bg-primary-600 rounded-lg flex items-center justify-center mx-auto mb-1.5">
                            <Shield class="w-3.5 h-3.5 text-white" />
                        </div>
                        <p class="text-[9px] text-[#9db5aa] font-medium">Aman</p>
                    </div>
                    <div class="bg-[#0c211b] rounded-xl px-3 py-2.5 border border-[#1d4335]">
                        <div class="w-7 h-7 bg-primary-600 rounded-lg flex items-center justify-center mx-auto mb-1.5">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                        </div>
                        <p class="text-[9px] text-[#9db5aa] font-medium">Dashboard</p>
                    </div>
                    <div class="bg-[#0c211b] rounded-xl px-3 py-2.5 border border-[#1d4335]">
                        <div class="w-7 h-7 bg-primary-600 rounded-lg flex items-center justify-center mx-auto mb-1.5">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                        <p class="text-[9px] text-[#9db5aa] font-medium">Analitik</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Login Form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-4 sm:p-6">
            <div class="w-full max-w-xs">

                <!-- Mobile Logo -->
                <div class="lg:hidden text-center mb-6">
                    <img src="/assets/tnll-logo.png" alt="TNLL" class="h-14 mx-auto mb-3">
                    <h1 class="text-sm font-bold text-white">Admin Panel</h1>
                </div>

                <!-- Login Card -->
                <div class="bg-[#0c211b] rounded-2xl border border-[#1d4335] shadow-xl overflow-hidden">
                    <!-- Header -->
                    <div class="px-5 pt-6 pb-3 text-center">
                        <div class="w-10 h-10 bg-primary-600 rounded-xl flex items-center justify-center mx-auto mb-3">
                            <Shield class="w-5 h-5 text-white" />
                        </div>
                        <h2 class="text-sm font-bold text-white mb-0.5">Selamat Datang</h2>
                        <p class="text-[10px] text-[#9db5aa]">Masuk ke dashboard admin</p>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="px-5 pb-5 pt-3 space-y-3.5">
                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-[10px] font-semibold text-[#9db5aa] mb-1.5 uppercase tracking-wide">Email</label>
                            <div class="relative">
                                <Mail class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#9db5aa]" aria-hidden="true" />
                                <input
                                    id="email"
                                    type="email"
                                    v-model="form.email"
                                    class="w-full pl-9 pr-3 py-2.5 bg-[#123027] border border-[#1d4335] rounded-lg text-xs text-white placeholder-[#9db5aa] focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/40 transition-colors"
                                    :class="{ 'border-status-danger': errors.email }"
                                    placeholder="admin@tnll.com"
                                    required
                                    autocomplete="email"
                                >
                            </div>
                            <p v-if="errors.email" class="text-status-danger text-[10px] mt-1" role="alert">{{ errors.email }}</p>
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="password" class="block text-[10px] font-semibold text-[#9db5aa] mb-1.5 uppercase tracking-wide">Password</label>
                            <div class="relative">
                                <Lock class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#9db5aa]" aria-hidden="true" />
                                <input
                                    id="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    v-model="form.password"
                                    class="w-full pl-9 pr-9 py-2.5 bg-[#123027] border border-[#1d4335] rounded-lg text-xs text-white placeholder-[#9db5aa] focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/40 transition-colors"
                                    :class="{ 'border-status-danger': errors.password }"
                                    placeholder="••••••••"
                                    required
                                    autocomplete="current-password"
                                >
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-[#9db5aa] hover:text-white transition-colors"
                                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                >
                                    <EyeOff v-if="showPassword" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                            <p v-if="errors.password" class="text-status-danger text-[10px] mt-1" role="alert">{{ errors.password }}</p>
                        </div>

                        <!-- Remember -->
                        <div class="flex items-center gap-2">
                            <input
                                type="checkbox"
                                v-model="form.remember"
                                id="remember"
                                class="w-3.5 h-3.5 rounded border-[#1d4335] bg-[#123027] text-primary-600 focus:ring-primary-500/40"
                            >
                            <label for="remember" class="text-[11px] text-[#9db5aa] cursor-pointer hover:text-white transition-colors">Ingat saya</label>
                        </div>

                        <!-- Submit -->
                        <button
                            type="submit"
                            :disabled="processing"
                            class="w-full flex items-center justify-center gap-2 py-2.5 bg-primary-600 hover:bg-primary-500 text-white text-xs font-semibold rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <div v-if="processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" aria-hidden="true"></div>
                            <LogIn v-else class="w-4 h-4" />
                            <span>{{ processing ? 'Memproses...' : 'Masuk' }}</span>
                        </button>
                    </form>
                </div>

                <!-- Back Link -->
                <a href="/" class="flex items-center justify-center gap-1.5 mt-4 text-[11px] text-[#9db5aa] hover:text-white transition-colors group">
                    <ArrowLeft class="w-3.5 h-3.5 group-hover:-translate-x-0.5 transition-transform" />
                    Kembali ke Website
                </a>

                <!-- Footer -->
                <p class="text-center mt-6 text-[#9db5aa]/60 text-[9px]">
                    © {{ new Date().getFullYear() }} TNLL Explore
                </p>
            </div>
        </div>
    </div>
</template>
