import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getJson, postJson } from '@/services/api'

export interface IncomingRequestDetail {
  detail_id: number
  nama_barang: string
  jumlah: number
  satuan: string | null
  spesifikasi: string
  unit_desc: string | null
  vendor_rekomendasi_user: string | null
  harga_satuan: number
  subtotal: number
  catatan: string | null
}

export interface IncomingRequestApproval {
  approval_id: number
  level: number
  level_code: string
  level_label: string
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
  pengaju: string | null
  tanggal: string
  tanggal_iso: string
  nama_pengaju: string | null
  nomor_tor_kas_bon_permintaan: string | null
  tanggal_tor_kas_bon_permintaan: string | null
  kode_budget_coa: string | null
  nama_kegiatan: string | null
  tanggal_dibutuhkan: string | null
  tujuan_pengiriman: string | null
  nomor_surat_permintaan_pembelian: string
  surat_permintaan_pembelian_url: string | null
  barang: string
  qty: string
  alasan: string
  catatan: string | null
  anggaran: string
  estimasi_anggaran: number
  requires_wr2_approval?: boolean
  requires_krt_verification: boolean
  krt_verification_status: string | null
  krt_verification_label: string | null
  krt_verification_note: string | null
  lampiran_file: string | null
  lampiran_url: string | null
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
  can_decide: boolean
  decision_role: string | null
  available_decisions: string[]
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
  total: number
  limit: number
  pagination?: {
    current_page: number
    per_page: number
    total: number
    last_page: number
    from: number | null
    to: number | null
  }
  filters: {
    units: string[]
    priorities: string[]
    statuses: string[]
  }
  sla_rules: Record<'rendah' | 'sedang' | 'tinggi', number>
}

export interface IncomingRequestFilters {
  scope?: 'saya' | 'approval_wr2'
  q?: string
  status?: string
  unit?: string
  prioritas?: string
  urutan?: 'terlama' | 'terbaru'
  page?: number
  limit?: number
}

interface CollectionResponse {
  data: IncomingRequest[]
  meta: IncomingRequestMeta
}

interface ItemResponse {
  data: IncomingRequest
}

type Decision = 'approve' | 'tolak' | 'revisi'

interface PendingCounts {
  kepala_biro_2: number
  unit_logistik_inventaris: number
}

export const useIncomingRequestStore = defineStore('incoming-request', () => {
  const items = ref<IncomingRequest[]>([])
  const meta = ref<IncomingRequestMeta | null>(null)
  const selected = ref<IncomingRequest | null>(null)
  const loading = ref(false)
  const deciding = ref(false)
  const error = ref<string | null>(null)
  const pendingCounts = ref<PendingCounts | null>(null)
  let pendingCountSequence = 0
  let fetchSequence = 0

  const resetPendingCounts = () => {
    pendingCountSequence++
    pendingCounts.value = null
  }

  const fetchPendingCounts = async (): Promise<void> => {
    const sequence = ++pendingCountSequence
    try {
      const response = await getJson<{ data: PendingCounts }>('/api/v1/permohonan-pengadaan/pending-counts')
      if (sequence === pendingCountSequence) pendingCounts.value = response.data
    } catch {
      // A failed notification refresh must not interrupt the current page.
    }
  }

  const fetchAll = async (filters: IncomingRequestFilters = {}): Promise<boolean> => {
    const sequence = ++fetchSequence
    loading.value = true
    error.value = null

    const query = new URLSearchParams()
    Object.entries(filters).forEach(([key, value]) => {
      if (value) query.set(key, String(value))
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

  const decide = async (
    id: number,
    decision: Decision,
    catatan?: string,
  ): Promise<IncomingRequest | null> => {
    if (deciding.value) return null

    deciding.value = true
    error.value = null
    try {
      const payload: { keputusan: Decision; catatan?: string } = { keputusan: decision }
      const trimmedNote = catatan?.trim()

      if (trimmedNote) {
        payload.catatan = trimmedNote
      }

      const response = await postJson<ItemResponse>(`/api/v1/permohonan-pengadaan/${id}/approval`, {
        ...payload,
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

  return {
    items, meta, selected, loading, deciding, error, fetchAll, fetchDetail, decide,
    pendingCounts, fetchPendingCounts, resetPendingCounts,
  }
})
