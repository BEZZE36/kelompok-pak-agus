<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import AdminToast from '@/components/Admin/AdminToast.vue';
import ImageEditorModal from '@/components/Admin/ImageEditorModal.vue';
import TinyMceEditor from '@/components/Admin/TinyMceEditor.vue';
import PremiumDropdown from '@/components/Admin/PremiumDropdown.vue';
import { usePageLoading } from '@/composables/usePageLoading';
import { gsap } from 'gsap';
import { 
    Image, Save, Loader2, ArrowLeft, Sparkles, X, Upload, 
    AlertCircle, Edit, MapPin, Calendar, Tag, Folder, Play, Plus, Eye, Trash2
} from '@/components/Icons';
import { useAuthStore } from '@/stores/auth';

const router = useRouter();
const route = useRoute();
const { startLoading, finishLoading, queueAnimation } = usePageLoading();
const authStore = useAuthStore();

// Form data
const form = ref({
    title: '',
    gallery_category_id: '',
    location: '',
    description: '',
    capture_date: '',
    destination_id: '',
    tags: [],
    is_active: true,
    is_featured: false,
    cover_image: null,
    images: [],
    video_urls: []
});

// Existing data
const existingMedia = ref([]);
const replacedImages = ref(new Map()); // Track edited existing images

// Reference data
const categories = ref([]);
const destinations = ref([]);

// UI State
const loading = ref(true);
const saving = ref(false);
const error = ref(null);
const toast = ref(null);

// Image handling
const coverPreview = ref(null);
const existingCoverUrl = ref(null);
const galleryPreviews = ref([]);
const coverInput = ref(null);
const galleryInput = ref(null);

// Image Editor
const showImageEditor = ref(false);
const editingImageSrc = ref('');
const editingImageType = ref(''); // 'cover', 'gallery', 'existing'
const editingGalleryIndex = ref(-1);
const editingExistingId = ref(null);

// Tags & Video
const tagInput = ref('');
const newVideoUrl = ref('');

// GSAP Context
let ctx;

// Validation
const touched = ref({});
const validationRules = {
    title: (v) => !!v?.trim() || 'Judul wajib diisi'
};

const fieldErrors = computed(() => {
    const errors = {};
    for (const [field, rule] of Object.entries(validationRules)) {
        const result = rule(form.value[field]);
        if (result !== true && touched.value[field]) {
            errors[field] = result;
        }
    }
    return errors;
});

const isFormValid = computed(() => {
    for (const [field, rule] of Object.entries(validationRules)) {
        if (rule(form.value[field]) !== true) return false;
    }
    // Must have cover (existing or new)
    if (!form.value.cover_image && !existingCoverUrl.value) return false;
    return true;
});

const markTouched = (field) => { touched.value[field] = true; };

// Fetch data
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    startLoading();
    
    try {
        const galleryId = route.params.id;
        const response = await fetch(`/admin/gallery/api/${galleryId}/edit`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Failed to fetch gallery');
        
        const data = await response.json();
        const gallery = data.gallery;
        
        // Populate form
        form.value.title = gallery.title || '';
        form.value.gallery_category_id = gallery.gallery_category_id || '';
        form.value.location = gallery.location || '';
        form.value.description = gallery.description || '';
        form.value.capture_date = gallery.capture_date || '';
        form.value.destination_id = gallery.destination_id || '';
        form.value.tags = gallery.tags || [];
        form.value.is_active = gallery.is_active ?? true;
        form.value.is_featured = gallery.is_featured ?? false;
        form.value.video_urls = gallery.video_urls || [];
        
        // Existing cover and media
        existingCoverUrl.value = gallery.cover_url;
        coverPreview.value = gallery.cover_url;
        existingMedia.value = gallery.media?.filter(m => m.type === 'image') || [];
        
        // Reference data
        destinations.value = data.destinations || [];
        categories.value = data.categories || [];
    } catch (err) {
        console.error('Error fetching data:', err);
        error.value = err.message;
    } finally {
        loading.value = false;
        finishLoading();
        queueAnimation(() => animateElements());
    }
};

// Animations
const animateElements = () => {
    if (ctx) ctx.revert();
    ctx = gsap.context(() => {
        gsap.fromTo('.form-card', 
            { opacity: 0, y: 20, scale: 0.98 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.5)' }
        );
        gsap.fromTo('.sidebar-card', 
            { opacity: 0, x: 20 }, 
            { opacity: 1, x: 0, duration: 0.5, delay: 0.2, stagger: 0.1, ease: 'power2.out' }
        );
    });
};

onMounted(() => { 
    if (!authStore.hasPermission('manage-gallery')) {
        router.replace('/admin/gallery');
        setTimeout(() => alert('Anda tidak memiliki izin untuk halaman ini'), 300);
        return;
    }
    fetchData(); 
});
onBeforeUnmount(() => { if (ctx) ctx.revert(); });

// Computed options
const categoryOptions = computed(() =>
    categories.value.map(cat => ({ value: cat.id, label: cat.name }))
);
const destinationOptions = computed(() =>
    destinations.value.map(dest => ({ value: dest.id, label: dest.name }))
);

// Image handling
const handleCoverChange = (e) => {
    const file = e.target.files?.[0];
    if (file) {
        form.value.cover_image = file;
        coverPreview.value = URL.createObjectURL(file);
    }
};

const handleGalleryChange = (e) => {
    const files = Array.from(e.target.files || []);
    files.forEach(file => {
        form.value.images.push(file);
        galleryPreviews.value.push(URL.createObjectURL(file));
    });
};

const removeCoverImage = () => {
    form.value.cover_image = null;
    coverPreview.value = existingCoverUrl.value; // Revert to existing
    if (coverInput.value) coverInput.value.value = '';
};

const removeNewGalleryImage = (index) => {
    form.value.images.splice(index, 1);
    galleryPreviews.value.splice(index, 1);
};

const deleteExistingMedia = async (media) => {
    if (!confirm('Hapus gambar ini?')) return;
    try {
        const response = await fetch(`/admin/gallery-media/${media.id}`, {
            method: 'DELETE',
            headers: { 
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });
        
        if (response.ok) {
            existingMedia.value = existingMedia.value.filter(m => m.id !== media.id);
            toast.value?.deleted('Gambar berhasil dihapus');
        }
    } catch (err) {
        toast.value?.error('Gagal menghapus gambar');
    }
};

// Image Editor
const openCoverEditor = () => {
    if (coverPreview.value) {
        editingImageSrc.value = coverPreview.value;
        editingImageType.value = 'cover';
        editingGalleryIndex.value = -1;
        editingExistingId.value = null;
        showImageEditor.value = true;
    }
};

const openNewGalleryEditor = (index) => {
    editingImageSrc.value = galleryPreviews.value[index];
    editingImageType.value = 'gallery';
    editingGalleryIndex.value = index;
    editingExistingId.value = null;
    showImageEditor.value = true;
};

const openExistingMediaEditor = (media) => {
    editingImageSrc.value = media.file_url;
    editingImageType.value = 'existing';
    editingGalleryIndex.value = -1;
    editingExistingId.value = media.id;
    showImageEditor.value = true;
};

const handleEditorSave = async (dataUrl) => {
    const blob = await (await fetch(dataUrl)).blob();
    const file = new File([blob], 'edited.jpg', { type: 'image/jpeg' });
    
    if (editingImageType.value === 'cover') {
        form.value.cover_image = file;
        coverPreview.value = dataUrl;
    } else if (editingImageType.value === 'gallery') {
        form.value.images[editingGalleryIndex.value] = file;
        galleryPreviews.value[editingGalleryIndex.value] = dataUrl;
    } else if (editingImageType.value === 'existing') {
        // Mark existing as replaced
        const media = existingMedia.value.find(m => m.id === editingExistingId.value);
        if (media) {
            media.file_url = dataUrl;
            media._is_replaced = true;
        }
        replacedImages.value.set(editingExistingId.value, file);
    }
    showImageEditor.value = false;
};

// Tags
const addTag = () => {
    const tag = tagInput.value.trim();
    if (tag && !form.value.tags.includes(tag)) {
        form.value.tags.push(tag);
        tagInput.value = '';
    }
};

const removeTag = (index) => {
    form.value.tags.splice(index, 1);
};

// Video URLs
const addVideoUrl = () => {
    const url = newVideoUrl.value.trim();
    if (url && !form.value.video_urls.includes(url)) {
        form.value.video_urls.push(url);
        newVideoUrl.value = '';
    }
};

const removeVideoUrl = (index) => {
    form.value.video_urls.splice(index, 1);
};

// Drag and Drop
const handleCoverDrop = (e) => {
    e.preventDefault();
    const file = e.dataTransfer?.files?.[0];
    if (file && file.type.startsWith('image/')) {
        form.value.cover_image = file;
        coverPreview.value = URL.createObjectURL(file);
    }
};

const handleGalleryDrop = (e) => {
    e.preventDefault();
    const files = Array.from(e.dataTransfer?.files || []).filter(f => f.type.startsWith('image/'));
    files.forEach(file => {
        form.value.images.push(file);
        galleryPreviews.value.push(URL.createObjectURL(file));
    });
};

// Submit
const submit = async () => {
    Object.keys(validationRules).forEach(markTouched);
    if (!isFormValid.value) {
        toast.value?.error('Mohon lengkapi semua field yang wajib diisi');
        return;
    }

    saving.value = true;
    try {
        // First, delete and replace edited existing media
        for (const [mediaId, file] of replacedImages.value) {
            await fetch(`/admin/gallery-media/${mediaId}`, {
                method: 'DELETE',
                headers: { 
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'include'
            });
            form.value.images.push(file);
        }

        const formData = new FormData();
        formData.append('_method', 'PUT');
        formData.append('title', form.value.title);
        if (form.value.gallery_category_id) formData.append('gallery_category_id', form.value.gallery_category_id);
        if (form.value.location) formData.append('location', form.value.location);
        if (form.value.description) formData.append('description', form.value.description);
        if (form.value.capture_date) formData.append('capture_date', form.value.capture_date);
        if (form.value.destination_id) formData.append('destination_id', form.value.destination_id);
        if (form.value.tags.length) formData.append('tags', JSON.stringify(form.value.tags));
        formData.append('is_active', form.value.is_active ? '1' : '0');
        formData.append('is_featured', form.value.is_featured ? '1' : '0');
        
        if (form.value.cover_image) formData.append('cover_image', form.value.cover_image);
        form.value.images.forEach((img, i) => formData.append(`images[${i}]`, img));
        
        if (form.value.video_urls.length) {
            form.value.video_urls.forEach((url, i) => formData.append(`video_urls[${i}]`, url));
        }

        const galleryId = route.params.id;
        const response = await fetch(`/admin/gallery/${galleryId}`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: formData
        });

        const result = await response.json();
        
        if (!response.ok) {
            throw new Error(result.message || 'Gagal menyimpan album');
        }

        sessionStorage.setItem('flash_toast', JSON.stringify({ type: 'updated', message: 'Album berhasil diperbarui' }));
        router.push('/admin/gallery');
    } catch (err) {
        console.error('Submit error:', err);
        toast.value?.error(err.message || 'Terjadi kesalahan saat menyimpan');
    } finally {
        saving.value = false;
    }
};
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Premium Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-violet-600 via-purple-600 to-fuchsia-600 p-6 shadow-2xl">
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute top-10 right-40 w-32 h-32 bg-fuchsia-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 0.5s"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>
            </div>
            
            <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                        <div class="relative flex h-12 w-12 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                            <Edit class="h-6 w-6 text-white" />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Edit Album</h1>
                            <Sparkles class="w-4 h-4 text-amber-400" />
                        </div>
                        <p class="text-purple-100/80 text-xs">Perbarui informasi album galeri</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-2">
                    <RouterLink 
                        to="/admin/gallery"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 backdrop-blur-xl text-white text-xs font-semibold hover:bg-white/20 transition-all ring-1 ring-white/20"
                    >
                        <ArrowLeft class="w-4 h-4" />
                        <span>Kembali</span>
                    </RouterLink>
                    <RouterLink 
                        :to="`/admin/gallery/${route.params.id}`"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 backdrop-blur-xl text-white text-xs font-semibold hover:bg-white/20 transition-all ring-1 ring-white/20"
                    >
                        <Eye class="w-4 h-4" />
                        <span>Lihat</span>
                    </RouterLink>
                </div>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-20">
            <div class="flex flex-col items-center gap-4">
                <Loader2 class="w-10 h-10 text-violet-500 animate-spin" />
                <p class="text-xs text-gray-500">Memuat data album...</p>
            </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="rounded-2xl bg-white shadow-lg border border-red-100 p-8 text-center">
            <div class="flex flex-col items-center">
                <AlertCircle class="w-12 h-12 text-red-500 mb-4" />
                <p class="text-sm font-semibold text-gray-900 mb-2">Gagal Memuat Data</p>
                <p class="text-xs text-gray-500 mb-4">{{ error }}</p>
                <button @click="fetchData" class="px-4 py-2 bg-violet-500 text-white rounded-xl text-xs font-semibold hover:bg-violet-600 transition-colors">
                    Coba Lagi
                </button>
            </div>
        </div>

        <!-- Form -->
        <form v-else @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-5">
                <!-- Basic Info -->
                <div class="form-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <Image class="w-4 h-4 text-violet-500" />
                        Informasi Dasar
                    </h3>
                    
                    <div class="space-y-4">
                        <!-- Title -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Judul Album <span class="text-red-500">*</span></label>
                            <input 
                                v-model="form.title" 
                                @blur="markTouched('title')"
                                type="text" 
                                class="w-full px-4 py-2.5 text-sm rounded-xl border-2 bg-gray-50/50 outline-none transition-all duration-300"
                                :class="[fieldErrors.title ? 'border-red-300 focus:border-red-500 focus:ring-4 focus:ring-red-500/20' : 'border-gray-200 focus:border-violet-500 focus:ring-4 focus:ring-violet-500/20 focus:bg-white']"
                                placeholder="Masukkan judul album"
                            >
                            <p v-if="fieldErrors.title" class="mt-1 text-xs text-red-500 flex items-center gap-1">
                                <AlertCircle class="w-3 h-3" />{{ fieldErrors.title }}
                            </p>
                        </div>

                        <!-- Category & Location -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    <span class="flex items-center gap-1"><Folder class="w-3 h-3" />Kategori</span>
                                </label>
                                <PremiumDropdown
                                    v-model="form.gallery_category_id"
                                    :options="categoryOptions"
                                    placeholder="Pilih Kategori"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    <span class="flex items-center gap-1"><MapPin class="w-3 h-3" />Lokasi</span>
                                </label>
                                <input v-model="form.location" type="text" class="w-full px-4 py-2.5 text-sm rounded-xl border-2 border-gray-200 bg-gray-50/50 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-500/20 focus:bg-white transition-all" placeholder="Lokasi pengambilan foto">
                            </div>
                        </div>

                        <!-- Destination & Date -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Destinasi Terkait</label>
                                <PremiumDropdown
                                    v-model="form.destination_id"
                                    :options="destinationOptions"
                                    placeholder="Pilih Destinasi"
                                    searchable
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    <span class="flex items-center gap-1"><Calendar class="w-3 h-3" />Tanggal Pengambilan</span>
                                </label>
                                <input v-model="form.capture_date" type="date" class="w-full px-4 py-2.5 text-sm rounded-xl border-2 border-gray-200 bg-gray-50/50 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-500/20 focus:bg-white transition-all">
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Deskripsi</label>
                            <TinyMceEditor v-model="form.description" :config="{ height: 200, placeholder: 'Deskripsi album...' }" />
                        </div>
                    </div>
                </div>

                <!-- Cover Image -->
                <div class="form-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <Image class="w-4 h-4 text-violet-500" />
                        Gambar Cover
                    </h3>
                    
                    <div v-if="coverPreview" class="relative group">
                        <img :src="coverPreview" class="w-full aspect-video object-cover rounded-2xl shadow-lg">
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-colors rounded-2xl flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100">
                            <button type="button" @click="openCoverEditor" class="p-2.5 bg-white rounded-xl shadow-lg hover:bg-gray-50 transition-all">
                                <Edit class="w-5 h-5 text-gray-700" />
                            </button>
                            <button type="button" @click="coverInput?.click()" class="p-2.5 bg-white rounded-xl shadow-lg hover:bg-gray-50 transition-all">
                                <Upload class="w-5 h-5 text-violet-600" />
                            </button>
                        </div>
                    </div>
                    
                    <div 
                        v-else
                        @drop="handleCoverDrop"
                        @dragover.prevent
                        @click="coverInput?.click()"
                        class="border-2 border-dashed border-gray-300 rounded-2xl p-8 text-center cursor-pointer hover:border-violet-400 hover:bg-violet-50/30 transition-all duration-300"
                    >
                        <div class="flex flex-col items-center">
                            <Upload class="w-8 h-8 text-gray-400 mb-2" />
                            <p class="text-sm font-semibold text-gray-700">Upload Gambar Cover</p>
                            <p class="text-xs text-gray-400">Drag & drop atau klik untuk memilih</p>
                        </div>
                    </div>
                    
                    <input ref="coverInput" type="file" accept="image/*" @change="handleCoverChange" class="hidden">
                </div>

                <!-- Existing Media -->
                <div v-if="existingMedia.length" class="form-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <Image class="w-4 h-4 text-violet-500" />
                        Gambar Tersimpan
                        <span class="ml-auto text-[10px] font-medium text-gray-400">{{ existingMedia.length }} gambar</span>
                    </h3>
                    
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2">
                        <div 
                            v-for="media in existingMedia" 
                            :key="media.id" 
                            class="aspect-square rounded-xl overflow-hidden relative group"
                            :class="{ 'ring-2 ring-violet-500': media._is_replaced }"
                        >
                            <img :src="media.file_url" class="w-full h-full object-cover">
                            <div v-if="media._is_replaced" class="absolute top-1 left-1 px-1.5 py-0.5 bg-violet-500 text-white text-[8px] font-bold rounded">
                                Diedit
                            </div>
                            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-colors flex items-center justify-center gap-1 opacity-0 group-hover:opacity-100">
                                <button type="button" @click="openExistingMediaEditor(media)" class="p-1.5 bg-white rounded-lg shadow hover:bg-gray-50">
                                    <Edit class="w-3.5 h-3.5 text-gray-700" />
                                </button>
                                <button type="button" @click="deleteExistingMedia(media)" class="p-1.5 bg-white rounded-lg shadow hover:bg-gray-50">
                                    <Trash2 class="w-3.5 h-3.5 text-red-500" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- New Gallery Images -->
                <div class="form-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <Plus class="w-4 h-4 text-violet-500" />
                        Tambah Gambar Baru
                        <span class="ml-auto text-[10px] font-medium text-gray-400">{{ galleryPreviews.length }} gambar baru</span>
                    </h3>
                    
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2 mb-4">
                        <div 
                            v-for="(preview, index) in galleryPreviews" 
                            :key="index" 
                            class="aspect-square rounded-xl overflow-hidden relative group"
                        >
                            <img :src="preview" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-colors flex items-center justify-center gap-1 opacity-0 group-hover:opacity-100">
                                <button type="button" @click="openNewGalleryEditor(index)" class="p-1.5 bg-white rounded-lg shadow hover:bg-gray-50">
                                    <Edit class="w-3.5 h-3.5 text-gray-700" />
                                </button>
                                <button type="button" @click="removeNewGalleryImage(index)" class="p-1.5 bg-white rounded-lg shadow hover:bg-gray-50">
                                    <X class="w-3.5 h-3.5 text-red-500" />
                                </button>
                            </div>
                        </div>
                        
                        <div 
                            @drop="handleGalleryDrop"
                            @dragover.prevent
                            @click="galleryInput?.click()"
                            class="aspect-square rounded-xl border-2 border-dashed border-gray-300 flex items-center justify-center cursor-pointer hover:border-violet-400 hover:bg-violet-50/30 transition-all"
                        >
                            <Plus class="w-6 h-6 text-gray-400" />
                        </div>
                    </div>
                    
                    <input ref="galleryInput" type="file" accept="image/*" multiple @change="handleGalleryChange" class="hidden">
                </div>

                <!-- Video URLs -->
                <div class="form-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <Play class="w-4 h-4 text-red-500" />
                        Video YouTube
                    </h3>
                    
                    <div class="flex gap-2 mb-4">
                        <input 
                            v-model="newVideoUrl" 
                            @keyup.enter="addVideoUrl"
                            type="text" 
                            class="flex-1 px-4 py-2.5 text-sm rounded-xl border-2 border-gray-200 bg-gray-50/50 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-500/20 focus:bg-white transition-all"
                            placeholder="URL video YouTube"
                        >
                        <button type="button" @click="addVideoUrl" class="px-4 py-2.5 bg-gradient-to-r from-violet-500 to-purple-600 text-white rounded-xl text-sm font-semibold hover:shadow-lg transition-all">
                            <Plus class="w-4 h-4" />
                        </button>
                    </div>
                    
                    <div v-if="form.video_urls.length" class="space-y-2">
                        <div v-for="(url, index) in form.video_urls" :key="index" class="flex items-center gap-2 p-2 bg-gray-50 rounded-xl">
                            <Play class="w-4 h-4 text-red-500 flex-shrink-0" />
                            <span class="flex-1 text-xs text-gray-600 truncate">{{ url }}</span>
                            <button type="button" @click="removeVideoUrl(index)" class="p-1 hover:bg-gray-200 rounded-lg transition-colors">
                                <X class="w-4 h-4 text-gray-400" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-5">
                <!-- Status -->
                <div class="sidebar-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5">Status Publikasi</h3>
                    
                    <div class="space-y-4">
                        <label class="flex items-center justify-between p-3 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100 transition-colors">
                            <span class="text-xs font-medium text-gray-700">Aktif</span>
                            <input type="checkbox" v-model="form.is_active" class="w-5 h-5 rounded-lg border-2 border-gray-300 text-violet-600 focus:ring-violet-500 cursor-pointer">
                        </label>
                        <label class="flex items-center justify-between p-3 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100 transition-colors">
                            <span class="text-xs font-medium text-gray-700">Unggulan</span>
                            <input type="checkbox" v-model="form.is_featured" class="w-5 h-5 rounded-lg border-2 border-gray-300 text-amber-500 focus:ring-amber-500 cursor-pointer">
                        </label>
                    </div>
                </div>

                <!-- Tags -->
                <div class="sidebar-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <Tag class="w-4 h-4 text-violet-500" />
                        Tags
                    </h3>
                    
                    <div class="flex gap-2 mb-3">
                        <input 
                            v-model="tagInput" 
                            @keyup.enter="addTag"
                            type="text" 
                            class="flex-1 px-3 py-2 text-sm rounded-xl border-2 border-gray-200 bg-gray-50/50 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-500/20 focus:bg-white transition-all"
                            placeholder="Tambah tag..."
                        >
                        <button type="button" @click="addTag" class="px-3 py-2 bg-violet-100 text-violet-700 rounded-xl hover:bg-violet-200 transition-colors">
                            <Plus class="w-4 h-4" />
                        </button>
                    </div>
                    
                    <div v-if="form.tags.length" class="flex flex-wrap gap-1.5">
                        <span 
                            v-for="(tag, index) in form.tags" 
                            :key="tag" 
                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-violet-100 text-violet-700 rounded-full text-[10px] font-medium"
                        >
                            {{ tag }}
                            <button type="button" @click="removeTag(index)" class="hover:bg-violet-200 rounded-full p-0.5">
                                <X class="w-3 h-3" />
                            </button>
                        </span>
                    </div>
                    <p v-else class="text-xs text-gray-400">Belum ada tag</p>
                </div>

                <!-- Save Button (Visible) -->
                <button 
                    type="submit"
                    :disabled="saving"
                    class="w-full py-3 rounded-xl bg-gradient-to-r from-violet-500 to-purple-600 text-white text-sm font-bold shadow-lg shadow-violet-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <Loader2 v-if="saving" class="w-4 h-4 animate-spin" />
                    <Save v-else class="w-4 h-4" />
                    {{ saving ? 'Menyimpan...' : 'Simpan Perubahan' }}
                </button>
            </div>
        </form>

        <!-- Floating Save Button -->
        <Teleport to="body">
            <div class="fixed bottom-6 right-6 z-50 lg:hidden">
                <button 
                    @click="submit"
                    :disabled="saving"
                    class="p-4 rounded-2xl bg-gradient-to-r from-violet-500 to-purple-600 text-white shadow-xl shadow-violet-500/40 hover:shadow-2xl hover:scale-105 transition-all duration-300"
                >
                    <Loader2 v-if="saving" class="w-6 h-6 animate-spin" />
                    <Save v-else class="w-6 h-6" />
                </button>
            </div>
        </Teleport>

        <!-- Image Editor Modal -->
        <ImageEditorModal 
            :show="showImageEditor" :image-url="editingImageSrc" 
            @save="handleEditorSave" 
            @close="showImageEditor = false" 
        />
        
        <!-- Toast -->
        <AdminToast ref="toast" />
    </div>
</template>
