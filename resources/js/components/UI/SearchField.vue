<script setup>
/**
 * SearchField - shared search input with clear button and submit-on-enter.
 */
import { computed, ref } from 'vue';
import { Search, X } from '@/components/Icons';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Cari...' },
    size: { type: String, default: 'md' }, // sm | md
    disabled: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    name: { type: String, default: 'search' },
});

const emit = defineEmits(['update:modelValue', 'search']);

const inputRef = ref(null);

const sizeClasses = {
    sm: 'h-9 text-xs pl-9 pr-8',
    md: 'h-11 text-sm pl-10 pr-9',
};

const iconSize = computed(() => (props.size === 'sm' ? 'w-4 h-4' : 'w-4.5 h-4.5'));

function onKeydown(e) {
    if (e.key === 'Enter') emit('search', props.modelValue);
    if (e.key === 'Escape') {
        emit('update:modelValue', '');
        emit('search', '');
    }
}

function clear() {
    emit('update:modelValue', '');
    emit('search', '');
    inputRef.value?.focus();
}

defineExpose({ focus: () => inputRef.value?.focus() });
</script>

<template>
    <div class="relative w-full">
        <Search :class="['absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none', iconSize]" aria-hidden="true" />
        <input
            ref="inputRef"
            type="search"
            :name="name"
            :value="modelValue"
            :placeholder="placeholder"
            :disabled="disabled"
            :aria-label="placeholder"
            :class="[
                'w-full bg-white dark:bg-[#0e2620] border border-gray-300 dark:border-[#1d4335] rounded-[11px]',
                'text-gray-900 dark:text-gray-100 placeholder:text-gray-400 font-medium',
                'transition-[border-color,box-shadow] duration-150 ease-[cubic-bezier(0.2,0,0,1)]',
                'hover:border-primary-300 focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20',
                'disabled:opacity-60 disabled:cursor-not-allowed',
                '[&::-webkit-search-cancel-button]:hidden',
                sizeClasses[size] || sizeClasses.md,
            ]"
            @input="emit('update:modelValue', $event.target.value)"
            @keydown="onKeydown"
        />
        <svg v-if="loading" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-primary-600 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
        <button
            v-else-if="modelValue"
            type="button"
            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 flex items-center justify-center rounded-md text-gray-400 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-[#16342a] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            aria-label="Hapus pencarian"
            @click="clear"
        >
            <X class="w-3.5 h-3.5" aria-hidden="true" />
        </button>
    </div>
</template>
