import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'

export interface ProcurementHistoryTimelineEvent {
  key: string
  title: string
  desc: string
  date: string
  date_iso: string | null
  actor: string
  done: boolean
}

export interface ProcurementHistoryItem {
  permohonan_id: number
  id: string
  unit: string
  barang: string
  qty: string
  qty_value: number
  tanggal: string | null
  tanggal_iso: string | null
  anggaran: string
  anggaran_value: number
  total_realisasi: string
  total_realisasi_value: number
  supplier: string | null
  supplier_id: number | null
  supplier_code: string | null
  kategori: string
  kategori_code: string
  status: string
  status_code: string
  status_filter: string
  tglSelesai: string | null
  tgl_selesai: string | null
  tgl_selesai_iso: string | null
  distribusi: string | null
  distribusi_status: string | null
  distribusi_tanggal: string | null
  distribusi_tanggal_iso: string | null
  pembelian_id: number | null
  invoice_total_value: number
  tahun: number
  timeline?: ProcurementHistoryTimelineEvent[]
}

export interface ProcurementHistoryFilters {
  q?: string
  tahun?: number | string
  kategori?: string
  status?: string
  page?: number
  per_page?: number
}

export interface ProcurementHistoryMeta {
  summary: {
    total: number
    selesai: number
    arsip: number
    ditutup: number
    ditolak: number
  }
  filters: {
    years: number[]
    categories: Array<{ value: string; label: string }>
    statuses: Array<{ value: string; label: string }>
  }
  pagination: {
    current_page: number
    per_page: number
    total: number
    last_page: number
    from: number | null
    to: number | null
  }
  query: {
    q: string
    tahun: number | null
    kategori: string
    status: string
  }
  generated_at: string
}

interface HistoryCollectionResponse {
  data: ProcurementHistoryItem[]
  meta: ProcurementHistoryMeta
}

interface HistoryTimelineResponse {
  data: ProcurementHistoryItem
}

const toQueryString = (filters: ProcurementHistoryFilters): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? `?${query}` : ''
}

export const useRiwayatPengadaanStore = defineStore('riwayatPengadaan', () => {
  const items = ref<ProcurementHistoryItem[]>([])
  const meta = ref<ProcurementHistoryMeta | null>(null)
  const selectedTimeline = ref<ProcurementHistoryItem | null>(null)
  const loading = ref(false)
  const timelineLoading = ref(false)
  const error = ref<string | null>(null)
  const timelineError = ref<string | null>(null)

  const fetchAll = async (filters: ProcurementHistoryFilters = {}): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<HistoryCollectionResponse>(
        `/api/v1/riwayat-pengadaan${toQueryString(filters)}`,
      )
      items.value = response.data
      meta.value = response.meta
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Riwayat pengadaan gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  const fetchTimeline = async (
    permohonanId: number,
  ): Promise<ProcurementHistoryItem | null> => {
    timelineLoading.value = true
    timelineError.value = null
    selectedTimeline.value = null

    try {
      const response = await getJson<HistoryTimelineResponse>(
        `/api/v1/permohonan-pengadaan/${permohonanId}/timeline`,
      )
      selectedTimeline.value = response.data
      return response.data
    } catch (cause) {
      timelineError.value =
        cause instanceof Error ? cause.message : 'Timeline pengadaan gagal dimuat.'
      return null
    } finally {
      timelineLoading.value = false
    }
  }

  return {
    items,
    meta,
    selectedTimeline,
    loading,
    timelineLoading,
    error,
    timelineError,
    fetchAll,
    fetchTimeline,
  }
})
