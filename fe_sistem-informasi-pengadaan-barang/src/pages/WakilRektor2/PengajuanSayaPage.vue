<template>
  <div class="space-y-6">
    <div class="overflow-hidden border border-gray-200 bg-white shadow-sm">
      <div class="border-b border-gray-100 px-5 py-4">
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-800">Pengajuan Saya</h2>
      </div>

      <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex min-w-0 flex-1 flex-col flex-wrap gap-3 sm:flex-row sm:items-center">
          <div class="relative w-full sm:w-64">
            <input
              v-model="searchQuery"
              type="search"
              aria-label="Cari pengajuan"
              class="app-filter-input w-full app-filter-input--icon"
              placeholder="Cari ID permohonan, barang..."
            />
            <svg class="absolute left-2.5 h-3.5 w-3.5 text-gray-400 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>

          <AppFilterSelect
            v-model="statusFilter"
            class="w-full sm:w-44"
            aria-label="Filter status pengajuan"
            label="Filter status pengajuan"
            :options="[
              { value: 'semua', label: 'Semua Status' },
              { value: 'aktif', label: 'Sedang Berjalan' },
              { value: 'selesai', label: 'Selesai' },
              { value: 'ditolak', label: 'Ditolak' },
            ]"
          />

          <AppFilterSelect
            v-model="categoryFilter"
            class="w-full sm:w-44"
            aria-label="Filter kategori barang"
            label="Filter kategori barang"
            :options="[
              { value: 'semua', label: 'Semua Kategori' },
              { value: 'peralatan', label: 'Peralatan' },
              { value: 'perabotan', label: 'Perabotan' },
              { value: 'alat_tulis_kantor', label: 'Alat Tulis Kantor' },
            ]"
          />

          <AppFilterSelect
            v-model="yearFilter"
            class="w-full sm:w-44"
            aria-label="Filter periode tahun pengajuan"
            label="Filter periode tahun pengajuan"
            :options="[
              { value: '', label: 'Semua Periode' },
              ...(availableYears).map((year) => ({ value: String(year), label: String(year) })),
            ]"
          />
        </div>

        <router-link
          to="/wr2/ajukan-pengadaan"
          class="flex shrink-0 items-center justify-center gap-2 bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#245230]"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Buat Pengajuan Baru
        </router-link>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="border-b border-gray-100 bg-gray-50 text-xs font-bold uppercase tracking-widest text-gray-500">
              <th class="px-4 py-3">ID / Tanggal</th>
              <th class="px-4 py-3">Barang Utama</th>
              <th class="px-4 py-3">Estimasi Anggaran</th>
              <th class="px-4 py-3">Status Permohonan</th>
              <th class="px-4 py-3">Pending di</th>
              <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="app-stagger-rows divide-y divide-gray-50">
            <tr v-if="ownSubmissionsLoading && ownSubmissions.length === 0">
              <td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">
                Memuat pengajuan Anda...
              </td>
            </tr>
            <tr v-else-if="ownSubmissionsError">
              <td colspan="6" class="px-4 py-10 text-center">
                <p class="text-sm text-rose-700">{{ ownSubmissionsError }}</p>
                <button
                  type="button"
                  class="mt-3 border border-[#2F6B3F] px-3 py-1.5 text-xs font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                  @click="loadRequests(currentPage)"
                >
                  Coba lagi
                </button>
              </td>
            </tr>
            <tr v-else-if="ownSubmissions.length === 0">
              <td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">
                Tidak ada pengajuan yang sesuai dengan pencarian atau filter ini.
              </td>
            </tr>
            <tr
              v-for="request in ownSubmissions"
              :key="request.permohonan_id"
              class="transition-colors hover:bg-gray-50/50"
            >
              <td class="whitespace-nowrap px-4 py-3">
                <p class="font-mono text-xs text-gray-500">{{ request.id }}</p>
                <p class="mt-0.5 text-sm font-semibold text-gray-800">{{ request.tanggal }}</p>
              </td>
              <td class="px-4 py-3">
                <p class="text-sm font-semibold text-gray-800">{{ request.barang }}</p>
                <p class="mt-0.5 text-xs text-gray-500">{{ request.total_item }} item</p>
              </td>
              <td class="whitespace-nowrap px-4 py-3">
                <p class="text-sm font-semibold text-gray-800">{{ request.anggaran }}</p>
              </td>
              <td class="whitespace-nowrap px-4 py-3">
                <span
                  :class="statusClass(request)"
                  class="border px-2 py-1 text-xs font-bold uppercase tracking-wide"
                >
                  {{ request.status }}
                </span>
              </td>
              <td class="whitespace-nowrap px-4 py-3">
                <p class="text-sm text-gray-500">{{ request.pendingDi || '—' }}</p>
              </td>
              <td class="px-4 py-3 text-right">
                <button
                  type="button"
                  class="border border-[#2F6B3F] px-3 py-1.5 text-xs font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                  @click="openDetail(request)"
                >
                  Detail Status
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <AppPagination
        v-if="pagination"
        :current-page="pagination.current_page"
        :last-page="pagination.last_page"
        :total="pagination.total"
        :from="pagination.from"
        :to="pagination.to"
        label="pengajuan"
        :disabled="ownSubmissionsLoading"
        @change="loadRequests"
      />
    </div>

    <ProcurementStatusDetailModal
      v-if="selectedRequest"
      :request="selectedRequest"
      :can-revise="canRevise(selectedRequest)"
      @close="closeDetail"
      @revise="openRevision(selectedRequest)"
    />
  </div>
</template>

<script setup lang="ts">
import AppFilterSelect from '@/components/common/AppFilterSelect.vue'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import AppPagination from '@/components/common/AppPagination.vue'
import ProcurementStatusDetailModal from '@/components/common/ProcurementStatusDetailModal.vue'
import { getJson } from '@/services/api'
import { useWr2Store, type Wr2OwnSubmission } from '@/stores/wr2.store'

const PAGE_SIZE = 10

const router = useRouter()
const wr2Store = useWr2Store()
const {
  ownSubmissions,
  ownSubmissionsError,
  ownSubmissionsLoading,
  ownSubmissionsMeta,
} = storeToRefs(wr2Store)

const searchQuery = ref('')
const statusFilter = ref('semua')
const categoryFilter = ref('semua')
const yearFilter = ref('')
const selectedRequest = ref<Wr2OwnSubmission | null>(null)
const pagination = computed(() => ownSubmissionsMeta.value?.pagination ?? null)
const availableYears = computed(() => ownSubmissionsMeta.value?.filters.years ?? [])
let searchTimer: ReturnType<typeof setTimeout> | undefined
let detailSequence = 0

const currentPage = computed(() => pagination.value?.current_page ?? 1)

const loadRequests = (page = 1): void => {
  void wr2Store.fetchOwnSubmissions({
    q: searchQuery.value,
    status: statusFilter.value,
    kategori: categoryFilter.value,
    tahun: yearFilter.value ? Number(yearFilter.value) : undefined,
    page,
    limit: PAGE_SIZE,
  })
}

watch([statusFilter, categoryFilter, yearFilter], () => {
  if (searchTimer) clearTimeout(searchTimer)
  loadRequests(1)
})

watch(searchQuery, () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => loadRequests(1), 300)
})

onMounted(() => loadRequests())

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer)
})

const openDetail = async (request: Wr2OwnSubmission): Promise<void> => {
  const sequence = ++detailSequence
  selectedRequest.value = request
  document.body.style.overflow = 'hidden'

  try {
    const response = await getJson<{ data: Partial<Wr2OwnSubmission> }>(
      '/api/v1/permohonan-pengadaan/' + request.permohonan_id,
    )

    if (sequence !== detailSequence || !response.data) return

    // Keep list-only status metadata while refreshing the request information
    // and item details from the canonical, no-store detail endpoint.
    const freshRequest: Wr2OwnSubmission = { ...request, ...response.data }
    selectedRequest.value = freshRequest

    const index = ownSubmissions.value.findIndex(
      (item) => item.permohonan_id === request.permohonan_id,
    )
    if (index >= 0) ownSubmissions.value[index] = freshRequest
  } catch {
    // Leave the current list item in place if the optional detail refresh
    // fails; a later open retries the request.
  }
}

const closeDetail = (): void => {
  detailSequence += 1
  selectedRequest.value = null
  document.body.style.overflow = ''
}

const canRevise = (request: Wr2OwnSubmission): boolean =>
  request.status_code === 'revisi_unit_pemohon'

const openRevision = (request: Wr2OwnSubmission): void => {
  if (!canRevise(request)) return

  closeDetail()
  void router.push({
    name: 'WR2AjukanPengadaan',
    query: { revisi_id: String(request.permohonan_id) },
  })
}

const isRejectedOrRevision = (request: Wr2OwnSubmission): boolean =>
  ['ditolak', 'dibatalkan', 'revisi_unit_pemohon'].includes(request.status_code)

const statusClass = (request: Wr2OwnSubmission): string => {
  if (request.status_code === 'selesai' || request.stage_code === 'diterima_unit') {
    return 'border-green-200 bg-green-50 text-green-800'
  }

  if (isRejectedOrRevision(request)) return 'border-rose-200 bg-rose-50 text-rose-800'
  if (request.status_code.startsWith('menunggu_') || request.status_code === 'diajukan') {
    return 'border-amber-200 bg-amber-50 text-amber-800'
  }

  return 'border-blue-200 bg-blue-50 text-blue-800'
}

</script>
