import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { ApiError, getJson, postFormData, postJson } from '@/services/api'

export interface DamageReportItem {
  laporan_id: number
  id: string
  user_id: number
  pelapor: string | null
  pelapor_email: string | null
  unit: string
  unit_pelapor: string | null
  barang: string
  nama_barang: string
  lokasi: string | null
  deskripsi: string
  tanggal: string
  tanggal_iso: string | null
  urgensi: string
  urgensi_code: string
  prioritas?: string
  prioritas_code?: string
  laporan_status: string
  status: string
  status_laporan: string
  status_code: string
  convertible: boolean
  permohonan_id: number | null
  permohonan_code: string | null
  permohonan?: LinkedProcurementRequest | null
  foto_file: string | null
  foto_url: string | null
  diteruskan_ke_krt: boolean
  diteruskan_ke_krt_at: string | null
  verifikasi: VerificationItem[]
  latest_verification: VerificationItem | null
}

export interface VerificationItem {
  verifikasi_id: number
  laporan_id: number | null
  id: string | null
  laporan_code: string | null
  unit: string | null
  pelapor: string | null
  barang: string | null
  lokasi: string | null
  deskripsi: string | null
  hasil: string
  hasil_code: string
  tanggalVerifikasi: string
  verifikasi_tgl: string | null
  periode: string | null
  periode_label: string | null
  catatan: string | null
  petugas: string
  foto_url: string | null
}

export interface LinkedProcurementRequest {
  permohonan_id: number
  id: string
  nama_pengaju: string | null
  unit: string | null
  tanggal: string | null
  tanggal_iso: string | null
  alasan: string | null
  catatan: string | null
  nama_kegiatan: string | null
  tanggal_dibutuhkan: string | null
  tujuan_pengiriman: string | null
  kode_budget_coa: string | null
  estimasi_anggaran: number
  status: string
  status_code: string
  detail_barang: Array<{
    detail_id: number
    nama_barang: string
    jumlah: number
    satuan: string | null
    spesifikasi: string | null
    catatan: string | null
  }>
}

export interface DamageReportSummary {
  laporan_masuk: number
  menunggu_verifikasi: number
  perlu_pengecekan_ulang: number
  terverifikasi_rusak: number
  tidak_rusak: number
  jadi_permohonan: number
  aktif: number
  total: number
}

export interface DamageReportPayload {
  user_id?: number
  permohonan_id?: number
  unit_pelapor: string
  nama_barang: string
  lokasi: string
  deskripsi: string
  tgl_lapor: string
  urgensi?: 'rendah' | 'normal' | 'mendesak'
  foto_file: File
}

interface ReportMeta {
  summary: DamageReportSummary
  total: number
  limit: number
  pagination?: PaginationMeta
  statuses: Record<string, string>
  urgencies: Record<string, string>
  units: string[]
  generated_at: string
}

interface PaginationMeta {
  current_page: number
  per_page: number
  total: number
  last_page: number
  from: number | null
  to: number | null
}

interface VerificationMeta {
  summary: Record<string, number>
  total: number
  limit: number
  pagination?: PaginationMeta
  results: Record<string, string>
  periods: Array<{ value: string; label: string }>
  generated_at: string
}

interface ReportCollectionResponse {
  data: DamageReportItem[]
  meta: ReportMeta
}

interface ReportResponse {
  data: DamageReportItem
}

interface ConversionResponse {
  data: {
    permohonan_id: number
  }
}

interface DashboardResponse {
  data: {
    request_summary: DamageReportSummary
    recent_requests: DamageReportItem[]
  }
}

interface VerificationCollectionResponse {
  data: VerificationItem[]
  meta: VerificationMeta
}

interface ItemResponse<T> {
  data: T
}

interface ReportFilters {
  q?: string
  status?: string
  unit?: string
  urgensi?: string
  sort?: 'terbaru' | 'terlama'
  page?: number
  limit?: number
}

interface VerificationFilters {
  q?: string
  hasil?: string
  periode?: string
  page?: number
  limit?: number
}

interface VerificationPayload {
  user_id?: number
  hasil: 'rusak' | 'tidak_rusak' | 'perlu_pengecekan_ulang'
  catatan: string
  verifikasi_tgl: string
}

const toQueryString = (filters: Record<string, string | number | undefined>): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? `?${query}` : ''
}

export const useKrtStore = defineStore('krt', () => {
  const reports = ref<DamageReportItem[]>([])
  const history = ref<VerificationItem[]>([])
  const summary = ref<DamageReportSummary | null>(null)
  const reportMeta = ref<ReportMeta | null>(null)
  const historyMeta = ref<VerificationMeta | null>(null)
  const loading = ref(false)
  const detailLoading = ref(false)
  const historyLoading = ref(false)
  const saving = ref(false)
  const converting = ref(false)
  const error = ref<string | null>(null)
  const validationErrors = ref<Record<string, string[]>>({})
  const hasIncomingReports = computed(() => reports.value.length > 0)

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

  const fetchReports = async (filters: ReportFilters = {}): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<ReportCollectionResponse>(
        `/api/v1/laporan-kerusakan${toQueryString({ ...filters })}`,
      )
      reports.value = response.data
      summary.value = response.meta.summary
      reportMeta.value = response.meta
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Laporan kerusakan gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  const fetchIncomingReports = async (filters: ReportFilters = {}): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<ReportCollectionResponse>(
        `/api/v1/krt/laporan-masuk${toQueryString({
          ...filters,
          status: 'aktif',
          limit: filters.limit ?? 10,
        })}`,
      )
      reports.value = response.data
      summary.value = response.meta.summary
      reportMeta.value = response.meta
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Laporan masuk KRT gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  const fetchReportDetails = async (reportId: number): Promise<DamageReportItem | false> => {
    detailLoading.value = true
    error.value = null

    try {
      const response = await getJson<ReportResponse>(
        `/api/v1/krt/laporan-masuk/${reportId}`,
      )
      return response.data
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Detail laporan gagal dimuat.'
      return false
    } finally {
      detailLoading.value = false
    }
  }

  const fetchDashboard = async (): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<DashboardResponse>('/api/v1/dashboard/krt')
      const requestSummary = response.data.request_summary

      reports.value = response.data.recent_requests
      summary.value = {
        ...requestSummary,
        laporan_masuk: requestSummary.total,
        jadi_permohonan: requestSummary.total,
      }
      reportMeta.value = null
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Dashboard KRT gagal dimuat.'
      return false
    } finally {
      loading.value = false
    }
  }

  const fetchHistory = async (filters: VerificationFilters = {}): Promise<boolean> => {
    historyLoading.value = true
    error.value = null

    try {
      const response = await getJson<VerificationCollectionResponse>(
        `/api/v1/verifikasi-kerusakan${toQueryString({ ...filters })}`,
      )
      history.value = response.data
      historyMeta.value = response.meta
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Riwayat verifikasi gagal dimuat.'
      return false
    } finally {
      historyLoading.value = false
    }
  }

  const createReport = async (
    payload: DamageReportPayload,
  ): Promise<DamageReportItem | false> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const formData = new FormData()
      Object.entries(payload).forEach(([key, value]) => {
        formData.append(key, value instanceof File ? value : String(value))
      })
      const response = await postFormData<ItemResponse<DamageReportItem>>(
        '/api/v1/laporan-kerusakan',
        formData,
      )
      await fetchReports()
      return response.data
    } catch (cause) {
      return handleMutationError(cause, 'Laporan kerusakan gagal dibuat.')
    } finally {
      saving.value = false
    }
  }

  const verifyReport = async (
    reportId: number,
    payload: VerificationPayload,
    refreshFilters: ReportFilters = {},
  ): Promise<DamageReportItem | false> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = await postJson<ItemResponse<DamageReportItem>>(
        `/api/v1/laporan-kerusakan/${reportId}/verifikasi`,
        payload,
      )
      await fetchIncomingReports(refreshFilters)
      return response.data
    } catch (cause) {
      return handleMutationError(cause, 'Verifikasi laporan gagal disimpan.')
    } finally {
      saving.value = false
    }
  }

  const forwardToKrt = async (reportId: number): Promise<DamageReportItem | false> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = await postJson<ItemResponse<DamageReportItem>>(
        `/api/v1/laporan-kerusakan/${reportId}/teruskan-krt`,
        {},
      )
      await fetchReports()
      return response.data
    } catch (cause) {
      return handleMutationError(cause, 'Laporan gagal diteruskan ke KRT.')
    } finally {
      saving.value = false
    }
  }

  const convertToProcurementRequest = async (reportId: number): Promise<number | null> => {
    if (converting.value) return null

    converting.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = await postJson<ConversionResponse>(
        `/api/v1/laporan-kerusakan/${reportId}/konversi-permohonan`,
        {},
      )

      return response.data.permohonan_id
    } catch (cause) {
      handleMutationError(cause, 'Laporan kerusakan gagal dikonversi menjadi permohonan.')
      return null
    } finally {
      converting.value = false
    }
  }

  return {
    reports,
    history,
    summary,
    reportMeta,
    historyMeta,
    loading,
    detailLoading,
    historyLoading,
    saving,
    converting,
    error,
    validationErrors,
    hasIncomingReports,
    fetchReports,
    fetchIncomingReports,
    fetchReportDetails,
    fetchDashboard,
    fetchHistory,
    createReport,
    verifyReport,
    forwardToKrt,
    convertToProcurementRequest,
  }
})
