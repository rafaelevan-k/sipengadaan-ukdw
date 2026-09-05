import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson, patchJson } from '@/services/api'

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
  jumlah: number | null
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
  profile?: {
    user_id: number
    name: string
    unit: string
    unit_code: string
    role: string | null
  } | null
  summary: DistributionSummary
  total: number
  limit: number
  scope?: string
  statuses: Record<string, string>
  generated_at: string
}

interface CollectionResponse {
  data: DistributionMonitoringItem[]
  meta: DistributionMonitoringMeta
}

interface ItemResponse {
  data: DistributionMonitoringItem
}

export interface DistributionIdentity {
  user_id?: number
  email?: string
}

export const useDistribusiStore = defineStore('distribusi', () => {
  const items = ref<DistributionMonitoringItem[]>([])
  const summary = ref<DistributionSummary | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)
  const unitItems = ref<DistributionMonitoringItem[]>([])
  const unitSummary = ref<DistributionSummary | null>(null)
  const unitLoading = ref(false)
  const unitError = ref<string | null>(null)
  const confirmingId = ref<number | null>(null)

  const identityQuery = (
    identity?: DistributionIdentity,
    includeScope = true,
  ): string => {
    const params = new URLSearchParams()

    if (includeScope) {
      params.set('scope', 'saya')
      params.set('limit', '100')
    }

    if (identity?.user_id !== undefined) {
      params.set('user_id', String(identity.user_id))
    }

    if (identity?.email) {
      params.set('email', identity.email)
    }

    return params.toString()
  }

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

  const fetchForUnit = async (identity?: DistributionIdentity): Promise<boolean> => {
    unitLoading.value = true
    unitError.value = null

    try {
      const response = await getJson<CollectionResponse>(
        `/api/v1/distribusi-barang?${identityQuery(identity)}`,
      )
      unitItems.value = response.data
      unitSummary.value = response.meta.summary
      return true
    } catch (cause) {
      unitError.value = cause instanceof Error
        ? cause.message
        : 'Status distribusi gagal dimuat.'
      return false
    } finally {
      unitLoading.value = false
    }
  }

  const confirmReceipt = async (
    distributionId: number,
    identity?: DistributionIdentity,
  ): Promise<DistributionMonitoringItem | false> => {
    confirmingId.value = distributionId
    unitError.value = null

    try {
      const query = identityQuery(identity, false)
      const response = await patchJson<ItemResponse>(
        `/api/v1/distribusi-barang/${distributionId}/terima${query ? `?${query}` : ''}`,
        {},
      )
      const index = unitItems.value.findIndex(item => item.distribusi_id === distributionId)

      if (index >= 0) {
        unitItems.value[index] = response.data
      }

      await fetchForUnit(identity)
      return response.data
    } catch (cause) {
      if (cause instanceof Error) {
        unitError.value = cause.message
      } else {
        unitError.value = 'Konfirmasi penerimaan gagal disimpan.'
      }

      return false
    } finally {
      confirmingId.value = null
    }
  }

  return {
    items,
    summary,
    loading,
    error,
    fetchAll,
    unitItems,
    unitSummary,
    unitLoading,
    unitError,
    confirmingId,
    fetchForUnit,
    confirmReceipt,
  }
})
