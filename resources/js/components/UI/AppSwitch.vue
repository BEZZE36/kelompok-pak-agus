<script setup>
/**
 * AppSwitch - toggle switch with visible label.
 */
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    label: { type: String, default: '' },
    helper: { type: String, default: '' },
    name: { type: String, default: null },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: null },
});

const emit = defineEmits(['update:modelValue']);

const inputId = computed(() => props.id || props.name || `sw-${Math.random().toString(36).slice(2, 9)}`);
</script>

<template>
    <div class="w-full">
        <div class="flex items-center justify-between gap-3">
            <label v-if="label" :for="inputId" class="text-sm font-medium text-gray-800 dark:text-gray-200 cursor-pointer select-none">
                {{ label }}
            </label>
            <button
                :id="inputId"
                type="button"
                role="switch"
                :aria-checked="!!modelValue"
                :aria-label="label || name"
                :disabled="disabled"
                :class="[
                    'relative inline-flex flex-shrink-0 w-11 h-6 rounded-full transition-colors duration-150 ease-[cubic-bezier(0.2,0,0,1)]',
                    'focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2',
                    modelValue ? 'bg-primary-600' : 'bg-gray-300 dark:bg-[#1d4335]',
                    disabled ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer',
                ]"
                @click="emit('update:modelValue', !modelValue)"
            >
                <span
                    aria-hidden="true"
                    :class="[
                        'absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow-sm transition-transform duration-150 ease-[cubic-bezier(0.2,0,0,1)]',
                        modelValue ? 'translate-x-5' : 'translate-x-0',
                    ]"
                ></span>
            </button>
        </div>
        <p v-if="helper" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">{{ helper }}</p>
    </div>
</template>
