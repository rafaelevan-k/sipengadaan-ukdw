import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'

export interface RecapItem {
  detail_id: number
  permohonan_id: number
  id: string
  nama_barang: string
  spesifikasi: string | null
  unit_pemohon: string
  harga_satuan: number
  harga_total: number
  qty: number
  satuan: string
  nama_supplier: string
  kategori_barang: string | null
  kategori_label: string
  status_code: 'selesai'
}

export interface RecapMeta {
  pagination: {
    current_page: number
    per_page: number
    total: number
    last_page: number
    from: number | null
    to: number | null
  }
  filters: { years: number[]; units: Array<{ value: string; label: string }> }
}

export interface RecapFilters {
  tahun: number
  q?: string
  unit?: string
  kategori?: string
  page?: number
  per_page?: number
}

export const useRekapitulasiStore = defineStore('rekapitulasi', () => {
  const items = ref<RecapItem[]>([])
  const meta = ref<RecapMeta | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)
  let latestRequest = 0

  const fetchAll = async (filters: RecapFilters): Promise<void> => {
    const request = ++latestRequest
    loading.value = true
    error.value = null
    const params = new URLSearchParams()
    Object.entries(filters).forEach(([key, value]) => {
      if (value !== undefined && value !== '') params.set(key, String(value))
    })
    try {
      const response = await getJson<{ data: RecapItem[]; meta: RecapMeta }>(`/api/v1/laporan/rekapitulasi?${params}`)
      if (request !== latestRequest) return
      items.value = response.data
      meta.value = response.meta
    } catch (cause) {
      if (request !== latestRequest) return
      items.value = []
      error.value = cause instanceof Error ? cause.message : 'Rekapitulasi gagal dimuat.'
    } finally {
      if (request === latestRequest) loading.value = false
    }
  }

  return { items, meta, loading, error, fetchAll }
})
