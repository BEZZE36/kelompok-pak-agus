<script setup>
/**
 * PageTransition Component
 * CSS-driven enter animation for page content (GSAP-free, reduced-motion aware).
 *
 * Usage:
 * <PageTransition>
 *   <YourPageContent />
 * </PageTransition>
 *
 * Props (kept for API compatibility with existing callers):
 * - type: accepted but all types render the same short fade
 * - duration: number (default: 0.18, in seconds)
 * - delay / stagger / staggerSelector / staggerDelay: accepted, no-op
 */
import { ref, onMounted } from 'vue';

const props = defineProps({
    type: {
        type: String,
        default: 'fade',
        validator: (v) => ['fade', 'slide', 'scale', 'slideUp', 'slideDown', 'slideLeft', 'slideRight'].includes(v)
    },
    duration: {
        type: Number,
        default: 0.18
    },
    delay: {
        type: Number,
        default: 0
    },
    stagger: {
        type: Boolean,
        default: false
    },
    staggerSelector: {
        type: String,
        default: '.animate-item'
    },
    staggerDelay: {
        type: Number,
        default: 0.05
    }
});

const containerRef = ref(null);
const played = ref(false);

onMounted(() => {
    requestAnimationFrame(() => {
        played.value = true;
    });
});
</script>

<template>
    <div
        ref="containerRef"
        class="page-transition"
        :class="{ 'page-transition--in': played }"
        :style="played ? { animationDuration: `${duration}s`, animationDelay: `${delay}s` } : {}"
    >
        <slot />
    </div>
</template>

<style scoped>
.page-transition {
    opacity: 0;
}

.page-transition--in {
    animation-name: pageFadeIn;
    animation-timing-function: ease-out;
    animation-fill-mode: forwards;
}

@keyframes pageFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
    .page-transition {
        opacity: 1;
    }
    .page-transition--in {
        animation: none;
    }
}
</style>
