import type { ManagedAccount, SuperAdminDirectory, SuperAdminService } from '@/types/superAdmin'

const storageKey = 'sip-super-admin-demo-v1'
export const demoAdminId = 1

const seed = (): SuperAdminDirectory => ({
  units: [
    {
      unit_id: 1,
      code: 'FTI',
      name: 'Fakultas Teknologi Informasi',
      status: 'active',
      merged_into_id: null,
    },
    { unit_id: 2, code: 'FB', name: 'Fakultas Bisnis', status: 'active', merged_into_id: null },
    { unit_id: 3, code: 'FT', name: 'Fakultas Teologi', status: 'active', merged_into_id: null },
    {
      unit_id: 4,
      code: 'Biro2',
      name: 'Biro 2 (Keuangan)',
      status: 'active',
      merged_into_id: null,
    },
    { unit_id: 5, code: 'IT_CENTER', name: 'IT Center', status: 'active', merged_into_id: null },
    {
      unit_id: 6,
      code: 'Perpustakaan',
      name: 'Unit Perpustakaan',
      status: 'active',
      merged_into_id: null,
    },
    {
      unit_id: 7,
      code: 'BAA',
      name: 'Biro Administrasi Akademik (Biro I)',
      status: 'active',
      merged_into_id: null,
    },
    {
      unit_id: 8,
      code: 'LPPM',
      name: 'Lembaga Penelitian dan Pengabdian pada Masyarakat',
      status: 'active',
      merged_into_id: null,
    },
  ],
  accounts: [
    [1, 'Super Admin', 'superadmin@example.test', 'super_admin', 'Super Admin', null],
    [2, 'Kepala Biro 2', 'kepala.biro2@example.test', 'kepala_biro_2', 'Kepala Biro 2', 4],
    [
      3,
      'Unit Logistik',
      'logistik@example.test',
      'unit_logistik_inventaris',
      'Unit Logistik & Inventaris',
      4,
    ],
    [4, 'Unit Kasir', 'kasir@example.test', 'unit_kasir', 'Unit Kasir', 4],
    [5, 'Wakil Rektor 2', 'wr2@example.test', 'wakil_rektor_2', 'Wakil Rektor 2', null],
    [6, 'Unit KRT', 'krt@example.test', 'unit_krt', 'Unit KRT', null],
    [7, 'Admin FTI', 'fti@example.test', 'unit_pemohon', 'Unit Pemohon', 1],
    [8, 'Staf FTI', 'staf.fti@example.test', 'unit_pemohon', 'Unit Pemohon', 1],
    [9, 'Admin Fakultas Bisnis', 'fb@example.test', 'unit_pemohon', 'Unit Pemohon', 2],
    [10, 'Admin Fakultas Teologi', 'ft@example.test', 'unit_pemohon', 'Unit Pemohon', 3],
    [11, 'Admin IT Center', 'it@example.test', 'unit_pemohon', 'Unit Pemohon', 5],
    [12, 'Admin Perpustakaan', null, 'unit_pemohon', 'Unit Pemohon', 6],
    [13, 'Admin Biro Akademik', 'baa@example.test', 'unit_pemohon', 'Unit Pemohon', 7],
    [14, 'Admin LPPM', 'lppm@example.test', 'unit_pemohon', 'Unit Pemohon', 8],
  ].map(([user_id, name, email, role_code, role_name, unit_id]) => ({
    user_id,
    name,
    email,
    role_code,
    role_name,
    unit_id,
    password_reset_required: false,
    password_reset_at: null,
  })) as ManagedAccount[],
})

let directory: SuperAdminDirectory | null = null

const clone = <T>(value: T): T => structuredClone(value)

function readDirectory(): SuperAdminDirectory {
  if (directory) return directory
  try {
    const raw = sessionStorage.getItem(storageKey)
    if (raw) {
      const parsed = JSON.parse(raw) as SuperAdminDirectory
      if (Array.isArray(parsed.accounts) && Array.isArray(parsed.units)) directory = parsed
    }
  } catch {
    // Preview also works when browser storage is unavailable.
  }
  directory ??= seed()
  return directory
}

function save(next: SuperAdminDirectory): SuperAdminDirectory {
  directory = next
  try {
    // Only synthetic directory metadata is stored; never a password.
    sessionStorage.setItem(storageKey, JSON.stringify(next))
  } catch {
    // Keep the demo functional in memory.
  }
  return clone(next)
}

function temporaryPassword(): string {
  const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'
  const upper = /[A-Z]/
  const lower = /[a-z]/
  const digit = /[0-9]/
  const limit = 256 - (256 % alphabet.length)
  let password = ''
  do {
    password = ''
    while (password.length < 8) {
      const bytes = crypto.getRandomValues(new Uint8Array(16))
      for (const byte of bytes) {
        if (byte < limit && password.length < 8) password += alphabet[byte % alphabet.length]
      }
    }
  } while (!upper.test(password) || !lower.test(password) || !digit.test(password))
  return password
}

function validateUnit(next: SuperAdminDirectory, code: string, name: string, exceptId?: number) {
  if (!code.trim() || !name.trim()) throw new Error('Kode dan nama unit wajib diisi.')
  const duplicate = next.units.some(
    (unit) =>
      unit.unit_id !== exceptId &&
      (unit.code.toLocaleLowerCase() === code.trim().toLocaleLowerCase() ||
        unit.name.toLocaleLowerCase() === name.trim().toLocaleLowerCase()),
  )
  if (duplicate)
    throw new Error('Kode atau nama unit sudah digunakan, termasuk oleh unit yang digabung.')
}

export function restoreSuperAdminDemo(): SuperAdminDirectory {
  return save(seed())
}

export const superAdminDemo: SuperAdminService = {
  async getDirectory() {
    return clone(readDirectory())
  },
  async resetPassword(userId, delivery) {
    const next = clone(readDirectory())
    const account = next.accounts.find((item) => item.user_id === userId)
    if (!account || userId === demoAdminId)
      throw new Error('Akun ini tidak dapat direset dari halaman kontrol akun.')
    if (delivery === 'email' && !account.email)
      throw new Error('Akun ini belum memiliki alamat email.')
    account.password_reset_required = true
    account.password_reset_at = new Date().toISOString()
    save(next)
    return {
      account: clone(account),
      delivery,
      delivery_status: delivery === 'manual' ? 'ready' : 'queued',
      ...(delivery === 'manual' ? { temporary_password: temporaryPassword() } : {}),
    }
  },
  async createUnit(input) {
    const next = clone(readDirectory())
    validateUnit(next, input.code, input.name)
    next.units.push({
      unit_id: Math.max(0, ...next.units.map((unit) => unit.unit_id)) + 1,
      code: input.code.trim(),
      name: input.name.trim(),
      status: 'active',
      merged_into_id: null,
    })
    return save(next)
  },
  async renameUnit(unitId, name) {
    const next = clone(readDirectory())
    const unit = next.units.find((item) => item.unit_id === unitId && item.status === 'active')
    if (!unit) throw new Error('Hanya unit aktif yang dapat diubah.')
    validateUnit(next, unit.code, name, unitId)
    unit.name = name.trim()
    return save(next)
  },
  async mergeUnits(input) {
    const next = clone(readDirectory())
    const sourceIds = [...new Set(input.source_unit_ids)]
    const target = next.units.find(
      (unit) => unit.unit_id === input.target_unit_id && unit.status === 'active',
    )
    if (!target || !sourceIds.length || sourceIds.includes(target.unit_id)) {
      throw new Error('Pilih unit tujuan dan sedikitnya satu unit sumber yang berbeda.')
    }
    if (
      sourceIds.some(
        (id) => !next.units.some((unit) => unit.unit_id === id && unit.status === 'active'),
      )
    ) {
      throw new Error('Unit sumber harus masih aktif. Muat ulang data dan coba lagi.')
    }
    for (const account of next.accounts) {
      if (account.unit_id !== null && sourceIds.includes(account.unit_id))
        account.unit_id = target.unit_id
    }
    for (const unit of next.units) {
      // Flatten previous mergers so archived units always point to the current destination.
      if (
        sourceIds.includes(unit.unit_id) ||
        (unit.merged_into_id !== null && sourceIds.includes(unit.merged_into_id))
      ) {
        unit.status = 'merged'
        unit.merged_into_id = target.unit_id
      }
    }
    return save(next)
  },
}
