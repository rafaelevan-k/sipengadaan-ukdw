import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { ApiError } from '@/services/api'
import { superAdminApi } from '@/services/superAdmin.api'
import type {
  ManagedAccount,
  ManagedUnit,
  SuperAdminDirectory,
  SuperAdminService,
} from '@/types/superAdmin'

export const superAdminError = (cause: unknown): string => {
  if (cause instanceof ApiError) {
    const validation = Object.values(cause.errors).flat().join(' ')
    if (validation) return validation
    if (cause.status === 404 || cause.status === 405)
      return 'Layanan pengelolaan akun dan unit belum tersedia. Silakan coba lagi setelah layanan diaktifkan.'
  }
  return cause instanceof Error
    ? cause.message
    : 'Perubahan belum dapat disimpan. Silakan coba lagi.'
}

export const useSuperAdminStore = defineStore('super-admin', () => {
  const accounts = ref<ManagedAccount[]>([])
  const units = ref<ManagedUnit[]>([])
  const loading = ref(false)
  const saving = ref(false)
  const error = ref('')
  const isDemo = ref(false)
  const loaded = ref(false)
  let service: SuperAdminService = superAdminApi
  let generation = 0
  const activeUnits = computed(() => units.value.filter((unit) => unit.status === 'active'))

  function accountMetadata(account: ManagedAccount): ManagedAccount {
    return {
      user_id: account.user_id,
      name: account.name,
      email: account.email,
      role_code: account.role_code,
      role_name: account.role_name,
      unit_id: account.unit_id,
      password_reset_required: account.password_reset_required,
      password_reset_at: account.password_reset_at,
    }
  }

  function applyDirectory(directory: SuperAdminDirectory) {
    accounts.value = directory.accounts.map(accountMetadata)
    units.value = directory.units.map((unit) => ({
      unit_id: unit.unit_id,
      code: unit.code,
      name: unit.name,
      status: unit.status,
      merged_into_id: unit.merged_into_id,
    }))
    loaded.value = true
  }

  async function initialize(demo: boolean) {
    const version = ++generation
    loaded.value = false
    loading.value = true
    accounts.value = []
    units.value = []
    error.value = ''
    isDemo.value = demo && import.meta.env.DEV
    try {
      const nextService =
        import.meta.env.DEV && demo
          ? (await import('@/services/superAdmin.demo')).superAdminDemo
          : superAdminApi
      const directory = await nextService.getDirectory()
      if (version !== generation) return
      service = nextService
      applyDirectory(directory)
    } catch (cause) {
      if (version === generation) error.value = superAdminError(cause)
    } finally {
      if (version === generation) loading.value = false
    }
  }

  async function mutate<T>(operation: () => Promise<T>): Promise<T> {
    if (saving.value || loading.value || !loaded.value)
      throw new Error('Tunggu sampai data selesai dimuat.')
    saving.value = true
    try {
      return await operation()
    } finally {
      saving.value = false
    }
  }

  async function resetPassword(userId: number, delivery: 'manual' | 'email') {
    const version = generation
    const targetService = service
    return mutate(async () => {
      const result = await targetService.resetPassword(userId, delivery)
      // Whitelist metadata; no credential can enter the shared account state.
      const account = accountMetadata(result.account)
      if (version === generation)
        accounts.value = accounts.value.map((item) => (item.user_id === userId ? account : item))
      return result
    })
  }

  async function createUnit(input: { code: string; name: string }) {
    const version = generation
    const targetService = service
    return mutate(async () => {
      const directory = await targetService.createUnit(input)
      if (version === generation) applyDirectory(directory)
    })
  }

  async function renameUnit(unitId: number, name: string) {
    const version = generation
    const targetService = service
    return mutate(async () => {
      const directory = await targetService.renameUnit(unitId, name)
      if (version === generation) applyDirectory(directory)
    })
  }

  async function mergeUnits(input: { source_unit_ids: number[]; target_unit_id: number }) {
    const version = generation
    const targetService = service
    return mutate(async () => {
      const directory = await targetService.mergeUnits(input)
      if (version === generation) applyDirectory(directory)
    })
  }

  async function restoreDemo() {
    if (!import.meta.env.DEV || !isDemo.value) return
    return mutate(async () => {
      const { restoreSuperAdminDemo } = await import('@/services/superAdmin.demo')
      applyDirectory(restoreSuperAdminDemo())
    })
  }

  const unitName = (id: number | null) =>
    units.value.find((unit) => unit.unit_id === id)?.name ?? 'Tanpa unit'
  const accountCount = (id: number) =>
    accounts.value.filter((account) => account.unit_id === id).length

  return {
    accounts,
    units,
    activeUnits,
    loading,
    saving,
    error,
    isDemo,
    loaded,
    initialize,
    resetPassword,
    createUnit,
    renameUnit,
    mergeUnits,
    restoreDemo,
    unitName,
    accountCount,
  }
})
