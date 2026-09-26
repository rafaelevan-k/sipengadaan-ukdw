import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { getJson } from '@/services/api'

export interface KepalaBiro2Summary {
  waiting_verification: number
  requests_this_month: number
  urgent_verification: number
  waiting_head_approval: number
  waiting_wr2_approval: number
  urgent_approval: number
  active_purchases: number
  active_purchase_value: string
  unpaid_invoices: number
  pending_payments: number
  active_distributions: number
  overdue_distributions: number
}

export interface PipelineStage {
  key: string
  label: string
  count: number
  urgent: boolean
}

export interface ProcurementPipelineStage extends PipelineStage {
  active: boolean
  progressPct: number
}

export interface ProcurementPipeline {
  stages: ProcurementPipelineStage[]
  generated_at: string
}

export interface ApprovalRequest {
  id: number
  reference: string
  applicant: string
  item: string
  invoice_value: string | null
  status: string
  pending_at: string | null
  submitted_at: string
  age_days: number
  is_overdue: boolean
}

export interface DashboardActivity {
  actor: string
  action: string
  reference: string
  event_date: string
  type: 'permohonan' | 'pembelian' | 'invoice' | 'pembayaran' | 'distribusi'
}

export interface CategoryExpense {
  code: string
  label: string
  total_value: number
}

export interface KepalaBiro2Dashboard {
  summary: KepalaBiro2Summary
  pipeline: PipelineStage[]
  approval_requests: ApprovalRequest[]
  category_expenses: CategoryExpense[]
  activities: DashboardActivity[]
  capabilities: {
    organization_unit_available: boolean
    budget_estimate_available: boolean
    sla_available: boolean
    audit_log_available: boolean
  }
  generated_at: string
}

interface DashboardResponse {
  data: KepalaBiro2Dashboard
}

interface ProcurementPipelineResponse {
  data: ProcurementPipeline
}

export const useBiro2Store = defineStore('biro2', () => {
  const dashboard = ref<KepalaBiro2Dashboard | null>(null)
  const procurementPipeline = ref<ProcurementPipeline | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)
  const pipelineLoading = ref(false)
  const pipelineError = ref<string | null>(null)
  const hasData = computed(() => dashboard.value !== null)

  const fetchKepalaDashboard = async (): Promise<void> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<DashboardResponse>('/api/v1/dashboard/kepala-biro-2')
      dashboard.value = response.data
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Dashboard gagal dimuat.'
    } finally {
      loading.value = false
    }
  }

  const fetchProcurementPipeline = async (): Promise<boolean> => {
    pipelineLoading.value = true
    pipelineError.value = null

    try {
      const response = await getJson<ProcurementPipelineResponse>(
        '/api/v1/permohonan-pengadaan/pipeline',
      )
      procurementPipeline.value = response.data
      return true
    } catch (cause) {
      pipelineError.value =
        cause instanceof Error ? cause.message : 'Pipeline pengadaan gagal dimuat.'
      return false
    } finally {
      pipelineLoading.value = false
    }
  }

  return {
    dashboard,
    procurementPipeline,
    loading,
    error,
    pipelineLoading,
    pipelineError,
    hasData,
    fetchKepalaDashboard,
    fetchProcurementPipeline,
  }
})
