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
          {{ identity.headerTitle }}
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
      <div v-if="filteredMenu.utama.length > 0">
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">Utama</p>
        <nav class="space-y-0.5">
          <router-link
            v-for="item in filteredMenu.utama"
            :key="item.to"
            :to="item.to"
            custom
            v-slot="{ isActive, navigate }"
          >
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
                  :d="item.icon"
                />
              </svg>
              {{ item.label }}
              <span
                v-if="item.badge"
                class="ml-auto bg-rose-600 text-white text-[9px] font-bold px-1.5 py-0.5"
                >{{ item.badge }}</span
              >
            </a>
          </router-link>
        </nav>
      </div>

      <!-- OPERASIONAL -->
      <div v-if="filteredMenu.operasional.length > 0">
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">
          Pengadaan
        </p>
        <nav class="space-y-0.5">
          <router-link
            v-for="item in filteredMenu.operasional"
            :key="item.to"
            :to="item.to"
            custom
            v-slot="{ isActive, navigate }"
          >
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
                  :d="item.icon"
                />
              </svg>
              {{ item.label }}
            </a>
          </router-link>
        </nav>
      </div>

      <!-- KEUANGAN -->
      <div v-if="filteredMenu.keuangan.length > 0">
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">
          Keuangan
        </p>
        <nav class="space-y-0.5">
          <router-link
            v-for="item in filteredMenu.keuangan"
            :key="item.to"
            :to="item.to"
            custom
            v-slot="{ isActive, navigate }"
          >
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
                  :d="item.icon"
                />
              </svg>
              {{ item.label }}
            </a>
          </router-link>
        </nav>
      </div>

      <!-- VERIFIKASI -->
      <div v-if="filteredMenu.verifikasi.length > 0">
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">
          Verifikasi
        </p>
        <nav class="space-y-0.5">
          <router-link
            v-for="item in filteredMenu.verifikasi"
            :key="item.to"
            :to="item.to"
            custom
            v-slot="{ isActive, navigate }"
          >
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
                  :d="item.icon"
                />
              </svg>
              {{ item.label }}
            </a>
          </router-link>
        </nav>
      </div>

      <!-- PELAPORAN -->
      <div v-if="filteredMenu.pelaporan.length > 0">
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">
          Pelaporan
        </p>
        <nav class="space-y-0.5">
          <router-link
            v-for="item in filteredMenu.pelaporan"
            :key="item.to"
            :to="item.to"
            custom
            v-slot="{ isActive, navigate }"
          >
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
                  :d="item.icon"
                />
              </svg>
              {{ item.label }}
            </a>
          </router-link>
        </nav>
      </div>

      <!-- SISTEM -->
      <div v-if="filteredMenu.sistem.length > 0">
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">
          Sistem
        </p>
        <nav class="space-y-0.5">
          <router-link
            v-for="item in filteredMenu.sistem"
            :key="item.to"
            :to="item.to"
            custom
            v-slot="{ isActive, navigate }"
          >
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
                  :d="item.icon"
                />
              </svg>
              {{ item.label }}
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
import { computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import SidebarUserFooter from '../../SidebarUserFooter.vue'
import { useIncomingRequestStore } from '@/stores/incoming-request.store'
import { useAuthStore } from '@/stores/auth.store'

const route = useRoute()
const incomingRequests = useIncomingRequestStore()
const auth = useAuthStore()

// Menentukan konteks menu berdasarkan awalan URL path.
const currentRole = computed(() => {
  if (route.path.startsWith('/biro2/logistik')) return 'logistik'
  if (route.path.startsWith('/biro2/kasir')) return 'kasir'
  return 'kepala'
})

const refreshPendingCounts = () => {
  if (auth.user && currentRole.value !== 'kasir' && document.visibilityState !== 'hidden') {
    void incomingRequests.fetchPendingCounts()
  }
}

let refreshInterval
let stopWatchingSession
onMounted(() => {
  stopWatchingSession = watch(
    () => [auth.user?.user_id, auth.roleCode],
    () => {
      incomingRequests.resetPendingCounts()
      if (auth.user) refreshPendingCounts()
    },
    { immediate: true },
  )
  refreshInterval = window.setInterval(refreshPendingCounts, 30000)
  window.addEventListener('focus', refreshPendingCounts)
  document.addEventListener('visibilitychange', refreshPendingCounts)
})

watch(() => route.path, refreshPendingCounts)
watch(() => incomingRequests.deciding, (deciding, wasDeciding) => {
  if (wasDeciding && !deciding) refreshPendingCounts()
})

onUnmounted(() => {
  stopWatchingSession?.()
  window.clearInterval(refreshInterval)
  window.removeEventListener('focus', refreshPendingCounts)
  document.removeEventListener('visibilitychange', refreshPendingCounts)
})

// Identitas visual sidebar
const identity = computed(() => {
  if (currentRole.value === 'logistik') {
    return {
      headerTitle: 'BIRO 2 - LOGISTIK & INV.',
    }
  } else if (currentRole.value === 'kasir') {
    return {
      headerTitle: 'BIRO 2 - UNIT KASIR',
    }
  }
  return {
    headerTitle: 'BIRO 2 - KEPALA BIRO',
  }
})

// Menu definitions for each role
const filteredMenu = computed(() => {
  const role = currentRole.value
  const prefix = `/biro2/${role}`

  const ICONS = {
    dashboard:
      'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    pengajuan:
      'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
    monitoring:
      'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    supplier:
      'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
    dataSupp:
      'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
    invoice:
      'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
    distribusi: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10',
    kerusakan:
      'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
    audit:
      'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
    lapPengadaan:
      'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    riwayat: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
    pengaturan:
      'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
  }

  const menu = {
    utama:
      role === 'logistik'
        ? []
        : [
            {
              to: `${prefix}/${role === 'kasir' ? 'beranda' : 'dashboard'}`,
              label: role === 'kasir' ? 'Beranda' : 'Dashboard',
              icon: ICONS.dashboard,
            },
          ],
    operasional: [],
    keuangan: [],
    verifikasi: [],
    pelaporan: [],
    sistem: [{ to: `${prefix}/pengaturan`, label: 'Pengaturan', icon: ICONS.pengaturan }],
  }

  if (role === 'kepala') {
    menu.utama.push(
      {
        to: `${prefix}/pengajuan-masuk`,
        label: 'Pengajuan Masuk',
        icon: ICONS.pengajuan,
        badge: incomingRequests.pendingCounts?.kepala_biro_2 ?? 0,
      },
      { to: `${prefix}/monitoring-anggaran`, label: 'Monitoring Anggaran', icon: ICONS.monitoring },
      { to: `${prefix}/data-supplier`, label: 'Data Supplier', icon: ICONS.dataSupp },
    )
    menu.operasional = [
      { to: `${prefix}/distribusi-barang`, label: 'Distribusi Barang', icon: ICONS.distribusi },
    ]
    menu.keuangan = [
      { to: `${prefix}/invoice-pembayaran`, label: 'Invoice & Pembayaran', icon: ICONS.invoice },
    ]
    menu.verifikasi = [
      { to: `${prefix}/laporan-kerusakan`, label: 'Laporan Kerusakan', icon: ICONS.kerusakan },
      { to: `${prefix}/log-aktivitas`, label: 'Log Aktivitas', icon: ICONS.audit },
    ]
    menu.pelaporan = [
      { to: `${prefix}/laporan-pengadaan`, label: 'Laporan Pengadaan', icon: ICONS.lapPengadaan },
      { to: `${prefix}/rekapitulasi`, label: 'Rekapitulasi Barang', icon: ICONS.lapPengadaan },
    ]
  } else if (role === 'logistik') {
    menu.utama.push({
      to: `${prefix}/pengajuan-masuk`,
      label: 'Pengajuan Masuk',
      icon: ICONS.pengajuan,
      badge: incomingRequests.pendingCounts?.unit_logistik_inventaris ?? 0,
    })
    menu.operasional = [
      { to: `${prefix}/pembelian-supplier`, label: 'Pembelian', icon: ICONS.supplier },
      { to: `${prefix}/data-supplier`, label: 'Data Supplier', icon: ICONS.dataSupp },
      { to: `${prefix}/distribusi-barang`, label: 'Distribusi Barang', icon: ICONS.distribusi },
    ]
    menu.verifikasi = [
      { to: `${prefix}/laporan-kerusakan`, label: 'Laporan Kerusakan', icon: ICONS.kerusakan },
    ]
    menu.pelaporan = [
      { to: `${prefix}/riwayat-pengadaan`, label: 'Riwayat Pengadaan', icon: ICONS.riwayat },
    ]
  } else if (role === 'kasir') {
    menu.keuangan = [
      { to: `${prefix}/invoice-pembayaran`, label: 'Invoice & Pembayaran', icon: ICONS.invoice },
      { to: `${prefix}/riwayat-pembayaran`, label: 'Riwayat Pembayaran', icon: ICONS.riwayat },
    ]
  }

  return menu
})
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
