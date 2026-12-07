<script setup>
/**
 * PremiumSearch.vue - EXACT Index.vue style (line 485-490)
 */
import { ref, watch } from 'vue';
import { Search, X, Loader2 } from '@/components/Icons';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Cari...' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    debounce: { type: Number, default: 0 }
});

const emit = defineEmits(['update:modelValue', 'search', 'clear']);

const inputRef = ref(null);
const internalValue = ref(props.modelValue);

let debounceTimer = null;
watch(() => props.modelValue, (val) => { internalValue.value = val; });
watch(internalValue, (val) => {
    if (props.debounce > 0) {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            emit('update:modelValue', val);
            emit('search', val);
        }, props.debounce);
    } else {
        emit('update:modelValue', val);
    }
});

const handleClear = () => { 
    internalValue.value = ''; 
    emit('update:modelValue', ''); 
    emit('clear'); 
    inputRef.value?.focus(); 
};

const focus = () => inputRef.value?.focus();
defineExpose({ focus });
</script>

<template>
    <!-- EXACT Index.vue line 483-490 -->
    <div class="relative flex-1 max-w-md group">
        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 group-focus-within:text-emerald-500 transition-colors" />
        <Loader2 v-if="loading" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-emerald-500 animate-spin" />
        <input
            ref="inputRef"
            type="text"
            v-model="internalValue"
            :placeholder="placeholder"
            :disabled="disabled"
            @keyup.enter="emit('search', internalValue)"
            class="w-full pl-10 pr-4 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50/50 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white transition-all duration-300"
        />
        <button
            v-if="internalValue && !loading"
            type="button"
            @click.stop="handleClear"
            class="absolute right-3 top-1/2 -translate-y-1/2 p-0.5 rounded text-gray-400 hover:text-gray-600 transition-colors"
        >
            <X class="w-3.5 h-3.5" />
        </button>
    </div>
</template>
