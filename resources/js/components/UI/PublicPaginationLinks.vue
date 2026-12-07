<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { ChevronLeft, ChevronRight } from '@/components/Icons';

const props = defineProps({
    paginator: { type: Object, required: true },
    basePath: { type: String, required: true },
});

const route = useRoute();
const pages = computed(() => {
    const last = Number(props.paginator.last_page || 1);
    const current = Number(props.paginator.current_page || 1);
    if (last <= 7) return Array.from({ length: last }, (_, index) => index + 1);
    const visible = [1];
    const start = Math.max(2, current - 1);
    const end = Math.min(last - 1, current + 1);
    if (start > 2) visible.push('…');
    for (let page = start; page <= end; page += 1) visible.push(page);
    if (end < last - 1) visible.push('…');
    visible.push(last);
    return visible;
});

const pageTo = (page) => ({
    path: props.basePath,
    query: { ...route.query, page },
});
</script>

<template>
    <nav
        v-if="Number(paginator.last_page || 1) > 1"
        class="mt-10 flex flex-wrap items-center justify-center gap-1.5"
        aria-label="Navigasi halaman"
    >
        <RouterLink
            v-if="paginator.current_page > 1"
            :to="pageTo(paginator.current_page - 1)"
            class="grid h-10 w-10 place-items-center rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-200 hover:border-primary-300 dark:hover:border-emerald-500/50"
            aria-label="Halaman sebelumnya"
        >
            <ChevronLeft class="h-4 w-4" />
        </RouterLink>

        <template v-for="(page, index) in pages" :key="`${page}-${index}`">
            <span v-if="page === '…'" class="grid h-10 w-8 place-items-center text-gray-400">…</span>
            <RouterLink
                v-else
                :to="pageTo(page)"
                :class="[
                    'grid h-10 min-w-10 place-items-center rounded-xl px-3 text-sm font-bold transition-colors',
                    Number(page) === Number(paginator.current_page)
                        ? 'bg-primary-600 dark:bg-emerald-500 text-white dark:text-slate-950'
                        : 'border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-200 hover:border-primary-300 dark:hover:border-emerald-500/50',
                ]"
                :aria-current="Number(page) === Number(paginator.current_page) ? 'page' : undefined"
            >
                {{ page }}
            </RouterLink>
        </template>

        <RouterLink
            v-if="paginator.current_page < paginator.last_page"
            :to="pageTo(paginator.current_page + 1)"
            class="grid h-10 w-10 place-items-center rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-200 hover:border-primary-300 dark:hover:border-emerald-500/50"
            aria-label="Halaman berikutnya"
        >
            <ChevronRight class="h-4 w-4" />
        </RouterLink>
    </nav>
</template>
