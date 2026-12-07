<script setup>
/**
 * PublicHero - standard public page hero: real photo background, dark forest
 * scrim, eyebrow + title + lead + CTAs visible in the first viewport.
 */
defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, required: true },
    lead: { type: String, default: '' },
    image: { type: String, default: '' },
    imageAlt: { type: String, default: '' },
    compact: { type: Boolean, default: false }, // detail-page hero height
    position: { type: String, default: 'center' },
});
</script>

<template>
    <section
        :class="[
            'relative w-full overflow-hidden flex items-end',
            compact ? 'min-h-[240px] sm:min-h-[300px]' : 'min-h-[320px] sm:min-h-[420px]',
        ]"
        aria-labelledby="hero-title"
    >
        <!-- Background photo -->
        <img
            v-if="image"
            :src="image"
            :alt="imageAlt || ''"
            class="absolute inset-0 w-full h-full object-cover"
            :style="{ objectPosition: position }"
            loading="eager"
            fetchpriority="high"
            decoding="async"
        />
        <!-- Forest scrim for legibility -->
        <div class="absolute inset-0 bg-gradient-to-r from-[#071b17]/92 via-[#071b17]/62 to-[#071b17]/24" aria-hidden="true"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-[#071b17]/72 via-transparent to-[#071b17]/20" aria-hidden="true"></div>

        <!-- Content -->
        <div class="relative w-full mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pb-8 sm:pb-12 pt-20">
            <p v-if="eyebrow" class="text-xs font-bold uppercase tracking-[0.14em] text-amber-300">{{ eyebrow }}</p>
            <h1 id="hero-title" class="mt-2 text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight max-w-3xl">
                {{ title }}
            </h1>
            <p v-if="lead" class="mt-3 text-sm sm:text-base text-white/80 leading-relaxed max-w-2xl">{{ lead }}</p>
            <div v-if="$slots.actions" class="mt-6 flex flex-wrap gap-3">
                <slot name="actions" />
            </div>
            <slot />
        </div>
    </section>
</template>
