<script setup>
/**
 * 503 Service Unavailable / Maintenance Page
 */
import { ref, onMounted, onUnmounted, computed } from 'vue';

const isVisible = ref(false);
const currentTime = ref('');
const progress = ref(0);
let progressInterval = null;

onMounted(() => {
  isVisible.value = true;
  const updateTime = () => {
    const now = new Date();
    currentTime.value = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  };
  updateTime();
  setInterval(updateTime, 1000);

  // Simulated progress animation
  progressInterval = setInterval(() => {
    if (progress.value < 92) {
      progress.value += Math.random() * 3;
    }
  }, 2000);
});

onUnmounted(() => {
  if (progressInterval) clearInterval(progressInterval);
});

const progressWidth = computed(() => Math.min(progress.value, 92).toFixed(0) + '%');
const retry = () => window.location.reload();
</script>

<template>
  <div class="fixed inset-0 z-50 overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950">
    <!-- Background Orbs -->
    <div class="absolute inset-0 overflow-hidden">
      <div class="absolute top-0 left-1/4 w-96 h-96 bg-blue-500/20 rounded-full blur-3xl animate-pulse"></div>
      <div class="absolute bottom-0 right-1/4 w-96 h-96 bg-cyan-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s"></div>
      <div class="absolute top-1/2 left-1/2 w-64 h-64 bg-teal-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s"></div>
    </div>

    <!-- Floating Particles -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
      <div class="particle particle-blue" v-for="i in 9" :key="i" :style="{ left: (i * 10) + '%', animationDelay: (i * 0.5) + 's' }"></div>
    </div>

    <!-- Subtle Grid -->
    <div class="absolute inset-0 opacity-[0.03]">
      <div class="w-full h-full" style="background-image: linear-gradient(rgba(59, 130, 246, 0.3) 1px, transparent 1px), linear-gradient(90deg, rgba(59, 130, 246, 0.3) 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    <!-- Main Content -->
    <div class="relative z-10 h-full flex items-center justify-center px-4">
      <div class="w-full max-w-md transition-all duration-1000" :class="isVisible ? 'opacity-100 scale-100' : 'opacity-0 scale-95'">
        <div class="relative">
          <!-- Glow -->
          <div class="absolute -inset-1 bg-gradient-to-r from-blue-500/20 via-cyan-500/20 to-blue-500/20 rounded-3xl blur-xl animate-pulse"></div>
          
          <!-- Card -->
          <div class="relative bg-slate-900/90 backdrop-blur-2xl border border-slate-800/50 rounded-3xl p-8 shadow-2xl overflow-hidden">
            <div class="absolute inset-0 pointer-events-none"><div class="scanline"></div></div>

            <!-- Icon & Badge -->
            <div class="flex items-center justify-between mb-6 relative z-10">
              <div class="flex items-center gap-3">
                <div class="relative">
                  <div class="absolute inset-0 bg-blue-500/30 blur-lg rounded-lg animate-pulse"></div>
                  <div class="relative bg-gradient-to-br from-blue-500 to-cyan-600 p-2.5 rounded-lg transform hover:scale-110 transition-transform duration-300">
                    <svg class="w-5 h-5 text-white animate-spin-slow" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                  </div>
                </div>
                <span class="text-blue-400 font-mono text-xs font-semibold tracking-wider">MAINTENANCE</span>
              </div>
              <div class="flex gap-1.5">
                <div class="w-2 h-2 bg-blue-500 rounded-full animate-pulse"></div>
                <div class="w-2 h-2 bg-yellow-500 rounded-full animate-pulse" style="animation-delay: 0.5s"></div>
                <div class="w-2 h-2 bg-slate-700 rounded-full"></div>
              </div>
            </div>

            <!-- 503 Number -->
            <div class="text-center mb-6 relative z-10">
              <h1 class="text-7xl font-black text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-cyan-400 to-blue-400 leading-none select-none" style="filter: drop-shadow(0 0 20px rgba(59, 130, 246, 0.4))">
                503
              </h1>
            </div>

            <!-- Message -->
            <div class="text-center mb-6 relative z-10">
              <h2 class="text-xl font-bold text-white mb-2">Sedang Dalam Pemeliharaan</h2>
              <p class="text-sm text-gray-400 leading-relaxed">
                Kami sedang melakukan peningkatan sistem untuk pengalaman yang lebih baik. Silakan kembali beberapa saat lagi.
              </p>
            </div>

            <!-- Progress Bar -->
            <div class="mb-6 relative z-10">
              <div class="flex items-center justify-between mb-2">
                <span class="text-xs text-blue-400 font-mono">Progress</span>
                <span class="text-xs text-gray-400 font-mono">{{ progressWidth }}</span>
              </div>
              <div class="h-2 bg-slate-800 rounded-full overflow-hidden">
                <div class="h-full bg-gradient-to-r from-blue-500 to-cyan-500 rounded-full transition-all duration-1000 ease-out" :style="{ width: progressWidth }"></div>
              </div>
            </div>

            <!-- Terminal Output -->
            <div class="bg-slate-950/50 border border-slate-800 rounded-xl p-4 mb-6 font-mono text-xs relative z-10">
              <div class="flex items-center gap-2 mb-2">
                <div class="w-2 h-2 bg-blue-500 rounded-full animate-pulse"></div>
                <span class="text-blue-400">maintenance</span>
              </div>
              <div class="space-y-1 text-gray-500">
                <p><span class="text-blue-400">⟳</span> System upgrade in progress</p>
                <p><span class="text-cyan-400">ℹ</span> Status: 503 Service Unavailable</p>
                <p><span class="text-emerald-400">✓</span> Your data is safe</p>
              </div>
            </div>

            <!-- Action Button -->
            <div class="relative z-10">
              <button @click="retry" class="w-full py-3 px-4 bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600 text-white font-medium rounded-xl text-sm text-center transition-all duration-300 hover:scale-[1.02] hover:shadow-lg hover:shadow-blue-500/20">
                🔄 Coba Lagi
              </button>
            </div>

            <!-- Footer -->
            <div class="mt-6 pt-4 border-t border-slate-800/50 text-center relative z-10">
              <p class="text-xs text-gray-600 font-mono">{{ currentTime }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
@keyframes scan { 0% { transform: translateY(-100%); } 100% { transform: translateY(100%); } }
.scanline { position: absolute; width: 100%; height: 2px; background: linear-gradient(transparent, rgba(59, 130, 246, 0.3), transparent); animation: scan 8s linear infinite; opacity: 0.3; }
@keyframes float { 0%, 100% { transform: translateY(0) translateX(0); opacity: 0; } 10% { opacity: 0.3; } 50% { transform: translateY(-100vh) translateX(20px); opacity: 0.5; } 90% { opacity: 0.3; } }
.particle-blue { position: absolute; bottom: -10px; width: 3px; height: 3px; background: rgba(59, 130, 246, 0.5); border-radius: 50%; animation: float 10s infinite; box-shadow: 0 0 10px rgba(59, 130, 246, 0.5); }
@keyframes spin-slow { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
.animate-spin-slow { animation: spin-slow 4s linear infinite; }
</style>
