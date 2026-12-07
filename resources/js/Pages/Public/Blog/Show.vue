<script setup>
/**
 * Blog/Show.vue - Detail Halaman Artikel Blog
 * Menggunakan Partials: BlogDetailHero, DetailComments, BlogDetailRelated
 */
import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import { gsap } from 'gsap';
import { useSeo } from '@/composables/useSeo.js';
import { ArrowLeft } from '@/components/Icons';
import BlogDetailHero from './Partials/BlogDetailHero.vue';
import DetailComments from './Partials/DetailComments.vue';
import BlogDetailRelated from './Partials/BlogDetailRelated.vue';

const route = useRoute();
const { updateSeo } = useSeo();

const article = ref(null);
const relatedArticles = ref([]);
const user = ref(null);
const loading = ref(true);
const error = ref(null);
const mainRef = ref(null);
let ctx;

const fetchArticle = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch(`/api/blog/${route.params.slug}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include',
        });
        if (!response.ok) {
            if (response.status === 404) throw new Error('Artikel tidak ditemukan');
            throw new Error('Gagal memuat artikel');
        }
        const data = await response.json();
        article.value = data.article || data;
        relatedArticles.value = data.relatedArticles || data.related || [];
        user.value = data.user || null;

        // Update SEO
        const a = article.value;
        if (a) {
            updateSeo({
                title: a.title,
                description: a.excerpt?.replace(/<[^>]*>/g, '').substring(0, 160) || a.title,
                image: a.featured_image || a.image_url,
                type: 'article',
            });
        }
    } catch (err) {
        error.value = err.message;
        console.error('[Blog Show] Error:', err);
    } finally {
        loading.value = false;
    }
};

onMounted(async () => {
    await fetchArticle();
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
        await fetchArticle();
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
    <div ref="mainRef" class="blog-show-page">
        <!-- Loading -->
        <div v-if="loading" class="min-h-screen flex items-center justify-center bg-white dark:bg-slate-950">
            <div class="flex flex-col items-center gap-4">
                <div class="w-12 h-12 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin"></div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Memuat artikel...</p>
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
                <h1 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Artikel tidak dapat ditampilkan</h1>
                <p class="text-gray-600 dark:text-gray-400 text-sm mb-6">{{ error }}</p>
                <RouterLink
                    to="/blog"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors font-semibold text-sm"
                >
                    <ArrowLeft class="w-4 h-4" />
                    Kembali ke Blog
                </RouterLink>
            </div>
        </div>

        <!-- Content -->
        <template v-else-if="article">
            <!-- Hero Section -->
            <div class="detail-section">
                <BlogDetailHero :article="article" :user="user" />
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
                                <p v-if="article.excerpt || article.short_description"
                                   class="text-base font-medium text-gray-700 dark:text-gray-300 leading-relaxed border-l-4 border-emerald-500 pl-4 mb-6 italic">
                                    {{ article.excerpt || article.short_description }}
                                </p>

                                <!-- Full Content (HTML from editor) -->
                                <div
                                    v-if="article.content"
                                    class="prose prose-emerald dark:prose-invert max-w-none blog-content"
                                    v-html="article.content"
                                ></div>
                                <p v-else class="text-gray-400 dark:text-gray-500 italic text-center py-8">
                                    Konten artikel belum tersedia.
                                </p>
                            </div>

                            <!-- Tags -->
                            <div v-if="article.tags && article.tags.length" class="detail-section flex flex-wrap gap-2">
                                <span
                                    v-for="tag in article.tags"
                                    :key="tag.id || tag"
                                    class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/50"
                                >
                                    #{{ tag.name || tag }}
                                </span>
                            </div>

                            <!-- Comments Section -->
                            <div class="detail-section">
                                <DetailComments :blog="article" :user="user" />
                            </div>
                        </div>

                        <!-- Sidebar -->
                        <div class="space-y-6">
                            <!-- Meta Info Card -->
                            <div class="detail-section bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-gray-100 dark:border-slate-700/50 lg:sticky lg:top-24">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Informasi Artikel</h3>

                                <div class="space-y-4">
                                    <!-- Published Date -->
                                    <div v-if="article.published_at || article.created_at" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Diterbitkan</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ article.formatted_published_at || article.published_at || article.created_at }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Author -->
                                    <div v-if="article.author_name || article.author" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Penulis</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ article.author_name || article.author }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Views -->
                                    <div v-if="article.views_count !== undefined" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Dilihat</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ article.views_count?.toLocaleString('id-ID') || 0 }} kali
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Reading Time -->
                                    <div v-if="article.reading_time" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Waktu Baca</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ article.reading_time }} menit</p>
                                        </div>
                                    </div>

                                    <!-- Category -->
                                    <div v-if="article.category" class="flex items-start gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-900/30 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Kategori</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ article.category }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Back Button -->
                                <RouterLink
                                    to="/blog"
                                    class="mt-6 flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors text-sm font-semibold border border-emerald-200 dark:border-emerald-700/50"
                                >
                                    <ArrowLeft class="w-4 h-4" />
                                    Semua Artikel
                                </RouterLink>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Related Articles -->
            <div class="detail-section">
                <BlogDetailRelated :related-articles="relatedArticles" />
            </div>
        </template>
    </div>
</template>

<style scoped>
.blog-show-page {
    min-height: 100vh;
    background: white;
}

.detail-section {
    will-change: transform, opacity;
}

/* Prose styles for blog content */
.blog-content :deep(h2) {
    font-size: 1.35rem;
    font-weight: 700;
    margin-top: 1.75em;
    margin-bottom: 0.6em;
    color: #111827;
}

.blog-content :deep(h3) {
    font-size: 1.15rem;
    font-weight: 600;
    margin-top: 1.4em;
    margin-bottom: 0.5em;
    color: #1f2937;
}

.blog-content :deep(p) {
    margin-bottom: 1.1em;
    line-height: 1.8;
    color: #374151;
}

.blog-content :deep(ul),
.blog-content :deep(ol) {
    margin-bottom: 1em;
    padding-left: 1.5em;
}

.blog-content :deep(li) {
    margin-bottom: 0.4em;
    line-height: 1.7;
    color: #374151;
}

.blog-content :deep(img) {
    border-radius: 1rem;
    margin: 1.5em 0;
    max-width: 100%;
    box-shadow: 0 4px 24px rgba(0,0,0,0.08);
}

.blog-content :deep(blockquote) {
    border-left: 4px solid #10b981;
    padding-left: 1rem;
    margin: 1.5em 0;
    font-style: italic;
    color: #4b5563;
}

.blog-content :deep(a) {
    color: #059669;
    text-decoration: underline;
    text-decoration-color: #a7f3d0;
}

.blog-content :deep(a:hover) {
    color: #047857;
}

.blog-content :deep(pre) {
    background: #1e293b;
    color: #e2e8f0;
    padding: 1.25rem;
    border-radius: 0.75rem;
    overflow-x: auto;
    margin: 1.5em 0;
    font-size: 0.875rem;
}

.blog-content :deep(code) {
    background: #f1f5f9;
    color: #ef4444;
    padding: 0.2em 0.4em;
    border-radius: 0.3em;
    font-size: 0.875em;
}

/* Dark mode */
@media (prefers-color-scheme: dark) {
    .blog-content :deep(p),
    .blog-content :deep(li) { color: #d1d5db; }
    .blog-content :deep(h2),
    .blog-content :deep(h3) { color: #f9fafb; }
    .blog-content :deep(blockquote) { color: #9ca3af; }
    .blog-content :deep(code) {
        background: #1e293b;
        color: #f87171;
    }
}
</style>
