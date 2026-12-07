<script setup>
/**
 * Admin Destinations Show
 * Redesigned to the TNLL design system: AdminPageShell + PageHeader +
 * FormSection/DetailList + StatusBadge + ConfirmDialog. All fetch/toggle/
 * delete logic is preserved.
 */
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AdminToast from '@/components/Admin/AdminToast.vue';
import {
    AdminPageShell, PageHeader, FormSection, DetailList, AppButton,
    ErrorState, ConfirmDialog, StatusBadge, SkeletonState, StatCard,
} from '@/components/UI';
import {
    ArrowLeft, Pencil, CheckCircle, Eye, EyeOff, Star, Trash2, ExternalLink,
} from '@/components/Icons';

const route = useRoute();
const router = useRouter();
const destination = ref({});
const loading = ref(true);
const error = ref(null);
const processing = ref(false);
const deleteConfirm = ref({ show: false, loading: false });
const toast = ref(null);

const daysOfWeek = [
    { key: 'senin', label: 'Senin' },
    { key: 'selasa', label: 'Selasa' },
    { key: 'rabu', label: 'Rabu' },
    { key: 'kamis', label: 'Kamis' },
    { key: 'jumat', label: 'Jumat' },
    { key: 'sabtu', label: 'Sabtu' },
    { key: 'minggu', label: 'Minggu' }
];

const operatingHours = computed(() => {
    const val = destination.value.operating_hours;
    if (!val) return {};
    if (typeof val === 'object') return val;
    try { return JSON.parse(val); } catch { return {}; }
});

const facilities = computed(() => {
    const val = destination.value.facilities;
    if (!val) return [];
    if (Array.isArray(val)) return val;
    try { return JSON.parse(val); } catch { return []; }
});

const rules = computed(() => {
    const val = destination.value.rules;
    if (!val) return [];
    if (Array.isArray(val)) return val;
    try { return JSON.parse(val); } catch { return []; }
});

const prices = computed(() => {
    const val = destination.value.prices;
    if (!val) return [];
    if (Array.isArray(val)) return val;
    try { return JSON.parse(val); } catch { return []; }
});

const parkingFees = computed(() => {
    const val = destination.value.parking_fees;
    if (!val) return [];
    if (Array.isArray(val)) return val;
    try { return JSON.parse(val); } catch { return []; }
});

const mapPreviewUrl = computed(() => {
    if (destination.value.google_maps_embed) {
        const match = destination.value.google_maps_embed.match(/src="([^"]+)"/);
        return match ? match[1] : null;
    }
    return null;
});

const formatRupiah = (num) => {
    if (!num && num !== 0) return '-';
    return 'Rp ' + Number(num).toLocaleString('id-ID');
};

onMounted(async () => {
    try {
        const id = route.params.id;
        const response = await fetch(`/admin/destinations/${id}/show-data`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Failed to fetch destination');
        const data = await response.json();
        destination.value = data.destination || {};
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
});

// Toggle functions
const toggleActive = async () => {
    if (processing.value) return;
    processing.value = true;
    try {
        await fetch(`/admin/destinations/${destination.value.id}/toggle-active`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            credentials: 'include'
        });
        destination.value.is_active = !destination.value.is_active;
        toast.value?.updated(destination.value.is_active ? 'Destinasi diaktifkan' : 'Destinasi dinonaktifkan');
    } catch (e) {
        toast.value?.error('Gagal mengubah status');
    } finally {
        processing.value = false;
    }
};

const toggleFeatured = async () => {
    if (processing.value) return;
    processing.value = true;
    try {
        await fetch(`/admin/destinations/${destination.value.id}/toggle-featured`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            credentials: 'include'
        });
        destination.value.is_featured = !destination.value.is_featured;
        toast.value?.updated(destination.value.is_featured ? 'Ditambahkan ke unggulan' : 'Dihapus dari unggulan');
    } catch (e) {
        toast.value?.error('Gagal mengubah status unggulan');
    } finally {
        processing.value = false;
    }
};

// Delete confirmation
const openDeleteConfirm = () => {
    deleteConfirm.value = { show: true, loading: false };
};

const handleDelete = async () => {
    const item = { id: destination.value.id, name: destination.value.name };
    deleteConfirm.value.loading = true;
    try {
        const response = await fetch(`/admin/destinations/${item.id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        });

        if (!response.ok) {
            const error = await response.json().catch(() => ({}));
            deleteConfirm.value = { show: false, loading: false };
            toast.value?.error(error.message || 'Gagal menghapus destinasi');
            return;
        }

        // Store flash message and redirect
        sessionStorage.setItem('flash_toast', JSON.stringify({ type: 'deleted', message: 'Destinasi berhasil dihapus' }));
        router.push('/admin/destinations');
    } catch (err) {
        deleteConfirm.value = { show: false, loading: false };
        toast.value?.error('Terjadi kesalahan saat menghapus');
    }
};

// Public preview URL
const publicUrl = computed(() => {
    if (destination.value.slug) {
        return `/destinations/${destination.value.slug}`;
    }
    return null;
});

const openPublicPreview = () => {
    if (publicUrl.value) {
        window.open(publicUrl.value, '_blank');
    }
};
</script>

<template>
    <AdminPageShell>
        <template #header>
            <PageHeader
                :breadcrumb="[
                    { label: 'Admin', to: '/admin/dashboard' },
                    { label: 'Destinasi', to: '/admin/destinations' },
                    { label: 'Detail' },
                ]"
                title="Detail Destinasi"
                :description="destination.name || 'Lihat detail destinasi wisata.'"
            >
                <template #actions>
                    <template v-if="!loading && !error">
                        <StatusBadge :status="destination.is_active ? 'active' : 'inactive'" />
                        <AppButton
                            v-if="publicUrl"
                            variant="secondary"
                            size="sm"
                            @click="openPublicPreview"
                        >
                            <ExternalLink class="w-4 h-4" aria-hidden="true" />
                            Preview
                        </AppButton>
                        <AppButton
                            variant="secondary"
                            size="sm"
                            :to="`/admin/destinations/${destination.id}/edit`"
                        >
                            <Pencil class="w-4 h-4" aria-hidden="true" />
                            Edit
                        </AppButton>
                        <AppButton
                            variant="danger"
                            size="sm"
                            @click="openDeleteConfirm"
                        >
                            <Trash2 class="w-4 h-4" aria-hidden="true" />
                            Hapus
                        </AppButton>
                    </template>
                </template>
            </PageHeader>
        </template>

        <!-- Loading skeleton -->
        <div v-if="loading" class="space-y-5">
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                <SkeletonState variant="card" />
                <SkeletonState variant="card" />
                <SkeletonState variant="card" />
            </div>
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
                <div class="xl:col-span-2 space-y-5">
                    <FormSection title="Memuat data...">
                        <SkeletonState variant="text" :count="4" />
                    </FormSection>
                    <FormSection title="Memuat data...">
                        <SkeletonState variant="rect" />
                    </FormSection>
                </div>
                <div class="space-y-5">
                    <FormSection title="Memuat data...">
                        <SkeletonState variant="text" :count="3" />
                    </FormSection>
                </div>
            </div>
        </div>

        <!-- Error state -->
        <div v-else-if="error" class="rounded-2xl bg-white dark:bg-[#10281f] border border-gray-200 dark:border-[#1d4335] shadow-xs">
            <ErrorState title="Gagal Memuat Data" :description="error" :retryable="false">
                <AppButton variant="secondary" size="sm" to="/admin/destinations">
                    <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                    Kembali
                </AppButton>
            </ErrorState>
        </div>

        <template v-else>
            <!-- Quick stats -->
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 mb-5">
                <StatCard :icon="Eye" label="Dilihat" :value="`${destination.views || 0}x`" />
                <StatCard :icon="Star" label="Rating" :value="destination.rating || 0" />
                <div class="bg-white dark:bg-[#10281f] rounded-2xl border border-gray-200 dark:border-[#1d4335] shadow-xs p-4 sm:p-5">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status Publikasi</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            :disabled="processing"
                            :class="[
                                'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold border transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                                destination.is_active
                                    ? 'bg-status-success/10 text-status-success border-status-success/25 hover:bg-status-success/20'
                                    : 'bg-gray-100 text-gray-500 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335] hover:bg-gray-200',
                            ]"
                            :aria-pressed="destination.is_active ? 'true' : 'false'"
                            @click="toggleActive"
                        >
                            <span :class="['w-1.5 h-1.5 rounded-full', destination.is_active ? 'bg-status-success' : 'bg-gray-400']" aria-hidden="true"></span>
                            {{ destination.is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                        <button
                            type="button"
                            :disabled="processing"
                            :class="[
                                'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold border transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                                destination.is_featured
                                    ? 'bg-status-warning/10 text-status-warning border-status-warning/25 hover:bg-status-warning/20'
                                    : 'bg-gray-100 text-gray-500 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335] hover:bg-gray-200',
                            ]"
                            :aria-pressed="destination.is_featured ? 'true' : 'false'"
                            @click="toggleFeatured"
                        >
                            <Star :class="['w-3 h-3', destination.is_featured ? 'fill-current' : '']" aria-hidden="true" />
                            {{ destination.is_featured ? 'Unggulan' : 'Biasa' }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
                <!-- Main content -->
                <div class="xl:col-span-2 space-y-5">
                    <!-- Basic info -->
                    <FormSection title="Informasi Dasar" description="Data utama destinasi">
                        <DetailList :columns="2" :items="[
                            { label: 'Nama Destinasi', value: destination.name },
                            { label: 'Kategori', value: destination.category?.name || 'Umum' },
                            { label: 'Deskripsi Singkat', value: destination.short_description || '-' },
                            { label: 'Lokasi', value: `${destination.city || '-'}` },
                        ]" />
                    </FormSection>

                    <!-- Description -->
                    <FormSection title="Deskripsi Lengkap" description="Deskripsi detail destinasi">
                        <div
                            v-if="destination.description"
                            class="prose prose-sm max-w-none text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-[#0c211b] rounded-xl p-4 border border-gray-200 dark:border-[#1d4335] prose-img:rounded-lg"
                            v-html="destination.description"
                        ></div>
                        <p v-else class="text-sm text-gray-500 dark:text-gray-400 italic">Tidak ada deskripsi</p>
                    </FormSection>

                    <!-- Location -->
                    <FormSection title="Lokasi & Peta" description="Koordinat dan alamat destinasi">
                        <DetailList :columns="2" :items="[
                            { label: 'Latitude', value: destination.latitude },
                            { label: 'Longitude', value: destination.longitude },
                            { label: 'Alamat Lengkap', value: destination.address || '-' },
                            { label: 'Kota', value: destination.city || '-' },
                        ]" />
                        <div v-if="mapPreviewUrl" class="rounded-xl overflow-hidden aspect-video border border-gray-200 dark:border-[#1d4335]">
                            <iframe
                                :src="mapPreviewUrl"
                                class="w-full h-full"
                                style="border:0;"
                                allowfullscreen=""
                                loading="lazy"
                                title="Peta lokasi destinasi"
                            ></iframe>
                        </div>
                        <p v-else class="text-center py-8 text-sm text-gray-500 dark:text-gray-400 italic">Tidak ada embed peta</p>
                    </FormSection>

                    <!-- Operating hours -->
                    <FormSection title="Jam Operasional" description="Jam buka destinasi per hari">
                        <span v-if="destination.show_operating_hours === false" class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-gray-100 dark:bg-[#16342a] text-gray-500 dark:text-gray-400 text-xs font-medium">
                            <EyeOff class="w-3.5 h-3.5" aria-hidden="true" />
                            Hidden dari publik
                        </span>
                        <div class="space-y-2">
                            <div
                                v-for="day in daysOfWeek"
                                :key="day.key"
                                class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 dark:bg-[#0c211b]"
                            >
                                <div class="flex items-center gap-2 min-w-[90px]">
                                    <span
                                        :class="[
                                            'w-4 h-4 rounded border-2 flex items-center justify-center flex-shrink-0',
                                            operatingHours[day.key]?.active
                                                ? 'bg-primary-600 border-primary-600'
                                                : 'border-gray-300 dark:border-[#1d4335]',
                                        ]"
                                        aria-hidden="true"
                                    >
                                        <CheckCircle v-if="operatingHours[day.key]?.active" class="w-3 h-3 text-white" />
                                    </span>
                                    <span :class="['text-sm font-semibold', operatingHours[day.key]?.active ? 'text-gray-900 dark:text-gray-100' : 'text-gray-400 dark:text-gray-500']">{{ day.label }}</span>
                                </div>
                                <template v-if="operatingHours[day.key]?.active">
                                    <div class="flex items-center gap-2 flex-1">
                                        <input :value="operatingHours[day.key]?.open" type="time" readonly :aria-label="`Jam buka ${day.label}`" class="px-2.5 py-1.5 text-xs rounded-[10px] border border-gray-200 dark:border-[#1d4335] bg-gray-100 dark:bg-[#16342a] text-gray-700 dark:text-gray-300 cursor-not-allowed">
                                        <span class="text-gray-400 text-xs" aria-hidden="true">-</span>
                                        <input :value="operatingHours[day.key]?.close" type="time" readonly :aria-label="`Jam tutup ${day.label}`" class="px-2.5 py-1.5 text-xs rounded-[10px] border border-gray-200 dark:border-[#1d4335] bg-gray-100 dark:bg-[#16342a] text-gray-700 dark:text-gray-300 cursor-not-allowed">
                                    </div>
                                </template>
                                <span v-else class="text-gray-400 dark:text-gray-500 text-xs italic">Tutup</span>
                            </div>
                            <div v-if="!daysOfWeek.some((d) => operatingHours[d.key]?.active)" class="text-center text-sm text-gray-500 dark:text-gray-400 italic py-2">Tidak ada jam buka</div>
                        </div>
                    </FormSection>

                    <!-- Facilities & rules -->
                    <FormSection title="Fasilitas & Aturan" description="Fasilitas dan aturan destinasi">
                        <span v-if="destination.show_facilities_rules === false" class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-gray-100 dark:bg-[#16342a] text-gray-500 dark:text-gray-400 text-xs font-medium">
                            <EyeOff class="w-3.5 h-3.5" aria-hidden="true" />
                            Hidden dari publik
                        </span>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <p class="text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-2">Fasilitas</p>
                                <div class="flex flex-wrap gap-1.5" v-if="facilities.length">
                                    <span v-for="(f, i) in facilities" :key="i" class="inline-flex items-center gap-1 px-2.5 py-1 bg-primary-50 dark:bg-[#0e2620] text-primary-700 dark:text-primary-400 text-xs font-semibold rounded-full">{{ f }}</span>
                                </div>
                                <p v-else class="text-sm text-gray-500 dark:text-gray-400 italic">Tidak ada fasilitas</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-2">Aturan</p>
                                <div class="flex flex-wrap gap-1.5" v-if="rules.length">
                                    <span v-for="(r, i) in rules" :key="i" class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 dark:bg-[#16342a] text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-full">{{ r }}</span>
                                </div>
                                <p v-else class="text-sm text-gray-500 dark:text-gray-400 italic">Tidak ada aturan</p>
                            </div>
                        </div>
                    </FormSection>

                    <!-- Prices -->
                    <FormSection title="Harga Tiket" description="Harga tiket masuk per jenis">
                        <span v-if="destination.show_prices === false" class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-gray-100 dark:bg-[#16342a] text-gray-500 dark:text-gray-400 text-xs font-medium">
                            <EyeOff class="w-3.5 h-3.5" aria-hidden="true" />
                            Hidden dari publik
                        </span>
                        <div class="space-y-2" v-if="prices.length">
                            <div
                                v-for="(price, i) in prices"
                                :key="i"
                                class="grid grid-cols-1 md:grid-cols-3 gap-2 p-3 bg-gray-50 dark:bg-[#0c211b] rounded-xl"
                            >
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 m-0">{{ price.ticket_type || price.label || '-' }}</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 m-0 tabular-nums">{{ formatRupiah(price.price) }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400 m-0">{{ price.description || '-' }}</p>
                            </div>
                        </div>
                        <p v-else class="text-center py-4 text-sm text-gray-500 dark:text-gray-400 italic">Belum ada harga tiket</p>
                    </FormSection>

                    <!-- Parking fees -->
                    <FormSection title="Biaya Parkir" description="Tarif parkir per jenis kendaraan">
                        <span v-if="destination.show_parking_fees === false" class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-gray-100 dark:bg-[#16342a] text-gray-500 dark:text-gray-400 text-xs font-medium">
                            <EyeOff class="w-3.5 h-3.5" aria-hidden="true" />
                            Hidden dari publik
                        </span>
                        <div class="space-y-2" v-if="parkingFees.length">
                            <div
                                v-for="(fee, i) in parkingFees"
                                :key="i"
                                class="grid grid-cols-1 md:grid-cols-3 gap-2 p-3 bg-gray-50 dark:bg-[#0c211b] rounded-xl"
                            >
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 m-0">{{ fee.vehicle_type || '-' }}</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 m-0 tabular-nums">{{ formatRupiah(fee.price) }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400 m-0">{{ fee.description || '-' }}</p>
                            </div>
                        </div>
                        <p v-else class="text-center py-4 text-sm text-gray-500 dark:text-gray-400 italic">Belum ada biaya parkir</p>
                    </FormSection>
                </div>

                <!-- Sidebar -->
                <div class="space-y-5">
                    <!-- Gallery -->
                    <FormSection v-if="destination.images?.length" title="Galeri" description="Foto destinasi">
                        <div class="grid grid-cols-2 gap-2">
                            <div
                                v-for="img in destination.images"
                                :key="img.id"
                                class="relative aspect-video bg-gray-100 dark:bg-[#16342a] rounded-lg overflow-hidden border border-gray-200 dark:border-[#1d4335]"
                            >
                                <img
                                    :src="img.image_url"
                                    :alt="`Foto ${destination.name}`"
                                    loading="lazy"
                                    class="w-full h-full object-cover"
                                >
                                <span v-if="img.is_primary" class="absolute top-1 left-1 px-1.5 py-0.5 bg-primary-700 text-white text-[10px] font-bold rounded">Utama</span>
                            </div>
                        </div>
                    </FormSection>

                    <!-- Contact -->
                    <FormSection title="Kontak" description="Informasi kontak destinasi">
                        <DetailList :items="[
                            { label: 'Telepon', value: destination.contact_phone || '-' },
                            { label: 'Email', value: destination.contact_email || '-' },
                        ]" />
                    </FormSection>

                    <!-- Timestamps -->
                    <FormSection title="Waktu" description="Waktu dibuat dan diperbarui">
                        <DetailList :items="[
                            { label: 'Dibuat', value: destination.created_at ? new Date(destination.created_at).toLocaleString('id') : '-' },
                            { label: 'Diupdate', value: destination.updated_at ? new Date(destination.updated_at).toLocaleString('id') : '-' },
                        ]" />
                    </FormSection>
                </div>
            </div>
        </template>

        <!-- Delete confirm dialog -->
        <ConfirmDialog
            :show="deleteConfirm.show"
            title="Hapus Destinasi"
            :message="`Destinasi '${destination.name}' akan dihapus permanen beserta semua gambar dan data terkait.`"
            confirm-label="Ya, hapus"
            severity="danger"
            :loading="deleteConfirm.loading"
            @confirm="handleDelete"
            @close="deleteConfirm.show = false"
        />

        <!-- Toast notifications -->
        <AdminToast ref="toast" />
    </AdminPageShell>
</template>
