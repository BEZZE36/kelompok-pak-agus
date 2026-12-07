<script setup>
/**
 * Admin Destinations Create
 * Redesigned to the TNLL design system: AdminPageShell + PageHeader +
 * FormSection + shared form controls. All fetch/field/validation/submit
 * logic is preserved.
 */
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import TinyMceEditor from '@/components/Admin/TinyMceEditor.vue';
import ImageEditorModal from '@/components/Admin/ImageEditorModal.vue';
import { useAuthStore } from '@/stores/auth';
import {
    AdminPageShell, PageHeader, FormSection, AppButton, AppInput,
    AppTextarea, AppSelect, AppSwitch, AppCheckbox, AppIconButton, Alert,
} from '@/components/UI';
import {
    MapPin, Save, ArrowLeft, Upload, X, Plus, Trash2, Pencil,
} from '@/components/Icons';

const router = useRouter();
const authStore = useAuthStore();
const loading = ref(false);
const categories = ref([]);

// Shared classes for native inputs that need custom value/input handlers
const nativeInputBase = 'w-full h-11 px-3.5 text-sm rounded-[11px] bg-white dark:bg-[#0e2620] text-gray-900 dark:text-gray-100 placeholder:text-gray-400 transition-[border-color,box-shadow] duration-150 ease-[cubic-bezier(0.2,0,0,1)] focus:outline-none focus:ring-2';
const nativeInputOk = 'border-gray-300 dark:border-[#1d4335] hover:border-primary-300 focus:border-primary-500 focus:ring-primary-500/20';
const nativeInputError = 'border-status-danger focus:border-status-danger focus:ring-status-danger/20';
const rowInputClass = 'w-full h-9 px-3 text-xs rounded-[11px] border border-gray-300 dark:border-[#1d4335] bg-white dark:bg-[#0e2620] text-gray-900 dark:text-gray-100 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:border-primary-500 focus:ring-primary-500/20 hover:border-primary-300 transition-[border-color,box-shadow]';
const timeInputClass = 'px-2.5 py-1.5 text-xs rounded-[10px] border border-gray-300 dark:border-[#1d4335] bg-white dark:bg-[#0e2620] text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:border-primary-500 focus:ring-primary-500/20';
const dayCheckboxClass = 'w-4 h-4 rounded border-gray-300 dark:border-[#1d4335] text-primary-600 accent-primary-600 focus:ring-2 focus:ring-primary-500/25 cursor-pointer';

// Fetch categories on mount
const fetchCategories = async () => {
    try {
        const res = await fetch('/admin/destinations/api/create', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (res.ok) {
            const data = await res.json();
            categories.value = data.categories || [];
        }
    } catch (e) {
        // Category list is optional for this form; fail silently.
    }
};

// Computed category options
const categoryOptions = computed(() =>
    categories.value.map(cat => ({ value: cat.id, label: cat.name }))
);

onMounted(() => {
    if (!authStore.hasPermission('manage-destinations')) {
        router.replace('/admin/destinations');
        setTimeout(() => alert('Anda tidak memiliki izin untuk halaman ini'), 300);
        return;
    }
    fetchCategories();
});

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
    facilities: [], rules: [],
    is_active: true, is_featured: false,
    // Visibility toggles - when OFF, section is locked and hidden from public
    show_operating_hours: true,
    show_facilities_rules: true,
    show_prices: true,
    show_parking_fees: true,
    cover_image: null, gallery_images: [],
    prices: [{ ticket_type: '', price: '', priceDisplay: '', description: '' }],
    parking_fees: []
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

// Currency formatting helpers
const formatRupiah = (num) => {
    if (!num && num !== 0) return '';
    return 'Rp ' + Number(num).toLocaleString('id-ID');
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

const newFacility = ref('');
const newRule = ref('');
const coverPreview = ref(null);
const galleryPreviews = ref([]);
const isDraggingCover = ref(false);
const isDraggingGallery = ref(false);

const showImageEditor = ref(false);
const editingImageUrl = ref('');
const editingImageType = ref('');
const editingGalleryIndex = ref(-1);

const isLoadingAddress = ref(false);

const fetchAddressFromCoordinates = async () => {
    if (!form.value.latitude || !form.value.longitude) {
        alert('Silakan masukkan latitude dan longitude terlebih dahulu');
        return;
    }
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
        } else { alert('Alamat tidak ditemukan untuk koordinat ini'); }
    } catch (error) { alert('Gagal mendapatkan alamat. Silakan coba lagi.'); }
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

const handleCoverUpload = (e) => {
    const file = e.target.files?.[0] || e.dataTransfer?.files?.[0];
    if (file && file.type.startsWith('image/')) {
        if (file.size > 2 * 1024 * 1024) { alert('Max 2MB'); return; }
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
const handleEditorSave = async (dataUrl) => {
    const blob = await (await fetch(dataUrl)).blob();
    const file = new File([blob], 'edited.jpg', { type: 'image/jpeg' });
    if (editingImageType.value === 'cover') { form.value.cover_image = file; coverPreview.value = dataUrl; }
    else { form.value.gallery_images[editingGalleryIndex.value] = file; galleryPreviews.value[editingGalleryIndex.value] = dataUrl; }
    showImageEditor.value = false;
};

const submit = async () => {
    Object.keys(validationRules).forEach(f => touched.value[f] = true);
    if (!isFormValid.value) { alert('Mohon lengkapi semua field yang wajib diisi'); return; }

    processing.value = true;
    errors.value = {};
    const fd = new FormData();

    Object.keys(form.value).forEach(key => {
        if (key === 'gallery_images') form.value.gallery_images.forEach((f, i) => fd.append(`gallery_images[${i}]`, f));
        else if (key === 'cover_image' && form.value.cover_image) fd.append('cover_image', form.value.cover_image);
        else if (key === 'facilities' || key === 'rules') form.value[key].forEach((v, i) => fd.append(`${key}[${i}]`, v));
        else if (key === 'prices' || key === 'parking_fees' || key === 'operating_hours') fd.append(key, JSON.stringify(form.value[key]));
        else if (key === 'is_active' || key === 'is_featured') fd.append(key, form.value[key] ? '1' : '0');
        else if (key !== 'cover_image' && key !== 'gallery_images') fd.append(key, form.value[key]);
    });

    try {
        const res = await fetch('/admin/destinations', {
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
        if (res.ok) {
            sessionStorage.setItem('flash_toast', JSON.stringify({ type: 'created', message: 'Destinasi berhasil ditambahkan' }));
            router.push('/admin/destinations');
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
    <AdminPageShell sticky-footer>
        <template #header>
            <PageHeader
                :breadcrumb="[
                    { label: 'Admin', to: '/admin/dashboard' },
                    { label: 'Destinasi', to: '/admin/destinations' },
                    { label: 'Tambah' },
                ]"
                title="Tambah Destinasi"
                description="Buat destinasi wisata baru di Taman Nasional Lore Lindu."
            >
                <template #actions>
                    <AppButton variant="secondary" size="sm" to="/admin/destinations">
                        <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                        Kembali
                    </AppButton>
                </template>
            </PageHeader>
        </template>

        <form @submit.prevent="submit" class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <!-- Main content -->
            <div class="xl:col-span-2 space-y-5">
                <!-- Basic info -->
                <FormSection title="Informasi Dasar" description="Data utama destinasi">
                    <AppSelect
                        v-model="form.category_id"
                        label="Kategori"
                        :options="categoryOptions"
                        placeholder="Pilih Kategori"
                        name="category_id"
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
                        name="short_description"
                        placeholder="Ringkasan singkat tentang destinasi"
                        maxlength="255"
                        :helper="`${form.short_description?.length || 0}/255`"
                        @blur="markTouched('short_description')"
                    />
                </FormSection>

                <!-- Description -->
                <FormSection title="Deskripsi Lengkap" description="Deskripsi detail destinasi">
                    <TinyMceEditor v-model="form.description" name="description" id="dest-desc" :height="350" placeholder="Deskripsi destinasi..." />
                </FormSection>

                <!-- Location -->
                <FormSection title="Lokasi & Peta" description="Koordinat dan alamat destinasi">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <AppInput
                            v-model="form.latitude"
                            label="Latitude"
                            required
                            type="number"
                            step="any"
                            name="latitude"
                            placeholder="-1.4270"
                            :error="fieldErrors.latitude"
                            @blur="markTouched('latitude')"
                        />
                        <AppInput
                            v-model="form.longitude"
                            label="Longitude"
                            required
                            type="number"
                            step="any"
                            name="longitude"
                            placeholder="120.0753"
                            :error="fieldErrors.longitude"
                            @blur="markTouched('longitude')"
                        />
                    </div>
                    <AppButton
                        variant="secondary"
                        size="sm"
                        :loading="isLoadingAddress"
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

                <!-- Map embed -->
                <FormSection title="Embed Peta" description="Kode embed Google Maps destinasi">
                    <AppTextarea
                        v-model="form.google_maps_embed"
                        label="Kode Embed Google Maps"
                        required
                        name="google_maps_embed"
                        :rows="2"
                        placeholder='<iframe src="https://www.google.com/maps/embed?pb=..." ...></iframe>'
                        helper="Paste kode embed dari Google Maps (Share → Embed a map)"
                    />
                    <div v-if="mapPreviewUrl" class="rounded-xl overflow-hidden border border-gray-200 dark:border-[#1d4335] aspect-video">
                        <iframe
                            :src="mapPreviewUrl"
                            class="w-full h-full"
                            style="border:0;"
                            allowfullscreen=""
                            loading="lazy"
                            title="Pratinjau peta lokasi destinasi"
                        ></iframe>
                    </div>
                </FormSection>

                <!-- Operating hours -->
                <FormSection title="Jam Operasional" description="Tentukan jam buka setiap hari">
                    <AppSwitch v-model="form.show_operating_hours" label="Tampilkan di publik" name="show_operating_hours" />
                    <Alert v-if="!form.show_operating_hours" severity="warning">
                        <p>Section ini dinonaktifkan dan tidak akan tampil di halaman publik.</p>
                    </Alert>
                    <div v-show="form.show_operating_hours" class="space-y-2">
                        <div
                            v-for="day in daysOfWeek"
                            :key="day.key"
                            class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 dark:bg-[#0c211b]"
                        >
                            <label class="flex items-center gap-2.5 cursor-pointer select-none min-w-[90px]">
                                <input v-model="form.operating_hours[day.key].active" type="checkbox" :class="dayCheckboxClass" />
                                <span :class="['text-sm font-semibold', form.operating_hours[day.key].active ? 'text-gray-900 dark:text-gray-100' : 'text-gray-400 dark:text-gray-500']">{{ day.label }}</span>
                            </label>
                            <div v-if="form.operating_hours[day.key].active" class="flex items-center gap-2 flex-1">
                                <input v-model="form.operating_hours[day.key].open" type="time" :class="timeInputClass" />
                                <span class="text-gray-400 text-xs" aria-hidden="true">-</span>
                                <input v-model="form.operating_hours[day.key].close" type="time" :class="timeInputClass" />
                            </div>
                            <span v-else class="text-gray-400 dark:text-gray-500 text-xs italic">Tutup</span>
                        </div>
                    </div>
                </FormSection>

                <!-- Facilities & rules -->
                <FormSection title="Fasilitas & Aturan" description="Fasilitas dan aturan destinasi">
                    <AppSwitch v-model="form.show_facilities_rules" label="Tampilkan di publik" name="show_facilities_rules" />
                    <Alert v-if="!form.show_facilities_rules" severity="warning">
                        <p>Section ini dinonaktifkan dan tidak akan tampil di halaman publik.</p>
                    </Alert>
                    <div v-show="form.show_facilities_rules" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <AppInput
                                v-model="newFacility"
                                label="Tambah fasilitas"
                                name="new_facility"
                                placeholder="Contoh: toilet umum"
                                @keyup.enter.prevent="addFacility"
                            />
                            <AppButton variant="secondary" size="sm" class="mt-2" @click="addFacility">
                                <Plus class="w-4 h-4" aria-hidden="true" />
                                Tambah
                            </AppButton>
                            <div class="flex flex-wrap gap-1.5 mt-3">
                                <span
                                    v-for="(f, i) in form.facilities"
                                    :key="i"
                                    class="inline-flex items-center gap-1 pl-2.5 pr-1.5 py-1 bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400 text-xs font-semibold rounded-full"
                                >
                                    {{ f }}
                                    <button
                                        type="button"
                                        class="w-5 h-5 flex items-center justify-center rounded-full text-primary-400 hover:text-status-danger transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                        :aria-label="`Hapus fasilitas ${f}`"
                                        @click="removeFacility(i)"
                                    >
                                        <X class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                </span>
                            </div>
                        </div>
                        <div>
                            <AppInput
                                v-model="newRule"
                                label="Tambah aturan"
                                name="new_rule"
                                placeholder="Contoh: dilarang membuang sampah"
                                @keyup.enter.prevent="addRule"
                            />
                            <AppButton variant="secondary" size="sm" class="mt-2" @click="addRule">
                                <Plus class="w-4 h-4" aria-hidden="true" />
                                Tambah
                            </AppButton>
                            <div class="flex flex-wrap gap-1.5 mt-3">
                                <span
                                    v-for="(r, i) in form.rules"
                                    :key="i"
                                    class="inline-flex items-center gap-1 pl-2.5 pr-1.5 py-1 bg-gray-100 dark:bg-[#16342a] text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-full"
                                >
                                    {{ r }}
                                    <button
                                        type="button"
                                        class="w-5 h-5 flex items-center justify-center rounded-full text-gray-400 hover:text-status-danger transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                        :aria-label="`Hapus aturan ${r}`"
                                        @click="removeRule(i)"
                                    >
                                        <X class="w-3 h-3" aria-hidden="true" />
                                    </button>
                                </span>
                            </div>
                        </div>
                    </div>
                </FormSection>

                <!-- Prices -->
                <FormSection title="Harga Tiket" description="Harga tiket masuk per jenis">
                    <AppSwitch v-model="form.show_prices" label="Tampilkan di publik" name="show_prices" />
                    <Alert v-if="!form.show_prices" severity="warning">
                        <p>Section ini dinonaktifkan dan tidak akan tampil di halaman publik.</p>
                    </Alert>
                    <div v-show="form.show_prices" class="space-y-2">
                        <AppButton variant="secondary" size="sm" @click="addPrice">
                            <Plus class="w-4 h-4" aria-hidden="true" />
                            Tambah
                        </AppButton>
                        <div
                            v-for="(price, i) in form.prices"
                            :key="i"
                            class="grid grid-cols-1 md:grid-cols-[1fr_1fr_1fr_auto] gap-2 items-center p-3 rounded-xl bg-gray-50 dark:bg-[#0c211b]"
                        >
                            <AppInput v-model="price.ticket_type" size="sm" :name="`price-type-${i}`" placeholder="Jenis tiket" :aria-label="`Jenis tiket baris ${i + 1}`" />
                            <input
                                :value="price.priceDisplay"
                                @input="handlePriceInput($event, price)"
                                type="text"
                                placeholder="Rp 0"
                                :class="rowInputClass"
                                :aria-label="`Harga tiket baris ${i + 1}`"
                            >
                            <AppInput v-model="price.description" size="sm" :name="`price-desc-${i}`" placeholder="Keterangan" :aria-label="`Keterangan harga baris ${i + 1}`" />
                            <AppIconButton
                                v-if="form.prices.length > 1"
                                :label="`Hapus baris harga ${i + 1}`"
                                variant="danger"
                                size="sm"
                                class="justify-self-start"
                                @click="removePrice(i)"
                            >
                                <Trash2 class="w-4 h-4" aria-hidden="true" />
                            </AppIconButton>
                        </div>
                    </div>
                </FormSection>

                <!-- Parking fees -->
                <FormSection title="Biaya Parkir" description="Tarif parkir per jenis kendaraan">
                    <AppSwitch v-model="form.show_parking_fees" label="Tampilkan di publik" name="show_parking_fees" />
                    <Alert v-if="!form.show_parking_fees" severity="warning">
                        <p>Section ini dinonaktifkan dan tidak akan tampil di halaman publik.</p>
                    </Alert>
                    <div v-show="form.show_parking_fees" class="space-y-2">
                        <AppButton
                            variant="secondary"
                            size="sm"
                            @click="form.parking_fees.push({ vehicle_type: '', price: '', priceDisplay: '', description: '' })"
                        >
                            <Plus class="w-4 h-4" aria-hidden="true" />
                            Tambah
                        </AppButton>
                        <div
                            v-for="(fee, i) in form.parking_fees"
                            :key="i"
                            class="grid grid-cols-1 md:grid-cols-[1fr_1fr_1fr_auto] gap-2 items-center p-3 rounded-xl bg-gray-50 dark:bg-[#0c211b]"
                        >
                            <AppInput v-model="fee.vehicle_type" size="sm" :name="`parking-type-${i}`" placeholder="Jenis kendaraan" :aria-label="`Jenis kendaraan baris ${i + 1}`" />
                            <input
                                :value="fee.priceDisplay"
                                @input="handleParkingPriceInput($event, fee)"
                                type="text"
                                placeholder="Rp 0"
                                :class="rowInputClass"
                                :aria-label="`Biaya parkir baris ${i + 1}`"
                            >
                            <AppInput v-model="fee.description" size="sm" :name="`parking-desc-${i}`" placeholder="Keterangan" :aria-label="`Keterangan biaya parkir baris ${i + 1}`" />
                            <AppIconButton
                                :label="`Hapus baris biaya parkir ${i + 1}`"
                                variant="danger"
                                size="sm"
                                class="justify-self-start"
                                @click="form.parking_fees.splice(i, 1)"
                            >
                                <Trash2 class="w-4 h-4" aria-hidden="true" />
                            </AppIconButton>
                        </div>
                        <p v-if="!form.parking_fees.length" class="text-center py-4 text-xs text-gray-500 dark:text-gray-400">Belum ada biaya parkir</p>
                    </div>
                </FormSection>
            </div>

            <!-- Sidebar -->
            <div class="space-y-5">
                <!-- Status -->
                <FormSection title="Status" description="Status tampil destinasi">
                    <AppCheckbox v-model="form.is_active" label="Aktif" name="is_active" />
                    <AppCheckbox v-model="form.is_featured" label="Unggulan" name="is_featured" />
                </FormSection>

                <!-- Cover image -->
                <FormSection title="Cover" description="Gambar utama destinasi (maks 2MB)">
                    <label
                        class="block cursor-pointer"
                        @dragover.prevent="isDraggingCover = true"
                        @dragleave.prevent="isDraggingCover = false"
                        @drop.prevent="handleCoverDrop"
                    >
                        <div
                            v-if="!coverPreview"
                            :class="[
                                'border-2 border-dashed rounded-xl p-6 text-center transition-colors aspect-video flex flex-col items-center justify-center',
                                isDraggingCover
                                    ? 'border-primary-500 bg-primary-50 dark:bg-[#0e2620]'
                                    : 'border-gray-300 dark:border-[#1d4335] hover:border-primary-400',
                            ]"
                        >
                            <Upload class="w-10 h-10 mx-auto text-gray-400 mb-2" aria-hidden="true" />
                            <p class="text-xs text-gray-600 dark:text-gray-300">Drag &amp; drop atau klik</p>
                            <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-1">Max 2MB • JPG, PNG</p>
                        </div>
                        <input type="file" accept="image/*" @change="handleCoverUpload" class="hidden">
                    </label>
                    <div v-if="coverPreview" class="space-y-2">
                        <div class="rounded-xl overflow-hidden aspect-video bg-gray-100 dark:bg-[#16342a] border border-gray-200 dark:border-[#1d4335]">
                            <img :src="coverPreview" alt="Pratinjau gambar cover destinasi" class="w-full h-full object-cover">
                        </div>
                        <div class="flex items-center gap-2">
                            <AppButton variant="secondary" size="sm" @click="openCoverEditor">
                                <Pencil class="w-4 h-4" aria-hidden="true" />
                                Edit
                            </AppButton>
                            <AppButton variant="danger" size="sm" @click="removeCover">
                                <X class="w-4 h-4" aria-hidden="true" />
                                Hapus
                            </AppButton>
                        </div>
                    </div>
                </FormSection>

                <!-- Gallery -->
                <FormSection title="Galeri Foto" description="Foto destinasi (maks 5MB per foto)">
                    <div v-if="galleryPreviews.length" class="grid grid-cols-2 gap-2">
                        <div
                            v-for="(img, i) in galleryPreviews"
                            :key="i"
                            class="relative rounded-lg overflow-hidden aspect-video bg-gray-100 dark:bg-[#16342a] group"
                        >
                            <img :src="img" :alt="`Pratinjau foto galeri ${i + 1}`" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center gap-1.5 opacity-100 md:opacity-0 md:group-hover:opacity-100 md:group-focus-within:opacity-100 transition-opacity">
                                <AppIconButton :label="`Edit foto galeri ${i + 1}`" variant="solid" size="sm" @click="openGalleryEditor(i)">
                                    <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                                </AppIconButton>
                                <AppIconButton :label="`Hapus foto galeri ${i + 1}`" variant="danger" size="sm" @click="removeGalleryImage(i)">
                                    <X class="w-3.5 h-3.5" aria-hidden="true" />
                                </AppIconButton>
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
                            :class="[
                                'border-2 border-dashed rounded-xl p-4 text-center transition-colors aspect-video flex flex-col items-center justify-center',
                                isDraggingGallery
                                    ? 'border-primary-500 bg-primary-50 dark:bg-[#0e2620]'
                                    : 'border-gray-300 dark:border-[#1d4335] hover:border-primary-400',
                            ]"
                        >
                            <Plus class="w-5 h-5 mx-auto text-gray-400 mb-2" aria-hidden="true" />
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tambah Gambar</p>
                        </div>
                        <input type="file" accept="image/*" multiple @change="handleGalleryUpload" class="hidden">
                    </label>
                </FormSection>

                <!-- Contact -->
                <FormSection title="Kontak" description="Informasi kontak destinasi">
                    <div>
                        <label for="contact-phone" class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">
                            Telepon
                            <span class="text-status-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="contact-phone"
                            :value="form.contact_phone"
                            @input="handlePhoneInput"
                            @blur="markTouched('contact_phone')"
                            type="tel"
                            placeholder="+62 8xx xxxx xxxx"
                            :class="[nativeInputBase, fieldErrors.contact_phone ? nativeInputError : nativeInputOk]"
                        >
                        <p v-if="fieldErrors.contact_phone" class="mt-1.5 text-xs text-status-danger" role="alert">{{ fieldErrors.contact_phone }}</p>
                    </div>
                    <AppInput
                        v-model="form.contact_email"
                        label="Email"
                        type="email"
                        name="contact_email"
                        placeholder="email@gmail.com"
                        :error="fieldErrors.contact_email"
                        @blur="markTouched('contact_email')"
                    />
                </FormSection>
            </div>
        </form>

        <template #footer>
            <AppButton :loading="processing" @click="submit">
                <Save class="w-4 h-4" aria-hidden="true" />
                {{ processing ? 'Menyimpan...' : 'Simpan Destinasi' }}
            </AppButton>
        </template>

        <ImageEditorModal :show="showImageEditor" :image-url="editingImageUrl" @close="showImageEditor = false" @save="handleEditorSave" />
    </AdminPageShell>
</template>
