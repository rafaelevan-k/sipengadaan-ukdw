<template>
  <section class="mb-6 border border-gray-200 bg-white">
    <div class="border-b border-gray-100 px-6 py-4">
      <div class="mb-4 flex items-start justify-between gap-4">
        <div>
          <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            Monitoring Pembelian
          </h3>
          <p class="mt-0.5 text-xs text-gray-400">
            Pantau PO, barang, supplier, dan status pembelian dalam satu daftar.
          </p>
        </div>
        <button
          type="button"
          class="flex items-center gap-2 bg-[#2F6B3F] px-4 py-2 text-sm font-bold text-white hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="supplierLoading"
          @click="openCreateModal()"
        >
          <span class="text-lg leading-none">+</span> Buat PO Baru
        </button>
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

      <div
        class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5"
        aria-label="Filter pembelian"
        role="search"
      >
        <input
          v-model="searchQuery"
          type="search"
          placeholder="Cari ID PO, barang, atau supplier..."
          aria-label="Cari pembelian"
          class="border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none placeholder:text-gray-300 focus:border-[#2F6B3F] xl:col-span-2"
        />
        <select
          v-model="selectedStatus"
          aria-label="Filter status pembelian"
          class="border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none focus:border-[#2F6B3F]"
        >
          <option value="">Semua Status</option>
          <option v-for="status in filterStatusOptions" :key="status.value" :value="status.value">
            {{ status.label }}
          </option>
        </select>
        <select
          v-model="selectedSupplierId"
          aria-label="Filter supplier"
          class="border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none focus:border-[#2F6B3F]"
        >
          <option :value="null">Semua Supplier</option>
          <option
            v-for="supplier in suppliers"
            :key="supplier.supplier_id"
            :value="supplier.supplier_id"
          >
            {{ supplier.supplier_name }}
          </option>
        </select>
        <button
          type="button"
          class="border border-gray-300 bg-gray-100 px-4 py-2 text-sm font-bold text-gray-600 hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-50 sm:col-span-2 xl:col-span-1"
          :disabled="loading"
          @click="resetFilters"
        >
          Reset Filter
        </button>
      </div>
    </div>

    <div v-if="loading" class="px-6 py-12 text-center text-sm font-semibold text-gray-500">
      Memuat data pembelian dari database...
    </div>
    <div v-else class="overflow-x-auto">
      <table class="w-full min-w-[930px] table-fixed border-collapse text-left text-xs">
        <caption class="sr-only">
          Daftar PO pembelian
        </caption>
        <colgroup>
          <col class="w-[15%]" />
          <col class="w-[24%]" />
          <col class="w-[19%]" />
          <col class="w-[14%]" />
          <col class="w-[18%]" />
          <col class="w-[10%]" />
        </colgroup>
        <thead>
          <tr
            class="border-b border-gray-100 bg-gray-50/60 text-[10px] font-bold uppercase tracking-widest text-gray-400"
          >
            <th class="whitespace-nowrap px-5 py-3.5">ID PBL</th>
            <th class="whitespace-nowrap px-5 py-3.5">Barang</th>
            <th class="whitespace-nowrap px-5 py-3.5">Supplier</th>
            <th class="whitespace-nowrap px-5 py-3.5">Tanggal</th>
            <th class="whitespace-nowrap px-5 py-3.5">Status Pembelian</th>
            <th class="whitespace-nowrap px-5 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr
            v-for="p in purchases"
            :key="p.pembelian_id ?? p.permohonan_id"
            class="transition-colors hover:bg-[#f7faf7]"
          >
            <td class="px-5 py-4 align-middle">
              <p class="truncate font-mono text-sm font-bold tracking-tight text-gray-800" :title="p.id">
                {{ p.id }}
              </p>
              <span
                class="mt-1.5 inline-flex max-w-full items-center gap-1 border border-gray-200 bg-gray-50 px-1.5 py-0.5 font-mono text-[9px] font-semibold text-gray-500"
                :title="p.permohonan_code || `PRM-${p.permohonan_id}`"
              >
                <span class="font-sans text-[8px] font-bold uppercase tracking-wide text-gray-400"
                  >ID PRM</span
                >
                <span class="truncate">{{ p.permohonan_code || `PRM-${p.permohonan_id}` }}</span>
              </span>
            </td>
            <td class="px-5 py-4 align-middle">
              <p class="line-clamp-2 font-semibold leading-5 text-gray-800" :title="p.barang">
                {{ p.barang }}
              </p>
              <p class="mt-1 text-[10px] text-gray-400">{{ p.qty }}</p>
            </td>
            <td class="px-5 py-4 align-middle">
              <p class="line-clamp-2 font-semibold leading-5 text-gray-800" :title="p.supplier">
                {{ p.supplier }}
              </p>
              <p class="mt-1 truncate text-[10px] text-gray-400" :title="p.supplierType">
                {{ p.supplierType }}
              </p>
            </td>
            <td class="px-5 py-4 align-middle">
              <p class="whitespace-nowrap font-medium text-gray-600">{{ p.tanggal }}</p>
              <p class="mt-1 text-[10px] text-gray-400">Tanggal pemesanan</p>
            </td>
            <td class="px-5 py-4 align-middle">
              <span
                :class="statusClass(p.status)"
                class="inline-flex max-w-full border px-2 py-1 text-[10px] font-bold uppercase leading-4 tracking-wide"
              >
                {{ p.status }}
              </span>
            </td>
            <td class="px-5 py-4 text-right align-middle">
              <button
                type="button"
                class="border border-[#2F6B3F] px-3 py-1.5 text-[11px] font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                @click="openDetailModal(p)"
              >
                Detail
              </button>
            </td>
          </tr>
          <tr v-if="purchases.length === 0">
            <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500">
              Belum ada PO yang sesuai dengan filter.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <AppPagination
      :current-page="pagination.current_page"
      :last-page="pagination.last_page"
      :total="pagination.total"
      :from="pagination.from"
      :to="pagination.to"
      label="pembelian"
      :disabled="loading"
      @change="handlePageChange"
    />
  </section>

  <!-- Purchase detail -->
  <div
    v-if="showDetailModal && selectedPurchase"
    class="fixed inset-0 z-40 flex items-center justify-center p-4"
    @click.self="closeDetailModal"
  >
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeDetailModal"></div>
    <div
      class="relative z-10 flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl"
    >
      <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-6 py-4">
        <div>
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            {{ selectedPurchase.pembelian_id === null ? 'Detail Permohonan' : 'Detail PO' }}
          </h2>
          <p class="mt-1 font-mono text-xs text-gray-400">
            {{
              selectedPurchase.pembelian_id === null
                ? selectedPurchase.permohonan_code || `PRM-${selectedPurchase.permohonan_id}`
                : selectedPurchase.id
            }}
          </p>
        </div>
        <button
          type="button"
          class="text-xl leading-none text-gray-400 hover:text-gray-600"
          aria-label="Tutup detail"
          @click="closeDetailModal"
        >
          &times;
        </button>
      </div>

      <div class="flex-1 space-y-6 overflow-y-auto p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <p class="detail-label">Permohonan Pengadaan</p>
            <p class="font-mono text-sm text-gray-700">
              {{ selectedPurchase.permohonan_code || `PRM-${selectedPurchase.permohonan_id}` }}
            </p>
          </div>
          <div>
            <p class="detail-label">Supplier</p>
            <p class="text-sm font-bold text-gray-800">{{ selectedPurchase.supplier }}</p>
            <p class="mt-0.5 text-xs text-gray-500">{{ selectedPurchase.supplierType }}</p>
          </div>
          <div>
            <p class="detail-label">Tanggal Pemesanan</p>
            <p class="text-sm text-gray-700">{{ selectedPurchase.tanggal }}</p>
          </div>
          <div>
            <p class="detail-label">Barang</p>
            <p class="text-sm font-bold text-gray-800">{{ selectedPurchase.barang }}</p>
            <p class="mt-0.5 text-xs text-gray-500">{{ selectedPurchase.qty }}</p>
          </div>
          <div>
            <p class="detail-label">Status Pembelian</p>
            <span
              :class="statusClass(selectedPurchase.status)"
              class="border px-2 py-1 text-[10px] font-bold uppercase"
            >
              {{ selectedPurchase.status }}
            </span>
          </div>
          <div>
            <p class="detail-label">Unit Pemohon</p>
            <p class="text-sm text-gray-700">{{ selectedPurchase.unit_pemohon || '-' }}</p>
          </div>
          <div>
            <p class="detail-label">Pengaju</p>
            <p class="text-sm text-gray-700">{{ selectedPurchase.nama_pengaju || '-' }}</p>
          </div>
          <div v-if="selectedPurchase.estimasi_anggaran !== undefined">
            <p class="detail-label">Estimasi Anggaran</p>
            <p class="text-sm font-bold text-[#2F6B3F]">
              {{ formatRupiah(selectedPurchase.estimasi_anggaran) }}
            </p>
          </div>
          <div v-if="selectedPurchase.tanggal_dibutuhkan_iso">
            <p class="detail-label">Tanggal Dibutuhkan</p>
            <p class="text-sm text-gray-700">{{ selectedPurchase.tanggal_dibutuhkan_iso }}</p>
          </div>
        </div>

        <div
          v-if="
            selectedPurchase.source === 'permohonan' && selectedPurchase.can_create_po === false
          "
          class="border border-amber-200 bg-amber-50 px-3 py-3 text-xs leading-5 text-amber-800"
        >
          PO belum dapat dibuat karena jejak approval Unit Logistik, Kepala Biro 2, atau Wakil
          Rektor 2 belum lengkap. Setelah approval selesai, data ini akan menjadi kandidat pembuatan
          PO.
        </div>

        <div v-if="selectedPurchase.alasan" class="border-t border-gray-100 pt-5">
          <p class="detail-label">Alasan Permintaan</p>
          <p class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700">
            {{ selectedPurchase.alasan }}
          </p>
        </div>

        <div v-if="selectedPurchase.approval?.length" class="border-t border-gray-100 pt-5">
          <p class="detail-label">Jejak Approval</p>
          <div class="mt-3 divide-y divide-gray-100 border border-gray-100">
            <div
              v-for="approval in selectedPurchase.approval"
              :key="approval.approval_id"
              class="flex flex-col gap-1 px-3 py-2 text-xs sm:flex-row sm:items-center sm:justify-between"
            >
              <span class="font-semibold text-gray-700">{{ approval.level_label }}</span>
              <span :class="approvalStatusClass(approval.status)" class="font-bold">
                {{ approval.status }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4">
        <template v-if="selectedPurchase.pembelian_id !== null">
          <button
            type="button"
            class="border border-blue-300 px-4 py-2 text-xs font-bold text-blue-600 hover:bg-blue-50"
            @click="editFromDetail"
          >
            Edit PO
          </button>
          <button
            type="button"
            class="border border-rose-300 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50"
            @click="deleteFromDetail"
          >
            Hapus PO
          </button>
        </template>
        <button
          v-else-if="selectedPurchase.can_create_po !== false"
          type="button"
          class="border border-[#2F6B3F] px-4 py-2 text-xs font-bold text-[#2F6B3F] hover:bg-[#2F6B3F] hover:text-white"
          @click="createFromDetail"
        >
          Buat PO
        </button>
        <button
          type="button"
          class="border border-gray-300 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100"
          @click="closeDetailModal"
        >
          Tutup
        </button>
      </div>
    </div>
  </div>

  <!-- Create and update form -->
  <div
    v-if="showFormModal"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    @click.self="closeFormModal"
  >
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeFormModal"></div>
    <div
      class="relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl"
    >
      <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-6 py-4">
        <div>
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            {{ editingPurchaseId ? 'Edit PO' : 'Buat PO Baru' }}
          </h2>
          <p class="mt-1 text-xs text-gray-400">
            PO hanya dapat dibuat setelah seluruh approval yang diwajibkan selesai.
          </p>
        </div>
        <button
          type="button"
          class="text-xl leading-none text-gray-400 hover:text-gray-600"
          aria-label="Tutup form PO"
          @click="closeFormModal"
        >
          &times;
        </button>
      </div>

      <form class="flex-1 space-y-5 overflow-y-auto p-6" @submit.prevent="submitForm">
        <div v-if="error" class="border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
          {{ error }}
        </div>

        <div v-if="!editingPurchaseId">
          <label for="purchase-request" class="form-label">Permohonan Disetujui</label>
          <select
            id="purchase-request"
            v-model.number="purchaseForm.permohonan_id"
            class="form-control"
            :class="{ 'border-rose-400': fieldError('permohonan_id') }"
            required
          >
            <option :value="null" disabled>Pilih permohonan yang sudah disetujui</option>
            <option
              v-for="request in availableRequests"
              :key="request.permohonan_id"
              :value="request.permohonan_id"
            >
              PRM #{{ request.permohonan_id }} - {{ request.unit_pemohon || 'Unit pemohon' }} -
              {{ request.barang }}
            </option>
          </select>
          <p v-if="availableRequests.length === 0" class="mt-1 text-xs text-amber-700">
            Belum ada permohonan yang lolos approval dan belum memiliki PO aktif.
          </p>
          <p v-if="fieldError('permohonan_id')" class="field-error">
            {{ fieldError('permohonan_id') }}
          </p>
        </div>
        <div v-else class="border border-gray-100 bg-gray-50 px-3 py-3">
          <p class="form-label">Permohonan Pengadaan</p>
          <p class="font-mono text-sm text-gray-700">
            {{ selectedFormRequest?.permohonan_code || `PRM-${purchaseForm.permohonan_id}` }}
          </p>
          <p class="mt-1 text-xs text-gray-500">
            {{ selectedFormRequest?.barang || 'Detail barang tidak tersedia' }}
          </p>
        </div>

        <div>
          <label for="purchase-supplier" class="form-label">Supplier</label>
          <select
            id="purchase-supplier"
            v-model.number="purchaseForm.supplier_id"
            class="form-control"
            :class="{ 'border-rose-400': fieldError('supplier_id') }"
            :disabled="supplierLoading"
            required
          >
            <option :value="null" disabled>
              {{ supplierLoading ? 'Memuat supplier...' : 'Pilih supplier' }}
            </option>
            <option
              v-for="supplier in suppliers"
              :key="supplier.supplier_id"
              :value="supplier.supplier_id"
            >
              {{ supplier.supplier_name }} - {{ supplier.jenis_barang }}
            </option>
          </select>
          <p v-if="supplierError" class="field-error">{{ supplierError }}</p>
          <p v-if="fieldError('supplier_id')" class="field-error">
            {{ fieldError('supplier_id') }}
          </p>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
          <div>
            <label for="purchase-date" class="form-label">Tanggal Pemesanan</label>
            <input
              id="purchase-date"
              v-model="purchaseForm.tgl_pesan"
              type="date"
              class="form-control"
              :class="{ 'border-rose-400': fieldError('tgl_pesan') }"
              required
            />
            <p v-if="fieldError('tgl_pesan')" class="field-error">{{ fieldError('tgl_pesan') }}</p>
          </div>
          <div>
            <label for="purchase-status" class="form-label">Status Pembelian</label>
            <select
              id="purchase-status"
              v-model="purchaseForm.pembelian_status"
              class="form-control"
            >
              <option
                v-for="status in purchaseStatusOptions"
                :key="status.value"
                :value="status.value"
              >
                {{ status.label }}
              </option>
            </select>
            <p v-if="fieldError('pembelian_status')" class="field-error">
              {{ fieldError('pembelian_status') }}
            </p>
          </div>
        </div>

        <div class="border border-amber-200 bg-amber-50 px-3 py-3 text-xs leading-5 text-amber-800">
          Sistem akan memvalidasi ulang verifikasi Unit Logistik, approval Kepala Biro 2, dan
          approval Wakil Rektor 2 jika memang diwajibkan pada permohonan.
        </div>

        <div class="flex justify-end gap-2 border-t border-gray-200 pt-5">
          <button
            type="button"
            class="border border-gray-300 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100"
            @click="closeFormModal"
          >
            Batal
          </button>
          <button
            type="submit"
            class="bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving || supplierLoading"
          >
            {{ saving ? 'Menyimpan...' : editingPurchaseId ? 'Simpan Perubahan' : 'Buat PO' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <AppAlertModal
    :show="showDeleteConfirm"
    type="warning"
    title="Konfirmasi Penghapusan"
    :message="deleteConfirmationMessage"
    :persistent="deleting"
    :confirm-text="deleting ? 'Menghapus...' : 'Ya, Delete'"
    cancel-text="Batal"
    confirm-button-class="bg-rose-600 hover:bg-rose-700 focus:ring-rose-600"
    @confirm="executeDelete"
    @cancel="closeDeleteConfirmation"
    @close="closeDeleteConfirmation"
  />

  <AppAlertModal
    :show="feedback.show"
    :type="feedback.type"
    :title="feedback.title"
    :message="feedback.message"
    confirm-text="Tutup"
    @confirm="closeFeedback"
    @close="closeFeedback"
  />
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import AppAlertModal from '../AppAlertModal.vue'
import AppPagination from './AppPagination.vue'
import {
  usePembelianStore,
  type PurchaseMonitoringItem,
  type PurchasePayload,
  type PurchaseStatusCode,
} from '../../stores/pembelian.store'
import { useSupplierStore } from '../../stores/supplier.store'

type FeedbackType = 'success' | 'info' | 'deleted' | 'error'

interface PurchaseFormState {
  permohonan_id: number | null
  supplier_id: number | null
  tgl_pesan: string
  pembelian_status: PurchaseStatusCode
}

const purchaseStore = usePembelianStore()
const supplierStore = useSupplierStore()
const { items, meta, loading, saving, deleting, error, validationErrors } =
  storeToRefs(purchaseStore)
const {
  items: suppliers,
  loading: supplierLoading,
  error: supplierError,
} = storeToRefs(supplierStore)

const purchases = computed(() => items.value)
const availableRequests = computed(() => meta.value?.available_requests ?? [])
const purchasePerPage = 10
const currentPage = ref(1)
const searchQuery = ref('')
const selectedStatus = ref('')
const selectedSupplierId = ref<number | null>(null)
const pagination = computed(
  () =>
    meta.value?.pagination ?? {
      current_page: currentPage.value,
      last_page: 1,
      total: purchases.value.length,
      from: purchases.value.length > 0 ? 1 : null,
      to: purchases.value.length > 0 ? purchases.value.length : null,
    },
)

const purchaseStatusOptions: Array<{ value: PurchaseStatusCode; label: string }> = [
  { value: 'dipesan', label: 'Dipesan' },
  { value: 'diproses', label: 'Diproses' },
  { value: 'barang_diterima', label: 'Barang Diterima' },
  { value: 'selesai', label: 'Selesai' },
  { value: 'dibatalkan', label: 'Dibatalkan' },
]

const filterStatusOptions = [
  { value: 'dipesan', label: 'Dipesan' },
  { value: 'diproses', label: 'Diproses' },
  { value: 'barang_diterima', label: 'Barang Diterima' },
  { value: 'selesai', label: 'Selesai' },
]

const todayValue = (): string => {
  const today = new Date()
  const year = today.getFullYear()
  const month = String(today.getMonth() + 1).padStart(2, '0')
  const day = String(today.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

const emptyPurchaseForm = (): PurchaseFormState => ({
  permohonan_id: null,
  supplier_id: null,
  tgl_pesan: todayValue(),
  pembelian_status: 'dipesan',
})

const purchaseForm = reactive<PurchaseFormState>(emptyPurchaseForm())
const selectedPurchase = ref<PurchaseMonitoringItem | null>(null)
const editingPurchaseId = ref<number | null>(null)
const deleteTarget = ref<PurchaseMonitoringItem | null>(null)
const showDetailModal = ref(false)
const showFormModal = ref(false)
const showDeleteConfirm = ref(false)
const selectedFormRequest = computed(() => {
  if (purchaseForm.permohonan_id === null) return null

  return (
    availableRequests.value.find(
      (request) => request.permohonan_id === purchaseForm.permohonan_id,
    ) ??
    purchases.value.find((purchase) => purchase.permohonan_id === purchaseForm.permohonan_id) ??
    null
  )
})

const feedback = reactive<{
  show: boolean
  type: FeedbackType
  title: string
  message: string
}>({
  show: false,
  type: 'success',
  title: '',
  message: '',
})

const loadData = async (page = currentPage.value): Promise<void> => {
  currentPage.value = page
  await purchaseStore.fetchAll({
    q: searchQuery.value.trim(),
    status: selectedStatus.value,
    supplier_id: selectedSupplierId.value ?? undefined,
    page,
    limit: purchasePerPage,
  })
}

const handlePageChange = (page: number): void => {
  void loadData(page)
}

let filterTimer: ReturnType<typeof setTimeout> | null = null

const scheduleFilter = (): void => {
  if (filterTimer) clearTimeout(filterTimer)

  filterTimer = setTimeout(() => {
    filterTimer = null
    void loadData(1)
  }, 250)
}

const resetFilters = (): void => {
  searchQuery.value = ''
  selectedStatus.value = ''
  selectedSupplierId.value = null
}

const retryLoadData = (): void => {
  void loadData()
}

watch([searchQuery, selectedStatus, selectedSupplierId], scheduleFilter)

onBeforeUnmount(() => {
  if (filterTimer) clearTimeout(filterTimer)
})

const fieldError = (field: string): string | null => validationErrors.value[field]?.[0] ?? null

const resetMessages = (): void => {
  error.value = null
  validationErrors.value = {}
}

const openCreateModal = (request?: PurchaseMonitoringItem): void => {
  resetMessages()
  editingPurchaseId.value = null
  selectedPurchase.value = null
  Object.assign(purchaseForm, emptyPurchaseForm(), {
    permohonan_id: request?.permohonan_id ?? null,
  })
  showFormModal.value = true

  if (suppliers.value.length === 0 && !supplierLoading.value) {
    void supplierStore.fetchAll()
  }
}

const isPurchaseStatus = (status: string): status is PurchaseStatusCode =>
  purchaseStatusOptions.some((option) => option.value === status)

const openEditModal = (purchase: PurchaseMonitoringItem): void => {
  if (purchase.pembelian_id === null) return

  resetMessages()
  editingPurchaseId.value = purchase.pembelian_id
  selectedPurchase.value = null
  Object.assign(purchaseForm, {
    permohonan_id: purchase.permohonan_id,
    supplier_id: purchase.supplier_id,
    tgl_pesan: purchase.tanggal_iso ?? todayValue(),
    pembelian_status: isPurchaseStatus(purchase.status_code)
      ? purchase.status_code
      : 'dipesan',
  })
  showFormModal.value = true

  if (suppliers.value.length === 0 && !supplierLoading.value) {
    void supplierStore.fetchAll()
  }
}

const closeFormModal = (): void => {
  showFormModal.value = false
  editingPurchaseId.value = null
  resetMessages()
}

const openDetailModal = (purchase: PurchaseMonitoringItem): void => {
  selectedPurchase.value = purchase
  showDetailModal.value = true
}

const closeDetailModal = (): void => {
  showDetailModal.value = false
  selectedPurchase.value = null
}

const editFromDetail = (): void => {
  if (!selectedPurchase.value) return
  const purchase = selectedPurchase.value
  closeDetailModal()
  openEditModal(purchase)
}

const createFromDetail = (): void => {
  if (!selectedPurchase.value) return
  const request = selectedPurchase.value
  closeDetailModal()
  openCreateModal(request)
}

const deleteFromDetail = (): void => {
  if (!selectedPurchase.value) return
  const purchase = selectedPurchase.value
  closeDetailModal()
  openDeleteConfirmation(purchase)
}

const submitForm = async (): Promise<void> => {
  resetMessages()

  const payload: PurchasePayload = {
    supplier_id: Number(purchaseForm.supplier_id),
    tgl_pesan: purchaseForm.tgl_pesan,
    pembelian_status: purchaseForm.pembelian_status,
  }

  if (!editingPurchaseId.value) {
    payload.permohonan_id = Number(purchaseForm.permohonan_id)
  }

  const saved = await purchaseStore.save(payload, editingPurchaseId.value ?? undefined)
  if (!saved) return

  const action = editingPurchaseId.value ? 'diperbarui' : 'dibuat'
  closeFormModal()
  await loadData(currentPage.value)
  showFeedback(
    action === 'dibuat' ? 'success' : 'info',
    action === 'dibuat' ? 'PO Berhasil Dibuat' : 'PO Berhasil Diperbarui',
    `${saved.id} berhasil ${action}.`,
  )
}

const deleteConfirmationMessage = computed(() => {
  if (!deleteTarget.value) return ''
  return `${deleteTarget.value.id} akan dihapus permanen. PO yang sudah memiliki invoice atau distribusi barang tidak dapat dihapus.`
})

const openDeleteConfirmation = (purchase: PurchaseMonitoringItem): void => {
  if (purchase.pembelian_id === null) return

  resetMessages()
  deleteTarget.value = purchase
  showDeleteConfirm.value = true
}

const closeDeleteConfirmation = (): void => {
  if (deleting.value) return
  showDeleteConfirm.value = false
  deleteTarget.value = null
}

const executeDelete = async (): Promise<void> => {
  const target = deleteTarget.value
  if (!target?.pembelian_id) return

  const removed = await purchaseStore.remove(target.pembelian_id)
  if (!removed) {
    const message = error.value ?? 'PO gagal dihapus.'
    closeDeleteConfirmation()
    showFeedback('error', 'PO Tidak Dapat Dihapus', message)
    return
  }

  closeDeleteConfirmation()
  await loadData(currentPage.value)
  showFeedback('deleted', 'PO Berhasil Dihapus', `${target.id} berhasil dihapus.`)
}

const showFeedback = (type: FeedbackType, title: string, message: string): void => {
  feedback.type = type
  feedback.title = title
  feedback.message = message
  feedback.show = true
}

const closeFeedback = (): void => {
  feedback.show = false
}

const formatRupiah = (amount: number | null | undefined): string => {
  if (amount === null || amount === undefined) return '-'
  return `Rp ${new Intl.NumberFormat('id-ID').format(amount)}`
}

const approvalStatusClass = (status: string): string => {
  const approved = ['disetujui', 'Disetujui'].includes(status)
  return approved ? 'text-emerald-700' : 'text-amber-700'
}

const statusClass = (status: string): string =>
  ({
    Dipesan: 'border-blue-200 bg-blue-50 text-blue-800',
    Diproses: 'border-blue-200 bg-blue-50 text-blue-800',
    'Barang Diterima': 'border-amber-200 bg-amber-50 text-amber-800',
    Selesai: 'border-green-200 bg-green-50 text-green-800',
    'Menunggu Pembuatan PO': 'border-amber-200 bg-amber-50 text-amber-800',
    Dibatalkan: 'border-rose-200 bg-rose-50 text-rose-700',
  })[status] || 'border-gray-200 bg-gray-50 text-gray-600'

onMounted(() => {
  void loadData(1)
  void supplierStore.fetchAll()
})
</script>

<style scoped>
.detail-label,
.form-label {
  display: block;
  margin-bottom: 0.25rem;
  color: #6b7280;
  font-size: 0.625rem;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.form-control {
  width: 100%;
  border: 1px solid #d1d5db;
  background: #fff;
  padding: 0.625rem 0.75rem;
  color: #374151;
  font-size: 0.875rem;
  outline: none;
  transition:
    border-color 150ms ease,
    box-shadow 150ms ease;
}

.form-control:focus {
  border-color: #2f6b3f;
  box-shadow: 0 0 0 1px #2f6b3f;
}

.form-control:disabled {
  cursor: not-allowed;
  background: #f3f4f6;
}

.field-error {
  margin-top: 0.25rem;
  color: #e11d48;
  font-size: 0.75rem;
}
</style>
