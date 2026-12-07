<script setup>
/**
 * Alert - inline message banner. Severity is semantic only.
 */
defineProps({
    severity: { type: String, default: 'info' }, // info | success | warning | danger
    title: { type: String, default: '' },
    dismissible: { type: Boolean, default: false },
});

defineEmits(['dismiss']);

const ICONS = {
    info: 'M12 8v4M12 16h.01',
    success: 'M4.5 12.5l5 5L19.5 7',
    warning: 'M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0zM12 9v4M12 17h.01',
    danger: 'M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0zM12 9v4M12 17h.01',
};

const CLASSES = {
    info: 'bg-status-info/10 border-status-info/25 text-status-info',
    success: 'bg-status-success/10 border-status-success/25 text-status-success',
    warning: 'bg-status-warning/10 border-status-warning/25 text-status-warning',
    danger: 'bg-status-danger/10 border-status-danger/25 text-status-danger',
};
</script>

<template>
    <div
        role="alert"
        :class="['flex items-start gap-3 rounded-[13px] border px-4 py-3 text-sm', CLASSES[severity] || CLASSES.info]"
    >
        <svg class="w-5 h-5 flex-shrink-0 mt-px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path :d="ICONS[severity] || ICONS.info"/>
        </svg>
        <div class="flex-1 min-w-0 text-gray-800 dark:text-gray-100">
            <p v-if="title" class="font-semibold">{{ title }}</p>
            <div :class="title ? 'mt-0.5' : ''"><slot /></div>
        </div>
        <button
            v-if="dismissible"
            type="button"
            class="flex-shrink-0 w-7 h-7 -m-1 flex items-center justify-center rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-white/40 dark:hover:bg-black/20 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            aria-label="Tutup pesan"
            @click="$emit('dismiss')"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
</template>
