<script setup>
import { HelpCircle, Plus } from '@/components/Icons';

defineProps({
    count: { type: Number, default: 0 },
    categoriesCount: { type: Number, default: 5 }
});

const emit = defineEmits(['add']);
</script>

<template>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-violet-500 via-purple-500 to-violet-600 p-5 shadow-2xl">
        <!-- Animated Background -->
        <div class="absolute inset-0 overflow-hidden">
            <div class="absolute -top-20 -right-20 w-60 h-60 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
            <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/5 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s"></div>
        </div>
        
        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="absolute inset-0 bg-white/30 rounded-xl blur-lg"></div>
                    <div class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xl ring-2 ring-white/30 shadow-xl">
                        <HelpCircle class="h-5 w-5 text-white" />
                    </div>
                </div>
                <div>
                    <div class="flex items-center gap-2 mb-0.5">
                        <h1 class="text-lg font-bold text-white tracking-tight">Kelola FAQ</h1>
                        <span class="px-2 py-0.5 bg-white/20 rounded-full text-[10px] font-bold text-white/90 backdrop-blur-sm">{{ count }} FAQ</span>
                    </div>
                    <p class="text-purple-100/80 text-xs">{{ count }} pertanyaan • {{ categoriesCount }} kategori</p>
                </div>
            </div>
            <button 
                @click="emit('add')" 
                type="button"
                class="group inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-violet-600 text-xs font-bold hover:bg-violet-50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 shadow-lg"
            >
                <Plus class="w-4 h-4 group-hover:rotate-90 transition-transform duration-500" />
                <span>Tambah Pertanyaan</span>
            </button>
        </div>
    </div>
</template>
