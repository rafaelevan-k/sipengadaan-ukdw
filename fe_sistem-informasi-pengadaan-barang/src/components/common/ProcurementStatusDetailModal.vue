<template>
  <div
    class="fixed inset-0 z-50 flex items-start justify-center bg-gray-900/60 p-0 backdrop-blur-sm md:items-center md:p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="procurement-status-detail-title"
    @click.self="emit('close')"
  >
    <section
      class="relative flex h-full w-full max-w-6xl flex-col overflow-hidden bg-white shadow-2xl md:h-auto md:max-h-[92vh] md:rounded-sm"
    >
      <header
        class="flex shrink-0 items-center justify-between border-b border-gray-200 bg-gray-50 px-4 py-4 md:px-6"
      >
        <div class="min-w-0">
          <h2
            id="procurement-status-detail-title"
            class="text-lg font-bold uppercase tracking-widest text-gray-800"
          >
            Detail Status Pengajuan
          </h2>
          <p class="mt-1 font-mono text-xs font-bold tracking-wider text-gray-500">
            {{ request.id }}
          </p>
        </div>
        <button
          type="button"
          class="rounded-full p-2 text-gray-400 transition-colors hover:bg-rose-50 hover:text-rose-500"
          aria-label="Tutup detail status pengajuan"
          @click="emit('close')"
        >
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M6 18 18 6M6 6l12 12"
            />
          </svg>
        </button>
      </header>

      <div class="flex-1 overflow-y-auto">
        <div class="p-4 md:p-6">
          <section class="border border-gray-200 bg-gray-50 p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
              <div>
                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">
                  Status saat ini
                </p>
                <span
                  :class="statusClass(request)"
                  class="mt-1 inline-block border px-2 py-1 text-xs font-bold uppercase tracking-wider"
                >
                  {{ request.status || '-' }}
                </span>
              </div>
              <div class="sm:text-right">
                <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">
                  Pending di
                </p>
                <p class="mt-1 text-sm font-bold text-gray-800">{{ request.pendingDi || '-' }}</p>
              </div>
            </div>

            <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-gray-200 pt-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
              <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                  Prioritas
                </dt>
                <dd class="mt-1">
                  <span
                    :class="priorityClass(request.prioritas)"
                    class="inline-block border px-2 py-1 text-[10px] font-bold uppercase tracking-widest"
                  >
                    {{ request.prioritas || '-' }}
                  </span>
                </dd>
              </div>
              <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">SLA</dt>
                <dd :class="request.slaOverdue ? 'text-rose-600' : 'text-amber-700'" class="mt-1 font-bold">
                  {{ request.sla || '-' }}
                </dd>
              </div>
              <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                  Batas SLA
                </dt>
                <dd class="mt-1 font-bold text-gray-800">{{ formatDate(request.sla_deadline) }}</dd>
              </div>
              <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                  Estimasi anggaran
                </dt>
                <dd class="mt-1 font-bold text-[#2F6B3F]">
                  {{ request.anggaran || formatCurrency(request.estimasi_anggaran) }}
                </dd>
              </div>
            </dl>
          </section>

          <section
            v-if="request.approval_note"
            class="mt-4 border p-4 text-sm"
            :class="
              isRejectedOrRevision(request)
                ? 'border-rose-200 bg-rose-50 text-rose-900'
                : 'border-amber-200 bg-amber-50 text-amber-900'
            "
          >
            <p
              class="text-[10px] font-bold uppercase tracking-widest"
              :class="isRejectedOrRevision(request) ? 'text-rose-800' : 'text-amber-800'"
            >
              {{ decisionNoteLabel(request) }}
            </p>
            <p class="mt-1 leading-relaxed">{{ request.approval_note }}</p>
          </section>

          <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="space-y-6">
              <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Informasi Permintaan
                </h3>
                <dl class="grid grid-cols-1 gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Nomor TOR / Kas Bon / Permintaan
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ request.nomor_tor_kas_bon_permintaan || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Kode budget / COA
                    </dt>
                    <dd class="mt-1 font-mono font-bold text-gray-800">
                      {{ request.kode_budget_coa || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Tanggal pengajuan
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ formatDate(request.tanggal_iso) }}
                    </dd>
                  </div>
                  <div v-if="hasDistinctDocumentDate">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Tanggal dokumen
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ formatDate(request.tanggal_tor_kas_bon_permintaan) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Nama kegiatan
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ request.nama_kegiatan || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Tanggal dibutuhkan
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ formatDate(request.tanggal_dibutuhkan) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Tujuan pengiriman
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ request.tujuan_pengiriman || '-' }}
                    </dd>
                  </div>
                </dl>
              </section>

              <section v-if="request.laporanKerusakan">
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Laporan Kerusakan Terkait
                </h3>
                <div class="border border-gray-200 bg-gray-50 p-3 text-sm">
                  <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <p class="font-bold text-gray-800">
                        {{ request.laporanKerusakan.nama_barang || '-' }}
                      </p>
                      <p class="mt-1 text-xs text-gray-500">
                        Lokasi: {{ request.laporanKerusakan.lokasi || '-' }}
                      </p>
                    </div>
                    <span
                      :class="damageStatusClass(request.laporanKerusakan.status_code)"
                      class="border px-2 py-1 text-[10px] font-bold uppercase tracking-wider"
                    >
                      {{ damageStatusLabel(request.laporanKerusakan.status_code) }}
                    </span>
                  </div>
                  <p class="mt-3 border-t border-gray-200 pt-3 text-xs leading-relaxed text-gray-600">
                    {{ request.laporanKerusakan.deskripsi || '-' }}
                  </p>
                  <a
                    v-if="request.laporanKerusakan.foto_url"
                    :href="request.laporanKerusakan.foto_url"
                    target="_blank"
                    rel="noopener"
                    class="mt-3 inline-flex border border-gray-300 bg-white px-3 py-1.5 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-100"
                  >
                    Lihat bukti foto
                  </a>
                </div>
              </section>

              <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Dokumen Permohonan
                </h3>
                <div class="space-y-3 text-sm">
                  <div
                    class="flex flex-wrap items-center justify-between gap-3 border border-gray-200 bg-gray-50 p-3"
                  >
                    <div>
                      <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                        Surat Permintaan Pembelian
                      </p>
                      <p class="mt-1 font-mono text-xs text-gray-700">
                        {{ request.nomor_surat_permintaan_pembelian || '-' }}
                      </p>
                    </div>
                    <a
                      v-if="request.surat_permintaan_pembelian_url"
                      :href="request.surat_permintaan_pembelian_url"
                      target="_blank"
                      rel="noopener"
                      class="border border-[#2F6B3F] bg-white px-3 py-1.5 text-xs font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                    >
                      Lihat surat
                    </a>
                    <span v-else class="text-xs text-gray-400">Belum tersedia</span>
                  </div>
                  <div
                    class="flex flex-wrap items-center justify-between gap-3 border border-gray-200 bg-gray-50 p-3"
                  >
                    <div>
                      <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                        Lampiran pendukung
                      </p>
                      <p class="mt-1 break-all text-xs text-gray-700">
                        {{ request.lampiran_file || 'Tidak ada lampiran' }}
                      </p>
                    </div>
                    <a
                      v-if="request.lampiran_url"
                      :href="request.lampiran_url"
                      target="_blank"
                      rel="noopener"
                      class="border border-gray-300 bg-white px-3 py-1.5 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-100"
                    >
                      Buka lampiran
                    </a>
                  </div>
                </div>
              </section>
            </div>

            <div class="space-y-6">
              <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Riwayat Persetujuan
                </h3>
                <div v-if="sortedApprovals.length" class="space-y-3">
                  <article
                    v-for="approval in sortedApprovals"
                    :key="approval.approval_id"
                    class="border border-gray-200 bg-gray-50 p-3 text-xs"
                  >
                    <div class="flex items-start justify-between gap-3">
                      <div>
                        <p class="font-bold text-gray-800">{{ approval.level_label }}</p>
                        <p class="mt-1 text-gray-500">
                          {{ approval.pemberi_keputusan || 'Belum ada nama petugas' }}
                        </p>
                      </div>
                      <span
                        :class="approvalClass(approval.status)"
                        class="shrink-0 border px-2 py-1 font-bold uppercase tracking-wider"
                      >
                        {{ approvalStatusLabel(approval.status) }}
                      </span>
                    </div>
                    <p v-if="approval.catatan" class="mt-2 italic text-gray-600">
                      Catatan: {{ approval.catatan }}
                    </p>
                    <p class="mt-2 text-gray-400">
                      Diputuskan: {{ formatDateTime(approval.diputuskan_pada) }}
                    </p>
                  </article>
                </div>
                <p v-else class="border border-gray-200 bg-gray-50 p-4 text-sm text-gray-500">
                  Riwayat persetujuan belum tersedia.
                </p>
              </section>

              <section>
                <div
                  class="mb-3 flex items-center justify-between gap-3 border-b border-gray-200 pb-2"
                >
                  <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800">
                    Pembelian dan Distribusi
                  </h3>
                  <span class="text-xs text-gray-400">{{ request.pembelian.length }} PO</span>
                </div>
                <div v-if="request.pembelian.length" class="space-y-3">
                  <article
                    v-for="purchase in request.pembelian"
                    :key="purchase.pembelian_id"
                    class="border border-gray-200 bg-white p-3 text-sm"
                  >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                      <div>
                        <p class="font-mono text-[10px] font-bold tracking-wider text-gray-500">
                          PEMBELIAN #{{ purchase.pembelian_id }}
                        </p>
                        <p class="mt-1 font-bold text-gray-800">
                          {{ purchase.supplier?.nama || 'Supplier belum tersedia' }}
                        </p>
                      </div>
                      <span
                        :class="purchaseStatusClass(purchase.status_code)"
                        class="border px-2 py-1 text-[10px] font-bold uppercase tracking-wider"
                      >
                        {{ purchaseStatusLabel(purchase.status_code) }}
                      </span>
                    </div>
                    <dl class="mt-3 grid grid-cols-1 gap-3 border-t border-gray-100 pt-3 text-xs sm:grid-cols-2">
                      <div>
                        <dt class="font-bold uppercase tracking-wider text-gray-500">Tanggal PO</dt>
                        <dd class="mt-1 text-gray-700">{{ formatDate(purchase.tgl_pesan) }}</dd>
                      </div>
                      <div>
                        <dt class="font-bold uppercase tracking-wider text-gray-500">Kategori supplier</dt>
                        <dd class="mt-1 text-gray-700">
                          {{ categoryLabel(purchase.supplier?.jenis_barang) }}
                        </dd>
                      </div>
                    </dl>

                    <div v-if="purchase.invoice.length" class="mt-3 space-y-2 border-t border-gray-100 pt-3">
                      <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                        Invoice dan Pembayaran
                      </p>
                      <div
                        v-for="invoice in purchase.invoice"
                        :key="invoice.invoice_id"
                        class="border border-gray-100 bg-gray-50 p-2.5 text-xs"
                      >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                          <span class="font-bold text-gray-800">{{ invoice.nomor || '-' }}</span>
                          <span class="font-semibold text-[#2F6B3F]">
                            {{ formatCurrency(invoice.total) }}
                          </span>
                        </div>
                        <p class="mt-1 text-gray-500">Tanggal invoice: {{ formatDate(invoice.tanggal) }}</p>
                        <div v-if="invoice.pembayaran.length" class="mt-2 space-y-1 border-t border-gray-200 pt-2">
                          <div
                            v-for="payment in invoice.pembayaran"
                            :key="payment.pembayaran_id"
                            class="flex flex-wrap items-center justify-between gap-2 text-gray-600"
                          >
                            <span>{{ paymentLabel(payment.jenis) }} · {{ formatDate(payment.tanggal) }}</span>
                            <span class="font-semibold text-gray-800">
                              {{ formatCurrency(payment.jumlah) }} ·
                              {{ paymentStatusLabel(payment.status_code) }}
                            </span>
                          </div>
                        </div>
                      </div>
                    </div>

                    <div v-if="purchase.distribusi.length" class="mt-3 space-y-2 border-t border-gray-100 pt-3">
                      <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                        Distribusi
                      </p>
                      <div
                        v-for="distribution in purchase.distribusi"
                        :key="distribution.distribusi_id"
                        class="flex flex-wrap items-center justify-between gap-2 border border-gray-100 bg-gray-50 p-2.5 text-xs"
                      >
                        <div>
                          <p class="font-semibold text-gray-800">{{ distribution.penerima || '-' }}</p>
                          <p class="mt-1 text-gray-500">{{ formatDate(distribution.tanggal) }}</p>
                        </div>
                        <span
                          :class="distributionStatusClass(distribution.status_code)"
                          class="border px-2 py-1 text-[10px] font-bold uppercase tracking-wider"
                        >
                          {{ distributionStatusLabel(distribution.status_code) }}
                        </span>
                      </div>
                    </div>
                  </article>
                </div>
                <p v-else class="border border-dashed border-gray-200 bg-gray-50 p-4 text-sm text-gray-500">
                  Belum ada PO atau data pembelian untuk pengajuan ini.
                </p>
              </section>
            </div>
          </div>

          <section class="mt-6">
            <div
              class="mb-3 flex items-center justify-between gap-3 border-b border-gray-200 pb-2"
            >
              <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800">
                Daftar Barang Permohonan
              </h3>
              <span class="text-xs text-gray-400">{{ request.total_item }} item</span>
            </div>
            <div v-if="request.detail_barang.length" class="overflow-x-auto border border-gray-200">
              <table class="min-w-[960px] w-full text-left text-xs">
                <thead
                  class="bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500"
                >
                  <tr>
                    <th class="px-3 py-3">Barang / Kategori</th>
                    <th class="px-3 py-3">Spesifikasi</th>
                    <th class="px-3 py-3">Jumlah</th>
                    <th class="px-3 py-3">Unit desc</th>
                    <th class="px-3 py-3">Vendor rekomendasi</th>
                    <th class="px-3 py-3 text-right">Harga satuan</th>
                    <th class="px-3 py-3 text-right">Subtotal</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <tr
                    v-for="detail in request.detail_barang"
                    :key="detail.detail_id"
                    class="align-top"
                  >
                    <td class="px-3 py-3">
                      <p class="font-bold text-gray-800">{{ detail.nama_barang || '-' }}</p>
                      <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                        {{ categoryLabel(detail.kategori_barang) }}
                      </p>
                    </td>
                    <td class="max-w-[220px] whitespace-normal px-3 py-3 text-gray-600">
                      <p>{{ detail.spesifikasi || '-' }}</p>
                      <p v-if="detail.catatan" class="mt-1 text-[10px] italic text-gray-400">
                        Catatan: {{ detail.catatan }}
                      </p>
                    </td>
                    <td class="px-3 py-3 font-bold text-gray-700">
                      {{ detail.jumlah ?? 0 }} {{ detail.satuan || 'Unit' }}
                    </td>
                    <td class="whitespace-normal px-3 py-3 text-gray-600">
                      {{ detail.unit_desc || '-' }}
                    </td>
                    <td class="whitespace-normal px-3 py-3 text-gray-600">
                      {{ detail.vendor_rekomendasi_user || '-' }}
                    </td>
                    <td class="px-3 py-3 text-right text-gray-700">
                      {{ formatCurrency(detail.harga_satuan) }}
                    </td>
                    <td class="px-3 py-3 text-right font-bold text-gray-800">
                      {{ formatCurrency(detail.subtotal) }}
                    </td>
                  </tr>
                </tbody>
                <tfoot class="border-t border-gray-200 bg-gray-50">
                  <tr>
                    <td
                      colspan="6"
                      class="px-3 py-3 text-right text-xs font-bold uppercase tracking-wider text-gray-500"
                    >
                      Total estimasi
                    </td>
                    <td class="px-3 py-3 text-right font-bold text-[#2F6B3F]">
                      {{ request.anggaran || formatCurrency(request.estimasi_anggaran) }}
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <p v-else class="border border-dashed border-gray-200 bg-gray-50 p-4 text-sm text-gray-500">
              Detail barang belum tersedia.
            </p>
          </section>
        </div>
      </div>

      <footer
        class="flex shrink-0 justify-end border-t border-gray-200 bg-gray-50 p-4 md:p-5"
      >
        <div class="flex flex-wrap justify-end gap-2">
          <button
            type="button"
            class="border border-gray-300 bg-white px-4 py-2 text-xs font-bold text-gray-700 transition-colors hover:bg-gray-100"
            @click="emit('close')"
          >
            Tutup
          </button>
          <button
            v-if="canRevise"
            type="button"
            class="border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-800 transition-colors hover:bg-amber-100"
            @click="emit('revise')"
          >
            Revisi
          </button>
        </div>
      </footer>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { UnitPemohonStatusItem } from '../../stores/unitPemohon.store'

const props = withDefaults(
  defineProps<{
    request: UnitPemohonStatusItem
    canRevise?: boolean
  }>(),
  {
    canRevise: false,
  },
)

const emit = defineEmits<{
  close: []
  revise: []
}>()

const sortedApprovals = computed(() =>
  [...props.request.approval].sort((left, right) => left.level - right.level),
)
const dateKey = (value: string | null | undefined): string => String(value || '').slice(0, 10)
const hasDistinctDocumentDate = computed(() => {
  const documentDate = dateKey(props.request.tanggal_tor_kas_bon_permintaan)
  const submissionDate = dateKey(props.request.tanggal_iso)

  return documentDate !== '' && documentDate !== submissionDate
})

const formatDate = (value: string | null | undefined): string => {
  if (!value) return '-'
  const date = new Date(value.length === 10 ? value + 'T00:00:00' : value)
  if (Number.isNaN(date.getTime())) return '-'

  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' }).format(date)
}

const formatDateTime = (value: string | null | undefined): string => {
  if (!value) return '-'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '-'

  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(
    date,
  )
}

const formatCurrency = (value: number | null | undefined): string =>
  'Rp ' + new Intl.NumberFormat('id-ID').format(Number(value) || 0)

const isRejectedOrRevision = (request: UnitPemohonStatusItem): boolean =>
  ['ditolak', 'dibatalkan', 'revisi_unit_pemohon'].includes(request.status_code)

const statusClass = (request: UnitPemohonStatusItem): string => {
  if (request.status_code === 'selesai' || request.stage_code === 'diterima_unit') {
    return 'border-emerald-200 bg-emerald-50 text-emerald-800'
  }

  if (isRejectedOrRevision(request)) return 'border-rose-200 bg-rose-50 text-rose-800'
  if (request.status_code.startsWith('menunggu_') || request.status_code === 'diajukan') {
    return 'border-amber-200 bg-amber-50 text-amber-800'
  }

  return 'border-blue-200 bg-blue-50 text-blue-800'
}

const priorityClass = (priority: string | null | undefined): string =>
  ({
    Tinggi: 'bg-rose-50 text-rose-700 border-rose-200',
    Sedang: 'bg-amber-50 text-amber-700 border-amber-200',
    Rendah: 'bg-emerald-50 text-emerald-700 border-emerald-200',
  })[priority || ''] || 'bg-gray-50 text-gray-500 border-gray-200'

const approvalClass = (status: string | null | undefined): string => {
  const normalized = String(status || '').toLowerCase()

  if (['disetujui', 'approve', 'approved'].includes(normalized)) {
    return 'bg-emerald-50 text-emerald-800 border-emerald-200'
  }

  if (['ditolak', 'tolak', 'rejected'].includes(normalized)) {
    return 'bg-rose-50 text-rose-800 border-rose-200'
  }

  if (['revisi', 'request_revision'].includes(normalized)) {
    return 'bg-amber-50 text-amber-800 border-amber-200'
  }

  return 'bg-gray-50 text-gray-600 border-gray-200'
}

const approvalStatusLabel = (status: string | null | undefined): string => {
  const normalized = String(status || '').toLowerCase()

  return (
    {
      disetujui: 'Disetujui',
      ditolak: 'Ditolak',
      revisi: 'Revisi diminta',
    }[normalized] || status || '-'
  )
}

const decisionNoteLabel = (request: UnitPemohonStatusItem): string => {
  if (request.status_code === 'ditolak' || request.status_code === 'dibatalkan') {
    return 'Alasan penolakan'
  }

  return request.status_code === 'revisi_unit_pemohon'
    ? 'Catatan revisi'
    : 'Catatan keputusan'
}

const categoryLabel = (category: string | null | undefined): string =>
  ({
    peralatan: 'Peralatan',
    perabotan: 'Perabotan',
    alat_tulis_kantor: 'Alat Tulis Kantor',
  })[String(category || '').toLowerCase()] || category || '-'

const damageStatusLabel = (status: string | null | undefined): string =>
  ({
    menunggu_verifikasi: 'Menunggu verifikasi',
    perlu_pengecekan_ulang: 'Perlu pengecekan ulang',
    terverifikasi_rusak: 'Terverifikasi rusak',
    tidak_rusak: 'Tidak rusak',
  })[String(status || '').toLowerCase()] || status || '-'

const damageStatusClass = (status: string | null | undefined): string => {
  const normalized = String(status || '').toLowerCase()

  if (normalized === 'terverifikasi_rusak') {
    return 'border-emerald-200 bg-emerald-50 text-emerald-800'
  }

  if (normalized === 'tidak_rusak') {
    return 'border-rose-200 bg-rose-50 text-rose-800'
  }

  return 'border-amber-200 bg-amber-50 text-amber-800'
}

const purchaseStatusLabel = (status: string | null | undefined): string =>
  ({
    menunggu_supplier: 'Menunggu supplier',
    dipesan: 'Dipesan',
    diproses: 'Diproses',
    barang_diterima: 'Barang diterima',
    selesai: 'Selesai',
    dibatalkan: 'Dibatalkan',
  })[String(status || '').toLowerCase()] || status || '-'

const purchaseStatusClass = (status: string | null | undefined): string => {
  const normalized = String(status || '').toLowerCase()

  if (normalized === 'selesai' || normalized === 'barang_diterima') {
    return 'border-emerald-200 bg-emerald-50 text-emerald-800'
  }

  if (normalized === 'dibatalkan') {
    return 'border-rose-200 bg-rose-50 text-rose-800'
  }

  return 'border-blue-200 bg-blue-50 text-blue-800'
}

const distributionStatusLabel = (status: string | null | undefined): string =>
  ({
    menunggu_distribusi: 'Menunggu distribusi',
    siap_distribusi: 'Siap distribusi',
    dikirim: 'Dikirim',
    sedang_dalam_proses_distribusi: 'Sedang diproses',
    diterima_unit: 'Diterima unit',
  })[String(status || '').toLowerCase()] || status || '-'

const distributionStatusClass = (status: string | null | undefined): string => {
  const normalized = String(status || '').toLowerCase()

  if (normalized === 'diterima_unit') {
    return 'border-emerald-200 bg-emerald-50 text-emerald-800'
  }

  if (normalized === 'dikirim' || normalized === 'sedang_dalam_proses_distribusi') {
    return 'border-indigo-200 bg-indigo-50 text-indigo-800'
  }

  return 'border-blue-200 bg-blue-50 text-blue-800'
}

const paymentLabel = (kind: string | null | undefined): string =>
  ({
    dp: 'Uang muka',
    pelunasan: 'Pelunasan',
  })[String(kind || '').toLowerCase()] || kind || 'Pembayaran'

const paymentStatusLabel = (status: string | null | undefined): string => {
  const normalized = String(status || '').replace(/_/g, ' ').trim()
  if (!normalized) return '-'

  return normalized.charAt(0).toUpperCase() + normalized.slice(1)
}
</script>
