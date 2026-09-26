<template>
  <aside
    class="w-64 bg-gradient-to-b from-[#2F6B3F] to-[#1e4a2a] text-gray-300 flex flex-col sticky top-0 h-screen z-40 shadow-[2px_0_8px_rgba(0,0,0,0.15)] shrink-0 border-r border-[#15301c] hidden md:flex"
  >
    <!-- Header -->
    <div class="pt-5 pb-4 px-5 shrink-0">
      <div class="flex items-center mb-3">
        <div
          class="w-9 h-9 rounded bg-white p-1 flex items-center justify-center mr-3 shadow-sm shrink-0"
        >
          <img src="@/assets/logo-ukdw.svg" alt="Logo UKDW" class="w-full h-full object-contain" />
        </div>
        <div>
          <h1 class="text-white font-bold text-xs tracking-wide leading-tight">
            Universitas Kristen<br />Duta Wacana
          </h1>
        </div>
      </div>
      <div class="border-t border-[#F7C85C]/20 pt-3">
        <h2 class="text-[#F7C85C] font-semibold text-[10px] tracking-widest uppercase">
          Unit Pemohon
        </h2>
        <p class="text-[9px] text-gray-400 uppercase tracking-widest mt-0.5">
          Sistem Informasi Pengadaan
        </p>
      </div>
    </div>

    <!-- Divider -->
    <div
      class="h-px w-full bg-gradient-to-r from-transparent via-[#F7C85C]/30 to-transparent"
    ></div>

    <!-- Navigation Menu -->
    <div class="px-3 py-3 flex-1 overflow-y-auto space-y-4 custom-scrollbar">
      <!-- UTAMA -->
      <div>
        <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1 px-2">Utama</p>
        <nav class="space-y-0.5">
          <router-link to="/unit-pemohon/dashboard" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-gray-400 hover:bg-black/10 hover:text-gray-200',
              ]"
            >
              <svg
                class="w-3.5 h-3.5 mr-2.5 shrink-0"
                :class="isActive ? 'text-[#F7C85C]' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                />
              </svg>
              Home
            </a>
          </router-link>
          <router-link to="/unit-pemohon/ajukan-pengadaan" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-gray-400 hover:bg-black/10 hover:text-gray-200',
              ]"
            >
              <svg
                class="w-3.5 h-3.5 mr-2.5 shrink-0"
                :class="isActive ? 'text-[#F7C85C]' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 4v16m8-8H4"
                />
              </svg>
              Ajukan Pengadaan
            </a>
          </router-link>
        </nav>
      </div>

      <!-- PENGAJUAN -->
      <div>
        <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1 px-2">
          Pengajuan
        </p>
        <nav class="space-y-0.5">
          <router-link to="/unit-pemohon/status-pengajuan" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-gray-400 hover:bg-black/10 hover:text-gray-200',
              ]"
            >
              <svg
                class="w-3.5 h-3.5 mr-2.5 shrink-0"
                :class="isActive ? 'text-[#F7C85C]' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                />
              </svg>
              Status Pengajuan
            </a>
          </router-link>
          <router-link to="/unit-pemohon/riwayat-pengajuan" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-gray-400 hover:bg-black/10 hover:text-gray-200',
              ]"
            >
              <svg
                class="w-3.5 h-3.5 mr-2.5 shrink-0"
                :class="isActive ? 'text-[#F7C85C]' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                />
              </svg>
              Riwayat Pengajuan
            </a>
          </router-link>
        </nav>
      </div>

      <!-- DISTRIBUSI -->
      <div>
        <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1 px-2">
          Distribusi
        </p>
        <nav class="space-y-0.5">
          <router-link to="/unit-pemohon/status-distribusi" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-gray-400 hover:bg-black/10 hover:text-gray-200',
              ]"
            >
              <svg
                class="w-3.5 h-3.5 mr-2.5 shrink-0"
                :class="isActive ? 'text-[#F7C85C]' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"
                />
              </svg>
              Status Distribusi Barang
            </a>
          </router-link>
        </nav>
      </div>

      <!-- SISTEM -->
      <div>
        <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1 px-2">Sistem</p>
        <nav class="space-y-0.5">
          <a
            href="#"
            :class="[
              'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer border-transparent text-gray-400 hover:bg-black/10 hover:text-gray-200',
            ]"
          >
            <svg
              class="w-3.5 h-3.5 mr-2.5 shrink-0"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
              />
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
              />
            </svg>
            Pengaturan
          </a>
        </nav>
      </div>
    </div>

    <!-- User Role Card -->
    <SidebarUserFooter />
  </aside>
</template>

<script setup>
import SidebarUserFooter from '../../SidebarUserFooter.vue'
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 3px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.08);
}
</style>
