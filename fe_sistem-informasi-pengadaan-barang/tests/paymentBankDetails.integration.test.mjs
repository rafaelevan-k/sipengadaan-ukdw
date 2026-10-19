import assert from 'node:assert/strict'
import { after, before, test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { createServer } from 'vite'
import vue from '@vitejs/plugin-vue'
import { createPinia, setActivePinia } from 'pinia'

let server
let useInvoiceStore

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
  ;({ useInvoiceStore } = await server.ssrLoadModule('/src/stores/invoice.store.ts'))
})

after(async () => {
  await server?.close()
})

test('bank options retain server-provided format rules and can retry after a failed load', async (t) => {
  const options = [{ value: 'BCA', label: 'BCA', min_digits: 10, max_digits: 10 }]
  let requests = 0
  t.mock.method(globalThis, 'fetch', async () => {
    requests += 1
    return new Response(JSON.stringify(requests === 1 ? { message: 'Coba lagi' } : { data: options }), {
      status: requests === 1 ? 503 : 200,
    })
  })
  setActivePinia(createPinia())
  const store = useInvoiceStore()
  await store.fetchBanks()
  assert.equal(store.banksError, 'Coba lagi')
  await store.fetchBanks()
  assert.deepEqual(JSON.parse(JSON.stringify(store.banks)), options)
  assert.equal(store.banksError, null)
  assert.equal(store.banksLoading, false)
})

test('create and edit payment requests preserve bank and leading zeroes in account numbers', async (t) => {
  const writes = []
  t.mock.method(globalThis, 'fetch', async (url, init) => {
    if (url.endsWith('/csrf-cookie')) return Response.json({ csrf_token: 'test-token' })
    if (url.includes('/pembayaran')) {
      writes.push({ url, body: Object.fromEntries(init.body.entries()) })
      return Response.json({ data: { pembayaran_id: 42 } })
    }
    return Response.json({ data: [], meta: { summary: {}, period: {} } })
  })
  setActivePinia(createPinia())
  const store = useInvoiceStore()
  const payload = {
    invoice_id: 1,
    nama_bank: 'BCA',
    no_rekening: '0012345678',
    pembayaran_jenis: 'dp',
    pembayaran_jumlah: 100000,
    pembayaran_tgl: '2036-06-12',
    pembayaran_status: 'menunggu',
    pembayaran_file: null,
  }
  assert.ok(await store.savePayment(payload))
  assert.ok(await store.savePayment({ ...payload, nama_bank: 'BRI', no_rekening: '001234567890123' }, 42))
  assert.equal(writes[0].url, '/api/v1/pembayaran')
  assert.equal(writes[0].body.nama_bank, 'BCA')
  assert.equal(writes[0].body.no_rekening, '0012345678')
  assert.equal(writes[1].url, '/api/v1/pembayaran/42')
  assert.equal(writes[1].body.nama_bank, 'BRI')
  assert.equal(writes[1].body.no_rekening, '001234567890123')
})
