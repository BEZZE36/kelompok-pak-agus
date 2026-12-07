<script setup>
import { ref, computed, watch } from 'vue';
import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight } from '@/components/Icons';

const props = defineProps({
    currentPage: {
        type: Number,
        required: true
    },
    lastPage: {
        type: Number,
        required: true
    },
    from: {
        type: Number,
        default: 0
    },
    to: {
        type: Number,
        default: 0
    },
    total: {
        type: Number,
        required: true
    },
    perPage: {
        type: Number,
        default: 10
    },
    itemName: {
        type: String,
        default: 'item'
    },
    // Color theme: emerald, blue, violet, rose, amber
    theme: {
        type: String,
        default: 'emerald'
    }
});

const emit = defineEmits(['page-change', 'per-page-change']);

// Go to page input
const goToPage = ref('');
const perPageInput = ref(props.perPage);

// Sync perPageInput when props.perPage changes
watch(() => props.perPage, (newVal) => {
    perPageInput.value = newVal;
});

// Theme colors
const themeColors = computed(() => {
    const themes = {
        emerald: {
            active: 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/30',
            hover: 'hover:bg-emerald-50 hover:text-emerald-600 hover:border-emerald-200',
            ring: 'focus:ring-emerald-500/20 focus:border-emerald-500',
            text: 'text-emerald-600',
            bg: 'bg-emerald-50'
        },
        blue: {
            active: 'bg-gradient-to-r from-blue-500 to-indigo-600 text-white shadow-lg shadow-blue-500/30',
            hover: 'hover:bg-blue-50 hover:text-blue-600 hover:border-blue-200',
            ring: 'focus:ring-blue-500/20 focus:border-blue-500',
            text: 'text-blue-600',
            bg: 'bg-blue-50'
        },
        violet: {
            active: 'bg-gradient-to-r from-violet-500 to-purple-600 text-white shadow-lg shadow-violet-500/30',
            hover: 'hover:bg-violet-50 hover:text-violet-600 hover:border-violet-200',
            ring: 'focus:ring-violet-500/20 focus:border-violet-500',
            text: 'text-violet-600',
            bg: 'bg-violet-50'
        },
        rose: {
            active: 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-lg shadow-rose-500/30',
            hover: 'hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200',
            ring: 'focus:ring-rose-500/20 focus:border-rose-500',
            text: 'text-rose-600',
            bg: 'bg-rose-50'
        },
        amber: {
            active: 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-lg shadow-amber-500/30',
            hover: 'hover:bg-amber-50 hover:text-amber-600 hover:border-amber-200',
            ring: 'focus:ring-amber-500/20 focus:border-amber-500',
            text: 'text-amber-600',
            bg: 'bg-amber-50'
        }
    };
    return themes[props.theme] || themes.emerald;
});

// Generate visible page numbers
const visiblePages = computed(() => {
    const pages = [];
    const current = props.currentPage;
    const last = props.lastPage;
    
    if (last <= 7) {
        for (let i = 1; i <= last; i++) {
            pages.push(i);
        }
    } else {
        pages.push(1);
        
        if (current > 4) {
            pages.push('...');
        }
        
        const start = Math.max(2, current - 1);
        const end = Math.min(last - 1, current + 1);
        
        for (let i = start; i <= end; i++) {
            if (!pages.includes(i)) pages.push(i);
        }
        
        if (current < last - 3) {
            pages.push('...');
        }
        
        if (!pages.includes(last)) {
            pages.push(last);
        }
    }
    
    return pages;
});

// Navigation handlers
const goToPageNumber = (page) => {
    if (page >= 1 && page <= props.lastPage && page !== props.currentPage) {
        emit('page-change', page);
    }
};

const handleGoToPage = () => {
    let page = parseInt(goToPage.value);
    if (!isNaN(page) && page >= 1) {
        // If page exceeds lastPage, redirect to last page
        if (page > props.lastPage) {
            page = props.lastPage;
        }
        goToPageNumber(page);
        goToPage.value = '';
    }
};

const handlePerPageChange = () => {
    const value = parseInt(perPageInput.value);
    if (!isNaN(value) && value >= 1 && value <= 100 && value !== props.perPage) {
        emit('per-page-change', value);
    }
};
</script>

<template>
    <div class="px-5 py-4 border-t border-gray-100 bg-gradient-to-r from-gray-50/80 via-white to-gray-50/80">
        <div class="flex flex-col lg:flex-row items-center justify-between gap-4">
            <!-- Info Text -->
            <p class="text-xs text-gray-500 order-2 lg:order-1">
                Menampilkan <span :class="['font-bold', themeColors.text]">{{ from }}-{{ to }}</span> 
                dari <span class="font-bold text-gray-700">{{ total }}</span> {{ itemName }}
            </p>
            
            <!-- Pagination Controls -->
            <div class="flex items-center gap-3 order-1 lg:order-2 flex-wrap justify-center">
                <!-- Navigation Buttons -->
                <div class="flex items-center gap-1 p-1.5 bg-white rounded-xl shadow-sm border border-gray-100">
                    <!-- First Page -->
                    <button 
                        @click="goToPageNumber(1)"
                        :disabled="currentPage === 1"
                        :class="[
                            'relative p-2 rounded-lg text-xs font-medium transition-all duration-200',
                            currentPage === 1 
                                ? 'text-gray-300 cursor-not-allowed' 
                                : 'text-gray-500 hover:bg-gray-100 hover:text-gray-700 active:scale-95'
                        ]"
                        title="Halaman Pertama"
                    >
                        <ChevronsLeft class="w-4 h-4" />
                    </button>
                    
                    <!-- Previous Page -->
                    <button 
                        @click="goToPageNumber(currentPage - 1)"
                        :disabled="currentPage === 1"
                        :class="[
                            'relative p-2 rounded-lg text-xs font-medium transition-all duration-200',
                            currentPage === 1 
                                ? 'text-gray-300 cursor-not-allowed' 
                                : 'text-gray-500 hover:bg-gray-100 hover:text-gray-700 active:scale-95'
                        ]"
                        title="Sebelumnya"
                    >
                        <ChevronLeft class="w-4 h-4" />
                    </button>
                    
                    <!-- Page Numbers -->
                    <div class="flex items-center gap-1 px-1">
                        <template v-for="(page, index) in visiblePages" :key="index">
                            <span 
                                v-if="page === '...'" 
                                class="px-2 py-1.5 text-xs text-gray-400 select-none"
                            >...</span>
                            <button 
                                v-else
                                @click="goToPageNumber(page)"
                                :class="[
                                    'relative min-w-[36px] h-9 px-3 rounded-lg text-xs font-bold transition-all duration-200',
                                    page === currentPage 
                                        ? themeColors.active + ' transform scale-105' 
                                        : 'text-gray-600 hover:bg-gray-100 border border-transparent ' + themeColors.hover + ' active:scale-95'
                                ]"
                            >
                                <span 
                                    v-if="page === currentPage" 
                                    class="absolute -bottom-0.5 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-white/80"
                                ></span>
                                {{ page }}
                            </button>
                        </template>
                    </div>
                    
                    <!-- Next Page -->
                    <button 
                        @click="goToPageNumber(currentPage + 1)"
                        :disabled="currentPage === lastPage"
                        :class="[
                            'relative p-2 rounded-lg text-xs font-medium transition-all duration-200',
                            currentPage === lastPage 
                                ? 'text-gray-300 cursor-not-allowed' 
                                : 'text-gray-500 hover:bg-gray-100 hover:text-gray-700 active:scale-95'
                        ]"
                        title="Selanjutnya"
                    >
                        <ChevronRight class="w-4 h-4" />
                    </button>
                    
                    <!-- Last Page -->
                    <button 
                        @click="goToPageNumber(lastPage)"
                        :disabled="currentPage === lastPage"
                        :class="[
                            'relative p-2 rounded-lg text-xs font-medium transition-all duration-200',
                            currentPage === lastPage 
                                ? 'text-gray-300 cursor-not-allowed' 
                                : 'text-gray-500 hover:bg-gray-100 hover:text-gray-700 active:scale-95'
                        ]"
                        title="Halaman Terakhir"
                    >
                        <ChevronsRight class="w-4 h-4" />
                    </button>
                </div>
                
                <!-- Per Page Input -->
                <div class="flex items-center gap-2 px-3 py-1.5 bg-white rounded-xl shadow-sm border border-gray-100">
                    <input 
                        v-model="perPageInput"
                        type="number"
                        min="1"
                        max="100"
                        @keyup.enter="handlePerPageChange"
                        @blur="handlePerPageChange"
                        :class="[
                            'w-12 px-2 py-1 text-xs font-medium text-center rounded-lg border border-gray-200 bg-gray-50/50 outline-none transition-all duration-200',
                            themeColors.ring,
                            'focus:bg-white'
                        ]"
                    />
                    <span class="text-xs text-gray-400">/</span>
                    <span class="text-xs text-gray-400">page</span>
                </div>
                
                <!-- Go to Page - Only show if more than 1 page -->
                <div v-if="lastPage > 1" class="flex items-center gap-2 px-3 py-1.5 bg-white rounded-xl shadow-sm border border-gray-100">
                    <span class="text-xs text-gray-400 whitespace-nowrap">Go to</span>
                    <input 
                        v-model="goToPage"
                        type="number"
                        :min="1"
                        :max="lastPage"
                        @keyup.enter="handleGoToPage"
                        placeholder="—"
                        :class="[
                            'w-12 px-2 py-1 text-xs font-medium text-center rounded-lg border border-gray-200 bg-gray-50/50 outline-none transition-all duration-200',
                            themeColors.ring,
                            'focus:bg-white'
                        ]"
                    />
                    <span class="text-xs text-gray-400">Page</span>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Hide number input spinners */
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input[type="number"] {
    -moz-appearance: textfield;
    appearance: textfield;
}

/* Smooth button press animation */
button:active:not(:disabled) {
    transform: scale(0.95);
}
</style>
