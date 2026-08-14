<template>
  <div class="space-y-6">
    <!-- Header & Actions -->
    <div class="flex justify-between items-end border-b border-gray-200 pb-4">
      <div>
        <h1 class="text-2xl font-light tracking-tight text-gray-900">Laporan Pengadaan</h1>
        <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
          Ringkasan Eksekutif & Realisasi Anggaran
        </p>
      </div>
      <div class="flex items-center gap-3">
        <!-- <button
          class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F] bg-white px-4 py-2 hover:bg-[#2F6B3F] hover:text-white transition-colors flex items-center gap-2"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
            />
          </svg>
          Export Excel
        </button> -->
        <button
          class="text-sm font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-50 transition-colors flex items-center gap-1.5"
        >
          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
            />
          </svg>
          Export Laporan
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white border border-gray-200 p-4 shadow-sm">
      <div class="grid grid-cols-4 gap-4">
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5"
            >Periode</label
          >
          <select
            class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]"
          >
            <option>Tahun Berjalan (2026)</option>
            <option>Q1 2026</option>
            <option>Q2 2026</option>
            <option>Tahun 2025</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5"
            >Unit Pemohon</label
          >
          <select
            class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]"
          >
            <option>Semua Unit</option>
            <option>Fakultas Teknologi Informasi</option>
            <option>Fakultas Kedokteran</option>
            <option>Biro Administrasi Akademik</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5"
            >Status Pengadaan</label
          >
          <select
            class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]"
          >
            <option>Semua Status</option>
            <option>Selesai</option>
            <option>Dalam Proses</option>
            <option>Ditolak / Dibatalkan</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5"
            >Kategori Barang</label
          >
          <select
            class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]"
          >
            <option>Semua Kategori</option>
            <option>IT & Komputer</option>
            <option>Elektronik & AC</option>
            <option>Furniture & Interior</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Summary Metrics -->
    <div class="grid grid-cols-4 gap-4">
      <div class="bg-white border border-gray-200 p-5 shadow-sm text-center">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2">
          Total Pengajuan
        </p>
        <p class="text-3xl font-light text-gray-900">124</p>
        <p class="text-sm text-gray-400 mt-1">Permohonan diajukan</p>
      </div>
      <div class="bg-white border border-gray-200 p-5 shadow-sm text-center">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2">
          Disetujui (Nilai)
        </p>
        <p class="text-3xl font-light text-[#2F6B3F]">1.85 M</p>
        <p class="text-sm text-gray-400 mt-1">Dari 89 permohonan</p>
      </div>
      <div class="bg-white border border-gray-200 p-5 shadow-sm text-center">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2">
          Ditolak / Batal (Nilai)
        </p>
        <p class="text-3xl font-light text-rose-600">320 Jt</p>
        <p class="text-sm text-gray-400 mt-1">Dari 15 permohonan</p>
      </div>
      <div class="bg-white border border-gray-200 p-5 shadow-sm text-center">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2">
          Proses Aktif (Nilai)
        </p>
        <p class="text-3xl font-light text-blue-600">450 Jt</p>
        <p class="text-sm text-gray-400 mt-1">Dari 20 permohonan</p>
      </div>
    </div>

    <!-- Charts / Breakdown Section -->
    <div class="grid grid-cols-2 gap-6">
      <!-- Realisasi per Unit -->
      <div class="bg-white border border-gray-200 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-100">
          <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
            Serapan Anggaran per Unit
          </h2>
        </div>
        <div class="p-5 space-y-4">
          <!-- Dummy Chart Bars -->
          <div v-for="(unit, idx) in unitStats" :key="idx">
            <div class="flex justify-between text-sm mb-1">
              <span class="font-medium text-gray-700">{{ unit.name }}</span>
              <span class="font-semibold text-gray-900">{{ unit.val }}</span>
            </div>
            <div class="h-2 w-full bg-gray-100 rounded-full overflow-hidden">
              <div class="h-full bg-[#2F6B3F]" :style="{ width: unit.pct + '%' }"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Kategori Pengadaan -->
      <div class="bg-white border border-gray-200 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-100">
          <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
            Proporsi Kategori Barang
          </h2>
        </div>
        <div class="p-5 flex items-center justify-center">
          <div class="w-40 h-40 rounded-full border-[16px] border-gray-100 relative">
            <div
              class="absolute inset-[-16px] rounded-full border-[16px] border-[#2F6B3F]"
              style="clip-path: polygon(50% 50%, 100% 0, 100% 100%, 0 100%, 0 50%)"
            ></div>
            <div
              class="absolute inset-[-16px] rounded-full border-[16px] border-amber-400"
              style="clip-path: polygon(50% 50%, 0 50%, 0 0, 50% 0)"
            ></div>
            <div
              class="absolute inset-[-16px] rounded-full border-[16px] border-blue-500"
              style="clip-path: polygon(50% 50%, 50% 0, 100% 0)"
            ></div>
          </div>
          <div class="ml-10 space-y-3">
            <div class="flex items-center gap-2 text-xs">
              <div class="w-3 h-3 bg-[#2F6B3F]"></div>
              <span class="text-gray-600">IT & Komputer (65%)</span>
            </div>
            <div class="flex items-center gap-2 text-xs">
              <div class="w-3 h-3 bg-amber-400"></div>
              <span class="text-gray-600">Elektronik & AC (20%)</span>
            </div>
            <div class="flex items-center gap-2 text-xs">
              <div class="w-3 h-3 bg-blue-500"></div>
              <span class="text-gray-600">Furniture (15%)</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Trend Bulan (Mockup) -->
    <div class="bg-white border border-gray-200 shadow-sm">
      <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
          Tren Pengajuan (Bulan)
        </h2>
      </div>
      <div class="p-6 h-48 flex items-end justify-between gap-2 px-10 relative">
        <div class="absolute inset-0 border-b border-l border-gray-200 ml-10 mb-6 mt-6"></div>
        <div
          v-for="(h, idx) in trendHeights"
          :key="idx"
          class="w-12 bg-[#2F6B3F]/80 hover:bg-[#2F6B3F] transition-colors relative group z-10"
          :style="{ height: h + '%' }"
        >
          <span
            class="absolute -top-6 left-1/2 -translate-x-1/2 text-xs font-bold text-gray-600 opacity-0 group-hover:opacity-100"
            >{{ h * 10 }}Jt</span
          >
          <span
            class="absolute -bottom-6 left-1/2 -translate-x-1/2 text-xs text-gray-500 uppercase tracking-widest font-semibold"
            >{{ months[idx] }}</span
          >
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const unitStats = ref([
  { name: 'Fakultas Teknologi Informasi', val: 'Rp 650.000.000', pct: 85 },
  { name: 'Biro Administrasi Akademik', val: 'Rp 320.000.000', pct: 45 },
  { name: 'Fakultas Kedokteran', val: 'Rp 280.000.000', pct: 40 },
  { name: 'Perpustakaan', val: 'Rp 210.000.000', pct: 30 },
  { name: 'Fakultas Bisnis', val: 'Rp 185.000.000', pct: 25 },
  { name: 'Biro Kemahasiswaan', val: 'Rp 90.000.000', pct: 15 },
])

const trendHeights = [20, 35, 25, 60, 45, 80]
const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun']
</script>
