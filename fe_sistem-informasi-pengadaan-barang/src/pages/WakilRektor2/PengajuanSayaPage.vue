<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center border-b border-gray-200 pb-4">
      <div>
        <h1 class="text-2xl font-light tracking-tight text-gray-900">Pengajuan Saya</h1>
        <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">Status Pengajuan Pribadi Wakil Rektor 2</p>
      </div>
      <router-link to="/wr2/ajukan-pengadaan" class="text-xs font-bold text-white bg-[#2F6B3F] px-4 py-2 hover:bg-[#245230] transition-colors shadow-sm flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Buat Pengajuan Baru
      </router-link>
    </div>

    <!-- Alert / Notice -->
    <div class="bg-blue-50 border border-blue-200 p-4 rounded-sm flex items-start gap-3 shadow-sm">
      <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
      <div>
        <p class="text-sm font-bold text-blue-800 uppercase tracking-widest mb-0.5">Pengajuan oleh WR2 — Mengikuti Alur Verifikasi Sistem</p>
        <p class="text-sm text-blue-700 leading-relaxed">Untuk menghindari konflik kepentingan (self-approval), setiap pengajuan yang Anda buat akan diperlakukan sebagai pengajuan unit biasa yang wajib melewati proses Verifikasi Biro 2, Approval KB2, dan Keputusan Final.</p>
      </div>
    </div>

    <!-- Main Table -->
    <div class="bg-white border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <div class="flex items-center gap-4">
          <div class="relative w-64">
            <input type="text" class="w-full pl-8 pr-3 py-1.5 text-xs border border-gray-200 rounded focus:outline-none focus:border-[#2F6B3F] bg-gray-50" placeholder="Cari ID permohonan, barang..." />
            <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          </div>
          <select class="text-xs border border-gray-200 rounded px-3 py-1.5 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]">
            <option>Semua Status</option>
            <option>Sedang Berjalan</option>
            <option>Selesai</option>
            <option>Ditolak</option>
          </select>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="text-xs font-bold text-gray-500 uppercase tracking-widest border-b border-gray-100 bg-gray-50">
              <th class="px-4 py-3">ID / Tanggal</th>
              <th class="px-4 py-3">Barang Utama</th>
              <th class="px-4 py-3">Estimasi Anggaran</th>
              <th class="px-4 py-3">Status Permohonan</th>
              <th class="px-4 py-3">Pending di</th>
              <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="req in myRequests" :key="req.id" class="hover:bg-gray-50/50 transition-colors">
              <td class="px-4 py-3 whitespace-nowrap">
                <p class="font-mono text-gray-500 text-xs">{{ req.id }}</p>
                <p class="text-gray-800 font-semibold mt-0.5 text-sm">{{ req.tanggal }}</p>
              </td>
              <td class="px-4 py-3">
                <p class="font-semibold text-gray-800 text-sm">{{ req.barang }}</p>
                <p class="text-gray-500 mt-0.5 text-xs">{{ req.totalItem }} Item</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <p class="font-semibold text-gray-800 text-sm">{{ req.anggaran }}</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span :class="statusClass(req.status)" class="text-xs font-bold px-2 py-1 border uppercase tracking-wide">
                  {{ req.status }}
                </span>
                
                <!-- Status Timeline Bar -->
                <div class="w-full bg-gray-200 h-1.5 mt-2 rounded-full overflow-hidden flex">
                  <div v-for="i in 9" :key="i" class="h-full border-r border-white/50" :class="getTimelineColor(i, req.statusStep)" :style="{width: '11.11%'}"></div>
                </div>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <p class="text-gray-500 text-sm">{{ req.pendingDi || '—' }}</p>
              </td>
              <td class="px-4 py-3 text-right">
                <button class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#2F6B3F] hover:text-white transition-colors">
                  Detail Status
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <!-- Pagination -->
      <div class="px-5 py-3 border-t border-gray-100 flex items-center justify-between bg-gray-50">
        <span class="text-xs text-gray-500">Menampilkan 1 hingga {{ myRequests.length }} dari {{ myRequests.length }} entri</span>
        <div class="flex space-x-1">
          <button class="px-3 py-1 border border-gray-200 text-gray-400 bg-white cursor-not-allowed text-xs">Mundur</button>
          <button class="px-3 py-1 border border-[#2F6B3F] text-white bg-[#2F6B3F] text-xs font-semibold">1</button>
          <button class="px-3 py-1 border border-gray-200 text-gray-400 bg-white cursor-not-allowed text-xs">Maju</button>
        </div>
      </div>
    </div>

    <!-- Timeline Legend -->
    <div class="bg-gray-50 border border-gray-200 p-4 flex flex-wrap gap-x-6 gap-y-2 justify-center text-xs text-gray-500 uppercase tracking-widest font-semibold">
      <span class="flex items-center gap-1.5"><div class="w-2 h-2 bg-[#2F6B3F] rounded-full"></div>Selesai</span>
      <span class="flex items-center gap-1.5"><div class="w-2 h-2 bg-blue-500 rounded-full"></div>Proses Berjalan</span>
      <span class="flex items-center gap-1.5"><div class="w-2 h-2 bg-rose-500 rounded-full"></div>Revisi / Ditolak</span>
      <span class="flex items-center gap-1.5"><div class="w-2 h-2 bg-gray-300 rounded-full"></div>Belum Dilalui</span>
    </div>

  </div>
</template>

<script setup>
import { ref } from 'vue'

const myRequests = ref([
  { id: 'PRM-2026-0515', tanggal: '21 Mei 2026', barang: 'MacBook Pro M3 Max', totalItem: 1, anggaran: 'Rp 65.000.000', status: 'Verifikasi Biro 2', statusStep: 2, pendingDi: 'Biro 2' },
  { id: 'PRM-2026-0490', tanggal: '10 Mei 2026', barang: 'Furniture Ruang Tunggu Eksekutif', totalItem: 3, anggaran: 'Rp 45.000.000', status: 'Proses Pembelian', statusStep: 5, pendingDi: 'Supplier / Biro 2' },
  { id: 'PRM-2026-0305', tanggal: '15 Mar 2026', barang: 'iPad Pro M2 & Magic Keyboard', totalItem: 2, anggaran: 'Rp 32.500.000', status: 'Selesai', statusStep: 9, pendingDi: '' },
])

const statusClass = (s) => {
  if (s === 'Selesai') return 'bg-green-50 text-green-800 border-green-200'
  if (s === 'Ditolak' || s.includes('Revisi')) return 'bg-rose-50 text-rose-800 border-rose-200'
  return 'bg-blue-50 text-blue-800 border-blue-200'
}

// 1:Dibuat, 2:VerifikasiBiro2, 3:ApprovalKB2, 4:ApprovalWR2, 5:Pembelian, 6:Invoice, 7:Pembayaran, 8:Distribusi, 9:Selesai
const getTimelineColor = (stepIndex, currentStep) => {
  if (stepIndex < currentStep) return 'bg-[#2F6B3F]'
  if (stepIndex === currentStep) return 'bg-blue-500 animate-pulse'
  return 'bg-gray-200'
}
</script>
