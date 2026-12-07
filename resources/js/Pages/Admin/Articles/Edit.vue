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
    FileText, ArrowLeft, Save, Image, Type, AlignLeft, Star, Eye, 
    User, Loader2, Sparkles, AlertCircle, Edit, X, Upload 
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();
const { startLoading, finishLoading, queueAnimation } = usePageLoading();

// Form data
const form = ref({
    title: '',
    excerpt: '',
    content: '',
    featured_image: null,
    category: 'wisata',
    author_name: '',
    is_featured: false,
    is_published: false
});

// Reference data
const categories = ref({});
const loading = ref(true);
const saving = ref(false);
const error = ref(null);
const toast = ref(null);

// Image handling
const imagePreview = ref(null);
const existingImageUrl = ref(null);
const imageInput = ref(null);

// Image Editor
const showImageEditor = ref(false);
const editingImageSrc = ref('');

// GSAP Context
let ctx;

// Validation
const touched = ref({});
const validationRules = {
    title: (v) => !!v?.trim() || 'Judul wajib diisi',
    content: (v) => !!v?.trim() || 'Konten wajib diisi'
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
    // Must have image (existing or new)
    if (!form.value.featured_image && !existingImageUrl.value) return false;
    return true;
});

const markTouched = (field) => { touched.value[field] = true; };

// Computed options for PremiumDropdown
const categoryOptions = computed(() => 
    Object.entries(categories.value).map(([key, label]) => ({ value: key, label }))
);

// Fetch data
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    startLoading();
    
    try {
        const articleId = route.params.id;
        const response = await fetch(`/admin/articles/api/${articleId}/edit`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        
        if (!response.ok) throw new Error('Failed to fetch article');
        
        const data = await response.json();
        const article = data.article;
        
        // Populate form
        form.value.title = article.title || '';
        form.value.excerpt = article.excerpt || '';
        form.value.content = article.content || '';
        form.value.category = article.category || 'wisata';
        form.value.author_name = article.author_name || '';
        form.value.is_featured = article.is_featured || false;
        form.value.is_published = article.is_published || false;
        
        // Existing image
        existingImageUrl.value = article.image_url;
        imagePreview.value = article.image_url;
        
        // Categories
        categories.value = data.categories || {};
    } catch (err) {
        console.error(err);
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

onMounted(() => { fetchData(); });
onBeforeUnmount(() => { if (ctx) ctx.revert(); });

// Image handling
const handleImageChange = (e) => {
    const file = e.target.files?.[0];
    if (file) {
        form.value.featured_image = file;
        imagePreview.value = URL.createObjectURL(file);
    }
};

// Image Editor
const openImageEditor = () => {
    if (imagePreview.value) {
        editingImageSrc.value = imagePreview.value;
        showImageEditor.value = true;
    }
};

const handleEditorSave = async (dataUrl) => {
    const blob = await (await fetch(dataUrl)).blob();
    const file = new File([blob], 'edited.jpg', { type: 'image/jpeg' });
    form.value.featured_image = file;
    imagePreview.value = dataUrl;
    showImageEditor.value = false;
};

// Drag and Drop
const handleDrop = (e) => {
    e.preventDefault();
    const file = e.dataTransfer?.files?.[0];
    if (file && file.type.startsWith('image/')) {
        form.value.featured_image = file;
        imagePreview.value = URL.createObjectURL(file);
    }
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
        const formData = new FormData();
        formData.append('_method', 'PUT');
        formData.append('title', form.value.title);
        formData.append('excerpt', form.value.excerpt || '');
        formData.append('content', form.value.content);
        formData.append('category', form.value.category);
        formData.append('author_name', form.value.author_name || '');
        formData.append('is_featured', form.value.is_featured ? '1' : '0');
        formData.append('is_published', form.value.is_published ? '1' : '0');
        if (form.value.featured_image) formData.append('featured_image', form.value.featured_image);

        const articleId = route.params.id;
        const response = await fetch(`/admin/articles/${articleId}`, {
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
            throw new Error(result.message || 'Gagal menyimpan artikel');
        }

        sessionStorage.setItem('flash_toast', JSON.stringify({ type: 'updated', message: 'Artikel berhasil diperbarui' }));
        router.push('/admin/articles');
    } catch (err) {
        console.error(err);
        toast.value?.error(err.message || 'Terjadi kesalahan');
    } finally {
        saving.value = false;
    }
};
</script>

<template>
    <div class="min-h-screen space-y-5">
        <!-- Premium Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-rose-500 via-pink-500 to-fuchsia-500 p-6 shadow-2xl">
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
                            <h1 class="text-xl font-bold text-white tracking-tight drop-shadow-lg">Edit Artikel</h1>
                            <Sparkles class="w-4 h-4 text-amber-400" />
                        </div>
                        <p class="text-pink-100/80 text-xs line-clamp-1">{{ form.title || 'Memuat...' }}</p>
                    </div>
                </div>
                
                <RouterLink 
                    to="/admin/articles"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 backdrop-blur-xl text-white text-xs font-semibold hover:bg-white/20 transition-all ring-1 ring-white/20"
                >
                    <ArrowLeft class="w-4 h-4" />
                    <span>Kembali</span>
                </RouterLink>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-20">
            <div class="flex flex-col items-center gap-4">
                <Loader2 class="w-10 h-10 text-rose-500 animate-spin" />
                <p class="text-xs text-gray-500">Memuat data artikel...</p>
            </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="rounded-2xl bg-white shadow-lg border border-red-100 p-8 text-center">
            <div class="flex flex-col items-center">
                <AlertCircle class="w-12 h-12 text-red-500 mb-4" />
                <p class="text-sm font-semibold text-gray-900 mb-2">Gagal Memuat Data</p>
                <p class="text-xs text-gray-500 mb-4">{{ error }}</p>
                <button @click="fetchData" class="px-4 py-2 bg-rose-500 text-white rounded-xl text-xs font-semibold hover:bg-rose-600 transition-colors">
                    Coba Lagi
                </button>
            </div>
        </div>

        <!-- Form -->
        <form v-else @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-5">
                <!-- Title & Excerpt -->
                <div class="form-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <Type class="w-4 h-4 text-rose-500" />
                        Judul & Ringkasan
                    </h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Judul Artikel <span class="text-red-500">*</span></label>
                            <input 
                                v-model="form.title" 
                                @blur="markTouched('title')"
                                type="text" 
                                class="w-full px-4 py-2.5 text-sm rounded-xl border-2 bg-gray-50/50 outline-none transition-all duration-300"
                                :class="[fieldErrors.title ? 'border-red-300 focus:border-red-500 focus:ring-4 focus:ring-red-500/20' : 'border-gray-200 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/20 focus:bg-white']"
                                placeholder="Masukkan judul artikel..."
                            >
                            <p v-if="fieldErrors.title" class="mt-1 text-xs text-red-500 flex items-center gap-1">
                                <AlertCircle class="w-3 h-3" />{{ fieldErrors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Ringkasan/Excerpt</label>
                            <textarea 
                                v-model="form.excerpt" 
                                rows="3" 
                                class="w-full px-4 py-2.5 text-sm rounded-xl border-2 border-gray-200 bg-gray-50/50 outline-none focus:border-rose-500 focus:ring-4 focus:ring-rose-500/20 focus:bg-white transition-all"
                                placeholder="Ringkasan singkat artikel..."
                            ></textarea>
                        </div>
                    </div>
                </div>

                <!-- Content -->
                <div class="form-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <AlignLeft class="w-4 h-4 text-rose-500" />
                        Konten Artikel <span class="text-red-500">*</span>
                    </h3>
                    <TinyMceEditor v-model="form.content" id="article-content-edit" :height="400" placeholder="Tulis konten artikel..." />
                    <p v-if="fieldErrors.content && touched.content" class="mt-2 text-xs text-red-500 flex items-center gap-1">
                        <AlertCircle class="w-3 h-3" />{{ fieldErrors.content }}
                    </p>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-5">
                <!-- Featured Image -->
                <div class="sidebar-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <Image class="w-4 h-4 text-rose-500" />
                        Gambar Utama
                    </h3>
                    
                    <div v-if="imagePreview" class="relative group mb-4">
                        <img :src="imagePreview" class="w-full aspect-video object-cover rounded-xl shadow-lg">
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-colors rounded-xl flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100">
                            <button type="button" @click="openImageEditor" class="p-2.5 bg-white rounded-xl shadow-lg hover:bg-gray-50 transition-all">
                                <Edit class="w-5 h-5 text-gray-700" />
                            </button>
                            <button type="button" @click="imageInput?.click()" class="p-2.5 bg-white rounded-xl shadow-lg hover:bg-gray-50 transition-all">
                                <Upload class="w-5 h-5 text-rose-600" />
                            </button>
                        </div>
                    </div>
                    
                    <div 
                        v-else
                        @drop="handleDrop"
                        @dragover.prevent
                        @click="imageInput?.click()"
                        class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center cursor-pointer hover:border-rose-400 hover:bg-rose-50/30 transition-all duration-300"
                    >
                        <Upload class="w-8 h-8 text-gray-400 mx-auto mb-2" />
                        <p class="text-xs font-semibold text-gray-700">Upload Gambar</p>
                        <p class="text-[10px] text-gray-400">Drag & drop atau klik</p>
                    </div>
                    
                    <input ref="imageInput" type="file" accept="image/*" @change="handleImageChange" class="hidden">
                </div>

                <!-- Settings -->
                <div class="sidebar-card rounded-2xl bg-white shadow-lg border border-gray-100 p-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-5">Pengaturan</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Kategori <span class="text-red-500">*</span></label>
                            <PremiumDropdown
                                v-model="form.category"
                                :options="categoryOptions"
                                placeholder="Pilih kategori..."
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5 flex items-center gap-1">
                                <User class="w-3 h-3" />Penulis
                            </label>
                            <input v-model="form.author_name" type="text" class="w-full px-4 py-2.5 text-sm rounded-xl border-2 border-gray-200 bg-gray-50/50 outline-none focus:border-rose-500 focus:ring-4 focus:ring-rose-500/20 focus:bg-white transition-all" placeholder="Nama penulis...">
                        </div>

                        <label class="flex items-center justify-between p-3 bg-amber-50 rounded-xl cursor-pointer hover:bg-amber-100 transition-colors">
                            <span class="text-xs font-medium text-amber-700 flex items-center gap-2">
                                <Star class="w-4 h-4" />Artikel Unggulan
                            </span>
                            <input type="checkbox" v-model="form.is_featured" class="w-5 h-5 rounded-lg border-2 border-amber-300 text-amber-500 focus:ring-amber-500 cursor-pointer">
                        </label>

                        <label class="flex items-center justify-between p-3 bg-emerald-50 rounded-xl cursor-pointer hover:bg-emerald-100 transition-colors">
                            <span class="text-xs font-medium text-emerald-700 flex items-center gap-2">
                                <Eye class="w-4 h-4" />Publikasikan
                            </span>
                            <input type="checkbox" v-model="form.is_published" class="w-5 h-5 rounded-lg border-2 border-emerald-300 text-emerald-500 focus:ring-emerald-500 cursor-pointer">
                        </label>
                    </div>
                </div>

                <!-- Save Button -->
                <button 
                    type="submit"
                    :disabled="saving"
                    class="w-full py-3 rounded-xl bg-gradient-to-r from-rose-500 to-pink-600 text-white text-sm font-bold shadow-lg shadow-rose-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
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
                    class="p-4 rounded-2xl bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-xl shadow-rose-500/40 hover:shadow-2xl hover:scale-105 transition-all duration-300"
                >
                    <Loader2 v-if="saving" class="w-6 h-6 animate-spin" />
                    <Save v-else class="w-6 h-6" />
                </button>
            </div>
        </Teleport>

        <!-- Image Editor Modal -->
        <ImageEditorModal 
            :show="showImageEditor" 
            :image-url="editingImageSrc" 
            @save="handleEditorSave" 
            @close="showImageEditor = false" 
        />
        
        <!-- Toast -->
        <AdminToast ref="toast" />
    </div>
</template>
