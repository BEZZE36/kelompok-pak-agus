<script setup>
import { computed } from 'vue';
import { Star, MapPin, MessageCircle } from '@/components/Icons';
const props = defineProps({ feedback: { type: Object, required: true } });
const replies = computed(() => props.feedback.replies?.filter((item) => item.is_public) || []);
const initials = computed(() => props.feedback.is_anonymous ? '?' : (props.feedback.user?.name || props.feedback.display_name || 'P').charAt(0).toUpperCase());
const formatDate = (value) => new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
</script>
<template>
    <article class="flex h-full flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-slate-700 dark:bg-slate-900">
        <header class="flex items-start gap-3"><span class="grid h-11 w-11 flex-none place-items-center rounded-full bg-slate-900 text-sm font-extrabold text-white dark:bg-emerald-400 dark:text-slate-950">{{ initials }}</span><div class="min-w-0 flex-1"><h3 class="truncate font-bold text-gray-950 dark:text-white">{{ feedback.is_anonymous ? 'Anonim' : (feedback.user?.name || feedback.display_name || 'Pengunjung') }}</h3><p class="text-xs text-gray-500 dark:text-gray-400">{{ formatDate(feedback.created_at) }}</p></div><div class="flex"><Star v-for="item in 5" :key="item" :class="['h-4 w-4', item <= feedback.rating ? 'fill-amber-400 text-amber-400' : 'text-gray-200 dark:text-slate-700']" /></div></header>
        <p class="mt-5 flex-1 text-sm leading-7 text-gray-700 dark:text-gray-300">{{ feedback.message }}</p>
        <div v-for="reply in replies" :key="reply.id" class="mt-4 rounded-xl border border-blue-100 bg-blue-50 p-3 dark:border-slate-700 dark:bg-slate-800"><p class="flex items-center gap-2 text-xs font-bold text-blue-800 dark:text-emerald-400"><MessageCircle class="h-4 w-4" />{{ reply.admin?.name || 'Admin TNLL' }}</p><p class="mt-2 text-sm leading-6 text-gray-700 dark:text-gray-300">{{ reply.reply_message }}</p></div>
        <p v-if="feedback.destination" class="mt-5 flex items-center gap-2 border-t border-gray-100 pt-4 text-xs font-semibold text-gray-600 dark:border-slate-700 dark:text-gray-300"><MapPin class="h-4 w-4 text-primary-700 dark:text-emerald-400" />{{ feedback.destination.name }}</p>
    </article>
</template>
