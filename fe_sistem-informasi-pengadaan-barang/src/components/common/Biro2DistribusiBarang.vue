<template>
  <section class="bg-white border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Distribusi Barang</h3>
        <p class="text-xs text-gray-400 mt-0.5">Kelola Distribusi — {{ pagination.total }} item tercatat</p>
      </div>
    </div>
    <div
      v-if="error"
      class="mb-4 flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
    >
      <span>{{ error }}</span>
      <button type="button" class="shrink-0 font-bold hover:underline" @click="retryLoadData">
        Coba lagi
      </button>
    </div>
    <div v-if="loading" class="border border-gray-100 px-3 py-8 text-center text-xs text-gray-500">
      Memuat data distribusi dari database...
    </div>
    <div
      v-else-if="distributions.length === 0"
      class="border border-gray-100 px-3 py-8 text-center text-xs text-gray-500"
    >
      Belum ada data distribusi barang.
    </div>
    <div v-else class="space-y-2">
      <div v-for="d in distributions" :key="d.id"
        class="flex items-center gap-4 p-3 border border-gray-100 hover:border-gray-200 hover:bg-gray-50/30 transition-all text-xs">
        <div class="w-2 h-2 rounded-full shrink-0" :class="distDot(d.status)"></div>
        <div class="flex-1 min-w-0">
          <p class="font-semibold text-gray-800 leading-tight truncate">{{ d.barang }}</p>
          <p class="text-gray-400 mt-0.5">{{ d.qty }}</p>
        </div>
        <div class="text-right shrink-0">
          <p class="font-semibold text-gray-700">{{ d.unit }}</p>
          <p class="text-gray-400 text-[10px]">{{ d.tanggal }}</p>
        </div>
        <div class="shrink-0">
          <span :class="distStatusClass(d.status)" class="text-[10px] font-bold px-2 py-1 border uppercase tracking-wide whitespace-nowrap">{{ d.status }}</span>
        </div>
        <button
          v-if="d.statusCode === 'siap_distribusi'"
          type="button"
          class="shrink-0 border border-[#2F6B3F] px-2 py-1 text-[11px] font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white disabled:cursor-wait disabled:opacity-60"
          :disabled="updatingId === d.distribusi_id"
          @click="openStatusModal(d)"
        >
          {{ updatingId === d.distribusi_id ? 'Memproses...' : 'Ubah Status' }}
        </button>
      </div>
    </div>
    <AppPagination
      :current-page="pagination.current_page"
      :last-page="pagination.last_page"
      :total="pagination.total"
      :from="pagination.from"
      :to="pagination.to"
      label="distribusi"
      :disabled="loading"
      @change="handlePageChange"
    />
    <div class="mt-4 pt-3 border-t border-gray-100">
      <button class="text-[11px] text-[#2F6B3F] font-semibold hover:underline">Lihat Semua Distribusi →</button>
    </div>
    <div v-if="statusTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeStatusModal"></div>
      <div class="relative z-10 w-full max-w-md border border-gray-200 bg-white p-6 shadow-xl">
        <div class="flex items-start justify-between gap-4">
          <div>
            <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
              Ubah Status Distribusi
            </h3>
            <p class="mt-1 text-xs leading-relaxed text-gray-500">
              Barang dari PO selesai akan diteruskan ke Unit Pemohon setelah status diubah.
            </p>
          </div>
          <button
            type="button"
            class="text-gray-400 transition-colors hover:text-gray-600"
            aria-label="Tutup ubah status"
            @click="closeStatusModal"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div class="mt-5 border border-gray-100 bg-gray-50 px-3 py-3 text-xs">
          <p class="font-semibold text-gray-800">{{ statusTarget.barang }}</p>
          <p class="mt-1 text-gray-500">Penerima: {{ statusTarget.unit }}</p>
        </div>

        <div class="mt-5 border border-indigo-100 bg-indigo-50/60 px-3 py-3">
          <p class="text-[10px] font-bold uppercase tracking-widest text-indigo-700">
            Status Berikutnya
          </p>
          <p class="mt-1 text-sm font-semibold text-indigo-950">
            Sedang Dalam Proses Distribusi
          </p>
          <p class="mt-1 text-xs leading-relaxed text-indigo-800">
            Setelah disimpan, status ini akan terlihat oleh Unit Pemohon.
          </p>
        </div>

        <p v-if="statusError" class="mt-3 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
          {{ statusError }}
        </p>

        <div class="mt-6 flex justify-end gap-2 border-t border-gray-200 pt-4">
          <button
            type="button"
            class="border border-gray-300 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100"
            :disabled="updatingId !== null"
            @click="closeStatusModal"
          >
            Batal
          </button>
          <button
            type="button"
            class="border border-[#2F6B3F] bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white hover:bg-[#245230] disabled:cursor-wait disabled:opacity-60"
            :disabled="updatingId !== null"
            @click="openStatusConfirmation"
          >
            {{ updatingId !== null ? 'Menyimpan...' : 'Simpan Status' }}
          </button>
        </div>
      </div>
    </div>

    <AppAlertModal
      :show="showStatusConfirmation"
      type="confirm"
      title="Konfirmasi Ubah Status"
      :message="`Ubah status ${statusTarget?.barang ?? 'barang ini'} menjadi Sedang Dalam Proses Distribusi?`"
      confirm-text="Ya, Simpan Status"
      cancel-text="Batal"
      @confirm="submitStatusUpdate"
      @cancel="closeStatusConfirmation"
      @close="closeStatusConfirmation"
    />
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import AppAlertModal from '../AppAlertModal.vue'
import AppPagination from './AppPagination.vue'
import {
  useDistribusiStore,
  type DistributionMonitoringItem,
} from '../../stores/distribusi.store'

const store = useDistribusiStore()
const { items, meta, loading, error, updatingId } = storeToRefs(store)

const distributions = computed(() => items.value)
const distributionPerPage = 10
const currentPage = ref(1)
const statusTarget = ref<DistributionMonitoringItem | null>(null)
const showStatusConfirmation = ref(false)
const statusError = ref<string | null>(null)
const pagination = computed(() => meta.value?.pagination ?? {
  current_page: currentPage.value,
  last_page: 1,
  total: distributions.value.length,
  from: distributions.value.length > 0 ? 1 : null,
  to: distributions.value.length > 0 ? distributions.value.length : null,
})

const openStatusModal = (item: DistributionMonitoringItem): void => {
  if (item.statusCode !== 'siap_distribusi') return

  statusTarget.value = item
  statusError.value = null
}

const closeStatusModal = (): void => {
  if (updatingId.value !== null) return

  showStatusConfirmation.value = false
  statusTarget.value = null
  statusError.value = null
}

const openStatusConfirmation = (): void => {
  if (!statusTarget.value) return

  statusError.value = null
  showStatusConfirmation.value = true
}

const closeStatusConfirmation = (): void => {
  if (updatingId.value !== null) return

  showStatusConfirmation.value = false
}

const loadData = async (page = currentPage.value): Promise<void> => {
  currentPage.value = page
  await store.fetchAll({ page, limit: distributionPerPage })
}

const handlePageChange = (page: number): void => {
  void loadData(page)
}

const retryLoadData = (): void => {
  void loadData()
}

const submitStatusUpdate = async (): Promise<void> => {
  const target = statusTarget.value
  if (!target) return

  showStatusConfirmation.value = false
  statusError.value = null
  const updated = await store.updateStatus(target.distribusi_id)

  if (!updated) {
    statusError.value = error.value ?? 'Status distribusi gagal diperbarui.'
    return
  }

  closeStatusModal()
  await loadData(currentPage.value)
}

onMounted(() => {
  void loadData(1)
})

const distDot = (s: string): string => ({
  'Menunggu Distribusi': 'bg-amber-500',
  'Siap Distribusi': 'bg-blue-500',
  'Sedang Dalam Proses Distribusi': 'bg-indigo-500',
  'Dikirim': 'bg-indigo-500',
  'Tertunda': 'bg-rose-500',
  'Diterima Unit': 'bg-green-600',
}[s] || 'bg-gray-400')

const distStatusClass = (s: string): string => ({
  'Menunggu Distribusi': 'bg-amber-50 text-amber-800 border-amber-200',
  'Siap Distribusi': 'bg-blue-50 text-blue-800 border-blue-200',
  'Sedang Dalam Proses Distribusi': 'bg-indigo-50 text-indigo-800 border-indigo-200',
  'Dikirim': 'bg-indigo-50 text-indigo-800 border-indigo-200',
  'Tertunda': 'bg-rose-50 text-rose-800 border-rose-200',
  'Diterima Unit': 'bg-green-50 text-green-800 border-green-200',
}[s] || 'bg-gray-50 text-gray-600 border-gray-200')
</script>
