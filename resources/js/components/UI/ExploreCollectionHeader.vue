<script setup>
import { BookOpen, Compass, Leaf, Megaphone, PawPrint } from '@/components/Icons';

defineProps({
    count: { type: [Number, String], default: 0 },
    countLabel: { type: String, required: true },
    titleBefore: { type: String, default: '' },
    titleAccent: { type: String, required: true },
    titleAfter: { type: String, default: '' },
    description: { type: String, required: true },
    icon: { type: String, default: 'Compass' },
});

const icons = { BookOpen, Compass, Leaf, Megaphone, PawPrint };
</script>

<template>
    <header class="explore-collection-header mb-10 text-center">
        <div class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/60 bg-gradient-to-r from-emerald-50 to-teal-50 px-3 py-1.5 text-emerald-700 shadow-sm">
            <span class="relative flex h-1.5 w-1.5">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-60 motion-reduce:animate-none"></span>
                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
            </span>
            <component :is="icons[icon] || Compass" class="h-3.5 w-3.5" />
            <span class="text-[11px] font-semibold tracking-wide">{{ count }} {{ countLabel }}</span>
        </div>
        <h2 class="mt-3 text-2xl font-black text-gray-900 sm:text-3xl md:text-4xl">
            {{ titleBefore }}
            <span class="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 bg-clip-text text-transparent">{{ titleAccent }}</span>
            {{ titleAfter }}
        </h2>
        <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-gray-500">{{ description }}</p>
    </header>
</template>
