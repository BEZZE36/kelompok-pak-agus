<script setup>
/**
 * StatusBadge - pill badge where status is conveyed by text + icon + color
 * (never color alone), mapped from common status keys.
 */
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    label: { type: String, default: '' },
});

const STATUS_MAP = {
    // Common keys across the app
    active: { label: 'Aktif', icon: 'M4.5 12.5l5 5L19.5 7', color: 'bg-status-success/10 text-status-success border-status-success/25' },
    inactive: { label: 'Nonaktif', icon: 'M6 6l12 12M18 6L6 18', color: 'bg-gray-100 text-gray-600 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335]' },
    pending: { label: 'Menunggu', icon: 'M12 8v4l3 3', color: 'bg-status-warning/10 text-status-warning border-status-warning/25' },
    waiting: { label: 'Menunggu', icon: 'M12 8v4l3 3', color: 'bg-status-warning/10 text-status-warning border-status-warning/25' },
    verified: { label: 'Terverifikasi', icon: 'M4.5 12.5l5 5L19.5 7', color: 'bg-status-success/10 text-status-success border-status-success/25' },
    paid: { label: 'Dibayar', icon: 'M4.5 12.5l5 5L19.5 7', color: 'bg-status-success/10 text-status-success border-status-success/25' },
    success: { label: 'Berhasil', icon: 'M4.5 12.5l5 5L19.5 7', color: 'bg-status-success/10 text-status-success border-status-success/25' },
    completed: { label: 'Selesai', icon: 'M4.5 12.5l5 5L19.5 7', color: 'bg-status-success/10 text-status-success border-status-success/25' },
    failed: { label: 'Gagal', icon: 'M6 6l12 12M18 6L6 18', color: 'bg-status-danger/10 text-status-danger border-status-danger/25' },
    cancelled: { label: 'Dibatalkan', icon: 'M6 6l12 12M18 6L6 18', color: 'bg-status-danger/10 text-status-danger border-status-danger/25' },
    rejected: { label: 'Ditolak', icon: 'M6 6l12 12M18 6L6 18', color: 'bg-status-danger/10 text-status-danger border-status-danger/25' },
    blocked: { label: 'Diblokir', icon: 'M5 5h14v14H5z', color: 'bg-status-danger/10 text-status-danger border-status-danger/25' },
    banned: { label: 'Diblokir', icon: 'M5 5h14v14H5z', color: 'bg-status-danger/10 text-status-danger border-status-danger/25' },
    draft: { label: 'Draf', icon: 'M12 20h9M16.5 3.5l4 4L7 21H3v-4z', color: 'bg-gray-100 text-gray-600 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335]' },
    expired: { label: 'Kedaluwarsa', icon: 'M12 8v4l3 3', color: 'bg-gray-100 text-gray-600 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335]' },
    used: { label: 'Terpakai', icon: 'M4.5 12.5l5 5L19.5 7', color: 'bg-gray-100 text-gray-600 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335]' },
    archived: { label: 'Diarsipkan', icon: 'M3 8h18M3 12h18M3 16h18', color: 'bg-gray-100 text-gray-600 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335]' },
    published: { label: 'Terbit', icon: 'M4.5 12.5l5 5L19.5 7', color: 'bg-status-success/10 text-status-success border-status-success/25' },
    approved: { label: 'Disetujui', icon: 'M4.5 12.5l5 5L19.5 7', color: 'bg-status-success/10 text-status-success border-status-success/25' },
    processing: { label: 'Diproses', icon: 'M12 8v4l3 3', color: 'bg-status-info/10 text-status-info border-status-info/25' },
    info: { label: 'Info', icon: 'M12 8v4M12 16h.01', color: 'bg-status-info/10 text-status-info border-status-info/25' },
    new: { label: 'Baru', icon: 'M12 8v4l3 3', color: 'bg-status-info/10 text-status-info border-status-info/25' },
};

const resolved = computed(() => {
    const key = props.status?.toLowerCase?.() || String(props.status);
    return STATUS_MAP[key] || { label: props.label || key, icon: 'M12 8v4l3 3', color: 'bg-gray-100 text-gray-600 dark:bg-[#16342a] dark:text-gray-300 border-gray-200 dark:border-[#1d4335]' };
});

const text = computed(() => props.label || resolved.value.label);
</script>

<template>
    <span
        :class="['inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap', resolved.color]"
    >
        <svg class="w-3 h-3 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path :d="resolved.icon"/>
        </svg>
        <span>{{ text }}</span>
    </span>
</template>
