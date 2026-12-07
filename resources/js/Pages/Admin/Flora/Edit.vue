<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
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
const route = useRoute();
const { startLoading, finishLoading, queueAnimation } = usePageLoading();
const authStore = useAuthStore();

// State
const flora = ref({});
const categories = ref({});
const conservationStatuses = ref({});
const loading = ref(true);
const error = ref(null);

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
    gallery: [],
    _method: 'PUT'
});

const processing = ref(false);
const errors = ref({});
const touched = ref({});

const imagePreview = ref(null);
const galleryPreviews = ref([]);
const existingImages = ref([]);
const isDraggingCover = ref(false);
const isDraggingGallery = ref(false);

// Image Editor state
const showImageEditor = ref(false);
const editingImageUrl = ref('');
const editingImageType = ref(''); // 'cover', 'gallery', 'existing-gallery'
const editingGalleryIndex = ref(-1);
const editingExistingId = ref(null);
const editingIsPrimary = ref(false);
const replacedImages = ref(new Map()); // Map<id, File>

let ctx;

const revokeObjectUrl = (url) => {
    if (typeof url === 'string' && url.startsWith('blob:')) URL.revokeObjectURL(url);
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

onBeforeUnmount(() => {
    if (ctx) ctx.revert();
    revokeObjectUrl(imagePreview.value);
    galleryPreviews.value.forEach(revokeObjectUrl);
});

onMounted(async () => {
    if (!authStore.hasPermission('manage-flora')) {
        router.replace('/admin/flora');
        setTimeout(() => alert('Anda tidak memiliki izin untuk halaman ini'), 300);
        return;
    }

    startLoading();
    try {
        const id = route.params.id;
        const response = await fetch(`/admin/flora/${id}/edit-data`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Gagal memuat data flora');
        
        const data = await response.json();
        flora.value = data.flora;
        categories.value = data.categories || {};
        conservationStatuses.value = data.conservationStatuses || {};

        // Initialize Form
        form.value = {
            ...form.value,
            name: data.flora.name || '',
            local_name: data.flora.local_name || '',
            scientific_name: data.flora.scientific_name || '',
            description: data.flora.description || '',
            category: data.flora.category || 'umum',
            conservation_status: data.flora.conservation_status || '',
            is_active: !!data.flora.is_active,
            is_featured: !!data.flora.is_featured,
        };

        if (data.flora.image_url) {
            imagePreview.value = data.flora.image_url;
        }
        existingImages.value = data.flora.images || [];

        queueAnimation(() => animateElements());
    } catch (err) {
        error.value = err.message;
        console.error(err);
    } finally {
        loading.value = false;
        finishLoading();
    }
});

// Validation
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

// Computed for dropdown
const categoryOptions = computed(() => [
    { value: 'umum', label: 'Umum' },
    { value: 'langka', label: 'Langka' },
    { value: 'endemik', label: 'Endemik' }
]);
const conservationOptions = computed(() => 
    Object.entries(conservationStatuses.value).map(([key, label]) => ({ value: key, label }))
);

// Image Handling
const handleCoverUpload = (e) => {
    const file = e.target.files?.[0] || e.dataTransfer?.files?.[0];
    if (file && file.type.startsWith('image/')) {
        if (file.size > 2 * 1024 * 1024) { alert('Max 2MB'); return; }
        form.value.image = file;
        revokeObjectUrl(imagePreview.value);
        imagePreview.value = URL.createObjectURL(file);
    }
};

const handleCoverDrop = (e) => { isDraggingCover.value = false; handleCoverUpload(e); };
const removeCover = () => {
    form.value.image = null;
    revokeObjectUrl(imagePreview.value);
    imagePreview.value = null;
};

const handleGalleryUpload = (e) => {
    Array.from(e.target.files || e.dataTransfer?.files).forEach(file => {
        if(!file.type.startsWith('image/') || file.size > 5 * 1024 * 1024) return;
        form.value.gallery.push(file);
        galleryPreviews.value.push(URL.createObjectURL(file));
    });
};

const handleGalleryDrop = (e) => { isDraggingGallery.value = false; handleGalleryUpload(e); };
const removeGalleryImage = (i) => {
    form.value.gallery.splice(i, 1);
    revokeObjectUrl(galleryPreviews.value[i]);
    galleryPreviews.value.splice(i, 1);
};

const deleteExistingImage = async (id) => {
    if (!confirm('Hapus gambar ini?')) return;
    try {
        const response = await fetch(`/admin/flora/image/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Gagal menghapus gambar.');
        existingImages.value = existingImages.value.filter(img => img.id !== id);
    } catch (e) {
        alert(e.message || 'Gagal menghapus gambar');
    }
};

const setPrimaryImage = async (id) => {
    try {
        const res = await fetch(`/admin/flora/image/${id}/primary`, {
            method: 'POST',
            headers: { 
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        if (!res.ok) throw new Error('Gagal mengatur gambar utama.');
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Gagal mengatur gambar utama.');

        existingImages.value = existingImages.value.map(img => ({ ...img, is_primary: img.id === id }));
        if (data.image_url) {
            revokeObjectUrl(imagePreview.value);
            imagePreview.value = data.image_url;
        }
    } catch (e) {
        console.error('Failed to set primary image', e);
        alert(e.message || 'Gagal mengatur gambar utama.');
    } 
};

// Image Editor
const openCoverEditor = () => {
    if (imagePreview.value) {
        editingImageUrl.value = imagePreview.value;
        editingImageType.value = 'cover';
        showImageEditor.value = true;
    }
};

const openGalleryEditor = (i) => {
    if (galleryPreviews.value[i]) {
        editingImageUrl.value = galleryPreviews.value[i];
        editingImageType.value = 'gallery';
        editingGalleryIndex.value = i;
        showImageEditor.value = true;
    }
};

const openExistingGalleryEditor = (img) => {
    editingImageUrl.value = img.image_url;
    editingImageType.value = 'existing-gallery';
    editingExistingId.value = img.id;
    editingIsPrimary.value = !!img.is_primary;
    showImageEditor.value = true;
};

const handleEditorSave = async (dataUrl) => {
    const blob = await (await fetch(dataUrl)).blob();
    const file = new File([blob], 'edited.jpg', { type: 'image/jpeg' });
    
    if (editingImageType.value === 'cover') {
        form.value.image = file;
        revokeObjectUrl(imagePreview.value);
        imagePreview.value = dataUrl;
    } else if (editingImageType.value === 'gallery') {
        form.value.gallery[editingGalleryIndex.value] = file;
        revokeObjectUrl(galleryPreviews.value[editingGalleryIndex.value]);
        galleryPreviews.value[editingGalleryIndex.value] = dataUrl;
    } else if (editingImageType.value === 'existing-gallery') {
        const existingImg = existingImages.value.find(img => img.id === editingExistingId.value);
        
        if (editingIsPrimary.value) {
            form.value.image = file;
            imagePreview.value = dataUrl;
            if (existingImg) existingImg.image_url = dataUrl;
        } else {
            if (existingImg) {
                existingImg.image_url = dataUrl;
                existingImg._is_replaced = true;
            }
            replacedImages.value.set(editingExistingId.value, file);
        }
    }
    showImageEditor.value = false;
};

const submit = async () => {
    Object.keys(validationRules).forEach(f => touched.value[f] = true);
    if (!isFormValid.value) { alert('Mohon lengkapi field yang wajib diisi'); return; }

    processing.value = true;
    errors.value = {};
    
    const fd = new FormData();
    Object.keys(form.value).forEach(key => {
        if (key === 'gallery') {
            form.value.gallery.forEach((file, i) => fd.append(`gallery[${i}]`, file));
            Array.from(replacedImages.value.values()).forEach(f => fd.append('gallery[]', f));
        } else if (key === 'image' && form.value.image) {
            fd.append('image', form.value.image);
        } else if (key === 'is_active' || key === 'is_featured') {
            fd.append(key, form.value[key] ? '1' : '0');
        } else if (key !== 'image') {
            fd.append(key, form.value[key] || '');
        }
    });

    // Process replacements (Delete old ones first)
    if (replacedImages.value.size > 0) {
        try {
            await Promise.all(Array.from(replacedImages.value.keys()).map(id => 
                fetch(`/admin/flora/image/${id}`, {
                    method: 'DELETE', 
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'include'
                })
            ));
        } catch (e) {
            console.error('Failed to delete replaced images', e);
        }
    }
    
    try {
        const res = await fetch(`/admin/flora/${flora.value.id}`, {
            method: 'POST',
            headers: { 
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: fd
        });
        
        const data = await res.json();
        
        if (res.ok || data.success) {
            sessionStorage.setItem('flash_toast', JSON.stringify({ type: 'updated', message: 'Flora berhasil diperbarui' }));
            router.push('/admin/flora');
        } else {
            errors.value = data.errors || {};
            alert(data.message || 'Terjadi kesalahan saat menyimpan');
        }
    } catch (e) {
        alert('Terjadi kesalahan koneksi');
    }
    processing.value = false;
};
</script>

<template>
    <div class="min-h-screen space-y-5 pb-24">
        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-20">
            <div class="flex flex-col items-center gap-3">
                <Loader2 class="w-8 h-8 animate-spin text-green-500" />
                <p class="text-xs text-gray-500">Memuat data flora...</p>
            </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="rounded-xl bg-white shadow-lg border border-red-100 p-8 text-center">
             <div class="flex flex-col items-center">
                <AlertCircle class="w-12 h-12 text-red-500 mb-3" />
                <p class="text-gray-900 font-bold mb-1">Gagal Memuat Data</p>
                <p class="text-gray-500 text-xs mb-4">{{ error }}</p>
                <RouterLink to="/admin/flora" class="px-4 py-2 bg-gray-100 rounded-lg text-xs font-semibold hover:bg-gray-200">Kembali</RouterLink>
             </div>
        </div>

        <template v-else>
            <!-- Premium Header -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 via-indigo-600 to-violet-600 p-6 shadow-2xl">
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
                            <Pencil class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Edit Flora</h1>
                            <Sparkles class="w-4 h-4 text-amber-300" />
                        </div>
                        <p class="text-blue-100/80 text-xs">{{ flora.name }}</p>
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
                                placeholder="Pilih kategori..."
                            />
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-600 uppercase tracking-wider block mb-1.5">Status Konservasi</label>
                            <PremiumDropdown
                                v-model="form.conservation_status"
                                :options="conservationOptions"
                                placeholder="Pilih Status"
                            />
                        </div>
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

                    <!-- Card: Existing Gallery -->
                    <div v-if="existingImages.length" class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                         <h2 class="text-sm font-bold text-gray-900 mb-4">Galeri Tersimpan</h2>
                         <div class="grid grid-cols-2 gap-2">
                             <div v-for="img in existingImages" :key="img.id" class="relative group w-full bg-gray-100 rounded-lg overflow-hidden" style="aspect-ratio: 16/9;">
                                 <img :src="img.image_url" class="w-full h-full object-cover rounded-lg">
                                 <div class="absolute inset-0 bg-black/40 flex items-center justify-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button type="button" @click="setPrimaryImage(img.id)" :class="['p-1.5 rounded-lg text-white text-[10px]', img.is_primary ? 'bg-amber-500' : 'bg-white/20 hover:bg-amber-500']">★</button>
                                    <button type="button" @click="openExistingGalleryEditor(img)" class="p-1.5 bg-blue-500 text-white rounded-lg hover:bg-blue-600"><Pencil class="w-3 h-3" /></button>
                                    <button type="button" @click="deleteExistingImage(img.id)" class="p-1.5 bg-red-500 text-white rounded-lg hover:bg-red-600"><X class="w-3 h-3" /></button>
                                 </div>
                                 <span v-if="img.is_primary" class="absolute top-1 left-1 px-1.5 py-0.5 bg-amber-500 text-white text-[8px] rounded font-bold">Utama</span>
                                 <span v-if="img._is_replaced" class="absolute bottom-1 right-1 px-1.5 py-0.5 bg-blue-500 text-white text-[8px] rounded font-bold">Update</span>
                             </div>
                         </div>
                    </div>

                    <!-- Card: New Gallery -->
                    <div class="sidebar-card rounded-xl bg-white p-5 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 shadow-md">
                                <Image class="w-4 h-4 text-white" />
                            </div>
                            <h2 class="text-sm font-bold text-gray-900">Upload Galeri Baru</h2>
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
                        <span class="text-sm shadow-black/20 drop-shadow-md">{{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                    </button>
                </div>
            </Teleport>
            
            <ImageEditorModal 
                :show="showImageEditor" 
                :image-url="editingImageUrl"
                @close="showImageEditor = false"
                @save="handleEditorSave"
            />
        </template>
    </div>
</template>
