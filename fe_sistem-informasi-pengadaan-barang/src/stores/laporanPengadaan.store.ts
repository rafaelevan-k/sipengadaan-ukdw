import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getFile, getJson } from '@/services/api'

export interface ProcurementReportTimelineEvent {
  key: string
  title: string
  desc: string
  date: string
  date_iso: string | null
  actor: string
  done: boolean
}

export interface ProcurementReportItem {
  permohonan_id: number
  id: string
  unit: string
  barang: string
  qty: string
  qty_value: number
  tanggal: string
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
  realisasi_month: number | null
  realisasi_date_iso: string | null
  timeline: ProcurementReportTimelineEvent[]
}

export interface ProcurementReportCard {
  key: string
  title: string
  value: string
  value_numeric: number
  trend: string
  trend_up: boolean
  previous_value_numeric: number
}

export interface ProcurementReportMeta {
  summary: {
    total_nilai_pengadaan: number
    total_nilai_pengadaan_label: string
    total_anggaran_disetujui: number
    total_anggaran_disetujui_label: string
    total_item_selesai: number
    total_item: number
    total_pengadaan_ditolak: number
    total_pengadaan: number
    periode: number
  }
  analytics: {
    cards: ProcurementReportCard[]
    top_units: Array<{
      name: string
      value_numeric: number
      amount: string
      budget_value: number
      budget: string
      pct: number
    }>
    units: Array<{
      name: string
      value_numeric: number
      amount: string
      budget_value: number
      budget: string
      pct: number
    }>
    categories: Array<{
      value: string
      label: string
      value_numeric: number
      amount: string
      item_count: number
      percentage: number
      item_percentage: number
    }>
    total_items: number
    total_records: number
    period_trend: Array<{
      year: number
      label: string
      value_numeric: number
      value: string
    }>
    period: number
    previous_period: number
  }
  filters: {
    years: number[]
    units: Array<{ value: string; label: string }>
    categories: Array<{ value: string; label: string }>
    suppliers: Array<{ value: number; label: string }>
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
    tahun: number
    unit: string
    kategori: string
    supplier_id: number | null
    status: string
  }
  generated_at: string
}

export interface ProcurementReportFilters {
  q?: string
  tahun?: number
  unit?: string
  kategori?: string
  filter_unit?: 1
  filter_kategori?: 1
  supplier_id?: number
  status?: string
  page?: number
  per_page?: number
}

interface ProcurementReportResponse {
  data: ProcurementReportItem[]
  meta: ProcurementReportMeta
}

const toQueryString = (filters: ProcurementReportFilters): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? `?${query}` : ''
}

export const useLaporanPengadaanStore = defineStore('laporanPengadaan', () => {
  const items = ref<ProcurementReportItem[]>([])
  const meta = ref<ProcurementReportMeta | null>(null)
  const loading = ref(false)
  const exporting = ref(false)
  const error = ref<string | null>(null)

  const fetchAll = async (filters: ProcurementReportFilters = {}): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<ProcurementReportResponse>(
        `/api/v1/laporan/pengadaan${toQueryString(filters)}`,
      )
      items.value = response.data
      meta.value = response.meta
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Arsip pengadaan gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  const exportArchive = async (filters: ProcurementReportFilters = {}) => {
    exporting.value = true
    error.value = null

    try {
      return await getFile(`/api/v1/laporan/pengadaan/export${toQueryString(filters)}`)
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Arsip pengadaan gagal diekspor.'
      return null
    } finally {
      exporting.value = false
    }
  }

  return {
    items,
    meta,
    loading,
    exporting,
    error,
    fetchAll,
    exportArchive,
  }
})
