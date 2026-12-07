<script setup>
/**
 * MediaUploader - lightweight image upload field with preview + remove.
 * Emits File objects; parent handles the actual upload API.
 */
import { ref, computed } from 'vue';
import { Upload, X } from '@/components/Icons';

const props = defineProps({
    modelValue: { type: [File, String], default: null }, // File or URL
    currentUrl: { type: String, default: '' },             // existing preview URL
    label: { type: String, default: 'Gambar' },
    helper: { type: String, default: 'PNG, JPG, atau WebP. Maks 2MB.' },
    accept: { type: String, default: 'image/png,image/jpeg,image/webp' },
    error: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    name: { type: String, default: 'image' },
});

const emit = defineEmits(['update:modelValue', 'clear']);

const inputRef = ref(null);
const dragOver = ref(false);
const localPreviewUrl = ref('');

const preview = computed(() => {
    if (props.modelValue instanceof File) {
        if (!localPreviewUrl.value) localPreviewUrl.value = URL.createObjectURL(props.modelValue);
        return localPreviewUrl.value;
    }
    if (typeof props.modelValue === 'string' && props.modelValue) return props.modelValue;
    return props.currentUrl;
});

function onFileChange(e) {
    const file = e.target.files?.[0];
    if (file) {
        if (localPreviewUrl.value) URL.revokeObjectURL(localPreviewUrl.value);
        localPreviewUrl.value = '';
        emit('update:modelValue', file);
    }
}

function onDrop(e) {
    dragOver.value = false;
    const file = e.dataTransfer?.files?.[0];
    if (file && props.accept.split(',').some((a) => file.type === a.trim() || a.trim() === 'image/*')) {
        if (localPreviewUrl.value) URL.revokeObjectURL(localPreviewUrl.value);
        localPreviewUrl.value = '';
        emit('update:modelValue', file);
    }
}

function clear() {
    if (localPreviewUrl.value) URL.revokeObjectURL(localPreviewUrl.value);
    localPreviewUrl.value = '';
    if (inputRef.value) inputRef.value.value = '';
    emit('update:modelValue', null);
    emit('clear');
}
</script>

<template>
    <div class="w-full">
        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">{{ label }}</p>
        <div
            :class="[
                'relative rounded-2xl border-2 border-dashed transition-colors',
                error ? 'border-status-danger/50 bg-status-danger/5' : 'border-gray-200 dark:border-[#1d4335] hover:border-primary-400 bg-gray-50/50 dark:bg-[#0e2620]/60',
                disabled ? 'opacity-60 pointer-events-none' : '',
            ]"
            @dragover.prevent="dragOver = true"
            @dragleave.prevent="dragOver = false"
            @drop.prevent="onDrop"
        >
            <!-- Existing / new preview -->
            <div v-if="preview" class="relative p-3">
                <img :src="preview" :alt="`Pratinjau ${label}`" class="mx-auto max-h-44 rounded-xl object-contain" />
                <button
                    type="button"
                    class="absolute top-5 right-5 w-9 h-9 flex items-center justify-center rounded-[10px] bg-[#071b17]/70 text-white hover:bg-[#071b17]/90 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Hapus gambar"
                    @click="clear"
                >
                    <X class="w-4.5 h-4.5" aria-hidden="true" />
                </button>
                <p v-if="modelValue instanceof File" class="mt-2 text-xs text-center text-gray-500 dark:text-gray-400 tabular-nums">
                    {{ modelValue.name }} — {{ (modelValue.size / 1024).toFixed(0) }} KB
                </p>
            </div>

            <!-- Dropzone -->
            <div v-else class="flex flex-col items-center justify-center py-7 px-4 cursor-pointer" role="button" tabindex="0" aria-label="Pilih atau jatuhkan gambar" @click="inputRef?.click()" @keydown.enter.prevent="inputRef?.click()">
                <div class="w-12 h-12 rounded-xl bg-primary-50 dark:bg-[#0e2620] text-primary-600 dark:text-primary-400 flex items-center justify-center">
                    <Upload class="w-6 h-6" aria-hidden="true" />
                </div>
                <p class="mt-3 text-sm font-semibold text-gray-700 dark:text-gray-200">Tarik gambar ke sini</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">atau klik untuk memilih file</p>
            </div>

            <input
                ref="inputRef"
                :name="name"
                type="file"
                :accept="accept"
                class="sr-only"
                :disabled="disabled"
                :aria-label="label"
                @change="onFileChange"
            />
        </div>
        <p v-if="error" class="mt-1.5 text-xs text-status-danger" role="alert">{{ error }}</p>
        <p v-else-if="helper" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">{{ helper }}</p>
    </div>
</template>
