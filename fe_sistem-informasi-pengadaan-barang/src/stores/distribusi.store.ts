import { defineStore } from 'pinia'
import { ref } from 'vue'
import { ApiError, getJson, patchJson } from '@/services/api'

export type DistributionStatusCode =
  | 'menunggu_distribusi'
  | 'siap_distribusi'
  | 'dikirim'
  | 'sedang_dalam_proses_distribusi'
  | 'barang_belum_lengkap_sesuai'
  | 'diterima_unit'
  | 'tertunda'

export type DistributionSortOrder = 'terbaru' | 'terlama'

export interface DistributionMonitoringItem {
  distribusi_id: number
  pembelian_id: number
  permohonan_id: number
  id: string
  pembelian_code: string | null
  permohonan_code: string | null
  barang: string
  daftar_barang: Array<{
    detail_id: number
    nama_barang: string
    jumlah: number
    satuan: string
    spesifikasi: string | null
  }>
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
  can_update_status?: boolean
  can_confirm_receipt?: boolean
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
  sedang_dalam_proses_distribusi: number
  barang_belum_lengkap_sesuai: number
  diterima_unit: number
  tertunda: number
  aktif: number
  total: number
}

export interface DistributionPaginationMeta {
  current_page: number
  per_page: number
  total: number
  last_page: number
  from: number | null
  to: number | null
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
  pagination?: DistributionPaginationMeta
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

export interface DistributionFilters {
  q?: string
  status?: string
  scope?: string
  user_id?: number
  email?: string
  page?: number
  limit?: number
  sort?: DistributionSortOrder
}

const toQueryString = (filters: DistributionFilters): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? `?${query}` : ''
}

export const useDistribusiStore = defineStore('distribusi', () => {
  const items = ref<DistributionMonitoringItem[]>([])
  const summary = ref<DistributionSummary | null>(null)
  const meta = ref<DistributionMonitoringMeta | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)
  const unitItems = ref<DistributionMonitoringItem[]>([])
  const unitSummary = ref<DistributionSummary | null>(null)
  const unitLoading = ref(false)
  const unitError = ref<string | null>(null)
  const confirmingId = ref<number | null>(null)
  const updatingId = ref<number | null>(null)

  const identityQuery = (identity?: DistributionIdentity, includeScope = true): string => {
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

  const fetchAll = async (filters: DistributionFilters = {}): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<CollectionResponse>(
        `/api/v1/distribusi-barang${toQueryString(filters)}`,
      )
      items.value = response.data
      summary.value = response.meta.summary
      meta.value = response.meta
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
      unitError.value = cause instanceof Error ? cause.message : 'Status distribusi gagal dimuat.'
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
      const index = unitItems.value.findIndex((item) => item.distribusi_id === distributionId)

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

  const updateStatus = async (
    distributionId: number,
    status: 'sedang_dalam_proses_distribusi' | 'barang_belum_lengkap_sesuai',
  ): Promise<DistributionMonitoringItem | false> => {
    updatingId.value = distributionId
    error.value = null

    try {
      const response = await patchJson<ItemResponse>(
        `/api/v1/distribusi-barang/${distributionId}/status`,
        { status },
      )
      const index = items.value.findIndex((item) => item.distribusi_id === distributionId)

      if (index >= 0) {
        items.value[index] = response.data
      }

      return response.data
    } catch (cause) {
      if (cause instanceof ApiError) {
        error.value = cause.message
      } else {
        error.value = cause instanceof Error ? cause.message : 'Status distribusi gagal diperbarui.'
      }

      return false
    } finally {
      updatingId.value = null
    }
  }

  return {
    items,
    summary,
    meta,
    loading,
    error,
    fetchAll,
    unitItems,
    unitSummary,
    unitLoading,
    unitError,
    confirmingId,
    updatingId,
    fetchForUnit,
    confirmReceipt,
    updateStatus,
  }
})
