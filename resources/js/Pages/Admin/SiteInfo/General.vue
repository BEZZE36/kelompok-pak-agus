<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { 
    Settings, Plus, Trash2, Save, RefreshCw, CheckCircle, Loader2, AlertCircle, 
    Bot, Sparkles, Mic, Radio, Eye, EyeOff, Send, CheckCheck, AudioWaveform, Cpu, Settings2
} from '@/components/Icons';

const route = useRoute();

// State
const loading = ref(true);
const saving = ref(false);
const error = ref(null);
const showSuccess = ref(false);
const successMessage = ref('Pengaturan berhasil disimpan!');

// Data
const settings = ref({});
const groups = ref({});
const activeTab = ref('general');

// Form data
const formData = ref({});

// AI Settings State
const aiForm = ref({
    ai_provider: 'google_gemini',
    ai_base_url: 'https://generativelanguage.googleapis.com/v1beta/openai/',
    ai_api_key: '',
    ai_model: 'gemini-2.5-flash',
    ai_live_model: 'gemini-3.1-flash-live-preview',
    ai_live_api_key: '',
    ai_live_voice: 'id-female',
    ai_system_prompt: '',
});
const hasApiKey = ref(false);
const hasLiveApiKey = ref(false);
const showApiKey = ref(false);
const showLiveApiKey = ref(false);
const aiTesting = ref(false);
const aiTestResult = ref(null);

// Fetch data on mount
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch('/admin/site-info/api/general', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Failed to fetch general settings');
        const data = await response.json();
        
        settings.value = data.settings || {};
        groups.value = data.groups || {};
        
        // Default to first group if not set
        const keys = Object.keys(data.groups || {});
        if (keys.length > 0 && !activeTab.value) activeTab.value = keys[0];
        
        // Initialize form data
        const formValues = {};
        for (const [groupKey, settingsList] of Object.entries(data.settings || {})) {
            for (const setting of settingsList) {
                formValues[setting.key] = setting.value || '';
            }
        }
        formData.value = formValues;

        // Fetch AI Settings
        await fetchAiSettings();

    } catch (err) {
        error.value = err.message;
        console.error(err);
    } finally {
        loading.value = false;
    }
};

const fetchAiSettings = async () => {
    try {
        const res = await fetch('/admin/site-info/api/ai-settings', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (res.ok) {
            const data = await res.json();
            if (data.data) {
                aiForm.value = {
                    ai_provider: data.data.ai_provider || 'google_gemini',
                    ai_base_url: data.data.ai_base_url || 'https://generativelanguage.googleapis.com/v1beta/openai/',
                    ai_api_key: data.data.ai_api_key || '',
                    ai_model: data.data.ai_model || 'gemini-2.5-flash',
                    ai_live_model: data.data.ai_live_model || 'gemini-3.1-flash-live-preview',
                    ai_live_api_key: data.data.ai_live_api_key || '',
                    ai_live_voice: data.data.ai_live_voice || 'id-female',
                    ai_system_prompt: data.data.ai_system_prompt || '',
                };
                hasApiKey.value = data.data.has_api_key;
                hasLiveApiKey.value = data.data.has_live_api_key;
            }
        }
    } catch (e) {
        console.warn('Failed to load AI settings:', e);
    }
};

onMounted(fetchData);

const submitForm = async () => {
    saving.value = true;
    
    // If saving in AI tab
    if (activeTab.value === 'ai') {
        await saveAiSettings();
        saving.value = false;
        return;
    }

    const data = new FormData();
    data.append('_method', 'PUT');
    
    for (const [key, value] of Object.entries(formData.value)) {
        if (value instanceof File) {
            data.append(key, value);
        } else {
            data.append(key, value ?? '');
        }
    }
    
    try {
        const res = await fetch('/admin/site-info/general', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: data
        });
        if (res.ok) {
            successMessage.value = 'Pengaturan berhasil disimpan!';
            showSuccess.value = true;
            setTimeout(() => showSuccess.value = false, 3000);
        }
    } catch (e) {}
    saving.value = false;
};

const saveAiSettings = async () => {
    try {
        const res = await fetch('/admin/site-info/ai-settings', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: JSON.stringify(aiForm.value)
        });

        const data = await res.json();
        if (res.ok && data.success) {
            successMessage.value = 'Konfigurasi AI Chatbot & Live Agent berhasil disimpan!';
            showSuccess.value = true;
            setTimeout(() => showSuccess.value = false, 3500);
            hasApiKey.value = !!aiForm.value.ai_api_key;
        } else {
            alert(data.message || 'Gagal menyimpan konfigurasi AI.');
        }
    } catch (e) {
        console.error(e);
        alert('Terjadi kesalahan saat menyimpan konfigurasi AI.');
    }
};

const runAiTest = async () => {
    aiTesting.value = true;
    aiTestResult.value = null;

    try {
        const res = await fetch('/admin/site-info/ai-test', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: JSON.stringify({
                provider: aiForm.value.ai_provider,
                base_url: aiForm.value.ai_base_url,
                api_key: aiForm.value.ai_api_key,
                model: aiForm.value.ai_model
            })
        });

        const data = await res.json();
        aiTestResult.value = data;

    } catch (err) {
        aiTestResult.value = {
            success: false,
            message: 'Gagal menghubungi server pengujian: ' + err.message
        };
    } finally {
        aiTesting.value = false;
    }
};

const setProviderPreset = (provider) => {
    aiForm.value.ai_provider = provider;
    if (provider === 'google_gemini') {
        aiForm.value.ai_base_url = 'https://generativelanguage.googleapis.com/v1beta/openai/';
        aiForm.value.ai_model = 'gemini-2.5-flash';
        aiForm.value.ai_live_model = 'gemini-3.1-flash-live-preview';
    } else if (provider === 'openrouter') {
        aiForm.value.ai_base_url = 'https://openrouter.ai/api/v1';
        aiForm.value.ai_model = 'meta-llama/llama-3.3-70b-instruct:free';
    } else if (provider === 'openai_custom') {
        aiForm.value.ai_base_url = 'https://api.openai.com/v1';
        aiForm.value.ai_model = 'gpt-4o-mini';
    }
};

const loadDefaultAiPrompt = () => {
    aiForm.value.ai_system_prompt = `Anda adalah asisten virtual cerdas resmi Balai Besar Taman Nasional Lore Lindu (TNLL), Sulawesi Tengah.
Jawablah setiap pertanyaan pengunjung dengan ramah, berpengetahuan tinggi, informatif, dan solutif.
Fokus pada:
- Informasi lengkap destinasi alam & birdwatching (Danau Tambing, Danau Lindu, Nokilalaki).
- Keajaiban arkeologi megalitikum tertua (Lembah Bada, Besoa, Napu, Patung Palindo).
- Satwa & flora endemik Sulawesi (Anoa, Babirusa, Tarsius, Maleo, Eboni, Wanga).
- Panduan pemesanan tiket SIMAKSI online dan regulasi kunjungan.`;
};

const clearCache = async () => {
    await fetch('/admin/site-info/setting/clear-cache', {
        method: 'POST',
        headers: { 
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'include'
    });
    window.location.reload();
};

const deleteSetting = async (id) => {
    if (!confirm('Apakah Anda yakin ingin menghapus pengaturan ini?')) return;
    await fetch(`/admin/site-info/setting/${id}`, {
        method: 'DELETE',
        headers: { 
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'include'
    });
    window.location.reload();
};

const handleFileChange = (key, event) => {
    const file = event.target.files[0];
    if (file) {
        formData.value[key] = file;
    }
};
</script>

<template>
    <div class="min-h-screen">
        <!-- Header -->
        <div class="relative mb-8 overflow-hidden rounded-2xl bg-gradient-to-r from-teal-600 via-emerald-600 to-green-500 p-8 shadow-xl">
            <div class="absolute inset-0 opacity-30 bg-[linear-gradient(45deg,transparent_25%,rgba(255,255,255,0.1)_25%,rgba(255,255,255,0.1)_50%,transparent_50%,transparent_75%,rgba(255,255,255,0.1)_75%)] bg-[length:60px_60px]"></div>
            <div class="relative flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/20 backdrop-blur-sm ring-2 ring-white/30">
                        <Settings class="h-8 w-8 text-white animate-spin" style="animation-duration: 8s" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-white drop-shadow-lg">Pengaturan Website & AI</h1>
                        <p class="mt-1 text-emerald-100">Kelola pengaturan dasar, AI Chatbot cerdas, dan Live Agent Voice website Anda</p>
                    </div>
                </div>
                <RouterLink to="/admin/site-info/setting/create"
                    class="group flex items-center gap-2 rounded-xl bg-white/20 backdrop-blur-sm px-5 py-3 text-white font-semibold transition-all duration-300 hover:bg-white hover:text-teal-600 hover:shadow-lg hover:scale-105 ring-2 ring-white/30">
                    <Plus class="w-5 h-5 transition-transform group-hover:rotate-90" />
                    Tambah Setting
                </RouterLink>
            </div>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="flex items-center justify-center py-20">
            <div class="flex flex-col items-center gap-4">
                <Loader2 class="w-10 h-10 text-teal-500 animate-spin" />
                <p class="text-xs text-gray-500 font-medium">Memuat konfigurasi pengaturan...</p>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="rounded-2xl bg-white shadow-lg border border-red-100 p-8 text-center">
            <div class="flex flex-col items-center">
                <AlertCircle class="w-12 h-12 text-red-500 mb-4" />
                <p class="text-sm font-semibold text-gray-900 mb-2">Gagal Memuat Data</p>
                <p class="text-xs text-gray-500 mb-4">{{ error }}</p>
                <button @click="fetchData" class="px-4 py-2 bg-teal-500 text-white rounded-xl text-xs font-semibold hover:bg-teal-600 transition-colors">
                    Coba Lagi
                </button>
            </div>
        </div>

        <template v-else>
            <!-- Success Message Toast -->
            <Transition name="fade">
                <div v-if="showSuccess" class="mb-6 flex items-center gap-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-600 p-4 text-white shadow-lg shadow-emerald-500/20 animate-message-in">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-sm">
                        <CheckCircle class="h-6 w-6 text-white" />
                    </div>
                    <span class="font-bold text-sm">{{ successMessage }}</span>
                </div>
            </Transition>

            <form @submit.prevent="submitForm">
                <div class="rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden">
                    <!-- Tabs Navigation Bar -->
                    <div class="border-b bg-gradient-to-r from-gray-50 via-slate-50 to-emerald-50/30 flex overflow-x-auto p-1.5 gap-1">
                        <button v-for="(label, key) in groups" :key="key" type="button"
                            @click="activeTab = key"
                            :class="[
                                'relative px-5 py-3 text-xs sm:text-sm font-bold whitespace-nowrap rounded-xl transition-all duration-300 focus:outline-none flex items-center gap-2',
                                activeTab === key 
                                    ? 'bg-gradient-to-r from-teal-500 to-emerald-600 text-white shadow-md shadow-emerald-500/25 scale-[1.02]' 
                                    : 'text-gray-600 hover:text-gray-900 hover:bg-white/80'
                            ]">
                            <Bot v-if="key === 'ai'" class="w-4 h-4" />
                            <Settings v-else class="w-4 h-4" />
                            <span>{{ label }}</span>
                            <span v-if="key === 'ai'" class="px-1.5 py-0.5 text-[9px] font-black bg-white text-emerald-700 rounded-full uppercase tracking-wider">AI</span>
                        </button>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB CONTENT: DEDICATED AI CONFIGURATION    -->
                    <!-- ========================================== -->
                    <div v-if="activeTab === 'ai'" class="p-6 lg:p-8 space-y-8">
                        
                        <!-- Top Banner / Summary Card -->
                        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-teal-950 to-emerald-950 p-6 text-white shadow-xl border border-emerald-500/30">
                            <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-emerald-500/20 rounded-full blur-3xl pointer-events-none"></div>
                            <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-lg bg-emerald-500/30 text-emerald-300 border border-emerald-400/30 text-xs font-bold flex items-center gap-1.5">
                                            <Sparkles class="w-3.5 h-3.5" />
                                            Google Gemini & Multi-Provider AI
                                        </span>
                                        <span class="px-2.5 py-1 rounded-lg bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 text-xs font-bold flex items-center gap-1.5">
                                            <Radio class="w-3.5 h-3.5 animate-pulse" />
                                            Gemini Live Agent Voice
                                        </span>
                                    </div>
                                    <h2 class="text-xl font-black text-white tracking-tight">Pusat Kendali Kecerdasan Buatan (AI Engine)</h2>
                                    <p class="text-xs sm:text-sm text-emerald-100/80 max-w-2xl">
                                        Kelola provider API, endpoint Base URL, API Key, Model teks, serta Gemini Live Voice Agent (<code class="text-emerald-300 font-bold">gemini-3.1-flash-live-preview</code>) agar AI dapat menjawab seluruh pertanyaan seputar TNLL dengan sangat cerdas.
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button 
                                        type="button" 
                                        @click="runAiTest" 
                                        :disabled="aiTesting"
                                        class="px-4 py-2.5 bg-gradient-to-r from-emerald-400 to-teal-400 hover:from-emerald-300 hover:to-teal-300 text-gray-950 font-bold rounded-xl text-xs shadow-lg transition-all hover:scale-105 active:scale-95 disabled:opacity-50 flex items-center gap-2"
                                    >
                                        <Loader2 v-if="aiTesting" class="w-4 h-4 animate-spin" />
                                        <Sparkles v-else class="w-4 h-4" />
                                        <span>{{ aiTesting ? 'Menguji Koneksi...' : 'Test Koneksi AI' }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Live Diagnostic Test Alert -->
                        <Transition name="fade">
                            <div v-if="aiTestResult" :class="['rounded-2xl p-4 sm:p-5 border shadow-md flex items-start gap-3.5',
                                aiTestResult.success ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : 'bg-red-50 border-red-300 text-red-900']">
                                <div :class="['w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0',
                                    aiTestResult.success ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white']">
                                    <CheckCheck v-if="aiTestResult.success" class="w-5 h-5" />
                                    <AlertCircle v-else class="w-5 h-5" />
                                </div>
                                <div class="flex-1 space-y-1">
                                    <h4 class="font-bold text-sm">
                                        {{ aiTestResult.success ? 'Koneksi AI Berhasil Terhubung!' : 'Koneksi AI Gagal' }}
                                    </h4>
                                    <p class="text-xs leading-relaxed">
                                        {{ aiTestResult.message }}
                                    </p>
                                    <div v-if="aiTestResult.reply" class="mt-2 p-2.5 bg-white/80 rounded-xl text-xs font-mono border border-emerald-200 text-gray-800">
                                        <strong>Respons AI:</strong> "{{ aiTestResult.reply }}" (Latency: {{ aiTestResult.latency_ms }}ms, Model: {{ aiTestResult.model }})
                                    </div>
                                </div>
                                <button @click="aiTestResult = null" class="text-gray-400 hover:text-gray-600">
                                    <X class="w-4 h-4" />
                                </button>
                            </div>
                        </Transition>

                        <!-- Main AI Settings Form Grid -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            
                            <!-- Card 1: Provider & Endpoint Configuration -->
                            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 space-y-5">
                                <div class="flex items-center gap-2.5 pb-3 border-b border-gray-100">
                                    <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                                        <Cpu class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-gray-800 text-sm">1. Provider & Base URL</h3>
                                        <p class="text-xs text-gray-500">Pilih penyedia AI dan alamat endpoint API</p>
                                    </div>
                                </div>

                                <!-- Provider Radio Selector -->
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Pilih Provider AI</label>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                        <button 
                                            type="button"
                                            @click="setProviderPreset('google_gemini')"
                                            :class="['p-3 rounded-xl border text-left transition-all', 
                                                aiForm.ai_provider === 'google_gemini' 
                                                    ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500/20' 
                                                    : 'border-gray-200 hover:border-gray-300 bg-gray-50/50']"
                                        >
                                            <div class="font-bold text-xs text-gray-800 flex items-center gap-1">
                                                <span>Google Gemini</span>
                                            </div>
                                            <span class="text-[10px] text-emerald-600 font-semibold">(Rekomendasi)</span>
                                        </button>

                                        <button 
                                            type="button"
                                            @click="setProviderPreset('openrouter')"
                                            :class="['p-3 rounded-xl border text-left transition-all', 
                                                aiForm.ai_provider === 'openrouter' 
                                                    ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500/20' 
                                                    : 'border-gray-200 hover:border-gray-300 bg-gray-50/50']"
                                        >
                                            <div class="font-bold text-xs text-gray-800">OpenRouter</div>
                                            <span class="text-[10px] text-gray-500">Llama / Claude / GPT</span>
                                        </button>

                                        <button 
                                            type="button"
                                            @click="setProviderPreset('openai_custom')"
                                            :class="['p-3 rounded-xl border text-left transition-all', 
                                                aiForm.ai_provider === 'openai_custom' 
                                                    ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500/20' 
                                                    : 'border-gray-200 hover:border-gray-300 bg-gray-50/50']"
                                        >
                                            <div class="font-bold text-xs text-gray-800">Custom API</div>
                                            <span class="text-[10px] text-gray-500">OpenAI Compatible</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Base URL Input -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Base URL Endpoint</label>
                                        <span class="text-[10px] text-gray-400 font-mono">OpenAI Compatible Endpoint</span>
                                    </div>
                                    <input 
                                        type="text" 
                                        v-model="aiForm.ai_base_url" 
                                        placeholder="https://generativelanguage.googleapis.com/v1beta/openai/" 
                                        class="w-full px-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs font-mono text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all"
                                    />
                                    <p class="text-[11px] text-gray-500 mt-1">
                                        Default Gemini: <code class="bg-gray-100 px-1 rounded text-emerald-700 font-mono text-[10px]">https://generativelanguage.googleapis.com/v1beta/openai/</code>
                                    </p>
                                </div>

                                <!-- API Key Input -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">API Key (Utama)</label>
                                        <span v-if="hasApiKey" class="text-[10px] font-bold text-green-600 bg-green-50 px-2 py-0.5 rounded-full">✓ Tersimpan di Database</span>
                                    </div>
                                    <div class="relative">
                                        <input 
                                            :type="showApiKey ? 'text' : 'password'" 
                                            v-model="aiForm.ai_api_key" 
                                            placeholder="Masukkan Google Gemini API Key / OpenRouter Key..." 
                                            class="w-full pl-4 pr-11 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs font-mono text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all"
                                        />
                                        <button 
                                            type="button" 
                                            @click="showApiKey = !showApiKey"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 p-1"
                                        >
                                            <EyeOff v-if="showApiKey" class="w-4 h-4" />
                                            <Eye v-else class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-gray-500 mt-1 flex items-center gap-1">
                                        <span>Dapatkan Gemini API Key gratis di</span>
                                        <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-teal-600 font-semibold hover:underline">Google AI Studio ↗</a>
                                    </p>
                                </div>

                                <!-- Text Chat Model (Manual Input + Quick Presets) -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Model Teks Chatbot (Bisa Pilih & Ketik Manual)</label>
                                        <span class="text-[10px] text-emerald-600 font-bold">Input Bebas</span>
                                    </div>
                                    
                                    <!-- Direct Editable Model Input -->
                                    <input 
                                        type="text" 
                                        v-model="aiForm.ai_model" 
                                        placeholder="Contoh: gemini-3.5-flash-lite, gemini-3.5-flash, gemini-2.5-flash..." 
                                        class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-xl text-xs font-mono font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 shadow-sm transition-all"
                                    />

                                    <!-- Quick Preset Clickable Badges -->
                                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                        <span class="text-[10px] text-gray-400 font-semibold mr-1">Pilihan Cepat:</span>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_model = 'gemini-3.5-flash-lite'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_model === 'gemini-3.5-flash-lite' ? 'bg-emerald-500 text-white border-emerald-500 shadow-sm' : 'bg-gray-50 hover:bg-emerald-50 text-gray-700 border-gray-200']"
                                        >
                                            gemini-3.5-flash-lite (Default)
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_model = 'gemini-3.5-flash'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_model === 'gemini-3.5-flash' ? 'bg-emerald-500 text-white border-emerald-500 shadow-sm' : 'bg-gray-50 hover:bg-emerald-50 text-gray-700 border-gray-200']"
                                        >
                                            gemini-3.5-flash
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_model = 'gemini-2.5-flash'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_model === 'gemini-2.5-flash' ? 'bg-emerald-500 text-white border-emerald-500 shadow-sm' : 'bg-gray-50 hover:bg-emerald-50 text-gray-700 border-gray-200']"
                                        >
                                            gemini-2.5-flash
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_model = 'meta-llama/llama-3.3-70b-instruct:free'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_model === 'meta-llama/llama-3.3-70b-instruct:free' ? 'bg-emerald-500 text-white border-emerald-500 shadow-sm' : 'bg-gray-50 hover:bg-emerald-50 text-gray-700 border-gray-200']"
                                        >
                                            Llama 3.3 70B
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_model = 'gpt-4o-mini'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_model === 'gpt-4o-mini' ? 'bg-emerald-500 text-white border-emerald-500 shadow-sm' : 'bg-gray-50 hover:bg-emerald-50 text-gray-700 border-gray-200']"
                                        >
                                            gpt-4o-mini
                                        </button>
                                    </div>
                                </div>

                                <!-- Multi-Key Pool & Cadangan API Key (Auto-Retry saat limit) -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Cadangan API Key (Multi-Key Pool / Anti-Limit)</label>
                                        <span class="text-[10px] text-teal-600 font-bold">Auto-Failover</span>
                                    </div>
                                    <textarea 
                                        v-model="aiForm.ai_fallback_keys" 
                                        rows="2"
                                        placeholder="Masukkan API Key cadangan tambahan jika ada (pisahkan dengan koma atau baris baru). Jika Key 1 kena rate limit / kuota habis, AI otomatis beralih ke Key berikutnya..." 
                                        class="w-full p-3 bg-gray-50/50 border border-gray-200 rounded-xl text-xs font-mono text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all"
                                    ></textarea>
                                    <p class="text-[11px] text-gray-400 mt-1">
                                        Sistem secara otomatis merotasi API Key saat terjadi error 429 (Rate Limit / Quota Exceeded) agar chatbot terus aktif tanpa henti.
                                    </p>
                                </div>
                            </div>

                            <!-- Card 2: Gemini Live Voice Agent Configuration -->
                            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 space-y-5">
                                <div class="flex items-center gap-2.5 pb-3 border-b border-gray-100">
                                    <div class="w-8 h-8 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                                        <AudioWaveform class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-gray-800 text-sm">2. Konfigurasi AI Live Agent (Voice Mode)</h3>
                                        <p class="text-xs text-gray-500">Pengaturan AI untuk bicara langsung suara 2 arah dengan user</p>
                                    </div>
                                </div>

                                <!-- Live Model Manual Input + Quick Presets -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Model Gemini Live Voice (Bisa Pilih & Ketik Manual)</label>
                                        <span class="text-[10px] font-bold text-cyan-700 bg-cyan-50 px-2 py-0.5 rounded-full">Gemini Live</span>
                                    </div>
                                    
                                    <!-- Direct Editable Live Model Input -->
                                    <input 
                                        type="text" 
                                        v-model="aiForm.ai_live_model" 
                                        placeholder="Contoh: gemini-3.1-flash-live-preview, gemini-3.5-flash-lite..." 
                                        class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-xl text-xs font-mono font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 focus:border-cyan-500 shadow-sm transition-all"
                                    />

                                    <!-- Quick Preset Clickable Badges -->
                                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                        <span class="text-[10px] text-gray-400 font-semibold mr-1">Pilihan Cepat:</span>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_live_model = 'gemini-3.1-flash-live-preview'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_live_model === 'gemini-3.1-flash-live-preview' ? 'bg-cyan-600 text-white border-cyan-600 shadow-sm' : 'bg-gray-50 hover:bg-cyan-50 text-gray-700 border-gray-200']"
                                        >
                                            gemini-3.1-flash-live-preview (Default)
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_live_model = 'gemini-3.5-flash-lite'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_live_model === 'gemini-3.5-flash-lite' ? 'bg-cyan-600 text-white border-cyan-600 shadow-sm' : 'bg-gray-50 hover:bg-cyan-50 text-gray-700 border-gray-200']"
                                        >
                                            gemini-3.5-flash-lite
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_live_model = 'gemini-3.5-flash'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_live_model === 'gemini-3.5-flash' ? 'bg-cyan-600 text-white border-cyan-600 shadow-sm' : 'bg-gray-50 hover:bg-cyan-50 text-gray-700 border-gray-200']"
                                        >
                                            gemini-3.5-flash
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="aiForm.ai_live_model = 'gemini-2.5-flash'" 
                                            :class="['px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition-all',
                                                aiForm.ai_live_model === 'gemini-2.5-flash' ? 'bg-cyan-600 text-white border-cyan-600 shadow-sm' : 'bg-gray-50 hover:bg-cyan-50 text-gray-700 border-gray-200']"
                                        >
                                            gemini-2.5-flash
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-gray-500 mt-1.5">
                                        Model ini digunakan saat pengunjung menggunakan mode <strong>Voice Live Agent</strong> di chatbot.
                                    </p>
                                </div>

                                <!-- Dedicated Live Agent API Key (Optional) -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Live Agent Gemini API Key</label>
                                        <span class="text-[10px] text-gray-400">Kosongkan jika sama dengan API Key utama</span>
                                    </div>
                                    <div class="relative">
                                        <input 
                                            :type="showLiveApiKey ? 'text' : 'password'" 
                                            v-model="aiForm.ai_live_api_key" 
                                            placeholder="Opsional: Gemini API Key khusus Live Agent..." 
                                            class="w-full pl-4 pr-11 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs font-mono text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/30 focus:border-cyan-500 transition-all"
                                        />
                                        <button 
                                            type="button" 
                                            @click="showLiveApiKey = !showLiveApiKey"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 p-1"
                                        >
                                            <EyeOff v-if="showLiveApiKey" class="w-4 h-4" />
                                            <Eye v-else class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Live Voice Persona / Pitch -->
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Gaya Bicara & Suara Live Agent</label>
                                    <select 
                                        v-model="aiForm.ai_live_voice" 
                                        class="w-full px-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/30 focus:border-cyan-500 transition-all"
                                    >
                                        <option value="id-female">Bahasa Indonesia (Suara Ramah, Hangat & Sopan)</option>
                                        <option value="id-male">Bahasa Indonesia (Suara Formal, Informatif & Tegas)</option>
                                        <option value="id-fast">Bahasa Indonesia (Suara Ringkas & Cepat)</option>
                                    </select>
                                </div>

                                <!-- Features checklist -->
                                <div class="bg-gradient-to-r from-cyan-50/60 to-emerald-50/60 p-4 rounded-xl border border-cyan-200/50 space-y-1.5">
                                    <h4 class="text-xs font-bold text-teal-900 flex items-center gap-1.5">
                                        <CheckCircle class="w-4 h-4 text-emerald-600" />
                                        Fitur Live Agent Aktif:
                                    </h4>
                                    <ul class="text-[11px] text-teal-800/90 space-y-1 list-disc list-inside">
                                        <li>Web Speech-to-Text dengan Audio Spectrum Visualizer interaktif</li>
                                        <li>Percakapan lisan 2 arah langsung dengan Gemini Live</li>
                                        <li>Auto-inject database TNLL (destinasi, harga, jam operasional, flora fauna)</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Card 3: Master System Instructions & Knowledge Customizer -->
                        <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                                        <Bot class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-gray-800 text-sm">3. Custom Persona & Instruksi Khusus AI</h3>
                                        <p class="text-xs text-gray-500">Tambahkan instruksi tambahan atau aturan khusus agar chatbot semakin pintar menjawab</p>
                                    </div>
                                </div>
                                <button 
                                    type="button" 
                                    @click="loadDefaultAiPrompt"
                                    class="px-3 py-1.5 bg-gray-100 hover:bg-teal-50 text-gray-700 hover:text-teal-700 rounded-xl text-xs font-semibold transition-colors flex items-center gap-1"
                                >
                                    <RefreshCw class="w-3 h-3" />
                                    <span>Muat Template Standar</span>
                                </button>
                            </div>

                            <div>
                                <textarea 
                                    v-model="aiForm.ai_system_prompt" 
                                    rows="5" 
                                    placeholder="Contoh: Selalu ingatkan pengunjung untuk membawa pakaian hangat jika berkemah di Danau Tambing..." 
                                    class="w-full p-4 bg-gray-50/50 border border-gray-200 rounded-xl text-xs leading-relaxed text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all font-sans"
                                ></textarea>
                                <p class="text-[11px] text-gray-400 mt-1">
                                    Catatan: Sistem secara otomatis sudah menyuntikkan data destinasi, tiket, pengumuman, sejarah megalitikum, dan flora-fauna dari database secara real-time.
                                </p>
                            </div>
                        </div>

                    </div>

                    <!-- ========================================== -->
                    <!-- OTHER GENERAL SETTINGS TAB CONTENT         -->
                    <!-- ========================================== -->
                    <div v-else class="p-6 lg:p-8">
                        <TransitionGroup name="fade">
                            <div v-for="(label, groupKey) in groups" :key="groupKey" v-show="activeTab === groupKey">
                                <div v-if="settings[groupKey]?.length" class="space-y-4">
                                    <div v-for="setting in settings[groupKey]" :key="setting.id"
                                        class="group relative grid grid-cols-1 md:grid-cols-3 gap-4 py-5 px-4 rounded-xl border border-gray-100 bg-gradient-to-r from-white to-gray-50/50 hover:shadow-md hover:border-teal-200 transition-all duration-300">
                                        <div class="flex flex-col">
                                            <label class="block font-semibold text-gray-800">{{ setting.label || setting.key }}</label>
                                            <p v-if="setting.description" class="text-sm text-gray-500 mt-1">{{ setting.description }}</p>
                                            
                                            <!-- Delete Button -->
                                            <div class="mt-3 opacity-0 group-hover:opacity-100 transition-all duration-300 transform translate-y-2 group-hover:translate-y-0">
                                                <button type="button" @click="deleteSetting(setting.id)"
                                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition-colors duration-200">
                                                    <Trash2 class="w-3.5 h-3.5" />
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                        <div class="md:col-span-2">
                                            <!-- Textarea -->
                                            <textarea v-if="setting.type === 'textarea'" v-model="formData[setting.key]" rows="3"
                                                class="w-full rounded-xl border-gray-200 bg-white shadow-sm focus:border-teal-500 focus:ring-teal-500 transition-all duration-200"></textarea>
                                            
                                            <!-- Boolean Toggle -->
                                            <label v-else-if="setting.type === 'boolean'" class="relative inline-flex items-center cursor-pointer">
                                                <input type="checkbox" v-model="formData[setting.key]" :true-value="'1'" :false-value="'0'" class="sr-only peer">
                                                <div class="w-14 h-7 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-teal-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-gradient-to-r peer-checked:from-teal-500 peer-checked:to-emerald-500"></div>
                                                <span class="ml-3 text-sm font-medium text-gray-700">{{ formData[setting.key] == '1' ? 'Aktif' : 'Nonaktif' }}</span>
                                            </label>
                                            
                                            <!-- Image Upload -->
                                            <div v-else-if="setting.type === 'image'" class="space-y-3">
                                                <div v-if="setting.value" class="relative group/image w-fit">
                                                    <img :src="setting.value.startsWith('http') ? setting.value : `/media/${setting.value}`" class="w-32 h-20 object-cover rounded-xl shadow-md ring-2 ring-gray-100 group-hover/image:ring-teal-300 transition-all duration-300">
                                                </div>
                                                <input type="file" @change="handleFileChange(setting.key, $event)" accept="image/*"
                                                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 file:cursor-pointer file:transition-colors">
                                            </div>
                                            
                                            <!-- Color Picker -->
                                            <div v-else-if="setting.type === 'color'" class="flex items-center gap-3">
                                                <input type="color" v-model="formData[setting.key]"
                                                    class="w-14 h-14 rounded-xl border-2 border-gray-200 cursor-pointer shadow-inner hover:border-teal-400 transition-colors duration-200">
                                                <input type="text" :value="formData[setting.key]" readonly
                                                    class="w-32 rounded-xl border-gray-200 bg-gray-50 text-center font-mono text-sm shadow-inner">
                                            </div>
                                            
                                            <!-- Number -->
                                            <input v-else-if="setting.type === 'number'" type="number" v-model="formData[setting.key]"
                                                class="w-full md:w-48 rounded-xl border-gray-200 shadow-sm focus:border-teal-500 focus:ring-teal-500 transition-all duration-200">
                                            
                                            <!-- Default Text/Email/URL -->
                                            <input v-else :type="setting.type === 'email' ? 'email' : setting.type === 'url' ? 'url' : 'text'" 
                                                v-model="formData[setting.key]"
                                                class="w-full rounded-xl border-gray-200 shadow-sm focus:border-teal-500 focus:ring-teal-500 transition-all duration-200 hover:border-gray-300">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Empty State -->
                                <div v-else class="text-center py-16">
                                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 mb-5">
                                        <Settings class="w-10 h-10 text-gray-400" />
                                    </div>
                                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Belum ada pengaturan</h3>
                                    <p class="text-gray-500 mb-6">Mulai dengan menambahkan pengaturan baru untuk grup ini</p>
                                    <RouterLink to="/admin/site-info/setting/create"
                                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-500 px-6 py-3 text-white font-semibold shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-300">
                                        <Plus class="w-4 h-4" />
                                        Tambah Setting
                                    </RouterLink>
                                </div>
                            </div>
                        </TransitionGroup>
                    </div>

                    <!-- Footer Actions -->
                    <div class="px-6 lg:px-8 py-5 bg-gradient-to-r from-gray-50 to-slate-50 border-t border-gray-100 flex flex-wrap gap-4 justify-between items-center">
                        <button type="button" @click="clearCache"
                            class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-teal-600 font-medium px-4 py-2 rounded-lg hover:bg-teal-50 transition-all duration-200">
                            <RefreshCw class="w-4 h-4" />
                            Clear Cache
                        </button>
                        <button type="submit" :disabled="saving"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-500 px-7 py-3 text-white font-bold shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-300 disabled:opacity-50">
                            <Loader2 v-if="saving" class="w-5 h-5 animate-spin" />
                            <Save v-else class="w-5 h-5" />
                            {{ saving ? 'Menyimpan...' : (activeTab === 'ai' ? 'Simpan Konfigurasi AI' : 'Simpan Pengaturan') }}
                        </button>
                    </div>
                </div>
            </form>
        </template>
    </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.3s ease, transform 0.3s ease;
}
.fade-enter-from, .fade-leave-to {
    opacity: 0;
    transform: translateY(10px);
}
</style>
