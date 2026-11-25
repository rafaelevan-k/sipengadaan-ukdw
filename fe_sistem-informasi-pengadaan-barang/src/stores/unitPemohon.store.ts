import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { ApiError, getJson, postFormData, putFormData } from '@/services/api'

export interface UnitPemohonProfile {
  user_id: number | null
  name: string
  unit: string
  unit_code: string | null
  role: string
}

export interface UnitPemohonSummary {
  pengajuan_aktif: number
  menunggu_verifikasi: number
  disetujui_bulan_ini: number
  barang_siap_diterima: number
  total_pengajuan: number
  pengajuan_selesai: number
  pengajuan_ditolak: number
  pengajuan_revisi: number
}

export interface UnitPemohonRecentRequest {
  permohonan_id: number
  id: string
  barang: string
  nama_barang: string | null
  qty: string
  total_item: number
  total_quantity: number
  tanggal: string
  tanggal_iso: string | null
  status: string
  status_code: string
  stage_code: string
  pendingDi: string
  pending_at: string
  anggaran: string
  estimasi_anggaran: number
  prioritas: string
  prioritas_code: string
  alasan: string | null
  sla: string
  slaOverdue: boolean
  sla_hari: number
  sla_deadline: string
  sla_sisa_hari: number | null
  purchase_status: string | null
  distribution_status: string | null
  approval_note: string | null
  is_active: boolean
}

export interface UnitPemohonRequest extends UnitPemohonRecentRequest {
  user_id: number
  can_revise?: boolean
  unit: string
  pengaju: string | null
  nama_pengaju: string | null
  nomor_tor_kas_bon_permintaan: string | null
  tanggal_tor_kas_bon_permintaan: string | null
  kode_budget_coa: string | null
  nama_kegiatan: string | null
  tanggal_dibutuhkan: string | null
  tujuan_pengiriman: string | null
  catatan: string | null
  lampiran_file: string | null
  lampiran_url: string | null
  surat_permintaan_pembelian_file: string | null
  nomor_surat_permintaan_pembelian: string
  surat_permintaan_pembelian_url: string | null
  detail_barang: Array<{
    detail_id: number
    nama_barang: string
    kategori_barang: string | null
    jumlah: number
    satuan: string
    unit_desc: string | null
    vendor_rekomendasi_user: string | null
    harga_satuan: number
    subtotal: number
    spesifikasi: string
    catatan: string | null
  }>
  approval: Array<{
    approval_id: number
    level: number
    level_code: string
    level_label: string
    status: string
    pemberi_keputusan: string | null
    catatan: string | null
    perlu_approval_wr2: boolean
    diputuskan_pada: string | null
  }>
}

export interface UnitPemohonStatusItem extends UnitPemohonRequest {
  tanggal_selesai: string | null
  tanggal_ditolak: string | null
  totalItem: number
  totalQuantity: number
  estimasi: number
  catatanBiro: string | null
  detailBarang: UnitPemohonRequest['detail_barang']
  pembelian: Array<{
    pembelian_id: number
    tgl_pesan: string | null
    status_code: string
    supplier: {
      supplier_id: number
      kode: string
      nama: string
      jenis_barang: string | null
      alamat: string
      no_telp: string
    } | null
    invoice: Array<{
      invoice_id: number
      nomor: string
      tanggal: string | null
      total: number
      invoice_file: string | null
      pembayaran: Array<{
        pembayaran_id: number
        jenis: string
        jumlah: number
        tanggal: string | null
        status_code: string
      }>
    }>
    distribusi: Array<{
      distribusi_id: number
      tanggal: string | null
      penerima: string
      status_code: string
    }>
  }>
  laporanKerusakan: {
    laporan_id: number
    nama_barang: string
    lokasi: string | null
    deskripsi: string
    tanggal: string | null
    status_code: string
    foto_url: string | null
  } | null
}

export interface CreateProcurementItem {
  nama_barang: string
  kategori_barang: string
  jumlah: number
  satuan: string
  unit_desc: string
  vendor_rekomendasi_user: string
  spesifikasi: string
  harga_satuan: number
  catatan?: string
}

export type JenisNomor = 'TOR' | 'KAS'

export interface RequestNumberingPreview {
  unit: string
  tahun: number
  nomor: Record<JenisNomor, string>
  kode_budget_coa: string | null
  anggaran: {
    anggaran_id: number
    nama_unit: string
    tahun_anggaran: number
    total_anggaran: number
    sisa_anggaran: number
  } | null
}

export interface CreateProcurementPayload {
  user_id?: number
  email?: string
  /** Number template; the backend generates the number and the budget code. */
  jenis_nomor: JenisNomor
  tanggal_tor_kas_bon_permintaan: string
  nama_kegiatan: string
  tanggal_dibutuhkan: string
  tujuan_pengiriman: string
  alasan: string
  catatan?: string
  lampiran_file?: File | null
  detail_barang: CreateProcurementItem[]
}

export interface UnitPemohonDashboard {
  profile: UnitPemohonProfile
  summary: UnitPemohonSummary
  recent_requests: UnitPemohonRecentRequest[]
  capabilities: {
    create_request: boolean
    track_request_status: boolean
    confirm_receipt: boolean
    connected_to_biro_2_flow: boolean
  }
  generated_at: string
}

interface DashboardResponse {
  data: UnitPemohonDashboard
}

interface DashboardIdentity {
  user_id?: number
  email?: string
}

interface ItemResponse<T> {
  data: T
}

interface UnitPemohonStatusApiItem extends UnitPemohonRequest {
  tanggal_selesai: string | null
  tanggal_ditolak: string | null
  total_item: number
  total_quantity: number
  pending_at: string
  catatan_biro: string | null
  pembelian: UnitPemohonStatusItem['pembelian']
  laporan_kerusakan: UnitPemohonStatusItem['laporanKerusakan']
}

interface StatusResponse {
  data: UnitPemohonStatusApiItem[]
  meta: {
    profile: UnitPemohonProfile & { unit_code: string }
    summary: {
      total: number
      aktif: number
    }
    total: number
    limit: number
    scope: string
    status: string
    statuses: Record<string, string>
    query: {
      q: string
      status: string
    }
    generated_at: string
  }
}

const mapStatusItem = (item: UnitPemohonStatusApiItem): UnitPemohonStatusItem => ({
  ...item,
  totalItem: item.total_item,
  totalQuantity: item.total_quantity,
  estimasi: item.estimasi_anggaran,
  catatanBiro: item.catatan_biro ?? item.approval_note,
  detailBarang: item.detail_barang,
  pembelian: item.pembelian,
  laporanKerusakan: item.laporan_kerusakan,
})

const procurementFormData = (payload: CreateProcurementPayload): FormData => {
  const formData = new FormData()
  formData.append('jenis_nomor', payload.jenis_nomor)
  formData.append('tanggal_tor_kas_bon_permintaan', payload.tanggal_tor_kas_bon_permintaan)
  formData.append('nama_kegiatan', payload.nama_kegiatan)
  formData.append('tanggal_dibutuhkan', payload.tanggal_dibutuhkan)
  formData.append('tujuan_pengiriman', payload.tujuan_pengiriman)
  formData.append('alasan', payload.alasan)
  formData.append('detail_barang', JSON.stringify(payload.detail_barang))

  if (payload.user_id !== undefined) {
    formData.append('user_id', String(payload.user_id))
  }

  if (payload.email) {
    formData.append('email', payload.email)
  }

  if (payload.catatan) {
    formData.append('catatan', payload.catatan)
  }

  if (payload.lampiran_file instanceof File) {
    formData.append('lampiran_file', payload.lampiran_file)
  }

  return formData
}

export const useUnitPemohonStore = defineStore('unitPemohon', () => {
  const dashboard = ref<UnitPemohonDashboard | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)
  const statusRequests = ref<UnitPemohonStatusItem[]>([])
  const statusMeta = ref<StatusResponse['meta'] | null>(null)
  const statusLoading = ref(false)
  const statusError = ref<string | null>(null)
  const historyRequests = ref<UnitPemohonStatusItem[]>([])
  const historyMeta = ref<StatusResponse['meta'] | null>(null)
  const historyLoading = ref(false)
  const historyError = ref<string | null>(null)
  const saving = ref(false)
  const validationErrors = ref<Record<string, string[]>>({})
  const activeIdentity = ref<DashboardIdentity | undefined>(undefined)
  const hasData = computed(() => dashboard.value !== null)

  const resolveIdentity = (identity?: DashboardIdentity): DashboardIdentity | undefined => {
    if (identity !== undefined) {
      activeIdentity.value = identity
    }

    return identity ?? activeIdentity.value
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

  const fetchDashboard = async (identity?: DashboardIdentity): Promise<boolean> => {
    loading.value = true
    error.value = null
    const effectiveIdentity = resolveIdentity(identity)

    try {
      const params = new URLSearchParams()

      if (effectiveIdentity?.user_id !== undefined) {
        params.set('user_id', String(effectiveIdentity.user_id))
      }

      if (effectiveIdentity?.email) {
        params.set('email', effectiveIdentity.email)
      }

      const query = params.toString()
      const response = await getJson<DashboardResponse>(
        `/api/v1/dashboard/unit-pemohon${query ? `?${query}` : ''}`,
      )
      dashboard.value = response.data
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Dashboard gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  const fetchStatus = async (identity?: DashboardIdentity): Promise<boolean> => {
    statusLoading.value = true
    statusError.value = null
    const effectiveIdentity = resolveIdentity(identity)

    try {
      const params = new URLSearchParams({
        scope: 'saya',
        status: 'aktif',
        limit: '100',
      })

      if (effectiveIdentity?.user_id !== undefined) {
        params.set('user_id', String(effectiveIdentity.user_id))
      }

      if (effectiveIdentity?.email) {
        params.set('email', effectiveIdentity.email)
      }

      const response = await getJson<StatusResponse>(
        `/api/v1/permohonan-pengadaan?${params.toString()}`,
      )
      statusRequests.value = response.data.map(mapStatusItem)
      statusMeta.value = response.meta
      return true
    } catch (cause) {
      statusError.value = cause instanceof Error
        ? cause.message
        : 'Status pengajuan gagal dimuat.'
      return false
    } finally {
      statusLoading.value = false
    }
  }

  const fetchHistory = async (identity?: DashboardIdentity): Promise<boolean> => {
    historyLoading.value = true
    historyError.value = null
    const effectiveIdentity = resolveIdentity(identity)

    try {
      const params = new URLSearchParams({
        scope: 'saya',
        status: 'riwayat',
        limit: '100',
      })

      if (effectiveIdentity?.user_id !== undefined) {
        params.set('user_id', String(effectiveIdentity.user_id))
      }

      if (effectiveIdentity?.email) {
        params.set('email', effectiveIdentity.email)
      }

      const response = await getJson<StatusResponse>(
        `/api/v1/permohonan-pengadaan?${params.toString()}`,
      )
      historyRequests.value = response.data.map(mapStatusItem)
      historyMeta.value = response.meta
      return true
    } catch (cause) {
      historyError.value = cause instanceof Error
        ? cause.message
        : 'Riwayat pengajuan gagal dimuat.'
      return false
    } finally {
      historyLoading.value = false
    }
  }

  const createRequest = async (
    payload: CreateProcurementPayload,
  ): Promise<UnitPemohonRequest | false> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = await postFormData<ItemResponse<UnitPemohonRequest>>(
        '/api/v1/permohonan-pengadaan',
        procurementFormData(payload),
      )
      await fetchDashboard({ user_id: response.data.user_id })
      return response.data
    } catch (cause) {
      return handleMutationError(cause, 'Permohonan pengadaan gagal dibuat.')
    } finally {
      saving.value = false
    }
  }

  const resubmitRevision = async (
    requestId: number,
    payload: CreateProcurementPayload,
  ): Promise<UnitPemohonRequest | false> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = await putFormData<ItemResponse<UnitPemohonRequest>>(
        `/api/v1/permohonan-pengadaan/${requestId}/revisi`,
        procurementFormData(payload),
      )
      await fetchDashboard({ user_id: response.data.user_id })
      return response.data
    } catch (cause) {
      return handleMutationError(cause, 'Revisi permohonan gagal dikirim ulang.')
    } finally {
      saving.value = false
    }
  }

  return {
    dashboard,
    profile: computed(() => dashboard.value?.profile ?? null),
    summary: computed(() => dashboard.value?.summary ?? null),
    recentRequests: computed(() => dashboard.value?.recent_requests ?? []),
    loading,
    error,
    statusRequests,
    statusMeta,
    statusLoading,
    statusError,
    historyRequests,
    historyMeta,
    historyLoading,
    historyError,
    saving,
    validationErrors,
    hasData,
    fetchDashboard,
    fetchStatus,
    fetchHistory,
    createRequest,
    resubmitRevision,
  }
})
