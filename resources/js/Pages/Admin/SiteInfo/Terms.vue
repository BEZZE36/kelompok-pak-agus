<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { gsap } from 'gsap';
import TinyMceEditor from '@/components/Admin/TinyMceEditor.vue';
import { FileText, Save, Loader2, AlertCircle, CheckCircle, X } from '@/components/Icons';

// State
const loading = ref(true);
const saving = ref(false);
const error = ref(null);
const showSuccess = ref(false);
let ctx;

const form = ref({ content: '' });

// Fetch data on mount
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch('/admin/site-info/api/terms', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Failed to fetch terms content');
        const data = await response.json();
        form.value.content = data.content || '';
    } catch (err) {
        error.value = err.message;
        console.error(err);
    } finally {
        loading.value = false;
    }
};

onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.section-card', 
            { opacity: 0, y: 20, scale: 0.98 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

const submit = async () => {
    saving.value = true;
    try {
        const res = await fetch('/admin/site-info/terms', {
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
        }
    } catch (e) {}
    saving.value = false;
};
</script>

<template>
    <div class="terms-page">
        <!-- Main Content -->
        <div class="space-y-4 pb-24">
            <!-- Premium Header -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-purple-500 via-violet-500 to-purple-600 p-5 shadow-2xl">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s"></div>
                </div>
                <div class="relative flex items-center gap-3">
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <FileText class="w-5 h-5 text-white" />
                        </div>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-white tracking-tight drop-shadow-lg">Syarat & Ketentuan</h1>
                        <p class="text-violet-100/80 text-xs">Edit konten halaman syarat dan ketentuan</p>
                    </div>
                </div>
            </div>

            <!-- Loading -->
            <div v-if="loading" class="flex items-center justify-center py-16">
                <div class="flex flex-col items-center gap-3">
                    <Loader2 class="w-8 h-8 text-purple-500 animate-spin" />
                    <p class="text-xs text-gray-500">Memuat konten...</p>
                </div>
            </div>

            <!-- Error -->
            <div v-else-if="error" class="rounded-2xl bg-white shadow-lg border border-red-100 p-6 text-center">
                <div class="flex flex-col items-center">
                    <AlertCircle class="w-10 h-10 text-red-500 mb-3" />
                    <p class="text-xs font-semibold text-gray-900 mb-1">Gagal Memuat Data</p>
                    <p class="text-[10px] text-gray-500 mb-3">{{ error }}</p>
                    <button @click="fetchData" class="px-3 py-1.5 bg-purple-500 text-white rounded-lg text-[10px] font-semibold hover:bg-purple-600 transition-colors">
                        Coba Lagi
                    </button>
                </div>
            </div>

            <template v-else>
                <!-- Success Alert -->
                <Transition name="slide">
                    <div v-if="showSuccess" class="flex items-center gap-3 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/60 px-4 py-3 shadow-lg">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 to-teal-500 shadow-lg">
                            <CheckCircle class="h-4 w-4 text-white" />
                        </div>
                        <div class="flex-1">
                            <p class="font-bold text-emerald-800 text-xs">Berhasil!</p>
                            <p class="text-emerald-600 text-[10px]">Syarat & Ketentuan berhasil diperbarui!</p>
                        </div>
                        <button @click="showSuccess = false" class="p-1.5 rounded-lg hover:bg-emerald-100 transition-colors">
                            <X class="w-4 h-4 text-emerald-600" />
                        </button>
                    </div>
                </Transition>

                <div class="section-card rounded-2xl bg-white shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden">
                    <div class="relative px-5 py-4 bg-gradient-to-r from-purple-50 via-violet-50 to-purple-50 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-purple-400 to-violet-500 shadow-lg shadow-purple-500/30">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900">Editor Konten</h2>
                                <p class="text-gray-500 text-[10px]">Gunakan TinyMCE untuk format teks kaya</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-5 editor-wrapper">
                        <TinyMceEditor v-model="form.content" id="terms-editor" :height="400" placeholder="Tulis syarat dan ketentuan di sini..." />
                    </div>
                </div>
            </template>
        </div>

        <!-- Fixed Save Button - TELEPORT TO BODY -->
        <Teleport to="body">
            <button 
                type="button"
                @click="submit"
                :disabled="saving || loading"
                class="save-button-fixed"
            >
                <Loader2 v-if="saving" class="w-4 h-4 animate-spin" />
                <Save v-else class="w-4 h-4" />
                <span>{{ saving ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
            </button>
        </Teleport>
    </div>
</template>

<style scoped>
.terms-page {
    min-height: 100vh;
    position: relative;
    max-width: 100%;
    overflow-x: hidden;
}

.save-button-fixed {
    position: fixed !important;
    bottom: 24px !important;
    right: 24px !important;
    z-index: 9999 !important;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    border-radius: 12px;
    background: linear-gradient(to right, #a855f7, #8b5cf6);
    color: white;
    font-weight: 700;
    font-size: 12px;
    box-shadow: 0 25px 50px -12px rgba(168, 85, 247, 0.4);
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.save-button-fixed:hover:not(:disabled) {
    transform: translateY(-2px) scale(1.05);
    box-shadow: 0 25px 50px -12px rgba(168, 85, 247, 0.6);
}

.save-button-fixed:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.slide-enter-active, .slide-leave-active { transition: all 0.3s ease; }
.slide-enter-from, .slide-leave-to { opacity: 0; transform: translateY(-10px); }

/* Force TinyMCE to not overflow */
.editor-wrapper {
    max-width: 100%;
    overflow-x: hidden;
}

:deep(.tox-tinymce) {
    max-width: 100% !important;
    width: 100% !important;
}

:deep(.tox-editor-container) {
    max-width: 100% !important;
}

:deep(.tox-edit-area) {
    max-width: 100% !important;
    overflow-x: hidden !important;
}

:deep(.tox-edit-area__iframe) {
    max-width: 100% !important;
}

:deep(.mce-content-body) {
    word-wrap: break-word !important;
    overflow-wrap: break-word !important;
    white-space: pre-wrap !important;
}
</style>
