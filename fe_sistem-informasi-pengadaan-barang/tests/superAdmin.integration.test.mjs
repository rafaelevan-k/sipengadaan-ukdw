import assert from 'node:assert/strict'
import { after, before, test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { createServer } from 'vite'
import vue from '@vitejs/plugin-vue'
import { createPinia, setActivePinia } from 'pinia'
import { createSSRApp } from 'vue'
import { renderToString } from '@vue/server-renderer'

const storage = new Map()
Object.defineProperty(globalThis, 'sessionStorage', {
  value: {
    getItem: (key) => storage.get(key) ?? null,
    setItem: (key, value) => storage.set(key, value),
  },
  configurable: true,
})

let server
let useAuthStore
let useSuperAdminStore

before(async () => {
  server = await createServer({
    configFile: false,
    root: fileURLToPath(new URL('..', import.meta.url)),
    plugins: [vue()],
    resolve: { alias: { '@': fileURLToPath(new URL('../src', import.meta.url)) } },
    server: { middlewareMode: true, hmr: false, ws: false },
    appType: 'custom',
    logLevel: 'error',
  })
  ;({ useAuthStore } = await server.ssrLoadModule('/src/stores/auth.store.ts'))
  ;({ useSuperAdminStore } = await server.ssrLoadModule('/src/stores/superAdmin.store.ts'))
})

after(async () => {
  await server?.close()
})

test('Super Admin home routing and permissions remain separate from the legacy admin', () => {
  setActivePinia(createPinia())
  const auth = useAuthStore()
  auth.user = {
    user_id: 1,
    name: 'Administrator',
    email: 'admin@example.test',
    unit: null,
    role: 'Super Admin',
    role_code: 'super_admin',
    permissions: [],
    home_path: '/biro2/kepala/dashboard',
  }
  assert.equal(auth.homePath, '/super-admin/kontrol-akun')
  assert.equal(auth.canAccess(['super_admin']), true)
  assert.equal(auth.canAccess(['kepala_biro_2']), false)
  assert.equal(auth.canAccess(['unit_kasir']), false)
  auth.user.password_reset_required = true
  assert.equal(auth.homePath, '/auth/ganti-kata-sandi')
  auth.user.password_reset_required = false
  assert.equal(auth.homePath, '/super-admin/kontrol-akun')
  auth.user.role_code = 'admin'
  assert.equal(auth.canAccess(['super_admin']), false)
  assert.equal(auth.canAccess(['kepala_biro_2']), true)
  auth.user.role_code = 'unit_pemohon'
  assert.equal(auth.canAccess(['super_admin']), false)
})

test('store and Vue pages stay synchronized after rename, merge and reset without keeping credentials', async () => {
  const pinia = createPinia()
  setActivePinia(pinia)
  const store = useSuperAdminStore()
  await store.initialize(true)
  await store.restoreDemo()
  assert.equal(store.loaded, true)
  assert.equal(store.error, '')
  await store.renameUnit(1, 'Fakultas Informatika')
  assert.equal(store.unitName(1), 'Fakultas Informatika')
  assert.equal(store.accountCount(1), 2)
  await store.mergeUnits({ source_unit_ids: [1], target_unit_id: 2 })
  assert.equal(store.accountCount(1), 0)
  assert.equal(store.accountCount(2), 3)
  assert.equal(store.accounts.find((account) => account.user_id === 7).unit_id, 2)
  const reset = await store.resetPassword(7, 'manual')
  assert.equal(reset.temporary_password.length, 8)
  assert.equal(JSON.stringify(store.$state).includes(reset.temporary_password), false)
  assert.equal(JSON.stringify(store.$state).includes('temporary_password'), false)

  for (const path of ['KontrolAkunPage', 'KontrolUnitPage']) {
    const { default: page } = await server.ssrLoadModule(`/src/pages/SuperAdmin/${path}.vue`)
    const app = createSSRApp(page)
    app.use(pinia)
    const html = await renderToString(app)
    assert.match(html, /Fakultas Bisnis/)
    assert.equal(html.includes(reset.temporary_password), false)
    assert.match(html, /<table/)
    if (path === 'KontrolAkunPage') assert.match(html, /Wajib ganti saat login/)
    else assert.equal(html.includes('<strong>Fakultas Informatika</strong>'), false)
  }
})
