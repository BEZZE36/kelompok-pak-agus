<script setup>
import { usePageLoading } from '@/composables/usePageLoading';

const { state, retry } = usePageLoading();
const reload = () => window.location.assign(window.location.href);
</script>

<template>
    <!-- Full Screen Branded Splash Screen on All Page Transitions -->
    <Transition name="splash-fade">
        <div
            v-if="state.isLoading"
            class="tnll-splash"
            role="status"
            aria-live="polite"
            :aria-label="state.error || state.message"
        >
            <!-- Ambient glow layers -->
            <div class="tnll-splash__ambient" aria-hidden="true">
                <div class="tnll-splash__orb tnll-splash__orb--1"></div>
                <div class="tnll-splash__orb tnll-splash__orb--2"></div>
                <div class="tnll-splash__orb tnll-splash__orb--3"></div>
            </div>

            <!-- Floating particles -->
            <div class="tnll-splash__particles" aria-hidden="true">
                <span v-for="n in 12" :key="n" :class="`tnll-splash__particle tnll-splash__particle--${n}`"></span>
            </div>

            <div class="tnll-splash__content">
                <!-- Logo with glowing rings -->
                <div class="tnll-splash__logo-wrap">
                    <div class="tnll-splash__ring"></div>
                    <div class="tnll-splash__ring tnll-splash__ring--2"></div>
                    <img
                        src="/assets/tnll-logo.webp"
                        alt="Taman Nasional Lore Lindu"
                        class="tnll-splash__logo"
                        width="140"
                        height="140"
                    >
                </div>

                <div class="tnll-splash__copy">
                    <p class="tnll-splash__title">
                        <span class="tnll-splash__title-main">Taman Nasional</span>
                        <span class="tnll-splash__title-accent">Lore Lindu</span>
                    </p>
                    <p class="tnll-splash__message">{{ state.error || state.message }}</p>
                </div>

                <template v-if="!state.error">
                    <div class="tnll-splash__track" aria-hidden="true">
                        <span class="tnll-splash__track-fill" :style="{ width: `${state.progress}%` }"></span>
                        <span class="tnll-splash__track-glow" :style="{ left: `${state.progress}%` }"></span>
                    </div>
                    <p class="tnll-splash__progress">{{ Math.round(state.progress) }}%</p>
                </template>

                <div v-else class="tnll-splash__actions">
                    <button type="button" class="tnll-splash__button tnll-splash__button--primary" @click="retry">
                        Coba Lagi
                    </button>
                    <button type="button" class="tnll-splash__button" @click="reload">
                        Muat Ulang
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.tnll-splash {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: grid;
    place-items: center;
    overflow: hidden;
    background: radial-gradient(ellipse 120% 90% at 50% 40%, #0a2922, #04120f 60%, #020a07);
    color: #f4fbf7;
}

/* ── Ambient orbs ── */
.tnll-splash__ambient {
    position: absolute;
    inset: 0;
    pointer-events: none;
}

.tnll-splash__orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(80px);
    opacity: 0;
    animation: orb-pulse 4s ease-in-out infinite;
}

.tnll-splash__orb--1 {
    width: 340px; height: 340px;
    top: 15%; left: 25%;
    background: radial-gradient(circle, rgba(16, 185, 129, .25), transparent 70%);
    animation-delay: 0s;
}
.tnll-splash__orb--2 {
    width: 280px; height: 280px;
    bottom: 20%; right: 20%;
    background: radial-gradient(circle, rgba(6, 182, 212, .2), transparent 70%);
    animation-delay: 1.3s;
}
.tnll-splash__orb--3 {
    width: 220px; height: 220px;
    top: 50%; left: 55%;
    background: radial-gradient(circle, rgba(52, 211, 153, .18), transparent 70%);
    animation-delay: 2.6s;
}

/* ── Floating particles ── */
.tnll-splash__particles {
    position: absolute;
    inset: 0;
    pointer-events: none;
}

.tnll-splash__particle {
    position: absolute;
    width: 3px; height: 3px;
    border-radius: 50%;
    background: rgba(52, 211, 153, .45);
    animation: particle-float 6s ease-in-out infinite;
}

.tnll-splash__particle--1  { left: 12%; top: 80%; animation-delay: 0s; animation-duration: 7s; }
.tnll-splash__particle--2  { left: 28%; top: 85%; animation-delay: .8s; animation-duration: 5.5s; }
.tnll-splash__particle--3  { left: 45%; top: 78%; animation-delay: 1.4s; animation-duration: 6.2s; }
.tnll-splash__particle--4  { left: 62%; top: 82%; animation-delay: .3s; animation-duration: 7.5s; }
.tnll-splash__particle--5  { left: 78%; top: 76%; animation-delay: 2.1s; animation-duration: 5.8s; }
.tnll-splash__particle--6  { left: 88%; top: 88%; animation-delay: 1.7s; animation-duration: 6.8s; }
.tnll-splash__particle--7  { left: 18%; top: 90%; animation-delay: 2.5s; animation-duration: 8s; width: 2px; height: 2px; }
.tnll-splash__particle--8  { left: 35%; top: 72%; animation-delay: 3.2s; animation-duration: 5.2s; width: 2px; height: 2px; }
.tnll-splash__particle--9  { left: 52%; top: 92%; animation-delay: .6s; animation-duration: 6.5s; width: 4px; height: 4px; opacity: .3; }
.tnll-splash__particle--10 { left: 70%; top: 70%; animation-delay: 1.1s; animation-duration: 7.2s; width: 2px; height: 2px; }
.tnll-splash__particle--11 { left: 8%;  top: 65%; animation-delay: 3.8s; animation-duration: 6s; }
.tnll-splash__particle--12 { left: 92%; top: 60%; animation-delay: 2.9s; animation-duration: 5s; width: 2px; height: 2px; }

/* ── Content ── */
.tnll-splash__content {
    position: relative;
    display: flex;
    width: min(88vw, 380px);
    flex-direction: column;
    align-items: center;
    text-align: center;
}

/* ── Logo with ring ── */
.tnll-splash__logo-wrap {
    position: relative;
    width: clamp(130px, 30vw, 164px);
    height: clamp(130px, 30vw, 164px);
    display: grid;
    place-items: center;
}

.tnll-splash__ring {
    position: absolute;
    inset: -8px;
    border-radius: 50%;
    border: 2px solid transparent;
    border-top-color: rgba(52, 211, 153, .6);
    border-right-color: rgba(52, 211, 153, .2);
    animation: ring-spin 2.2s linear infinite;
}

.tnll-splash__ring--2 {
    inset: -16px;
    border-top-color: rgba(6, 182, 212, .3);
    border-right-color: transparent;
    border-left-color: rgba(6, 182, 212, .15);
    animation: ring-spin 3.5s linear infinite reverse;
}

.tnll-splash__logo {
    width: 78%;
    height: auto;
    object-fit: contain;
    filter: drop-shadow(0 0 28px rgba(16, 185, 129, .28));
    animation: logo-breathe 2.4s cubic-bezier(.4, 0, .6, 1) infinite;
}

/* ── Copy ── */
.tnll-splash__copy {
    margin-top: 28px;
}
.tnll-splash__title {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.tnll-splash__title-main {
    font-size: .92rem;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: rgba(244, 251, 247, .7);
}
.tnll-splash__title-accent {
    font-size: 1.22rem;
    font-weight: 800;
    letter-spacing: -.015em;
    background: linear-gradient(135deg, #34d399, #06b6d4);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.tnll-splash__message {
    margin: 10px 0 0;
    color: #7fa597;
    font-size: .82rem;
    line-height: 1.55;
    animation: text-fade 1.8s ease-in-out infinite alternate;
}

/* ── Progress track ── */
.tnll-splash__track {
    position: relative;
    width: 100%;
    height: 3px;
    margin-top: 28px;
    overflow: visible;
    border-radius: 999px;
    background: rgba(255,255,255,.08);
}

.tnll-splash__track-fill {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #10b981, #06b6d4, #34d399);
    background-size: 200% 100%;
    animation: shimmer 2s linear infinite;
    transition: width .2s ease-out;
}

.tnll-splash__track-glow {
    position: absolute;
    top: 50%;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(52, 211, 153, .5), transparent 70%);
    transform: translate(-50%, -50%);
    transition: left .2s ease-out;
    pointer-events: none;
}

.tnll-splash__progress {
    margin: 10px 0 0;
    color: rgba(127, 165, 151, .7);
    font-size: .72rem;
    font-variant-numeric: tabular-nums;
    letter-spacing: .05em;
}

/* ── Error actions ── */
.tnll-splash__actions { display: flex; gap: 10px; margin-top: 28px; }
.tnll-splash__button {
    min-height: 42px;
    padding: 0 20px;
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 12px;
    color: #f4fbf7;
    background: rgba(255,255,255,.05);
    font-size: .82rem;
    font-weight: 700;
    backdrop-filter: blur(8px);
    transition: all .2s ease;
}
.tnll-splash__button:hover { background: rgba(255,255,255,.1); border-color: rgba(255,255,255,.25); }
.tnll-splash__button--primary {
    border-color: rgba(16, 185, 129, .6);
    background: linear-gradient(135deg, rgba(16, 185, 129, .2), rgba(6, 182, 212, .15));
    color: #34d399;
}
.tnll-splash__button--primary:hover {
    background: linear-gradient(135deg, rgba(16, 185, 129, .35), rgba(6, 182, 212, .25));
}

/* ── Transitions ── */
.splash-fade-leave-active { transition: opacity .35s ease, transform .35s ease; }
.splash-fade-leave-to { opacity: 0; transform: scale(1.02); }

/* ── Keyframes ── */
@keyframes orb-pulse {
    0%, 100% { opacity: 0; transform: scale(.9); }
    50% { opacity: 1; transform: scale(1.1); }
}

@keyframes particle-float {
    0% { transform: translateY(0) translateX(0); opacity: 0; }
    15% { opacity: .7; }
    85% { opacity: .7; }
    100% { transform: translateY(-120px) translateX(15px); opacity: 0; }
}

@keyframes ring-spin { to { transform: rotate(360deg); } }

@keyframes logo-breathe {
    0%, 100% { transform: scale(.97); filter: drop-shadow(0 0 28px rgba(16, 185, 129, .28)); }
    50% { transform: scale(1.02); filter: drop-shadow(0 0 40px rgba(16, 185, 129, .45)); }
}

@keyframes shimmer {
    to { background-position: -200% 0; }
}

@keyframes text-fade {
    from { opacity: .55; }
    to { opacity: 1; }
}

/* ── Slim Top Loader for Navigations ── */
.tnll-top-loader {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    z-index: 99999;
    pointer-events: none;
    background: transparent;
}

.tnll-top-loader__bar {
    height: 100%;
    background: linear-gradient(90deg, #10b981, #06b6d4, #34d399);
    transition: width 0.15s ease-out;
    position: relative;
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.7), 0 0 5px rgba(6, 182, 212, 0.5);
}

.tnll-top-loader__glow {
    position: absolute;
    right: 0;
    top: -2px;
    width: 20px;
    height: 7px;
    background: #34d399;
    border-radius: 50%;
    filter: blur(3px);
    opacity: 0.8;
}

@media (prefers-reduced-motion: reduce) {
    .tnll-splash__logo,
    .tnll-splash__ring,
    .tnll-splash__ring--2,
    .tnll-splash__orb,
    .tnll-splash__particle,
    .tnll-splash__message,
    .tnll-splash__track-fill { animation: none; }
    .splash-fade-leave-active { transition-duration: .01ms; }
}
</style>
