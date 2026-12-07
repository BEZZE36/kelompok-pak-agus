/**
 * useSeo Composable
 * Dynamic meta tags & JSON-LD injection for SPA pages.
 * Updates document.title, meta description, Open Graph, Twitter Cards,
 * and injects/removes JSON-LD structured data per page.
 */
import { onUnmounted } from 'vue';

const SITE_NAME = 'TNLL Explore';
const DEFAULT_IMAGE = '/assets/og-image.webp';
const BASE_URL = window.location.origin;

/**
 * Set or create a meta tag
 */
function setMeta(attr, key, content) {
    if (!content) return;
    let el = document.querySelector(`meta[${attr}="${key}"]`);
    if (!el) {
        el = document.createElement('meta');
        el.setAttribute(attr, key);
        document.head.appendChild(el);
    }
    el.setAttribute('content', content);
}

function setCanonical(url) {
    let el = document.querySelector('link[rel="canonical"]');
    if (!el) {
        el = document.createElement('link');
        el.setAttribute('rel', 'canonical');
        document.head.appendChild(el);
    }
    el.setAttribute('href', url);
}

/**
 * Set page-level SEO (title, description, OG, Twitter)
 * Call from route afterEach or from component after data fetch.
 * 
 * @param {Object} options
 * @param {string} options.title - Page title (auto-appended with site name)
 * @param {string} options.description - Meta description (max ~160 chars)
 * @param {string} [options.image] - OG image URL
 * @param {string} [options.url] - Canonical URL (defaults to current path)
 * @param {string} [options.type] - OG type (default: 'website')
 */
export function setSeo({ title, description, image, url, type = 'website' }) {
    const fullTitle = title ? `${title} | ${SITE_NAME}` : SITE_NAME;
    const fullUrl = url || `${BASE_URL}${window.location.pathname}`;
    const fullImage = image ? (image.startsWith('http') ? image : `${BASE_URL}${image}`) : `${BASE_URL}${DEFAULT_IMAGE}`;

    document.title = fullTitle;
    setMeta('name', 'title', fullTitle);
    setCanonical(fullUrl);

    if (description) {
        const desc = description.substring(0, 160);
        setMeta('name', 'description', desc);
        setMeta('property', 'og:description', desc);
        setMeta('property', 'twitter:description', desc);
    }
    setMeta('property', 'og:title', fullTitle);
    setMeta('property', 'og:url', fullUrl);
    setMeta('property', 'og:image', fullImage);
    setMeta('property', 'og:type', type);
    setMeta('property', 'twitter:title', fullTitle);
    setMeta('property', 'twitter:url', fullUrl);
    setMeta('property', 'twitter:image', fullImage);
    setMeta('property', 'twitter:card', 'summary_large_image');
    // Agentic SEO: robots
    setMeta('name', 'robots', 'index, follow, max-image-preview:large');
}

/**
 * Inject JSON-LD structured data into the page <head>.
 * Returns a cleanup function to remove the script tag.
 * 
 * @param {Object|Array} schema - JSON-LD object or array of objects
 * @returns {Function} cleanup function
 */
export function setJsonLd(schema) {
    // Remove any existing dynamic JSON-LD
    const existing = document.querySelectorAll('script[data-seo-jsonld]');
    existing.forEach(el => el.remove());

    if (!schema) return () => { };

    const script = document.createElement('script');
    script.type = 'application/ld+json';
    script.setAttribute('data-seo-jsonld', 'true');
    script.textContent = JSON.stringify(schema);
    document.head.appendChild(script);

    return () => script.remove();
}

/**
 * Vue composable for per-page SEO with auto-cleanup of JSON-LD on unmount.
 */
export function useSeo() {
    let cleanupJsonLd = () => { };

    /**
     * Set page SEO + optional JSON-LD
     */
    function updateSeo({ title, description, image, url, type, jsonLd }) {
        setSeo({ title, description, image, url, type });
        if (jsonLd) {
            cleanupJsonLd();
            cleanupJsonLd = setJsonLd(jsonLd);
        }
    }

    // Auto-cleanup JSON-LD when component unmounts
    onUnmounted(() => {
        cleanupJsonLd();
    });

    return { updateSeo, setSeo, setJsonLd };
}

// ============================================
// JSON-LD Schema Helpers
// ============================================

/**
 * TouristDestination schema for destination detail pages
 */
export function destinationSchema(dest) {
    return {
        '@context': 'https://schema.org',
        '@type': 'TouristDestination',
        'name': dest.name,
        'description': dest.short_description || dest.description?.replace(/<[^>]*>/g, '').substring(0, 200),
        'image': dest.primary_image_url || dest.image,
        'url': `${BASE_URL}/destinations/${dest.slug}`,
        'address': {
            '@type': 'PostalAddress',
            'addressLocality': dest.city || 'Sulawesi Tengah',
            'addressRegion': 'Sulawesi Tengah',
            'addressCountry': 'ID',
        },
        ...(dest.rating && {
            'aggregateRating': {
                '@type': 'AggregateRating',
                'ratingValue': dest.rating,
                'reviewCount': dest.review_count || 1,
                'bestRating': 5,
            }
        }),
        'touristType': 'Nature Tourism',
        'isPartOf': {
            '@type': 'NationalPark',
            'name': 'Taman Nasional Lore Lindu',
        }
    };
}

/**
 * Article schema for blog/news detail pages
 */
export function articleSchema(article, type = 'Article') {
    return {
        '@context': 'https://schema.org',
        '@type': type === 'news' ? 'NewsArticle' : 'Article',
        'headline': article.title,
        'description': article.excerpt || article.description?.replace(/<[^>]*>/g, '').substring(0, 200),
        'image': article.image_url ? (article.image_url.startsWith('http') ? article.image_url : `${BASE_URL}${article.image_url}`) : `${BASE_URL}${DEFAULT_IMAGE}`,
        'url': `${BASE_URL}/${type === 'news' ? 'news' : 'blog'}/${article.slug}`,
        'datePublished': article.published_at || article.created_at,
        'dateModified': article.updated_at || article.created_at,
        'author': {
            '@type': 'Organization',
            'name': 'TNLL Explore',
        },
        'publisher': {
            '@type': 'Organization',
            'name': 'TNLL Explore',
            'logo': {
                '@type': 'ImageObject',
                'url': `${BASE_URL}/assets/tnll-logo.png`,
            }
        }
    };
}

/**
 * Species schema for flora/fauna detail pages
 */
export function speciesSchema(species, type = 'flora') {
    return {
        '@context': 'https://schema.org',
        '@type': 'Thing',
        'name': species.name,
        'alternateName': species.scientific_name || species.local_name,
        'description': species.description?.replace(/<[^>]*>/g, '').substring(0, 200) || `${species.name} - ${type === 'flora' ? 'Flora' : 'Fauna'} Taman Nasional Lore Lindu`,
        'image': species.image_url || species.primary_image_url,
        'url': `${BASE_URL}/${type}/${species.slug}`,
        'isPartOf': {
            '@type': 'NationalPark',
            'name': 'Taman Nasional Lore Lindu',
        }
    };
}

/**
 * Gallery schema
 */
export function gallerySchema(gallery) {
    return {
        '@context': 'https://schema.org',
        '@type': 'ImageGallery',
        'name': gallery.title,
        'description': gallery.description?.replace(/<[^>]*>/g, '').substring(0, 200),
        'url': `${BASE_URL}/gallery?item=${encodeURIComponent(gallery.slug)}`,
        'image': gallery.image_url || gallery.image,
        'isPartOf': {
            '@type': 'WebSite',
            'name': 'TNLL Explore',
        }
    };
}

/**
 * Event schema
 */
export function eventSchema(event) {
    return {
        '@context': 'https://schema.org',
        '@type': 'Event',
        'name': event.title,
        'description': event.description?.replace(/<[^>]*>/g, '').substring(0, 200) || event.title,
        'image': event.image_url || event.image,
        'url': `${BASE_URL}/events/${event.slug}`,
        'startDate': event.start_date,
        'endDate': event.end_date || event.start_date,
        'eventStatus': 'https://schema.org/EventScheduled',
        'eventAttendanceMode': 'https://schema.org/OfflineEventAttendanceMode',
        'location': {
            '@type': 'Place',
            'name': event.location || 'Taman Nasional Lore Lindu',
            'address': {
                '@type': 'PostalAddress',
                'addressRegion': 'Sulawesi Tengah',
                'addressCountry': 'ID'
            }
        },
        'organizer': {
            '@type': 'Organization',
            'name': 'TNLL Explore',
            'url': BASE_URL
        }
    };
}

export default useSeo;
