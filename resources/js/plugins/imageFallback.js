/**
 * Vue Image Fallback Directive
 * 
 * Automatically handles broken/empty images by replacing with fallback
 * 
 * Usage:
 *   <img v-img-fallback src="..." />
 *   <img v-img-fallback="/custom-fallback.svg" src="..." />
 */

const DEFAULT_FALLBACK = '/assets/no-image.svg';

export const imgFallbackDirective = {
    mounted(el, binding) {
        const fallbackSrc = binding.value || DEFAULT_FALLBACK;

        // Handle initial empty/null src
        if (!el.src || el.src === window.location.href || el.src === '') {
            el.src = fallbackSrc;
        }

        // Handle image load error
        el.onerror = () => {
            if (el.src !== fallbackSrc) {
                el.src = fallbackSrc;
            }
        };
    },

    updated(el, binding) {
        const fallbackSrc = binding.value || DEFAULT_FALLBACK;

        // Handle empty src on update
        if (!el.src || el.src === window.location.href || el.src === '') {
            el.src = fallbackSrc;
        }
    }
};

/**
 * Helper function for use in @error handlers
 * Can be used as: @error="handleImageError"
 */
export const handleImageError = (event, fallback = DEFAULT_FALLBACK) => {
    if (event.target.src !== fallback) {
        event.target.src = fallback;
    }
};

/**
 * Vue Plugin to register the directive globally
 */
export const ImageFallbackPlugin = {
    install(app) {
        app.directive('img-fallback', imgFallbackDirective);

        // Also provide as global property for use in templates
        app.config.globalProperties.$imgFallback = DEFAULT_FALLBACK;
        app.config.globalProperties.$handleImageError = handleImageError;
    }
};

export default ImageFallbackPlugin;
