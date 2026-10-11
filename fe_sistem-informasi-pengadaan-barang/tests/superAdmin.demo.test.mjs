import assert from 'node:assert/strict'
import { beforeEach, test } from 'node:test'
import { restoreSuperAdminDemo, superAdminDemo } from '../src/services/superAdmin.demo.ts'

const storage = new Map()
Object.defineProperty(globalThis, 'sessionStorage', {
  value: {
    getItem: (key) => storage.get(key) ?? null,
    setItem: (key, value) => storage.set(key, value),
  },
  configurable: true,
})

beforeEach(() => {
  storage.clear()
  restoreSuperAdminDemo()
})

test('manual reset returns eight random characters and persists only reset metadata', async () => {
  for (let i = 0; i < 100; i++) {
    const result = await superAdminDemo.resetPassword(7, 'manual')
    assert.match(result.temporary_password, /^[A-Za-z0-9]{8}$/)
    assert.match(result.temporary_password, /[A-Z]/)
    assert.match(result.temporary_password, /[a-z]/)
    assert.match(result.temporary_password, /[0-9]/)
    assert.equal(result.account.password_reset_required, true)
    assert.equal(result.delivery_status, 'ready')
    const saved = [...storage.values()].join('')
    assert.equal(saved.includes(result.temporary_password), false)
    assert.equal(saved.includes('temporary_password'), false)
  }
  const account = (await superAdminDemo.getDirectory()).accounts.find((item) => item.user_id === 7)
  assert.equal(account.password_reset_required, true)
  assert.ok(account.password_reset_at)
  assert.equal('temporary_password' in account, false)
})

test('email reset never exposes a credential', async () => {
  const result = await superAdminDemo.resetPassword(7, 'email')
  assert.equal('temporary_password' in result, false)
  assert.equal(result.delivery_status, 'queued')
  assert.equal(result.account.password_reset_required, true)
})

test('reset rejects the current administrator and accounts without email when using email delivery', async () => {
  const before = await superAdminDemo.getDirectory()
  await assert.rejects(superAdminDemo.resetPassword(1, 'manual'))
  await assert.rejects(superAdminDemo.resetPassword(12, 'email'))
  await assert.rejects(superAdminDemo.resetPassword(999, 'manual'))
  assert.deepEqual(await superAdminDemo.getDirectory(), before)
  assert.equal((await superAdminDemo.resetPassword(12, 'manual')).temporary_password.length, 8)
})

test('rename preserves stable unit identity and every account relation', async () => {
  const before = await superAdminDemo.getDirectory()
  const after = await superAdminDemo.renameUnit(1, 'Fakultas Informatika')
  assert.equal(after.units.find((unit) => unit.unit_id === 1).name, 'Fakultas Informatika')
  assert.equal(after.units.find((unit) => unit.unit_id === 1).code, 'FTI')
  assert.deepEqual(after.accounts, before.accounts)
})

test('unit creation rejects duplicate codes and names regardless of case', async () => {
  await assert.rejects(superAdminDemo.createUnit({ code: 'fti', name: 'Nama lain' }))
  await assert.rejects(superAdminDemo.createUnit({ code: 'BARU', name: 'fakultas bisnis' }))
  await assert.rejects(superAdminDemo.renameUnit(1, 'Fakultas Bisnis'))
  const after = await superAdminDemo.createUnit({ code: 'BARU', name: 'Unit Baru' })
  const created = after.units.find((unit) => unit.code === 'BARU')
  assert.equal(created.status, 'active')
  assert.equal(created.merged_into_id, null)
})

test('multiple sources merge into one target and preserve account roles', async () => {
  const before = await superAdminDemo.getDirectory()
  const after = await superAdminDemo.mergeUnits({ source_unit_ids: [1, 2], target_unit_id: 3 })
  assert.equal(after.units.filter((unit) => unit.status === 'active').length, 6)
  for (const id of [1, 2]) {
    const source = after.units.find((unit) => unit.unit_id === id)
    assert.equal(source.status, 'merged')
    assert.equal(source.merged_into_id, 3)
    assert.equal(
      after.accounts.some((account) => account.unit_id === id),
      false,
    )
  }
  for (const account of after.accounts) {
    const original = before.accounts.find((item) => item.user_id === account.user_id)
    assert.equal(account.role_code, original.role_code)
    assert.equal(account.role_name, original.role_name)
    assert.equal(account.unit_id, [1, 2].includes(original.unit_id) ? 3 : original.unit_id)
  }
})

test('chained mergers point all archived units to the current active destination', async () => {
  await superAdminDemo.mergeUnits({ source_unit_ids: [1], target_unit_id: 2 })
  const after = await superAdminDemo.mergeUnits({ source_unit_ids: [2], target_unit_id: 3 })
  assert.equal(after.units.find((unit) => unit.unit_id === 1).merged_into_id, 3)
  assert.equal(after.units.find((unit) => unit.unit_id === 2).merged_into_id, 3)
  assert.equal(after.accounts.find((account) => account.user_id === 7).unit_id, 3)
})

test('invalid mergers leave the directory unchanged', async () => {
  for (const input of [
    { source_unit_ids: [], target_unit_id: 2 },
    { source_unit_ids: [1], target_unit_id: 1 },
    { source_unit_ids: [999], target_unit_id: 2 },
    { source_unit_ids: [1], target_unit_id: 999 },
  ]) {
    const before = await superAdminDemo.getDirectory()
    await assert.rejects(superAdminDemo.mergeUnits(input))
    assert.deepEqual(await superAdminDemo.getDirectory(), before)
  }
})

test('merged units cannot be renamed, reused as active sources/targets or recreated', async () => {
  await superAdminDemo.mergeUnits({ source_unit_ids: [1], target_unit_id: 2 })
  const before = await superAdminDemo.getDirectory()
  await assert.rejects(superAdminDemo.renameUnit(1, 'Autre'))
  await assert.rejects(superAdminDemo.mergeUnits({ source_unit_ids: [1], target_unit_id: 3 }))
  await assert.rejects(superAdminDemo.mergeUnits({ source_unit_ids: [3], target_unit_id: 1 }))
  await assert.rejects(superAdminDemo.createUnit({ code: 'FTI', name: 'Unit Baru' }))
  assert.deepEqual(await superAdminDemo.getDirectory(), before)
})

test('directory reads are isolated and restoring demo removes mutations', async () => {
  const original = await superAdminDemo.getDirectory()
  const altered = await superAdminDemo.getDirectory()
  altered.accounts[0].name = 'Changed outside service'
  assert.deepEqual(await superAdminDemo.getDirectory(), original)
  await superAdminDemo.renameUnit(1, 'Fakultas Informatika')
  await superAdminDemo.resetPassword(7, 'manual')
  restoreSuperAdminDemo()
  assert.deepEqual(await superAdminDemo.getDirectory(), original)
})
