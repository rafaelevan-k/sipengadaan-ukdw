<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full relative">
      <!-- Page Header -->
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
          Riwayat Seluruh Siklus Pengadaan yang Telah Selesai
        </p>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-6">
        <section class="border border-gray-200 bg-white app-card">
          <div class="border-b border-gray-100 px-6 py-4 app-card-header">
            <div class="mb-4">
              <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
                Riwayat Pengadaan
              </h3>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
              <div class="md:col-span-2 relative">
                <input
                  type="text"
                  placeholder="Cari ID Pengajuan, Barang atau Supplier..."
                  class="w-full pl-9 pr-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700 placeholder-gray-400"
                  v-model="searchQuery"
                  @input="scheduleSearch"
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
                  @change="applyFilters"
                >
                  <option value="">Tahun</option>
                  <option v-for="year in yearOptions" :key="year" :value="year">{{ year }}</option>
                </select>
              </div>
              <div>
                <select
                  class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                  v-model="selectedCategory"
                  @change="applyFilters"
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
                  @change="applyFilters"
                >
                  <option value="">Status Akhir</option>
                  <option v-for="status in statusOptions" :key="status.value" :value="status.value">
                    {{ status.label }}
                  </option>
                </select>
              </div>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap app-card-table">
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
                    <p v-if="req.supplier_source" class="text-[10px] text-gray-500 mt-1">
                      {{
                        req.supplier_source === 'rekomendasi'
                          ? 'Rekomendasi pemohon'
                          : 'Supplier pada PO'
                      }}
                    </p>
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
                      class="app-button app-button--secondary app-button--small"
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
                class="app-button app-button--secondary app-button--small app-button--page"
                :disabled="pagination.current_page <= 1"
                @click="goToPage(pagination.current_page - 1)"
              >
                &lt;
              </button>
              <template v-for="(page, index) in pageNumbers" :key="`${page}-${index}`">
                <span v-if="page === null" class="px-2 py-1">...</span>
                <button
                  v-else
                  class="app-button app-button--small app-button--page"
                  :class="
                    page === pagination.current_page
                      ? 'app-button--primary'
                      : 'app-button--secondary'
                  "
                  @click="goToPage(page)"
                >
                  {{ page }}
                </button>
              </template>
              <button
                class="app-button app-button--secondary app-button--small app-button--page"
                :disabled="pagination.current_page >= pagination.last_page"
                @click="goToPage(pagination.current_page + 1)"
              >
                &gt;
              </button>
            </div>
          </div>
        </section>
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
            <button class="app-icon-button" @click="closeDetail">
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
                    {{
                      selectedItem.supplier_source === 'rekomendasi'
                        ? 'Rekomendasi Supplier'
                        : selectedItem.supplier_source === 'po'
                          ? 'Supplier pada PO'
                          : 'Supplier'
                    }}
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
                  <div v-if="step.actor" class="mt-2 status-badge status-badge--green">
                    Aktor: {{ step.actor }}
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end">
            <button class="app-button app-button--secondary" @click="closeDetail">
              Tutup Detail
            </button>
          </div>
        </div>
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup>
import { statusBadgeClass } from '@/utils/statusStyle'

import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { useRiwayatPengadaanStore } from '../../stores/riwayatPengadaan.store'

const historyStore = useRiwayatPengadaanStore()
const selectedItem = ref(null)
const searchQuery = ref('')
const selectedYear = ref('')
const selectedCategory = ref('')
const selectedStatus = ref('')
const currentPage = ref(1)
let searchTimer = null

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
const yearOptions = computed(() =>
  historyStore.meta?.filters.years?.length
    ? historyStore.meta.filters.years
    : [new Date().getFullYear(), new Date().getFullYear() - 1],
)
const categoryOptions = computed(() => historyStore.meta?.filters.categories ?? [])
const statusOptions = computed(() => historyStore.meta?.filters.statuses ?? [])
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
  if (searchTimer) {
    clearTimeout(searchTimer)
    searchTimer = null
  }

  currentPage.value = 1
  await loadHistory()
}

const scheduleSearch = () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    searchTimer = null
    void applyFilters()
  }, 250)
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

const statusClass = (status) => statusBadgeClass(status)

onMounted(() => {
  void loadHistory()
})

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer)
})
</script>
