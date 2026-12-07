<script setup>
import { ref, onMounted } from 'vue';
import StaticPageLayout from '@/components/StaticPageLayout.vue';

// State
const content = ref('');
const loading = ref(true);
const error = ref(null);

// Fetch terms & conditions content from API
const fetchData = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch('/api/terms', {
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) throw new Error('Failed to fetch terms & conditions');
        const data = await response.json();
        content.value = data.content || '';
    } catch (err) {
        error.value = err.message;
        console.error('[Terms] Error fetching data:', err);
    } finally {
        loading.value = false;
    }
};

onMounted(fetchData);
</script>

<template>
    <StaticPageLayout
        title="Syarat & Ketentuan"
        subtitle="Ketentuan penggunaan layanan dan aturan kunjungan TNLL Explore"
        icon="file"
        :content="content"
        :loading="loading"
        last-updated="Januari 2026"
        :back-link="{ href: '/', text: 'Kembali ke Beranda' }"
        :next-link="{ href: '/privacy', text: 'Kebijakan Privasi' }"
    />
</template>
