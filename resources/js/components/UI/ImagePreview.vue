<script setup>
/**
 * ImagePreview - thumbnail with click-to-open lightbox preview.
 * Uses native <dialog>-free simple overlay; Escape closes.
 */
import { ref, watch, onBeforeUnmount } from 'vue';

const props = defineProps({
    src: { type: String, required: true },
    alt: { type: String, default: '' },
    caption: { type: String, default: '' },
    aspect: { type: String, default: 'aspect-square' },
    size: { type: String, default: 'h-16 w-16' },
});

const open = ref(false);
const FALLBACK = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 1 1%22%3E%3Crect width=%221%22 height=%221%22 fill=%22%23dcefe3%22/%3E%3C/svg%3E';

function onKeydown(e) {
    if (e.key === 'Escape') open.value = false;
}

watch(open, (v) => {
    if (v) document.addEventListener('keydown', onKeydown);
    else document.removeEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));
</script>

<template>
    <button
        type="button"
        class="group relative rounded-xl overflow-hidden border border-gray-200 dark:border-[#1d4335] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 flex-shrink-0"
        :class="size"
        :aria-label="`Perbesar gambar: ${alt || 'gambar'}`"
        @click="open = true"
    >
        <img
            :src="src"
            :alt="alt"
            loading="lazy"
            decoding="async"
            class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none"
            @error="$event.target.src = FALLBACK"
        />
        <span class="absolute inset-0 bg-[#071b17]/0 group-hover:bg-[#071b17]/20 transition-colors pointer-events-none" aria-hidden="true"></span>
    </button>

    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-150"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-[85] bg-[#071b17]/90 backdrop-blur-sm flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                :aria-label="alt || 'Pratinjau gambar'"
                @click="open = false"
            >
                <figure class="max-w-3xl w-full" @click.stop>
                    <img :src="src" :alt="alt" class="w-full max-h-[75vh] object-contain rounded-2xl" />
                    <figcaption v-if="caption" class="mt-3 text-center text-sm text-white/80">{{ caption }}</figcaption>
                    <button
                        type="button"
                        class="mt-4 mx-auto flex h-11 px-6 items-center justify-center rounded-[11px] bg-white/10 border border-white/25 text-white text-sm font-semibold hover:bg-white/20 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        @click="open = false"
                    >
                        Tutup
                    </button>
                </figure>
            </div>
        </Transition>
    </Teleport>
</template>
