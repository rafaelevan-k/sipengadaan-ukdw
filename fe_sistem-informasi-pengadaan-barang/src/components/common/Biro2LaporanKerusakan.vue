<template>
  <section class="bg-white border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Laporan Kerusakan & Verifikasi KRT</h3>
        <p class="text-xs text-gray-400 mt-0.5">Entitas: Laporan_Kerusakan, Verifikasi_Kerusakan</p>
      </div>
    </div>

    <!-- 5 Mini Status Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
      <div v-for="s in statusCards" :key="s.label" :class="s.bg" class="border px-4 py-3">
        <p :class="s.labelClass" class="text-[10px] font-bold uppercase tracking-widest leading-tight">{{ s.label }}</p>
        <p :class="s.valueClass" class="text-2xl font-light mt-1">{{ s.value }}</p>
      </div>
    </div>

    <div v-if="error" class="border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
      {{ error }}
    </div>

    <!-- Report List -->
    <div class="space-y-2">
      <div v-if="loading" class="border border-gray-100 px-4 py-8 text-center text-xs text-gray-500">
        Memuat laporan kerusakan...
      </div>
      <div v-for="r in reports" :key="r.id"
        class="flex items-start gap-3 p-3 border border-gray-100 hover:border-gray-200 hover:bg-gray-50/30 transition-all text-xs group">
        <div class="w-8 h-8 border border-gray-200 bg-gray-50 flex items-center justify-center shrink-0 mt-0.5">
          <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
          </svg>
        </div>
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2">
            <p class="font-mono text-gray-400 text-[11px]">{{ r.id }}</p>
            <span :class="reportStatusClass(r.status)" class="text-[10px] font-bold px-2 py-0.5 border uppercase tracking-wide">{{ r.status }}</span>
          </div>
          <p class="font-semibold text-gray-800 mt-0.5">{{ r.barang }}</p>
          <p class="text-gray-500 mt-0.5">Unit: {{ r.unit }} — {{ r.deskripsi }}</p>
          <p class="text-gray-400 text-[10px] mt-0.5">Dilaporkan: {{ r.tanggal }}</p>
        </div>
        <div class="text-right shrink-0">
          <button v-if="r.convertible" class="text-[11px] font-bold text-amber-700 border border-amber-300 bg-amber-50 px-2 py-1 hover:bg-amber-600 hover:text-white hover:border-amber-600 transition-colors whitespace-nowrap">
            Konversi ke Permohonan
          </button>
        </div>
      </div>
      <div v-if="!loading && reports.length === 0" class="border border-gray-100 px-4 py-8 text-center text-xs text-gray-500">
        Belum ada laporan kerusakan.
      </div>
    </div>
    <AppPagination
      :current-page="pagination.current_page"
      :last-page="pagination.last_page"
      :total="pagination.total"
      :from="pagination.from"
      :to="pagination.to"
      label="laporan kerusakan"
      :disabled="loading"
      @change="handlePageChange"
    />
  </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useKrtStore } from '@/stores/krt.store'
import AppPagination from './AppPagination.vue'

const krtStore = useKrtStore()
const reports = computed(() => krtStore.reports)
const loading = computed(() => krtStore.loading)
const error = computed(() => krtStore.error)
const reportMeta = computed(() => krtStore.reportMeta)
const reportPerPage = 10
const currentPage = ref(1)
const pagination = computed(() => reportMeta.value?.pagination ?? {
  current_page: currentPage.value,
  last_page: 1,
  total: reports.value.length,
  from: reports.value.length > 0 ? 1 : null,
  to: reports.value.length > 0 ? reports.value.length : null,
})

const statusCards = computed(() => {
  const summary = krtStore.summary

  return [
    { label: 'Laporan Masuk', value: summary?.laporan_masuk ?? 0, bg: 'bg-gray-50 border-gray-200', labelClass: 'text-gray-500', valueClass: 'text-gray-800' },
    { label: 'Menunggu Verifikasi KRT', value: summary?.menunggu_verifikasi ?? 0, bg: 'bg-amber-50 border-amber-200', labelClass: 'text-amber-700', valueClass: 'text-amber-800' },
    { label: 'Terverifikasi Rusak', value: summary?.terverifikasi_rusak ?? 0, bg: 'bg-orange-50 border-orange-200', labelClass: 'text-orange-700', valueClass: 'text-orange-800' },
    { label: 'Tidak Perlu Pengadaan', value: summary?.tidak_rusak ?? 0, bg: 'bg-gray-50 border-gray-200', labelClass: 'text-gray-500', valueClass: 'text-gray-700' },
    { label: 'Jadi Permohonan', value: summary?.jadi_permohonan ?? 0, bg: 'bg-green-50 border-green-200', labelClass: 'text-green-700', valueClass: 'text-green-800' },
  ]
})

const loadData = async (page = currentPage.value) => {
  currentPage.value = page
  await krtStore.fetchReports({ page, limit: reportPerPage })
}

const handlePageChange = (page) => {
  void loadData(page)
}

onMounted(() => {
  void loadData(1)
})

const reportStatusClass = (s) => ({
  'Menunggu Verifikasi KRT': 'bg-amber-50 text-amber-800 border-amber-200',
  'Terverifikasi Rusak': 'bg-orange-50 text-orange-800 border-orange-200',
  'Jadi Permohonan': 'bg-green-50 text-green-800 border-green-200',
  'Tidak Perlu Pengadaan': 'bg-gray-100 text-gray-600 border-gray-200',
  'Tidak Rusak': 'bg-gray-100 text-gray-600 border-gray-200',
  'Ditutup': 'bg-gray-100 text-gray-600 border-gray-200',
}[s] || 'bg-gray-50 text-gray-600 border-gray-200')
</script>
