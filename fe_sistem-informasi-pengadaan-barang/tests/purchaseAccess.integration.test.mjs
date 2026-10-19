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
let useIncomingRequestStore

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
  ;({ useIncomingRequestStore } = await server.ssrLoadModule('/src/stores/incoming-request.store.ts'))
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

test('incoming sidebar badge uses the count for its own role and hides when empty', async () => {
  for (const role of ['kepala', 'logistik']) {
    const router = createRouter({ history: createMemoryHistory(), routes })
    const pinia = createPinia()
    setActivePinia(pinia)
    const incoming = useIncomingRequestStore()
    incoming.pendingCounts = { kepala_biro_2: 17, unit_logistik_inventaris: 23 }
    await router.push(`/biro2/${role}/pengajuan-masuk`)
    const app = createSSRApp(Sidebar)
    app.use(pinia)
    app.use(router)
    const html = await renderToString(app)
    const badge = html.match(/<span[^>]*bg-rose-600[^>]*>(.*?)<\/span>/s)
    assert.equal(badge?.[1].trim(), role === 'kepala' ? '17' : '23')
    incoming.pendingCounts = { kepala_biro_2: 0, unit_logistik_inventaris: 0 }
    const emptyApp = createSSRApp(Sidebar)
    emptyApp.use(pinia)
    emptyApp.use(router)
    assert.equal((await renderToString(emptyApp)).includes('bg-rose-600'), false)
  }
})

test('pending count refresh ignores late responses and session resets invalidate old requests', async (t) => {
  const finish = []
  t.mock.method(globalThis, 'fetch', (url) => {
    assert.equal(url, '/api/v1/permohonan-pengadaan/pending-counts')
    return new Promise((resolve) => finish.push(resolve))
  })
  setActivePinia(createPinia())
  const store = useIncomingRequestStore()
  const first = store.fetchPendingCounts()
  const second = store.fetchPendingCounts()
  const latest = { kepala_biro_2: 8, unit_logistik_inventaris: 4 }
  finish[1](Response.json({ data: latest }))
  await second
  finish[0](Response.json({ data: { kepala_biro_2: 99, unit_logistik_inventaris: 99 } }))
  await first
  assert.deepEqual(store.pendingCounts, latest)
  const previousSession = store.fetchPendingCounts()
  store.resetPendingCounts()
  finish[2](Response.json({ data: latest }))
  await previousSession
  assert.equal(store.pendingCounts, null)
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
