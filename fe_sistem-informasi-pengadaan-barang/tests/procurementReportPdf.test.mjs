import assert from 'node:assert/strict'
import test from 'node:test'
import { readFileSync } from 'node:fs'
import {
  createProcurementReportPdf as createPdf,
  procurementBudgetTotals,
} from '../src/utils/procurementReportPdf.ts'

const logo = `data:image/png;base64,${readFileSync(new URL('../src/assets/logo-ukdw-pdf.png', import.meta.url)).toString('base64')}`
const createProcurementReportPdf = (data) => createPdf(data, logo)

const unit = (name, budget, used) => ({
  name,
  budget_value: budget,
  value_numeric: used,
  budget: '',
  amount: '',
  pct: 0,
})
const snapshot = (units = [], trend = []) => ({
  generated_at: '2026-10-18T03:00:00Z',
  analytics: {
    units,
    period: 2026,
    period_trend: trend,
    categories: [
      { label: 'Peralatan', item_count: 10 },
      { label: 'Perabotan', item_count: 5 },
      { label: 'Alat Tulis Kantor', item_count: 5 },
    ],
  },
})
const commands = (doc) => doc.internal.pages.flat().join('\n')

test('totals include inactive units and retain deficits and fractional rupiah', () => {
  assert.deepEqual(
    procurementBudgetTotals([
      unit('Aktif', 1_000_000.25, 600_000.1),
      unit('Belum berbelanja', 500_000.5, 0),
      unit('Melebihi anggaran', 100_000, 200_000.2),
      unit('Tanpa anggaran', 0, 50_000),
    ]),
    { budget: 1_600_000.75, used: 850_000.3, remaining: 750_000.45 },
  )
  assert.deepEqual(procurementBudgetTotals([unit('Defisit', 100, 150)]), {
    budget: 100,
    used: 150,
    remaining: -50,
  })
})

test('PDF includes all units beyond table pagination and repeats headers and page numbers', () => {
  const units = Array.from({ length: 65 }, (_, index) =>
    unit(`Unit-${String(index + 1).padStart(3, '0')}`, 10_000_000, index * 100_000),
  )
  const doc = createProcurementReportPdf(
    snapshot(units, [
      { year: 2025, value_numeric: 0 },
      { year: 2026, value_numeric: 208_000_000 },
    ]),
  )
  assert.ok(doc.getNumberOfPages() > 4)
  assert.ok(doc.output().startsWith('%PDF-1.3'))
  const content = commands(doc)
  for (const { name } of units) {
    assert.equal(
      content.split(`(${name})`).length - 1,
      2,
      `${name} must appear in both the table and unit chart`,
    )
  }
  for (let page = 1; page <= doc.getNumberOfPages(); page++) {
    const content = doc.internal.pages[page].join('\n')
    assert.ok(content.includes(`Halaman ${page} / ${doc.getNumberOfPages()}`))
    assert.ok(content.includes('Universitas Kristen Duta Wacana'))
    assert.ok(content.includes('Biro Administrasi dan Keuangan'))
    assert.ok(content.includes('LAPORAN PENGADAAN  |  2026'))
    assert.ok(content.includes('/I0 Do'), 'UKDW logo is drawn on every page')
  }
  assert.ok(content.includes('Rp 650.000.000'))
  assert.ok(content.includes('Rp 208.000.000'))
  assert.ok(content.includes('Rp 442.000.000'))
  assert.ok(content.includes('Kategori Barang Pengadaan'))
  assert.ok(content.includes('Tren Nilai Pengadaan per Periode'))
})

test('empty report remains a valid PDF with explicit empty states and no NaN', () => {
  const data = snapshot()
  data.analytics.categories.forEach((category) => {
    category.item_count = 0
  })
  const doc = createProcurementReportPdf(data)
  const content = commands(doc)
  assert.equal(doc.getNumberOfPages(), 3)
  assert.ok(content.includes('Belum ada data unit pada periode ini.'))
  assert.ok(content.includes('Belum ada item pengadaan dengan PO.'))
  assert.ok(content.includes('Belum ada periode anggaran.'))
  assert.doesNotMatch(content, /NaN|Infinity/)
})

test('many periods continue onto extra pages and over-budget percentages are not capped', () => {
  const trend = Array.from({ length: 15 }, (_, index) => ({
    year: 2012 + index,
    value_numeric: 200_000_000 + index,
  }))
  const doc = createProcurementReportPdf(
    snapshot(
      [unit('Anggaran terlampaui', 100, 150), unit('Anggaran belum tersedia', 0, 30)],
      trend,
    ),
  )
  const content = commands(doc)
  assert.equal(doc.getNumberOfPages(), 5)
  assert.ok(content.includes('150%'))
  assert.ok(content.includes('Rp -50'))
  assert.ok(content.includes('Tanpa anggaran'))
  for (const { year } of trend) assert.ok(content.includes(`(${year})`))
})
