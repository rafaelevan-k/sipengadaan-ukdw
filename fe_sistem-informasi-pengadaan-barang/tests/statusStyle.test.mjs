import assert from 'node:assert/strict'
import test from 'node:test'
import { statusBadgeClass, statusTone } from '../src/utils/statusStyle.ts'

test('completed procurement, distribution and payment use the same green tone', () => {
  for (const label of ['Aktif', 'Disetujui', 'PO Selesai', 'Barang Diterima', 'diterima_unit', 'Selesai', 'Lunas', 'Berhasil', 'Arsip']) {
    assert.equal(statusTone(label), 'green', label)
  }
})

test('pending, revision and partial payment remain yellow instead of appearing successful or rejected', () => {
  for (const label of ['Menunggu Verifikasi', 'Pending Kepala Biro', 'Pending WR2', 'Revisi Diminta', 'revisi_unit_pemohon', 'Diproses Pembelian', 'Dikirim', 'Belum Dibayar', 'Dibayar Sebagian', 'Digabung']) {
    assert.equal(statusTone(label), 'yellow', label)
  }
})

test('rejection, cancellation, failed payment and overdue invoice use red', () => {
  for (const label of ['Ditolak', 'Dibatalkan', 'Gagal', 'tidak_rusak', 'overdue', '  REJECTED  ']) {
    assert.equal(statusTone(label), 'red', label)
  }
})

test('priorities and unknown backend labels cannot introduce a fourth badge color', () => {
  assert.equal(statusTone('Rendah'), 'green')
  assert.equal(statusTone('Sedang'), 'yellow')
  assert.equal(statusTone('Tinggi'), 'red')
  for (const label of [null, undefined, '', 'Status baru dari backend']) {
    assert.equal(statusBadgeClass(label), 'status-badge status-badge--yellow')
  }
})
