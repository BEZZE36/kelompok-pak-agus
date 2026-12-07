<script setup>
import { Facebook, Instagram, Youtube } from '@/components/Icons';

defineProps({ siteInfo: { type: Object, default: () => ({}) } });
</script>

<template>
    <div class="footer-brand">
        <div class="flex items-center gap-4">
            <img src="/assets/tnll-logo.png" alt="Logo Taman Nasional Lore Lindu" class="h-16 w-16 flex-none object-contain" width="64" height="64">
            <div>
                <p class="text-lg font-extrabold tracking-tight text-white">TNLL Explore</p>
                <p class="mt-0.5 text-xs font-medium text-emerald-300">Taman Nasional Lore Lindu</p>
            </div>
        </div>

        <p class="mt-5 max-w-[46ch] text-sm leading-7 text-emerald-50/65">
            Jelajahi keanekaragaman hayati endemik, danau pegunungan, dan warisan megalitik di jantung Sulawesi Tengah.
        </p>

        <div v-if="siteInfo.facebook_url || siteInfo.instagram_url || siteInfo.youtube_url || siteInfo.tiktok_url" class="mt-5 flex items-center gap-2">
            <a v-if="siteInfo.facebook_url" :href="siteInfo.facebook_url" target="_blank" rel="noopener noreferrer" class="footer-social" aria-label="Facebook"><Facebook class="h-4 w-4" /></a>
            <a v-if="siteInfo.instagram_url" :href="siteInfo.instagram_url" target="_blank" rel="noopener noreferrer" class="footer-social" aria-label="Instagram"><Instagram class="h-4 w-4" /></a>
            <a v-if="siteInfo.youtube_url" :href="siteInfo.youtube_url" target="_blank" rel="noopener noreferrer" class="footer-social" aria-label="YouTube"><Youtube class="h-4 w-4" /></a>
            <a v-if="siteInfo.tiktok_url" :href="siteInfo.tiktok_url" target="_blank" rel="noopener noreferrer" class="footer-social" aria-label="TikTok">
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
            </a>
        </div>
    </div>
</template>

<style scoped>
.footer-social { display:grid; width:36px; height:36px; place-items:center; border:1px solid rgba(255,255,255,.12); border-radius:10px; color:rgba(236,253,245,.72); transition:border-color .2s ease,background-color .2s ease,color .2s ease; }
.footer-social:hover { border-color:rgba(52,211,153,.5); background:rgba(16,185,129,.12); color:#fff; }
</style>
