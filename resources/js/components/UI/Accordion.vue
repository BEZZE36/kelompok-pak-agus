<script setup>
/**
 * Accordion - collapsible sections. Single-open (accordion) behavior.
 * items: [{ key, title, content? }]
 */
import { ref, computed } from 'vue';
import { ChevronDown } from '@/components/Icons';

const props = defineProps({
    items: { type: Array, required: true }, // [{ key, title }]
    modelValue: { type: [String, Number], default: null },
});

const emit = defineEmits(['update:modelValue']);

const innerOpen = ref(null);
const openKey = computed(() => (props.modelValue !== null ? props.modelValue : innerOpen.value));

function toggle(key) {
    const next = openKey.value === key ? null : key;
    innerOpen.value = next;
    emit('update:modelValue', next);
}
</script>

<template>
    <div class="divide-y divide-gray-200 dark:divide-[#1d4335] rounded-2xl border border-gray-200 dark:border-[#1d4335] bg-white dark:bg-[#10281f] shadow-xs">
        <div v-for="item in items" :key="item.key">
            <button
                type="button"
                class="w-full flex items-center justify-between gap-3 px-5 py-4 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 transition-colors hover:bg-gray-50/70 dark:hover:bg-[#0e2620] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-inset rounded-2xl"
                :aria-expanded="openKey === item.key"
                :aria-controls="`acc-${item.key}`"
                @click="toggle(item.key)"
            >
                <span class="min-w-0 truncate">{{ item.title }}</span>
                <ChevronDown
                    :class="['w-4.5 h-4.5 flex-shrink-0 text-gray-400 transition-transform duration-200 ease-[cubic-bezier(0.2,0,0,1)]', openKey === item.key ? 'rotate-180' : '']"
                    aria-hidden="true"
                />
            </button>
            <div v-show="openKey === item.key" :id="`acc-${item.key}`" role="region" class="px-5 pb-4 text-sm text-gray-600 dark:text-gray-300">
                <slot :name="`content-${item.key}`" :item="item">{{ item.content }}</slot>
            </div>
        </div>
    </div>
</template>
