import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'
import type { PaymentMonitoringItem } from './invoice.store'

export interface PaymentHistoryEvent {
  pembayaran_id: number
  id_pembayaran: string
  urutan: number
  jenis: string
  jenis_code: string
  jumlah: string
  jumlah_value: number
  tanggal: string
  tanggal_iso: string | null
  status: string
  status_code: string
  pembayaran_file: string | null
  pembayaran_file_url: string | null
}

export type PaymentHistoryItem = PaymentMonitoringItem & {
  invoice_tanggal: string
  invoice_tanggal_iso: string | null
  invoice_file: string | null
  invoice_file_url: string | null
  invoice_status: string
  invoice_status_code: string | null
  invoice_paid: string
  invoice_paid_value: number
  invoice_remaining: string
  invoice_remaining_value: number | null
  pembelian_tanggal: string
  pembelian_tanggal_iso: string | null
  pembelian_status_code: string | null
  pembelian_status_label: string
  petugas_kasir: string | null
  petugas_kasir_available: boolean
  payment_sequence: number
  payment_count: number
  riwayat_pembayaran: PaymentHistoryEvent[]
}

export interface PaymentHistoryFilters {
  q?: string
  jenis?: string
  status?: string
  invoice_id?: number | string
  periode?: string
  date_from?: string
  date_to?: string
  page?: number
  limit?: number
}

export interface PaymentHistorySummary {
  total_pembayaran: number
  total_nominal: string
  total_nominal_value: number
  pembayaran_dp: number
  termin: number
  pelunasan: number
  menunggu: number
  diproses: number
  berhasil: number
  gagal: number
  dibatalkan: number
}

export interface PaymentHistoryPeriod {
  year: number
  month: number
  label: string
}

export interface PaymentHistoryPagination {
  current_page: number
  per_page: number
  total: number
  last_page: number
  from: number | null
  to: number | null
}

export interface PaymentHistoryMeta {
  summary: PaymentHistorySummary
  total: number
  limit: number
  pagination?: PaymentHistoryPagination
  statuses: Record<string, string>
  types: Record<string, string>
  period: PaymentHistoryPeriod
  query: Record<string, string | number | null>
  generated_at: string
}

interface PaymentHistoryResponse {
  data: PaymentHistoryItem[]
  meta: PaymentHistoryMeta
}

const toQueryString = (filters: PaymentHistoryFilters): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? `?${query}` : ''
}

export const usePaymentHistoryStore = defineStore('paymentHistory', () => {
  const items = ref<PaymentHistoryItem[]>([])
  const meta = ref<PaymentHistoryMeta | null>(null)
  const summary = ref<PaymentHistorySummary | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  const fetchAll = async (filters: PaymentHistoryFilters = {}): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<PaymentHistoryResponse>(
        `/api/v1/pembayaran${toQueryString(filters)}`,
      )
      items.value = response.data
      meta.value = response.meta
      summary.value = response.meta.summary
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Riwayat pembayaran gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  return { items, meta, summary, loading, error, fetchAll }
})
