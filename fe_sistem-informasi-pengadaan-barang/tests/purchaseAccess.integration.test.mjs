import assert from 'node:assert/strict'
import { after, before, test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { createServer } from 'vite'
import vue from '@vitejs/plugin-vue'
import { createPinia, setActivePinia } from 'pinia'
import { createSSRApp } from 'vue'
import { renderToString } from '@vue/server-renderer'
import { createMemoryHistory, createRouter } from 'vue-router'

let server
let routes
let Sidebar
let useAuthStore
let usePembelianStore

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
  ;({ default: routes } = await server.ssrLoadModule('/src/router/biro2.router.ts'))
  ;({ default: Sidebar } = await server.ssrLoadModule('/src/components/Layouts/Biro2/Biro2Sidebar.vue'))
  ;({ useAuthStore } = await server.ssrLoadModule('/src/stores/auth.store.ts'))
  ;({ usePembelianStore } = await server.ssrLoadModule('/src/stores/pembelian.store.ts'))
})

after(async () => {
  await server?.close()
})

test('old head purchase URL redirects to access denied and logistics route excludes the head', async () => {
  const router = createRouter({ history: createMemoryHistory(), routes })
  await router.push('/biro2/kepala/pembelian-supplier')
  assert.equal(router.currentRoute.value.name, 'Biro2AccessDenied')

  setActivePinia(createPinia())
  const auth = useAuthStore()
  const allowedRoles = router.resolve('/biro2/logistik/pembelian-supplier').meta.allowedRoles
  auth.user = { role_code: 'kepala_biro_2' }
  assert.equal(auth.canAccess(allowedRoles), false)
  auth.user = { role_code: 'unit_logistik_inventaris' }
  assert.equal(auth.canAccess(allowedRoles), true)
})

test('head sidebar omits Pembelian while logistics retains it', async () => {
  for (const role of ['kepala', 'logistik']) {
    const router = createRouter({ history: createMemoryHistory(), routes })
    const pinia = createPinia()
    await router.push(`/biro2/${role}/pengajuan-masuk`)
    const app = createSSRApp(Sidebar)
    app.use(pinia)
    app.use(router)
    const html = await renderToString(app)
    assert.equal(/>\s*Pembelian\s*</.test(html), role === 'logistik')
  }
})

test('invoice lookup uses its own endpoint while PO monitoring retains the restricted endpoint', async (t) => {
  const requests = []
  t.mock.method(globalThis, 'fetch', async (url) => {
    requests.push(url)
    return new Response(JSON.stringify({ data: [], meta: { total: 0 } }), {
      headers: { 'Content-Type': 'application/json' },
    })
  })
  setActivePinia(createPinia())
  const store = usePembelianStore()
  assert.equal(await store.fetchAll({ for_invoice: true }), true)
  assert.equal(await store.fetchAll({ page: 1 }), true)
  assert.deepEqual(requests, ['/api/v1/invoice/pembelian-options', '/api/v1/pembelian?page=1'])
})
