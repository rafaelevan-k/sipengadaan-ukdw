import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'
import type { UnitPemohonStatusItem } from './unitPemohon.store'

export interface Wr2DashboardSummary {
  pending_approval_count: number
  pending_approval_value: number
  pending_approval_value_label: string
  preview_approval_count: number
  preview_approval_value: number
  preview_approval_value_label: string
  sla_attention_count: number
  sla_attention_total: number
  approval_threshold: number
  approved_count: number
  rejected_count: number
  revision_count: number
  year: number
}

export interface Wr2BudgetSummary {
  key: 'approved' | 'pending' | 'rejected_cancelled' | string
  label: string
  note: string
  value: string
  value_numeric: number
  percentage: number
}

export interface Wr2UnitSpending {
  name: string
  value: string
  value_numeric: number
  percentage: number
}

export interface Wr2Dashboard {
  summary: Wr2DashboardSummary
  budget_summary: Wr2BudgetSummary[]
  unit_spendings: Wr2UnitSpending[]
  period: {
    year: number
    label: string
  }
  capabilities: {
    approval_queue: boolean
    budget_summary: boolean
    unit_spendings: boolean
    year_filter: boolean
  }
  generated_at: string
}

interface DashboardResponse {
  data: Wr2Dashboard
}

export type Wr2OwnSubmission = UnitPemohonStatusItem

export interface Wr2OwnSubmissionPagination {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface Wr2OwnSubmissionsMeta {
  total: number
  limit: number
  status: string
  filters: {
    years: number[]
  }
  pagination: Wr2OwnSubmissionPagination
}

export interface FetchWr2OwnSubmissionsFilters {
  q?: string
  status?: string
  kategori?: string
  tahun?: number
  page?: number
  limit?: number
}

interface Wr2OwnSubmissionsResponse {
  data: Wr2OwnSubmission[]
  meta: Wr2OwnSubmissionsMeta
}

export const useWr2Store = defineStore('wr2', () => {
  const dashboard = ref<Wr2Dashboard | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)
  const ownSubmissions = ref<Wr2OwnSubmission[]>([])
  const ownSubmissionsMeta = ref<Wr2OwnSubmissionsMeta | null>(null)
  const ownSubmissionsLoading = ref(false)
  const ownSubmissionsError = ref<string | null>(null)

  const fetchDashboard = async (year?: number): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const query = year ? `?tahun=${encodeURIComponent(String(year))}` : ''
      const response = await getJson<DashboardResponse>(`/api/v1/dashboard/wr2${query}`)
      dashboard.value = response.data
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Dashboard WR2 gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  const fetchOwnSubmissions = async (
    filters: FetchWr2OwnSubmissionsFilters = {},
  ): Promise<boolean> => {
    ownSubmissionsLoading.value = true
    ownSubmissionsError.value = null

    const page = Math.max(1, Math.floor(filters.page ?? 1))
    const limit = Math.min(100, Math.max(1, Math.floor(filters.limit ?? 10)))
    const params = new URLSearchParams({
      scope: 'saya',
      status: filters.status ?? 'semua',
      page: String(page),
      limit: String(limit),
    })

    if (filters.q?.trim()) {
      params.set('q', filters.q.trim())
    }

    if (filters.kategori && filters.kategori !== 'semua') {
      params.set('kategori', filters.kategori)
    }

    if (filters.tahun) {
      params.set('tahun', String(filters.tahun))
    }

    try {
      const response = await getJson<Wr2OwnSubmissionsResponse>(
        `/api/v1/permohonan-pengadaan?${params.toString()}`,
      )
      ownSubmissions.value = response.data
      ownSubmissionsMeta.value = response.meta
      return true
    } catch (cause) {
      ownSubmissionsError.value = cause instanceof Error
        ? cause.message
        : 'Pengajuan Anda gagal dimuat.'
      return false
    } finally {
      ownSubmissionsLoading.value = false
    }
  }

  return {
    dashboard,
    loading,
    error,
    ownSubmissions,
    ownSubmissionsMeta,
    ownSubmissionsLoading,
    ownSubmissionsError,
    fetchDashboard,
    fetchOwnSubmissions,
  }
})
