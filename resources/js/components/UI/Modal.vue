<script setup>
/**
 * Modal - accessible dialog with focus trap, Escape to close, and
 * scroll lock. Renders in a portal-like fixed overlay at body level.
 */
import { ref, watch, nextTick, onBeforeUnmount } from 'vue';
import { X } from '@/components/Icons';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    size: { type: String, default: 'md' }, // sm | md | lg | xl
    closable: { type: Boolean, default: true },
});

const emit = defineEmits(['close']);

const panelRef = ref(null);
let previouslyFocused = null;

const sizeClasses = {
    sm: 'max-w-sm',
    md: 'max-w-lg',
    lg: 'max-w-2xl',
    xl: 'max-w-4xl',
};

function onKeydown(e) {
    if (e.key === 'Escape' && props.closable) {
        e.stopPropagation();
        emit('close');
        return;
    }
    if (e.key === 'Tab' && panelRef.value) {
        // Focus trap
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
            const target = panelRef.value?.querySelector('[data-autofocus]') || panelRef.value?.querySelector('button, a[href], input, select, textarea');
            target?.focus();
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
                class="fixed inset-0 z-[80] bg-[#071b17]/60 backdrop-blur-[2px] flex items-end sm:items-center justify-center p-0 sm:p-4"
                @mousedown.self="closable && emit('close')"
            >
                <div
                    ref="panelRef"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="title || undefined"
                    :aria-describedby="description ? 'modal-desc' : undefined"
                    :class="[
                        'relative w-full bg-white dark:bg-[#10281f] rounded-t-2xl sm:rounded-[18px] shadow-lg',
                        'max-h-[92vh] sm:max-h-[85vh] flex flex-col',
                        'motion-safe:animate-[fadeInUp_200ms_cubic-bezier(0.2,0,0,1)]',
                        sizeClasses[size] || sizeClasses.md,
                    ]"
                >
                    <!-- Header -->
                    <div v-if="title || closable" class="flex items-start justify-between gap-4 px-5 py-4 border-b border-gray-200 dark:border-[#1d4335]">
                        <div class="min-w-0">
                            <h2 v-if="title" class="text-base font-bold text-gray-900 dark:text-gray-50 truncate">{{ title }}</h2>
                            <p v-if="description" id="modal-desc" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ description }}</p>
                        </div>
                        <button
                            v-if="closable"
                            type="button"
                            class="flex-shrink-0 w-9 h-9 flex items-center justify-center rounded-[10px] text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-[#16342a] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            aria-label="Tutup dialog"
                            @click="emit('close')"
                        >
                            <X class="w-5 h-5" aria-hidden="true" />
                        </button>
                    </div>
                    <!-- Body -->
                    <div class="flex-1 overflow-y-auto px-5 py-4">
                        <slot />
                    </div>
                    <!-- Footer -->
                    <div v-if="$slots.footer" class="px-5 py-4 border-t border-gray-200 dark:border-[#1d4335] bg-gray-50/60 dark:bg-[#0e2620]/60 rounded-b-[18px]">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
