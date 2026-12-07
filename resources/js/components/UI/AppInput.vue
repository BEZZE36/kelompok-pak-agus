<script setup>
/**
 * AppInput - shared text input with label, helper, and error wiring.
 * The label is always visible (never a placeholder).
 */
import { computed, useAttrs } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    name: { type: String, default: null },
    placeholder: { type: String, default: '' },
    helper: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
    size: { type: String, default: 'md' }, // sm | md
    id: { type: String, default: null },
});

const emit = defineEmits(['update:modelValue']);
const attrs = useAttrs();

const inputId = computed(() => props.id || props.name || `input-${Math.random().toString(36).slice(2, 9)}`);
const invalid = computed(() => !!props.error);

const sizeClasses = {
    sm: 'h-9 text-xs px-3',
    md: 'h-11 text-sm px-3.5',
};
</script>

<template>
    <div class="w-full">
        <label v-if="label" :for="inputId" class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">
            {{ label }}
            <span v-if="required" class="text-status-danger" aria-hidden="true">*</span>
        </label>
        <input
            :id="inputId"
            v-bind="attrs"
            :type="type"
            :value="modelValue"
            :name="name"
            :placeholder="placeholder"
            :disabled="disabled"
            :readonly="readonly"
            :aria-invalid="invalid || undefined"
            :aria-describedby="error ? `${inputId}-error` : (helper ? `${inputId}-helper` : undefined)"
            :class="[
                'w-full bg-white dark:bg-[#0e2620] border rounded-[11px] text-gray-900 dark:text-gray-100 placeholder:text-gray-400',
                'transition-[border-color,box-shadow] duration-150 ease-[cubic-bezier(0.2,0,0,1)]',
                'focus:outline-none focus:ring-2',
                sizeClasses[size] || sizeClasses.md,
                invalid
                    ? 'border-status-danger focus:border-status-danger focus:ring-status-danger/20'
                    : 'border-gray-300 dark:border-[#1d4335] hover:border-primary-300 focus:border-primary-500 focus:ring-primary-500/20',
                disabled ? 'opacity-60 cursor-not-allowed bg-gray-50 dark:bg-[#0c211b]' : '',
            ]"
            @input="emit('update:modelValue', $event.target.value)"
        />
        <p v-if="error" :id="`${inputId}-error`" class="mt-1.5 text-xs text-status-danger flex items-center gap-1" role="alert">
            <svg class="w-3.5 h-3.5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
            {{ error }}
        </p>
        <p v-else-if="helper" :id="`${inputId}-helper`" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
            {{ helper }}
        </p>
    </div>
</template>
