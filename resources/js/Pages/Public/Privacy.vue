<script setup>
import { ref, onMounted } from 'vue';
import StaticPageLayout from '@/components/StaticPageLayout.vue';

// State
const content = ref('');
const loading = ref(true);
const error = ref(null);

// Fetch privacy policy content from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch('/api/privacy', {
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) throw new Error('Failed to fetch privacy policy');
        const data = await response.json();
        content.value = data.content || '';
    } catch (err) {
        error.value = err.message;
        console.error('[Privacy] Error fetching data:', err);
    } finally {
        loading.value = false;
    }
};

onMounted(fetchData);
</script>

<template>
    <StaticPageLayout
        title="Kebijakan Privasi"
        subtitle="Komitmen kami dalam melindungi data dan privasi Anda sebagai pengguna TNLL Explore"
        icon="shield"
        :content="content"
        :loading="loading"
        last-updated="Januari 2026"
        :back-link="{ href: '/', text: 'Kembali ke Beranda' }"
        :next-link="{ href: '/terms', text: 'Syarat & Ketentuan' }"
    />
</template>
