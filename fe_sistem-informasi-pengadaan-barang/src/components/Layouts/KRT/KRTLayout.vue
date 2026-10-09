<template>
  <div class="min-h-screen bg-gray-50 flex flex-col md:flex-row pb-16 md:pb-0">
    <KRTSidebar />
    
    <div class="flex-1 flex flex-col min-w-0">
      <KRTNavbar />
      
      <!-- Main Content Area -->
      <main class="flex-1 p-4 md:p-6 overflow-y-auto">
        <div class="max-w-6xl mx-auto w-full">
          <router-view />
        </div>
      </main>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 shadow-[0_-2px_10px_rgba(0,0,0,0.05)] z-30">
      <div class="flex justify-around items-center h-16 px-2 pb-safe">
        <router-link to="/krt/laporan-masuk" custom v-slot="{ isActive, navigate }">
          <a @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="text-[10px] font-medium">Masuk</span>
          </a>
        </router-link>
        <router-link to="/krt/riwayat-verifikasi" custom v-slot="{ isActive, navigate }">
          <a @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="text-[10px] font-medium">Riwayat</span>
          </a>
        </router-link>
        <router-link to="/krt/pengaturan" custom v-slot="{ isActive, navigate }">
          <a @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15.5a3.5 3.5 0 100-7 3.5 3.5 0 000 7zm7.4-3.5a7.5 7.5 0 00-.1-1.3l1.6-1.2-1.6-2.8-1.9.8a7.6 7.6 0 00-1.2-.7L16 4h-3.2l-.3 2.1a7.6 7.6 0 00-1.2.7l-1.9-.8-1.6 2.8 1.6 1.2a7.5 7.5 0 000 2.6l-1.6 1.2 1.6 2.8 1.9-.8a7.6 7.6 0 001.2.7l.3 2.1H16l.3-2.1a7.6 7.6 0 001.2-.7l1.9.8 1.6-2.8-1.6-1.2a7.5 7.5 0 00.1-1.3z"/></svg>
            <span class="text-[10px] font-medium">Pengaturan</span>
          </a>
        </router-link>
      </div>
    </nav>
  </div>
</template>

<script setup>
import KRTSidebar from './KRTSidebar.vue';
import KRTNavbar from './KRTNavbar.vue';
</script>

<style scoped>
.pb-safe {
  padding-bottom: env(safe-area-inset-bottom);
}
</style>
