<template>
  <section class="bg-white border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">
          Laporan Kerusakan & Verifikasi KRT
        </h3>
      </div>
    </div>

    <div class="mb-5 border border-gray-200 bg-gray-50/70 p-4">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="text-[10px] font-bold uppercase tracking-widest text-gray-600">
            Filter Laporan
          </p>
        </div>
        <button
          type="button"
          class="self-start border border-gray-300 bg-white px-3 py-2 text-[10px] font-bold uppercase tracking-widest text-gray-600 transition-colors hover:border-gray-500 hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-45 sm:self-auto"
          :disabled="!hasActiveFilters || loading"
          @click="resetFilters"
        >
          Reset Filter
        </button>
      </div>

      <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
        <label class="block">
          <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
            >Unit</span
          >
          <select
            v-model="selectedUnit"
            class="w-full border border-gray-300 bg-white px-3 py-2 text-xs text-gray-700 outline-none transition-colors focus:border-emerald-600 disabled:cursor-not-allowed disabled:bg-gray-100"
            :disabled="loading"
            @change="handleFilterChange"
          >
            <option value="">Semua Unit</option>
            <option v-for="unit in unitOptions" :key="unit" :value="unit">{{ unit }}</option>
          </select>
        </label>

        <label class="block">
          <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
            >Status</span
          >
          <select
            v-model="selectedStatus"
            class="w-full border border-gray-300 bg-white px-3 py-2 text-xs text-gray-700 outline-none transition-colors focus:border-emerald-600 disabled:cursor-not-allowed disabled:bg-gray-100"
            :disabled="loading"
            @change="handleFilterChange"
          >
            <option value="">Semua Status</option>
            <option v-for="status in statusOptions" :key="status.value" :value="status.value">
              {{ status.label }}
            </option>
          </select>
        </label>

        <label class="block">
          <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
            >Urutkan</span
          >
          <select
            v-model="selectedSort"
            class="w-full border border-gray-300 bg-white px-3 py-2 text-xs text-gray-700 outline-none transition-colors focus:border-emerald-600 disabled:cursor-not-allowed disabled:bg-gray-100"
            :disabled="loading"
            @change="handleFilterChange"
          >
            <option value="terbaru">Terbaru</option>
            <option value="terlama">Terlama</option>
          </select>
        </label>
      </div>
    </div>

    <div v-if="error" class="border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
      {{ error }}
    </div>

    <!-- Report List -->
    <div class="space-y-2">
      <div
        v-if="loading"
        class="border border-gray-100 px-4 py-8 text-center text-xs text-gray-500"
      >
        Memuat laporan kerusakan...
      </div>
      <div
        v-for="r in reports"
        :key="r.id"
        class="flex items-start gap-3 p-3 border border-gray-100 hover:border-gray-200 hover:bg-gray-50/30 transition-all text-xs group"
      >
        <div
          class="w-8 h-8 border border-gray-200 bg-gray-50 flex items-center justify-center shrink-0 mt-0.5"
        >
          <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
            />
          </svg>
        </div>
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2">
            <p class="font-mono text-gray-400 text-[11px]">{{ r.id }}</p>
            <span
              :class="reportStatusClass(r.status)"
              class="text-[10px] font-bold px-2 py-0.5 border uppercase tracking-wide"
              >{{ r.status }}</span
            >
          </div>
          <p class="font-semibold text-gray-800 mt-0.5">{{ r.barang }}</p>
          <p class="text-gray-500 mt-0.5">Unit: {{ r.unit }} — {{ r.deskripsi }}</p>
          <p class="text-gray-400 text-[10px] mt-0.5">Dilaporkan: {{ r.tanggal }}</p>
        </div>
        <div class="text-right shrink-0">
          <button
            v-if="canConvert && r.convertible"
            type="button"
            :disabled="converting"
            class="text-[11px] font-bold text-amber-700 border border-amber-300 bg-amber-50 px-2 py-1 hover:bg-amber-600 hover:text-white hover:border-amber-600 transition-colors whitespace-nowrap disabled:cursor-not-allowed disabled:opacity-60"
            @click="handleConversion(r)"
          >
            {{
              convertingReportId === r.laporan_id
                ? 'Menyiapkan Approval...'
                : r.permohonan_id
                  ? 'Buka Approval'
                  : 'Konversi ke Permohonan'
            }}
          </button>
        </div>
      </div>
      <div
        v-if="!loading && reports.length === 0"
        class="border border-gray-100 px-4 py-8 text-center text-xs text-gray-500"
      >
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
import { useRoute, useRouter } from 'vue-router'
import { useKrtStore } from '@/stores/krt.store'
import AppPagination from './AppPagination.vue'

const krtStore = useKrtStore()
const route = useRoute()
const router = useRouter()
const reports = computed(() => krtStore.reports)
const loading = computed(() => krtStore.loading)
const error = computed(() => krtStore.error)
const reportMeta = computed(() => krtStore.reportMeta)
const converting = computed(() => krtStore.converting)
const canConvert = computed(() => route.name === 'KepalaLaporanKerusakan')
const reportPerPage = 10
const currentPage = ref(1)
const convertingReportId = ref(null)
const selectedUnit = ref('')
const selectedStatus = ref('')
const selectedSort = ref('terbaru')
const pagination = computed(
  () =>
    reportMeta.value?.pagination ?? {
      current_page: currentPage.value,
      last_page: 1,
      total: reports.value.length,
      from: reports.value.length > 0 ? 1 : null,
      to: reports.value.length > 0 ? reports.value.length : null,
    },
)

const unitOptions = computed(() => reportMeta.value?.units ?? [])
const statusOptions = computed(() =>
  Object.entries(reportMeta.value?.statuses ?? {}).map(([value, label]) => ({ value, label })),
)
const hasActiveFilters = computed(
  () =>
    selectedUnit.value !== '' || selectedStatus.value !== '' || selectedSort.value !== 'terbaru',
)

const loadData = async (page = currentPage.value) => {
  currentPage.value = page
  await krtStore.fetchReports({
    unit: selectedUnit.value,
    status: selectedStatus.value,
    sort: selectedSort.value,
    page,
    limit: reportPerPage,
  })
}

const handlePageChange = (page) => {
  void loadData(page)
}

const handleFilterChange = () => {
  void loadData(1)
}

const resetFilters = () => {
  selectedUnit.value = ''
  selectedStatus.value = ''
  selectedSort.value = 'terbaru'
  void loadData(1)
}

const handleConversion = async (report) => {
  if (converting.value) return

  convertingReportId.value = report.laporan_id

  try {
    const requestId =
      report.permohonan_id ?? (await krtStore.convertToProcurementRequest(report.laporan_id))

    if (requestId === null) return

    await router.push({
      name: 'KepalaPengajuanMasuk',
      query: { permohonan_id: String(requestId) },
    })
  } finally {
    convertingReportId.value = null
  }
}

onMounted(() => {
  void loadData(1)
})

const reportStatusClass = (s) =>
  ({
    'Menunggu Verifikasi KRT': 'bg-amber-50 text-amber-800 border-amber-200',
    'Terverifikasi Rusak': 'bg-orange-50 text-orange-800 border-orange-200',
    'Jadi Permohonan': 'bg-green-50 text-green-800 border-green-200',
    'Permohonan Ditolak': 'bg-rose-50 text-rose-800 border-rose-200',
    'Tidak Perlu Pengadaan': 'bg-gray-100 text-gray-600 border-gray-200',
    'Tidak Rusak': 'bg-gray-100 text-gray-600 border-gray-200',
  })[s] || 'bg-gray-50 text-gray-600 border-gray-200'
</script>
