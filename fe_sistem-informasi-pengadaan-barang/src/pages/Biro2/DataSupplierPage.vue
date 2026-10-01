<template>
  <Biro2Layout>
    <div class="min-h-full bg-gray-50">
      <header class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <div class="flex items-center justify-between gap-4">
          <div>
            <h1 v-if="!isKepalaPage" class="text-2xl font-light tracking-tight text-gray-900">
              Data Supplier
            </h1>
            <p
              :class="
                isKepalaPage
                  ? 'text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm'
                  : 'mt-1 text-sm font-medium uppercase tracking-widest text-gray-400'
              "
            >
              Kelola supplier pengadaan barang UKDW
            </p>
          </div>
          <button
            type="button"
            class="flex items-center gap-2 bg-[#2F6B3F] px-4 py-2 text-sm font-bold text-white hover:bg-[#245230]"
            @click="openCreateModal"
          >
            <span class="text-lg leading-none">+</span> Tambah Supplier
          </button>
        </div>
      </header>

      <main class="mx-auto max-w-[1400px] space-y-5 px-5 py-6 lg:px-8">
        <div
          v-if="error && !showFormModal"
          class="flex items-center justify-between gap-4 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          <span>{{ error }}</span>
          <button type="button" class="font-bold hover:underline" @click="store.fetchAll">
            Coba lagi
          </button>
        </div>

        <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
          <article
            v-for="summary in summaries"
            :key="summary.label"
            class="border border-gray-200 bg-white p-5"
          >
            <p class="text-xs font-bold uppercase tracking-widest text-gray-400">
              {{ summary.label }}
            </p>
            <p class="mt-3 text-4xl font-extralight text-gray-900">{{ summary.value }}</p>
            <p class="mt-1 text-xs text-gray-400">{{ summary.description }}</p>
          </article>
        </section>

        <section class="border border-gray-200 bg-white p-4">
          <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Cari ID, nama, atau nomor telepon..."
              class="bg-gray-50 border border-gray-300 px-3 py-2 text-sm text-gray-700 outline-none placeholder:text-gray-300 focus:border-[#2F6B3F] md:col-span-2"
            />
            <select
              v-model="filterJenis"
              class="border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none focus:border-[#2F6B3F]"
            >
              <option value="">Semua Jenis Barang</option>
              <option v-for="jenis in jenisBarangOptions" :key="jenis" :value="jenis">
                {{ jenis }}
              </option>
            </select>
            <button
              type="button"
              class="border border-gray-300 bg-gray-100 px-4 py-2 text-sm font-bold text-gray-600 hover:bg-gray-200"
              @click="resetFilters"
            >
              Reset Filter
            </button>
          </div>
        </section>

        <section class="overflow-hidden border border-gray-200 bg-white">
          <div v-if="loading" class="px-6 py-12 text-center text-sm font-semibold text-gray-500">
            Memuat data supplier...
          </div>
          <div v-else class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
              <thead>
                <tr
                  class="border-b border-gray-100 bg-gray-50 text-xs font-bold uppercase tracking-widest text-gray-400"
                >
                  <th class="px-5 py-4">ID Supplier</th>
                  <th class="px-5 py-4">Nama Supplier</th>
                  <th class="px-5 py-4">Jenis Barang</th>
                  <th class="px-5 py-4">Nomor Telepon</th>
                  <th class="px-5 py-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="supplier in filteredSuppliers"
                  :key="supplier.supplier_id"
                  class="transition-colors hover:bg-gray-50/60"
                >
                  <td class="px-5 py-4 font-mono text-xs font-bold text-[#2F6B3F]">
                    {{ supplier.supplier_code }}
                  </td>
                  <td class="px-5 py-4 font-bold text-gray-800">{{ supplier.supplier_name }}</td>
                  <td class="px-5 py-4">
                    <span
                      class="inline-block border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700"
                      >{{ supplier.jenis_barang }}</span
                    >
                  </td>
                  <td class="px-5 py-4 text-gray-600">{{ supplier.no_telp }}</td>
                  <td class="px-5 py-4">
                    <div class="flex items-center justify-center gap-2">
                      <button
                        type="button"
                        class="border border-gray-300 px-3 py-1.5 text-xs font-bold text-gray-600 hover:bg-gray-100"
                        @click="openDetailModal(supplier)"
                      >
                        Detail
                      </button>
                      <button
                        type="button"
                        class="border border-blue-300 px-3 py-1.5 text-xs font-bold text-blue-600 hover:bg-blue-50"
                        @click="openEditModal(supplier)"
                      >
                        Edit
                      </button>
                      <button
                        type="button"
                        class="border border-rose-300 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50"
                        @click="openDeleteConfirmation(supplier)"
                      >
                        Delete
                      </button>
                    </div>
                  </td>
                </tr>
                <tr v-if="filteredSuppliers.length === 0">
                  <td colspan="5" class="px-5 py-10 text-center text-sm text-gray-500">
                    Tidak ada data supplier yang ditemukan.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>

    <div v-if="showFormModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeFormModal"></div>
      <div
        class="relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl"
      >
        <div
          class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-4"
        >
          <div>
            <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">
              {{ editingId ? 'Edit Supplier' : 'Tambah Supplier' }}
            </h2>
            <p class="mt-1 text-xs text-gray-400">
              {{ editingCode || 'ID Supplier dibuat otomatis setelah data disimpan.' }}
            </p>
          </div>
          <button type="button" class="text-gray-400 hover:text-gray-600" @click="closeFormModal">
            ✕
          </button>
        </div>
        <form class="overflow-y-auto" @submit.prevent="submitForm">
          <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
            <div class="sm:col-span-2">
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-700"
                >Nama Supplier</label
              >
              <input
                v-model.trim="form.supplier_name"
                required
                maxlength="255"
                placeholder="Contoh: PT Teknologi Nusantara"
                class="w-full border border-gray-300 bg-gray-50 px-3 py-2 text-sm outline-none placeholder:text-gray-300 focus:border-[#2F6B3F]"
              />
              <p v-if="fieldError('supplier_name')" class="mt-1 text-xs text-rose-600">
                {{ fieldError('supplier_name') }}
              </p>
            </div>
            <div class="sm:col-span-2">
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-700"
                >Nomor Telepon</label
              >
              <input
                v-model.trim="form.no_telp"
                required
                maxlength="30"
                inputmode="tel"
                placeholder="Contoh: 0274-555123 atau 081234567890"
                class="w-full border border-gray-300 bg-gray-50 px-3 py-2 text-sm outline-none placeholder:text-gray-300 focus:border-[#2F6B3F]"
              />
              <p v-if="fieldError('no_telp')" class="mt-1 text-xs text-rose-600">
                {{ fieldError('no_telp') }}
              </p>
            </div>
            <div class="sm:col-span-2">
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-700"
                >Jenis Barang</label
              >
              <select
                v-model="form.jenis_barang"
                required
                class="w-full border border-gray-300 bg-gray-50 px-3 py-2 text-sm outline-none focus:border-[#2F6B3F]"
                :class="form.jenis_barang ? 'text-gray-700' : 'text-gray-300'"
              >
                <option value="" disabled>Pilih jenis barang supplier</option>
                <option
                  v-for="jenis in jenisBarangOptions"
                  :key="jenis"
                  :value="jenis"
                  class="text-gray-700"
                >
                  {{ jenis }}
                </option>
              </select>
              <p v-if="fieldError('jenis_barang')" class="mt-1 text-xs text-rose-600">
                {{ fieldError('jenis_barang') }}
              </p>
            </div>
            <div class="sm:col-span-2">
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-700"
                >Alamat</label
              >
              <textarea
                v-model.trim="form.alamat"
                required
                maxlength="2000"
                rows="3"
                placeholder="Contoh: Jl. Dr. Wahidin Sudirohusodo No. 5, Yogyakarta"
                class="w-full border border-gray-300 bg-gray-50 px-3 py-2 text-sm outline-none placeholder:text-gray-300 focus:border-[#2F6B3F]"
              ></textarea>
              <p v-if="fieldError('alamat')" class="mt-1 text-xs text-rose-600">
                {{ fieldError('alamat') }}
              </p>
            </div>
            <div
              v-if="error"
              class="sm:col-span-2 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
            >
              {{ error }}
            </div>
          </div>
          <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
            <button
              type="button"
              class="border border-gray-300 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100"
              @click="closeFormModal"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white hover:bg-[#245230] disabled:opacity-60"
            >
              {{ saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Supplier' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <div
      v-if="selectedSupplier && showDetailModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-4"
    >
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeDetailModal"></div>
      <div class="relative z-10 w-full max-w-lg border border-gray-200 bg-white shadow-xl">
        <div
          class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-4"
        >
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">Detail Supplier</h2>
          <button type="button" class="text-gray-400 hover:text-gray-600" @click="closeDetailModal">
            ✕
          </button>
        </div>
        <dl class="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2">
          <div>
            <dt class="detail-label">ID Supplier</dt>
            <dd class="font-mono font-bold text-[#2F6B3F]">{{ selectedSupplier.supplier_code }}</dd>
          </div>
          <div>
            <dt class="detail-label">Nama Supplier</dt>
            <dd class="font-semibold text-gray-800">{{ selectedSupplier.supplier_name }}</dd>
          </div>
          <div>
            <dt class="detail-label">Nomor Telepon</dt>
            <dd>{{ selectedSupplier.no_telp }}</dd>
          </div>
          <div>
            <dt class="detail-label">Jenis Barang</dt>
            <dd>{{ selectedSupplier.jenis_barang }}</dd>
          </div>
          <div>
            <dt class="detail-label">Jumlah Pembelian</dt>
            <dd>{{ selectedSupplier.jumlah_pembelian }}</dd>
          </div>
          <div class="sm:col-span-2">
            <dt class="detail-label">Alamat</dt>
            <dd class="border border-gray-200 bg-gray-50 p-3 text-gray-600">
              {{ selectedSupplier.alamat }}
            </dd>
          </div>
        </dl>
        <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
          <button
            type="button"
            class="border border-gray-300 px-4 py-2 text-xs font-bold text-gray-600"
            @click="closeDetailModal"
          >
            Tutup
          </button>
          <button
            type="button"
            class="border border-blue-300 px-4 py-2 text-xs font-bold text-blue-600"
            @click="editFromDetail"
          >
            Edit Supplier
          </button>
        </div>
      </div>
    </div>

    <AppAlertModal
      :show="showDeleteConfirm"
      type="warning"
      title="Konfirmasi Delete Supplier"
      :message="deleteConfirmationMessage"
      :confirm-text="deleting ? 'Menghapus...' : 'Ya, Delete'"
      cancel-text="Batal"
      confirm-button-class="bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-600"
      :persistent="deleting"
      @confirm="executeDelete"
      @cancel="closeDeleteConfirmation"
      @close="closeDeleteConfirmation"
    />

    <AppAlertModal
      :show="resultModal.show"
      :type="resultModal.type"
      :title="resultModal.title"
      :message="`${resultModal.message} Modal akan tertutup otomatis dalam ${resultCountdown} detik.`"
      confirm-text="Tutup sekarang"
      @confirm="closeResultModal"
      @close="closeResultModal"
    />
  </Biro2Layout>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute } from 'vue-router'
import AppAlertModal from '../../components/AppAlertModal.vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { useSupplierStore, type Supplier, type SupplierPayload } from '../../stores/supplier.store'

const route = useRoute()
const isKepalaPage = computed(() => route.path.startsWith('/biro2/kepala/'))
const jenisBarangOptions = [
  'Peralatan TI',
  'Elektronik',
  'Perabotan',
  'ATK',
  'Perlengkapan Kantor',
  'Peralatan Laboratorium',
  'Lainnya',
]
const store = useSupplierStore()
const { items, loading, saving, deleting, error, validationErrors } = storeToRefs(store)
const searchQuery = ref('')
const filterJenis = ref('')
const showFormModal = ref(false)
const showDetailModal = ref(false)
const showDeleteConfirm = ref(false)
const editingId = ref<number | null>(null)
const editingCode = ref<string | null>(null)
const selectedSupplier = ref<Supplier | null>(null)
const deleteTarget = ref<Supplier | null>(null)
const resultCountdown = ref(5)
const resultModal = reactive({ show: false, type: 'success', title: '', message: '' })
let resultTimer: ReturnType<typeof setInterval> | null = null

const emptyForm = (): SupplierPayload => ({
  supplier_name: '',
  no_telp: '',
  jenis_barang: '',
  alamat: '',
})
const form = reactive<SupplierPayload>(emptyForm())

const filteredSuppliers = computed(() => {
  const query = searchQuery.value.toLocaleLowerCase('id')
  return items.value.filter((supplier) => {
    const matchesSearch = [supplier.supplier_code, supplier.supplier_name, supplier.no_telp].some(
      (value) => value.toLocaleLowerCase('id').includes(query),
    )
    return matchesSearch && (!filterJenis.value || supplier.jenis_barang === filterJenis.value)
  })
})

const summaries = computed(() => [
  { label: 'Total Supplier', value: items.value.length, description: 'Seluruh supplier terdaftar' },
  {
    label: 'Supplier Digunakan',
    value: items.value.filter((item) => item.jumlah_pembelian > 0).length,
    description: 'Sudah digunakan dalam pembelian',
  },
  {
    label: 'Jenis Barang',
    value: new Set(items.value.map((item) => item.jenis_barang)).size,
    description: 'Kategori supplier terdaftar',
  },
])

const deleteConfirmationMessage = computed(() =>
  deleteTarget.value
    ? `Supplier ${deleteTarget.value.supplier_code} — ${deleteTarget.value.supplier_name} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`
    : '',
)

const fieldError = (field: string): string | null => validationErrors.value[field]?.[0] ?? null
const resetMessages = (): void => {
  error.value = null
  validationErrors.value = {}
}
const resetFilters = (): void => {
  searchQuery.value = ''
  filterJenis.value = ''
}

const openCreateModal = (): void => {
  resetMessages()
  editingId.value = null
  editingCode.value = null
  Object.assign(form, emptyForm())
  showFormModal.value = true
}

const openEditModal = (supplier: Supplier): void => {
  resetMessages()
  editingId.value = supplier.supplier_id
  editingCode.value = supplier.supplier_code
  Object.assign(form, {
    supplier_name: supplier.supplier_name,
    no_telp: supplier.no_telp,
    jenis_barang: supplier.jenis_barang,
    alamat: supplier.alamat,
  })
  showFormModal.value = true
}

const closeFormModal = (): void => {
  showFormModal.value = false
  editingId.value = null
  editingCode.value = null
  resetMessages()
}
const openDetailModal = (supplier: Supplier): void => {
  selectedSupplier.value = supplier
  showDetailModal.value = true
}
const closeDetailModal = (): void => {
  showDetailModal.value = false
  selectedSupplier.value = null
}
const editFromDetail = (): void => {
  if (!selectedSupplier.value) return
  const supplier = selectedSupplier.value
  closeDetailModal()
  openEditModal(supplier)
}

const submitForm = async (): Promise<void> => {
  resetMessages()
  const action = editingId.value ? 'update' : 'create'
  const saved = await store.save({ ...form }, editingId.value ?? undefined)
  if (!saved) return
  closeFormModal()
  showResult(action, saved)
}

const openDeleteConfirmation = (supplier: Supplier): void => {
  resetMessages()
  deleteTarget.value = supplier
  showDeleteConfirm.value = true
}
const closeDeleteConfirmation = (): void => {
  if (deleting.value) return
  showDeleteConfirm.value = false
  deleteTarget.value = null
}
const executeDelete = async (): Promise<void> => {
  if (!deleteTarget.value || deleting.value) return
  const supplier = deleteTarget.value
  if (await store.remove(supplier.supplier_id)) {
    showDeleteConfirm.value = false
    deleteTarget.value = null
    showResult('delete', supplier)
  } else {
    showDeleteConfirm.value = false
    deleteTarget.value = null
  }
}

const showResult = (action: 'create' | 'update' | 'delete', supplier: Supplier): void => {
  closeResultModal()
  resultCountdown.value = 5
  Object.assign(
    resultModal,
    action === 'create'
      ? {
          show: true,
          type: 'success',
          title: 'Supplier Berhasil Dibuat',
          message: `${supplier.supplier_code} berhasil ditambahkan.`,
        }
      : action === 'update'
        ? {
            show: true,
            type: 'info',
            title: 'Supplier Berhasil Diubah',
            message: `${supplier.supplier_code} berhasil diperbarui.`,
          }
        : {
            show: true,
            type: 'deleted',
            title: 'Supplier Berhasil Dihapus',
            message: `${supplier.supplier_code} berhasil dihapus.`,
          },
  )
  resultTimer = setInterval(() => {
    resultCountdown.value -= 1
    if (resultCountdown.value <= 0) closeResultModal()
  }, 1000)
}

const closeResultModal = (): void => {
  if (resultTimer !== null) {
    clearInterval(resultTimer)
    resultTimer = null
  }
  resultModal.show = false
}

onMounted(store.fetchAll)
onBeforeUnmount(closeResultModal)
</script>

<style scoped>
.detail-label {
  margin-bottom: 0.25rem;
  font-size: 0.625rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: rgb(156 163 175);
}
</style>
