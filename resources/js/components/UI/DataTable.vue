<script setup>
/**
 * DataTable - semantic table for admin, collapsing to card list on mobile.
 *
 * columns: [{ key, label, class?, headerClass?, sortable? }]
 * Rows are passed via the default slot so pages keep custom cell rendering;
 * mobile card layout uses the `mobile` slot per row if provided, else falls
 * back to label/value pairs from columns + row object.
 */
import { computed } from 'vue';

const props = defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, default: () => [] },
    rowKey: { type: String, default: 'id' },
    loading: { type: Boolean, default: false },
    selectable: { type: Boolean, default: false },
    selectedIds: { type: Array, default: () => [] },
    sortKey: { type: String, default: '' },
    sortDir: { type: String, default: 'asc' },
    empty: { type: Boolean, default: false },
});

const emit = defineEmits(['sort', 'select', 'select-all']);

const allSelected = computed(
    () => props.rows.length > 0 && props.rows.every((r) => props.selectedIds.includes(r[props.rowKey]))
);

const someSelected = computed(() => props.selectedIds.length > 0 && !allSelected.value);

function toggleAll() {
    emit('select-all', !allSelected.value);
}

function toggleRow(row) {
    emit('select', row[props.rowKey]);
}
</script>

<template>
    <div class="w-full">
        <!-- Desktop table -->
        <div class="hidden md:block w-full overflow-x-auto rounded-2xl border border-gray-200 dark:border-[#1d4335] bg-white dark:bg-[#10281f] shadow-xs">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-[#1d4335] bg-gray-50/80 dark:bg-[#0e2620]">
                        <th v-if="selectable" scope="col" class="w-10 px-3 py-3">
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                :indeterminate.prop="someSelected"
                                class="w-4 h-4 rounded border-gray-300 dark:border-[#1d4335] text-primary-600 focus:ring-2 focus:ring-primary-500/25 accent-primary-600 cursor-pointer"
                                aria-label="Pilih semua baris"
                                @change="toggleAll"
                            />
                        </th>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            scope="col"
                            :class="['px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide whitespace-nowrap', col.headerClass]"
                        >
                            <button
                                v-if="col.sortable"
                                type="button"
                                class="inline-flex items-center gap-1 hover:text-gray-900 dark:hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded"
                                :aria-label="`Urutkan berdasarkan ${col.label}`"
                                @click="emit('sort', col.key)"
                            >
                                {{ col.label }}
                                <svg v-if="sortKey === col.key" class="w-3 h-3" :class="sortDir === 'asc' ? '' : 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12l7-7 7 7"/></svg>
                                <svg v-else class="w-3 h-3 opacity-30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M8 9h8"/><path d="M8 13h8"/><path d="M8 17h5"/></svg>
                            </button>
                            <template v-else>{{ col.label }}</template>
                        </th>
                        <th v-if="$slots.actions" scope="col" class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">
                            Aksi
                        </th>
                    </tr>
                </thead>
                <tbody v-if="loading">
                    <tr v-for="i in 5" :key="i" class="border-b border-gray-100 dark:border-[#16342a] last:border-0">
                        <td v-if="selectable" class="px-3 py-3.5"><div class="h-4 w-4 rounded bg-gray-100 dark:bg-[#16342a] animate-pulse"></div></td>
                        <td v-for="col in columns" :key="col.key" class="px-4 py-3.5">
                            <div class="h-4 rounded bg-gray-100 dark:bg-[#16342a] animate-pulse" :style="{ width: 40 + (i * 10) % 40 + '%' }"></div>
                        </td>
                        <td v-if="$slots.actions" class="px-4 py-3.5"><div class="h-4 w-12 ml-auto rounded bg-gray-100 dark:bg-[#16342a] animate-pulse"></div></td>
                    </tr>
                </tbody>
                <tbody v-else-if="rows.length">
                    <tr
                        v-for="row in rows"
                        :key="row[rowKey]"
                        class="border-b border-gray-100 dark:border-[#16342a] last:border-0 transition-colors duration-100 hover:bg-gray-50/70 dark:hover:bg-[#0e2620]"
                    >
                        <td v-if="selectable" class="px-3 py-3">
                            <input
                                type="checkbox"
                                :checked="selectedIds.includes(row[rowKey])"
                                class="w-4 h-4 rounded border-gray-300 dark:border-[#1d4335] text-primary-600 focus:ring-2 focus:ring-primary-500/25 accent-primary-600 cursor-pointer"
                                :aria-label="`Pilih baris`"
                                @change="toggleRow(row)"
                            />
                        </td>
                        <td v-for="col in columns" :key="col.key" :class="['px-4 py-3 text-gray-800 dark:text-gray-200 align-middle', col.class]">
                            <slot :name="`cell-${col.key}`" :row="row">{{ row[col.key] }}</slot>
                        </td>
                        <td v-if="$slots.actions" class="px-4 py-3 text-right whitespace-nowrap">
                            <slot name="actions" :row="row" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Mobile card list -->
        <div v-if="!loading && rows.length" class="md:hidden space-y-2.5">
            <div
                v-for="row in rows"
                :key="row[rowKey]"
                class="rounded-2xl border border-gray-200 dark:border-[#1d4335] bg-white dark:bg-[#10281f] p-3.5 shadow-xs"
            >
                <slot name="mobile" :row="row">
                    <div v-for="col in columns" :key="col.key" class="flex items-start justify-between gap-3 py-1">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400 flex-shrink-0">{{ col.label }}</span>
                        <span class="text-sm text-gray-900 dark:text-gray-100 text-right min-w-0 break-words">
                            <slot :name="`cell-${col.key}`" :row="row">{{ row[col.key] }}</slot>
                        </span>
                    </div>
                    <div v-if="$slots.actions" class="flex items-center justify-end gap-1 pt-2 mt-1 border-t border-gray-100 dark:border-[#16342a]">
                        <slot name="actions" :row="row" />
                    </div>
                </slot>
            </div>
        </div>
        <div v-if="loading" class="md:hidden space-y-2.5" aria-hidden="true">
            <div v-for="i in 4" :key="i" class="rounded-2xl border border-gray-200 dark:border-[#1d4335] bg-white dark:bg-[#10281f] p-3.5">
                <div class="h-4 rounded bg-gray-100 dark:bg-[#16342a] animate-pulse mb-2" :style="{ width: 50 + (i * 10) % 30 + '%' }"></div>
                <div class="h-4 rounded bg-gray-100 dark:bg-[#16342a] animate-pulse w-2/3"></div>
            </div>
        </div>
    </div>
</template>
