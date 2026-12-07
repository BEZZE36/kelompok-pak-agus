<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import TinyMceEditor from '@/components/Admin/TinyMceEditor.vue';
import ImageEditorModal from '@/components/Admin/ImageEditorModal.vue';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import { usePageLoading } from '@/composables/usePageLoading';
import { useAuthStore } from '@/stores/auth';
import { gsap } from 'gsap';
import { 
    Flower2, Save, ArrowLeft, Upload, X, Plus, Info, Tag, 
    FileText, Image, Sparkles, Pencil, Loader2, AlertCircle, CheckCircle 
} from '@/components/Icons';

const router = useRouter();
const { finishLoading, queueAnimation } = usePageLoading();
const authStore = useAuthStore();

const categories = ref({});
const conservationStatuses = ref({});
const optionsError = ref('');
const loadingOptions = ref(false);

const form = ref({
    name: '',
    local_name: '',
    scientific_name: '',
    description: '',
    category: 'umum',
    conservation_status: '',
    is_active: true,
    is_featured: false,
    image: null,
    gallery: []
});

const processing = ref(false);
const errors = ref({});
const touched = ref({});

// Validation Rules
const validationRules = {
    name: { required: true, minLength: 3, maxLength: 255 },
    category: { required: true },
};

const validateField = (field, value) => {
    const rules = validationRules[field];
    if (!rules) return null;
    if (rules.required && (!value || value.toString().trim() === '')) return 'Wajib diisi';
    if (value) {
        if (rules.minLength && value.length < rules.minLength) return `Minimal ${rules.minLength} karakter`;
        if (rules.maxLength && value.length > rules.maxLength) return `Maksimal ${rules.maxLength} karakter`;
    }
    return null;
};

const fieldErrors = computed(() => {
    const errs = {};
    Object.keys(validationRules).forEach(field => {
        if (touched.value[field]) errs[field] = validateField(field, form.value[field]);
    });
    return errs;
});

const isFormValid = computed(() => {
    if (!form.value.name || form.value.name.trim().length < 3) return false;
    return true;
});

const markTouched = (field) => { touched.value[field] = true; };

const categoryOptions = computed(() =>
    Object.entries(categories.value).map(([key, label]) => ({ value: key, label }))
);
const conservationOptions = computed(() => 
    Object.entries(conservationStatuses.value).map(([key, label]) => ({ value: key, label }))
);

const imagePreview = ref(null);
const galleryPreviews = ref([]);
const isDraggingCover = ref(false);
const isDraggingGallery = ref(false);

// Image Editor state
const showImageEditor = ref(false);
const editingImageUrl = ref('');
const editingImageType = ref(''); // 'cover' or 'gallery'
const editingGalleryIndex = ref(-1);

let ctx;

const fetchOptions = async () => {
    loadingOptions.value = true;
    optionsError.value = '';

    try {
        const response = await fetch('/admin/flora/api/create-data', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });

        if (!response.ok) throw new Error('Gagal memuat pilihan klasifikasi flora.');

        const data = await response.json();
        categories.value = data.categories || {};
        conservationStatuses.value = data.conservationStatuses || {};
    } catch (err) {
        console.error(err);
        optionsError.value = err.message || 'Gagal memuat pilihan klasifikasi flora.';
    } finally {
        loadingOptions.value = false;
    }
};

// Animations
const animateElements = () => {
    if (ctx) ctx.revert();
    ctx = gsap.context(() => {
        gsap.fromTo('.form-card', 
            { opacity: 0, y: 30, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.08, ease: 'back.out(1.4)' }
        );
        gsap.fromTo('.sidebar-card', 
            { opacity: 0, x: 30 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.1, delay: 0.2, ease: 'power2.out' }
        );
    });
};

onMounted(async () => {
    if (!authStore.hasPermission('manage-flora')) {
        router.replace('/admin/flora');
        setTimeout(() => alert('Anda tidak memiliki izin untuk halaman ini'), 300);
        return;
    }
    await fetchOptions();
    finishLoading();
    queueAnimation(() => animateElements());
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

// Handle cover image upload
const handleCoverUpload = (e) => {
    const file = e.target.files?.[0] || e.dataTransfer?.files?.[0];
    if (file && file.type.startsWith('image/')) {
        if (file.size > 2 * 1024 * 1024) {
            alert('File terlalu besar (max 2MB)');
            return;
        }
        form.value.image = file;
        imagePreview.value = URL.createObjectURL(file);
    }
};

const handleCoverDrop = (e) => {
    isDraggingCover.value = false;
    handleCoverUpload(e);
};

const removeCover = () => {
    form.value.image = null;
    imagePreview.value = null;
};

// Handle gallery upload
const handleGalleryUpload = (e) => {
    const files = e.target.files || e.dataTransfer?.files;
    Array.from(files).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        if (file.size > 5 * 1024 * 1024) {
            alert('File terlalu besar (max 5MB)');
            return;
        }
        form.value.gallery.push(file);
        galleryPreviews.value.push(URL.createObjectURL(file));
    });
};

const handleGalleryDrop = (e) => {
    isDraggingGallery.value = false;
    handleGalleryUpload(e);
};

const removeGalleryImage = (index) => {
    form.value.gallery.splice(index, 1);
    galleryPreviews.value.splice(index, 1);
};

// Image Editor functions
const openCoverEditor = () => {
    if (imagePreview.value) {
        editingImageUrl.value = imagePreview.value;
        editingImageType.value = 'cover';
        showImageEditor.value = true;
    }
};

const openGalleryEditor = (index) => {
    if (galleryPreviews.value[index]) {
        editingImageUrl.value = galleryPreviews.value[index];
        editingImageType.value = 'gallery';
        editingGalleryIndex.value = index;
        showImageEditor.value = true;
    }
};

const handleEditorSave = async (dataUrl) => {
    const res = await fetch(dataUrl);
    const blob = await res.blob();
    const file = new File([blob], 'edited-image.jpg', { type: 'image/jpeg' });
    
    if (editingImageType.value === 'cover') {
        form.value.image = file;
        imagePreview.value = dataUrl;
    } else if (editingImageType.value === 'gallery') {
        form.value.gallery[editingGalleryIndex.value] = file;
        galleryPreviews.value[editingGalleryIndex.value] = dataUrl;
    }
    
    showImageEditor.value = false;
};

const submit = async () => {
    Object.keys(validationRules).forEach(f => touched.value[f] = true);
    if (!isFormValid.value) {
        alert('Mohon lengkapi field yang wajib diisi');
        return;
    }

    processing.value = true;
    errors.value = {};
    
    const fd = new FormData();
    Object.keys(form.value).forEach(key => {
        if (key === 'gallery') {
            form.value.gallery.forEach((file, i) => fd.append(`gallery[${i}]`, file));
        } else if (key === 'image' && form.value.image) {
            fd.append('image', form.value.image);
        } else if (key === 'is_active' || key === 'is_featured') {
            fd.append(key, form.value[key] ? '1' : '0');
        } else if (key !== 'image') {
            fd.append(key, form.value[key] || '');
        }
    });
    
    try {
        const res = await fetch('/admin/flora', {
            method: 'POST',
            headers: { 
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: fd
        });
        
        const data = await res.json();
        
        if (res.ok || data.success) {
            sessionStorage.setItem('flash_toast', JSON.stringify({ type: 'created', message: 'Flora berhasil ditambahkan' }));
            router.push('/admin/flora');
        } else {
            errors.value = data.errors || {};
            alert(data.message || 'Terjadi kesalahan saat menyimpan');
        }
    } catch (e) {
        console.error(e);
        alert('Terjadi kesalahan koneksi');
    }
    processing.value = false;
};
</script>

<template>
    <div class="min-h-screen space-y-5 pb-24">
        <!-- Premium Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-green-600 via-emerald-600 to-teal-600 p-6 shadow-2xl">
            <!-- Animated Background -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
            </div>
            
            <div class="relative flex items-center gap-4">
                <RouterLink to="/admin/flora" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl hover:bg-white/30 transition-all">
                    <ArrowLeft class="w-5 h-5 text-white" />
                </RouterLink>
                <div class="relative">
                    <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                    <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                        <Plus class="h-6 w-6 text-white" />
                    </div>
                </div>
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Tambah Flora</h1>
                        <Sparkles class="w-4 h-4 text-amber-300" />
                    </div>
                    <p class="text-green-100/80 text-xs">Tambahkan data flora atau tumbuhan baru</p>
                </div>
            </div>
        </div>

        <form @submit.prevent="submit" class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <!-- Left Column -->
            <div class="xl:col-span-2 space-y-5">
                <!-- Card: Basic Info -->
                <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-green-500 to-emerald-600 shadow-lg shadow-green-500/30">
                            <Info class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-900">Informasi Utama</h2>
                            <p class="text-[10px] text-gray-500">Data identitas flora</p>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Flora <span class="text-red-500">*</span></label>
                            <input v-model="form.name" @blur="markTouched('name')" type="text" placeholder="Contoh: Anggrek Bulan"
                                :class="['w-full px-3.5 py-2.5 text-xs rounded-xl border-2 transition-all', fieldErrors.name ? 'border-red-300 focus:border-red-500 bg-red-50' : 'border-gray-200 bg-gray-50/50 focus:border-green-500 focus:ring-4 focus:ring-green-500/10']">
                            <p v-if="fieldErrors.name" class="text-red-500 text-[10px] mt-1 flex items-center gap-1"><AlertCircle class="w-3 h-3" />{{ fieldErrors.name }}</p>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Ilmiah</label>
                                <input v-model="form.scientific_name" type="text" placeholder="Contoh: Phalaenopsis amabilis"
                                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border-2 border-gray-200 bg-gray-50/50 focus:border-green-500 focus:ring-4 focus:ring-green-500/10 transition-all italic">
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Nama Lokal / Lain</label>
                                <input v-model="form.local_name" type="text" placeholder="Contoh: Puspa Pesona"
                                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border-2 border-gray-200 bg-gray-50/50 focus:border-green-500 focus:ring-4 focus:ring-green-500/10 transition-all">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card: Category & Conservation -->
                <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                            <Tag class="w-5 h-5 text-white" />
                        </div>
                        <h2 class="text-sm font-bold text-gray-900">Klasifikasi</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Kategori</label>
                            <PremiumDropdown
                                v-model="form.category"
                                :options="categoryOptions"
                                :disabled="loadingOptions || !!optionsError"
                                placeholder="Pilih kategori..."
                            />
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Status Konservasi</label>
                            <PremiumDropdown
                                v-model="form.conservation_status"
                                :options="conservationOptions"
                                :disabled="loadingOptions || !!optionsError"
                                placeholder="Pilih Status"
                            />
                        </div>
                    </div>
                    <div v-if="loadingOptions" class="mt-3 text-[10px] text-gray-500">Memuat pilihan klasifikasi...</div>
                    <div v-else-if="optionsError" class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-[10px] text-red-700">
                        <span>{{ optionsError }}</span>
                        <button type="button" class="font-semibold underline" @click="fetchOptions">Coba lagi</button>
                    </div>
                </div>

                <!-- Card: Description -->
                <div class="form-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-purple-500 to-violet-600 shadow-lg shadow-purple-500/30">
                            <FileText class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-900">Deskripsi Lengkap</h2>
                            <p class="text-[10px] text-gray-500">Gunakan AI untuk generate konten</p>
                        </div>
                    </div>
                    <TinyMceEditor 
                        v-model="form.description" 
                        name="description" 
                        id="description-editor" 
                        :height="400"
                        placeholder="Mulai menulis deskripsi flora..." 
                    />
                </div>
            </div>

            <!-- Right Column (Sidebar) -->
            <div class="space-y-5">
                <!-- Card: Settings -->
                <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md">
                            <Flower2 class="w-4 h-4 text-white" />
                        </div>
                        <h2 class="text-sm font-bold text-gray-900">Pengaturan</h2>
                    </div>
                    <div class="space-y-3">
                        <label class="flex items-center justify-between p-3 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100 transition-colors">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center"><CheckCircle class="w-4 h-4" /></div>
                                <span class="text-xs font-semibold text-gray-700">Aktif</span>
                            </div>
                            <input v-model="form.is_active" type="checkbox" class="w-5 h-5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <label class="flex items-center justify-between p-3 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100 transition-colors">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center">⭐</div>
                                <span class="text-xs font-semibold text-gray-700">Unggulan</span>
                            </div>
                            <input v-model="form.is_featured" type="checkbox" class="w-5 h-5 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                        </label>
                    </div>
                </div>

                <!-- Card: Cover Image -->
                <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-teal-500 to-green-600 shadow-md">
                            <Image class="w-4 h-4 text-white" />
                        </div>
                        <h2 class="text-sm font-bold text-gray-900">Gambar Utama</h2>
                    </div>
                    <label class="block cursor-pointer"
                        @dragover.prevent="isDraggingCover = true"
                        @dragleave.prevent="isDraggingCover = false"
                        @drop.prevent="handleCoverDrop">
                        <div v-if="!imagePreview"
                            :class="[isDraggingCover ? 'border-green-500 bg-green-50 scale-[1.02]' : 'border-gray-200 hover:border-green-400 hover:bg-green-50']"
                            class="border-2 border-dashed rounded-xl p-6 text-center transition-all aspect-video flex flex-col items-center justify-center">
                            <Upload class="w-10 h-10 mx-auto text-gray-400 mb-2" />
                            <p class="text-[10px] text-gray-600">Drag & drop atau klik</p>
                            <p class="text-[10px] text-gray-400 mt-1">Max 2MB • JPG, PNG</p>
                        </div>
                        <input type="file" accept="image/*" class="hidden" @change="handleCoverUpload">
                    </label>
                    <div v-if="imagePreview" class="mt-3 relative rounded-xl overflow-hidden shadow-lg group aspect-video bg-gray-100">
                        <img :src="imagePreview" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button type="button" @click.prevent="openCoverEditor" class="p-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600"><Pencil class="w-4 h-4" /></button>
                            <button type="button" @click.prevent="removeCover" class="p-2 bg-red-500 text-white rounded-lg hover:bg-red-600"><X class="w-4 h-4" /></button>
                        </div>
                    </div>
                    <p v-if="errors.image" class="text-red-500 text-[10px] mt-2">{{ errors.image }}</p>
                </div>

                <!-- Card: Gallery -->
                <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 shadow-md">
                            <Image class="w-4 h-4 text-white" />
                        </div>
                        <h2 class="text-sm font-bold text-gray-900">Galeri Foto</h2>
                    </div>
                    <div v-if="galleryPreviews.length" class="grid grid-cols-2 gap-2 mb-3">
                        <div v-for="(img, i) in galleryPreviews" :key="i" class="relative group w-full bg-gray-100 rounded-lg overflow-hidden" style="aspect-ratio: 16/9;">
                            <img :src="img" class="w-full h-full object-cover rounded-lg">
                            <div class="absolute inset-0 bg-black/40 rounded-lg flex items-center justify-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button type="button" @click="openGalleryEditor(i)" class="p-1.5 bg-blue-500 text-white rounded-lg hover:bg-blue-600"><Pencil class="w-3 h-3" /></button>
                                <button type="button" @click="removeGalleryImage(i)" class="p-1.5 bg-red-500 text-white rounded-lg hover:bg-red-600"><X class="w-3 h-3" /></button>
                            </div>
                        </div>
                    </div>
                    <label class="block cursor-pointer"
                        @dragover.prevent="isDraggingGallery = true"
                        @dragleave.prevent="isDraggingGallery = false"
                        @drop.prevent="handleGalleryDrop">
                        <div :class="[isDraggingGallery ? 'border-pink-500 bg-pink-50' : 'border-gray-200 hover:border-pink-400 hover:bg-pink-50']"
                            class="border-2 border-dashed rounded-xl p-4 text-center transition-all aspect-video flex flex-col items-center justify-center">
                            <Plus class="w-6 h-6 mx-auto text-gray-400 mb-2" />
                            <p class="text-[10px] text-gray-500">Tambah Gambar</p>
                        </div>
                        <input type="file" accept="image/*" multiple class="hidden" @change="handleGalleryUpload">
                    </label>
                </div>
            </div>
        </form>
        
        <!-- Floating Save Button -->
        <Teleport to="body">
            <div class="fixed bottom-6 right-6 z-[9999]">
                <button 
                    type="button"
                    @click="submit" 
                    :disabled="processing" 
                    :class="[
                        'flex items-center gap-2 px-6 py-4 rounded-full font-bold text-white shadow-2xl transition-all',
                        !processing 
                            ? 'bg-gradient-to-r from-green-600 to-teal-600 hover:shadow-green-500/50 hover:-translate-y-1 hover:scale-105 cursor-pointer' 
                            : 'bg-gray-400 cursor-not-allowed opacity-70'
                    ]"
                >
                    <Loader2 v-if="processing" class="w-5 h-5 animate-spin" />
                    <Save v-else class="w-5 h-5" />
                    <span class="text-sm shadow-black/20 drop-shadow-md">{{ processing ? 'Menyimpan...' : 'Simpan Flora' }}</span>
                </button>
            </div>
        </Teleport>
        
        <ImageEditorModal 
            :show="showImageEditor" 
            :image-url="editingImageUrl"
            @close="showImageEditor = false"
            @save="handleEditorSave"
        />
    </div>
</template>
