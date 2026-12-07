<script setup>
/**
 * Home.vue - Optimized for LCP & INP
 * Critical above-fold components loaded eagerly, below-fold lazy-loaded.
 */
import { ref, onMounted, defineAsyncComponent, watch } from 'vue';
import { useSeo, setJsonLd } from '@/composables/useSeo.js';
import HeroSection from './Home/HeroSection.vue';
import VideoInfoSection from './Home/VideoInfoSection.vue';
import { fetchJson } from '@/utils/fetchJson';
import { failPageLoading } from '@/composables/usePageLoading';
const { updateSeo } = useSeo();
updateSeo({
    title: 'Beranda',
    description: 'Jelajahi keindahan Taman Nasional Lore Lindu, cagar biosfer UNESCO di Sulawesi Tengah. Temukan destinasi, flora fauna endemik, dan budaya megalitik.',
    type: 'website'
});
// Below-fold sections lazy-loaded to reduce initial JS parse
const DestinationsSection = defineAsyncComponent(() => import('./Home/DestinationsSection.vue'));
const GallerySection = defineAsyncComponent(() => import('./Home/GallerySection.vue'));
const WhyTnllSection = defineAsyncComponent(() => import('./Home/WhyTnllSection.vue'));
const BlogSection = defineAsyncComponent(() => import('./Home/BlogSection.vue'));
const NewsSection = defineAsyncComponent(() => import('./Home/NewsSection.vue'));
const TestimonialSection = defineAsyncComponent(() => import('./Home/TestimonialSection.vue'));
const FAQSection = defineAsyncComponent(() => import('./Home/FAQSection.vue'));

// Reactive state - initialize with empty arrays so sections render immediately
const destinations = ref([]);
const galleries = ref([]);
const faqItems = ref([]);
const articles = ref([]);
const news = ref([]);
const testimonials = ref([]);
const avgRating = ref(4.8);
const totalReviews = ref(0);
const stats = ref({});

// Fetch home data with abort + cache, non-blocking
const fetchHomeData = async () => {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 8000);
    try {
        const data = await fetchJson('/api/home', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            cache: 'default',
            signal: controller.signal,
        });
        clearTimeout(timeout);
        destinations.value = data.destinations || [];
        galleries.value = data.galleries || [];
        faqItems.value = data.faqItems || [];
        articles.value = data.articles || [];
        news.value = data.news || [];
        testimonials.value = data.testimonials || [];
        avgRating.value = data.avgRating || 4.8;
        totalReviews.value = data.totalReviews || 0;
        stats.value = data.stats || {};
    } catch (err) {
        failPageLoading(err.name === 'AbortError' ? 'Waktu memuat Beranda habis.' : err.message);
    } finally { clearTimeout(timeout); }
};

onMounted(() => {
    fetchHomeData();
    // Agentic SEO: inject FAQ and Breadcrumb JSON-LD when data arrives
    watch(faqItems, (items) => {
        if (!items?.length) return;
        const faqLd = {
            '@context': 'https://schema.org',
            '@type': 'FAQPage',
            'mainEntity': items.slice(0,5).map(f => ({
                '@type': 'Question',
                'name': f.question,
                'acceptedAnswer': { '@type': 'Answer', 'text': f.answer }
            }))
        };
        const breadcrumbLd = {
            '@context': 'https://schema.org',
            '@type': 'BreadcrumbList',
            'itemListElement': [
                { '@type': 'ListItem', 'position': 1, 'name': 'Beranda', 'item': window.location.origin + '/' }
            ]
        };
        setJsonLd([faqLd, breadcrumbLd]);
    });
});
</script>

<template>
    <!-- Layout sudah di-handle oleh App.vue berdasarkan route meta -->
    <div>
        <!-- Hero Section with Video Background -->
        <HeroSection :stats="stats" />

        <!-- Video & Info Section -->
        <VideoInfoSection />

        <!-- Featured Destinations -->
        <DestinationsSection :destinations="destinations" />

        <!-- Gallery Section -->
        <GallerySection :galleries="galleries" />

        <!-- Why TNLL Explore Section -->
        <WhyTnllSection />

        <!-- Blog/Articles Section -->
        <BlogSection :articles="articles" />

        <!-- News Section -->
        <NewsSection :news="news" />

        <!-- Testimonials Section -->
        <TestimonialSection 
            :testimonials="testimonials" 
            :avgRating="avgRating" 
            :totalReviews="totalReviews" 
        />

        <!-- FAQ Section -->
        <FAQSection :faqItems="faqItems" />
    </div>
</template>
