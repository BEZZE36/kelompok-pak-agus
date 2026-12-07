<script setup>
/**
 * ConfirmDialog - destructive/confirming action dialog.
 * Severity maps the confirm button to a semantic action.
 */
import Modal from './Modal.vue';
import AppButton from './AppButton.vue';

defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: 'Konfirmasi tindakan' },
    message: { type: String, default: 'Tindakan ini tidak dapat dibatalkan.' },
    confirmLabel: { type: String, default: 'Ya, lanjutkan' },
    cancelLabel: { type: String, default: 'Batal' },
    severity: { type: String, default: 'danger' }, // danger | primary
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(['confirm', 'close']);
</script>

<template>
    <Modal :show="show" :title="title" :description="message" size="sm" :closable="!loading" @close="!loading && emit('close')">
        <div class="flex justify-end gap-2.5" slot="footer">
            <AppButton variant="secondary" :disabled="loading" data-autofocus @click="emit('close')">
                {{ cancelLabel }}
            </AppButton>
            <AppButton
                :variant="severity === 'danger' ? 'danger' : 'primary'"
                :loading="loading"
                @click="emit('confirm')"
            >
                {{ confirmLabel }}
            </AppButton>
        </div>
    </Modal>
</template>
