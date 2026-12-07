<script setup>
/**
 * AppSelect - native select styled to the design system.
 * options: [{ value, label }] or { value: label } map.
 */
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    name: { type: String, default: null },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: '' },
    helper: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
    id: { type: String, default: null },
});

const emit = defineEmits(['update:modelValue']);

const inputId = computed(() => props.id || props.name || `sel-${Math.random().toString(36).slice(2, 9)}`);
const invalid = computed(() => !!props.error);

const normalizedOptions = computed(() =>
    props.options.map((o) => (typeof o === 'object' ? o : { value: o, label: String(o) }))
);

const sizeClasses = {
    sm: 'h-9 text-xs pl-3 pr-8',
    md: 'h-11 text-sm pl-3.5 pr-9',
};
</script>

<template>
    <div class="w-full">
        <label v-if="label" :for="inputId" class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">
            {{ label }}
            <span v-if="required" class="text-status-danger" aria-hidden="true">*</span>
        </label>
        <div class="relative">
            <select
                :id="inputId"
                :value="modelValue"
                :name="name"
                :disabled="disabled"
                :aria-invalid="invalid || undefined"
                :aria-describedby="error ? `${inputId}-error` : (helper ? `${inputId}-helper` : undefined)"
                :class="[
                    'w-full appearance-none bg-white dark:bg-[#0e2620] border rounded-[11px] text-gray-900 dark:text-gray-100 font-medium',
                    'transition-[border-color,box-shadow] duration-150 ease-[cubic-bezier(0.2,0,0,1)]',
                    'focus:outline-none focus:ring-2 cursor-pointer',
                    sizeClasses[size] || sizeClasses.md,
                    invalid
                        ? 'border-status-danger focus:border-status-danger focus:ring-status-danger/20'
                        : 'border-gray-300 dark:border-[#1d4335] hover:border-primary-300 focus:border-primary-500 focus:ring-primary-500/20',
                    disabled ? 'opacity-60 cursor-not-allowed bg-gray-50 dark:bg-[#0c211b]' : '',
                ]"
                @change="emit('update:modelValue', $event.target.value)"
            >
                <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
                <option v-for="opt in normalizedOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>
            <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 9l7 7 7-7"/></svg>
        </div>
        <p v-if="error" :id="`${inputId}-error`" class="mt-1.5 text-xs text-status-danger" role="alert">{{ error }}</p>
        <p v-else-if="helper" :id="`${inputId}-helper`" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">{{ helper }}</p>
    </div>
</template>
