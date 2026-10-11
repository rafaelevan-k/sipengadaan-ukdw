import { getJson, patchJson, postJson } from '@/services/api'
import type {
  PasswordResetResult,
  SuperAdminDirectory,
  SuperAdminService,
} from '@/types/superAdmin'

interface Response<T> {
  data: T
}

const base = '/api/v1/super-admin'

// Password generation, one-time login, delivery and merge transactions belong to the backend.
// Do not silently substitute demo data when a real API request fails.
export const superAdminApi: SuperAdminService = {
  async getDirectory() {
    return (await getJson<Response<SuperAdminDirectory>>(`${base}/directory`)).data
  },
  async resetPassword(userId, delivery) {
    const result = (
      await postJson<Response<PasswordResetResult>>(`${base}/accounts/${userId}/reset-password`, {
        delivery,
      })
    ).data
    // Email delivery must never expose a credential to the administrator.
    if (delivery === 'email') delete result.temporary_password
    return result
  },
  async createUnit(input) {
    return (await postJson<Response<SuperAdminDirectory>>(`${base}/units`, input)).data
  },
  async renameUnit(unitId, name) {
    return (await patchJson<Response<SuperAdminDirectory>>(`${base}/units/${unitId}`, { name }))
      .data
  },
  async mergeUnits(input) {
    return (await postJson<Response<SuperAdminDirectory>>(`${base}/units/merge`, input)).data
  },
}
