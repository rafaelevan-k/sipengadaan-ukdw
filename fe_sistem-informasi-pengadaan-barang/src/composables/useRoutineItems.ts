import { computed, ref } from 'vue'
import { getJson } from '@/services/api'

// Barang yang pernah diajukan; data diambil dari pengajuan terakhir barang tersebut.
export interface RoutineItem {
  nama_barang: string
  satuan: string | null
  kategori_barang: string | null
  unit_desc: string | null
  vendor_rekomendasi_user: string | null
  spesifikasi: string | null
  harga_satuan: number
  frekuensi: number
  terakhir_diajukan: string | null
}

// Bentuk baris barang pada form pengajuan (dipakai halaman Unit Pemohon dan WR2).
export interface RoutineFormItem {
  nama: string
  satuan: string
  kategoriBarang: string
  unitDesc: string
  vendorSelection: string
  vendorRekomendasiUser: string
  spesifikasi: string
  harga: number | string
  autofillFrom?: string | null
}

interface RoutineItemOptions {
  otherVendorOption: string
  maxUnitPrice: number
  vendorSelectionFor: (vendorName: string) => string
  syncVendorRecommendation: (item: RoutineFormItem) => void
}

const SATUAN_OPTIONS = ['Unit', 'Buah', 'Set', 'Paket', 'Rim']
const KATEGORI_BARANG_OPTIONS = ['peralatan', 'perabotan', 'alat_tulis_kantor']

const normaliseItemName = (name: unknown): string =>
  String(name ?? '').trim().replace(/\s+/g, ' ').toLocaleLowerCase()

export const useRoutineItems = (options: RoutineItemOptions) => {
  const routineItemListId = 'procurement-routine-items'
  const routineItems = ref<RoutineItem[]>([])

  const routineItemsByName = computed(
    () => new Map(routineItems.value.map((routine) => [normaliseItemName(routine.nama_barang), routine])),
  )

  // Bersifat opsional: bila gagal, form tetap dapat diisi manual tanpa pesan error.
  const fetchRoutineItems = async (): Promise<boolean> => {
    try {
      const response = await getJson<{ data: RoutineItem[] }>('/api/v1/permohonan-pengadaan/barang-rutin')
      routineItems.value = Array.isArray(response.data) ? response.data : []
      return true
    } catch {
      routineItems.value = []
      return false
    }
  }

  // Jumlah dan catatan tidak diisi karena biasanya berbeda di setiap pengajuan.
  const applyRoutineItem = (item: RoutineFormItem, event?: Event) => {
    const key = normaliseItemName(item.nama)

    // Nama sudah diubah dari barang yang terakhir diisi otomatis: izinkan pengisian ulang nanti.
    if (item.autofillFrom && item.autofillFrom !== key) {
      item.autofillFrom = null
    }

    // Saat mengetik biasa tidak ada pengisian; hanya saat saran dipilih atau isian selesai (change).
    const inputType = (event as InputEvent | undefined)?.inputType
    if (event?.type === 'input' && inputType && inputType !== 'insertReplacementText') {
      return
    }

    const routine = routineItemsByName.value.get(key)

    if (!routine || item.autofillFrom === key) {
      return
    }

    item.autofillFrom = key
    item.nama = routine.nama_barang

    if (routine.satuan && SATUAN_OPTIONS.includes(routine.satuan)) item.satuan = routine.satuan
    if (routine.kategori_barang && KATEGORI_BARANG_OPTIONS.includes(routine.kategori_barang)) {
      item.kategoriBarang = routine.kategori_barang
    }
    if (routine.spesifikasi) item.spesifikasi = routine.spesifikasi
    if (routine.unit_desc) item.unitDesc = routine.unit_desc
    if (routine.vendor_rekomendasi_user) {
      item.vendorSelection = options.vendorSelectionFor(routine.vendor_rekomendasi_user)
      options.syncVendorRecommendation(item)
      if (item.vendorSelection === options.otherVendorOption) {
        item.vendorRekomendasiUser = routine.vendor_rekomendasi_user
      }
    }
    if (Number(routine.harga_satuan) > 0) {
      item.harga = Math.min(Math.trunc(Number(routine.harga_satuan)), options.maxUnitPrice)
    }
  }

  return { routineItemListId, routineItems, fetchRoutineItems, applyRoutineItem }
}
