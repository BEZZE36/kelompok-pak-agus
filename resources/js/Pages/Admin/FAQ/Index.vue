<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import { gsap } from 'gsap';
import ConfirmModal from '@/components/ConfirmModal.vue';
import FAQHeader from './Partials/FAQHeader.vue';
import FAQFilters from './Partials/FAQFilters.vue';
import FAQItem from './Partials/FAQItem.vue';
import FAQEmpty from './Partials/FAQEmpty.vue';
import { Save, CheckCircle, X, Loader2, HelpCircle, Tag, MessageSquare } from '@/components/Icons';

const router = useRouter();

// State
const loading = ref(true);
const error = ref(null);
const activeCategory = ref('all');
const items = ref([]);
const searchQuery = ref('');
const showSuccess = ref(false);
const showDeleteModal = ref(false);
const itemToDelete = ref(null);
const isSubmitting = ref(false);
let ctx;

// Categories
const categories = [
    { name: 'Tiket', gradient: 'from-violet-500 to-purple-600', bgLight: 'bg-violet-100', textColor: 'text-violet-700' },
    { name: 'Wisata', gradient: 'from-emerald-500 to-teal-600', bgLight: 'bg-emerald-100', textColor: 'text-emerald-700' },
    { name: 'Fasilitas', gradient: 'from-amber-500 to-orange-600', bgLight: 'bg-amber-100', textColor: 'text-amber-700' },
    { name: 'Pembayaran', gradient: 'from-blue-500 to-indigo-600', bgLight: 'bg-blue-100', textColor: 'text-blue-700' },
    { name: 'Umum', gradient: 'from-slate-500 to-gray-600', bgLight: 'bg-slate-100', textColor: 'text-slate-700' }
];

// Fetch FAQ data from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch('/admin/site-info/api/faq', {
            headers: { 
                'Accept': 'application/json', 
                'X-Requested-With': 'XMLHttpRequest' 
            },
            credentials: 'include'
        });
        if (!response.ok) throw new Error('Failed to fetch FAQ data');
        const data = await response.json();
        const faqItems = data.faqItems || [];
        
        items.value = faqItems.map((item, index) => ({
            id: `faq-${index}-${Date.now()}`,
            question: item.question || '',
            answer: item.answer || '',
            category: item.category || 'Umum',
            expanded: false,
            isNew: false
        }));
    } catch (err) {
        error.value = err.message;
        console.error('[FAQ] Error fetching data:', err);
    } finally {
        loading.value = false;
    }
};

// Initialize
onMounted(async () => {
    await fetchData();
    ctx = gsap.context(() => {
        gsap.fromTo('.stat-card', 
            { opacity: 0, y: 20, scale: 0.95 }, 
            { opacity: 1, y: 0, scale: 1, duration: 0.5, stagger: 0.1, ease: 'back.out(1.7)' }
        );
        gsap.fromTo('.faq-item', 
            { opacity: 0, x: -20 }, 
            { opacity: 1, x: 0, duration: 0.4, stagger: 0.05, delay: 0.3, ease: 'power2.out' }
        );
    });
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

// Computed
const filteredItems = computed(() => {
    let result = items.value;
    if (activeCategory.value !== 'all') {
        result = result.filter(item => item.category === activeCategory.value);
    }
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        result = result.filter(item => 
            item.question.toLowerCase().includes(query) || 
            item.answer.toLowerCase().includes(query)
        );
    }
    return result;
});

// Stats
const stats = computed(() => ({
    total: items.value.length,
    categories: categories.length,
    answered: items.value.filter(i => i.answer).length
}));

// Methods
const addItem = () => {
    const newItem = {
        id: `faq-new-${Date.now()}`,
        question: '',
        answer: '',
        category: activeCategory.value !== 'all' ? activeCategory.value : 'Tiket',
        expanded: true,
        isNew: true
    };
    items.value = [newItem, ...items.value];
    if (activeCategory.value !== 'all' && activeCategory.value !== newItem.category) {
        activeCategory.value = 'all';
    }
};

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (itemToDelete.value) {
        items.value = items.value.filter(i => i.id !== itemToDelete.value.id);
        itemToDelete.value = null;
        showDeleteModal.value = false;
    }
};

const submitForm = async () => {
    const emptyQuestion = items.value.some(item => !item.question.trim());
    if (emptyQuestion) {
        alert('Semua pertanyaan harus diisi!');
        return;
    }

    isSubmitting.value = true;
    try {
        const response = await fetch('/admin/site-info/faq', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                questions: items.value.map(i => i.question),
                answers: items.value.map(i => i.answer),
                categories: items.value.map(i => i.category)
            })
        });
        if (response.ok) {
            items.value = items.value.map(item => ({ ...item, isNew: false }));
            showSuccess.value = true;
            setTimeout(() => showSuccess.value = false, 5000);
        }
    } catch (e) {}
    isSubmitting.value = false;
};

const getCategoryConfig = (name) => categories.find(c => c.name === name) || categories[4];
const getCategoryCount = (name) => name === 'all' ? items.value.length : items.value.filter(i => i.category === name).length;
</script>

<template>
    <div class="faq-page">
        <!-- Loading State -->
        <div v-if="loading" class="flex items-center justify-center py-16">
            <div class="flex flex-col items-center gap-3">
                <Loader2 class="w-8 h-8 text-violet-500 animate-spin" />
                <p class="text-xs text-gray-500">Memuat data FAQ...</p>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="rounded-2xl bg-white shadow-lg border border-red-100 p-6 text-center">
            <div class="flex flex-col items-center">
                <X class="w-10 h-10 text-red-500 mb-3" />
                <p class="text-xs font-semibold text-gray-900 mb-1">Gagal Memuat Data</p>
                <p class="text-[10px] text-gray-500 mb-3">{{ error }}</p>
                <button @click="fetchData" class="px-3 py-1.5 bg-violet-500 text-white rounded-lg text-[10px] font-semibold hover:bg-violet-600 transition-colors">
                    Coba Lagi
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <template v-else>
            <!-- Header -->
            <FAQHeader :count="items.length" :categories-count="categories.length" @add="addItem" />

            <!-- Stats Cards -->
            <div class="grid grid-cols-3 gap-3">
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-3 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 shadow-lg shadow-violet-500/30">
                            <HelpCircle class="w-4 h-4 text-white" />
                        </div>
                        <div><p class="text-lg font-black text-gray-900">{{ stats.total }}</p><p class="text-[10px] text-gray-500 font-medium">Total FAQ</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-3 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-500/30">
                            <Tag class="w-4 h-4 text-white" />
                        </div>
                        <div><p class="text-lg font-black text-gray-900">{{ stats.categories }}</p><p class="text-[10px] text-gray-500 font-medium">Kategori</p></div>
                    </div>
                </div>
                <div class="stat-card group relative overflow-hidden rounded-xl bg-white p-3 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300">
                    <div class="relative flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shadow-blue-500/30">
                            <MessageSquare class="w-4 h-4 text-white" />
                        </div>
                        <div><p class="text-lg font-black text-gray-900">{{ stats.answered }}</p><p class="text-[10px] text-gray-500 font-medium">Terjawab</p></div>
                    </div>
                </div>
            </div>

            <!-- Success Alert -->
            <Transition enter-active-class="transition duration-300" enter-from-class="opacity-0 -translate-y-4" leave-active-class="transition duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
                <div v-if="showSuccess" class="flex items-center gap-3 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/60 px-4 py-3 shadow-lg">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 to-teal-500 shadow-lg">
                        <CheckCircle class="h-4 w-4 text-white" />
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-emerald-800 text-xs">Berhasil!</p>
                        <p class="text-emerald-600 text-[10px]">FAQ berhasil diperbarui!</p>
                    </div>
                    <button @click="showSuccess = false" class="p-1.5 rounded-lg hover:bg-emerald-100"><X class="w-4 h-4 text-emerald-600" /></button>
                </div>
            </Transition>

            <!-- Filters -->
            <FAQFilters 
                v-model:search="searchQuery" 
                v-model:category="activeCategory"
                :categories="categories"
                :get-count="getCategoryCount"
            />

            <!-- FAQ Items -->
            <div class="space-y-3" id="faq-items-container">
                <TransitionGroup tag="div" class="space-y-3"
                    enter-active-class="transition-all duration-500" enter-from-class="opacity-0 -translate-y-8 scale-95"
                    leave-active-class="transition-all duration-300" leave-to-class="opacity-0 translate-y-4"
                >
                    <div v-for="item in filteredItems" :key="item.id" class="faq-item">
                        <FAQItem 
                            :item="item"
                            :categories="categories"
                            :item-number="items.indexOf(item) + 1"
                            :get-category-config="getCategoryConfig"
                            @delete="confirmDelete"
                        />
                    </div>
                </TransitionGroup>

                <FAQEmpty v-if="filteredItems.length === 0" :search="searchQuery" :category="activeCategory" @add="addItem" />
            </div>
        </template>

        <!-- Delete Confirmation Modal -->
        <ConfirmModal
            :show="showDeleteModal"
            title="Hapus FAQ?"
            message="FAQ ini akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan."
            confirm-text="Ya, Hapus"
            type="danger"
            @confirm="executeDelete"
            @close="showDeleteModal = false"
        />

        <!-- Fixed Save Button - TELEPORT TO BODY -->
        <Teleport to="body">
            <button 
                v-if="items.length > 0"
                type="button"
                @click="submitForm"
                :disabled="isSubmitting || loading"
                class="save-button-fixed"
            >
                <Loader2 v-if="isSubmitting" class="w-4 h-4 animate-spin" />
                <Save v-else class="w-4 h-4" />
                <span>{{ isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
            </button>
        </Teleport>
    </div>
</template>

<style scoped>
.faq-page {
    min-height: 100vh;
    position: relative;
    padding-bottom: 96px;
    overflow-x: hidden;
}

.faq-page > .space-y-4 {
    padding-bottom: 96px;
}

.save-button-fixed {
    position: fixed !important;
    bottom: 24px !important;
    right: 24px !important;
    z-index: 9999 !important;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    border-radius: 12px;
    background: linear-gradient(to right, #8b5cf6, #a855f7, #8b5cf6);
    color: white;
    font-weight: 700;
    font-size: 12px;
    box-shadow: 0 25px 50px -12px rgba(139, 92, 246, 0.4);
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.save-button-fixed:hover:not(:disabled) {
    transform: translateY(-2px) scale(1.05);
    box-shadow: 0 25px 50px -12px rgba(139, 92, 246, 0.6);
}

.save-button-fixed:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
</style>
