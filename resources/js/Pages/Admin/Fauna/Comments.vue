<script setup>
/**
 * Admin Fauna Comments - Uses Reusable AdminComments Component
 */
import { PawPrint } from '@/components/Icons';
import AdminComments from '@/components/Admin/AdminComments.vue';
</script>

<template>
    <AdminComments
        content-type="fauna"
        content-label="Fauna"
        api-path="/admin/fauna/comments/api/list"
        content-id-field="fauna_id"
        content-name-field="name"
        back-route="/admin/fauna"
        accent-color="amber"
        :show-rating="false"
        :icon="PawPrint"
    />
</template>
