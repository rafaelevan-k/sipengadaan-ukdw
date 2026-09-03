import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'

export type DistributionStatusCode =
  | 'menunggu_distribusi'
  | 'siap_distribusi'
  | 'dikirim'
  | 'diterima_unit'
  | 'tertunda'

export interface DistributionMonitoringItem {
  distribusi_id: number
  pembelian_id: number
  permohonan_id: number
  id: string
  pembelian_code: string | null
  permohonan_code: string | null
  barang: string
  qty: string
  qty_value: number | null
  unit: string
  penerima: string
  tanggal: string
  tanggal_iso: string | null
  status: string
  statusCode: DistributionStatusCode | string
  active: boolean
  supplier_id: number
  supplier_code: string | null
  supplier: string
  unit_pemohon: string | null
  pembelian_status: string | null
}

export interface DistributionSummary {
  menunggu_distribusi: number
  siap_distribusi: number
  dikirim: number
  diterima_unit: number
  tertunda: number
  aktif: number
  total: number
}

interface DistributionMonitoringMeta {
  summary: DistributionSummary
  total: number
  limit: number
  statuses: Record<string, string>
  generated_at: string
}

interface CollectionResponse {
  data: DistributionMonitoringItem[]
  meta: DistributionMonitoringMeta
}

export const useDistribusiStore = defineStore('distribusi', () => {
  const items = ref<DistributionMonitoringItem[]>([])
  const summary = ref<DistributionSummary | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  const fetchAll = async (): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<CollectionResponse>('/api/v1/distribusi-barang')
      items.value = response.data
      summary.value = response.meta.summary
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Data distribusi gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  return { items, summary, loading, error, fetchAll }
})
