<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    src: {
        type: String,
        default: '',
    },
    alt: {
        type: String,
        default: 'Image',
    },
    width: {
        type: [Number, String],
        default: null,
    },
    height: {
        type: [Number, String],
        default: null,
    },
    aspectRatio: {
        type: String,
        default: null,
    },
    lazy: {
        type: Boolean,
        default: true,
    },
    priority: {
        type: Boolean,
        default: false,
    },
    fallback: {
        type: String,
        default: '/images/placeholder-no-image.svg',
    },
    imgClass: {
        type: [String, Array, Object],
        default: 'w-full h-full object-cover',
    },
    sizes: {
        type: String,
        default: '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw',
    },
});

const isLoaded = ref(false);
const hasError = ref(false);

const imageSource = computed(() => {
    if (hasError.value || !props.src) {
        return props.fallback;
    }
    return props.src;
});

const loadingMode = computed(() => {
    if (props.priority) return 'eager';
    return props.lazy ? 'lazy' : 'eager';
});

const decodingMode = computed(() => {
    return props.priority ? 'sync' : 'async';
});

const fetchPriority = computed(() => {
    return props.priority ? 'high' : 'auto';
});

const computedStyle = computed(() => {
    if (props.aspectRatio) {
        return { aspectRatio: props.aspectRatio };
    }
    return {};
});

const onImageLoad = () => {
    isLoaded.value = true;
};

const onImageError = () => {
    hasError.value = true;
    isLoaded.value = true;
};
</script>

<template>
    <div
        class="relative overflow-hidden bg-gray-100 dark:bg-gray-800"
        :style="computedStyle"
    >
        <img
            :src="imageSource"
            :alt="alt"
            :width="width"
            :height="height"
            :loading="loadingMode"
            :decoding="decodingMode"
            :fetchpriority="fetchPriority"
            :class="[
                imgClass,
                'transition-opacity duration-300',
                isLoaded ? 'opacity-100' : 'opacity-0'
            ]"
            @load="onImageLoad"
            @error="onImageError"
        />
        <!-- Loading placeholder skeleton if not yet loaded and not priority -->
        <div
            v-if="!isLoaded && !priority"
            class="absolute inset-0 bg-gray-200/60 dark:bg-gray-700/60 animate-pulse pointer-events-none"
        ></div>
    </div>
</template>
