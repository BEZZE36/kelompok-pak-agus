<script setup>
/**
 * 500 Internal Server Error Page
 */
import { ref, onMounted } from 'vue';

const glitchActive = ref(false);
const isVisible = ref(false);
const currentTime = ref('');

onMounted(() => {
  isVisible.value = true;
  const updateTime = () => {
    const now = new Date();
    currentTime.value = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  };
  updateTime();
  setInterval(updateTime, 1000);
  setInterval(() => {
    glitchActive.value = true;
    setTimeout(() => { glitchActive.value = false; }, 200);
  }, 3000);
});

const retry = () => window.location.reload();
const goHome = () => window.location.href = '/';
</script>

<template>
  <div class="fixed inset-0 z-50 overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950">
    <!-- Background Orbs -->
    <div class="absolute inset-0 overflow-hidden">
      <div class="absolute top-0 left-1/4 w-96 h-96 bg-purple-500/20 rounded-full blur-3xl animate-pulse"></div>
      <div class="absolute bottom-0 right-1/4 w-96 h-96 bg-pink-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s"></div>
      <div class="absolute top-1/2 left-1/2 w-64 h-64 bg-violet-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s"></div>
    </div>

    <!-- Floating Particles -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
      <div class="particle particle-purple" v-for="i in 9" :key="i" :style="{ left: (i * 10) + '%', animationDelay: (i * 0.5) + 's' }"></div>
    </div>

    <!-- Subtle Grid -->
    <div class="absolute inset-0 opacity-[0.03]">
      <div class="w-full h-full" style="background-image: linear-gradient(rgba(168, 85, 247, 0.3) 1px, transparent 1px), linear-gradient(90deg, rgba(168, 85, 247, 0.3) 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    <!-- Main Content -->
    <div class="relative z-10 h-full flex items-center justify-center px-4">
      <div class="w-full max-w-md transition-all duration-1000" :class="isVisible ? 'opacity-100 scale-100' : 'opacity-0 scale-95'">
        <div class="relative">
          <!-- Glow -->
          <div class="absolute -inset-1 bg-gradient-to-r from-purple-500/20 via-pink-500/20 to-purple-500/20 rounded-3xl blur-xl animate-pulse"></div>
          
          <!-- Card -->
          <div class="relative bg-slate-900/90 backdrop-blur-2xl border border-slate-800/50 rounded-3xl p-8 shadow-2xl overflow-hidden">
            <div class="absolute inset-0 pointer-events-none"><div class="scanline"></div></div>

            <!-- Icon & Badge -->
            <div class="flex items-center justify-between mb-6 relative z-10">
              <div class="flex items-center gap-3">
                <div class="relative">
                  <div class="absolute inset-0 bg-purple-500/30 blur-lg rounded-lg animate-pulse"></div>
                  <div class="relative bg-gradient-to-br from-purple-500 to-pink-600 p-2.5 rounded-lg transform hover:scale-110 transition-transform duration-300">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                  </div>
                </div>
                <span class="text-purple-400 font-mono text-xs font-semibold tracking-wider">ERROR 500</span>
              </div>
              <div class="flex gap-1.5">
                <div class="w-2 h-2 bg-purple-500 rounded-full animate-pulse"></div>
                <div class="w-2 h-2 bg-slate-700 rounded-full"></div>
                <div class="w-2 h-2 bg-slate-700 rounded-full"></div>
              </div>
            </div>

            <!-- 500 Number -->
            <div class="text-center mb-6 relative z-10">
              <h1 
                class="text-7xl font-black text-transparent bg-clip-text bg-gradient-to-r from-purple-400 via-pink-400 to-purple-400 leading-none select-none transition-all duration-100"
                :class="glitchActive ? 'translate-x-0.5' : ''"
                :style="{
                  filter: glitchActive 
                    ? 'drop-shadow(2px 2px 0 rgba(168, 85, 247, 0.5)) drop-shadow(-2px -2px 0 rgba(236, 72, 153, 0.5))'
                    : 'drop-shadow(0 0 20px rgba(168, 85, 247, 0.4))'
                }"
              >
                500
              </h1>
            </div>

            <!-- Message -->
            <div class="text-center mb-6 relative z-10">
              <h2 class="text-xl font-bold text-white mb-2">Terjadi Kesalahan Server</h2>
              <p class="text-sm text-gray-400 leading-relaxed">
                Maaf, terjadi kesalahan pada server kami. Tim kami sedang bekerja untuk memperbaikinya.
              </p>
            </div>

            <!-- Terminal Output -->
            <div class="bg-slate-950/50 border border-slate-800 rounded-xl p-4 mb-6 font-mono text-xs relative z-10">
              <div class="flex items-center gap-2 mb-2">
                <div class="w-2 h-2 bg-purple-500 rounded-full animate-pulse"></div>
                <span class="text-purple-400">system</span>
              </div>
              <div class="space-y-1 text-gray-500">
                <p><span class="text-red-400">✗</span> Internal server error</p>
                <p><span class="text-blue-400">ℹ</span> Status: 500</p>
                <p><span class="text-yellow-400">⚠</span> Please try again later</p>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3 relative z-10">
              <button @click="retry" class="flex-1 py-3 px-4 bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700/50 text-gray-300 font-medium rounded-xl text-sm transition-all duration-300 hover:scale-[1.02]">
                🔄 Coba Lagi
              </button>
              <button @click="goHome" class="flex-1 py-3 px-4 bg-gradient-to-r from-purple-500 to-pink-500 hover:from-purple-600 hover:to-pink-600 text-white font-medium rounded-xl text-sm text-center transition-all duration-300 hover:scale-[1.02] hover:shadow-lg hover:shadow-purple-500/20">
                Halaman Utama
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
.scanline { position: absolute; width: 100%; height: 2px; background: linear-gradient(transparent, rgba(168, 85, 247, 0.3), transparent); animation: scan 8s linear infinite; opacity: 0.3; }
@keyframes float { 0%, 100% { transform: translateY(0) translateX(0); opacity: 0; } 10% { opacity: 0.3; } 50% { transform: translateY(-100vh) translateX(20px); opacity: 0.5; } 90% { opacity: 0.3; } }
.particle-purple { position: absolute; bottom: -10px; width: 3px; height: 3px; background: rgba(168, 85, 247, 0.5); border-radius: 50%; animation: float 10s infinite; box-shadow: 0 0 10px rgba(168, 85, 247, 0.5); }
</style>
