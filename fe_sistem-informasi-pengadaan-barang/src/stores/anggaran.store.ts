import { defineStore } from 'pinia'
import { ref } from 'vue'
import { ApiError, getJson, postJson, putJson } from '@/services/api'

export interface AnggaranUnit {
  anggaran_id: number
  nama_unit: string
  tahun_anggaran: number
  total_anggaran: number
  total_permohonan: number
  total_disetujui: number
  realisasi_pembelian: number
  sisa_anggaran: number
  persentase_penggunaan: number
  updated_at: string | null
}

export interface AnggaranUnitPayload {
  nama_unit: string
  tahun_anggaran: number
  total_anggaran: number
  total_permohonan: number
  total_disetujui: number
  realisasi_pembelian: number
}

interface CollectionResponse {
  data: AnggaranUnit[]
}

interface ItemResponse {
  data: AnggaranUnit
}

export const useAnggaranStore = defineStore('anggaran', () => {
  const items = ref<AnggaranUnit[]>([])
  const loading = ref(false)
  const saving = ref(false)
  const error = ref<string | null>(null)
  const validationErrors = ref<Record<string, string[]>>({})

  const fetchByYear = async (year: number): Promise<void> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<CollectionResponse>(`/api/v1/anggaran?tahun=${year}`)
      items.value = response.data
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Data anggaran gagal dimuat.'
    } finally {
      loading.value = false
    }
  }

  const save = async (payload: AnggaranUnitPayload, id?: number): Promise<boolean> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = id
        ? await putJson<ItemResponse>(`/api/v1/anggaran/${id}`, payload)
        : await postJson<ItemResponse>('/api/v1/anggaran', payload)

      const existingIndex = items.value.findIndex(
        (item) => item.anggaran_id === response.data.anggaran_id,
      )

      if (existingIndex >= 0) {
        items.value[existingIndex] = response.data
      } else {
        items.value.push(response.data)
      }

      items.value.sort((left, right) => left.nama_unit.localeCompare(right.nama_unit, 'id'))
      return true
    } catch (cause) {
      if (cause instanceof ApiError) {
        error.value = cause.message
        validationErrors.value = cause.errors
      } else {
        error.value = cause instanceof Error ? cause.message : 'Anggaran gagal disimpan.'
      }

      return false
    } finally {
      saving.value = false
    }
  }

  return { items, loading, saving, error, validationErrors, fetchByYear, save }
})
