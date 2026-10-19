import assert from 'node:assert/strict'
import { after, before, test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { createServer } from 'vite'
import vue from '@vitejs/plugin-vue'
import { createPinia, setActivePinia } from 'pinia'
import { createSSRApp } from 'vue'
import { renderToString } from '@vue/server-renderer'
import { createMemoryHistory, createRouter } from 'vue-router'

let server, Page, routes, useRekapitulasiStore, useAuthStore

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
  ;({ default: Page } = await server.ssrLoadModule('/src/pages/Biro2/RekapitulasiPage.vue'))
  ;({ default: routes } = await server.ssrLoadModule('/src/router/biro2.router.ts'))
  ;({ useRekapitulasiStore } = await server.ssrLoadModule('/src/stores/rekapitulasi.store.ts'))
  ;({ useAuthStore } = await server.ssrLoadModule('/src/stores/auth.store.ts'))
})

after(async () => { await server?.close() })

const meta = {
  pagination: { current_page: 1, per_page: 10, total: 1, last_page: 1, from: 1, to: 1 },
  filters: { years: [2038], units: [{ value: 'Unit Demo', label: 'Unit Demo' }] },
}

test('page renders the seven requested columns and completed item data in the head layout', async () => {
  const pinia = createPinia()
  setActivePinia(pinia)
  const store = useRekapitulasiStore()
  store.meta = meta
  store.items = [{
    detail_id: 1, permohonan_id: 1, id: 'PRM-2038-0001', nama_barang: 'Laptop Rekap',
    spesifikasi: 'RAM 16 GB', unit_pemohon: 'Unit Demo', harga_satuan: 5000000,
    harga_total: 10000000, qty: 2, satuan: 'Unit', nama_supplier: 'Supplier Demo',
    kategori_barang: 'peralatan', kategori_label: 'Peralatan', status_code: 'selesai',
  }]
  const router = createRouter({ history: createMemoryHistory(), routes })
  await router.push('/biro2/kepala/rekapitulasi')
  const app = createSSRApp(Page)
  app.use(pinia)
  app.use(router)
  const html = (await renderToString(app)).replace(/\u00a0/g, ' ')
  const columns = [...html.matchAll(/<th\b[^>]*>(.*?)<\/th>/gs)].map((match) => match[1])
  assert.deepEqual(columns, ['Unit Pemohon', 'Nama Barang', 'Spesifikasi Barang', 'Kategori Barang', 'Harga Satuan', 'Harga Total', 'Nama Supplier'])
  for (const value of ['Laptop Rekap', 'RAM 16 GB', 'Unit Demo', 'Rp 5.000.000', 'Rp 10.000.000', 'Supplier Demo', 'Peralatan']) assert.ok(html.includes(value), value)
  assert.equal(router.currentRoute.value.name, 'KepalaRekapitulasi')
  const auth = useAuthStore()
  auth.user = { role_code: 'kepala_biro_2' }
  assert.equal(auth.canAccess(router.currentRoute.value.meta.allowedRoles), true)
  auth.user = { role_code: 'unit_kasir' }
  assert.equal(auth.canAccess(router.currentRoute.value.meta.allowedRoles), false)
})

test('store sends year, category and unit filters and ignores late responses from older searches', async (t) => {
  const requests = []
  const finish = []
  t.mock.method(globalThis, 'fetch', (url) => {
    requests.push(url)
    return new Promise((resolve) => finish.push(resolve))
  })
  setActivePinia(createPinia())
  const store = useRekapitulasiStore()
  const first = store.fetchAll({ tahun: 2038, q: 'Laptop' })
  const second = store.fetchAll({ tahun: 2038, kategori: 'perabotan', unit: 'Unit Demo', page: 1 })
  finish[1](Response.json({ data: [{ detail_id: 2 }], meta }))
  await second
  finish[0](Response.json({ data: [{ detail_id: 1 }], meta }))
  await first
  assert.deepEqual(requests, [
    '/api/v1/laporan/rekapitulasi?tahun=2038&q=Laptop',
    '/api/v1/laporan/rekapitulasi?tahun=2038&kategori=perabotan&unit=Unit+Demo&page=1',
  ])
  assert.equal(store.items[0].detail_id, 2)
  assert.equal(store.loading, false)
})
