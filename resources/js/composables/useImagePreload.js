/**
 * useImagePreload Composable
 * 
 * Preload critical images for better LCP (Largest Contentful Paint)
 * 
 * Usage:
 *   import { useImagePreload } from '@/composables/useImagePreload';
 *   
 *   const { preloadImage, preloadImages, preloadLCP } = useImagePreload();
 *   
 *   // Preload single image
 *   preloadImage('/images/hero.jpg');
 *   
 *   // Preload multiple images
 *   preloadImages(['/img1.jpg', '/img2.jpg']);
 *   
 *   // Preload with priority (for LCP)
 *   preloadLCP('/images/banner.jpg');
 */

export function useImagePreload() {
    /**
     * Create a preload link element
     */
    const createPreloadLink = (src, options = {}) => {
        if (!src || typeof window === 'undefined') return null;

        // Check if already preloaded
        const existing = document.querySelector(`link[rel="preload"][href="${src}"]`);
        if (existing) return existing;

        const link = document.createElement('link');
        link.rel = 'preload';
        link.as = 'image';
        link.href = src;

        // Add fetchpriority for LCP images
        if (options.priority) {
            link.setAttribute('fetchpriority', 'high');
        }

        // Add type hint for WebP
        if (src.endsWith('.webp')) {
            link.type = 'image/webp';
        }

        // Add responsive image hints
        if (options.srcset) {
            link.setAttribute('imagesrcset', options.srcset);
        }
        if (options.sizes) {
            link.setAttribute('imagesizes', options.sizes);
        }

        document.head.appendChild(link);
        return link;
    };

    /**
     * Preload a single image
     */
    const preloadImage = (src, options = {}) => {
        return new Promise((resolve, reject) => {
            if (!src) {
                reject(new Error('No source provided'));
                return;
            }

            // Create preload link
            createPreloadLink(src, options);

            // Also load via Image object for caching
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = (err) => reject(err);
            img.src = src;
        });
    };

    /**
     * Preload multiple images
     */
    const preloadImages = (sources, options = {}) => {
        return Promise.allSettled(
            sources.map(src => preloadImage(src, options))
        );
    };

    /**
     * Preload LCP (Largest Contentful Paint) image with high priority
     */
    const preloadLCP = (src, options = {}) => {
        return preloadImage(src, { ...options, priority: true });
    };

    /**
     * Preload image on idle (for non-critical images)
     */
    const preloadOnIdle = (src, options = {}) => {
        if ('requestIdleCallback' in window) {
            requestIdleCallback(() => preloadImage(src, options));
        } else {
            setTimeout(() => preloadImage(src, options), 200);
        }
    };

    /**
     * Generate responsive srcset string
     */
    const generateSrcset = (baseSrc, widths = [320, 640, 1024, 1920]) => {
        if (!baseSrc || baseSrc.startsWith('http')) return '';

        return widths
            .map(w => {
                const separator = baseSrc.includes('?') ? '&' : '?';
                return `${baseSrc}${separator}w=${w} ${w}w`;
            })
            .join(', ');
    };

    /**
     * Preconnect to image CDN or external domain
     */
    const preconnect = (origin) => {
        if (!origin || typeof window === 'undefined') return;

        const existing = document.querySelector(`link[rel="preconnect"][href="${origin}"]`);
        if (existing) return;

        const link = document.createElement('link');
        link.rel = 'preconnect';
        link.href = origin;
        link.crossOrigin = 'anonymous';
        document.head.appendChild(link);
    };

    return {
        preloadImage,
        preloadImages,
        preloadLCP,
        preloadOnIdle,
        generateSrcset,
        preconnect,
    };
}

export default useImagePreload;
