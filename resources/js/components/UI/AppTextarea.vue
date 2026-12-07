<script setup>
/**
 * AppTextarea - shared textarea with label/helper/error wiring.
 */
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, default: '' },
    name: { type: String, default: null },
    placeholder: { type: String, default: '' },
    helper: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
    rows: { type: [String, Number], default: 4 },
    id: { type: String, default: null },
});

const emit = defineEmits(['update:modelValue']);

const inputId = computed(() => props.id || props.name || `ta-${Math.random().toString(36).slice(2, 9)}`);
const invalid = computed(() => !!props.error);
</script>

<template>
    <div class="w-full">
        <label v-if="label" :for="inputId" class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">
            {{ label }}
            <span v-if="required" class="text-status-danger" aria-hidden="true">*</span>
        </label>
        <textarea
            :id="inputId"
            :value="modelValue"
            :name="name"
            :placeholder="placeholder"
            :disabled="disabled"
            :readonly="readonly"
            :rows="rows"
            :aria-invalid="invalid || undefined"
            :aria-describedby="error ? `${inputId}-error` : (helper ? `${inputId}-helper` : undefined)"
            :class="[
                'w-full bg-white dark:bg-[#0e2620] border rounded-[11px] text-sm text-gray-900 dark:text-gray-100 placeholder:text-gray-400 py-2.5 px-3.5',
                'transition-[border-color,box-shadow] duration-150 ease-[cubic-bezier(0.2,0,0,1)]',
                'focus:outline-none focus:ring-2',
                invalid
                    ? 'border-status-danger focus:border-status-danger focus:ring-status-danger/20'
                    : 'border-gray-300 dark:border-[#1d4335] hover:border-primary-300 focus:border-primary-500 focus:ring-primary-500/20',
                disabled ? 'opacity-60 cursor-not-allowed bg-gray-50 dark:bg-[#0c211b]' : '',
            ]"
            @input="emit('update:modelValue', $event.target.value)"
        ></textarea>
        <p v-if="error" :id="`${inputId}-error`" class="mt-1.5 text-xs text-status-danger" role="alert">{{ error }}</p>
        <p v-else-if="helper" :id="`${inputId}-helper`" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">{{ helper }}</p>
    </div>
</template>
