<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowUp } from '@/components/Icons';

const showBackToTop = ref(false);

const scrollToTop = () => {
    const start = window.scrollY;
    const duration = 900;
    const t0 = performance.now();
    const ease = (t) => 1 - Math.pow(1 - t, 3);
    const step = (now) => {
        const p = Math.min((now - t0) / duration, 1);
        window.scrollTo(0, start * (1 - ease(p)));
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};

let ticking = false;
const handleScroll = () => {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
        showBackToTop.value = window.scrollY > 600;
        ticking = false;
    });
};

onMounted(() => window.addEventListener('scroll', handleScroll, { passive: true }));
onUnmounted(() => window.removeEventListener('scroll', handleScroll));
</script>

<template>
    <div class="footer-copyright pt-5 mt-6 border-t border-white/[0.06]">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-xs text-slate-500 text-center sm:text-left leading-relaxed">
                &copy; {{ new Date().getFullYear() }} <span class="font-semibold text-slate-300">TNLL Explore</span> · Hak cipta dilindungi. Dibuat di Sulawesi Tengah.
            </p>

            <div class="flex items-center gap-4 sm:gap-5">
                <RouterLink to="/privacy" class="text-xs text-slate-500 hover:text-white transition-colors relative after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-emerald-400 hover:after:w-full after:transition-all">Kebijakan Privasi</RouterLink>
                <span class="h-3 w-px bg-white/10 hidden sm:block"></span>
                <RouterLink to="/terms" class="text-xs text-slate-500 hover:text-white transition-colors relative after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-emerald-400 hover:after:w-full after:transition-all">Syarat & Ketentuan</RouterLink>

                <Transition enter-active-class="transition-all duration-300" enter-from-class="opacity-0 scale-90 translate-y-1" enter-to-class="opacity-100 scale-100 translate-y-0" leave-active-class="transition-all duration-200" leave-from-class="opacity-100 scale-100" leave-to-class="opacity-0 scale-90">
                    <button v-if="showBackToTop" @click="scrollToTop"
                        class="group ml-1 inline-flex items-center gap-1.5 pl-3 pr-3 py-1.5 rounded-full bg-white text-slate-900 text-xs font-semibold shadow-lg hover:bg-emerald-500 hover:text-white transition-colors" aria-label="Kembali ke atas">
                        <ArrowUp class="w-3.5 h-3.5 group-hover:-translate-y-0.5 transition-transform" />
                        Atas
                    </button>
                </Transition>
            </div>
        </div>
    </div>
</template>
