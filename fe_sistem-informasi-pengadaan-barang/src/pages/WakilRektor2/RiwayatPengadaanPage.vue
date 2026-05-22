<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center border-b border-gray-200 pb-4">
      <div>
        <h1 class="text-2xl font-light tracking-tight text-gray-900">Riwayat Pengadaan</h1>
        <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">Arsip Lengkap & Hasil Keputusan Final</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white border border-gray-200 shadow-sm p-4">
      <div class="flex flex-col md:flex-row gap-4 justify-between items-center">
        <div class="relative w-full md:w-80">
          <input type="text" class="w-full pl-9 pr-4 py-2 text-xs border border-gray-200 rounded bg-gray-50 focus:outline-none focus:border-[#2F6B3F]" placeholder="Cari ID permohonan, unit, atau barang..." />
          <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
        <div class="flex gap-4 w-full md:w-auto">
          <select class="text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F] flex-1">
            <option>Semua Keputusan</option>
            <option>Disetujui WR2</option>
            <option>Ditolak WR2</option>
            <option>Revisi WR2</option>
          </select>
          <select class="text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F] flex-1">
            <option>Tahun 2026</option>
            <option>Tahun 2025</option>
            <option>Tahun 2024</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white border border-gray-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="text-xs font-bold text-gray-500 uppercase tracking-widest border-b border-gray-100 bg-gray-50">
              <th class="px-4 py-3">ID Permohonan</th>
              <th class="px-4 py-3">Unit / Barang Utama</th>
              <th class="px-4 py-3">Total Anggaran</th>
              <th class="px-4 py-3">Keputusan Final (WR2)</th>
              <th class="px-4 py-3">Status Pengadaan</th>
              <th class="px-4 py-3">Status Distribusi</th>
              <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="h in historyData" :key="h.id" class="hover:bg-gray-50/50 transition-colors">
              <td class="px-4 py-3 whitespace-nowrap">
                <p class="font-mono text-gray-500 text-xs">{{ h.id }}</p>
              </td>
              <td class="px-4 py-3">
                <p class="font-semibold text-gray-800 text-sm">{{ h.unit }}</p>
                <p class="text-gray-500 mt-0.5 text-xs">{{ h.barang }}</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <p class="font-semibold text-gray-800 text-sm">{{ h.anggaran }}</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <p :class="decisionColor(h.decision)" class="font-bold text-sm uppercase">{{ h.decision }}</p>
                <p class="text-gray-400 mt-0.5 text-[9px]">{{ h.decisionDate }}</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span :class="statusColor(h.procStatus)" class="text-xs font-bold px-2 py-1 border uppercase tracking-wide">
                  {{ h.procStatus }}
                </span>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span class="text-sm text-gray-600 font-medium">{{ h.distStatus }}</span>
              </td>
              <td class="px-4 py-3 text-right">
                <button class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#2F6B3F] hover:text-white transition-colors">
                  Lihat Arsip
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="px-5 py-3 border-t border-gray-100 flex items-center justify-between bg-gray-50">
        <span class="text-xs text-gray-500">Menampilkan 1 hingga 5 dari 124 entri riwayat</span>
        <div class="flex space-x-1">
          <button class="px-3 py-1 border border-gray-200 text-gray-400 bg-white cursor-not-allowed text-xs">Mundur</button>
          <button class="px-3 py-1 border border-[#2F6B3F] text-white bg-[#2F6B3F] text-xs font-semibold">1</button>
          <button class="px-3 py-1 border border-gray-200 text-gray-600 bg-white hover:bg-gray-50 text-xs">2</button>
          <button class="px-3 py-1 border border-gray-200 text-gray-600 bg-white hover:bg-gray-50 text-xs">3</button>
          <span class="px-2 py-1 text-gray-400">...</span>
          <button class="px-3 py-1 border border-gray-200 text-gray-600 bg-white hover:bg-gray-50 text-xs">Maju</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const historyData = ref([
  { id: 'PRM-2026-0488', unit: 'Fakultas Bisnis', barang: 'Interactive Smartboard 65"', anggaran: 'Rp 45.000.000', decision: 'Disetujui', decisionDate: '10 Mei 2026', procStatus: 'Selesai', distStatus: 'Diterima Unit (15 Mei 2026)' },
  { id: 'PRM-2026-0482', unit: 'Biro Administrasi Akademik', barang: 'Printer Laser Color Multi-function', anggaran: 'Rp 18.500.000', decision: 'Disetujui', decisionDate: '08 Mei 2026', procStatus: 'Pembayaran', distStatus: 'Belum Didistribusi' },
  { id: 'PRM-2026-0475', unit: 'Fakultas Teknologi Informasi', barang: 'Lisensi JetBrains All Products (50 User)', anggaran: 'Rp 85.000.000', decision: 'Ditolak', decisionDate: '05 Mei 2026', procStatus: 'Dibatalkan', distStatus: '—' },
  { id: 'PRM-2026-0470', unit: 'Perpustakaan', barang: 'AC Daikin 2 PK Inverter (4 Unit)', anggaran: 'Rp 36.000.000', decision: 'Disetujui', decisionDate: '02 Mei 2026', procStatus: 'Selesai', distStatus: 'Diterima Unit (10 Mei 2026)' },
  { id: 'PRM-2026-0465', unit: 'Fakultas Kedokteran', barang: 'Microscope Binocular Olympus', anggaran: 'Rp 115.000.000', decision: 'Disetujui', decisionDate: '28 Apr 2026', procStatus: 'Selesai', distStatus: 'Diterima Unit (05 Mei 2026)' },
])

const decisionColor = (d) => {
  if (d === 'Disetujui') return 'text-[#2F6B3F]'
  if (d === 'Ditolak') return 'text-rose-600'
  return 'text-amber-600'
}

const statusColor = (s) => {
  if (s === 'Selesai') return 'bg-green-50 text-green-800 border-green-200'
  if (s === 'Dibatalkan') return 'bg-rose-50 text-rose-800 border-rose-200'
  return 'bg-blue-50 text-blue-800 border-blue-200'
}
</script>
