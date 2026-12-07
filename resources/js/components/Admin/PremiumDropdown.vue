<script setup>
/**
 * PremiumDropdown.vue - EXACT Index.vue style
 */
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { ChevronDown, CheckCircle, Search } from '@/components/Icons';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: '' },
    options: { type: Array, required: true },
    placeholder: { type: String, default: 'Pilih opsi...' },
    searchable: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    minWidth: { type: String, default: '160px' }
});

const emit = defineEmits(['update:modelValue', 'change']);

const isOpen = ref(false);
const searchQuery = ref('');
const dropdownRef = ref(null);

const selectedOption = computed(() => props.options.find(opt => opt.value === props.modelValue));

const filteredOptions = computed(() => {
    if (!searchQuery.value) return props.options;
    return props.options.filter(opt => opt.label.toLowerCase().includes(searchQuery.value.toLowerCase()));
});

const toggle = () => {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
    if (isOpen.value) searchQuery.value = '';
};

const selectOption = (option) => {
    emit('update:modelValue', option.value);
    emit('change', option.value);
    isOpen.value = false;
};

const handleClickOutside = (e) => {
    if (dropdownRef.value && !dropdownRef.value.contains(e.target)) isOpen.value = false;
};

onMounted(() => document.addEventListener('click', handleClickOutside));
onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside));
</script>

<template>
    <div ref="dropdownRef" class="relative" :style="{ minWidth }">
        <!-- Trigger - EXACT Index.vue line 497 -->
        <button
            type="button"
            @click="toggle"
            :disabled="disabled"
            class="flex items-center gap-2 pl-3.5 pr-3 py-2.5 text-xs rounded-xl border border-gray-200 bg-gray-50/50 outline-none hover:border-emerald-300 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white transition-all cursor-pointer min-w-[160px]"
        >
            <!-- Image in trigger -->
            <img v-if="selectedOption?.image" :src="selectedOption.image" :alt="selectedOption.label" 
                class="w-5 h-5 rounded-md object-cover flex-shrink-0" />
            <!-- Direct icon (no wrapper) - EXACT Index.vue line 499 -->
            <component v-else-if="selectedOption?.icon" :is="selectedOption.icon" :class="['w-4 h-4 flex-shrink-0', selectedOption?.color || 'text-gray-500']" />
            <span class="flex-1 text-left text-gray-700 truncate max-w-[150px]">{{ selectedOption?.label || placeholder }}</span>
            <ChevronDown :class="['w-4 h-4 text-gray-400 transition-transform flex-shrink-0', isOpen ? 'rotate-180' : '']" />
        </button>

        <!-- Panel - EXACT Index.vue line 512 -->
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-1"
        >
            <div v-if="isOpen" class="absolute top-full left-0 mt-1.5 w-full bg-white rounded-xl shadow-lg border border-gray-100 py-1.5 z-50 overflow-hidden">
                <!-- Search -->
                <div v-if="searchable" class="px-2 pb-1.5 mb-1 border-b border-gray-100">
                    <div class="relative">
                        <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400" />
                        <input v-model="searchQuery" type="text" placeholder="Cari..."
                            class="w-full pl-8 pr-3 py-1.5 text-xs rounded-lg border border-gray-200 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 focus:outline-none transition-all" />
                    </div>
                </div>

                <!-- Options - EXACT Index.vue line 518-529 -->
                <div class="max-h-[260px] overflow-y-auto">
                    <button
                        v-for="option in filteredOptions"
                        :key="option.value"
                        type="button"
                        @click="selectOption(option)"
                        :class="['w-full flex items-center gap-2.5 px-3.5 py-2.5 text-xs transition-all', option.value === modelValue ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-gray-50']"
                    >
                        <!-- Option Image -->
                        <img v-if="option.image" :src="option.image" :alt="option.label" 
                            class="w-7 h-7 rounded-lg object-cover flex-shrink-0 border border-gray-100" />
                        <!-- Option icon with bg wrapper - EXACT Index.vue line 524-526 -->
                        <div v-else-if="option.icon" :class="['w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0', option.bg || 'bg-gray-100']">
                            <component :is="option.icon" :class="['w-4 h-4', option.color || 'text-gray-500']" />
                        </div>
                        <span class="font-medium truncate max-w-[180px]">{{ option.label }}</span>
                        <CheckCircle v-if="option.value === modelValue" class="w-4 h-4 text-emerald-500 ml-auto flex-shrink-0" />
                    </button>

                    <div v-if="filteredOptions.length === 0" class="px-3.5 py-4 text-center">
                        <p class="text-xs text-gray-400">Tidak ada hasil</p>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
