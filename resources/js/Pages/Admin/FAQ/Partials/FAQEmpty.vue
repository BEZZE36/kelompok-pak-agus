<script setup>
import { HelpCircle, Plus } from '@/components/Icons';

defineProps({
    search: String,
    category: String
});

const emit = defineEmits(['add']);
</script>

<template>
    <div class="text-center py-12 bg-white rounded-2xl border border-gray-100 shadow-xl">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-violet-100 to-purple-100 mb-4">
            <HelpCircle class="w-8 h-8 text-violet-400" />
        </div>
        <h3 class="text-sm font-bold text-gray-800 mb-1">
            {{ search ? 'Tidak Ditemukan' : (category === 'all' ? 'Belum Ada FAQ' : 'Tidak Ada FAQ di Kategori Ini') }}
        </h3>
        <p class="text-gray-500 text-xs mb-5 max-w-md mx-auto px-4">
            {{ search ? 'Coba kata kunci lain atau tambah FAQ baru' : 'Klik tombol di bawah untuk menambahkan FAQ baru.' }}
        </p>
        <button 
            type="button" 
            @click="emit('add')"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-violet-500 to-purple-600 text-white font-bold text-xs shadow-xl shadow-violet-500/30 hover:shadow-violet-500/50 hover:-translate-y-0.5 hover:scale-105 transition-all"
        >
            <Plus class="w-3.5 h-3.5" />
            Tambah Pertanyaan
        </button>
    </div>
</template>
