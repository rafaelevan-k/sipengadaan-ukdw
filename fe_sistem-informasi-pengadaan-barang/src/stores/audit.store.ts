import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'

export interface AuditActivity {
  audit_id: number
  actor: string
  actor_role: string | null
  action: string
  action_code: string
  detail: string | null
  reference: string | null
  module: string
  module_code: string
  status: string
  status_code: string
  time: string
  event_at: string | null
  ip_address: string | null
}

export interface AuditLogMeta {
  summary: {
    total: number
    hari_ini: number
    berhasil: number
    gagal: number
  }
  total: number
  limit: number
  modules: Record<string, string>
  actions: Record<string, string>
  statuses: Record<string, string>
  generated_at: string
}

interface AuditLogResponse {
  data: AuditActivity[]
  meta: AuditLogMeta
}

export interface AuditLogFilters {
  q?: string
  module?: string
  action?: string
  status?: string
  periode?: string
  date_from?: string
  date_to?: string
  limit?: number
}

const toQueryString = (filters: AuditLogFilters): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? '?' + query : ''
}

export const useAuditStore = defineStore('audit', () => {
  const activities = ref<AuditActivity[]>([])
  const meta = ref<AuditLogMeta | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  const fetchAll = async (filters: AuditLogFilters = { limit: 8 }): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<AuditLogResponse>(
        '/api/v1/audit-log' + toQueryString({ limit: 8, ...filters }),
      )
      activities.value = response.data
      meta.value = response.meta
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Log aktivitas gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  return {
    activities,
    meta,
    loading,
    error,
    fetchAll,
  }
})
