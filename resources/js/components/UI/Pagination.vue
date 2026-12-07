<script setup>
/**
 * Pagination - shared pager for tables and listings.
 * total = total items, perPage = page size, modelValue = current page (1-based)
 */
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from '@/components/Icons';

const props = defineProps({
    modelValue: { type: Number, default: 1 },
    total: { type: Number, default: 0 },
    perPage: { type: Number, default: 10 },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const pageCount = computed(() => Math.max(1, Math.ceil(props.total / props.perPage)));
const current = computed(() => Math.min(Math.max(1, props.modelValue), pageCount.value));
const from = computed(() => (props.total === 0 ? 0 : (current.value - 1) * props.perPage + 1));
const to = computed(() => Math.min(props.total, current.value * props.perPage));

const pages = computed(() => {
    const count = pageCount.value;
    const cur = current.value;
    if (count <= 7) return Array.from({ length: count }, (_, i) => i + 1);
    const items = [1];
    const start = Math.max(2, cur - 1);
    const end = Math.min(count - 1, cur + 1);
    if (start > 2) items.push('…');
    for (let i = start; i <= end; i++) items.push(i);
    if (end < count - 1) items.push('…');
    items.push(count);
    return items;
});

function go(page) {
    if (page === '…' || page === current.value || page < 1 || page > pageCount.value || props.disabled) return;
    emit('update:modelValue', page);
}
</script>

<template>
    <nav v-if="total > 0" class="flex flex-col sm:flex-row items-center justify-between gap-3 w-full" aria-label="Navigasi halaman">
        <p class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">
            Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ from }}</span>–<span class="font-semibold text-gray-700 dark:text-gray-200">{{ to }}</span>
            dari <span class="font-semibold text-gray-700 dark:text-gray-200">{{ total }}</span> data
        </p>
        <div class="flex items-center gap-1">
            <button
                type="button"
                class="w-9 h-9 max-md:w-11 max-md:h-11 flex items-center justify-center rounded-[10px] border border-gray-200 dark:border-[#1d4335] text-gray-600 dark:text-gray-300 transition-colors hover:bg-gray-50 dark:hover:bg-[#16342a] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-40 disabled:cursor-not-allowed"
                :disabled="current <= 1 || disabled"
                aria-label="Halaman sebelumnya"
                @click="go(current - 1)"
            >
                <ChevronLeft class="w-4 h-4" aria-hidden="true" />
            </button>
            <template v-for="(page, idx) in pages" :key="`${page}-${idx}`">
                <span v-if="page === '…'" class="w-9 h-9 flex items-center justify-center text-gray-400 text-sm select-none" aria-hidden="true">…</span>
                <button
                    v-else
                    type="button"
                    :class="[
                        'w-9 h-9 max-md:w-11 max-md:h-11 flex items-center justify-center rounded-[10px] text-sm font-semibold tabular-nums transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                        page === current
                            ? 'bg-primary-600 text-white'
                            : 'border border-gray-200 dark:border-[#1d4335] text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-[#16342a]',
                    ]"
                    :aria-current="page === current ? 'page' : undefined"
                    :aria-label="`Halaman ${page}`"
                    :disabled="disabled"
                    @click="go(page)"
                >
                    {{ page }}
                </button>
            </template>
            <button
                type="button"
                class="w-9 h-9 max-md:w-11 max-md:h-11 flex items-center justify-center rounded-[10px] border border-gray-200 dark:border-[#1d4335] text-gray-600 dark:text-gray-300 transition-colors hover:bg-gray-50 dark:hover:bg-[#16342a] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-40 disabled:cursor-not-allowed"
                :disabled="current >= pageCount || disabled"
                aria-label="Halaman berikutnya"
                @click="go(current + 1)"
            >
                <ChevronRight class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>
    </nav>
</template>
