<script setup>
/**
 * News/Show.vue - Detail Halaman Berita
 * Menggunakan Partials: NewsDetailHero, DetailComments, NewsDetailRelated
 */
import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import { gsap } from 'gsap';
import { useSeo } from '@/composables/useSeo.js';
import { ArrowLeft } from '@/components/Icons';
import NewsDetailHero from './Partials/NewsDetailHero.vue';
import DetailComments from './Partials/DetailComments.vue';
import NewsDetailRelated from './Partials/NewsDetailRelated.vue';

const route = useRoute();
const { updateSeo } = useSeo();

const news = ref(null);
const relatedNews = ref([]);
const user = ref(null);
const loading = ref(true);
const error = ref(null);
const mainRef = ref(null);
let ctx;

const fetchNews = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch(`/api/news/${route.params.slug}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include',
        });
        if (!response.ok) {
            if (response.status === 404) throw new Error('Berita tidak ditemukan');
            throw new Error('Gagal memuat berita');
        }
        const data = await response.json();
        news.value = data.news || data.article || data;
        relatedNews.value = data.relatedNews || data.related || [];
        user.value = data.user || null;

        // Update SEO
        const n = news.value;
        if (n) {
            updateSeo({
                title: n.title,
                description: n.excerpt?.replace(/<[^>]*>/g, '').substring(0, 160) || n.title,
                image: n.featured_image || n.image_url,
                type: 'article',
            });
        }
    } catch (err) {
        error.value = err.message;
        console.error('[News Show] Error:', err);
    } finally {
        loading.value = false;
    }
};

onMounted(async () => {
    await fetchNews();
    ctx = gsap.context(() => {
        gsap.fromTo('.detail-section',
            { opacity: 0, y: 30 },
            { opacity: 1, y: 0, duration: 0.5, stagger: 0.12, ease: 'power2.out', delay: 0.1 }
        );
    }, mainRef.value);
});

onBeforeUnmount(() => { if (ctx) ctx.revert(); });

// Reload when slug changes (navigation between articles)
watch(() => route.params.slug, async (newSlug) => {
    if (newSlug) {
        if (ctx) ctx.revert();
        await fetchNews();
        ctx = gsap.context(() => {
            gsap.fromTo('.detail-section',
                { opacity: 0, y: 30 },
                { opacity: 1, y: 0, duration: 0.5, stagger: 0.12, ease: 'power2.out', delay: 0.1 }
            );
        }, mainRef.value);
    }
});
</script>

<template>
    <div ref="mainRef" class="news-show-page">
        <!-- Loading -->
        <div v-if="loading" class="min-h-screen flex items-center justify-center bg-white dark:bg-slate-950">
            <div class="flex flex-col items-center gap-4">
                <div class="w-12 h-12 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin"></div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Memuat berita...</p>
            </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="min-h-screen flex items-center justify-center bg-white dark:bg-slate-950 px-4">
            <div class="text-center max-w-sm">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-red-100 dark:bg-red-900/30 mb-4">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h1 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Berita tidak dapat ditampilkan</h1>
                <p class="text-gray-600 dark:text-gray-400 text-sm mb-6">{{ error }}</p>
                <RouterLink
                    to="/news"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors font-semibold text-sm"
                >
                    <ArrowLeft class="w-4 h-4" />
                    Kembali ke Berita
                </RouterLink>
            </div>
        </div>

        <!-- Content -->
        <template v-else-if="news">
            <!-- Hero Section -->
            <div class="detail-section">
                <NewsDetailHero :article="news" :user="user" />
            </div>

            <!-- Main Content Area -->
            <section class="relative py-10 sm:py-14 bg-white dark:bg-slate-950">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        <!-- Article Body -->
                        <div class="lg:col-span-2 space-y-6">
                            <!-- Content Card -->
                            <div class="detail-section bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-8 shadow-sm border border-gray-100 dark:border-slate-700/50">
                                <!-- Excerpt/Summary -->
                                <p v-if="news.excerpt || news.short_description"
                                   class="text-base font-medium text-gray-700 dark:text-gray-300 leading-relaxed border-l-4 border-emerald-500 pl-4 mb-6 italic">
                                    {{ news.excerpt || news.short_description }}
                                </p>

                                <!-- Full Content (HTML from editor) -->
                                <div
                                    v-if="news.content"
                                    class="prose prose-emerald dark:prose-invert max-w-none news-content"
                                    v-html="news.content"
                                ></div>
                                <p v-else class="text-gray-400 dark:text-gray-500 italic text-center py-8">
                                    Konten berita belum tersedia.
                                </p>
                            </div>

                            <!-- Tags -->
                            <div v-if="news.tags && news.tags.length" class="detail-section flex flex-wrap gap-2">
                                <span
                                    v-for="tag in news.tags"
                                    :key="tag.id || tag"
                                    class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/50"
                                >
                                    #{{ tag.name || tag }}
                                </span>
                            </div>

                            <!-- Comments Section -->
                            <div class="detail-section">
                                <DetailComments :news="news" :user="user" />
                            </div>
                        </div>

                        <!-- Sidebar -->
                        <div class="space-y-6">
                            <!-- Meta Info Card -->
                            <div class="detail-section bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-gray-100 dark:border-slate-700/50 lg:sticky lg:top-24">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Informasi Berita</h3>

                                <div class="space-y-4">
                                    <!-- Published Date -->
                                    <div v-if="news.published_at || news.created_at" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Diterbitkan</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ news.formatted_published_at || news.published_at || news.created_at }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Author -->
                                    <div v-if="news.author_name || news.author" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Penulis</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ news.author_name || news.author }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Views -->
                                    <div v-if="news.views_count !== undefined" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Dilihat</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ news.views_count?.toLocaleString('id-ID') || 0 }} kali
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Category -->
                                    <div v-if="news.category" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Kategori</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ news.category }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Back Button -->
                                <RouterLink
                                    to="/news"
                                    class="mt-6 flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors text-sm font-semibold border border-emerald-200 dark:border-emerald-700/50"
                                >
                                    <ArrowLeft class="w-4 h-4" />
                                    Semua Berita
                                </RouterLink>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Related News -->
            <div class="detail-section">
                <NewsDetailRelated :related-news="relatedNews" />
            </div>
        </template>
    </div>
</template>

<style scoped>
.news-show-page {
    min-height: 100vh;
    background: white;
}

.detail-section {
    will-change: transform, opacity;
}

/* Prose styles for news content */
.news-content :deep(h2) {
    font-size: 1.35rem;
    font-weight: 700;
    margin-top: 1.75em;
    margin-bottom: 0.6em;
    color: #111827;
}

.news-content :deep(h3) {
    font-size: 1.15rem;
    font-weight: 600;
    margin-top: 1.4em;
    margin-bottom: 0.5em;
    color: #1f2937;
}

.news-content :deep(p) {
    margin-bottom: 1.1em;
    line-height: 1.8;
    color: #374151;
}

.news-content :deep(ul),
.news-content :deep(ol) {
    margin-bottom: 1em;
    padding-left: 1.5em;
}

.news-content :deep(li) {
    margin-bottom: 0.4em;
    line-height: 1.7;
    color: #374151;
}

.news-content :deep(img) {
    border-radius: 1rem;
    margin: 1.5em 0;
    max-width: 100%;
    box-shadow: 0 4px 24px rgba(0,0,0,0.08);
}

.news-content :deep(blockquote) {
    border-left: 4px solid #10b981;
    padding-left: 1rem;
    margin: 1.5em 0;
    font-style: italic;
    color: #4b5563;
}

.news-content :deep(a) {
    color: #059669;
    text-decoration: underline;
    text-decoration-color: #a7f3d0;
}

.news-content :deep(a:hover) {
    color: #047857;
}

/* Dark mode */
@media (prefers-color-scheme: dark) {
    .news-content :deep(p),
    .news-content :deep(li) { color: #d1d5db; }
    .news-content :deep(h2),
    .news-content :deep(h3) { color: #f9fafb; }
    .news-content :deep(blockquote) { color: #9ca3af; }
}
</style>
