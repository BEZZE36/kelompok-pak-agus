<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { fetchJson } from '@/utils/fetchJson';
import GalleryComments from '@/components/Gallery/GalleryComments.vue';
import {
    AlertCircle, Bookmark, ChevronLeft, ChevronRight, Download, Eye,
    Heart, Images, MapPin, Share2, X,
} from '@/components/Icons';

const props = defineProps({
    slug: { type: String, default: '' },
    user: { type: Object, default: null },
});
const emit = defineEmits(['close', 'open-related']);
const router = useRouter();

const dialogRef = ref(null);
const gallery = ref(null);
const related = ref([]);
const initialComments = ref(null);
const loading = ref(false);
const error = ref('');
const notice = ref('');
const liked = ref(false);
const saved = ref(false);
const likesCount = ref(0);
const activeMedia = ref(0);
let previousFocus = null;
let noticeTimer = null;

const media = computed(() => {
    if (!gallery.value) return [];
    const items = [];
    const cover = gallery.value.cover_image_url || gallery.value.cover_url || gallery.value.image_url;
    if (cover) items.push({ type: 'image', url: cover });
    for (const item of gallery.value.media || []) {
        const url = item.url || item.file_url || item.image_url;
        if (url && !items.some((existing) => existing.url === url)) items.push({ ...item, url });
    }
    return items;
});
const currentMedia = computed(() => media.value[activeMedia.value] || null);
const categoryName = computed(() => gallery.value?.category?.name || gallery.value?.category || 'Umum');
const locationName = computed(() => gallery.value?.destination?.name || gallery.value?.location || 'Taman Nasional Lore Lindu');
const isOpen = computed(() => Boolean(props.slug));

const showNotice = (message) => {
    notice.value = message;
    if (noticeTimer) clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => { notice.value = ''; }, 3200);
};

const requireUser = () => {
    if (props.user?.id) return true;
    showNotice('Silakan masuk untuk menggunakan fitur ini.');
    return false;
};

const getGalleryImage = (item) => {
    return item.cover_url || item.image_url || item.thumbnail_url || item.cover_image_url || '/images/placeholder-no-image.svg';
};

const fetchDetail = async () => {
    if (!props.slug) return;
    loading.value = true;
    error.value = '';
    gallery.value = null;
    related.value = [];
    initialComments.value = null;
    activeMedia.value = 0;
    try {
        const data = await fetchJson(`/api/gallery/${encodeURIComponent(props.slug)}`);
        gallery.value = data.gallery;
        related.value = data.related || [];
        initialComments.value = data.comments || null;
        liked.value = Boolean(data.interactions?.liked);
        saved.value = Boolean(data.interactions?.saved);
        likesCount.value = Number(data.gallery?.likes_count || 0);
        await nextTick();
        dialogRef.value?.focus();
    } catch (requestError) {
        error.value = requestError.message || 'Galeri tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
};

const close = () => emit('close');
const previousMedia = () => { if (media.value.length) activeMedia.value = (activeMedia.value - 1 + media.value.length) % media.value.length; };
const nextMedia = () => { if (media.value.length) activeMedia.value = (activeMedia.value + 1) % media.value.length; };

const toggleLike = async () => {
    if (!requireUser() || !gallery.value) return;
    const before = liked.value;
    const beforeCount = likesCount.value;
    liked.value = !before;
    likesCount.value = Math.max(0, beforeCount + (liked.value ? 1 : -1));
    try {
        const data = await fetchJson(`/gallery/${gallery.value.id}/like`, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' } });
        liked.value = Boolean(data.liked);
        likesCount.value = Number(data.likes_count ?? likesCount.value);
    } catch {
        liked.value = before;
        likesCount.value = beforeCount;
        showNotice('Gagal memperbarui tanda suka.');
    }
};

const toggleSave = async () => {
    if (!requireUser() || !gallery.value) return;
    const before = saved.value;
    saved.value = !before;
    try {
        const data = await fetchJson(`/gallery/${gallery.value.id}/wishlist`, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' } });
        saved.value = Boolean(data.wishlisted);
        showNotice(data.message || (saved.value ? 'Galeri disimpan.' : 'Galeri dihapus dari simpanan.'));
    } catch {
        saved.value = before;
        showNotice('Gagal memperbarui simpanan.');
    }
};

const shareGallery = async () => {
    if (!gallery.value) return;
    const url = `${window.location.origin}/gallery?item=${encodeURIComponent(gallery.value.slug)}`;
    try {
        if (navigator.share) await navigator.share({ title: gallery.value.title, text: gallery.value.description?.replace(/<[^>]+>/g, '') || '', url });
        else {
            await navigator.clipboard.writeText(url);
            showNotice('Tautan galeri berhasil disalin.');
        }
    } catch (shareError) {
        if (shareError?.name !== 'AbortError') showNotice('Tautan belum dapat dibagikan.');
    }
};

const handleKeydown = (event) => {
    if (event.key === 'Escape') { close(); return; }
    if (event.key === 'ArrowLeft' && event.target.tagName !== 'TEXTAREA' && event.target.tagName !== 'INPUT') previousMedia();
    if (event.key === 'ArrowRight' && event.target.tagName !== 'TEXTAREA' && event.target.tagName !== 'INPUT') nextMedia();
    if (event.key !== 'Tab' || !dialogRef.value) return;
    const focusable = [...dialogRef.value.querySelectorAll('button:not([disabled]),a[href],textarea:not([disabled]),input:not([disabled]),[tabindex]:not([tabindex="-1"])')];
    if (!focusable.length) return;
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
};

watch(isOpen, async (open) => {
    if (open) {
        previousFocus = document.activeElement;
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', handleKeydown);
        await fetchDetail();
    } else {
        document.body.style.overflow = '';
        document.removeEventListener('keydown', handleKeydown);
        previousFocus?.focus?.();
    }
}, { immediate: true });
watch(() => props.slug, (slug, oldSlug) => { if (slug && oldSlug && slug !== oldSlug) fetchDetail(); });

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    document.removeEventListener('keydown', handleKeydown);
    if (noticeTimer) clearTimeout(noticeTimer);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="gallery-modal">
            <div v-if="isOpen" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-950/80 backdrop-blur-md p-0 sm:p-4 lg:p-6" @mousedown.self="close">
                <section ref="dialogRef" tabindex="-1" role="dialog" aria-modal="true" :aria-label="gallery?.title || 'Detail galeri'" class="gallery-dialog">

                    <!-- Close button -->
                    <button type="button" class="gallery-close" aria-label="Tutup detail galeri" @click="close">
                        <X class="h-5 w-5" />
                    </button>

                    <!-- Loading state -->
                    <div v-if="loading" class="grid h-full w-full place-items-center bg-slate-900 text-center text-white">
                        <div>
                            <div class="mx-auto h-14 w-14 rounded-full border-2 border-emerald-500/30 border-t-emerald-400 animate-spin"></div>
                            <p class="mt-4 text-sm font-medium text-emerald-100/70">Memuat detail galeri…</p>
                        </div>
                    </div>

                    <!-- Error state -->
                    <div v-else-if="error" class="grid h-full w-full place-items-center p-8 text-center bg-white">
                        <div class="max-w-sm">
                            <AlertCircle class="mx-auto h-12 w-12 text-red-400" />
                            <h2 class="mt-4 text-xl font-bold text-slate-900">Galeri belum dapat dibuka</h2>
                            <p class="mt-2 text-sm leading-6 text-slate-500">{{ error }}</p>
                            <div class="mt-6 flex justify-center gap-3">
                                <button class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors" @click="fetchDetail">Coba Lagi</button>
                                <button class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50 transition-colors" @click="close">Tutup</button>
                            </div>
                        </div>
                    </div>

                    <!-- Gallery content -->
                    <template v-else-if="gallery">
                        <!-- Media panel -->
                        <div class="gallery-media">
                            <!-- Ambient blurred backdrop for rich depth -->
                            <div 
                                v-if="currentMedia?.type !== 'video' && currentMedia?.url" 
                                class="absolute inset-0 bg-cover bg-center opacity-35 blur-3xl scale-125 pointer-events-none transition-all duration-700" 
                                :style="{ backgroundImage: `url('${currentMedia.url}')` }"
                            ></div>
                            <div class="absolute inset-0 bg-slate-950/60 pointer-events-none"></div>

                            <!-- Media container -->
                            <div class="relative z-10 flex h-full w-full items-center justify-center p-4 sm:p-8">
                                <template v-if="currentMedia?.type === 'video'">
                                    <video :src="currentMedia.url" class="max-h-full max-w-full rounded-xl shadow-2xl object-contain" controls></video>
                                </template>
                                <img 
                                    v-else 
                                    :src="currentMedia?.url || '/images/placeholder-no-image.svg'" 
                                    :alt="gallery.title" 
                                    class="max-h-full max-w-full object-contain select-none rounded-xl shadow-2xl transition-all duration-300" 
                                    draggable="false" 
                                    @error="(e) => e.target.src = '/images/placeholder-no-image.svg'"
                                >
                            </div>

                            <!-- Nav buttons -->
                            <template v-if="media.length > 1">
                                <button type="button" class="gallery-nav gallery-nav--prev" aria-label="Media sebelumnya" @click="previousMedia"><ChevronLeft class="h-5 w-5" /></button>
                                <button type="button" class="gallery-nav gallery-nav--next" aria-label="Media berikutnya" @click="nextMedia"><ChevronRight class="h-5 w-5" /></button>
                                <div class="absolute bottom-4 left-1/2 z-20 flex max-w-[80%] -translate-x-1/2 gap-1.5 overflow-x-auto rounded-xl bg-black/60 backdrop-blur-md p-1.5 shadow-lg">
                                    <button v-for="(item, index) in media" :key="item.url" type="button" :class="['h-10 w-14 flex-none overflow-hidden rounded-lg border-2 transition-all', index === activeMedia ? 'border-emerald-400 shadow-md scale-105' : 'border-transparent opacity-50 hover:opacity-80']" @click="activeMedia = index"><img v-if="item.type !== 'video'" :src="item.url" alt="" class="h-full w-full object-cover"><span v-else class="grid h-full place-items-center text-[10px] text-white">Video</span></button>
                                </div>
                            </template>
                        </div>

                        <!-- Info sidebar -->
                        <aside class="gallery-sidebar">
                            <!-- Header -->
                            <div class="border-b border-slate-100 bg-white p-5 pr-14 sm:p-6 sm:pr-16">
                                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700">{{ categoryName }}</span>
                                    <span class="flex items-center gap-1 text-slate-400"><MapPin class="h-3 w-3" />{{ locationName }}</span>
                                </div>
                                <h2 class="mt-3 text-balance text-xl font-extrabold leading-snug tracking-tight text-slate-900 sm:text-2xl">{{ gallery.title }}</h2>

                                <!-- Actions -->
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <button :class="['gallery-action', liked && 'gallery-action--active']" type="button" @click="toggleLike"><Heart :class="['h-4 w-4', liked && 'fill-current']" />{{ likesCount }}</button>
                                    <button :class="['gallery-action', saved && 'gallery-action--active']" type="button" @click="toggleSave"><Bookmark :class="['h-4 w-4', saved && 'fill-current']" />{{ saved ? 'Disimpan' : 'Simpan' }}</button>
                                    <button class="gallery-action" type="button" @click="shareGallery"><Share2 class="h-4 w-4" />Bagikan</button>
                                    <a v-if="currentMedia?.type !== 'video' && currentMedia?.url" :href="currentMedia.url" target="_blank" download class="gallery-action"><Download class="h-4 w-4" />Unduh</a>
                                </div>

                                <p v-if="notice" class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">{{ notice }} <button v-if="!user?.id" class="ml-1 underline" @click="router.push('/login')">Masuk</button></p>
                            </div>

                            <!-- Body -->
                            <div class="space-y-5 p-5 sm:p-6">
                                <!-- Stats -->
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div class="rounded-xl bg-slate-50 p-3 border border-slate-100"><span class="flex items-center gap-1.5 text-xs text-slate-400"><Eye class="h-3.5 w-3.5" />Tayangan</span><strong class="mt-1 block text-base font-bold text-slate-900">{{ gallery.view_count || 0 }}</strong></div>
                                    <div class="rounded-xl bg-slate-50 p-3 border border-slate-100"><span class="flex items-center gap-1.5 text-xs text-slate-400"><Images class="h-3.5 w-3.5" />Media</span><strong class="mt-1 block text-base font-bold text-slate-900">{{ media.length }}</strong></div>
                                </div>

                                <!-- Description -->
                                <div v-if="gallery.description" class="prose prose-sm max-w-none text-slate-600 leading-relaxed" v-html="gallery.description"></div>

                                <!-- Comments -->
                                <GalleryComments :key="gallery.id" :gallery="gallery" :user="user" :initial-comments="initialComments" />

                                <!-- Related galleries -->
                                <div v-if="related.length" class="border-t border-slate-100 pt-5">
                                    <h3 class="text-sm font-bold text-slate-900">Galeri terkait</h3>
                                    <div class="mt-3 grid grid-cols-2 gap-2.5">
                                        <button v-for="item in related.slice(0, 4)" :key="item.id" type="button" class="gallery-related group" @click="emit('open-related', item.slug)">
                                            <div class="relative h-24 w-full overflow-hidden bg-slate-900">
                                                <img :src="getGalleryImage(item)" :alt="item.title" class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" @error="(e) => e.target.src = '/images/placeholder-no-image.svg'">
                                            </div>
                                            <span class="block line-clamp-1 px-2.5 py-2 text-xs font-semibold text-slate-700 group-hover:text-emerald-700 transition-colors">{{ item.title }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </aside>
                    </template>
                </section>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.gallery-dialog {
    position: relative;
    display: flex;
    height: 100%;
    width: 100%;
    flex-direction: column;
    overflow: hidden;
    background: #fff;
    outline: none;
}
@media (min-width: 640px) {
    .gallery-dialog {
        height: min(880px, 92vh);
        max-width: 80rem;
        border-radius: 1.25rem;
        box-shadow: 0 25px 60px -12px rgba(0,0,0,.5);
    }
}
@media (min-width: 1024px) {
    .gallery-dialog { flex-direction: row; }
}

.gallery-close {
    position: absolute;
    right: 14px;
    top: 14px;
    z-index: 30;
    display: grid;
    width: 38px;
    height: 38px;
    place-items: center;
    border-radius: 50%;
    background: rgba(0,0,0,.6);
    backdrop-filter: blur(8px);
    color: #fff;
    transition: all .2s ease;
}
.gallery-close:hover { background: rgba(0,0,0,.9); transform: scale(1.05); }

.gallery-media {
    position: relative;
    display: flex;
    min-height: 44vh;
    flex: 1;
    overflow: hidden;
    align-items: center;
    justify-content: center;
    background: #061713;
}
@media (min-width: 1024px) {
    .gallery-media { min-height: 0; width: 62%; }
}

.gallery-nav {
    position: absolute;
    top: 50%;
    z-index: 20;
    display: grid;
    width: 44px;
    height: 44px;
    transform: translateY(-50%);
    place-items: center;
    border-radius: 50%;
    background: rgba(0,0,0,.55);
    backdrop-filter: blur(6px);
    color: #fff;
    transition: all .2s ease;
}
.gallery-nav:hover { background: rgba(0,0,0,.85); transform: translateY(-50%) scale(1.06); }
.gallery-nav--prev { left: 16px; }
.gallery-nav--next { right: 16px; }

.gallery-sidebar {
    width: 100%;
    overflow-y: auto;
    background: #fff;
}
@media (min-width: 1024px) {
    .gallery-sidebar { width: 38%; border-left: 1px solid #f1f5f9; }
}

.gallery-action {
    display: inline-flex;
    min-height: 36px;
    align-items: center;
    gap: 6px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0 12px;
    color: #475569;
    background: #fff;
    font-size: 12px;
    font-weight: 700;
    transition: all .15s ease;
}
.gallery-action:hover, .gallery-action--active {
    border-color: #10b981;
    background: #ecfdf5;
    color: #047857;
}

.gallery-related {
    overflow: hidden;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    text-align: left;
    transition: all .2s ease;
}
.gallery-related:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 14px rgba(0,0,0,.08);
    transform: translateY(-2px);
}

.gallery-modal-enter-active, .gallery-modal-leave-active { transition: all .25s ease; }
.gallery-modal-enter-from, .gallery-modal-leave-to { opacity: 0; transform: scale(.98); }

@media (prefers-reduced-motion: reduce) {
    .gallery-modal-enter-active, .gallery-modal-leave-active, .gallery-action, .gallery-related { transition: none; }
}
</style>
