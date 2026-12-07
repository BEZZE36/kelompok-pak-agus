<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue';
import { RouterLink } from 'vue-router';
import PublicHero from '@/components/UI/PublicHero.vue';
import EmptyState from '@/components/UI/EmptyState.vue';
import { Star, MapPin, Navigation, X, ExternalLink, RefreshCw } from '@/components/Icons';

const props = defineProps({ destinations: { type: Array, default: () => [] } });
const destinationsList = ref([]); const categoriesList = ref([]); const selectedCategory = ref(null); const selectedDestination = ref(null); const loading = ref(false); const error = ref('');
const mapCenter = { lat: -1.5, lng: 120.25 }; let abortController;
const filteredDestinations = computed(() => !selectedCategory.value ? destinationsList.value : destinationsList.value.filter((item) => item.category_id === selectedCategory.value || item.category === selectedCategory.value));
const activePoint = computed(() => ({ lat: selectedDestination.value?.lat || mapCenter.lat, lng: selectedDestination.value?.lng || mapCenter.lng }));
const fetchMapData = async () => { if (props.destinations.length) { destinationsList.value = props.destinations; return; } abortController?.abort(); abortController = new AbortController(); loading.value = true; error.value = ''; try { const response = await fetch('/api/explore/map', { signal: abortController.signal, headers: { Accept: 'application/json' } }); if (!response.ok) throw new Error('Peta belum dapat dimuat.'); const data = await response.json(); destinationsList.value = data.destinations || []; categoriesList.value = data.categories || []; } catch (err) { if (err.name !== 'AbortError') error.value = err.message; } finally { loading.value = false; } };
onMounted(fetchMapData); onBeforeUnmount(() => abortController?.abort());
</script>
<template>
    <main class="public-page">
        <PublicHero eyebrow="Rencanakan perjalanan" title="Peta Interaktif Lore Lindu" lead="Temukan posisi destinasi, lihat ringkasan lokasinya, lalu buka petunjuk arah untuk merencanakan kunjungan." image="/assets/destinations/danau-lindu.webp" image-alt="Kawasan Danau Lindu" position="center 58%" />
        <section class="public-listing-section">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div v-if="categoriesList.length" class="mb-5 flex flex-wrap gap-2" aria-label="Kategori destinasi"><button type="button" class="public-filter-chip" :aria-pressed="selectedCategory === null" @click="selectedCategory = null">Semua ({{ destinationsList.length }})</button><button v-for="category in categoriesList" :key="category.id" type="button" class="public-filter-chip" :aria-pressed="selectedCategory === category.id" @click="selectedCategory = category.id">{{ category.name }}</button></div>
                <div v-if="error" class="public-error-state"><div class="public-error-state__panel"><p class="text-sm text-gray-600 dark:text-gray-300">{{ error }}</p><button class="public-filter-action mt-4" @click="fetchMapData">Coba lagi</button></div></div>
                <div v-else class="grid gap-5 lg:grid-cols-[20rem_minmax(0,1fr)]">
                    <aside class="max-h-[640px] space-y-3 overflow-y-auto pr-1" aria-label="Daftar destinasi">
                        <div class="flex items-center justify-between"><h2 class="text-lg font-extrabold text-gray-950 dark:text-white">{{ filteredDestinations.length }} destinasi</h2><RefreshCw v-if="loading" class="h-4 w-4 animate-spin text-primary-700 dark:text-emerald-400" /></div>
                        <EmptyState v-if="!loading && !filteredDestinations.length" title="Destinasi belum tersedia" />
                        <button v-for="item in filteredDestinations" :key="item.id" type="button" :class="['w-full rounded-xl border p-3 text-left transition-colors', selectedDestination?.id === item.id ? 'border-primary-700 bg-primary-50 dark:border-emerald-400 dark:bg-slate-800' : 'border-gray-200 bg-white hover:border-primary-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-emerald-500']" @click="selectedDestination = item">
                            <div class="flex items-center gap-3"><img :src="item.image || '/images/placeholder-no-image.svg'" :alt="item.name" class="h-14 w-14 rounded-lg object-cover"><div class="min-w-0"><h3 class="truncate text-sm font-bold text-gray-950 dark:text-white">{{ item.name }}</h3><p class="mt-1 truncate text-xs text-gray-500 dark:text-gray-400">{{ item.category || 'Destinasi TNLL' }}</p><span class="mt-1 inline-flex items-center gap-1 text-xs text-gray-600 dark:text-gray-300"><Star class="h-3 w-3 fill-amber-400 text-amber-400" />{{ (parseFloat(item.rating) || 0).toFixed(1) }}</span></div></div>
                        </button>
                    </aside>
                    <div class="relative min-h-[520px] overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                        <iframe :src="`https://www.google.com/maps?q=${activePoint.lat},${activePoint.lng}&z=${selectedDestination ? 13 : 9}&output=embed`" title="Peta destinasi Taman Nasional Lore Lindu" class="absolute inset-0 h-full w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" />
                        <article v-if="selectedDestination" class="absolute inset-x-3 bottom-3 rounded-xl border border-gray-200 bg-white/95 p-4 shadow-xl backdrop-blur dark:border-slate-700 dark:bg-slate-900/95 sm:inset-x-5 sm:bottom-5 sm:p-5"><button type="button" class="absolute right-3 top-3 rounded-lg p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-slate-800" aria-label="Tutup detail" @click="selectedDestination = null"><X class="h-4 w-4" /></button><div class="flex gap-4 pr-8"><img :src="selectedDestination.image || '/images/placeholder-no-image.svg'" :alt="selectedDestination.name" class="hidden h-24 w-24 rounded-xl object-cover sm:block"><div class="min-w-0"><p class="text-[11px] font-bold uppercase tracking-[0.1em] text-primary-700 dark:text-emerald-400">{{ selectedDestination.category || 'Destinasi TNLL' }}</p><h3 class="mt-1 text-xl font-extrabold text-gray-950 dark:text-white">{{ selectedDestination.name }}</h3><p class="mt-1 flex items-center gap-1 text-sm text-gray-600 dark:text-gray-300"><MapPin class="h-4 w-4" />{{ selectedDestination.city || 'Sulawesi Tengah' }}</p><div class="mt-4 flex flex-wrap gap-2"><RouterLink :to="`/destinations/${selectedDestination.slug}`" class="public-filter-action"><ExternalLink class="h-4 w-4" />Lihat detail</RouterLink><a :href="`https://www.google.com/maps/dir/?api=1&destination=${selectedDestination.lat},${selectedDestination.lng}`" target="_blank" rel="noopener" class="public-filter-chip"><Navigation class="h-4 w-4" />Petunjuk arah</a></div></div></div></article>
                    </div>
                </div>
            </div>
        </section>
    </main>
</template>
