<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full relative">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Laporan Pengadaan</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Laporan Seluruh Siklus Pengadaan yang Telah Selesai
            </p>
          </div>
          <div class="flex items-center gap-3">
            <button
              class="text-sm font-bold text-gray-600 border border-gray-300 hover:bg-gray-50 px-4 py-2 transition-colors flex items-center gap-2"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                />
              </svg>
              Export Laporan
            </button>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-6">
        <!-- FILTER SECTION -->
        <div class="bg-white border border-gray-200 p-4 shadow-sm">
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3">
            <div class="md:col-span-2 relative">
              <input
                type="text"
                placeholder="Cari ID Pengajuan, Barang atau Supplier..."
                class="w-full pl-9 pr-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700 placeholder-gray-400"
                v-model="searchQuery"
                @keyup.enter="applyFilters"
              />
              <svg
                class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
              </svg>
            </div>
            <div>
              <select
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                v-model="selectedYear"
              >
                <option value="">Tahun</option>
                <option v-for="year in yearOptions" :key="year" :value="year">{{ year }}</option>
              </select>
            </div>
            <div>
              <select
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                v-model="selectedCategory"
              >
                <option value="">Kategori</option>
                <option
                  v-for="category in categoryOptions"
                  :key="category.value"
                  :value="category.value"
                >
                  {{ category.label }}
                </option>
              </select>
            </div>
            <div>
              <select
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                v-model="selectedStatus"
              >
                <option value="">Status Akhir</option>
                <option v-for="status in statusOptions" :key="status.value" :value="status.value">
                  {{ status.label }}
                </option>
              </select>
            </div>
            <div>
              <button
                class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-600 text-sm font-bold transition-colors"
                @click="applyFilters"
              >
                Terapkan
              </button>
            </div>
          </div>
        </div>

        <!-- HISTORY TABLE -->
        <div class="bg-white border border-gray-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
              <thead>
                <tr
                  class="text-[11px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                >
                  <th class="px-5 py-4">ID & Unit</th>
                  <th class="px-5 py-4">Barang Utama</th>
                  <th class="px-5 py-4">Total Anggaran</th>
                  <th class="px-5 py-4">Supplier & Distribusi</th>
                  <th class="px-5 py-4">Status Akhir</th>
                  <th class="px-5 py-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="req in historyRequests"
                  :key="req.id"
                  class="hover:bg-gray-50/50 transition-colors"
                >
                  <td class="px-5 py-4">
                    <p class="font-mono text-gray-500 text-xs">{{ req.id }}</p>
                    <p class="font-bold text-gray-800 text-xs mt-1">{{ req.unit }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="font-bold text-gray-800">{{ req.barang }}</p>
                    <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                      <svg
                        class="w-3 h-3 text-gray-400"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                      >
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                        />
                      </svg>
                      {{ req.tglSelesai }}
                    </p>
                  </td>
                  <td class="px-5 py-4 font-bold text-gray-700">{{ req.anggaran }}</td>
                  <td class="px-5 py-4">
                    <p class="font-semibold text-gray-700 text-xs">{{ req.supplier || '—' }}</p>
                    <p class="text-xs text-gray-500 mt-1">
                      Distribusi: {{ req.distribusi || '—' }}
                    </p>
                  </td>
                  <td class="px-5 py-4">
                    <span
                      :class="statusClass(req.status)"
                      class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border"
                      >{{ req.status }}</span
                    >
                  </td>
                  <td class="px-5 py-4 text-center">
                    <button
                      class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#2F6B3F] hover:text-white transition-colors"
                      @click="openDetail(req)"
                    >
                      Detail
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div
            class="px-5 py-3 border-t border-gray-100 bg-gray-50 flex justify-between items-center text-xs text-gray-500"
          >
            <span>
              Menampilkan {{ pagination.from ?? 0 }} - {{ pagination.to ?? 0 }} dari
              {{ pagination.total }} arsip pengadaan
            </span>
            <div class="flex gap-1">
              <button
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed"
                :disabled="pagination.current_page <= 1"
                @click="goToPage(pagination.current_page - 1)"
              >
                &lt;
              </button>
              <template v-for="(page, index) in pageNumbers" :key="`${page}-${index}`">
                <span v-if="page === null" class="px-2 py-1">...</span>
                <button
                  v-else
                  class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100"
                  :class="page === pagination.current_page ? 'text-[#2F6B3F] font-bold' : ''"
                  @click="goToPage(page)"
                >
                  {{ page }}
                </button>
              </template>
              <button
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed"
                :disabled="pagination.current_page >= pagination.last_page"
                @click="goToPage(pagination.current_page + 1)"
              >
                &gt;
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- DETAIL MODAL / SLIDE OVER -->
      <div
        v-if="selectedItem"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
      >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-sm" @click="closeDetail"></div>

        <!-- Modal Content -->
        <div class="relative w-full max-w-2xl bg-white shadow-2xl flex flex-col max-h-[90vh]">
          <div
            class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50"
          >
            <div>
              <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">
                Detail Siklus Pengadaan
              </h3>
              <p class="text-[11px] font-mono text-gray-500 mt-0.5">{{ selectedItem.id }}</p>
            </div>
            <button
              class="text-gray-400 hover:text-gray-700 transition-colors"
              @click="closeDetail"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M6 18L18 6M6 6l12 12"
                />
              </svg>
            </button>
          </div>

          <div class="px-6 py-6 overflow-y-auto flex-1">
            <div class="mb-6 pb-6 border-b border-gray-100">
              <h4 class="text-lg font-bold text-gray-900">{{ selectedItem.barang }}</h4>
              <p class="text-sm text-gray-600 mt-1">{{ selectedItem.unit }}</p>
              <div class="flex gap-4 mt-4">
                <div class="flex-1 bg-gray-50 p-3 border border-gray-200">
                  <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">
                    Total Anggaran
                  </p>
                  <p class="text-sm font-bold text-gray-800">{{ selectedItem.anggaran }}</p>
                </div>
                <div class="flex-1 bg-gray-50 p-3 border border-gray-200">
                  <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">
                    Supplier Terpilih
                  </p>
                  <p class="text-sm font-bold text-gray-800">{{ selectedItem.supplier || '—' }}</p>
                </div>
              </div>
            </div>

            <!-- Vertical Timeline -->
            <div class="relative pl-3">
              <div class="absolute left-[15px] top-2 bottom-2 w-0.5 bg-gray-200"></div>

              <div
                v-for="(step, idx) in timelineSteps"
                :key="step.key || idx"
                class="relative flex gap-5 mb-6 last:mb-0"
              >
                <div
                  class="relative z-10 w-2.5 h-2.5 mt-1.5 rounded-full ring-4 ring-white"
                  :class="step.done ? 'bg-[#2F6B3F]' : 'bg-gray-300'"
                ></div>
                <div class="flex-1">
                  <div class="flex justify-between items-start">
                    <p class="text-sm font-bold text-gray-800">{{ step.title }}</p>
                    <span class="text-xs text-gray-400 font-mono">{{ step.date }}</span>
                  </div>
                  <p class="text-xs text-gray-600 mt-1">{{ step.desc }}</p>
                  <div
                    v-if="step.actor"
                    class="mt-2 inline-block px-2 py-0.5 bg-gray-100 border border-gray-200 text-[10px] font-bold text-gray-500 uppercase tracking-widest rounded-sm"
                  >
                    Aktor: {{ step.actor }}
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end">
            <button
              class="text-sm font-bold text-gray-700 bg-white border border-gray-300 px-5 py-2 hover:bg-gray-50 transition-colors"
              @click="closeDetail"
            >
              Tutup Detail
            </button>
          </div>
        </div>
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { useRiwayatPengadaanStore } from '../../stores/riwayatPengadaan.store'

const historyStore = useRiwayatPengadaanStore()
const selectedItem = ref(null)
const searchQuery = ref('')
const selectedYear = ref('')
const selectedCategory = ref('')
const selectedStatus = ref('')
const currentPage = ref(1)

const fallbackCategories = [
  { value: 'peralatan_ti', label: 'Peralatan TI' },
  { value: 'perlengkapan_lab', label: 'Perlengkapan Lab' },
  { value: 'atk', label: 'ATK' },
]
const fallbackStatuses = [
  { value: 'selesai', label: 'Selesai' },
  { value: 'arsip', label: 'Arsip' },
  { value: 'ditutup', label: 'Ditutup' },
  { value: 'ditolak', label: 'Ditolak' },
]

const historyRequests = computed(() => historyStore.items)
const timelineSteps = computed(() => historyStore.selectedTimeline?.timeline ?? [])
const pagination = computed(
  () =>
    historyStore.meta?.pagination ?? {
      current_page: 1,
      per_page: 5,
      total: 0,
      last_page: 1,
      from: null,
      to: null,
    },
)
const yearOptions = computed(
  () => historyStore.meta?.filters.years?.length
    ? historyStore.meta.filters.years
    : [new Date().getFullYear(), new Date().getFullYear() - 1],
)
const categoryOptions = computed(
  () => historyStore.meta?.filters.categories?.length
    ? historyStore.meta.filters.categories
    : fallbackCategories,
)
const statusOptions = computed(
  () => historyStore.meta?.filters.statuses?.length
    ? historyStore.meta.filters.statuses
    : fallbackStatuses,
)
const pageNumbers = computed(() => {
  const lastPage = pagination.value.last_page
  const activePage = pagination.value.current_page

  if (lastPage <= 5) {
    return Array.from({ length: lastPage }, (_, index) => index + 1)
  }

  if (activePage <= 3) {
    return [1, 2, 3, null, lastPage]
  }

  if (activePage >= lastPage - 2) {
    return [1, null, lastPage - 2, lastPage - 1, lastPage]
  }

  return [1, null, activePage, null, lastPage]
})

const requestFilters = () => ({
  q: searchQuery.value,
  tahun: selectedYear.value,
  kategori: selectedCategory.value,
  status: selectedStatus.value,
  page: currentPage.value,
  per_page: 5,
})

const loadHistory = async () => {
  await historyStore.fetchAll(requestFilters())
}

const applyFilters = async () => {
  currentPage.value = 1
  await loadHistory()
}

const goToPage = async (page) => {
  if (page < 1 || page > pagination.value.last_page || page === pagination.value.current_page) {
    return
  }

  currentPage.value = page
  await loadHistory()
}

const openDetail = async (item) => {
  selectedItem.value = item
  await historyStore.fetchTimeline(item.permohonan_id)
}

const closeDetail = () => {
  selectedItem.value = null
  historyStore.selectedTimeline = null
}

const statusClass = (s) =>
  ({
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Arsip: 'bg-slate-50 text-slate-600 border-slate-200',
    Ditutup: 'bg-gray-100 text-gray-700 border-gray-300',
    Ditolak: 'bg-rose-50 text-rose-700 border-rose-200',
  })[s] || 'bg-gray-50 text-gray-500 border-gray-200'

onMounted(() => {
  void loadHistory()
})
</script>
