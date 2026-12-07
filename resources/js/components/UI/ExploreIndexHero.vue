<script setup>
import { computed } from 'vue';
import {
    BookOpen,
    Calendar,
    Compass,
    Eye,
    Leaf,
    Megaphone,
    PawPrint,
    Shield,
    Sparkles,
} from '@/components/Icons';

const props = defineProps({
    eyebrow: { type: String, required: true },
    title: { type: String, required: true },
    accentTitle: { type: String, required: true },
    lead: { type: String, required: true },
    stats: { type: Array, default: () => [] },
    targetId: { type: String, default: 'collection' },
});

const icons = { BookOpen, Calendar, Eye, Leaf, Megaphone, PawPrint, Shield, Sparkles };
const visibleStats = computed(() => props.stats.slice(0, 3));

const scrollToCollection = () => {
    const target = document.getElementById(props.targetId);
    if (!target) return;
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
};
</script>

<template>
    <section class="explore-index-hero relative flex min-h-[70vh] items-center justify-center overflow-hidden pb-14 pt-20">
        <div class="explore-index-hero__background absolute inset-0" aria-hidden="true">
            <div class="explore-index-hero__mesh absolute inset-0"></div>
            <div class="explore-index-hero__grid absolute inset-0"></div>
            <div class="explore-index-hero__shape left-[8%] top-[16%] h-20 w-20 rotate-12 rounded-2xl"></div>
            <div class="explore-index-hero__shape right-[12%] top-[26%] h-14 w-14 rounded-full"></div>
            <div class="explore-index-hero__shape bottom-[25%] right-[8%] h-16 w-16 -rotate-12 rounded-xl"></div>
            <svg class="absolute -bottom-1 left-0 h-44 w-full" viewBox="0 0 1440 200" fill="none" preserveAspectRatio="none">
                <path d="M0,120L60,110C120,100,240,80,360,85C480,90,600,120,720,130C840,140,960,130,1080,115C1200,100,1320,80,1380,70L1440,60L1440,200L0,200Z" fill="rgba(255,255,255,.025)" />
                <path d="M0,140L48,135C96,130,192,120,288,115C384,110,480,110,576,120C672,130,768,150,864,155C960,160,1056,150,1152,135C1248,120,1344,100,1392,90L1440,80L1440,200L0,200Z" fill="rgba(16,185,129,.035)" />
                <path class="explore-index-hero__wave" d="M0,160L60,155C120,150,240,140,360,145C480,150,600,170,720,175C840,180,960,170,1080,160C1200,150,1320,140,1380,135L1440,130L1440,200L0,200Z" />
            </svg>
        </div>

        <div class="relative z-10 mx-auto w-full max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <div class="explore-index-hero__item inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-white/90 backdrop-blur-md">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60 motion-reduce:animate-none"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                    </span>
                    <span class="text-[10px] font-semibold tracking-wide">{{ eyebrow }}</span>
                    <Compass class="h-3 w-3 text-emerald-300" />
                </div>

                <h1 class="explore-index-hero__item mt-5 text-2xl font-black leading-tight text-white sm:text-3xl lg:text-4xl">{{ title }}</h1>
                <p class="explore-index-hero__item mt-1 bg-gradient-to-r from-emerald-300 via-teal-200 to-cyan-300 bg-clip-text text-2xl font-black leading-tight text-transparent sm:text-3xl lg:text-4xl">{{ accentTitle }}</p>
                <p class="explore-index-hero__item mx-auto mt-5 max-w-xl text-xs leading-relaxed text-white/65 sm:text-sm">{{ lead }}</p>

                <div v-if="visibleStats.length" class="explore-index-hero__item mx-auto mt-8 grid max-w-md grid-cols-3 gap-3">
                    <div v-for="stat in visibleStats" :key="stat.label" class="explore-index-hero__stat rounded-xl border border-white/15 bg-white/10 p-3 backdrop-blur-md">
                        <span class="mx-auto mb-1.5 grid h-8 w-8 place-items-center rounded-lg bg-white/10 text-emerald-300">
                            <component :is="icons[stat.icon] || Sparkles" class="h-4 w-4" />
                        </span>
                        <strong class="block text-lg font-black text-white sm:text-xl">{{ stat.value }}</strong>
                        <span class="mt-0.5 block text-[9px] font-medium uppercase tracking-wider text-white/60">{{ stat.label }}</span>
                    </div>
                </div>

                <button type="button" class="explore-index-hero__item mx-auto mt-8 flex flex-col items-center gap-1.5 text-white/40 transition-colors hover:text-white/70" @click="scrollToCollection">
                    <span class="text-[9px] font-medium uppercase tracking-[0.15em]">Scroll</span>
                    <span class="flex h-8 w-5 justify-center rounded-full border border-current pt-1.5"><span class="explore-index-hero__scroll-dot h-2 w-1 rounded-full bg-current"></span></span>
                </button>
            </div>
        </div>
    </section>
</template>

<style scoped>
.explore-index-hero__background {
    background: linear-gradient(135deg, #020617 0%, #052e28 50%, #0f172a 100%);
}
.explore-index-hero__mesh {
    background:
        radial-gradient(ellipse at 20% 30%, rgba(16, 185, 129, .15), transparent 48%),
        radial-gradient(ellipse at 80% 60%, rgba(6, 182, 212, .11), transparent 50%);
}
.explore-index-hero__grid {
    opacity: .025;
    background-image: linear-gradient(rgba(255,255,255,.12) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.12) 1px, transparent 1px);
    background-size: 50px 50px;
}
.explore-index-hero__shape { position: absolute; border: 1px solid rgba(255,255,255,.07); }
.explore-index-hero__wave { fill: var(--color-bg); }
.explore-index-hero__item { animation: explore-hero-in .5s cubic-bezier(.22,1,.36,1) both; }
.explore-index-hero__item:nth-child(2) { animation-delay: 70ms; }
.explore-index-hero__item:nth-child(3) { animation-delay: 120ms; }
.explore-index-hero__item:nth-child(4) { animation-delay: 170ms; }
.explore-index-hero__item:nth-child(5) { animation-delay: 220ms; }
.explore-index-hero__stat { transition: transform 200ms ease, background-color 200ms ease, border-color 200ms ease; }
.explore-index-hero__stat:hover { transform: translateY(-3px); background: rgba(255,255,255,.14); border-color: rgba(255,255,255,.25); }
.explore-index-hero__scroll-dot { animation: explore-scroll 1.5s ease-in-out infinite; }
@keyframes explore-hero-in { from { opacity: 0; transform: translateY(18px); } }
@keyframes explore-scroll { 50% { opacity: .25; transform: translateY(6px); } }
:global(html.dark) .explore-index-hero__background { background: #000; }
:global(html.dark) .explore-index-hero__mesh {
    background: radial-gradient(ellipse at 50% 36%, rgba(255,255,255,.075), transparent 52%);
}
:global(html.dark) .explore-index-hero__stat { background: rgba(255,255,255,.055); border-color: rgba(255,255,255,.14); }
:global(html.dark) .explore-index-hero__stat span:first-child { color: #f5f5f5; }
@media (prefers-reduced-motion: reduce) {
    .explore-index-hero__item, .explore-index-hero__scroll-dot { animation: none; }
    .explore-index-hero__stat { transition: none; }
}
</style>
