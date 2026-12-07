<script setup>
/**
 * Tabs - shared tab navigation (keyboard accessible: arrow keys move focus).
 * tabs: [{ key, label, badge? }]
 */
import { ref, computed, nextTick } from 'vue';

const props = defineProps({
    tabs: { type: Array, required: true },
    modelValue: { type: [String, Number], default: null },
});

const emit = defineEmits(['update:modelValue']);

const active = computed(() => (props.modelValue !== null ? props.modelValue : props.tabs[0]?.key));
const tablistRef = ref(null);

function select(key) {
    emit('update:modelValue', key);
}

function onKeydown(e) {
    const keys = props.tabs.map((t) => t.key);
    const idx = keys.indexOf(active.value);
    let next = null;
    if (e.key === 'ArrowRight' || e.key === 'ArrowDown') next = keys[(idx + 1) % keys.length];
    else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') next = keys[(idx - 1 + keys.length) % keys.length];
    else if (e.key === 'Home') next = keys[0];
    else if (e.key === 'End') next = keys[keys.length - 1];
    if (next !== null) {
        e.preventDefault();
        select(next);
        nextTick(() => {
            tablistRef.value?.querySelector(`[role="tab"][data-key="${String(next)}"]`)?.focus();
        });
    }
}
</script>

<template>
    <div class="w-full">
        <div ref="tablistRef" role="tablist" class="flex items-center gap-1 overflow-x-auto border-b border-gray-200 dark:border-[#1d4335] -mb-px" @keydown="onKeydown">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                role="tab"
                :data-key="tab.key"
                type="button"
                :aria-selected="active === tab.key"
                :tabindex="active === tab.key ? 0 : -1"
                :class="[
                    'relative flex items-center gap-2 px-3.5 py-2.5 text-sm font-semibold whitespace-nowrap transition-colors rounded-t-[10px] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 -mb-px border-b-2',
                    active === tab.key
                        ? 'text-primary-700 dark:text-primary-400 border-primary-600'
                        : 'text-gray-500 dark:text-gray-400 border-transparent hover:text-gray-800 dark:hover:text-gray-200',
                ]"
                @click="select(tab.key)"
            >
                {{ tab.label }}
                <span v-if="tab.badge !== undefined" class="min-w-5 h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold tabular-nums bg-gray-100 dark:bg-[#16342a] text-gray-600 dark:text-gray-300">
                    {{ tab.badge }}
                </span>
            </button>
        </div>
        <div role="tabpanel" class="pt-4">
            <slot />
        </div>
    </div>
</template>
