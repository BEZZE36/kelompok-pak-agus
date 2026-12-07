<script setup>
/**
 * TableSkeleton - Premium Loading Skeleton for Admin Tables
 * Shows animated skeleton placeholders while data is loading
 */
defineProps({
    rows: {
        type: Number,
        default: 5
    }
});
</script>

<template>
    <div class="relative bg-white/80 backdrop-blur-xl rounded-2xl shadow-lg shadow-gray-200/50 border border-gray-100/50 overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-gray-50 to-gray-100/50 px-5 py-4 border-b border-gray-100">
            <div class="flex items-center gap-4">
                <div class="w-4 h-4 bg-gray-200 rounded animate-pulse"></div>
                <div class="flex-1 flex items-center gap-8">
                    <div class="h-3 w-20 bg-gray-200 rounded animate-pulse"></div>
                    <div class="hidden lg:block h-3 w-16 bg-gray-200 rounded animate-pulse"></div>
                    <div class="hidden xl:block h-3 w-14 bg-gray-200 rounded animate-pulse"></div>
                    <div class="hidden xl:block h-3 w-12 bg-gray-200 rounded animate-pulse"></div>
                    <div class="hidden lg:block h-3 w-16 bg-gray-200 rounded animate-pulse"></div>
                    <div class="h-3 w-10 bg-gray-200 rounded animate-pulse ml-auto"></div>
                </div>
            </div>
        </div>
        
        <!-- Rows -->
        <div class="divide-y divide-gray-100">
            <div 
                v-for="row in rows" 
                :key="row"
                class="px-5 py-4 flex items-center gap-4"
            >
                <!-- Checkbox -->
                <div class="w-4 h-4 bg-gray-200 rounded animate-pulse flex-shrink-0"></div>
                
                <!-- Image + Name -->
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <div class="w-12 h-12 bg-gradient-to-br from-gray-200 to-gray-300 rounded-xl animate-pulse flex-shrink-0"></div>
                    <div class="space-y-2">
                        <div class="h-4 w-32 max-w-full bg-gray-200 rounded animate-pulse"></div>
                        <div class="h-3 w-20 max-w-full bg-gray-100 rounded animate-pulse"></div>
                    </div>
                </div>
                
                <!-- Location -->
                <div class="hidden xl:flex items-center gap-2 min-w-[120px]">
                    <div class="w-4 h-4 bg-gray-200 rounded animate-pulse"></div>
                    <div class="h-4 w-24 bg-gray-200 rounded animate-pulse"></div>
                </div>
                
                <!-- Price -->
                <div class="hidden sm:block h-4 w-20 bg-gray-200 rounded animate-pulse min-w-[80px]"></div>
                
                <!-- Status Badge -->
                <div class="flex justify-center min-w-[80px]">
                    <div class="h-7 w-16 bg-gray-200 rounded-full animate-pulse"></div>
                </div>
                
                <!-- Featured Badge -->
                <div class="hidden md:flex justify-center min-w-[80px]">
                    <div class="w-8 h-8 bg-gray-200 rounded-lg animate-pulse"></div>
                </div>
                
                <!-- Actions -->
                <div class="hidden sm:flex items-center gap-2 ml-auto">
                    <div class="w-8 h-8 bg-gray-200 rounded-lg animate-pulse"></div>
                    <div class="w-8 h-8 bg-gray-200 rounded-lg animate-pulse"></div>
                    <div class="w-8 h-8 bg-gray-200 rounded-lg animate-pulse"></div>
                </div>
            </div>
        </div>
        
        <!-- Pagination -->
        <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50 flex items-center justify-between">
            <div class="h-3 w-40 bg-gray-200 rounded animate-pulse"></div>
            <div class="flex items-center gap-2">
                <div class="w-9 h-9 bg-gray-200 rounded-lg animate-pulse"></div>
                <div class="w-9 h-9 bg-gray-300 rounded-lg animate-pulse"></div>
                <div class="w-9 h-9 bg-gray-200 rounded-lg animate-pulse"></div>
            </div>
        </div>
        
        <!-- Shimmer Overlay -->
        <div class="absolute inset-0 pointer-events-none overflow-hidden rounded-2xl">
            <div class="shimmer-effect"></div>
        </div>
    </div>
</template>

<style scoped>
.shimmer-effect {
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255, 255, 255, 0.4) 50%,
        transparent 100%
    );
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% {
        left: -100%;
    }
    100% {
        left: 100%;
    }
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    .shimmer-effect,
    .animate-pulse {
        animation: none;
    }
}
</style>
