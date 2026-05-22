<template>
  <div class="min-h-screen bg-gray-50 flex flex-col md:flex-row pb-16 md:pb-0">
    <UnitPemohonSidebar />
    
    <div class="flex-1 flex flex-col min-w-0">
      <UnitPemohonNavbar />
      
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
        <router-link to="/unit-pemohon/dashboard" custom v-slot="{ isActive, navigate }">
          <a @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="text-[10px] font-medium">Dashboard</span>
          </a>
        </router-link>
        <router-link to="/unit-pemohon/ajukan-pengadaan" custom v-slot="{ isActive, navigate }">
          <a @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span class="text-[10px] font-medium">Ajukan</span>
          </a>
        </router-link>
        <router-link to="/unit-pemohon/status-pengajuan" custom v-slot="{ isActive, navigate }">
          <a @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="text-[10px] font-medium">Status</span>
          </a>
        </router-link>
        <router-link to="/unit-pemohon/status-distribusi" custom v-slot="{ isActive, navigate }">
          <a @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            <span class="text-[10px] font-medium">Distribusi</span>
          </a>
        </router-link>
      </div>
    </nav>
  </div>
</template>

<script setup>
import UnitPemohonSidebar from './UnitPemohonSidebar.vue';
import UnitPemohonNavbar from './UnitPemohonNavbar.vue';
</script>

<style scoped>
.pb-safe {
  padding-bottom: env(safe-area-inset-bottom);
}
</style>
