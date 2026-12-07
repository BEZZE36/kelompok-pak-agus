<template>
  <div class="mt-4 border-t border-gray-100 pt-4">
    <button 
      @click="downloadForOffline" 
      :disabled="isDownloading || isDownloaded"
      class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl font-bold text-sm transition-all duration-300"
      :class="[
        isDownloaded 
          ? 'bg-green-100 text-green-700 cursor-default' 
          : 'bg-white border-2 border-green-500 text-green-600 hover:bg-green-50 hover:shadow-md active:scale-95'
      ]"
    >
      <template v-if="isDownloading">
        <Loader2 class="w-5 h-5 animate-spin" />
        <span>Mengunduh: {{ downloadProgress }}%</span>
      </template>
      <template v-else-if="isDownloaded">
        <CheckCircle class="w-5 h-5" />
        <span>Tersedia Offline</span>
      </template>
      <template v-else>
        <DownloadCloud class="w-5 h-5" />
        <span>Simpan untuk Offline</span>
      </template>
    </button>
    <p v-if="!isDownloaded && !isDownloading" class="text-[10px] text-gray-500 text-center mt-2">
      Simpan data & gambar ini ke perangkat agar bisa dibaca saat di dalam hutan (tanpa sinyal).
    </p>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { DownloadCloud, CheckCircle, Loader2 } from '@/components/Icons';

const props = defineProps({
  entityId: { type: [Number, String], required: true },
  entityType: { type: String, required: true }, // 'flora' or 'fauna'
  entitySlug: { type: String, required: true },
  images: { type: Array, default: () => [] } // Array of image URLs to cache
});

const isDownloading = ref(false);
const isDownloaded = ref(false);
const downloadProgress = ref(0);

// Check if already in cache
const checkCache = async () => {
    if ('caches' in window) {
        try {
            const cache = await caches.open('encyclopedia-data');
            const apiUrl = `/api/${props.entityType}/${props.entitySlug}`;
            const response = await cache.match(apiUrl);
            if (response) {
                isDownloaded.value = true;
            }
        } catch (e) {
            console.error('Cache check failed:', e);
        }
    }
};

onMounted(checkCache);

const downloadForOffline = async () => {
    if (!('caches' in window) || !('serviceWorker' in navigator)) {
        alert('Browser Anda tidak mendukung fitur offline.');
        return;
    }

    isDownloading.value = true;
    downloadProgress.value = 0;

    try {
        const dataCache = await caches.open('encyclopedia-data');
        const imgCache = await caches.open('images-cache');
        
        // 1. Cache the API response
        const apiUrl = `/api/${props.entityType}/${props.entitySlug}`;
        await dataCache.add(apiUrl);
        downloadProgress.value = 30;

        // 2. Cache images
        if (props.images && props.images.length > 0) {
            const validImages = props.images.filter(img => img && typeof img === 'string');
            let completed = 0;
            
            for (const imgUrl of validImages) {
                try {
                    await imgCache.add(imgUrl);
                } catch (imgErr) {
                    console.warn(`Failed to cache image: ${imgUrl}`, imgErr);
                }
                completed++;
                downloadProgress.value = 30 + Math.floor((completed / validImages.length) * 70);
            }
        } else {
            downloadProgress.value = 100;
        }

        isDownloaded.value = true;
    } catch (error) {
        console.error('Download offline failed:', error);
        alert('Gagal mengunduh data untuk offline. Pastikan koneksi internet stabil.');
    } finally {
        isDownloading.value = false;
    }
};
</script>
