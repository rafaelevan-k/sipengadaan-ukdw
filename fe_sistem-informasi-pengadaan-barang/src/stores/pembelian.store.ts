import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson } from '@/services/api'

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
}

export interface PurchaseSummary {
  supplier_belum_dipilih: number
  po_belum_dibuat: number
  pembelian_berjalan: number
  pembelian_selesai: number
}

interface PurchaseMonitoringMeta {
  summary: PurchaseSummary
  total: number
  limit: number
  statuses: Record<string, string>
  generated_at: string
}

interface CollectionResponse {
  data: PurchaseMonitoringItem[]
  meta: PurchaseMonitoringMeta
}

export const usePembelianStore = defineStore('pembelian', () => {
  const items = ref<PurchaseMonitoringItem[]>([])
  const summary = ref<PurchaseSummary | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  const fetchAll = async (): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<CollectionResponse>('/api/v1/pembelian')
      items.value = response.data
      summary.value = response.meta.summary
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Data pembelian gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  return { items, summary, loading, error, fetchAll }
})
