<template>
  <div class="min-h-screen bg-gray-50 flex flex-col md:flex-row pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0">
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
    <nav aria-label="Navigasi Unit Pemohon" class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 shadow-[0_-2px_10px_rgba(0,0,0,0.05)] z-30 pb-safe">
      <div class="grid grid-cols-5 items-center h-16 px-2">
        <router-link to="/unit-pemohon/status-pengajuan" custom v-slot="{ href, isActive, navigate }">
          <a :href="href" :aria-current="isActive ? 'page' : undefined" @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="text-[10px] font-medium">Status</span>
          </a>
        </router-link>
        <router-link to="/unit-pemohon/status-distribusi" custom v-slot="{ href, isActive, navigate }">
          <a :href="href" :aria-current="isActive ? 'page' : undefined" @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            <span class="text-[10px] font-medium">Distribusi</span>
          </a>
        </router-link>
        <router-link to="/unit-pemohon/ajukan-pengadaan" custom v-slot="{ href, isActive, navigate }">
          <a :href="href" :aria-current="isActive ? 'page' : undefined" @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <span class="relative w-6 h-6">
              <span class="absolute bottom-0 left-1/2 -translate-x-1/2 flex items-center justify-center w-12 h-12 rounded-full border-4 border-white bg-[#2F6B3F] text-white shadow-md">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
              </span>
            </span>
            <span class="text-[10px] font-medium">Ajukan</span>
          </a>
        </router-link>
        <router-link to="/unit-pemohon/riwayat-pengajuan" custom v-slot="{ href, isActive, navigate }">
          <a :href="href" :aria-current="isActive ? 'page' : undefined" @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="text-[10px] font-medium">Riwayat</span>
          </a>
        </router-link>
        <router-link to="/unit-pemohon/pengaturan" custom v-slot="{ href, isActive, navigate }">
          <a :href="href" :aria-current="isActive ? 'page' : undefined" @click="navigate" :class="['flex flex-col items-center justify-center w-full h-full space-y-1', isActive ? 'text-[#2F6B3F]' : 'text-gray-400']">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8a4 4 0 100 8 4 4 0 000-8zm8.2 4a8.2 8.2 0 01-.1 1.3l1.5 1.2-1.5 2.6-1.8-.7a8 8 0 01-2.2 1.3l-.3 1.9h-3l-.3-1.9a8 8 0 01-2.2-1.3l-1.8.7L7 16.5l1.5-1.2a8.2 8.2 0 010-2.6L7 11.5l1.5-2.6 1.8.7a8 8 0 012.2-1.3l.3-1.9h3l.3 1.9a8 8 0 012.2 1.3l1.8-.7 1.5 2.6-1.5 1.2c.1.4.1.8.1 1.3z"/></svg>
            <span class="text-[10px] font-medium">Pengaturan</span>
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
