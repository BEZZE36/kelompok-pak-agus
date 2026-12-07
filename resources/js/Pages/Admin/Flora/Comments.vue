<script setup>
/**
 * Admin Flora Comments - Uses Reusable AdminComments Component
 */
import { Leaf } from '@/components/Icons';
import AdminComments from '@/components/Admin/AdminComments.vue';
</script>

<template>
    <AdminComments
        content-type="flora"
        content-label="Flora"
        api-path="/admin/flora/comments/api/list"
        content-id-field="flora_id"
        content-name-field="name"
        back-route="/admin/flora"
        accent-color="lime"
        :show-rating="false"
        :icon="Leaf"
    />
</template>
