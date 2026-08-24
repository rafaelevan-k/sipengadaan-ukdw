import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson, postJson } from '@/services/api'

export interface IncomingRequestDetail {
  detail_id: number
  nama_barang: string
  jumlah: number
  spesifikasi: string
}

export interface IncomingRequestApproval {
  approval_id: number
  level: number
  status: string
  pemberi_keputusan: string | null
  catatan: string | null
  perlu_approval_wr2: boolean
  diputuskan_pada: string | null
}

export interface IncomingRequest {
  permohonan_id: number
  id: string
  unit: string
  tanggal: string
  tanggal_iso: string
  barang: string
  qty: string
  alasan: string
  anggaran: string
  estimasi_anggaran: number
  prioritas: string
  prioritas_code: string
  status: string
  status_code: string
  pendingDi: string
  sla: string
  slaOverdue: boolean
  sla_hari: number
  sla_deadline: string
  sla_sisa_hari: number | null
  detail_barang: IncomingRequestDetail[]
  approval: IncomingRequestApproval[]
}

export interface UrgentIncomingRequest {
  id: string
  barang: string
  unit: string
  sla: string
  slaOverdue: boolean
  stage: string
  sla_deadline: string
}

interface IncomingRequestMeta {
  summary: {
    permohonan_baru: number
    menunggu_verifikasi: number
    menunggu_approval: number
    sla_mendekati_deadline: number
  }
  urgent_items: UrgentIncomingRequest[]
  filters: {
    units: string[]
    priorities: string[]
    statuses: string[]
  }
  sla_rules: Record<'rendah' | 'sedang' | 'tinggi', number>
}

export interface IncomingRequestFilters {
  q?: string
  status?: string
  unit?: string
  prioritas?: string
}

interface CollectionResponse {
  data: IncomingRequest[]
  meta: IncomingRequestMeta
}

interface ItemResponse {
  data: IncomingRequest
}

type Decision = 'approve' | 'tolak' | 'revisi'

export const useIncomingRequestStore = defineStore('incoming-request', () => {
  const items = ref<IncomingRequest[]>([])
  const meta = ref<IncomingRequestMeta | null>(null)
  const selected = ref<IncomingRequest | null>(null)
  const loading = ref(false)
  const deciding = ref(false)
  const error = ref<string | null>(null)
  let fetchSequence = 0

  const fetchAll = async (filters: IncomingRequestFilters = {}): Promise<boolean> => {
    const sequence = ++fetchSequence
    loading.value = true
    error.value = null

    const query = new URLSearchParams()
    Object.entries(filters).forEach(([key, value]) => {
      if (value) query.set(key, value)
    })

    try {
      const suffix = query.size > 0 ? `?${query.toString()}` : ''
      const response = await getJson<CollectionResponse>(`/api/v1/permohonan-pengadaan${suffix}`)
      if (sequence === fetchSequence) {
        items.value = response.data
        meta.value = response.meta
      }
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Data pengajuan masuk gagal dimuat.'
      return false
    } finally {
      if (sequence === fetchSequence) loading.value = false
    }
  }

  const fetchDetail = async (id: number): Promise<IncomingRequest | null> => {
    error.value = null
    try {
      const response = await getJson<ItemResponse>(`/api/v1/permohonan-pengadaan/${id}`)
      selected.value = response.data
      return response.data
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Detail pengajuan gagal dimuat.'
      return null
    }
  }

  const decide = async (id: number, decision: Decision): Promise<IncomingRequest | null> => {
    if (deciding.value) return null

    deciding.value = true
    error.value = null
    try {
      const response = await postJson<ItemResponse>(`/api/v1/permohonan-pengadaan/${id}/approval`, {
        keputusan: decision,
      })
      const index = items.value.findIndex((item) => item.permohonan_id === id)
      if (index >= 0) items.value[index] = response.data
      selected.value = response.data
      return response.data
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Keputusan pengajuan gagal disimpan.'
      return null
    } finally {
      deciding.value = false
    }
  }

  return { items, meta, selected, loading, deciding, error, fetchAll, fetchDetail, decide }
})
