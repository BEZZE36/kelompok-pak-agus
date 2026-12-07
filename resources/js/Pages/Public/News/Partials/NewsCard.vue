<script setup>
import ArticleCard from '@/components/Article/ArticleCard.vue';

defineProps({
    article: { type: Object, required: true },
    index: { type: Number, default: 0 },
});
</script>

<template>
    <ArticleCard :article="article" :index="index" base-path="/news" />
</template>
