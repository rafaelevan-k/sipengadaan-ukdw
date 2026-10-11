export interface ManagedAccount {
  user_id: number
  name: string
  email: string | null
  role_code: string
  role_name: string
  unit_id: number | null
  password_reset_required: boolean
  password_reset_at: string | null
}

export interface ManagedUnit {
  unit_id: number
  code: string
  name: string
  status: 'active' | 'merged'
  merged_into_id: number | null
}

export interface SuperAdminDirectory {
  accounts: ManagedAccount[]
  units: ManagedUnit[]
}

export type ResetDelivery = 'manual' | 'email'

export interface PasswordResetResult {
  account: ManagedAccount
  delivery: ResetDelivery
  delivery_status: 'ready' | 'queued'
  // Only returned for manual delivery; never part of account records or persisted state.
  temporary_password?: string
}

export interface CreateUnitInput {
  code: string
  name: string
}

export interface MergeUnitsInput {
  source_unit_ids: number[]
  target_unit_id: number
}

export interface SuperAdminService {
  getDirectory(): Promise<SuperAdminDirectory>
  resetPassword(userId: number, delivery: ResetDelivery): Promise<PasswordResetResult>
  createUnit(input: CreateUnitInput): Promise<SuperAdminDirectory>
  renameUnit(unitId: number, name: string): Promise<SuperAdminDirectory>
  mergeUnits(input: MergeUnitsInput): Promise<SuperAdminDirectory>
}
