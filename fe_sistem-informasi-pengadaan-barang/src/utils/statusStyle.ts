export type StatusTone = 'green' | 'yellow' | 'red'

const normalise = (status: string | null | undefined): string =>
  String(status ?? '')
    .trim()
    .toLowerCase()
    .replace(/[_-]+/g, ' ')
    .replace(/\s+/g, ' ')

const greenStatuses = new Set([
  'aktif',
  'active',
  'disetujui',
  'approve',
  'approved',
  'selesai',
  'completed',
  'berhasil',
  'success',
  'paid',
  'lunas',
  'diterima unit',
  'barang diterima',
  'diterima',
  'sudah diterima',
  'po selesai',
  'terverifikasi rusak',
  'rusak',
  'arsip',
  'ditutup',
  'rendah',
])
const redStatuses = new Set([
  'ditolak',
  'reject',
  'rejected',
  'dibatalkan',
  'batal',
  'cancelled',
  'canceled',
  'gagal',
  'failed',
  'tidak rusak',
  'nonaktif',
  'inactive',
  'overdue',
  'terlambat',
  'jatuh tempo terlewat',
  'tinggi',
  'mendesak',
  'barang belum lengkap/sesuai',
])

// Pending, revision, partial payment, shipping and unknown statuses all
// remain yellow. A new backend status never introduces a fourth color.
export function statusTone(status: string | null | undefined): StatusTone {
  const value = normalise(status)
  if (redStatuses.has(value)) return 'red'
  if (greenStatuses.has(value)) return 'green'
  return 'yellow'
}

export const statusBadgeClass = (status: string | null | undefined): string =>
  `status-badge status-badge--${statusTone(status)}`

export const statusDotClass = (status: string | null | undefined): string =>
  `status-dot--${statusTone(status)}`

export const statusTextClass = (status: string | null | undefined): string =>
  `status-text--${statusTone(status)}`
