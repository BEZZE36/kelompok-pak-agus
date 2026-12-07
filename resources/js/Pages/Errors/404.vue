<script setup>
/**
 * 404 Not Found Page - Enhanced Design
 */
import { RouterLink } from 'vue-router';
import { ref, onMounted } from 'vue';

const glitchActive = ref(false);
const isVisible = ref(false);
const currentTime = ref('');

onMounted(() => {
  isVisible.value = true;
  
  // Update time
  const updateTime = () => {
    const now = new Date();
    currentTime.value = now.toLocaleTimeString('id-ID', { 
      hour: '2-digit', 
      minute: '2-digit', 
      second: '2-digit' 
    });
  };
  updateTime();
  setInterval(updateTime, 1000);
  
  // Glitch effect
  setInterval(() => {
    glitchActive.value = true;
    setTimeout(() => {
      glitchActive.value = false;
    }, 200);
  }, 3000);
});
</script>

<template>
  <div class="fixed inset-0 z-50 overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950">
    <!-- Animated Background Gradient Orbs -->
    <div class="absolute inset-0 overflow-hidden">
      <div class="absolute top-0 left-1/4 w-96 h-96 bg-red-500/20 rounded-full blur-3xl animate-pulse"></div>
      <div class="absolute bottom-0 right-1/4 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s"></div>
      <div class="absolute top-1/2 left-1/2 w-64 h-64 bg-orange-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s"></div>
    </div>

    <!-- Floating Particles -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
      <div class="particle" style="left: 10%; animation-delay: 0s;"></div>
      <div class="particle" style="left: 20%; animation-delay: 2s;"></div>
      <div class="particle" style="left: 30%; animation-delay: 4s;"></div>
      <div class="particle" style="left: 40%; animation-delay: 1s;"></div>
      <div class="particle" style="left: 50%; animation-delay: 3s;"></div>
      <div class="particle" style="left: 60%; animation-delay: 5s;"></div>
      <div class="particle" style="left: 70%; animation-delay: 2.5s;"></div>
      <div class="particle" style="left: 80%; animation-delay: 4.5s;"></div>
      <div class="particle" style="left: 90%; animation-delay: 1.5s;"></div>
    </div>

    <!-- Subtle Grid -->
    <div class="absolute inset-0 opacity-[0.03]">
      <div class="w-full h-full" style="background-image: linear-gradient(rgba(16, 185, 129, 0.3) 1px, transparent 1px), linear-gradient(90deg, rgba(16, 185, 129, 0.3) 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    <!-- Main Content -->
    <div class="relative z-10 h-full flex items-center justify-center px-4">
      <div 
        class="w-full max-w-md transition-all duration-1000"
        :class="isVisible ? 'opacity-100 scale-100' : 'opacity-0 scale-95'"
      >
        <!-- Compact Error Card -->
        <div class="relative">
          <!-- Glow Effect -->
          <div class="absolute -inset-1 bg-gradient-to-r from-red-500/20 via-orange-500/20 to-red-500/20 rounded-3xl blur-xl animate-pulse"></div>
          
          <!-- Main Card -->
          <div class="relative bg-slate-900/90 backdrop-blur-2xl border border-slate-800/50 rounded-3xl p-8 shadow-2xl overflow-hidden">
            <!-- Scan line effect -->
            <div class="absolute inset-0 pointer-events-none">
              <div class="scanline"></div>
            </div>

            <!-- Icon & Badge -->
            <div class="flex items-center justify-between mb-6 relative z-10">
              <div class="flex items-center gap-3">
                <div class="relative">
                  <div class="absolute inset-0 bg-red-500/30 blur-lg rounded-lg animate-pulse"></div>
                  <div class="relative bg-gradient-to-br from-red-500 to-red-600 p-2.5 rounded-lg transform hover:scale-110 transition-transform duration-300">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                  </div>
                </div>
                <span class="text-red-400 font-mono text-xs font-semibold tracking-wider">ERROR 404</span>
              </div>
              <div class="flex gap-1.5">
                <div class="w-2 h-2 bg-red-500 rounded-full animate-pulse"></div>
                <div class="w-2 h-2 bg-slate-700 rounded-full hover:bg-yellow-500 transition-colors duration-300 cursor-pointer"></div>
                <div class="w-2 h-2 bg-slate-700 rounded-full hover:bg-emerald-500 transition-colors duration-300 cursor-pointer"></div>
              </div>
            </div>

            <!-- 404 Number -->
            <div class="text-center mb-6 relative z-10">
              <h1 
                class="text-7xl font-black text-transparent bg-clip-text bg-gradient-to-r from-red-400 via-orange-400 to-red-400 leading-none select-none transition-all duration-100"
                :class="glitchActive ? 'translate-x-0.5' : ''"
                :style="{
                  filter: glitchActive 
                    ? 'drop-shadow(2px 2px 0 rgba(239, 68, 68, 0.5)) drop-shadow(-2px -2px 0 rgba(59, 130, 246, 0.5))'
                    : 'drop-shadow(0 0 20px rgba(239, 68, 68, 0.4))'
                }"
              >
                404
              </h1>
            </div>

            <!-- Message -->
            <div class="text-center mb-6 relative z-10">
              <h2 class="text-xl font-bold text-white mb-2">
                Halaman Tidak Ditemukan
              </h2>
              <p class="text-sm text-gray-400 leading-relaxed">
                Maaf, halaman yang Anda cari tidak ditemukan atau telah dipindahkan.
              </p>
            </div>

            <!-- Terminal Output with typing effect -->
            <div class="bg-slate-950/50 border border-slate-800 rounded-xl p-4 mb-6 font-mono text-xs relative z-10 hover:border-slate-700 transition-colors duration-300">
              <div class="flex items-center gap-2 mb-2">
                <div class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></div>
                <span class="text-emerald-400">system</span>
              </div>
              <div class="space-y-1 text-gray-500">
                <p class="hover:text-gray-400 transition-colors duration-300"><span class="text-red-400">✗</span> Page not found</p>
                <p class="hover:text-gray-400 transition-colors duration-300"><span class="text-blue-400">ℹ</span> Status: 404</p>
                <p class="hover:text-gray-400 transition-colors duration-300"><span class="text-yellow-400">⚠</span> URL does not exist</p>
              </div>
            </div>



            <!-- Footer -->
            <div class="mt-6 pt-4 border-t border-slate-800/50 text-center relative z-10">
              <p class="text-xs text-gray-600 font-mono">
                {{ currentTime }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Scanline effect */
@keyframes scan {
  0% { transform: translateY(-100%); }
  100% { transform: translateY(100%); }
}

.scanline {
  position: absolute;
  width: 100%;
  height: 2px;
  background: linear-gradient(transparent, rgba(16, 185, 129, 0.3), transparent);
  animation: scan 8s linear infinite;
  opacity: 0.3;
}

/* Floating particles */
@keyframes float {
  0%, 100% { 
    transform: translateY(0px) translateX(0px);
    opacity: 0;
  }
  10% {
    opacity: 0.3;
  }
  50% { 
    transform: translateY(-100vh) translateX(20px);
    opacity: 0.5;
  }
  90% {
    opacity: 0.3;
  }
}

.particle {
  position: absolute;
  bottom: -10px;
  width: 3px;
  height: 3px;
  background: rgba(16, 185, 129, 0.5);
  border-radius: 50%;
  animation: float 10s infinite;
  box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
}

/* Smooth animations */
@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.95); }
  to { opacity: 1; transform: scale(1); }
}
</style>
