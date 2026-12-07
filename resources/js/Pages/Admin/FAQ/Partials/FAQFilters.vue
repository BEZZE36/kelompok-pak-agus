<script setup>
import { Search, Filter, Tag } from '@/components/Icons';
import PremiumSearch from '@/components/Admin/PremiumSearch.vue';

const props = defineProps({
    search: String,
    category: String,
    categories: Array,
    getCount: Function
});

const emit = defineEmits(['update:search', 'update:category']);
</script>

<template>
    <div class="space-y-3">
        <!-- Search -->
        <div class="max-w-md">
            <PremiumSearch 
                :modelValue="search"
                @update:modelValue="emit('update:search', $event)"
                placeholder="Cari pertanyaan atau jawaban..."
            />
        </div>

        <!-- Category Tabs -->
        <div class="flex flex-wrap items-center gap-2">
            <button 
                type="button" 
                @click="emit('update:category', 'all')"
                :class="[
                    'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border transition-all hover:scale-105',
                    category === 'all' 
                        ? 'bg-gradient-to-r from-violet-500 to-purple-600 text-white border-transparent shadow-lg' 
                        : 'bg-white text-gray-600 border-gray-200 hover:shadow-lg'
                ]"
            >
                <Filter class="w-3.5 h-3.5" />
                Semua
                <span :class="['px-1.5 py-0.5 rounded-lg text-[10px] font-bold', category === 'all' ? 'bg-white/20' : 'bg-gray-100']">
                    {{ getCount('all') }}
                </span>
            </button>

            <button 
                v-for="cat in categories" 
                :key="cat.name"
                type="button" 
                @click="emit('update:category', cat.name)"
                :class="[
                    'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border transition-all hover:scale-105',
                    category === cat.name 
                        ? `bg-gradient-to-r ${cat.gradient} text-white border-transparent shadow-lg` 
                        : 'bg-white text-gray-600 border-gray-200 hover:shadow-lg'
                ]"
            >
                <Tag class="w-3.5 h-3.5" />
                {{ cat.name }}
                <span :class="['px-1.5 py-0.5 rounded-lg text-[10px] font-bold', category === cat.name ? 'bg-white/20' : 'bg-gray-100']">
                    {{ getCount(cat.name) }}
                </span>
            </button>
        </div>
    </div>
</template>
