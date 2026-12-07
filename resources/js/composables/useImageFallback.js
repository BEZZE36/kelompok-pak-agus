/**
 * useImageFallback Composable
 * 
 * Provides helper functions for handling image fallbacks
 * 
 * Usage:
 *   import { useImageFallback } from '@/composables/useImageFallback';
 *   
 *   const { fallbackSrc, handleError, getImageSrc } = useImageFallback();
 *   
 *   // In template:
 *   <img :src="getImageSrc(item.image)" @error="handleError" />
 */
import { ref } from 'vue';

const DEFAULT_FALLBACK = '/assets/no-image.svg';

export function useImageFallback(customFallback = DEFAULT_FALLBACK) {
    const fallbackSrc = ref(customFallback);

    /**
     * Handle image error event
     * @param {Event} event - The error event
     */
    const handleError = (event) => {
        if (event.target.src !== fallbackSrc.value) {
            event.target.src = fallbackSrc.value;
        }
    };

    /**
     * Get image source with fallback
     * @param {string} src - The original image source
     * @returns {string} - The source or fallback if empty
     */
    const getImageSrc = (src) => {
        if (!src || src.trim() === '' || src === 'null' || src === 'undefined') {
            return fallbackSrc.value;
        }
        return src;
    };

    /**
     * Check if image URL is valid
     * @param {string} src - The image source to check
     * @returns {boolean}
     */
    const isValidImageSrc = (src) => {
        return src && src.trim() !== '' && src !== 'null' && src !== 'undefined';
    };

    return {
        fallbackSrc,
        handleError,
        getImageSrc,
        isValidImageSrc,
        DEFAULT_FALLBACK
    };
}

export default useImageFallback;
