import { defineStore } from 'pinia'
import { ref } from 'vue'
import {
  ApiError,
  deleteJson,
  getJson,
  postFormData,
  postJson,
  putFormData,
  putJson,
} from '@/services/api'

export interface PaymentMonitoringItem {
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

export interface InvoicePayload {
  pembelian_id: number
  invoice_nomor: string
  tgl: string
  total: number
  invoice_file: File | null
}

export interface PaymentPayload {
  invoice_id: number
  pembayaran_jenis: 'dp' | 'termin' | 'pelunasan'
  pembayaran_jumlah: number
  pembayaran_tgl: string
  pembayaran_status: 'menunggu' | 'diproses' | 'berhasil' | 'gagal'
}

interface InvoiceMonitoringMeta {
  summary: InvoiceSummary
  total: number
  limit: number
  statuses: Record<string, string>
  period: InvoicePeriod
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

const invoiceFormData = (payload: InvoicePayload): FormData => {
  const formData = new FormData()
  formData.append('pembelian_id', String(payload.pembelian_id))
  formData.append('invoice_nomor', payload.invoice_nomor)
  formData.append('tgl', payload.tgl)
  formData.append('total', String(payload.total))

  if (payload.invoice_file instanceof File) {
    formData.append('invoice_file', payload.invoice_file)
  }

  return formData
}

export const useInvoiceStore = defineStore('invoice', () => {
  const items = ref<InvoiceMonitoringItem[]>([])
  const summary = ref<InvoiceSummary | null>(null)
  const period = ref<InvoicePeriod | null>(null)
  const loading = ref(false)
  const saving = ref(false)
  const deleting = ref(false)
  const error = ref<string | null>(null)
  const validationErrors = ref<Record<string, string[]>>({})

  const fetchAll = async (): Promise<boolean> => {
    loading.value = true
    error.value = null

    try {
      const response = await getJson<InvoiceCollectionResponse>('/api/v1/invoice')
      items.value = response.data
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
        ? await putJson<ItemResponse<PaymentMonitoringItem>>(
            `/api/v1/pembayaran/${paymentId}`,
            payload,
          )
        : await postJson<ItemResponse<PaymentMonitoringItem>>('/api/v1/pembayaran', payload)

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
    items,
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
