<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Bookmark, Calendar, ChevronRight, Clock, Eye, Share2, User } from '@/components/Icons';

const props = defineProps({
    item: { type: Object, required: true },
    label: { type: String, required: true },
    backTo: { type: String, required: true },
    backLabel: { type: String, required: true },
    image: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    user: { type: Object, default: null },
    wishlistType: { type: String, default: '' },
    wishlistEndpoint: { type: String, default: '' },
});

const wishlisted = ref(false);
const notice = ref('');
let noticeTimer = null;

const title = computed(() => props.item.title || props.item.name || 'Detail TNLL');
const publishedAt = computed(() => props.item.published_at || props.item.created_at);
const author = computed(() => props.item.author_name || props.item.author?.name || props.item.author || 'Balai Besar TNLL');
const views = computed(() => props.item.views_count || props.item.views || props.item.view_count || 0);
const readingTime = computed(() => props.item.reading_time_text || props.item.reading_time || props.item.read_time || null);
const heroImage = computed(() => props.image || '/images/placeholder-no-image.svg');

const formattedDate = computed(() => {
    if (!publishedAt.value) return '';
    return new Date(publishedAt.value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
});

const showNotice = message => {
    notice.value = message;
    if (noticeTimer) window.clearTimeout(noticeTimer);
    noticeTimer = window.setTimeout(() => { notice.value = ''; }, 2600);
};

const share = async () => {
    const payload = { title: title.value, text: props.subtitle, url: window.location.href };
    if (navigator.share) {
        try { await navigator.share(payload); } catch (error) {
            if (error?.name !== 'AbortError') showNotice('Tautan belum dapat dibagikan');
        }
        return;
    }
    try {
        await navigator.clipboard.writeText(window.location.href);
        showNotice('Tautan berhasil disalin');
    } catch (error) {
        showNotice('Salin tautan dari bilah alamat browser');
    }
};

const toggleWishlist = async () => {
    if (!props.user) {
        window.location.href = `/login?redirect=${encodeURIComponent(window.location.pathname)}`;
        return;
    }
    if (!props.wishlistEndpoint) return;
    const previous = wishlisted.value;
    wishlisted.value = !previous;
    try {
        const response = await fetch(props.wishlistEndpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            credentials: 'include',
        });
        if (!response.ok) throw new Error('wishlist_failed');
        const data = await response.json();
        showNotice(data.message || (wishlisted.value ? 'Disimpan ke wishlist' : 'Dihapus dari wishlist'));
    } catch (error) {
        wishlisted.value = previous;
        showNotice('Wishlist belum dapat diperbarui');
    }
};

onMounted(async () => {
    if (!props.user || !props.wishlistType || !props.item.id) return;
    try {
        const response = await fetch(`/content-wishlist/check?type=${props.wishlistType}&id=${props.item.id}`, { credentials: 'include' });
        if (response.ok) wishlisted.value = Boolean((await response.json()).wishlisted);
    } catch (error) {}
});

onBeforeUnmount(() => { if (noticeTimer) window.clearTimeout(noticeTimer); });
</script>

<template>
    <section class="public-detail-hero relative min-h-[55vh] overflow-hidden" :aria-labelledby="`detail-title-${item.id || 'item'}`">
        <div class="absolute inset-0">
            <img :src="heroImage" :alt="title" class="h-full w-full object-cover" fetchpriority="high" decoding="async" @error="$event.target.src = '/images/placeholder-no-image.svg'">
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/65 to-slate-950/30" aria-hidden="true"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/55 to-transparent" aria-hidden="true"></div>
        </div>

        <div class="absolute left-[5%] top-[28%] h-16 w-16 rotate-12 rounded-2xl border border-white/[.06]" aria-hidden="true"></div>
        <div class="absolute right-[10%] top-[15%] h-24 w-24 rounded-full border border-white/[.06]" aria-hidden="true"></div>
        <svg class="absolute bottom-0 left-0 h-24 w-full" viewBox="0 0 1440 100" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <path class="public-detail-hero__wave" d="M0 65C180 49 298 47 450 61C624 77 724 83 900 73C1085 62 1248 43 1440 38V100H0V65Z" />
        </svg>

        <div class="relative z-10 mx-auto max-w-6xl px-4 pb-28 pt-24 sm:px-6 lg:px-8">
            <nav class="mb-5 flex flex-wrap items-center gap-1.5 text-[10px] font-medium text-white/60" aria-label="Breadcrumb">
                <RouterLink to="/" class="transition-colors hover:text-white">Beranda</RouterLink>
                <ChevronRight class="h-3 w-3" />
                <RouterLink :to="backTo" class="transition-colors hover:text-white">{{ backLabel }}</RouterLink>
                <ChevronRight class="h-3 w-3" />
                <span class="max-w-[220px] truncate text-white/90">{{ title }}</span>
            </nav>

            <div class="flex flex-col gap-7 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-4xl flex-1">
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-xl border border-white/15 bg-white/10 px-3 py-1.5 text-[10px] font-semibold text-white backdrop-blur-xl">{{ label }}</span>
                        <span v-if="item.is_featured" class="rounded-xl bg-white/95 px-3 py-1.5 text-[9px] font-bold uppercase text-gray-900 shadow-lg">Unggulan</span>
                    </div>
                    <h1 :id="`detail-title-${item.id || 'item'}`" class="max-w-4xl text-3xl font-black leading-tight text-white sm:text-4xl lg:text-5xl">{{ title }}</h1>
                    <p v-if="subtitle" class="mt-3 max-w-2xl text-sm leading-6 text-white/72">{{ subtitle }}</p>
                    <div class="mt-5 flex flex-wrap items-center gap-2 text-[11px] text-white/72">
                        <span v-if="item.author || item.author_name" class="flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 backdrop-blur-sm"><User class="h-3.5 w-3.5 text-emerald-300" />{{ author }}</span>
                        <span v-if="formattedDate" class="flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 backdrop-blur-sm"><Calendar class="h-3.5 w-3.5 text-emerald-300" />{{ formattedDate }}</span>
                        <span v-if="readingTime" class="flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 backdrop-blur-sm"><Clock class="h-3.5 w-3.5 text-emerald-300" />{{ readingTime }}</span>
                        <span v-if="views" class="flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 backdrop-blur-sm"><Eye class="h-3.5 w-3.5 text-emerald-300" />{{ views }} dibaca</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" class="grid h-11 w-11 place-items-center rounded-xl border border-white/20 bg-white/10 text-white backdrop-blur-xl transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white" aria-label="Bagikan halaman" @click="share"><Share2 class="h-5 w-5" /></button>
                    <button v-if="wishlistEndpoint" type="button" class="grid h-11 w-11 place-items-center rounded-xl border border-white/20 bg-white/10 text-white backdrop-blur-xl transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white" :aria-label="wishlisted ? 'Hapus dari wishlist' : 'Simpan ke wishlist'" @click="toggleWishlist"><Bookmark :class="['h-5 w-5', wishlisted ? 'fill-white text-white' : '']" /></button>
                </div>
            </div>
        </div>

        <Transition enter-active-class="transition duration-200" enter-from-class="translate-y-2 opacity-0" leave-active-class="transition duration-150" leave-to-class="translate-y-2 opacity-0">
            <div v-if="notice" class="fixed bottom-6 left-1/2 z-[100] -translate-x-1/2 rounded-xl bg-black px-4 py-3 text-sm font-semibold text-white shadow-lg" role="status">{{ notice }}</div>
        </Transition>
    </section>
</template>

<style scoped>
.public-detail-hero__wave { fill: var(--color-bg); }
:global(html.dark) .public-detail-hero > div:first-child > div { background-image: linear-gradient(to top, #000, rgba(0,0,0,.78), rgba(0,0,0,.38)); }
</style>
