<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Arsip Pengadaan</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Arsip Komprehensif dan Analitik Pengadaan UKDW
            </p>
          </div>
          <div class="flex items-center gap-3">
            <!-- <button class="text-sm font-bold text-gray-600 border border-gray-300 hover:bg-gray-50 px-4 py-2 transition-colors flex items-center gap-2">
              <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
              Export PDF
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
              Export Arsip
            </button>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-6">
        <!-- ANALYTICS KPI SECTION -->
        <div class="grid grid-cols-4 gap-4">
          <div
            v-for="kpi in analyticsCards"
            :key="kpi.title"
            class="bg-white border border-gray-200 p-5 group flex flex-col h-full shadow-sm hover:shadow transition-shadow"
          >
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight mb-3">
              {{ kpi.title }}
            </p>
            <div class="flex items-end justify-between flex-1">
              <div>
                <span class="text-3xl font-light tracking-tight" :class="kpi.colorClass">{{
                  kpi.value
                }}</span>
                <p
                  class="text-[11px] text-gray-500 mt-1.5 font-medium tracking-tight flex items-center gap-1"
                >
                  <span :class="kpi.trendUp ? 'text-emerald-500' : 'text-rose-500'">{{
                    kpi.trend
                  }}</span>
                  dari tahun lalu
                </p>
              </div>
              <div
                :class="kpi.iconBg"
                class="w-10 h-10 flex items-center justify-center rounded-full"
              >
                <svg
                  class="w-5 h-5"
                  :class="kpi.iconColor"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    :d="kpi.icon"
                  />
                </svg>
              </div>
            </div>
          </div>
        </div>

        <!-- CHARTS SECTION -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Pengadaan per Unit (Horizontal Bar) -->
          <div class="bg-white border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-100">
              <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
                Pengadaan Berdasarkan Unit
              </h2>
              <p class="text-[10px] text-gray-400 mt-0.5">Top 5 penyerap anggaran tahun ini</p>
            </div>
            <div class="p-5 space-y-4">
              <div v-for="unit in topUnits" :key="unit.name">
                <div class="flex justify-between text-[11px] font-semibold text-gray-600 mb-1">
                  <span>{{ unit.name }}</span>
                  <span class="text-gray-900">{{ unit.amount }}</span>
                </div>
                <div class="h-2 w-full bg-gray-100 rounded-full overflow-hidden">
                  <div class="h-full bg-[#2F6B3F]" :style="{ width: unit.pct + '%' }"></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Kategori Distribusi (Donut Chart Mockup) -->
          <div class="bg-white border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-100">
              <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
                Kategori Barang Pengadaan
              </h2>
              <p class="text-[10px] text-gray-400 mt-0.5">Proporsi anggaran per jenis barang</p>
            </div>
            <div class="p-5 flex items-center justify-center gap-6 h-[220px]">
              <!-- CSS Mock Donut Chart -->
              <div
                class="relative w-32 h-32 rounded-full flex items-center justify-center"
                style="
                  background: conic-gradient(
                    #2f6b3f 0% 45%,
                    #3b82f6 45% 70%,
                    #f59e0b 70% 85%,
                    #8b5cf6 85% 95%,
                    #94a3b8 95% 100%
                  );
                "
              >
                <div
                  class="w-24 h-24 bg-white rounded-full flex items-center justify-center flex-col"
                >
                  <span class="text-xs font-bold text-gray-400 uppercase">Total</span>
                  <span class="text-sm font-bold text-gray-800">142 Item</span>
                </div>
              </div>
              <div class="space-y-2 flex-1">
                <div class="flex items-center gap-2 text-[11px]">
                  <span class="w-3 h-3 rounded-sm bg-[#2F6B3F]"></span>
                  <span class="text-gray-600 flex-1">Peralatan TI</span>
                  <span class="font-bold text-gray-900">45%</span>
                </div>
                <div class="flex items-center gap-2 text-[11px]">
                  <span class="w-3 h-3 rounded-sm bg-blue-500"></span>
                  <span class="text-gray-600 flex-1">Perlengkapan Lab</span>
                  <span class="font-bold text-gray-900">25%</span>
                </div>
                <div class="flex items-center gap-2 text-[11px]">
                  <span class="w-3 h-3 rounded-sm bg-amber-500"></span>
                  <span class="text-gray-600 flex-1">ATK</span>
                  <span class="font-bold text-gray-900">15%</span>
                </div>
                <div class="flex items-center gap-2 text-[11px]">
                  <span class="w-3 h-3 rounded-sm bg-purple-500"></span>
                  <span class="text-gray-600 flex-1">Perabotan</span>
                  <span class="font-bold text-gray-900">10%</span>
                </div>
                <div class="flex items-center gap-2 text-[11px]">
                  <span class="w-3 h-3 rounded-sm bg-slate-400"></span>
                  <span class="text-gray-600 flex-1">Infrastruktur</span>
                  <span class="font-bold text-gray-900">5%</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Monthly Trend (Vertical Bar Mockup) -->
          <div class="bg-white border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-100">
              <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
                Tren Nilai Pengadaan
              </h2>
              <p class="text-[10px] text-gray-400 mt-0.5">Realisasi per bulan (Juta Rupiah)</p>
            </div>
            <div class="p-5 h-[220px] flex items-end justify-between gap-2 pt-10">
              <div
                v-for="month in trendData"
                :key="month.m"
                class="flex flex-col items-center gap-2 flex-1 group cursor-pointer"
              >
                <div
                  class="relative w-full bg-blue-50 rounded-t-sm"
                  :style="{ height: month.h + 'px' }"
                >
                  <div
                    class="absolute inset-x-0 bottom-0 bg-blue-400 rounded-t-sm group-hover:bg-blue-500 transition-colors"
                    :style="{ height: month.h + 'px' }"
                  ></div>
                  <!-- Tooltip hover -->
                  <div
                    class="absolute -top-7 left-1/2 -translate-x-1/2 bg-gray-800 text-white text-[10px] px-2 py-1 rounded opacity-0 group-hover:opacity-100 whitespace-nowrap transition-opacity pointer-events-none"
                  >
                    Rp {{ month.val }} Jt
                  </div>
                </div>
                <span class="text-[10px] font-bold text-gray-400 uppercase">{{ month.m }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- REPORT TABLE -->
        <div class="bg-white border border-gray-200">
          <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
            <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
              Daftar Laporan Terperinci
            </h2>
            <div class="flex gap-2">
              <select
                class="px-3 py-1.5 bg-gray-50 border border-gray-300 text-[11px] font-medium text-gray-700 outline-none"
              >
                <option>Tahun 2026</option>
                <option>Tahun 2025</option>
              </select>
            </div>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
              <thead>
                <tr
                  class="text-[11px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                >
                  <th class="px-5 py-4">ID Pengadaan</th>
                  <th class="px-5 py-4">Unit / Barang</th>
                  <th class="px-5 py-4">Supplier Utama</th>
                  <th class="px-5 py-4">Total Realisasi</th>
                  <th class="px-5 py-4">Status</th>
                  <th class="px-5 py-4">Tgl Selesai</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="row in reportRows"
                  :key="row.id"
                  class="hover:bg-gray-50 transition-colors"
                >
                  <td class="px-5 py-4 font-mono text-gray-500 text-xs">{{ row.id }}</td>
                  <td class="px-5 py-4">
                    <p class="font-bold text-gray-800 text-[13px]">{{ row.barang }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">{{ row.unit }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="font-semibold text-gray-700 text-xs">{{ row.supplier }}</p>
                  </td>
                  <td class="px-5 py-4 font-bold text-gray-900">{{ row.total }}</td>
                  <td class="px-5 py-4">
                    <span
                      :class="statusClass(row.status)"
                      class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border"
                      >{{ row.status }}</span
                    >
                  </td>
                  <td class="px-5 py-4 text-xs text-gray-500">{{ row.tglSelesai || '—' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div
            class="px-5 py-3 border-t border-gray-100 bg-gray-50 flex justify-between items-center text-xs text-gray-500"
          >
            <span>Menampilkan 1 - 5 dari 142 data pengadaan</span>
            <div class="flex gap-1">
              <button class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100">
                &lt;
              </button>
              <button
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100 text-[#2F6B3F] font-bold"
              >
                1
              </button>
              <button class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100">2</button>
              <button class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100">
                &gt;
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup>
import { ref } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'

const analyticsCards = ref([
  {
    title: 'Total Nilai Pengadaan',
    value: 'Rp 4.2 M',
    trend: '↑ 12%',
    trendUp: true,
    colorClass: 'text-gray-900',
    iconBg: 'bg-blue-50',
    iconColor: 'text-blue-600',
    icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  },
  {
    title: 'Total Anggaran Disetujui',
    value: 'Rp 892 Jt',
    trend: '↑ 5%',
    trendUp: true,
    colorClass: 'text-[#2F6B3F]',
    iconBg: 'bg-emerald-50',
    iconColor: 'text-emerald-600',
    icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
  },
  {
    title: 'Total Item Selesai',
    value: '1,248',
    trend: '↑ 24%',
    trendUp: true,
    colorClass: 'text-gray-900',
    iconBg: 'bg-purple-50',
    iconColor: 'text-purple-600',
    icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
  },
  {
    title: 'Total Pengadaan Ditolak',
    value: '14 Berkas',
    trend: '↓ 2%',
    trendUp: true,
    colorClass: 'text-rose-600',
    iconBg: 'bg-rose-50',
    iconColor: 'text-rose-600',
    icon: 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
  },
])

const topUnits = ref([
  { name: 'Fakultas Teknologi Informasi', amount: 'Rp 1.2 M', pct: 85 },
  { name: 'Fakultas Bisnis', amount: 'Rp 850 Jt', pct: 60 },
  { name: 'Biro Administrasi Akademik', amount: 'Rp 420 Jt', pct: 35 },
  { name: 'Perpustakaan', amount: 'Rp 215 Jt', pct: 20 },
  { name: 'Kerumahtanggaan', amount: 'Rp 140 Jt', pct: 15 },
])

const trendData = ref([
  { m: 'Jan', h: 60, val: 240 },
  { m: 'Feb', h: 80, val: 320 },
  { m: 'Mar', h: 45, val: 180 },
  { m: 'Apr', h: 110, val: 450 },
  { m: 'Mei', h: 90, val: 380 },
  { m: 'Jun', h: 30, val: 120 },
])

const reportRows = ref([
  {
    id: 'PRM-2026-0412',
    unit: 'Fakultas Teknologi Informasi',
    barang: 'Laboratorium Komputer i7 Gen 13',
    supplier: 'PT Datascrip',
    total: 'Rp 850.000.000',
    status: 'Selesai',
    tglSelesai: '12 Apr 2026',
  },
  {
    id: 'PRM-2026-0480',
    unit: 'Fakultas Kedokteran',
    barang: 'Manekin Anatomi & Alat Peraga Lab',
    supplier: 'CV Maju Bersama',
    total: 'Rp 125.000.000',
    status: 'Selesai',
    tglSelesai: '05 Mei 2026',
  },
  {
    id: 'PRM-2026-0501',
    unit: 'Perpustakaan',
    barang: 'Sistem RFID & Scanner Otomatis',
    supplier: 'PT Mitra Informatika',
    total: 'Rp 215.000.000',
    status: 'Dalam Proses',
    tglSelesai: '',
  },
  {
    id: 'PRM-2026-0512',
    unit: 'Biro Administrasi Akademik',
    barang: 'Lisensi Microsoft 365 E3',
    supplier: 'PT Swadharma Sarana',
    total: 'Rp 126.000.000',
    status: 'Pending',
    tglSelesai: '',
  },
  {
    id: 'PRM-2026-0390',
    unit: 'Kerumahtanggaan',
    barang: 'Renovasi AC & Instalasi Listrik Rektorat',
    supplier: 'CV Maju Bersama',
    total: 'Rp 85.000.000',
    status: 'Ditolak',
    tglSelesai: '28 Mar 2026',
  },
])

const statusClass = (s) =>
  ({
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'Dalam Proses': 'bg-blue-50 text-blue-700 border-blue-200',
    Pending: 'bg-amber-50 text-amber-700 border-amber-200',
    Ditolak: 'bg-rose-50 text-rose-700 border-rose-200',
  })[s] || 'bg-gray-50 text-gray-500 border-gray-200'
</script>
