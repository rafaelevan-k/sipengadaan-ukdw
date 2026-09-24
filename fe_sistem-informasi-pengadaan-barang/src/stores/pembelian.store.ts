import { defineStore } from 'pinia'
import { ref } from 'vue'
import { ApiError, deleteJson, getJson, postJson, putJson } from '@/services/api'

export type PurchaseStatusCode =
  | 'dipesan'
  | 'diproses'
  | 'barang_diterima'
  | 'selesai'
  | 'dibatalkan'

export interface PurchaseMonitoringItem {
  pembelian_id: number | null
  permohonan_id: number
  id: string
  supplier_id: number | null
  supplier_code: string | null
  supplier: string
  supplierType: string
  barang: string
  qty: string
  qty_value: number | null
  tanggal: string
  tanggal_iso: string | null
  statusPembelian: string
  statusPembelianCode: string
  statusPO: string
  statusPOCode: string
  source: 'pembelian' | 'permohonan'
  permohonan_code?: string | null
  unit_pemohon?: string | null
  nama_pengaju?: string | null
  alasan?: string | null
  estimasi_anggaran?: number | null
  tanggal_dibutuhkan_iso?: string | null
  can_create_po?: boolean
  approval?: Array<{
    approval_id: number
    level_label: string
    status: string
    pemberi_keputusan?: string | null
    catatan?: string | null
    perlu_approval_wr2?: boolean
    diputuskan_pada?: string | null
  }>
}

export interface PurchaseSummary {
  supplier_belum_dipilih: number
  po_belum_dibuat: number
  pembelian_berjalan: number
  pembelian_selesai: number
}

export interface PurchasePaginationMeta {
  current_page: number
  per_page: number
  total: number
  last_page: number
  from: number | null
  to: number | null
}

export interface PurchaseMonitoringMeta {
  summary: PurchaseSummary
  total: number
  limit: number
  pagination?: PurchasePaginationMeta
  available_requests?: PurchaseMonitoringItem[]
  statuses: Record<string, string>
  generated_at: string
}

interface CollectionResponse {
  data: PurchaseMonitoringItem[]
  meta: PurchaseMonitoringMeta
}

interface ItemResponse {
  data: PurchaseMonitoringItem
}

interface DeleteResponse {
  message: string
}

export interface PurchasePayload {
  permohonan_id?: number
  supplier_id: number
  tgl_pesan: string
  pembelian_status: PurchaseStatusCode
}

export interface PurchaseFilters {
  q?: string
  status?: string
  supplier_id?: number
  for_invoice?: boolean
  page?: number
  limit?: number
}

const toQueryString = (filters: PurchaseFilters): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? `?${query}` : ''
}

export const usePembelianStore = defineStore('pembelian', () => {
  const items = ref<PurchaseMonitoringItem[]>([])
  const summary = ref<PurchaseSummary | null>(null)
  const meta = ref<PurchaseMonitoringMeta | null>(null)
  const loading = ref(false)
  const saving = ref(false)
  const deleting = ref(false)
  const error = ref<string | null>(null)
  const validationErrors = ref<Record<string, string[]>>({})

  const fetchAll = async (filters: PurchaseFilters = {}): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<CollectionResponse>(
        `/api/v1/pembelian${toQueryString(filters)}`,
      )
      items.value = response.data
      summary.value = response.meta.summary
      meta.value = response.meta
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Data pembelian gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  const handleMutationError = (cause: unknown, fallback: string): false => {
    if (cause instanceof ApiError) {
      error.value = cause.message
      validationErrors.value = cause.errors
    } else {
      error.value = cause instanceof Error ? cause.message : fallback
      validationErrors.value = {}
    }

    return false
  }

  const save = async (
    payload: PurchasePayload,
    purchaseId?: number,
  ): Promise<PurchaseMonitoringItem | false> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = purchaseId
        ? await putJson<ItemResponse>(`/api/v1/pembelian/${purchaseId}`, payload)
        : await postJson<ItemResponse>('/api/v1/pembelian', payload)
      const index = response.data.pembelian_id === null
        ? -1
        : items.value.findIndex((item) => item.pembelian_id === response.data.pembelian_id)

      if (index >= 0) {
        items.value[index] = response.data
      } else {
        items.value.unshift(response.data)
      }

      return response.data
    } catch (cause) {
      return handleMutationError(cause, 'Data PO gagal disimpan.')
    } finally {
      saving.value = false
    }
  }

  const remove = async (purchaseId: number): Promise<boolean> => {
    deleting.value = true
    error.value = null
    validationErrors.value = {}

    try {
      await deleteJson<DeleteResponse>(`/api/v1/pembelian/${purchaseId}`)
      items.value = items.value.filter((item) => item.pembelian_id !== purchaseId)
      return true
    } catch (cause) {
      handleMutationError(cause, 'PO gagal dihapus.')
      return false
    } finally {
      deleting.value = false
    }
  }

  return {
    items,
    summary,
    meta,
    loading,
    saving,
    deleting,
    error,
    validationErrors,
    fetchAll,
    save,
    remove,
  }
})
