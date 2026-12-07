<script setup>
/**
 * Admin Article Comments - Uses Reusable AdminComments Component
 */
import { FileText } from '@/components/Icons';
import AdminComments from '@/components/Admin/AdminComments.vue';
</script>

<template>
    <AdminComments
        content-type="article"
        content-label="Artikel"
        api-path="/admin/articles/comments/api/list"
        content-id-field="article_id"
        content-name-field="title"
        back-route="/admin/articles"
        accent-color="blue"
        :show-rating="false"
        :icon="FileText"
    />
</template>
