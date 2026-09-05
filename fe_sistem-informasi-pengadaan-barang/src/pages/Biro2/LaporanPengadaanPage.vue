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
                :style="{ background: donutGradient }"
              >
                <div
                  class="w-24 h-24 bg-white rounded-full flex items-center justify-center flex-col"
                >
                  <span class="text-xs font-bold text-gray-400 uppercase">Total</span>
                  <span class="text-sm font-bold text-gray-800"
                    >{{ analyticsTotalItems }} Item</span
                  >
                </div>
              </div>
              <div class="space-y-2 flex-1">
                <div
                  v-for="category in categories"
                  :key="category.value"
                  class="flex items-center gap-2 text-[11px]"
                >
                  <span class="w-3 h-3 rounded-sm" :class="category.colorClass"></span>
                  <span class="text-gray-600 flex-1">{{ category.label }}</span>
                  <span class="font-bold text-gray-900">{{ category.percentage }}%</span>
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
                    {{ month.tooltip }}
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
                v-model.number="selectedYear"
                @change="applyFilters"
              >
                <option v-for="year in yearOptions" :key="year" :value="year">
                  Tahun {{ year }}
                </option>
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
                  <td class="px-5 py-4 font-bold text-gray-900">{{ row.total_realisasi }}</td>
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
            <span>
              Menampilkan {{ pagination.from ?? 0 }} - {{ pagination.to ?? 0 }} dari
              {{ pagination.total }} data pengadaan
            </span>
            <div class="flex gap-1">
              <button
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="pagination.current_page <= 1 || archiveStore.loading"
                @click="goToPage(pagination.current_page - 1)"
              >
                &lt;
              </button>
              <button
                v-for="page in pageNumbers"
                :key="page"
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100"
                :class="page === pagination.current_page ? 'text-[#2F6B3F] font-bold' : 'text-gray-600'"
                @click="goToPage(page)"
              >
                {{ page }}
              </button>
              <button
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="pagination.current_page >= pagination.last_page || archiveStore.loading"
                @click="goToPage(pagination.current_page + 1)"
              >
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
import { computed, onMounted, ref } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { useLaporanPengadaanStore } from '@/stores/laporanPengadaan.store'

const archiveStore = useLaporanPengadaanStore()
const selectedYear = ref(new Date().getFullYear())
const currentPage = ref(1)
const perPage = 5

const cardDefinitions = [
  {
    title: 'Total Nilai Pengadaan',
    colorClass: 'text-gray-900',
    iconBg: 'bg-blue-50',
    iconColor: 'text-blue-600',
    icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  },
  {
    title: 'Total Anggaran Disetujui',
    colorClass: 'text-[#2F6B3F]',
    iconBg: 'bg-emerald-50',
    iconColor: 'text-emerald-600',
    icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
  },
  {
    title: 'Total Item Selesai',
    colorClass: 'text-gray-900',
    iconBg: 'bg-purple-50',
    iconColor: 'text-purple-600',
    icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
  },
  {
    title: 'Total Pengadaan Ditolak',
    colorClass: 'text-rose-600',
    iconBg: 'bg-rose-50',
    iconColor: 'text-rose-600',
    icon: 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
  },
]

const analyticsCards = computed(() =>
  cardDefinitions.map((definition, index) => {
    const keys = [
      'total_nilai_pengadaan',
      'total_anggaran_disetujui',
      'total_item_selesai',
      'total_pengadaan_ditolak',
    ]
    const card = archiveStore.meta?.analytics.cards.find((item) => item.key === keys[index])

    return {
      ...definition,
      value: card?.value ?? '—',
      trend: card?.trend ?? '—',
      trendUp: card?.trend_up ?? true,
    }
  }),
)

const topUnits = computed(() => archiveStore.meta?.analytics.top_units ?? [])

const trendData = computed(() => {
  const source = archiveStore.meta?.analytics.monthly_trend ?? []
  const maximum = Math.max(...source.map((month) => Number(month.value_numeric)), 0)

  return source.map((month) => ({
    m: month.label,
    h: maximum > 0 && month.value_numeric > 0 ? Math.max(8, (month.value_numeric / maximum) * 110) : 0,
    tooltip: month.value,
  }))
})

const reportRows = computed(() => archiveStore.items)
const analyticsTotalItems = computed(() => archiveStore.meta?.analytics.total_items ?? 0)

const yearOptions = computed(() =>
  archiveStore.meta?.filters.years?.length
    ? archiveStore.meta.filters.years
    : [selectedYear.value],
)

const categoryColors = [
  { className: 'bg-[#2F6B3F]', hex: '#2F6B3F' },
  { className: 'bg-blue-500', hex: '#3b82f6' },
  { className: 'bg-amber-500', hex: '#f59e0b' },
  { className: 'bg-purple-500', hex: '#8b5cf6' },
  { className: 'bg-slate-400', hex: '#94a3b8' },
  { className: 'bg-slate-500', hex: '#64748b' },
]

const categories = computed(() =>
  (archiveStore.meta?.analytics.categories ?? []).map((category, index) => ({
    ...category,
    colorClass: categoryColors[index % categoryColors.length].className,
    hex: categoryColors[index % categoryColors.length].hex,
  })),
)

const donutGradient = computed(() => {
  if (!categories.value.length) return 'conic-gradient(#e5e7eb 0% 100%)'

  const total = categories.value.reduce((sum, category) => sum + Number(category.percentage), 0)
  if (total === 0) return 'conic-gradient(#e5e7eb 0% 100%)'

  let cursor = 0
  const stops = categories.value.map((category) => {
    const start = cursor
    cursor += (Number(category.percentage) / total) * 100
    return `${category.hex} ${start}% ${cursor}%`
  })

  return `conic-gradient(${stops.join(', ')})`
})

const pagination = computed(
  () =>
    archiveStore.meta?.pagination ?? {
      current_page: currentPage.value,
      per_page: perPage,
      total: 0,
      last_page: 1,
      from: null,
      to: null,
    },
)

const pageNumbers = computed(() => {
  const lastPage = pagination.value.last_page
  if (lastPage <= 5) return Array.from({ length: lastPage }, (_, index) => index + 1)

  const start = Math.max(1, Math.min(pagination.value.current_page - 2, lastPage - 4))
  return Array.from({ length: 5 }, (_, index) => start + index)
})

const fetchArchive = async () => {
  await archiveStore.fetchAll({
    tahun: selectedYear.value,
    page: currentPage.value,
    per_page: perPage,
  })
}

const applyFilters = async () => {
  currentPage.value = 1
  await fetchArchive()
}

const goToPage = async (page) => {
  if (page < 1 || page > pagination.value.last_page || page === pagination.value.current_page) return

  currentPage.value = page
  await fetchArchive()
}

const statusClass = (s) =>
  ({
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Arsip: 'bg-slate-50 text-slate-600 border-slate-200',
    Ditutup: 'bg-gray-100 text-gray-700 border-gray-300',
    'Dalam Proses': 'bg-blue-50 text-blue-700 border-blue-200',
    Pending: 'bg-amber-50 text-amber-700 border-amber-200',
    Ditolak: 'bg-rose-50 text-rose-700 border-rose-200',
  })[s] || 'bg-gray-50 text-gray-500 border-gray-200'

onMounted(fetchArchive)
</script>
