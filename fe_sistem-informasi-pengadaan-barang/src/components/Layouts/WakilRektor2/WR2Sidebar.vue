<template>
  <aside
    class="w-64 bg-gradient-to-b from-[#255632] to-[#1c4025] text-slate-300 flex flex-col sticky top-0 h-screen z-20 shadow-[2px_0_8px_rgba(0,0,0,0.15)] shrink-0 border-r border-[#15301c]"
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
        <h2 class="text-[#F7C85C] font-semibold text-xs tracking-widest uppercase">
          Wakil Rektor 2
        </h2>
        <p class="text-[9px] text-slate-500 uppercase tracking-widest mt-0.5">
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
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">Utama</p>
        <nav class="space-y-0.5">
          <router-link to="/wr2/dashboard" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200',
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
              Dashboard
            </a>
          </router-link>
          <router-link to="/wr2/approval-final" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200',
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
              Approval Final
              <span
                v-if="approvalCount > 0"
                class="ml-auto bg-rose-600 px-1.5 py-0.5 text-[9px] font-bold text-white"
                >{{ approvalCount > 99 ? '99+' : approvalCount }}</span
              >
            </a>
          </router-link>
        </nav>
      </div>

      <!-- PENGAJUAN -->
      <div>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">
          Pengajuan
        </p>
        <nav class="space-y-0.5">
          <router-link to="/wr2/ajukan-pengadaan" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200',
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
          <router-link to="/wr2/pengajuan-saya" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200',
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
                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                />
              </svg>
              Pengajuan Saya
            </a>
          </router-link>
        </nav>
      </div>

      <!-- MONITORING -->
      <div>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">
          Monitoring
        </p>
        <nav class="space-y-0.5">
          <router-link to="/wr2/laporan-pengadaan" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200',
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
                  d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                />
              </svg>
              Laporan Pengadaan
            </a>
          </router-link>
          <router-link to="/wr2/riwayat-pengadaan" custom v-slot="{ isActive, navigate }">
            <a
              @click="navigate"
              :class="[
                'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
                isActive
                  ? 'border-[#F7C85C] bg-black/25 text-white'
                  : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200',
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
              Riwayat Pengadaan
            </a>
          </router-link>
        </nav>
      </div>

      <!-- SISTEM -->
      <div>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">
          Sistem
        </p>
        <nav class="space-y-0.5">
          <router-link to="/wr2/pengaturan" custom v-slot="{ href, isActive, navigate }">
          <a
            :href="href"
            :class="[
              'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
              isActive
                ? 'border-[#F7C85C] bg-black/25 text-white'
                : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200',
            ]"
            @click="navigate"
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
          </router-link>
        </nav>
      </div>
    </div>

    <!-- User Role Card -->
    <SidebarUserFooter />
  </aside>
</template>

<script setup>
import { computed } from 'vue'
import { storeToRefs } from 'pinia'
import SidebarUserFooter from '../../SidebarUserFooter.vue';
import { useIncomingRequestStore } from '../../../stores/incoming-request.store'

const incomingRequestStore = useIncomingRequestStore()
const { meta } = storeToRefs(incomingRequestStore)
const approvalCount = computed(() => meta.value?.pagination?.total ?? meta.value?.total ?? 0)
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
