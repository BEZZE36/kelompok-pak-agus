<script setup>
/**
 * Dark/Light Mode Toggle Button for Navbar
 * Uses useTheme composable for state management
 */
import { useTheme } from '@/composables/useTheme.js';
import { Sun, Moon } from '@/components/Icons';

const props = defineProps({
    scrolled: { type: Boolean, default: false },
});

const { theme, toggleTheme, isDark } = useTheme();
</script>

<template>
    <button
        @click="toggleTheme"
        :class="[
            'relative h-8 w-8 sm:h-9 sm:w-9 flex items-center justify-center rounded-lg transition-all duration-300 group',
            scrolled
                ? 'text-gray-600 hover:text-amber-500 hover:bg-amber-50'
                : 'text-white/80 hover:text-amber-300 hover:bg-white/10'
        ]"
        :aria-label="isDark() ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'"
        :title="isDark() ? 'Mode Terang' : 'Mode Gelap'"
    >
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0 rotate-90 scale-75"
            enter-to-class="opacity-100 rotate-0 scale-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100 rotate-0 scale-100"
            leave-to-class="opacity-0 -rotate-90 scale-75"
            mode="out-in"
        >
            <Moon v-if="!isDark()" class="w-4 h-4 sm:w-[18px] sm:h-[18px]" />
            <Sun v-else class="w-4 h-4 sm:w-[18px] sm:h-[18px]" />
        </Transition>
    </button>
</template>
