<template>
  <aside class="w-64 bg-gradient-to-b from-[#255632] to-[#1c4025] text-slate-300 flex flex-col sticky top-0 h-screen z-20 shadow-[2px_0_8px_rgba(0,0,0,0.15)] shrink-0 border-r border-[#15301c]">
    <!-- Header -->
    <div class="pt-5 pb-4 px-5 shrink-0">
      <div class="flex items-center mb-3">
        <div class="w-9 h-9 rounded bg-white p-1 flex items-center justify-center mr-3 shadow-sm shrink-0">
          <img src="@/assets/logo-ukdw.svg" alt="Logo UKDW" class="w-full h-full object-contain">
        </div>
        <div>
          <h1 class="text-white font-bold text-xs tracking-wide leading-tight">Universitas Kristen<br>Duta Wacana</h1>
        </div>
      </div>
      <div class="border-t border-[#F7C85C]/20 pt-3">
        <h2 class="text-[#F7C85C] font-semibold text-[10px] tracking-widest uppercase">Biro 2 · Keuangan</h2>
        <p class="text-[9px] text-slate-500 uppercase tracking-widest mt-0.5">Sistem Informasi Pengadaan</p>
      </div>
    </div>

    <!-- Divider -->
    <div class="h-px w-full bg-gradient-to-r from-transparent via-[#F7C85C]/30 to-transparent"></div>

    <!-- Navigation Menu -->
    <div class="px-3 py-3 flex-1 overflow-y-auto space-y-4 custom-scrollbar">

      <!-- UTAMA -->
      <div>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">Utama</p>
        <nav class="space-y-0.5">
          <router-link to="/biro2/dashboard" custom v-slot="{ isActive, navigate }">
            <a @click="navigate" :class="[
              'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
              isActive ? 'border-[#F7C85C] bg-black/25 text-white' : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200'
            ]">
              <svg class="w-3.5 h-3.5 mr-2.5 shrink-0" :class="isActive ? 'text-[#F7C85C]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
              Dashboard
            </a>
          </router-link>
          <router-link to="/biro2/pengajuan-masuk" custom v-slot="{ isActive, navigate }">
            <a @click="navigate" :class="[
              'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
              isActive ? 'border-[#F7C85C] bg-black/25 text-white' : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200'
            ]">
              <svg class="w-3.5 h-3.5 mr-2.5 shrink-0" :class="isActive ? 'text-[#F7C85C]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
              Pengajuan Masuk
              <span class="ml-auto bg-rose-600 text-white text-[9px] font-bold px-1.5 py-0.5">12</span>
            </a>
          </router-link>
        </nav>
      </div>

      <!-- OPERASIONAL -->
      <div>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">Operasional</p>
        <nav class="space-y-0.5">
          <router-link v-for="item in operasionalMenu" :key="item.to" :to="item.to" custom v-slot="{ isActive, navigate }">
            <a @click="navigate" :class="[
              'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
              isActive ? 'border-[#F7C85C] bg-black/25 text-white' : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200'
            ]">
              <svg class="w-3.5 h-3.5 mr-2.5 shrink-0" :class="isActive ? 'text-[#F7C85C]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon"/>
              </svg>
              {{ item.label }}
            </a>
          </router-link>
        </nav>
      </div>

      <!-- VERIFIKASI -->
      <div>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">Verifikasi</p>
        <nav class="space-y-0.5">
          <router-link v-for="item in verifikasiMenu" :key="item.to" :to="item.to" custom v-slot="{ isActive, navigate }">
            <a @click="navigate" :class="[
              'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
              isActive ? 'border-[#F7C85C] bg-black/25 text-white' : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200'
            ]">
              <svg class="w-3.5 h-3.5 mr-2.5 shrink-0" :class="isActive ? 'text-[#F7C85C]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon"/>
              </svg>
              {{ item.label }}
            </a>
          </router-link>
        </nav>
      </div>

      <!-- PELAPORAN -->
      <div>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">Pelaporan</p>
        <nav class="space-y-0.5">
          <router-link v-for="item in pelaporanMenu" :key="item.to" :to="item.to" custom v-slot="{ isActive, navigate }">
            <a @click="navigate" :class="[
              'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
              isActive ? 'border-[#F7C85C] bg-black/25 text-white' : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200'
            ]">
              <svg class="w-3.5 h-3.5 mr-2.5 shrink-0" :class="isActive ? 'text-[#F7C85C]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon"/>
              </svg>
              {{ item.label }}
            </a>
          </router-link>
        </nav>
      </div>

      <!-- SISTEM -->
      <div>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-2">Sistem</p>
        <nav class="space-y-0.5">
          <router-link to="/biro2/pengaturan" custom v-slot="{ isActive, navigate }">
            <a @click="navigate" :class="[
              'flex items-center px-2.5 py-2 border-l-2 text-xs font-medium transition-all cursor-pointer',
              isActive ? 'border-[#F7C85C] bg-black/25 text-white' : 'border-transparent text-slate-400 hover:bg-black/10 hover:text-slate-200'
            ]">
              <svg class="w-3.5 h-3.5 mr-2.5 shrink-0" :class="isActive ? 'text-[#F7C85C]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              Pengaturan
            </a>
          </router-link>
        </nav>
      </div>

    </div>

    <!-- User Role Card -->
    <div class="p-3 shrink-0 bg-black/15 border-t border-[#15301c]">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 bg-[#1c4025] border border-[#3b7d4c] flex items-center justify-center shrink-0 font-bold text-[#F7C85C] text-[11px]">KB</div>
        <div class="overflow-hidden">
          <p class="text-[11px] font-semibold text-white truncate">Login sbg. Kepala Biro 2</p>
          <p class="text-[9px] text-slate-500 truncate">Akses: Approval & Monitoring</p>
        </div>
      </div>
    </div>
  </aside>
</template>

<script setup>
const operasionalMenu = [
  { to: '/biro2/monitoring-anggaran', label: 'Monitoring Anggaran', icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
  { to: '/biro2/proses-pengadaan', label: 'Proses Pengadaan', icon: 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10' },
  { to: '/biro2/pembelian-supplier', label: 'Pembelian & Supplier', icon: 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z' },
  { to: '/biro2/invoice-pembayaran', label: 'Invoice & Pembayaran', icon: 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z' },
  { to: '/biro2/distribusi-barang', label: 'Distribusi Barang', icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10' },
]

const verifikasiMenu = [
  { to: '/biro2/laporan-kerusakan', label: 'Laporan Kerusakan', icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z' },
  { to: '/biro2/audit-aktivitas', label: 'Log Aktivitas', icon: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z' },
]

const pelaporanMenu = [
  { to: '/biro2/laporan-pengadaan', label: 'Laporan Pengadaan', icon: 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
  { to: '/biro2/riwayat-pengadaan', label: 'Riwayat Pengadaan', icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z' },
]
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 3px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); }
</style>
