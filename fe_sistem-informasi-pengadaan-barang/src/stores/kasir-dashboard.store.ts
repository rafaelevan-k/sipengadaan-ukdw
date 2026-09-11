import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'

export interface KasirDashboardSummary {
  invoice_masuk: number
  menunggu_dp: number
  menunggu_pelunasan: number
  selesai_bulan_ini: number
  invoice_lunas_bulan_ini: number
  total_nominal_bulan_ini: string
  total_nominal_bulan_ini_value: number
  total_invoice_bulan_ini: number
  invoice_terlambat: number
  invoice_jatuh_tempo_hari_ini: number
  invoice_belum_lunas: number
  pembayaran_menunggu: number
  pembayaran_diproses: number
  pembayaran_berhasil_bulan_ini: number
  total_pembayaran_bulan_ini: number
  total_pembayaran: number
}

export interface KasirDashboardInvoice {
  invoice_id: number
  id: string
  supplier: string
  total: string
  status: string
  statusCode: string
  due_date: string
  due_date_iso: string | null
  due_status: string
  days_to_due: number | null
  is_overdue: boolean
  needs_action: boolean
  attention_reason: string | null
}

export interface KasirDashboardPeriod {
  year: number
  month: number
  label: string
}

export interface KasirDashboardPagination {
  current_page: number
  per_page: number
  total: number
  last_page: number
  from: number | null
  to: number | null
}

export interface KasirDashboard {
  summary: KasirDashboardSummary
  invoices: KasirDashboardInvoice[]
  invoice_pagination?: KasirDashboardPagination
  recent_payments: unknown[]
  capabilities: Record<string, boolean>
  period: KasirDashboardPeriod
  generated_at: string
}

interface KasirDashboardResponse {
  data: KasirDashboard
}

interface KasirDashboardFilters {
  page?: number
  limit?: number
}

const toQueryString = (filters: KasirDashboardFilters): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? `?${query}` : ''
}

export const useKasirDashboardStore = defineStore('kasirDashboard', () => {
  const dashboard = ref<KasirDashboard | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  const fetchDashboard = async (filters: KasirDashboardFilters = {}): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<KasirDashboardResponse>(
        `/api/v1/dashboard/kasir${toQueryString(filters)}`,
      )
      dashboard.value = response.data
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Dashboard kasir gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  return { dashboard, loading, error, fetchDashboard }
})
