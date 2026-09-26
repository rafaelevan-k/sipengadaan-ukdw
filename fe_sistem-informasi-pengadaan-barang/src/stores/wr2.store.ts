import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'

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

export const useWr2Store = defineStore('wr2', () => {
  const dashboard = ref<Wr2Dashboard | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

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

  return {
    dashboard,
    loading,
    error,
    fetchDashboard,
  }
})
