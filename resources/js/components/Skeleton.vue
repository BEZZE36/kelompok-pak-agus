<script setup>
/**
 * Skeleton Loader component
 * Flexible block that displays animated loading skeleton.
 */
import { computed } from 'vue';

const props = defineProps({
    type: {
        type: String,
        default: 'text', // text, avatar, card, image, title
    },
    width: {
        type: String,
        default: '100%',
    },
    height: {
        type: String,
        default: null,
    },
    rounded: {
        type: String,
        default: 'rounded-md', // rounded-full for avatars, rounded-2xl for cards, etc.
    },
    lines: {
        type: Number,
        default: 1, // Only for 'text' type
    },
    animation: {
        type: String,
        default: 'pulse', // pulse, wave
    }
});

// Calculate styles
const containerStyles = computed(() => {
    let h = props.height;
    if (!h) {
        if (props.type === 'avatar') h = '3rem';
        else if (props.type === 'card' || props.type === 'image') h = '12rem';
        else if (props.type === 'title') h = '2rem';
        else h = '1rem'; // text default
    }
    
    return {
        width: props.width,
        height: h,
    };
});

const getAnimationClass = () => {
    return props.animation === 'pulse' 
        ? 'animate-pulse bg-gray-200 dark:bg-gray-700' 
        : 'skeleton-wave bg-gray-200 dark:bg-gray-700'; // Define skeleton-wave in global CSS
};
</script>

<template>
    <div v-if="type === 'text' && lines > 1" class="flex flex-col gap-2">
        <div 
            v-for="i in lines" 
            :key="i"
            :class="[
                getAnimationClass(),
                rounded,
                i === lines && lines > 1 ? 'w-2/3' : 'w-full'
            ]"
            :style="{ height: height || '1rem' }"
        ></div>
    </div>
    <div 
        v-else-if="type === 'card'"
        :class="['overflow-hidden border border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-800', rounded]"
    >
        <!-- Card Image -->
        <div :class="[getAnimationClass()]" style="height: 12rem; width: 100%;"></div>
        <!-- Card Content -->
        <div class="p-4 space-y-3">
            <div :class="[getAnimationClass(), 'rounded-md w-1/3 h-4']"></div>
            <div :class="[getAnimationClass(), 'rounded-md w-3/4 h-6']"></div>
            <div :class="[getAnimationClass(), 'rounded-md w-full h-4']"></div>
            <div :class="[getAnimationClass(), 'rounded-md w-5/6 h-4']"></div>
        </div>
    </div>
    <div 
        v-else
        :class="[getAnimationClass(), rounded]"
        :style="containerStyles"
    ></div>
</template>

<style scoped>
.skeleton-wave {
    position: relative;
    overflow: hidden;
}
.skeleton-wave::after {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(
        90deg,
        rgba(255, 255, 255, 0) 0%,
        rgba(255, 255, 255, 0.4) 50%,
        rgba(255, 255, 255, 0) 100%
    );
    animation: skeleton-wave 1.5s infinite;
    transform: translateX(-100%);
}
.dark .skeleton-wave::after {
    background: linear-gradient(
        90deg,
        rgba(255, 255, 255, 0) 0%,
        rgba(255, 255, 255, 0.1) 50%,
        rgba(255, 255, 255, 0) 100%
    );
}
@keyframes skeleton-wave {
    100% {
        transform: translateX(100%);
    }
}
</style>
