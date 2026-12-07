<!-- TinyMceEditor.vue - Now wraps CKEditor5 -->
<script setup>
import CKEditor5 from './CKEditor5.vue';

defineProps({
    modelValue: { type: String, default: '' },
    name: { type: String, default: 'content' },
    id: { type: String, default: 'editor' },
    height: { type: Number, default: 450 },
    placeholder: { type: String, default: 'Mulai menulis...' },
    tinymceApiKey: { type: String, default: '' } // Kept for backwards compatibility
});

defineEmits(['update:modelValue']);
</script>

<template>
    <CKEditor5 
        :model-value="modelValue" 
        :name="name" 
        :id="id" 
        :height="height" 
        :placeholder="placeholder"
        @update:model-value="$emit('update:modelValue', $event)"
    />
</template>
