<template>
  <section class="bg-white border border-gray-200 p-6 app-card app-card-padded">
    <div class="flex justify-between items-center mb-5 app-card-header">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Distribusi Barang</h3>
        <p class="text-xs text-gray-400 mt-0.5">
          Kelola Distribusi — {{ pagination.total }} item tercatat
        </p>
      </div>
      <div
        ref="sortMenuRoot"
        class="relative shrink-0"
        @keydown.esc.stop="sortMenuOpen = false"
      >
        <button
          type="button"
          class="app-icon-button border border-gray-200"
          aria-label="Urutkan data distribusi"
          aria-haspopup="menu"
          :aria-expanded="sortMenuOpen"
          @click.stop="sortMenuOpen = !sortMenuOpen"
        >
          <svg
            class="h-5 w-5"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="1.8"
              d="M4 5h16l-6.5 7.5v5l-3 1.5v-6.5L4 5z"
            />
          </svg>
        </button>
        <div
          v-if="sortMenuOpen"
          role="menu"
          aria-label="Urutkan data distribusi"
          class="absolute right-0 top-full z-30 mt-2 w-48 border border-gray-200 bg-white p-1 shadow-lg"
        >
          <p class="px-3 py-2 text-[10px] font-bold uppercase tracking-widest text-gray-400">
            Tanggal masuk
          </p>
          <button
            type="button"
            role="menuitemradio"
            :aria-checked="sortOrder === 'terlama'"
            class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-xs transition-colors hover:bg-gray-50"
            :class="sortOrder === 'terlama' ? 'bg-gray-50 font-semibold text-gray-800' : 'text-gray-600'"
            @click.stop="selectSort('terlama')"
          >
            <span>Terlama</span>
            <svg
              v-if="sortOrder === 'terlama'"
              class="h-4 w-4 text-indigo-600"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M5 12.5l4 4L19 7"
              />
            </svg>
          </button>
          <button
            type="button"
            role="menuitemradio"
            :aria-checked="sortOrder === 'terbaru'"
            class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-xs transition-colors hover:bg-gray-50"
            :class="sortOrder === 'terbaru' ? 'bg-gray-50 font-semibold text-gray-800' : 'text-gray-600'"
            @click.stop="selectSort('terbaru')"
          >
            <span>Terbaru</span>
            <svg
              v-if="sortOrder === 'terbaru'"
              class="h-4 w-4 text-indigo-600"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M5 12.5l4 4L19 7"
              />
            </svg>
          </button>
        </div>
      </div>
    </div>
    <div
      v-if="error"
      class="mb-4 flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
    >
      <span>{{ error }}</span>
      <button
        type="button"
        class="shrink-0 app-button app-button--secondary app-button--small"
        @click="retryLoadData"
      >
        Coba lagi
      </button>
    </div>
    <div v-if="loading && distributions.length === 0" class="border border-gray-100 px-3 py-8 text-center text-xs text-gray-500">
      Memuat data distribusi dari database...
    </div>
    <div
      v-else-if="distributions.length === 0"
      class="border border-gray-100 px-3 py-8 text-center text-xs text-gray-500"
    >
      Belum ada data distribusi barang.
    </div>
    <div v-else class="app-stagger-rows space-y-2">
      <div
        v-for="(d, index) in distributions"
        :key="d.id"
        class="distribution-row gap-x-3 gap-y-2 border border-gray-100 p-3 text-xs transition-all hover:border-gray-200 hover:bg-gray-50/30 sm:gap-x-4"
      >
        <span class="distribution-row-index min-w-7 shrink-0 font-semibold tabular-nums text-gray-500">
          #{{ (pagination.from ?? 1) + index }}
        </span>
        <div class="distribution-row-item min-w-0">
          <p class="font-semibold text-gray-800 leading-tight truncate">{{ d.barang }}</p>
          <p class="text-gray-400 mt-0.5">Tanggal masuk: {{ d.tanggal }}</p>
        </div>
        <div class="distribution-row-unit min-w-0 break-words">
          <p class="font-semibold text-left text-gray-700">{{ d.unit }}</p>
        </div>
        <div class="distribution-row-status shrink-0 justify-self-end sm:justify-self-stretch">
          <span
            :class="distStatusClass(d.status)"
            class="text-[10px] font-bold px-2 py-1 border uppercase tracking-wide whitespace-nowrap"
            >{{ d.status }}</span
          >
        </div>
        <button
          type="button"
          class="distribution-row-action justify-self-end app-button app-button--secondary"
          @click="openDetail(d)"
        >
          Detail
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
    <Teleport to="body">
      <div
        v-if="statusTarget"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        @keydown.esc.stop="closeStatusModal"
      >
        <div
          class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm"
          @click="closeStatusModal"
        ></div>
        <div
          ref="detailPanel"
          role="dialog"
          aria-modal="true"
          aria-labelledby="distribution-detail-title"
          tabindex="-1"
          class="relative z-10 max-h-[90vh] w-full max-w-2xl overflow-y-auto border border-gray-200 bg-white p-6 shadow-xl"
        >
          <div class="flex items-start justify-between gap-4">
            <div>
              <h3
                id="distribution-detail-title"
                class="text-sm font-bold uppercase tracking-widest text-gray-800"
              >
                Detail Distribusi Barang
              </h3>
              <p class="mt-1 text-xs leading-relaxed text-gray-500">
                {{ statusTarget.id }}
                <span v-if="statusTarget.pembelian_code"
                  >&middot; {{ statusTarget.pembelian_code }}</span
                >
              </p>
            </div>
            <button
              type="button"
              class="app-icon-button"
              aria-label="Tutup detail distribusi"
              :disabled="updatingId !== null"
              @click="closeStatusModal"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M6 18L18 6M6 6l12 12"
                />
              </svg>
            </button>
          </div>

          <dl class="mt-5 grid gap-4 border border-gray-100 bg-gray-50 p-4 text-xs sm:grid-cols-2">
            <div>
              <dt class="font-bold uppercase tracking-widest text-gray-400">Unit Pemesan</dt>
              <dd class="mt-1 break-words font-semibold text-gray-800">
                {{ statusTarget.unit_pemohon || statusTarget.unit }}
              </dd>
            </div>
            <div>
              <dt class="font-bold uppercase tracking-widest text-gray-400">Status Distribusi</dt>
              <dd class="mt-1">
                <span :class="distStatusClass(statusTarget.status)">{{ statusTarget.status }}</span>
              </dd>
            </div>
            <div>
              <dt class="font-bold uppercase tracking-widest text-gray-400">Tanggal Masuk</dt>
              <dd class="mt-1 text-gray-700">{{ statusTarget.tanggal }}</dd>
            </div>
          </dl>

          <div class="mt-5">
            <h4 class="text-xs font-bold uppercase tracking-widest text-gray-800">
              Daftar Barang yang Dipesan
            </h4>
            <ol
              v-if="statusTarget.daftar_barang?.length"
              class="mt-3 divide-y divide-gray-100 border border-gray-100"
            >
              <li
                v-for="(item, index) in statusTarget.daftar_barang"
                :key="item.detail_id"
                class="flex items-start gap-3 p-3 text-xs"
              >
                <span class="mt-0.5 text-gray-400">{{ index + 1 }}.</span>
                <div class="min-w-0 flex-1">
                  <p class="break-words font-semibold text-gray-800">{{ item.nama_barang }}</p>
                  <p
                    v-if="item.spesifikasi"
                    class="mt-1 whitespace-pre-line break-words leading-relaxed text-gray-500"
                  >
                    {{ item.spesifikasi }}
                  </p>
                </div>
                <p class="shrink-0 font-semibold text-gray-700">
                  {{ item.jumlah }} {{ item.satuan }}
                </p>
              </li>
            </ol>
            <p v-else class="mt-3 border border-gray-100 p-4 text-xs text-gray-500">
              Detail barang belum tersedia.
            </p>
          </div>

          <fieldset v-if="editingStatus" class="mt-5 border border-gray-200 p-4">
            <legend class="px-1 text-[10px] font-bold uppercase tracking-widest text-gray-500">
              Pilih Status Berikutnya
            </legend>
            <p class="text-xs leading-relaxed text-gray-500">
              Pilih satu status berdasarkan kondisi barang.
            </p>
            <div class="mt-3 grid gap-2">
              <label
                class="flex min-h-12 cursor-pointer items-center justify-between gap-3 border bg-white px-3 py-2.5 transition-colors focus-within:ring-2 focus-within:ring-indigo-200"
                :class="selectedStatus === 'sedang_dalam_proses_distribusi'
                  ? 'border-indigo-500 bg-indigo-50'
                  : 'border-gray-200 hover:border-indigo-300'"
              >
                <span :class="distStatusClass('Sedang Dalam Proses Distribusi')">
                  Sedang Dalam Proses Distribusi
                </span>
                <input
                  :checked="selectedStatus === 'sedang_dalam_proses_distribusi'"
                  type="radio"
                  name="distribution-next-status"
                  value="sedang_dalam_proses_distribusi"
                  aria-label="Sedang Dalam Proses Distribusi"
                  class="h-4 w-4 shrink-0 accent-indigo-600"
                  :disabled="updatingId !== null"
                  @change="selectStatus('sedang_dalam_proses_distribusi')"
                />
              </label>
              <label
                class="flex min-h-12 cursor-pointer items-center justify-between gap-3 border bg-white px-3 py-2.5 transition-colors focus-within:ring-2 focus-within:ring-rose-200"
                :class="selectedStatus === 'barang_belum_lengkap_sesuai'
                  ? 'border-rose-400 bg-rose-50'
                  : 'border-gray-200 hover:border-rose-300'"
              >
                <span :class="distStatusClass('Barang Belum Lengkap/Sesuai')">
                  Barang Belum Lengkap/Sesuai
                </span>
                <input
                  :checked="selectedStatus === 'barang_belum_lengkap_sesuai'"
                  type="radio"
                  name="distribution-next-status"
                  value="barang_belum_lengkap_sesuai"
                  aria-label="Barang Belum Lengkap/Sesuai"
                  class="h-4 w-4 shrink-0 accent-rose-600"
                  :disabled="updatingId !== null"
                  @change="selectStatus('barang_belum_lengkap_sesuai')"
                />
              </label>
            </div>
          </fieldset>

          <p
            v-if="statusError"
            class="mt-3 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
          >
            {{ statusError }}
          </p>
          <p
            v-if="statusFeedback"
            role="status"
            class="mt-3 border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-700"
          >
            {{ statusFeedback }}
          </p>

          <div class="mt-6 flex justify-end gap-2 border-t border-gray-200 pt-4">
            <button
              v-if="!editingStatus"
              type="button"
              class="app-button app-button--secondary"
              :disabled="updatingId !== null"
              @click="closeStatusModal"
            >
              Tutup
            </button>
            <button
              v-if="!editingStatus && statusTarget.can_update_status"
              type="button"
              class="app-button app-button--primary"
              @click="startStatusEdit"
            >
              Ubah Status
            </button>
            <button
              v-if="editingStatus"
              type="button"
              class="app-button app-button--secondary"
              :disabled="updatingId !== null"
              @click="cancelStatusEdit"
            >
              Batal
            </button>
            <button
              v-if="editingStatus"
              type="button"
              class="app-button app-button--primary"
              :disabled="updatingId !== null"
              @click="openStatusConfirmation"
            >
              {{ updatingId !== null ? 'Menyimpan...' : 'Simpan Status' }}
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <AppAlertModal
      :show="showStatusConfirmation"
      type="confirm"
      title="Konfirmasi Ubah Status"
      :message="`Ubah status distribusi ${statusTarget?.id ?? ''} untuk ${statusTarget?.unit_pemohon || statusTarget?.unit || 'unit pemesan'} menjadi ${selectedStatusLabel}?`"
      confirm-text="Ya, Simpan Status"
      cancel-text="Batal"
      @confirm="submitStatusUpdate"
      @cancel="closeStatusConfirmation"
      @close="closeStatusConfirmation"
    />
  </section>
</template>

<script setup lang="ts">
import { statusBadgeClass } from '@/utils/statusStyle'

import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import AppAlertModal from '../AppAlertModal.vue'
import AppPagination from './AppPagination.vue'
import {
  useDistribusiStore,
  type DistributionMonitoringItem,
  type DistributionSortOrder,
} from '../../stores/distribusi.store'

type DistributionUpdateStatus =
  | 'sedang_dalam_proses_distribusi'
  | 'barang_belum_lengkap_sesuai'

const store = useDistribusiStore()
const { items, meta, loading, error, updatingId } = storeToRefs(store)

const distributions = computed(() => items.value)
const distributionPerPage = 10
const currentPage = ref(1)
const sortOrder = ref<DistributionSortOrder>('terlama')
const sortMenuOpen = ref(false)
const sortMenuRoot = ref<HTMLElement | null>(null)
const statusTarget = ref<DistributionMonitoringItem | null>(null)
const showStatusConfirmation = ref(false)
const statusError = ref<string | null>(null)
const statusFeedback = ref('')
const editingStatus = ref(false)
const selectedStatus = ref<DistributionUpdateStatus>('sedang_dalam_proses_distribusi')
const selectedStatusLabel = computed(() =>
  selectedStatus.value === 'barang_belum_lengkap_sesuai'
    ? 'Barang Belum Lengkap/Sesuai'
    : 'Sedang Dalam Proses Distribusi',
)
const detailPanel = ref<HTMLElement | null>(null)
let detailTrigger: HTMLElement | null = null
const pagination = computed(
  () =>
    meta.value?.pagination ?? {
      current_page: currentPage.value,
      last_page: 1,
      total: distributions.value.length,
      from: distributions.value.length > 0 ? 1 : null,
      to: distributions.value.length > 0 ? distributions.value.length : null,
    },
)

const openDetail = async (item: DistributionMonitoringItem): Promise<void> => {
  detailTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null
  statusTarget.value = item
  statusError.value = null
  statusFeedback.value = ''
  editingStatus.value = false
  selectedStatus.value = 'sedang_dalam_proses_distribusi'
  await nextTick()
  detailPanel.value?.focus()
}

const closeStatusModal = (): void => {
  if (updatingId.value !== null) return

  showStatusConfirmation.value = false
  statusTarget.value = null
  statusError.value = null
  statusFeedback.value = ''
  editingStatus.value = false
  selectedStatus.value = 'sedang_dalam_proses_distribusi'
  detailTrigger?.focus()
}

const startStatusEdit = (): void => {
  selectedStatus.value = 'sedang_dalam_proses_distribusi'
  statusError.value = null
  statusFeedback.value = ''
  editingStatus.value = true
}

const selectStatus = (status: DistributionUpdateStatus): void => {
  selectedStatus.value = status
  statusError.value = null
}

const cancelStatusEdit = (): void => {
  editingStatus.value = false
  selectedStatus.value = 'sedang_dalam_proses_distribusi'
  statusError.value = null
}

const selectSort = (order: DistributionSortOrder): void => {
  sortMenuOpen.value = false

  if (sortOrder.value === order) return

  sortOrder.value = order
  void loadData(1)
}

const openStatusConfirmation = (): void => {
  if (
    !statusTarget.value ||
    !editingStatus.value ||
    statusTarget.value.can_update_status !== true
  )
    return

  statusError.value = null
  showStatusConfirmation.value = true
}

const closeStatusConfirmation = (): void => {
  if (updatingId.value !== null) return

  showStatusConfirmation.value = false
}

const loadData = async (page = currentPage.value): Promise<void> => {
  currentPage.value = page
  await store.fetchAll({ page, limit: distributionPerPage, sort: sortOrder.value })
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
  const updated = await store.updateStatus(target.distribusi_id, selectedStatus.value)

  if (!updated) {
    statusError.value = error.value ?? 'Status distribusi gagal diperbarui.'
    return
  }

  statusTarget.value = updated
  editingStatus.value = false
  statusFeedback.value = `Status distribusi berhasil diperbarui menjadi ${selectedStatusLabel.value}.`
  await loadData(currentPage.value)
}

onMounted(() => {
  document.addEventListener('pointerdown', closeSortMenuOnOutsideClick)
  void loadData(1)
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', closeSortMenuOnOutsideClick)
})

const closeSortMenuOnOutsideClick = (event: PointerEvent): void => {
  if (
    event.target instanceof Node &&
    !sortMenuRoot.value?.contains(event.target)
  ) {
    sortMenuOpen.value = false
  }
}

const distStatusClass = (status: string | null | undefined) => statusBadgeClass(status)
</script>

<style scoped>
.distribution-row {
  display: grid;
  grid-template-columns: 1.75rem minmax(0, 1fr) minmax(9rem, 12rem) minmax(14rem, max-content) max-content;
  align-items: center;
}

.distribution-row-index { grid-column: 1; }
.distribution-row-item { grid-column: 2; }
.distribution-row-unit { grid-column: 3; }
.distribution-row-status { grid-column: 4; }
.distribution-row-action { grid-column: 5; }

@media (max-width: 639px) {
  .distribution-row {
    grid-template-columns: 1.75rem minmax(0, 1fr) auto;
    align-items: start;
  }
  .distribution-row-item { grid-column: 2 / 4; }
  .distribution-row-unit { grid-column: 2; grid-row: 2; }
  .distribution-row-status { grid-column: 3; grid-row: 2; }
  .distribution-row-action { grid-column: 3; grid-row: 3; }
}
</style>
