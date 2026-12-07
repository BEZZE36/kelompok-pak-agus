<script setup>
/**
 * Admin Destinations Edit
 * Redesigned to the TNLL design system: AdminPageShell + PageHeader +
 * FormSection + shared form controls. All fetch/field/validation/permission
 * logic is preserved, including google_maps_embed/mapPreviewUrl, image
 * upload/replace flows, categories, and visibility toggles.
 */
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import TinyMceEditor from '@/components/Admin/TinyMceEditor.vue';
import ImageEditorModal from '@/components/Admin/ImageEditorModal.vue';
import AdminToast from '@/components/Admin/AdminToast.vue';
import { useAuthStore } from '@/stores/auth';
import {
    AdminPageShell, PageHeader, FormSection, AppCard, AppButton, AppIconButton,
    AppInput, AppTextarea, AppSelect, AppSwitch, Alert, ErrorState,
    ConfirmDialog, SkeletonState,
} from '@/components/UI';
import {
    ArrowLeft, MapPin, Save, Upload, X, Plus, Trash2, Clock, Pencil, Star,
} from '@/components/Icons';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();

// Toast
const toast = ref(null);

const destination = ref({});
const categories = ref([]);
const loading = ref(true);

// Computed category options
const categoryOptions = computed(() =>
    categories.value.map(cat => ({ value: cat.id, label: cat.name }))
);
const error = ref(null);

const daysOfWeek = [
    { key: 'senin', label: 'Senin' },
    { key: 'selasa', label: 'Selasa' },
    { key: 'rabu', label: 'Rabu' },
    { key: 'kamis', label: 'Kamis' },
    { key: 'jumat', label: 'Jumat' },
    { key: 'sabtu', label: 'Sabtu' },
    { key: 'minggu', label: 'Minggu' }
];

const defaultOperatingHours = () => daysOfWeek.reduce((acc, day) => {
    acc[day.key] = { active: true, open: '08:00', close: '17:00' };
    return acc;
}, {});

const form = ref({
    category_id: '',
    name: '', short_description: '', description: '', address: '', city: '', 
    operating_hours: defaultOperatingHours(),
    contact_phone: '', contact_email: '', latitude: '', longitude: '', google_maps_embed: '', 
    facilities: [], rules: [], parking_fees: [],
    is_active: true, is_featured: false, 
    // Visibility toggles
    show_operating_hours: true,
    show_facilities_rules: true,
    show_prices: true,
    show_parking_fees: true,
    cover_image: null, gallery_images: [], 
    prices: [{ ticket_type: '', price: '', priceDisplay: '', description: '' }],
    _method: 'PUT'
});

const processing = ref(false);
const errors = ref({});
const touched = ref({});

const validationRules = {
    name: { required: true, minLength: 3, maxLength: 255 },
    short_description: { required: true, maxLength: 255 },
    latitude: { required: true, numeric: true, min: -90, max: 90 },
    longitude: { required: true, numeric: true, min: -180, max: 180 },
    contact_email: { email: true },
    contact_phone: { required: true }
};

// Currency formatting helpers
const formatRupiah = (num) => {
    if (!num && num !== 0) return '';
    return 'Rp ' + Number(num).toLocaleString('id-ID');
};

// Time ago helper
const formatTimeAgo = (dateStr) => {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    const now = new Date();
    const diffMs = now - date;
    const diffSecs = Math.floor(diffMs / 1000);
    const diffMins = Math.floor(diffSecs / 60);
    const diffHours = Math.floor(diffMins / 60);
    const diffDays = Math.floor(diffHours / 24);
    
    if (diffSecs < 60) return 'Baru saja';
    if (diffMins < 60) return `${diffMins} menit yang lalu`;
    if (diffHours < 24) return `${diffHours} jam yang lalu`;
    if (diffDays < 7) return `${diffDays} hari yang lalu`;
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const parseRupiah = (str) => {
    if (!str) return '';
    return str.replace(/[^\d]/g, '');
};

const handlePriceInput = (e, price) => {
    const raw = parseRupiah(e.target.value);
    price.price = raw;
    price.priceDisplay = raw ? formatRupiah(raw) : '';
    e.target.value = price.priceDisplay;
};

const handleParkingPriceInput = (e, fee) => {
    const raw = parseRupiah(e.target.value);
    fee.price = raw;
    fee.priceDisplay = raw ? formatRupiah(raw) : '';
    e.target.value = fee.priceDisplay;
};

const formatPhoneNumber = (value) => {
    if (!value) return { formatted: '', digits: '' };
    let digits = value.replace(/\D/g, '');
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    else if (!digits.startsWith('62')) digits = '62' + digits;
    if (digits.length > 13) digits = digits.slice(0, 13);
    if (digits.length >= 3) {
        let formatted = '+' + digits.slice(0, 2);
        if (digits.length > 2) formatted += ' ' + digits.slice(2, 5);
        if (digits.length > 5) formatted += ' ' + digits.slice(5, 9);
        if (digits.length > 9) formatted += ' ' + digits.slice(9, 13);
        return { formatted, digits };
    }
    return { formatted: '+' + digits, digits };
};

const handlePhoneInput = (e) => {
    const result = formatPhoneNumber(e.target.value);
    form.value.contact_phone = result.formatted;
    e.target.value = result.formatted;
};

const validateField = (field, value) => {
    const rules = validationRules[field];
    if (!rules) return null;
    if (rules.required && (!value || value.toString().trim() === '')) return 'Wajib diisi';
    if (value) {
        if (rules.minLength && value.length < rules.minLength) return `Minimal ${rules.minLength} karakter`;
        if (rules.maxLength && value.length > rules.maxLength) return `Maksimal ${rules.maxLength} karakter`;
        if (rules.numeric && isNaN(parseFloat(value))) return 'Harus berupa angka';
        if (rules.min !== undefined && parseFloat(value) < rules.min) return `Minimal ${rules.min}`;
        if (rules.max !== undefined && parseFloat(value) > rules.max) return `Maksimal ${rules.max}`;
        if (rules.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return 'Format email tidak valid';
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
    if (!form.value.short_description || form.value.short_description.trim() === '') return false;
    if (!form.value.latitude || isNaN(parseFloat(form.value.latitude))) return false;
    if (!form.value.longitude || isNaN(parseFloat(form.value.longitude))) return false;
    if (!form.value.contact_phone || form.value.contact_phone.trim() === '') return false;
    if (!form.value.google_maps_embed || form.value.google_maps_embed.trim() === '') return false;
    return true;
});

const markTouched = (field) => { touched.value[field] = true; };

const parseOperatingHours = (val) => {
    if (!val) return defaultOperatingHours();
    if (typeof val === 'object' && !Array.isArray(val)) {
        const hours = defaultOperatingHours();
        daysOfWeek.forEach(day => {
            if (val[day.key]) hours[day.key] = { ...hours[day.key], ...val[day.key] };
        });
        return hours;
    }
    try {
        const parsed = JSON.parse(val);
        return parseOperatingHours(parsed);
    } catch {
        const hours = defaultOperatingHours();
        const match = val.match(/(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/);
        if (match) {
            daysOfWeek.forEach(day => { hours[day.key] = { active: true, open: match[1], close: match[2] }; });
        }
        return hours;
    }
};

const initializeForm = (dest) => {
    if (!dest) return;
    const parseJsonOrArray = (val) => {
        if (!val) return [];
        if (Array.isArray(val)) return val;
        try { return JSON.parse(val); } catch { return []; }
    };
    
    const parkingFees = parseJsonOrArray(dest.parking_fees).map(p => ({
        vehicle_type: p.vehicle_type || '', 
        price: p.price || '', 
        priceDisplay: p.price ? formatRupiah(p.price) : '',
        description: p.description || ''
    }));
    
    const prices = parseJsonOrArray(dest.prices);
    
    form.value = {
        category_id: dest.category_id || '',
        name: dest.name || '', 
        short_description: dest.short_description || '',
        description: dest.description || '', 
        address: dest.address || '', 
        city: dest.city || '',
        operating_hours: parseOperatingHours(dest.operating_hours),
        contact_phone: dest.contact_phone || '', 
        contact_email: dest.contact_email || '',
        latitude: dest.latitude || '', 
        longitude: dest.longitude || '',
        google_maps_embed: dest.google_maps_embed || '',
        facilities: parseJsonOrArray(dest.facilities),
        rules: parseJsonOrArray(dest.rules),
        parking_fees: parkingFees,
        is_active: dest.is_active ?? true, 
        is_featured: dest.is_featured ?? false,
        // Visibility toggle settings
        show_operating_hours: dest.show_operating_hours ?? true,
        show_facilities_rules: dest.show_facilities_rules ?? true,
        show_prices: dest.show_prices ?? true,
        show_parking_fees: dest.show_parking_fees ?? true,
        cover_image: null, 
        gallery_images: [],
        prices: prices.length ? prices.map(p => ({ 
            id: p.id, 
            ticket_type: p.ticket_type || p.label || '', 
            price: p.price || '', 
            priceDisplay: p.price ? formatRupiah(p.price) : '',
            description: p.description || '' 
        })) : [{ ticket_type: '', price: '', priceDisplay: '', description: '' }],
        _method: 'PUT'
    };
    existingImages.value = dest.images || [];
    // Initialize cover preview if exists
    if (dest.cover_image_url || dest.cover_url) {
        coverPreview.value = dest.cover_image_url || dest.cover_url;
    }
};

// Shared input classes for repeatable rows (harga tiket / parkir), styled like AppInput
const rowInputClass = 'w-full h-9 px-3 text-xs bg-white dark:bg-[#0e2620] border border-gray-300 dark:border-[#1d4335] rounded-[11px] text-gray-900 dark:text-gray-100 placeholder:text-gray-400 transition-[border-color,box-shadow] duration-150 focus:outline-none focus:ring-2 focus:border-primary-500 focus:ring-primary-500/20';

const loadData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const id = route.params.id;
        if (!id) throw new Error('ID Destinasi tidak ditemukan di URL');

        const response = await fetch(`/admin/destinations/${id}/edit-data`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });

        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            // If response is HTML, it's likely an error page (404, 500, etc.)
            throw new Error(`Server Error: ${response.status} ${response.statusText}`);
        }

        if (!response.ok) throw new Error(`HTTP Error: ${response.status}`);
        
        const data = await response.json();
        destination.value = data.destination || {};
        categories.value = data.categories || [];
        initializeForm(data.destination);
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

onMounted(async () => {
    if (!authStore.hasPermission('manage-destinations')) {
        // Redirect and notify via the flash toast consumed by the destinations index
        sessionStorage.setItem('flash_toast', JSON.stringify({ type: 'error', message: 'Anda tidak memiliki izin untuk halaman ini' }));
        router.replace('/admin/destinations');
        return;
    }
    await loadData();
});

const newFacility = ref('');
const newRule = ref('');
const coverPreview = ref(null);
const galleryPreviews = ref([]);
const existingImages = ref([]);
const isDraggingCover = ref(false);
const isDraggingGallery = ref(false);

const showImageEditor = ref(false);
const editingImageUrl = ref('');
const editingImageType = ref('');
const editingGalleryIndex = ref(-1);
const editingExistingId = ref(null);
const editingIsPrimary = ref(false);
const replacedImages = ref(new Map()); // Map<id, File>

// Confirm dialog for deleting an existing gallery image (replaces native confirm)
const deleteImageConfirm = ref({ show: false, id: null, loading: false });

const isLoadingAddress = ref(false);

const fetchAddressFromCoordinates = async () => {
    if (!form.value.latitude || !form.value.longitude) { toast.value?.error('Silakan masukkan latitude dan longitude terlebih dahulu'); return; }
    isLoadingAddress.value = true;
    try {
        const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${form.value.latitude}&lon=${form.value.longitude}&addressdetails=1`, { headers: { 'Accept-Language': 'id' } });
        const data = await response.json();
        if (data.display_name) {
            form.value.address = data.display_name;
            if (data.address) {
                const addr = data.address;
                const state = addr.state || '';
                let cityName = addr.city || addr.county || addr.city_district || addr.town || '';
                let cleanCity = cityName.replace(/^(Kota |Kabupaten |Kecamatan )/i, '');
                if (cleanCity && state) form.value.city = `${cleanCity}, ${state}`;
                else if (cleanCity) form.value.city = cleanCity;
                else if (state) form.value.city = state;
            }
            touched.value.address = true;
            touched.value.city = true;
        } else { toast.value?.error('Alamat tidak ditemukan untuk koordinat ini'); }
    } catch (e) { toast.value?.error('Gagal mendapatkan alamat. Silakan coba lagi.'); }
    finally { isLoadingAddress.value = false; }
};

const mapPreviewUrl = computed(() => { 
    if (form.value.google_maps_embed) { 
        const match = form.value.google_maps_embed.match(/src="([^"]+)"/); 
        return match ? match[1] : null; 
    } 
    return null; 
});

const addFacility = () => { if (newFacility.value.trim()) { form.value.facilities.push(newFacility.value.trim()); newFacility.value = ''; }};
const removeFacility = (i) => form.value.facilities.splice(i, 1);
const addRule = () => { if (newRule.value.trim()) { form.value.rules.push(newRule.value.trim()); newRule.value = ''; }};
const removeRule = (i) => form.value.rules.splice(i, 1);
const addPrice = () => form.value.prices.push({ ticket_type: '', price: '', priceDisplay: '', description: '' });
const removePrice = (i) => form.value.prices.splice(i, 1);
const addParkingFee = () => form.value.parking_fees.push({ vehicle_type: '', price: '', priceDisplay: '', description: '' });

const handleCoverUpload = (e) => { 
    const file = e.target.files?.[0] || e.dataTransfer?.files?.[0]; 
    if (file && file.type.startsWith('image/')) { 
        if (file.size > 2 * 1024 * 1024) { toast.value?.error('Max 2MB'); return; } 
        form.value.cover_image = file; 
        coverPreview.value = URL.createObjectURL(file); 
    }
};
const handleCoverDrop = (e) => { isDraggingCover.value = false; handleCoverUpload(e); };
const removeCover = () => { form.value.cover_image = null; coverPreview.value = null; };

const handleGalleryUpload = (e) => { 
    Array.from(e.target.files || e.dataTransfer?.files).forEach(file => { 
        if (!file.type.startsWith('image/') || file.size > 5 * 1024 * 1024) return; 
        form.value.gallery_images.push(file); 
        galleryPreviews.value.push(URL.createObjectURL(file)); 
    }); 
};
const handleGalleryDrop = (e) => { isDraggingGallery.value = false; handleGalleryUpload(e); };
const removeGalleryImage = (i) => { form.value.gallery_images.splice(i, 1); galleryPreviews.value.splice(i, 1); };

const openCoverEditor = () => { if (coverPreview.value) { editingImageUrl.value = coverPreview.value; editingImageType.value = 'cover'; showImageEditor.value = true; }};
const openGalleryEditor = (i) => { if (galleryPreviews.value[i]) { editingImageUrl.value = galleryPreviews.value[i]; editingImageType.value = 'gallery'; editingGalleryIndex.value = i; showImageEditor.value = true; }};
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
        form.value.cover_image = file; 
        coverPreview.value = dataUrl; 
    } else if (editingImageType.value === 'gallery') { 
        form.value.gallery_images[editingGalleryIndex.value] = file; 
        galleryPreviews.value[editingGalleryIndex.value] = dataUrl; 
    } else if (editingImageType.value === 'existing-gallery') {
        const existingImg = existingImages.value.find(img => img.id === editingExistingId.value);
        
        if (editingIsPrimary.value) {
            // If editing primary image, treat as cover update
            form.value.cover_image = file; 
            coverPreview.value = dataUrl; 
            if (existingImg) {
               existingImg.image_url = dataUrl; // Update visual in grid too
               // We DO NOT mark as _is_replaced because backend automatically handles cover replacement
               // when cover_image is present.
            }
        } else {
            // Normal gallery replacement
            if (existingImg) {
                existingImg.image_url = dataUrl; 
                existingImg._is_replaced = true; 
            }
            replacedImages.value.set(editingExistingId.value, file);
        }
    }
    showImageEditor.value = false;  
};

const confirmDeleteExistingImage = (img) => {
    deleteImageConfirm.value = { show: true, id: img.id, loading: false };
};

const handleDeleteExistingImage = async () => {
    deleteImageConfirm.value.loading = true;
    try {
        await deleteExistingImage(deleteImageConfirm.value.id);
    } finally {
        deleteImageConfirm.value = { show: false, id: null, loading: false };
    }
};

// Deleting is confirmed via ConfirmDialog before this runs
const deleteExistingImage = async (id) => { 
    try { 
        await fetch(`/admin/destinations/image/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }}); 
        existingImages.value = existingImages.value.filter(img => img.id !== id); 
    } catch (e) {
        toast.value?.error('Gagal menghapus gambar');
    } 
};
const setPrimaryImage = async (id) => { 
    try { 
        const res = await fetch(`/admin/destinations/image/${id}/primary`, { 
            method: 'POST', 
            headers: { 
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        }); 
        const data = await res.json();
        if (data.success) {
             existingImages.value = existingImages.value.map(img => ({ ...img, is_primary: img.id === id })); 
             if (data.image_url) {
                 coverPreview.value = data.image_url; // Update cover preview instantly
             }
        }
    } catch (e) {
        toast.value?.error('Gagal mengatur gambar utama');
    } 
};

const submit = async () => {
    Object.keys(validationRules).forEach(f => touched.value[f] = true);
    if (!isFormValid.value) { toast.value?.error('Mohon lengkapi semua field yang wajib diisi'); return; }
    
    processing.value = true;
    errors.value = {};
    const fd = new FormData();
    fd.append('_method', 'PUT');
    
    // Prepare prices and parking fees with raw numeric values
    const pricesData = form.value.prices.map(p => ({ 
        id: p.id, 
        ticket_type: p.ticket_type, 
        price: p.price, 
        description: p.description 
    }));
    const parkingData = form.value.parking_fees.map(p => ({ 
        vehicle_type: p.vehicle_type, 
        price: p.price, 
        description: p.description 
    }));
    
    Object.keys(form.value).forEach(key => {
        if (key === '_method') return;
        if (key === 'gallery_images') {
             form.value.gallery_images.forEach((f, i) => fd.append(`gallery_images[${i}]`, f));
             // Add replaced images to the upload queue
             Array.from(replacedImages.value.values()).forEach(f => fd.append('gallery_images[]', f));
        }
        else if (key === 'cover_image' && form.value.cover_image) fd.append('cover_image', form.value.cover_image);
        else if (key === 'facilities' || key === 'rules') form.value[key].forEach((v, i) => fd.append(`${key}[${i}]`, v));
        else if (key === 'prices') fd.append(key, JSON.stringify(pricesData));
        else if (key === 'parking_fees') fd.append(key, JSON.stringify(parkingData));
        else if (key === 'operating_hours') fd.append(key, JSON.stringify(form.value[key]));
        else if (key === 'is_active' || key === 'is_featured') fd.append(key, form.value[key] ? '1' : '0');
        else if (key !== 'cover_image' && key !== 'gallery_images') fd.append(key, form.value[key]);
    });
    
    // Process replacements (Delete old ones first)
    if (replacedImages.value.size > 0) {
        try {
            await Promise.all(Array.from(replacedImages.value.keys()).map(id => 
                fetch(`/admin/destinations/image/${id}`, { 
                    method: 'DELETE', 
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'include'
                })
            ));
        } catch {
            // Continue anyway to upload new ones
        }
    }
    
    try {
        const res = await fetch(`/admin/destinations/${destination.value.id}`, { 
            method: 'POST', 
            headers: { 
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }, 
            body: fd,
            credentials: 'include'
        });
        const data = await res.json();
        if (res.ok || data.success) {
            sessionStorage.setItem('flash_toast', JSON.stringify({ type: 'updated', message: 'Destinasi berhasil diperbarui' }));
            router.push('/admin/destinations');
        } else {
            errors.value = data.errors || {};
            toast.value?.error(data.message || 'Terjadi kesalahan saat menyimpan');
        }
    } catch (e) {
        toast.value?.error('Terjadi kesalahan koneksi');
    }
    processing.value = false;
};
</script>

<template>
    <AdminPageShell :sticky-footer="true">
        <template #header>
            <PageHeader
                :breadcrumb="[
                    { label: 'Admin', to: '/admin/dashboard' },
                    { label: 'Destinasi', to: '/admin/destinations' },
                    { label: 'Edit' },
                ]"
                title="Edit Destinasi"
                :description="destination.name || 'Perbarui data destinasi wisata.'"
            />
        </template>

        <!-- Loading skeleton -->
        <div v-if="loading" class="grid grid-cols-1 xl:grid-cols-3 gap-5" role="status" aria-busy="true">
            <span class="sr-only">Memuat data destinasi...</span>
            <div class="xl:col-span-2 space-y-5">
                <SkeletonState variant="card" />
                <SkeletonState variant="card" />
                <SkeletonState variant="card" />
            </div>
            <div class="space-y-5">
                <SkeletonState variant="card" />
                <SkeletonState variant="card" />
            </div>
        </div>

        <!-- Error state -->
        <AppCard v-else-if="error">
            <ErrorState title="Gagal Memuat Data" :description="error">
                <div class="flex flex-wrap items-center justify-center gap-2.5">
                    <AppButton variant="secondary" to="/admin/destinations">
                        <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                        Kembali ke Daftar
                    </AppButton>
                    <AppButton @click="loadData">Coba Lagi</AppButton>
                </div>
            </ErrorState>
        </AppCard>

        <form v-else @submit.prevent="submit" class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <!-- Main content -->
            <div class="xl:col-span-2 space-y-5">
                <!-- Basic Info -->
                <FormSection title="Informasi Dasar" description="Data utama destinasi">
                    <AppSelect
                        v-model="form.category_id"
                        :options="categoryOptions"
                        label="Kategori"
                        name="category_id"
                        placeholder="Pilih Kategori"
                    />
                    <AppInput
                        v-model="form.name"
                        label="Nama Destinasi"
                        required
                        name="name"
                        placeholder="Contoh: Danau Lindu"
                        :error="fieldErrors.name"
                        @blur="markTouched('name')"
                    />
                    <AppInput
                        v-model="form.short_description"
                        label="Deskripsi Singkat"
                        required
                        name="short_description"
                        maxlength="255"
                        placeholder="Ringkasan singkat"
                        :helper="`${form.short_description?.length || 0}/255`"
                        :error="fieldErrors.short_description"
                        @blur="markTouched('short_description')"
                    />
                </FormSection>

                <!-- Description -->
                <FormSection title="Deskripsi Lengkap" description="Deskripsi panjang yang tampil di halaman publik destinasi">
                    <TinyMceEditor v-model="form.description" name="description" id="dest-edit-desc" :height="350" placeholder="Deskripsi destinasi..." />
                </FormSection>

                <!-- Location -->
                <FormSection title="Lokasi & Peta" description="Koordinat dan alamat destinasi">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <AppInput
                            v-model="form.latitude"
                            label="Latitude"
                            required
                            name="latitude"
                            type="number"
                            step="any"
                            placeholder="-1.4270"
                            :error="fieldErrors.latitude"
                            @blur="markTouched('latitude')"
                        />
                        <AppInput
                            v-model="form.longitude"
                            label="Longitude"
                            required
                            name="longitude"
                            type="number"
                            step="any"
                            placeholder="120.0753"
                            :error="fieldErrors.longitude"
                            @blur="markTouched('longitude')"
                        />
                    </div>
                    <AppButton
                        variant="secondary"
                        size="sm"
                        :loading="isLoadingAddress"
                        :disabled="isLoadingAddress"
                        @click="fetchAddressFromCoordinates"
                    >
                        <MapPin class="w-4 h-4" aria-hidden="true" />
                        {{ isLoadingAddress ? 'Memuat...' : 'Dapatkan Alamat dari Koordinat' }}
                    </AppButton>
                    <AppTextarea
                        v-model="form.address"
                        label="Alamat Lengkap"
                        name="address"
                        :rows="2"
                        placeholder="Alamat lengkap destinasi"
                    />
                    <AppInput
                        v-model="form.city"
                        label="Kota"
                        name="city"
                        placeholder="Contoh: Poso, Sulawesi Tengah"
                    />
                </FormSection>

                <!-- Map Embed -->
                <FormSection title="Embed Peta" description="Kode embed Google Maps untuk halaman publik">
                    <div>
                        <label for="dest-edit-embed" class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">
                            Kode Embed
                            <span class="text-status-danger" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="dest-edit-embed"
                            v-model="form.google_maps_embed"
                            rows="2"
                            placeholder='<iframe src="https://www.google.com/maps/embed?pb=..." ...></iframe>'
                            class="w-full font-mono text-xs bg-white dark:bg-[#0e2620] border border-gray-300 dark:border-[#1d4335] rounded-[11px] text-gray-900 dark:text-gray-100 placeholder:text-gray-400 py-2.5 px-3.5 transition-[border-color,box-shadow] duration-150 focus:outline-none focus:ring-2 hover:border-primary-300 focus:border-primary-500 focus:ring-primary-500/20 resize-none"
                        ></textarea>
                        <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">Paste kode embed dari Google Maps</p>
                    </div>
                    <div v-if="mapPreviewUrl" class="rounded-xl overflow-hidden border border-gray-200 dark:border-[#1d4335]">
                        <iframe
                            :src="mapPreviewUrl"
                            width="100%"
                            height="250"
                            style="border:0;"
                            allowfullscreen=""
                            loading="lazy"
                            title="Pratinjau peta Google Maps destinasi"
                        ></iframe>
                    </div>
                </FormSection>

                <!-- Operating Hours -->
                <FormSection title="Jam Operasional" description="Jadwal buka destinasi per hari">
                    <AppSwitch
                        v-model="form.show_operating_hours"
                        label="Tampilkan di publik"
                        name="show_operating_hours"
                        helper="Nonaktifkan untuk menyembunyikan section ini dari halaman publik"
                    />
                    <Alert v-if="!form.show_operating_hours" severity="warning">
                        Section ini dinonaktifkan dan tidak akan tampil di halaman publik.
                    </Alert>
                    <div v-show="form.show_operating_hours" class="space-y-2">
                        <div
                            v-for="day in daysOfWeek"
                            :key="day.key"
                            class="flex flex-wrap items-center gap-3 p-3 rounded-xl bg-gray-50 dark:bg-[#0e2620]"
                        >
                            <label class="flex items-center gap-2 cursor-pointer min-w-[90px]">
                                <input
                                    v-model="form.operating_hours[day.key].active"
                                    type="checkbox"
                                    class="w-4 h-4 rounded border-gray-300 dark:border-[#1d4335] text-primary-600 focus:ring-2 focus:ring-primary-500/25 accent-primary-600 cursor-pointer"
                                >
                                <span :class="['text-xs font-semibold', form.operating_hours[day.key].active ? 'text-gray-900 dark:text-gray-100' : 'text-gray-400']">{{ day.label }}</span>
                            </label>
                            <template v-if="form.operating_hours[day.key].active">
                                <div class="flex items-center gap-2 flex-1">
                                    <input
                                        v-model="form.operating_hours[day.key].open"
                                        type="time"
                                        :aria-label="`Jam buka hari ${day.label}`"
                                        class="h-9 px-3 text-xs rounded-[11px] border border-gray-300 dark:border-[#1d4335] bg-white dark:bg-[#0e2620] text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:border-primary-500 focus:ring-primary-500/20"
                                    >
                                    <span class="text-gray-400 text-xs" aria-hidden="true">-</span>
                                    <input
                                        v-model="form.operating_hours[day.key].close"
                                        type="time"
                                        :aria-label="`Jam tutup hari ${day.label}`"
                                        class="h-9 px-3 text-xs rounded-[11px] border border-gray-300 dark:border-[#1d4335] bg-white dark:bg-[#0e2620] text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:border-primary-500 focus:ring-primary-500/20"
                                    >
                                </div>
                            </template>
                            <span v-else class="text-gray-400 text-[10px] italic">Tutup</span>
                        </div>
                    </div>
                </FormSection>

                <!-- Facilities & Rules -->
                <FormSection title="Fasilitas & Aturan" description="Daftar fasilitas dan aturan destinasi">
                    <AppSwitch
                        v-model="form.show_facilities_rules"
                        label="Tampilkan di publik"
                        name="show_facilities_rules"
                        helper="Nonaktifkan untuk menyembunyikan section ini dari halaman publik"
                    />
                    <Alert v-if="!form.show_facilities_rules" severity="warning">
                        Section ini dinonaktifkan dan tidak akan tampil di halaman publik.
                    </Alert>
                    <div v-show="form.show_facilities_rules" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">Fasilitas</label>
                            <div class="flex gap-2 mb-2">
                                <input
                                    v-model="newFacility"
                                    @keyup.enter.prevent="addFacility"
                                    type="text"
                                    placeholder="Tambah fasilitas"
                                    aria-label="Fasilitas baru"
                                    :class="['flex-1', rowInputClass]"
                                >
                                <AppIconButton label="Tambah fasilitas" variant="solid" size="sm" @click="addFacility">
                                    <Plus class="w-4 h-4" aria-hidden="true" />
                                </AppIconButton>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="(f, i) in form.facilities"
                                    :key="i"
                                    class="inline-flex items-center gap-1 px-2 py-1 bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400 border border-primary-100 dark:border-[#1d4335] text-[10px] font-semibold rounded-full"
                                >{{ f }}<button
                                    type="button"
                                    class="text-primary-400 hover:text-status-danger transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-full"
                                    :aria-label="`Hapus fasilitas ${f}`"
                                    @click="removeFacility(i)"
                                ><X class="w-3 h-3" aria-hidden="true" /></button></span>
                                <p v-if="!form.facilities.length" class="text-xs text-gray-400">Belum ada fasilitas</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">Aturan</label>
                            <div class="flex gap-2 mb-2">
                                <input
                                    v-model="newRule"
                                    @keyup.enter.prevent="addRule"
                                    type="text"
                                    placeholder="Tambah aturan"
                                    aria-label="Aturan baru"
                                    :class="['flex-1', rowInputClass]"
                                >
                                <AppIconButton label="Tambah aturan" variant="solid" size="sm" @click="addRule">
                                    <Plus class="w-4 h-4" aria-hidden="true" />
                                </AppIconButton>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="(r, i) in form.rules"
                                    :key="i"
                                    class="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 dark:bg-[#16342a] text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-[#1d4335] text-[10px] font-semibold rounded-full"
                                >{{ r }}<button
                                    type="button"
                                    class="text-gray-400 hover:text-status-danger transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-full"
                                    :aria-label="`Hapus aturan ${r}`"
                                    @click="removeRule(i)"
                                ><X class="w-3 h-3" aria-hidden="true" /></button></span>
                                <p v-if="!form.rules.length" class="text-xs text-gray-400">Belum ada aturan</p>
                            </div>
                        </div>
                    </div>
                </FormSection>

                <!-- Prices -->
                <FormSection title="Harga Tiket" description="Jenis dan harga tiket masuk destinasi">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <AppSwitch
                            v-model="form.show_prices"
                            label="Tampilkan di publik"
                            name="show_prices"
                            helper="Nonaktifkan untuk menyembunyikan section ini dari halaman publik"
                        />
                        <AppButton v-show="form.show_prices" variant="secondary" size="sm" @click="addPrice">
                            <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                            Tambah
                        </AppButton>
                    </div>
                    <Alert v-if="!form.show_prices" severity="warning">
                        Section ini dinonaktifkan dan tidak akan tampil di halaman publik.
                    </Alert>
                    <div v-show="form.show_prices" class="space-y-2">
                        <div
                            v-for="(price, i) in form.prices"
                            :key="i"
                            class="grid grid-cols-1 md:grid-cols-[1fr_1fr_1fr_auto] gap-2 p-3 rounded-xl bg-gray-50 dark:bg-[#0e2620] border border-gray-100 dark:border-[#16342a]"
                        >
                            <input
                                v-model="price.ticket_type"
                                type="text"
                                placeholder="Jenis tiket"
                                :aria-label="`Jenis tiket ${i + 1}`"
                                :class="rowInputClass"
                            >
                            <input
                                :value="price.priceDisplay"
                                @input="handlePriceInput($event, price)"
                                type="text"
                                placeholder="Rp 0"
                                :aria-label="`Harga tiket ${i + 1}`"
                                :class="rowInputClass"
                            >
                            <input
                                v-model="price.description"
                                type="text"
                                placeholder="Keterangan"
                                :aria-label="`Keterangan tiket ${i + 1}`"
                                :class="rowInputClass"
                            >
                            <AppIconButton
                                v-if="form.prices.length > 1"
                                :label="`Hapus baris harga tiket ${i + 1}`"
                                variant="danger"
                                size="sm"
                                @click="removePrice(i)"
                            >
                                <Trash2 class="w-4 h-4" aria-hidden="true" />
                            </AppIconButton>
                        </div>
                    </div>
                </FormSection>

                <!-- Parking Fees -->
                <FormSection title="Biaya Parkir" description="Tarif parkir per jenis kendaraan">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <AppSwitch
                            v-model="form.show_parking_fees"
                            label="Tampilkan di publik"
                            name="show_parking_fees"
                            helper="Nonaktifkan untuk menyembunyikan section ini dari halaman publik"
                        />
                        <AppButton v-show="form.show_parking_fees" variant="secondary" size="sm" @click="addParkingFee">
                            <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                            Tambah
                        </AppButton>
                    </div>
                    <Alert v-if="!form.show_parking_fees" severity="warning">
                        Section ini dinonaktifkan dan tidak akan tampil di halaman publik.
                    </Alert>
                    <div v-show="form.show_parking_fees" class="space-y-2">
                        <div
                            v-for="(fee, i) in form.parking_fees"
                            :key="i"
                            class="grid grid-cols-1 md:grid-cols-[1fr_1fr_1fr_auto] gap-2 p-3 rounded-xl bg-gray-50 dark:bg-[#0e2620] border border-gray-100 dark:border-[#16342a]"
                        >
                            <input
                                v-model="fee.vehicle_type"
                                type="text"
                                placeholder="Jenis kendaraan"
                                :aria-label="`Jenis kendaraan parkir ${i + 1}`"
                                :class="rowInputClass"
                            >
                            <input
                                :value="fee.priceDisplay"
                                @input="handleParkingPriceInput($event, fee)"
                                type="text"
                                placeholder="Rp 0"
                                :aria-label="`Biaya parkir ${i + 1}`"
                                :class="rowInputClass"
                            >
                            <input
                                v-model="fee.description"
                                type="text"
                                placeholder="Keterangan"
                                :aria-label="`Keterangan parkir ${i + 1}`"
                                :class="rowInputClass"
                            >
                            <AppIconButton
                                :label="`Hapus baris biaya parkir ${i + 1}`"
                                variant="danger"
                                size="sm"
                                @click="form.parking_fees.splice(i, 1)"
                            >
                                <Trash2 class="w-4 h-4" aria-hidden="true" />
                            </AppIconButton>
                        </div>
                        <p v-if="!form.parking_fees.length" class="text-center py-4 text-gray-400 text-xs">Belum ada biaya parkir</p>
                    </div>
                </FormSection>
            </div>

            <!-- Sidebar -->
            <div class="space-y-5">
                <!-- Status -->
                <FormSection title="Status" description="Publikasi dan penanda destinasi">
                    <AppSwitch
                        v-model="form.is_active"
                        label="Aktif"
                        name="is_active"
                        helper="Destinasi aktif tampil di halaman publik"
                    />
                    <AppSwitch
                        v-model="form.is_featured"
                        label="Unggulan"
                        name="is_featured"
                        helper="Destinasi unggulan ditonjolkan di beranda"
                    />
                    <div v-if="destination.updated_at" class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                        <Clock class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" aria-hidden="true" />
                        <span>Terakhir diperbarui {{ formatTimeAgo(destination.updated_at) }}</span>
                    </div>
                </FormSection>

                <!-- Existing Images -->
                <FormSection v-if="existingImages.length" title="Gambar Tersimpan" description="Galeri destinasi yang sudah diunggah">
                    <div class="grid grid-cols-2 gap-2">
                        <div
                            v-for="img in existingImages"
                            :key="img.id"
                            class="relative group w-full bg-gray-100 dark:bg-[#16342a] rounded-lg overflow-hidden aspect-video"
                        >
                            <img
                                :src="img.image_url"
                                :alt="`Foto destinasi ${destination.name || ''}${img.is_primary ? ' (utama)' : ''}`"
                                class="w-full h-full object-cover"
                                loading="lazy"
                                @error="(e) => e.target.src = '/images/placeholder-no-image.svg'"
                            >
                            <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity flex items-center justify-center gap-2">
                                <template v-if="!img._is_replaced">
                                    <button
                                        type="button"
                                        :class="['p-1.5 rounded-lg text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white', img.is_primary ? 'bg-primary-600' : 'bg-white/20 hover:bg-primary-600']"
                                        :aria-label="img.is_primary ? 'Gambar utama saat ini' : 'Jadikan gambar utama'"
                                        :aria-pressed="img.is_primary ? 'true' : 'false'"
                                        @click="setPrimaryImage(img.id)"
                                    >
                                        <Star :class="['w-3.5 h-3.5', img.is_primary ? 'fill-current' : '']" aria-hidden="true" />
                                    </button>
                                    <button
                                        type="button"
                                        class="p-1.5 rounded-lg bg-white/20 text-white hover:bg-primary-600 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                        aria-label="Edit gambar ini"
                                        @click="openExistingGalleryEditor(img)"
                                    >
                                        <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                                    </button>
                                    <button
                                        type="button"
                                        class="p-1.5 rounded-lg bg-white/20 text-white hover:bg-status-danger transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                        aria-label="Hapus gambar ini"
                                        @click="confirmDeleteExistingImage(img)"
                                    >
                                        <X class="w-3.5 h-3.5" aria-hidden="true" />
                                    </button>
                                </template>
                                <span v-else class="text-[10px] text-white font-semibold bg-status-warning/90 px-2 py-1 rounded">Pending Update</span>
                            </div>
                            <span v-if="img.is_primary" class="absolute top-1 left-1 px-1.5 py-0.5 bg-primary-600 text-white text-[8px] rounded font-bold">Utama</span>
                        </div>
                    </div>
                </FormSection>

                <!-- Cover Image -->
                <FormSection title="Cover" description="Gambar utama destinasi">
                    <label
                        class="block cursor-pointer"
                        @dragover.prevent="isDraggingCover = true"
                        @dragleave.prevent="isDraggingCover = false"
                        @drop.prevent="handleCoverDrop"
                    >
                        <div
                            v-if="!coverPreview"
                            :class="['border-2 border-dashed rounded-xl p-5 text-center transition-colors aspect-video flex flex-col items-center justify-center', isDraggingCover ? 'border-primary-500 bg-primary-50 dark:bg-[#0e2620]' : 'border-gray-300 dark:border-[#1d4335] hover:border-primary-400']"
                        >
                            <Upload class="w-8 h-8 mx-auto text-gray-400 mb-2" aria-hidden="true" />
                            <p class="text-xs text-gray-600 dark:text-gray-300">Drag &amp; drop atau klik</p>
                            <p class="text-[10px] text-gray-400 mt-1">Max 2MB</p>
                        </div>
                        <input type="file" accept="image/*" class="sr-only" aria-label="Unggah gambar cover destinasi" @change="handleCoverUpload">
                    </label>
                    <div v-if="coverPreview" class="relative rounded-xl overflow-hidden group aspect-video bg-gray-100 dark:bg-[#16342a] border border-gray-200 dark:border-[#1d4335]">
                        <img
                            :src="coverPreview"
                            alt="Pratinjau gambar cover destinasi"
                            class="w-full h-full object-cover"
                            loading="lazy"
                        >
                        <div class="absolute inset-0 bg-black/40 flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity">
                            <button
                                type="button"
                                class="p-2 bg-white/20 text-white rounded-lg hover:bg-primary-600 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                aria-label="Edit gambar cover"
                                @click.prevent="openCoverEditor"
                            >
                                <Pencil class="w-4 h-4" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                class="p-2 bg-white/20 text-white rounded-lg hover:bg-status-danger transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                aria-label="Hapus gambar cover"
                                @click.prevent="removeCover"
                            >
                                <X class="w-4 h-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </FormSection>

                <!-- Gallery Upload -->
                <FormSection title="Tambah Galeri" description="Unggah gambar baru untuk galeri destinasi">
                    <div v-if="galleryPreviews.length" class="grid grid-cols-2 gap-2">
                        <div
                            v-for="(img, i) in galleryPreviews"
                            :key="i"
                            class="relative group w-full bg-gray-100 dark:bg-[#16342a] rounded-lg overflow-hidden aspect-video"
                        >
                            <img
                                :src="img"
                                :alt="`Pratinjau gambar galeri baru ${i + 1}`"
                                class="w-full h-full object-cover"
                                loading="lazy"
                            >
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center gap-1 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity">
                                <button
                                    type="button"
                                    class="p-1.5 bg-white/20 text-white rounded-lg hover:bg-primary-600 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                    :aria-label="`Edit gambar galeri baru ${i + 1}`"
                                    @click="openGalleryEditor(i)"
                                >
                                    <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    class="p-1.5 bg-white/20 text-white rounded-lg hover:bg-status-danger transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                    :aria-label="`Hapus gambar galeri baru ${i + 1}`"
                                    @click="removeGalleryImage(i)"
                                >
                                    <X class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>
                    <label
                        class="block cursor-pointer"
                        @dragover.prevent="isDraggingGallery = true"
                        @dragleave.prevent="isDraggingGallery = false"
                        @drop.prevent="handleGalleryDrop"
                    >
                        <div
                            :class="['border-2 border-dashed rounded-xl p-3 text-center transition-colors aspect-video flex flex-col items-center justify-center', isDraggingGallery ? 'border-primary-500 bg-primary-50 dark:bg-[#0e2620]' : 'border-gray-300 dark:border-[#1d4335] hover:border-primary-400']"
                        >
                            <Plus class="w-5 h-5 mx-auto text-gray-400 mb-2" aria-hidden="true" />
                            <p class="text-[10px] text-gray-500 dark:text-gray-400">Tambah Gambar</p>
                        </div>
                        <input type="file" accept="image/*" multiple class="sr-only" aria-label="Unggah gambar galeri destinasi" @change="handleGalleryUpload">
                    </label>
                </FormSection>

                <!-- Contact -->
                <FormSection title="Kontak" description="Informasi kontak destinasi">
                    <div>
                        <label for="dest-edit-phone" class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">
                            Telepon
                            <span class="text-status-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="dest-edit-phone"
                            :value="form.contact_phone"
                            @input="handlePhoneInput"
                            @blur="markTouched('contact_phone')"
                            type="tel"
                            :class="['w-full h-11 px-3.5 text-sm rounded-[11px] border bg-white dark:bg-[#0e2620] text-gray-900 dark:text-gray-100 placeholder:text-gray-400 transition-[border-color,box-shadow] focus:outline-none focus:ring-2', fieldErrors.contact_phone ? 'border-status-danger focus:border-status-danger focus:ring-status-danger/20' : 'border-gray-300 dark:border-[#1d4335] hover:border-primary-300 focus:border-primary-500 focus:ring-primary-500/20']"
                            placeholder="+62 8xx xxxx xxxx"
                        >
                        <p v-if="fieldErrors.contact_phone" class="mt-1.5 text-xs text-status-danger" role="alert">{{ fieldErrors.contact_phone }}</p>
                    </div>
                    <AppInput
                        v-model="form.contact_email"
                        label="Email"
                        name="contact_email"
                        id="dest-edit-email"
                        type="email"
                        placeholder="email@gmail.com"
                        :error="fieldErrors.contact_email"
                        @blur="markTouched('contact_email')"
                    />
                </FormSection>
            </div>
        </form>

        <!-- Confirm dialog: delete existing gallery image -->
        <ConfirmDialog
            :show="deleteImageConfirm.show"
            title="Hapus Gambar"
            message="Hapus gambar ini dari destinasi? Tindakan ini tidak dapat dibatalkan."
            confirm-label="Ya, hapus"
            severity="danger"
            :loading="deleteImageConfirm.loading"
            @confirm="handleDeleteExistingImage"
            @close="deleteImageConfirm.show = false"
        />

        <ImageEditorModal :show="showImageEditor" :image-url="editingImageUrl" @close="showImageEditor = false" @save="handleEditorSave" />
        <AdminToast ref="toast" />

        <template #footer>
            <AppButton variant="secondary" to="/admin/destinations">
                <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                Kembali ke Daftar
            </AppButton>
            <AppButton v-if="!loading && !error" :loading="processing" :disabled="processing" @click="submit">
                <Save class="w-4 h-4" aria-hidden="true" />
                Simpan Perubahan
            </AppButton>
        </template>
    </AdminPageShell>
</template>
