<script setup>
/**
 * AppImage.vue - Reusable Image Component with Fallback
 * 
 * Usage:
 *   <AppImage src="/path/to/image.jpg" alt="Description" />
 *   <AppImage :src="user.avatar" fallback="/custom-fallback.png" alt="Avatar" />
 * 
 * Features:
 *   - Automatic fallback to /assets/no-image.svg when image is empty or fails to load
 *   - Loading state with optional skeleton
 *   - Supports all standard img attributes via v-bind="$attrs"
 */
import { ref, computed, onMounted, watch } from 'vue';

const props = defineProps({
    src: {
        type: String,
        default: ''
    },
    alt: {
        type: String,
        default: ''
    },
    fallback: {
        type: String,
        default: '/assets/no-image.svg'
    },
    showLoading: {
        type: Boolean,
        default: false
    }
});

const isLoading = ref(true);
const hasError = ref(false);

// Computed source - use fallback if src is empty/null
const imageSrc = computed(() => {
    if (!props.src || props.src.trim() === '') {
        return props.fallback;
    }
    if (hasError.value) {
        return props.fallback;
    }
    return props.src;
});

// Handle image load
const handleLoad = () => {
    isLoading.value = false;
    hasError.value = false;
};

// Handle image error
const handleError = () => {
    isLoading.value = false;
    hasError.value = true;
};

// Reset state when src changes
watch(() => props.src, () => {
    isLoading.value = true;
    hasError.value = false;
});
</script>

<template>
    <div v-if="showLoading && isLoading" class="animate-pulse bg-gray-200 rounded" v-bind="$attrs"></div>
    <img 
        v-show="!showLoading || !isLoading"
        :src="imageSrc"
        :alt="alt"
        @load="handleLoad"
        @error="handleError"
        v-bind="$attrs"
    />
</template>
