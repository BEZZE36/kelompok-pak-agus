<script setup>
/**
 * Drawer - slide-in panel (right by default) with focus trap and Escape.
 */
import { ref, watch, nextTick, onBeforeUnmount } from 'vue';
import { X } from '@/components/Icons';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: '' },
    side: { type: String, default: 'right' }, // right | left
    width: { type: String, default: 'w-full max-w-md' },
    closable: { type: Boolean, default: true },
});

const emit = defineEmits(['close']);

const panelRef = ref(null);
let previouslyFocused = null;

const sideClasses = {
    right: 'right-0 inset-y-0 border-l',
    left: 'left-0 inset-y-0 border-r',
};

function onKeydown(e) {
    if (e.key === 'Escape' && props.closable) {
        e.stopPropagation();
        emit('close');
        return;
    }
    if (e.key === 'Tab' && panelRef.value) {
        const focusables = panelRef.value.querySelectorAll(
            'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
        );
        if (!focusables.length) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }
}

watch(
    () => props.show,
    async (visible) => {
        if (visible) {
            previouslyFocused = document.activeElement;
            document.body.style.overflow = 'hidden';
            document.addEventListener('keydown', onKeydown, true);
            await nextTick();
            panelRef.value?.querySelector('button, a[href], input, select, textarea')?.focus();
        } else {
            document.body.style.overflow = '';
            document.removeEventListener('keydown', onKeydown, true);
            if (previouslyFocused && previouslyFocused.focus) previouslyFocused.focus();
        }
    }
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    document.removeEventListener('keydown', onKeydown, true);
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-200 ease-[cubic-bezier(0.2,0,0,1)]"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150 ease-[cubic-bezier(0.2,0,0,1)]"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-[70] bg-[#071b17]/50 backdrop-blur-[2px]"
                @mousedown.self="closable && emit('close')"
            >
                <Transition
                    appear
                    enter-active-class="transition-transform duration-200 ease-[cubic-bezier(0.2,0,0,1)]"
                    :enter-from-class="side === 'right' ? 'translate-x-full' : '-translate-x-full'"
                    leave-active-class="transition-transform duration-150 ease-[cubic-bezier(0.2,0,0,1)]"
                    :leave-to-class="side === 'right' ? 'translate-x-full' : '-translate-x-full'"
                >
                    <div
                        ref="panelRef"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="title || 'Panel'"
                        :class="['absolute bg-white dark:bg-[#10281f] border-gray-200 dark:border-[#1d4335] shadow-lg flex flex-col', sideClasses[side], width]"
                    >
                        <div v-if="title || closable" class="flex items-start justify-between gap-4 px-5 py-4 border-b border-gray-200 dark:border-[#1d4335]">
                            <h2 v-if="title" class="text-base font-bold text-gray-900 dark:text-gray-50 truncate">{{ title }}</h2>
                            <button
                                v-if="closable"
                                type="button"
                                class="flex-shrink-0 w-9 h-9 flex items-center justify-center rounded-[10px] text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-[#16342a] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                aria-label="Tutup panel"
                                @click="emit('close')"
                            >
                                <X class="w-5 h-5" aria-hidden="true" />
                            </button>
                        </div>
                        <div class="flex-1 overflow-y-auto px-5 py-4">
                            <slot />
                        </div>
                        <div v-if="$slots.footer" class="px-5 py-4 border-t border-gray-200 dark:border-[#1d4335] bg-gray-50/60 dark:bg-[#0e2620]/60">
                            <slot name="footer" />
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
