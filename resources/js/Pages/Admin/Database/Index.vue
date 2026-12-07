<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
// AdminLayout removed - layout handled by App.vue
import { gsap } from 'gsap';
import { 
    Database, Download, Trash2, Upload, HardDrive, Calendar, FileText, 
    RefreshCw, Table, BarChart, Server, CheckCircle, AlertTriangle,
    Loader2, Sparkles, CloudUpload, Shield, Zap, Settings, Save, RotateCcw, ChevronDown
} from '@/components/Icons';

const router = useRouter();

// Data state - fetched from API instead of props
const loading = ref(true);
const localBackups = ref([]);
const localStats = ref({});

const showSuccess = ref(false);
const showError = ref(false);
const successText = ref('Operasi berhasil!');
const errorText = ref('Terjadi kesalahan!');

const flashSuccess = (text) => {
    successText.value = text || 'Operasi berhasil!';
    showSuccess.value = true;
    setTimeout(() => showSuccess.value = false, 5000);
};

const flashError = (text) => {
    errorText.value = text || 'Terjadi kesalahan!';
    showError.value = true;
    setTimeout(() => showError.value = false, 5000);
};

// Fetch initial data from API
const fetchInitialData = async () => {
    loading.value = true;
    try {
        const response = await fetch('/admin/database/api/list', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        localBackups.value = data.backups || [];
        localStats.value = data.stats || {};
    } catch (err) {
        console.error('Failed to fetch database data:', err);
    } finally {
        loading.value = false;
    }
};

// State
const creating = ref(false);
const isDeleting = ref(null);
const showDeleteModal = ref(false);
const selectedBackup = ref(null);
const showRestoreModal = ref(false);
const restoreForm = ref({ file: null });
const restoreProcessing = ref(false);
const restoreFileName = ref('');
const restoreError = ref('');
const showRestoreConfirmModal = ref(false);
const restoreTarget = ref(null);
const restoringConfirm = ref(false);
let ctx;
let refreshInterval = null;
const isRefreshing = ref(false);
const lastRefresh = ref(new Date());

// Retention Settings State
const retentionLoading = ref(true);
const retentionSaving = ref(false);
const retentionSettings = ref({
    max_files: 10
});
const retentionMessage = ref({ type: '', text: '' });
const retentionCollapsed = ref(localStorage.getItem('retentionCollapsed') === 'true');
const backupsCollapsed = ref(localStorage.getItem('backupsCollapsed') === 'true');

// Watch collapse states and persist to localStorage
watch(retentionCollapsed, (val) => localStorage.setItem('retentionCollapsed', val));
watch(backupsCollapsed, (val) => localStorage.setItem('backupsCollapsed', val));

// GSAP Animations
onMounted(async () => {
    await fetchInitialData();
    
    ctx = gsap.context(() => {
        gsap.fromTo('.stat-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
        
        gsap.fromTo('.backup-row', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.05, delay: 0.3, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { 
    if (ctx) ctx.revert(); 
    if (refreshInterval) clearInterval(refreshInterval);
});

// Auto-refresh backups list
const refreshBackups = async (silent = false) => {
    if (!silent) isRefreshing.value = true;
    try {
        const response = await fetch('/admin/database/api/list');
        if (response.ok) {
            const data = await response.json();
            localBackups.value = data.backups || [];
            localStats.value = data.stats || {};
            lastRefresh.value = new Date();
        }
    } catch (e) {
        console.error('Failed to refresh backups', e);
    } finally {
        isRefreshing.value = false;
    }
};

// Start polling on mount
onMounted(() => {
    // Refresh every 30 seconds
    refreshInterval = setInterval(() => refreshBackups(true), 30000);
});

// Create Backup
const createBackup = async () => {
    creating.value = true;
    try {
        const res = await fetch('/admin/database/backup', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
            flashSuccess(data.message);
            await refreshBackups();
        } else {
            flashError(data.message || 'Gagal membuat backup.');
        }
    } catch (e) {
        flashError('Terjadi kesalahan saat membuat backup.');
    } finally {
        creating.value = false;
    }
};

// Delete Modal Handlers
const openDeleteModal = (backup) => {
    selectedBackup.value = backup;
    showDeleteModal.value = true;
};

const closeDeleteModal = () => {
    showDeleteModal.value = false;
    selectedBackup.value = null;
};

const confirmDelete = async () => {
    if (!selectedBackup.value) return;
    isDeleting.value = selectedBackup.value.filename;
    
    // Optimistic update
    const index = localBackups.value.findIndex(b => b.filename === selectedBackup.value.filename);
    let removedBackup = null;
    if (index !== -1) {
        removedBackup = localBackups.value.splice(index, 1)[0];
    }
    
    try {
        const res = await fetch(`/admin/database/backup/${selectedBackup.value.filename}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
            flashSuccess(data.message);
        } else {
            if (removedBackup && index !== -1) {
                localBackups.value.splice(index, 0, removedBackup);
            }
            flashError(data.message || 'Gagal menghapus backup.');
        }
    } catch (e) {
        if (removedBackup && index !== -1) {
            localBackups.value.splice(index, 0, removedBackup);
        }
        flashError('Terjadi kesalahan saat menghapus backup.');
    }
    isDeleting.value = null;
    closeDeleteModal();
};

// Restore Handlers
const openRestoreModal = () => {
    showRestoreModal.value = true;
};

const closeRestoreModal = () => {
    showRestoreModal.value = false;
    restoreForm.value = { file: null };
    restoreFileName.value = '';
    restoreError.value = '';
};

const handleFileSelect = (e) => {
    const file = e.target.files[0];
    if (file) {
        if (!/\.(dump|backup)$/i.test(file.name)) {
            restoreError.value = 'Format file tidak valid. Hanya file .dump atau .backup (PostgreSQL custom format) yang didukung.';
            e.target.value = '';
            return;
        }
        restoreError.value = '';
        restoreForm.value.file = file;
        restoreFileName.value = file.name;
    }
};

const submitRestore = async () => {
    if (!restoreForm.value.file) return;
    restoreProcessing.value = true;
    restoreError.value = '';
    const fd = new FormData();
    fd.append('file', restoreForm.value.file);
    try {
        const res = await fetch('/admin/database/restore', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            },
            body: fd
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
            closeRestoreModal();
            flashSuccess(data.message);
            await refreshBackups();
        } else {
            restoreError.value = data.message || 'Restore gagal. Periksa kembali file backup Anda.';
        }
    } catch (e) {
        restoreError.value = 'Terjadi kesalahan saat restore.';
    } finally {
        restoreProcessing.value = false;
    }
};

// Restore from Backup Handlers
const openRestoreConfirmModal = (backup) => {
    restoreTarget.value = backup;
    showRestoreConfirmModal.value = true;
};

const closeRestoreConfirmModal = () => {
    showRestoreConfirmModal.value = false;
    restoreTarget.value = null;
};

const confirmRestore = async () => {
    if (!restoreTarget.value) return;
    restoringConfirm.value = true;
    try {
        const res = await fetch(`/admin/database/restore/${restoreTarget.value.filename}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        });
        const data = await res.json().catch(() => ({}));
        closeRestoreConfirmModal();
        if (res.ok && data.success) {
            flashSuccess(data.message);
            await refreshBackups();
        } else {
            flashError(data.message || 'Restore gagal.');
        }
    } catch (e) {
        closeRestoreConfirmModal();
        flashError('Terjadi kesalahan saat restore.');
    } finally {
        restoringConfirm.value = false;
    }
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

// Retention Settings Functions
const fetchRetentionSettings = async () => {
    retentionLoading.value = true;
    try {
        const response = await fetch('/admin/database/settings');
        if (response.ok) {
            const data = await response.json();
            retentionSettings.value.max_files = data.max_files;
        }
    } catch (e) {
        console.error('Failed to fetch retention settings', e);
    } finally {
        retentionLoading.value = false;
    }
};

const saveRetentionSettings = async () => {
    retentionSaving.value = true;
    retentionMessage.value = { type: '', text: '' };
    
    try {
        const response = await fetch('/admin/database/settings', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ max_files: retentionSettings.value.max_files })
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            retentionMessage.value = { type: 'success', text: data.message };
        } else {
            retentionMessage.value = { type: 'error', text: data.message || 'Gagal menyimpan pengaturan.' };
        }
        setTimeout(() => retentionMessage.value = { type: '', text: '' }, 5000);
    } catch (e) {
        retentionMessage.value = { type: 'error', text: 'Terjadi kesalahan saat menyimpan.' };
    } finally {
        retentionSaving.value = false;
    }
};

// Fetch retention settings on mount
onMounted(() => {
    fetchRetentionSettings();
});
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="w-12 h-12 animate-spin text-indigo-500 mb-4" />
            <p class="text-gray-500">Memuat data database...</p>
        </div>

        <template v-else>
        <!-- Premium Header with Glassmorphism -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-600 via-purple-600 to-violet-600 p-6 shadow-2xl">
            <!-- Animated Background Elements -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute top-10 right-40 w-32 h-32 bg-violet-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
                <div class="absolute bottom-10 left-1/3 w-24 h-24 bg-indigo-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 1s"></div>
            </div>
            
            <!-- Floating Particles -->
            <div class="absolute top-6 left-20 w-2 h-2 bg-white/30 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
            <div class="absolute top-12 right-32 w-1.5 h-1.5 bg-violet-300/50 rounded-full animate-bounce" style="animation-delay: 0.4s"></div>
            <div class="absolute bottom-8 right-1/4 w-2 h-2 bg-white/40 rounded-full animate-bounce" style="animation-delay: 0.6s"></div>
            
            <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <!-- Icon with Glow -->
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <Database class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Manajemen Database</h1>
                            <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">
                                {{ localBackups.length }} Backup
                            </span>
                        </div>
                        <p class="text-indigo-100/80 text-xs">Backup dan restore database sistem Anda</p>
                    </div>
                </div>
                
                <!-- CTA Buttons -->
                <div class="flex items-center gap-2">
                    <button 
                        @click="openRestoreModal"
                        class="group inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/20 backdrop-blur-sm text-white text-xs font-bold hover:bg-white/30 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 ring-1 ring-white/30"
                    >
                        <Upload class="w-4 h-4 group-hover:scale-110 transition-transform" />
                        <span>Restore Database</span>
                    </button>
                    <button 
                        @click="createBackup"
                        :disabled="creating"
                        class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-indigo-600 text-xs font-bold hover:bg-indigo-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg disabled:opacity-50"
                    >
                        <RefreshCw :class="['w-4 h-4', creating ? 'animate-spin' : 'group-hover:rotate-180 transition-transform duration-500']" />
                        <span>{{ creating ? 'Membuat...' : 'Buat Backup' }}</span>
                        <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Flash Message (Success) -->
        <Transition name="slide">
            <div v-if="showSuccess" class="flex items-center gap-3 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/60 px-5 py-3.5 shadow-lg">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 to-teal-500 shadow-lg animate-bounce">
                    <CheckCircle class="h-4 w-4 text-white" />
                </div>
                <p class="text-xs font-semibold text-emerald-800">{{ successText }}</p>
            </div>
        </Transition>

        <Transition name="slide">
            <div v-if="showError" class="flex items-center gap-3 rounded-xl bg-gradient-to-r from-red-50 to-rose-50 border border-red-200/60 px-5 py-3.5 shadow-lg">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-red-400 to-rose-500 shadow-lg">
                    <AlertTriangle class="h-4 w-4 text-white" />
                </div>
                <p class="text-xs font-semibold text-red-800">{{ errorText }}</p>
            </div>
        </Transition>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Tables Count -->
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/30 group-hover:scale-110 transition-transform">
                        <Table class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ localStats.tables_count || 0 }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Total Tabel</p>
                    </div>
                </div>
            </div>
            
            <!-- Database Size -->
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-violet-100 to-purple-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 shadow-lg shadow-violet-500/30 group-hover:scale-110 transition-transform">
                        <BarChart class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ localStats.size_mb || 0 }} MB</p>
                        <p class="text-[10px] text-gray-500 font-medium">Ukuran Database</p>
                    </div>
                </div>
            </div>
            
            <!-- Total Backups -->
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-100 to-cyan-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-cyan-600 shadow-lg shadow-blue-500/30 group-hover:scale-110 transition-transform">
                        <HardDrive class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900">{{ localBackups.length }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Total Backup</p>
                    </div>
                </div>
            </div>
            
            <!-- Connection -->
            <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-50 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30 group-hover:scale-110 transition-transform">
                        <Server class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <p class="text-xl font-black text-gray-900 uppercase">{{ localStats.connection || 'PostgreSQL' }}</p>
                        <p class="text-[10px] text-gray-500 font-medium">Koneksi DB</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Info Card -->
        <div class="rounded-xl bg-gradient-to-r from-indigo-50 via-purple-50 to-violet-50 border border-indigo-200/60 p-4 flex items-start gap-3 shadow-sm">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-400 to-purple-500 shadow-lg flex-shrink-0">
                <Shield class="w-4 h-4 text-white" />
            </div>
            <div>
                <h4 class="text-xs font-bold text-indigo-900 mb-1">Informasi Backup & Restore</h4>
                <p class="text-[11px] text-indigo-700 leading-relaxed">
                    Backup database secara berkala untuk melindungi data. Saat restore, seluruh data akan <strong>ditimpa</strong> dengan data dari file backup, dan backup pengaman dibuat otomatis terlebih dahulu. 
                    File backup disimpan di <code class="bg-indigo-100 px-1.5 py-0.5 rounded text-[10px] font-mono">Backblaze B2</code>
                </p>
            </div>
        </div>

        <!-- Backup Retention Settings Section -->
        <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
            <div 
                @click="retentionCollapsed = !retentionCollapsed"
                class="px-5 py-4 border-b border-gray-100 bg-gradient-to-r from-amber-50 via-orange-50 to-amber-50 flex items-center justify-between cursor-pointer hover:bg-gradient-to-r hover:from-amber-100 hover:via-orange-100 hover:to-amber-100 transition-all duration-300"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                        <Settings class="w-4 h-4 text-white" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Pengaturan Retensi Backup</h3>
                        <p class="text-[10px] text-gray-500">Atur jumlah maksimal file backup di Backblaze B2</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Collapse Icon -->
                    <ChevronDown 
                        :class="[
                            'w-5 h-5 text-gray-400 transition-transform duration-300',
                            retentionCollapsed ? '-rotate-90' : 'rotate-0'
                        ]" 
                    />
                </div>
            </div>
            
            <!-- Collapsible Content -->
            <Transition name="collapse">
            <div v-show="!retentionCollapsed">
                <!-- Loading State -->
                <div v-if="retentionLoading" class="p-6 flex items-center justify-center">
                    <Loader2 class="w-6 h-6 text-amber-500 animate-spin" />
                    <span class="ml-2 text-sm text-gray-500">Memuat pengaturan...</span>
                </div>
                
                <!-- Settings Content -->
                <div v-else class="p-5 space-y-5">
                <!-- Max Files -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-2">Maksimal File Backup</label>
                    <div class="relative w-40">
                        <input 
                            type="number" 
                            v-model.number="retentionSettings.max_files"
                            min="1" max="100"
                            class="w-full px-3 py-2.5 pr-10 rounded-xl border border-gray-200 text-sm font-semibold text-gray-900 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-all"
                        >
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-medium text-gray-400">file</span>
                    </div>
                    <p class="mt-1 text-[10px] text-gray-400">File backup lama di Backblaze B2 akan dihapus otomatis jika melebihi batas ini (1-100 file).</p>
                </div>
                
                <!-- Message -->
                <Transition name="slide">
                    <div v-if="retentionMessage.text" 
                        :class="[
                            'flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold',
                            retentionMessage.type === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200'
                        ]"
                    >
                        <CheckCircle v-if="retentionMessage.type === 'success'" class="w-4 h-4" />
                        <AlertTriangle v-else class="w-4 h-4" />
                        {{ retentionMessage.text }}
                    </div>
                </Transition>
                
                <!-- Save Button -->
                <div class="flex justify-end pt-2">
                    <button 
                        @click="saveRetentionSettings"
                        :disabled="retentionSaving"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 text-white text-xs font-bold hover:shadow-lg hover:shadow-amber-500/30 hover:-translate-y-0.5 transition-all duration-300 disabled:opacity-50"
                    >
                        <Loader2 v-if="retentionSaving" class="w-4 h-4 animate-spin" />
                        <Save v-else class="w-4 h-4" />
                        {{ retentionSaving ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                    </button>
                </div>
                </div>
            </div>
            </Transition>
        </div>

        <!-- Backups Table -->
        <div class="rounded-xl bg-white shadow-lg border border-gray-100 overflow-hidden">
            <div 
                @click="backupsCollapsed = !backupsCollapsed"
                class="px-5 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 via-gray-50 to-gray-100 flex items-center justify-between cursor-pointer hover:from-gray-100 hover:via-gray-100 hover:to-gray-150 transition-all duration-300"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg">
                        <HardDrive class="w-4 h-4 text-white" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Daftar Backup</h3>
                        <p class="text-[10px] text-gray-500">Kelola file backup database Anda di Backblaze B2</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Refresh Button -->
                    <button 
                        @click.stop="refreshBackups(false)"
                        :disabled="isRefreshing"
                        class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white border border-gray-200 text-gray-600 text-[10px] font-semibold hover:bg-gray-50 hover:border-gray-300 transition-all disabled:opacity-50"
                        title="Refresh daftar backup"
                    >
                        <RefreshCw :class="['w-3 h-3', isRefreshing ? 'animate-spin' : '']" />
                        <span class="hidden sm:inline">Refresh</span>
                    </button>
                    <!-- Auto-refresh indicator -->
                    <div class="hidden md:flex items-center gap-1.5 text-[9px] text-gray-400">
                        <span class="w-1.5 h-1.5 bg-green-400 rounded-full animate-pulse"></span>
                        Auto 30s
                    </div>
                    <span class="px-2.5 py-1 bg-indigo-100 text-indigo-700 rounded-full text-[10px] font-bold">
                        {{ localBackups.length }} file
                    </span>
                    <!-- Collapse Icon -->
                    <ChevronDown 
                        :class="[
                            'w-5 h-5 text-gray-400 transition-transform duration-300',
                            backupsCollapsed ? '-rotate-90' : 'rotate-0'
                        ]" 
                    />
                </div>
            </div>
            
            <!-- Collapsible Content -->
            <Transition name="collapse">
            <div v-show="!backupsCollapsed">
                <div v-if="localBackups.length" class="divide-y divide-gray-100">
                    <div 
                        v-for="(backup, index) in localBackups" 
                        :key="backup.filename" 
                        class="backup-row px-5 py-3.5 flex items-center justify-between hover:bg-gradient-to-r hover:from-indigo-50/50 hover:to-purple-50/30 transition-all duration-200 group"
                    >
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-gray-100 to-gray-200 group-hover:from-indigo-100 group-hover:to-purple-100 transition-colors">
                                <FileText class="w-5 h-5 text-gray-500 group-hover:text-indigo-600 transition-colors" />
                            </div>
                            <div>
                                <div class="text-xs font-bold text-gray-900 font-mono">{{ backup.filename }}</div>
                                <div class="flex items-center gap-3 mt-0.5">
                                    <span class="flex items-center gap-1 text-[10px] text-gray-500">
                                        <HardDrive class="w-3 h-3" />{{ backup.size_formatted }}
                                    </span>
                                    <span class="flex items-center gap-1 text-[10px] text-gray-500">
                                        <Calendar class="w-3 h-3" />{{ formatDate(backup.date) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <a 
                                :href="`/admin/database/backup/${backup.filename}/download`" 
                                class="p-2 rounded-lg text-blue-500 hover:bg-blue-50 hover:shadow-sm transition-all duration-200"
                                title="Download"
                            >
                                <Download class="w-4 h-4" />
                            </a>
                            <button 
                                @click="openRestoreConfirmModal(backup)"
                                class="p-2 rounded-lg text-emerald-500 hover:bg-emerald-50 hover:shadow-sm transition-all duration-200"
                                title="Restore"
                            >
                                <RotateCcw class="w-4 h-4" />
                            </button>
                            <button 
                                @click="openDeleteModal(backup)"
                                class="p-2 rounded-lg text-red-500 hover:bg-red-50 hover:shadow-sm transition-all duration-200"
                                title="Hapus"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="px-6 py-16 text-center">
                    <div class="flex flex-col items-center">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                            <Database class="w-8 h-8 text-gray-400" />
                        </div>
                        <p class="text-sm font-semibold text-gray-600 mb-1">Belum ada backup</p>
                        <p class="text-xs text-gray-400 mb-4">Klik tombol "Buat Backup" untuk membuat backup pertama</p>
                        <button 
                            @click="createBackup"
                            :disabled="creating"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-500 to-purple-600 text-white text-xs font-bold hover:shadow-lg transition-all disabled:opacity-50"
                        >
                            <RefreshCw :class="['w-4 h-4', creating ? 'animate-spin' : '']" />
                            {{ creating ? 'Membuat...' : 'Buat Backup Sekarang' }}
                        </button>
                    </div>
                </div>
            </div>
            </Transition>
        </div>

        <!-- Delete Confirmation Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeDeleteModal"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 transform transition-all">
                        <div class="flex items-center gap-4 mb-5">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-red-100 to-rose-100">
                                <AlertTriangle class="w-6 h-6 text-red-600" />
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Hapus Backup</h3>
                                <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan</p>
                            </div>
                        </div>
                        
                        <p class="text-sm text-gray-600 mb-6">
                            Apakah Anda yakin ingin menghapus backup <strong class="text-gray-900 font-mono">"{{ selectedBackup?.filename }}"</strong>?
                        </p>
                        
                        <div class="flex gap-3 justify-end">
                            <button 
                                @click="closeDeleteModal"
                                class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all"
                            >
                                Batal
                            </button>
                            <button 
                                @click="confirmDelete"
                                :disabled="isDeleting"
                                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-red-500 to-rose-600 text-white text-xs font-semibold hover:shadow-lg transition-all disabled:opacity-50 flex items-center gap-2"
                            >
                                <Loader2 v-if="isDeleting" class="w-4 h-4 animate-spin" />
                                <Trash2 v-else class="w-4 h-4" />
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Restore Confirmation Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showRestoreConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeRestoreConfirmModal"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 transform transition-all">
                        <div class="flex items-center gap-4 mb-5">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-amber-100 to-orange-100">
                                <RotateCcw class="w-6 h-6 text-amber-600" />
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Restore Database</h3>
                                <p class="text-xs text-gray-500">Seluruh data saat ini akan ditimpa</p>
                            </div>
                        </div>
                        
                        <p class="text-sm text-gray-600 mb-3">
                            Apakah Anda yakin ingin me-restore database dari backup <strong class="text-gray-900 font-mono">"{{ restoreTarget?.filename }}"</strong>?
                        </p>
                        
                        <div class="mb-6 p-3 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-2">
                            <AlertTriangle class="w-4 h-4 flex-shrink-0 mt-0.5 text-amber-600" />
                            <p class="text-[11px] text-amber-800">
                                Seluruh data database akan <strong>ditimpa</strong> oleh backup ini. Backup pengaman akan dibuat otomatis di Backblaze B2 sebelum restore dijalankan.
                            </p>
                        </div>
                        
                        <div class="flex gap-3 justify-end">
                            <button 
                                @click="closeRestoreConfirmModal"
                                class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all"
                            >
                                Batal
                            </button>
                            <button 
                                @click="confirmRestore"
                                :disabled="restoringConfirm"
                                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 text-white text-xs font-semibold hover:shadow-lg transition-all disabled:opacity-50 flex items-center gap-2"
                            >
                                <Loader2 v-if="restoringConfirm" class="w-4 h-4 animate-spin" />
                                <RotateCcw v-else class="w-4 h-4" />
                                {{ restoringConfirm ? 'Merestore...' : 'Restore Sekarang' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Restore Database Modal -->
        <Teleport to="body">
            <Transition name="modal">
                <div v-if="showRestoreModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeRestoreModal"></div>
                    <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 transform transition-all">
                        <div class="flex items-center gap-4 mb-5">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-100 to-purple-100">
                                <CloudUpload class="w-6 h-6 text-indigo-600" />
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Restore Database</h3>
                                <p class="text-xs text-gray-500">Upload file backup PostgreSQL untuk restore database</p>
                            </div>
                        </div>

                        <!-- Warning -->
                        <div class="mb-5 p-3 rounded-xl border bg-amber-50 border-amber-200 flex items-start gap-2">
                            <AlertTriangle class="w-4 h-4 flex-shrink-0 mt-0.5 text-amber-600" />
                            <p class="text-[11px] text-amber-800">
                                <strong>Perhatian:</strong> Restore akan <strong>menimpa seluruh data</strong> yang ada. Backup pengaman akan dibuat otomatis di Backblaze B2 sebelum restore dijalankan. Hanya file PostgreSQL custom format (<strong>.dump / .backup</strong>) yang diterima.
                            </p>
                        </div>
                        
                        <form @submit.prevent="submitRestore" class="space-y-4">
                            <!-- File Upload -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-2">File Backup (.dump / .backup)</label>
                                <div 
                                    class="relative border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:border-indigo-400 hover:bg-indigo-50/50 transition-colors cursor-pointer"
                                    @click="$refs.fileInput.click()"
                                >
                                    <input 
                                        ref="fileInput"
                                        type="file" 
                                        @change="handleFileSelect"
                                        accept=".dump,.backup"
                                        class="hidden"
                                    >
                                    <div v-if="!restoreFileName" class="space-y-2">
                                        <Upload class="w-8 h-8 mx-auto text-gray-400" />
                                        <p class="text-xs text-gray-500">Klik untuk pilih file atau drag & drop</p>
                                        <p class="text-[10px] text-gray-400">Hanya file .dump / .backup (PostgreSQL custom format), maks. 500MB</p>
                                    </div>
                                    <div v-else class="space-y-2">
                                        <FileText class="w-8 h-8 mx-auto text-indigo-500" />
                                        <p class="text-xs font-semibold text-indigo-600">{{ restoreFileName }}</p>
                                        <p class="text-[10px] text-gray-400">Klik untuk ganti file</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Error Message -->
                            <Transition name="slide">
                                <div v-if="restoreError" class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                                    <AlertTriangle class="w-4 h-4" />
                                    {{ restoreError }}
                                </div>
                            </Transition>

                            <div class="flex gap-3 justify-end pt-2">
                                <button 
                                    type="button"
                                    @click="closeRestoreModal"
                                    class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-semibold hover:bg-gray-200 transition-all"
                                >
                                    Batal
                                </button>
                                <button 
                                    type="submit"
                                    :disabled="!restoreForm.file || restoreProcessing"
                                    class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-500 to-purple-600 text-white text-xs font-semibold hover:shadow-lg transition-all disabled:opacity-50 flex items-center gap-2"
                                >
                                    <Loader2 v-if="restoreProcessing" class="w-4 h-4 animate-spin" />
                                    <Zap v-else class="w-4 h-4" />
                                    {{ restoreProcessing ? 'Merestore...' : 'Restore Sekarang' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>
        </template>
    </div>
</template>

<style scoped>
.slide-enter-active, .slide-leave-active {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}
.slide-enter-from, .slide-leave-to {
    opacity: 0;
    transform: translateY(-16px);
}

.modal-enter-active, .modal-leave-active {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.modal-enter-from, .modal-leave-to {
    opacity: 0;
}
.modal-enter-from .relative, .modal-leave-to .relative {
    transform: scale(0.95) translateY(10px);
}

.collapse-enter-active, .collapse-leave-active {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
}
.collapse-enter-from, .collapse-leave-to {
    opacity: 0;
    max-height: 0;
    padding-top: 0;
    padding-bottom: 0;
}
.collapse-enter-to, .collapse-leave-from {
    opacity: 1;
    max-height: 500px;
}
</style>
