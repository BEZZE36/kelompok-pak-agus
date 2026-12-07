<script setup>
/**
 * AppCheckbox - labeled checkbox.
 * Can render as a single labeled control or a group when `options` is given.
 */
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: [Boolean, Array], default: false },
    label: { type: String, default: '' },
    name: { type: String, default: null },
    helper: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    // Group mode
    options: { type: Array, default: () => [] }, // [{ value, label }]
    id: { type: String, default: null },
});

const emit = defineEmits(['update:modelValue']);

const inputId = computed(() => props.id || props.name || `chk-${Math.random().toString(36).slice(2, 9)}`);
const isGroup = computed(() => Array.isArray(props.modelValue));

function toggleGroupOption(value) {
    const current = Array.isArray(props.modelValue) ? [...props.modelValue] : [];
    const idx = current.indexOf(value);
    if (idx >= 0) current.splice(idx, 1);
    else current.push(value);
    emit('update:modelValue', current);
}
</script>

<template>
    <!-- Group mode -->
    <fieldset v-if="isGroup" class="w-full">
        <legend v-if="label" class="block text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1.5">{{ label }}</legend>
        <div class="space-y-2">
            <label
                v-for="opt in options"
                :key="opt.value"
                class="flex items-start gap-2.5 cursor-pointer select-none"
                :class="disabled ? 'opacity-60 cursor-not-allowed' : ''"
            >
                <input
                    type="checkbox"
                    :value="opt.value"
                    :checked="modelValue.includes(opt.value)"
                    :disabled="disabled"
                    :name="name"
                    class="mt-0.5 w-4 h-4 rounded border-gray-300 dark:border-[#1d4335] text-primary-600 focus:ring-2 focus:ring-primary-500/25 accent-primary-600 cursor-pointer"
                    @change="toggleGroupOption(opt.value)"
                />
                <span class="text-sm text-gray-700 dark:text-gray-300">{{ opt.label }}</span>
            </label>
        </div>
        <p v-if="helper" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">{{ helper }}</p>
    </fieldset>

    <!-- Single mode -->
    <div v-else class="w-full">
        <label class="flex items-start gap-2.5 cursor-pointer select-none" :class="disabled ? 'opacity-60 cursor-not-allowed' : ''">
            <input
                :id="inputId"
                type="checkbox"
                :checked="!!modelValue"
                :disabled="disabled"
                :name="name"
                class="mt-0.5 w-4 h-4 rounded border-gray-300 dark:border-[#1d4335] text-primary-600 focus:ring-2 focus:ring-primary-500/25 accent-primary-600 cursor-pointer"
                @change="emit('update:modelValue', $event.target.checked)"
            />
            <span v-if="label" class="text-sm text-gray-700 dark:text-gray-300">{{ label }}</span>
        </label>
        <p v-if="helper" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400" :style="label ? 'margin-left: 1.625rem' : ''">{{ helper }}</p>
    </div>
</template>
