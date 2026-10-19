import { defineStore } from 'pinia'
import { ref } from 'vue'
import {
  ApiError,
  deleteJson,
  getJson,
  postFormData,
  putFormData,
} from '@/services/api'

export interface PaymentMonitoringItem {
  nama_bank: string | null
  no_rekening: string | null
  pembayaran_id: number
  id_pembayaran: string
  invoice_id: number
  no_invoice: string
  supplier_id: number
  supplier_code: string | null
  supplier: string
  barang: string
  jenis_pembayaran: string
  jenisCode: string
  jumlah_pembayaran: string
  jumlah_value: number
  tanggal_pembayaran: string
  tanggal_iso: string | null
  status: string
  statusCode: string
  pembayaran_file: string | null
  pembayaran_file_url: string | null
  pembelian_id: number
  pembelian_code: string | null
  permohonan_id: number
  permohonan_code: string | null
  unit_pemohon: string | null
  invoice_total: string
  invoice_total_value: number | null
}

export interface InvoiceMonitoringItem {
  invoice_id: number
  pembelian_id: number
  permohonan_id: number
  id: string
  invoice_nomor: string
  supplier_id: number
  supplier_code: string | null
  supplier: string
  barang: string
  qty: string
  qty_value: number | null
  total: string
  total_value: number
  tanggal: string
  tanggal_iso: string | null
  jatuh_tempo: string
  jatuh_tempo_iso: string | null
  jenis: string
  jenisCode: string | null
  status: string
  statusCode: string
  paid: string
  paid_value: number
  remaining: string
  remaining_value: number
  payment_count: number
  invoice_file: string | null
  invoice_file_url: string | null
  pembelian_code: string | null
  permohonan_code: string | null
  unit_pemohon: string | null
  pembelian_status: string | null
  pembayaran: PaymentMonitoringItem[]
}

export interface InvoiceSummary {
  total_invoice_bulan_ini: number
  belum_dibayar: number
  pembayaran_dp: number
  pembayaran_lunas: number
  total_nominal: string
  total_nominal_value: number
  period: InvoicePeriod
}

export interface InvoicePeriod {
  year: number
  month: number
  label: string
}

export interface InvoiceFilters {
  periode?: string
  period?: string
  page?: number
  limit?: number
}

export interface InvoicePayload {
  pembelian_id: number
  invoice_nomor: string
  tgl: string
  tgl_jatuh_tempo: string
  total: number
  invoice_file: File | null
}

export interface PaymentPayload {
  invoice_id: number
  nama_bank: string
  no_rekening: string
  pembayaran_jenis: 'dp' | 'pelunasan'
  pembayaran_jumlah: number
  pembayaran_tgl: string
  pembayaran_status: 'menunggu' | 'diproses' | 'berhasil' | 'gagal'
  pembayaran_file: File | null
}

export interface PaymentBankOption {
  value: string
  label: string
  min_digits: number
  max_digits: number
}

export interface InvoicePagination {
  current_page: number
  per_page: number
  total: number
  last_page: number
  from: number | null
  to: number | null
}

export interface InvoiceMonitoringMeta {
  summary: InvoiceSummary
  total: number
  limit: number
  pagination?: InvoicePagination
  statuses: Record<string, string>
  period: InvoicePeriod
  query: Record<string, string | number | null>
  generated_at: string
}

interface InvoiceCollectionResponse {
  data: InvoiceMonitoringItem[]
  meta: InvoiceMonitoringMeta
}

interface ItemResponse<T> {
  data: T
}

interface DeleteResponse {
  message: string
}

const toQueryString = (filters: InvoiceFilters): string => {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      params.set(key, String(value))
    }
  })

  const query = params.toString()
  return query ? `?${query}` : ''
}

const invoiceFormData = (payload: InvoicePayload): FormData => {
  const formData = new FormData()
  formData.append('pembelian_id', String(payload.pembelian_id))
  formData.append('invoice_nomor', payload.invoice_nomor)
  formData.append('tgl', payload.tgl)
  formData.append('tgl_jatuh_tempo', payload.tgl_jatuh_tempo)
  formData.append('total', String(payload.total))

  if (payload.invoice_file instanceof File) {
    formData.append('invoice_file', payload.invoice_file)
  }

  return formData
}

const paymentFormData = (payload: PaymentPayload): FormData => {
  const formData = new FormData()
  formData.append('nama_bank', payload.nama_bank)
  formData.append('no_rekening', payload.no_rekening)
  formData.append('invoice_id', String(payload.invoice_id))
  formData.append('pembayaran_jenis', payload.pembayaran_jenis)
  formData.append('pembayaran_jumlah', String(payload.pembayaran_jumlah))
  formData.append('pembayaran_tgl', payload.pembayaran_tgl)
  formData.append('pembayaran_status', payload.pembayaran_status)

  if (payload.pembayaran_file instanceof File) {
    formData.append('pembayaran_file', payload.pembayaran_file)
  }

  return formData
}

export const useInvoiceStore = defineStore('invoice', () => {
  const banks = ref<PaymentBankOption[]>([])
  const banksLoading = ref(false)
  const banksError = ref<string | null>(null)

  const fetchBanks = async (): Promise<void> => {
    if (banks.value.length || banksLoading.value) return
    banksLoading.value = true
    banksError.value = null
    try {
      const response = await getJson<{ data: PaymentBankOption[] }>('/api/v1/pembayaran/banks')
      banks.value = response.data
    } catch (cause) {
      banksError.value = cause instanceof Error ? cause.message : 'Daftar bank gagal dimuat.'
    } finally {
      banksLoading.value = false
    }
  }
  const items = ref<InvoiceMonitoringItem[]>([])
  const meta = ref<InvoiceMonitoringMeta | null>(null)
  const summary = ref<InvoiceSummary | null>(null)
  const period = ref<InvoicePeriod | null>(null)
  const loading = ref(false)
  const saving = ref(false)
  const deleting = ref(false)
  const error = ref<string | null>(null)
  const validationErrors = ref<Record<string, string[]>>({})
  const activeFilters = ref<InvoiceFilters>({})

  const fetchAll = async (nextFilters?: InvoiceFilters): Promise<boolean> => {
    loading.value = true
    error.value = null
    const requestFilters = nextFilters ? { ...nextFilters } : { ...activeFilters.value }
    activeFilters.value = requestFilters

    try {
      const response = await getJson<InvoiceCollectionResponse>(
        `/api/v1/invoice${toQueryString(requestFilters)}`,
      )
      items.value = response.data
      meta.value = response.meta
      summary.value = response.meta.summary
      period.value = response.meta.period
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Data invoice gagal dimuat.'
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

  const saveInvoice = async (
    payload: InvoicePayload,
    invoiceId?: number,
  ): Promise<InvoiceMonitoringItem | false> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = invoiceId
        ? await putFormData<ItemResponse<InvoiceMonitoringItem>>(
            `/api/v1/invoice/${invoiceId}`,
            invoiceFormData(payload),
          )
        : await postFormData<ItemResponse<InvoiceMonitoringItem>>(
            '/api/v1/invoice',
            invoiceFormData(payload),
          )

      await fetchAll()
      return response.data
    } catch (cause) {
      return handleMutationError(cause, 'Data invoice gagal disimpan.')
    } finally {
      saving.value = false
    }
  }

  const removeInvoice = async (invoiceId: number): Promise<boolean> => {
    deleting.value = true
    error.value = null
    validationErrors.value = {}

    try {
      await deleteJson<DeleteResponse>(`/api/v1/invoice/${invoiceId}`)
      await fetchAll()
      return true
    } catch (cause) {
      return handleMutationError(cause, 'Invoice gagal dihapus.')
    } finally {
      deleting.value = false
    }
  }

  const savePayment = async (
    payload: PaymentPayload,
    paymentId?: number,
  ): Promise<PaymentMonitoringItem | false> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}

    try {
      const response = paymentId
        ? await putFormData<ItemResponse<PaymentMonitoringItem>>(
            `/api/v1/pembayaran/${paymentId}`,
            paymentFormData(payload),
          )
        : await postFormData<ItemResponse<PaymentMonitoringItem>>(
            '/api/v1/pembayaran',
            paymentFormData(payload),
          )

      await fetchAll()
      return response.data
    } catch (cause) {
      return handleMutationError(cause, 'Data pembayaran gagal disimpan.')
    } finally {
      saving.value = false
    }
  }

  const removePayment = async (paymentId: number): Promise<boolean> => {
    deleting.value = true
    error.value = null
    validationErrors.value = {}

    try {
      await deleteJson<DeleteResponse>(`/api/v1/pembayaran/${paymentId}`)
      await fetchAll()
      return true
    } catch (cause) {
      return handleMutationError(cause, 'Pembayaran gagal dihapus.')
    } finally {
      deleting.value = false
    }
  }

  return {
    banks,
    banksLoading,
    banksError,
    fetchBanks,
    items,
    meta,
    summary,
    period,
    loading,
    saving,
    deleting,
    error,
    validationErrors,
    fetchAll,
    saveInvoice,
    removeInvoice,
    savePayment,
    removePayment,
  }
})
