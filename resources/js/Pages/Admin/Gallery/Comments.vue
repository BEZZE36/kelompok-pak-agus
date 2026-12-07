<script setup>
/**
 * Admin Gallery Comments - Uses Reusable AdminComments Component
 */
import { Image } from '@/components/Icons';
import AdminComments from '@/components/Admin/AdminComments.vue';
</script>

<template>
    <AdminComments
        content-type="gallery"
        content-label="Galeri"
        api-path="/admin/gallery/comments/api/list"
        content-id-field="gallery_id"
        content-name-field="title"
        back-route="/admin/gallery"
        accent-color="violet"
        :show-rating="false"
        :icon="Image"
    />
</template>
