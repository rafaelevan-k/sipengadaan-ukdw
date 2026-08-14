<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Data Supplier</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Kelola data supplier pengadaan barang UKDW
            </p>
          </div>
          <div class="flex items-center gap-3">
            <button
              @click="openCreateModal"
              class="text-sm font-bold text-white bg-[#2F6B3F] hover:bg-[#245230] px-4 py-2 transition-colors flex items-center gap-2"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 4v16m8-8H4"
                />
              </svg>
              Tambah Supplier
            </button>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-5">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  Total Supplier
                </p>
                <p class="text-xs text-gray-400 mt-0.5">Seluruh supplier terdaftar</p>
              </div>
              <div class="bg-blue-50 w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5 text-blue-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  totalSupplier
                }}</span>
              </div>
            </div>
          </div>
          <div
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  Supplier Aktif
                </p>
                <p class="text-xs text-gray-400 mt-0.5">Supplier yang aktif digunakan</p>
              </div>
              <div class="bg-emerald-50 w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5 text-emerald-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  totalSupplier
                }}</span>
              </div>
            </div>
          </div>
          <div
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  Jenis Barang
                </p>
                <p class="text-xs text-gray-400 mt-0.5">Kategori barang terdaftar</p>
              </div>
              <div class="bg-purple-50 w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5 text-purple-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  totalKategori
                }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Filter & Search Section -->
        <div class="bg-white border border-gray-200 p-4">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-2 relative">
              <input
                type="text"
                v-model="searchQuery"
                placeholder="Cari Nama Supplier atau Kontak..."
                class="w-full pl-9 pr-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700 placeholder-gray-400"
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
                v-model="filterJenis"
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
              >
                <option value="">Semua Jenis Barang</option>
                <option v-for="jenis in jenisBarangOptions" :key="jenis" :value="jenis">
                  {{ jenis }}
                </option>
              </select>
            </div>
            <div>
              <button
                @click="resetFilters"
                class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-600 text-sm font-bold transition-colors"
              >
                Reset Filter
              </button>
            </div>
          </div>
        </div>

        <!-- Supplier Table -->
        <div class="bg-white border border-gray-200 overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
              <thead>
                <tr
                  class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                >
                  <th class="px-5 py-4">ID Supplier</th>
                  <th class="px-5 py-4">Nama Supplier</th>
                  <th class="px-5 py-4">Alamat</th>
                  <th class="px-5 py-4">Contact Person</th>
                  <th class="px-5 py-4">Jenis Barang</th>
                  <th class="px-5 py-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="supplier in filteredSuppliers"
                  :key="supplier.supplier_id"
                  class="hover:bg-gray-50/50 transition-colors"
                >
                  <td class="px-5 py-4">
                    <p class="font-mono text-gray-500 text-xs">{{ supplier.supplier_id }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="font-bold text-gray-800">{{ supplier.supplier_name }}</p>
                  </td>
                  <td
                    class="px-5 py-4 text-xs text-gray-500 max-w-xs truncate"
                    :title="supplier.alamat"
                  >
                    {{ supplier.alamat }}
                  </td>
                  <td class="px-5 py-4 text-gray-700 font-medium">
                    {{ supplier.contact_person }}
                  </td>
                  <td class="px-5 py-4">
                    <span
                      class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border bg-blue-50 text-blue-700 border-blue-200 inline-block"
                    >
                      {{ supplier.jenis_barang }}
                    </span>
                  </td>
                  <td class="px-5 py-4">
                    <div class="flex items-center justify-center gap-2">
                      <button
                        @click="openDetailModal(supplier)"
                        class="text-xs font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-100 transition-colors"
                      >
                        Detail
                      </button>
                      <button
                        @click="openEditModal(supplier)"
                        class="text-xs font-bold text-blue-600 border border-blue-300 px-3 py-1.5 hover:bg-blue-50 transition-colors"
                      >
                        Edit
                      </button>
                      <button
                        @click="confirmDelete(supplier)"
                        class="text-xs font-bold text-rose-600 border border-rose-300 px-3 py-1.5 hover:bg-rose-50 transition-colors"
                      >
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
                <tr v-if="filteredSuppliers.length === 0">
                  <td colspan="6" class="px-5 py-8 text-center text-sm text-gray-500">
                    Tidak ada data supplier yang ditemukan.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Modals -->
    <!-- Form Modal (Create & Edit) -->
    <div v-if="showFormModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeFormModal"></div>
      <div
        class="bg-white border border-gray-200 shadow-xl w-full max-w-lg z-10 overflow-hidden flex flex-col max-h-[90vh]"
      >
        <div
          class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50"
        >
          <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">
            {{ isEdit ? 'Edit Supplier' : 'Tambah Supplier' }}
          </h3>
          <button
            @click="closeFormModal"
            class="text-gray-400 hover:text-gray-600 transition-colors focus:outline-none"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>
        </div>
        <div class="p-6 overflow-y-auto flex-1">
          <form @submit.prevent="submitForm" class="space-y-5">
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5"
                >Nama Supplier <span class="text-rose-500">*</span></label
              >
              <input
                type="text"
                v-model="formData.supplier_name"
                required
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700"
                placeholder="Masukkan nama supplier"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5"
                >Contact Person <span class="text-rose-500">*</span></label
              >
              <input
                type="text"
                v-model="formData.contact_person"
                required
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700"
                placeholder="Contoh: 081234567890"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5"
                >Jenis Barang <span class="text-rose-500">*</span></label
              >
              <select
                v-model="formData.jenis_barang"
                required
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700"
              >
                <option value="" disabled>Pilih jenis barang</option>
                <option v-for="jenis in jenisBarangOptions" :key="jenis" :value="jenis">
                  {{ jenis }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5"
                >Alamat <span class="text-rose-500">*</span></label
              >
              <textarea
                v-model="formData.alamat"
                required
                rows="3"
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700"
                placeholder="Alamat lengkap supplier"
              ></textarea>
            </div>
          </form>
        </div>
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-3">
          <button
            type="button"
            @click="closeFormModal"
            class="text-xs font-bold text-gray-600 border border-gray-300 px-4 py-2 hover:bg-gray-100 transition-colors"
          >
            Batal
          </button>
          <button
            type="button"
            @click="submitForm"
            class="text-xs font-bold text-white bg-[#2F6B3F] border border-[#2F6B3F] px-4 py-2 hover:bg-[#245230] transition-colors"
          >
            {{ isEdit ? 'Simpan Perubahan' : 'Simpan Supplier' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Detail Modal -->
    <div v-if="showDetailModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeDetailModal"></div>
      <div
        class="bg-white border border-gray-200 shadow-xl w-full max-w-md z-10 overflow-hidden flex flex-col"
      >
        <div
          class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50"
        >
          <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Detail Supplier</h3>
          <button
            @click="closeDetailModal"
            class="text-gray-400 hover:text-gray-600 transition-colors focus:outline-none"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>
        </div>
        <div class="p-6">
          <div class="space-y-5">
            <div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">
                ID Supplier
              </p>
              <p class="text-sm font-mono text-gray-900">{{ selectedSupplier.supplier_id }}</p>
            </div>
            <div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">
                Nama Supplier
              </p>
              <p class="text-sm font-bold text-gray-900">{{ selectedSupplier.supplier_name }}</p>
            </div>
            <div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">
                Jenis Barang
              </p>
              <span
                class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border bg-blue-50 text-blue-700 border-blue-200 inline-block"
              >
                {{ selectedSupplier.jenis_barang }}
              </span>
            </div>
            <div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">
                Contact Person
              </p>
              <p class="text-sm font-medium text-gray-800">{{ selectedSupplier.contact_person }}</p>
            </div>
            <div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Alamat</p>
              <p class="text-sm text-gray-600 bg-gray-50 p-3 border border-gray-200">
                {{ selectedSupplier.alamat }}
              </p>
            </div>
          </div>

          <div class="mt-6 p-3 bg-blue-50 border border-blue-100 flex items-start gap-2">
            <svg
              class="w-4 h-4 text-blue-500 mt-0.5 shrink-0"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
              />
            </svg>
            <p class="text-[11px] text-blue-700 leading-relaxed font-medium tracking-wide">
              Data supplier ini digunakan sebagai referensi pada proses pembelian pengadaan.
            </p>
          </div>
        </div>
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-3">
          <button
            @click="closeDetailModal"
            class="text-xs font-bold text-gray-600 border border-gray-300 px-4 py-2 hover:bg-gray-100 transition-colors"
          >
            Tutup
          </button>
          <button
            @click="editFromDetail"
            class="text-xs font-bold text-blue-600 border border-blue-300 px-4 py-2 hover:bg-blue-50 transition-colors"
          >
            Edit Supplier
          </button>
        </div>
      </div>
    </div>

    <!-- Alert Modals -->
    <AppAlertModal
      :show="alertModal.show"
      :type="alertModal.type"
      :title="alertModal.title"
      :message="alertModal.message"
      :confirmText="alertModal.confirmText"
      :cancelText="alertModal.cancelText"
      @confirm="handleAlertConfirm"
      @cancel="handleAlertCancel"
      @close="closeAlertModal"
    />
  </Biro2Layout>
</template>

<script setup>
import { ref, computed } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import AppAlertModal from '../../components/AppAlertModal.vue'

// Dummy Data
const suppliers = ref([
  {
    supplier_id: 'SUP-001',
    supplier_name: 'PT Datascrip',
    alamat: 'Jalan Diponegoro km 1, Yogyakarta',
    contact_person: '0812345678',
    jenis_barang: 'Peralatan TI',
  },
  {
    supplier_id: 'SUP-002',
    supplier_name: 'CV Maju Bersama',
    alamat: 'Jl. Ring Road Utara Gorongan No.282, Ngropoh, Condongcatur, Kec. Depok, Sleman',
    contact_person: '0812345678',
    jenis_barang: 'Perabotan',
  },
  {
    supplier_id: 'SUP-003',
    supplier_name: 'PT Swadharma Sarana',
    alamat: 'Jl. Rajawali, Mrican, Caturtunggal, Kec. Depok, Sleman',
    contact_person: '0812345678',
    jenis_barang: 'Elektronik',
  },
  {
    supplier_id: 'SUP-004',
    supplier_name: 'PT Mitra Informatika',
    alamat: 'Jl. Kesehatan No. B52B, Sinduadi, Mlati, Sleman',
    contact_person: '0812345678',
    jenis_barang: 'Peralatan Laboratorium',
  },
  {
    supplier_id: 'SUP-005',
    supplier_name: 'CV Sumber Jaya',
    alamat: 'Jl. Pakuningratan No.10, Cokrodiningratan, Jetis, Yogyakarta',
    contact_person: '0812345678',
    jenis_barang: 'ATK',
  },
  {
    supplier_id: 'SUP-006',
    supplier_name: 'PT Wahana Artha',
    alamat: 'Graha BSM, Jl. Kayu Manis Timur No.11, Jakarta Timur',
    contact_person: '0812345678',
    jenis_barang: 'Perlengkapan Kantor',
  },
])

const jenisBarangOptions = [
  'Peralatan TI',
  'Elektronik',
  'Perabotan',
  'ATK',
  'Perlengkapan Kantor',
  'Peralatan Laboratorium',
  'Lainnya',
]

// State
const searchQuery = ref('')
const filterJenis = ref('')

const showFormModal = ref(false)
const showDetailModal = ref(false)
const isEdit = ref(false)
const selectedSupplier = ref(null)

const formData = ref({
  supplier_id: '',
  supplier_name: '',
  alamat: '',
  contact_person: '',
  jenis_barang: '',
})

// Alert Modal State
const alertModal = ref({
  show: false,
  type: 'info',
  title: '',
  message: '',
  confirmText: 'Ya',
  cancelText: 'Batal',
  actionType: '', // 'delete', 'update'
})

// Computed
const filteredSuppliers = computed(() => {
  return suppliers.value.filter((s) => {
    const matchSearch =
      s.supplier_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      s.contact_person.toLowerCase().includes(searchQuery.value.toLowerCase())
    const matchJenis = filterJenis.value === '' || s.jenis_barang === filterJenis.value
    return matchSearch && matchJenis
  })
})

const totalSupplier = computed(() => suppliers.value.length)
const totalKategori = computed(() => {
  const uniqueKategori = new Set(suppliers.value.map((s) => s.jenis_barang))
  return uniqueKategori.size
})

// Methods
const resetFilters = () => {
  searchQuery.value = ''
  filterJenis.value = ''
}

const openCreateModal = () => {
  isEdit.value = false
  formData.value = {
    supplier_id: `SUP-00${suppliers.value.length + 1}`,
    supplier_name: '',
    alamat: '',
    contact_person: '',
    jenis_barang: '',
  }
  showFormModal.value = true
}

const openEditModal = (supplier) => {
  isEdit.value = true
  selectedSupplier.value = supplier
  formData.value = { ...supplier }
  showFormModal.value = true
}

const openDetailModal = (supplier) => {
  selectedSupplier.value = supplier
  showDetailModal.value = true
}

const closeDetailModal = () => {
  showDetailModal.value = false
  selectedSupplier.value = null
}

const editFromDetail = () => {
  const supplier = selectedSupplier.value
  closeDetailModal()
  openEditModal(supplier)
}

const closeFormModal = () => {
  showFormModal.value = false
}

const submitForm = () => {
  if (
    !formData.value.supplier_name ||
    !formData.value.contact_person ||
    !formData.value.jenis_barang ||
    !formData.value.alamat
  ) {
    return
  }

  if (isEdit.value) {
    showAlertModal({
      type: 'warning',
      title: 'Simpan Perubahan?',
      message: 'Pastikan data supplier yang diubah sudah benar.',
      confirmText: 'Simpan',
      cancelText: 'Batal',
      actionType: 'update',
    })
  } else {
    suppliers.value.push({ ...formData.value })
    closeFormModal()
    showAlertModal({
      type: 'success',
      title: 'Data Berhasil Ditambahkan',
      message: 'Data supplier berhasil ditambahkan.',
      confirmText: 'Tutup',
    })
  }
}

const confirmDelete = (supplier) => {
  selectedSupplier.value = supplier
  showAlertModal({
    type: 'warning',
    title: 'Hapus Supplier?',
    message:
      'Data supplier yang dihapus tidak dapat dikembalikan. Apakah Anda yakin ingin menghapus supplier ini?',
    confirmText: 'Ya, Hapus',
    cancelText: 'Batalkan',
    actionType: 'delete',
  })
}

// Alert Modal Helpers
const showAlertModal = (options) => {
  alertModal.value = {
    show: true,
    type: options.type || 'info',
    title: options.title || '',
    message: options.message || '',
    confirmText: options.confirmText || 'Ya',
    cancelText: options.cancelText || 'Batal',
    actionType: options.actionType || '',
  }
}

const closeAlertModal = () => {
  alertModal.value.show = false
  alertModal.value.actionType = ''
}

const handleAlertConfirm = () => {
  if (alertModal.value.actionType === 'delete') {
    suppliers.value = suppliers.value.filter(
      (s) => s.supplier_id !== selectedSupplier.value.supplier_id,
    )
    closeAlertModal()

    setTimeout(() => {
      showAlertModal({
        type: 'success',
        title: 'Data Berhasil Dihapus',
        message: 'Data supplier berhasil dihapus.',
        confirmText: 'Tutup',
      })
    }, 300)
  } else if (alertModal.value.actionType === 'update') {
    const index = suppliers.value.findIndex((s) => s.supplier_id === formData.value.supplier_id)
    if (index !== -1) {
      suppliers.value[index] = { ...formData.value }
    }
    closeAlertModal()
    closeFormModal()

    setTimeout(() => {
      showAlertModal({
        type: 'success',
        title: 'Data Berhasil Diperbarui',
        message: 'Data supplier berhasil diperbarui.',
        confirmText: 'Tutup',
      })
    }, 300)
  } else {
    closeAlertModal()
  }
}

const handleAlertCancel = () => {
  closeAlertModal()
  if (alertModal.value.actionType === 'delete') {
    selectedSupplier.value = null
  }
}
</script>
