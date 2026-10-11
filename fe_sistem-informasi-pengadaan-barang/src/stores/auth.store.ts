import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { ApiError, getJson, postJson, putJson } from '@/services/api'

export type RoleCode =
  | 'super_admin'
  | 'kepala_biro_2'
  | 'unit_logistik_inventaris'
  | 'unit_kasir'
  | 'wakil_rektor_2'
  | 'unit_krt'
  | 'unit_pemohon'
  | 'admin'

export interface AuthenticatedUser {
  user_id: number
  name: string
  email: string | null
  unit: string | null
  role: string | null
  role_code: RoleCode | string | null
  permissions: string[]
  home_path: string
  password_reset_required?: boolean
  has_signature?: boolean
  signature_url?: string | null
  signature_updated_at?: string | null
}

interface AuthResponse {
  data: AuthenticatedUser
  message?: string
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthenticatedUser | null>(null)
  const initialized = ref(false)
  const loading = ref(false)
  const error = ref<string | null>(null)

  const isAuthenticated = computed(() => user.value !== null)
  const roleCode = computed(() => user.value?.role_code ?? null)
  const homePath = computed(() =>
    user.value?.password_reset_required
      ? '/auth/ganti-kata-sandi'
      : roleCode.value === 'super_admin'
        ? '/super-admin/kontrol-akun'
        : (user.value?.home_path ?? '/login'),
  )

  const fetchMe = async (): Promise<boolean> => {
    if (initialized.value) {
      return isAuthenticated.value
    }

    try {
      const response = await getJson<AuthResponse>('/api/v1/auth/me')
      user.value = response.data
      return true
    } catch (cause) {
      user.value = null

      if (!(cause instanceof ApiError && cause.status === 401)) {
        error.value = cause instanceof Error ? cause.message : 'Sesi login gagal diperiksa.'
      }

      return false
    } finally {
      initialized.value = true
    }
  }

  const login = async (email: string, password: string): Promise<AuthenticatedUser> => {
    loading.value = true
    error.value = null

    try {
      const response = await postJson<AuthResponse>('/api/v1/auth/login', {
        email,
        password,
      })
      user.value = response.data
      initialized.value = true
      return response.data
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Login gagal.'
      throw cause
    } finally {
      loading.value = false
    }
  }

  const register = async (payload: {
    email: string
    unit: string
    password: string
  }): Promise<AuthenticatedUser> => {
    loading.value = true
    error.value = null

    try {
      const response = await postJson<AuthResponse>('/api/v1/auth/register', payload)
      return response.data
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Registrasi gagal.'
      throw cause
    } finally {
      loading.value = false
    }
  }

  const logout = async (): Promise<void> => {
    loading.value = true
    error.value = null

    try {
      await postJson('/api/v1/auth/logout', {})
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Logout gagal.'
      throw cause
    } finally {
      user.value = null
      initialized.value = true
      loading.value = false
    }
  }

  const changePassword = async (password: string, confirmation: string): Promise<void> => {
    loading.value = true
    error.value = null
    try {
      const response = await putJson<AuthResponse>('/api/v1/auth/password', {
        password,
        password_confirmation: confirmation,
      })
      user.value = response.data
      initialized.value = true
    } catch (cause) {
      error.value = cause instanceof Error ? cause.message : 'Kata sandi gagal diperbarui.'
      throw cause
    } finally {
      loading.value = false
    }
  }

  const canAccess = (allowedRoles: string[]): boolean => {
    if (!roleCode.value) {
      return false
    }

    // Super Admin is a separate account/unit management role, not a procurement administrator.
    if (allowedRoles.includes('super_admin')) {
      return allowedRoles.includes(roleCode.value)
    }

    return roleCode.value === 'admin' || allowedRoles.includes(roleCode.value)
  }

  return {
    user,
    initialized,
    loading,
    error,
    isAuthenticated,
    roleCode,
    homePath,
    fetchMe,
    login,
    register,
    logout,
    changePassword,
    canAccess,
  }
})
