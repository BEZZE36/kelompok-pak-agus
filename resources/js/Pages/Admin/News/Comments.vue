<script setup>
/**
 * Admin News Comments - Uses Reusable AdminComments Component
 */
import { Newspaper } from '@/components/Icons';
import AdminComments from '@/components/Admin/AdminComments.vue';
</script>

<template>
    <AdminComments
        content-type="news"
        content-label="Berita"
        api-path="/admin/news/comments/api/list"
        content-id-field="article_id"
        content-name-field="title"
        back-route="/admin/news"
        accent-color="rose"
        :show-rating="false"
        :icon="Newspaper"
    />
</template>
