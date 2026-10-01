import { defineStore } from 'pinia'
import { ref } from 'vue'
import { ApiError, deleteJson, getJson, postJson, putJson } from '@/services/api'

export interface Supplier {
  supplier_id: number
  supplier_code: string
  supplier_name: string
  no_telp: string
  jenis_barang: string
  alamat: string
  jumlah_pembelian: number
}

export interface SupplierPayload {
  supplier_name: string
  no_telp: string
  jenis_barang: string
  alamat: string
}

export interface SupplierOption {
  supplier_id: number
  supplier_name: string
  jenis_barang: string | null
}

interface CollectionResponse {
  data: Supplier[]
}
interface ItemResponse {
  data: Supplier
}
interface DeleteResponse {
  message: string
}
interface SupplierOptionsResponse {
  data: SupplierOption[]
}

export const useSupplierStore = defineStore('supplier', () => {
  const items = ref<Supplier[]>([])
  const loading = ref(false)
  const saving = ref(false)
  const deleting = ref(false)
  const error = ref<string | null>(null)
  const validationErrors = ref<Record<string, string[]>>({})
  const options = ref<SupplierOption[]>([])
  const optionsLoading = ref(false)
  const optionsError = ref<string | null>(null)

  const fetchAll = async (): Promise<void> => {
    loading.value = true
    error.value = null
    try {
      items.value = (await getJson<CollectionResponse>('/api/v1/supplier')).data
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Data supplier gagal dimuat.'
    } finally {
      loading.value = false
    }
  }

  const fetchOptions = async (): Promise<void> => {
    optionsLoading.value = true
    optionsError.value = null

    try {
      options.value = (await getJson<SupplierOptionsResponse>('/api/v1/supplier/options')).data
    } catch (cause) {
      optionsError.value = cause instanceof Error
        ? cause.message
        : 'Daftar supplier rekomendasi gagal dimuat.'
    } finally {
      optionsLoading.value = false
    }
  }

  const save = async (payload: SupplierPayload, id?: number): Promise<Supplier | null> => {
    saving.value = true
    error.value = null
    validationErrors.value = {}
    try {
      const response = id
        ? await putJson<ItemResponse>(`/api/v1/supplier/${id}`, payload)
        : await postJson<ItemResponse>('/api/v1/supplier', payload)
      const index = items.value.findIndex((item) => item.supplier_id === response.data.supplier_id)
      if (index >= 0) items.value[index] = response.data
      else items.value.push(response.data)
      items.value.sort((left, right) => left.supplier_name.localeCompare(right.supplier_name, 'id'))
      return response.data
    } catch (cause) {
      if (cause instanceof ApiError) {
        error.value = cause.message
        validationErrors.value = cause.errors
      } else {
        error.value = cause instanceof Error ? cause.message : 'Supplier gagal disimpan.'
      }
      return null
    } finally {
      saving.value = false
    }
  }

  const remove = async (id: number): Promise<boolean> => {
    deleting.value = true
    error.value = null
    try {
      await deleteJson<DeleteResponse>(`/api/v1/supplier/${id}`)
      items.value = items.value.filter((item) => item.supplier_id !== id)
      return true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Supplier gagal dihapus.'
      return false
    } finally {
      deleting.value = false
    }
  }

  return {
    items,
    loading,
    saving,
    deleting,
    error,
    validationErrors,
    options,
    optionsLoading,
    optionsError,
    fetchAll,
    fetchOptions,
    save,
    remove,
  }
})
