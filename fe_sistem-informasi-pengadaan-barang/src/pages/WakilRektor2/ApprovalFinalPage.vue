<template>
  <div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-[#2F6B3F]">
          Antrean keputusan akhir
        </p>
        <h1 class="mt-1 text-2xl font-light tracking-tight text-gray-900">Approval Final</h1>
        <p class="mt-1 text-sm text-gray-400">
          Tinjau permintaan di atas Rp100 juta yang telah disetujui Kepala Biro 2.
        </p>
      </div>
      <button
        type="button"
        :disabled="loading"
        class="inline-flex items-center justify-center gap-2 border border-[#2F6B3F] bg-[#2F6B3F] px-4 py-2 text-xs font-bold uppercase tracking-wider text-white transition-colors hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-60"
        @click="refreshData"
      >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
          />
        </svg>
        Muat Ulang
      </button>
    </div>

    <div class="flex flex-col gap-3 border border-purple-100 bg-purple-50 px-4 py-3 text-xs text-purple-900 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex items-start gap-3">
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-purple-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z" />
        </svg>
        <p>
          Permintaan di antrean ini otomatis masuk setelah approval Kepala Biro 2.
          Nominal tepat Rp100 juta tidak masuk tahap WR2.
        </p>
      </div>
      <span class="shrink-0 font-bold uppercase tracking-wider text-purple-700">
        {{ pagination.total }} permintaan
      </span>
    </div>

    <div v-if="error" class="flex items-start justify-between gap-4 border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
      <span>{{ error }}</span>
      <button type="button" class="shrink-0 font-bold underline" @click="refreshData">Coba lagi</button>
    </div>

    <div class="border border-gray-200 bg-white p-4 shadow-sm">
      <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <label class="relative block md:col-span-2">
          <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.18em] text-gray-500">
            Cari permintaan
          </span>
          <svg class="absolute left-3 top-[2.15rem] h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
          <input
            v-model="searchQuery"
            type="search"
            placeholder="Cari ID, unit, barang, atau alasan..."
            class="w-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-3 text-sm text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
          />
        </label>
        <label>
          <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.18em] text-gray-500">
            Unit pemohon
          </span>
          <select
            v-model="filterUnit"
            class="w-full border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
          >
            <option value="">Semua unit</option>
            <option v-for="unit in unitOptions" :key="unit" :value="unit">{{ unit }}</option>
          </select>
        </label>
        <label>
          <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.18em] text-gray-500">
            Prioritas
          </span>
          <select
            v-model="filterPriority"
            class="w-full border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
          >
            <option value="">Semua prioritas</option>
            <option value="tinggi">Tinggi</option>
            <option value="sedang">Sedang</option>
            <option value="rendah">Rendah</option>
          </select>
        </label>
        <div class="flex items-end">
          <button
            type="button"
            class="w-full border border-gray-200 bg-gray-50 px-4 py-2 text-sm font-bold text-gray-600 transition-colors hover:bg-gray-100"
            @click="resetFilters"
          >
            Reset filter
          </button>
        </div>
      </div>
    </div>

    <section class="overflow-hidden border border-gray-200 bg-white shadow-sm" aria-live="polite">
      <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
        <div>
          <h2 class="text-xs font-bold uppercase tracking-[0.2em] text-gray-800">Permintaan menunggu keputusan</h2>
          <p class="mt-1 text-xs text-gray-500">Hanya permintaan yang memerlukan approval Wakil Rektor 2.</p>
        </div>
        <span v-if="loading && requests.length" class="text-[10px] font-bold uppercase tracking-wider text-[#2F6B3F]">
          Memperbarui...
        </span>
      </div>

      <div class="overflow-x-auto">
        <table v-if="requests.length || (loading && !requests.length)" class="w-full min-w-[980px] text-left text-xs">
          <thead>
            <tr class="border-b border-gray-100 bg-gray-50 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-500">
              <th class="px-5 py-4">ID / Masuk WR2</th>
              <th class="px-5 py-4">Unit / Barang utama</th>
              <th class="px-5 py-4">Estimasi / Item</th>
              <th class="px-5 py-4">Approval KB2</th>
              <th class="px-5 py-4">SLA</th>
              <th class="px-5 py-4">Status</th>
              <th class="px-5 py-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody v-if="loading && !requests.length" class="divide-y divide-gray-50">
            <tr v-for="row in 5" :key="row" class="animate-pulse">
              <td v-for="cell in 7" :key="cell" class="px-5 py-5">
                <div class="h-3 rounded bg-gray-100" :class="cell === 7 ? 'ml-auto w-16' : 'w-28'"></div>
                <div v-if="cell < 6" class="mt-2 h-2.5 w-20 rounded bg-gray-50"></div>
              </td>
            </tr>
          </tbody>
          <tbody v-else class="divide-y divide-gray-50">
            <tr v-for="request in requests" :key="request.permohonan_id" class="align-top transition-colors hover:bg-gray-50/70">
              <td class="px-5 py-4">
                <p class="font-mono text-xs font-bold text-gray-700">{{ request.id }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ formatDateTime(request.tanggal_iso) }}</p>
              </td>
              <td class="max-w-[280px] px-5 py-4">
                <p class="font-bold text-gray-800">{{ request.unit }}</p>
                <p class="mt-1 font-medium text-gray-600">{{ request.barang }}</p>
                <p class="mt-1 truncate text-xs text-gray-400" :title="request.alasan">{{ request.alasan || '-' }}</p>
              </td>
              <td class="whitespace-nowrap px-5 py-4">
                <p class="text-sm font-bold text-gray-900">{{ request.anggaran }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ request.detail_barang.length }} jenis · {{ request.qty }}</p>
              </td>
              <td class="whitespace-nowrap px-5 py-4">
                <p class="font-medium text-gray-700">{{ approvalDate(request) }}</p>
                <p class="mt-1 text-xs font-bold text-[#2F6B3F]">Disetujui Kepala Biro 2</p>
              </td>
              <td class="whitespace-nowrap px-5 py-4">
                <span
                  class="inline-block border px-2 py-1 text-[10px] font-bold uppercase tracking-wider"
                  :class="request.slaOverdue ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-amber-200 bg-amber-50 text-amber-600'"
                >
                  {{ request.sla }}
                </span>
              </td>
              <td class="whitespace-nowrap px-5 py-4">
                <span class="inline-block border border-purple-200 bg-purple-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-purple-700">
                  {{ request.status }}
                </span>
              </td>
              <td class="whitespace-nowrap px-5 py-4 text-right">
                <button
                  type="button"
                  class="border border-gray-300 px-3 py-1.5 text-xs font-bold text-gray-700 transition-colors hover:border-[#2F6B3F] hover:bg-[#2F6B3F]/5 hover:text-[#2F6B3F]"
                  @click="openDetail(request)"
                >
                  Tinjau detail
                </button>
              </td>
            </tr>
          </tbody>
        </table>
        <div v-else class="flex flex-col items-center justify-center px-6 py-16 text-center">
          <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h4m6-8v8a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2h6l4 4h1a2 2 0 012 2z" />
            </svg>
          </div>
          <p class="mt-4 text-sm font-bold text-gray-700">Tidak ada permintaan yang perlu diputuskan</p>
          <p class="mt-1 max-w-md text-xs text-gray-500">Permintaan bernilai di atas Rp100 juta akan muncul di sini setelah approval Kepala Biro 2.</p>
        </div>
      </div>

      <AppPagination
        :current-page="pagination.current_page"
        :last-page="pagination.last_page"
        :total="pagination.total"
        :from="pagination.from"
        :to="pagination.to"
        :disabled="loading"
        label="permintaan"
        @change="handlePageChange"
      />
    </section>

    <div
      v-if="selectedRequest"
      class="fixed inset-0 z-50 flex items-start justify-center bg-gray-900/60 p-0 backdrop-blur-sm md:items-center md:p-6"
      role="dialog"
      aria-modal="true"
      aria-labelledby="wr2-request-detail-title"
      @click.self="closeModal"
    >
      <div class="relative flex h-full w-full max-w-6xl flex-col overflow-hidden bg-white shadow-2xl md:h-auto md:max-h-[92vh] md:rounded-sm">
        <header class="flex shrink-0 items-center justify-between border-b border-gray-200 bg-gray-50 px-4 py-4 md:px-6">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#2F6B3F]">Review approval final</p>
            <h2 id="wr2-request-detail-title" class="mt-1 text-lg font-bold uppercase tracking-widest text-gray-800">{{ selectedRequest.id }}</h2>
            <p class="mt-1 text-xs text-gray-500">{{ selectedRequest.status }} · {{ selectedRequest.unit }}</p>
          </div>
          <button type="button" class="rounded-full p-2 text-gray-400 transition-colors hover:bg-rose-50 hover:text-rose-500" aria-label="Tutup detail permohonan" @click="closeModal">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </header>

        <div class="flex-1 overflow-y-auto">
          <div v-if="detailLoading" class="mx-4 mt-4 border border-blue-100 bg-blue-50 px-3 py-2 text-xs text-blue-700 md:mx-6">Memuat detail terbaru dari server...</div>
          <div v-if="detailError" class="mx-4 mt-4 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 md:mx-6">{{ detailError }}</div>

          <div class="grid grid-cols-1 md:grid-cols-2">
            <div class="space-y-6 border-gray-200 bg-gray-50/60 p-4 md:border-r md:p-6">
              <section>
                <h3 class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800">Informasi pemohon</h3>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Unit pemohon</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ selectedRequest.unit || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Role Unit Pemohon</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ selectedRequest.nama_pengaju || selectedRequest.pengaju || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Tanggal pengajuan</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ formatDate(selectedRequest.tanggal_iso) }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Masuk antrean WR2</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ approvalDate(selectedRequest) }}</dd>
                  </div>
                </dl>
              </section>

              <section>
                <h3 class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800">Informasi permintaan</h3>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                  <div class="sm:col-span-2">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Nomor TOR / Kas Bon / Permintaan</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ selectedRequest.nomor_tor_kas_bon_permintaan || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Tanggal dokumen</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ formatDate(selectedRequest.tanggal_tor_kas_bon_permintaan) }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Kode budget / COA</dt>
                    <dd class="mt-1 font-mono font-bold text-gray-800">{{ selectedRequest.kode_budget_coa || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Nama kegiatan</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ selectedRequest.nama_kegiatan || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Tanggal dibutuhkan</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ formatDate(selectedRequest.tanggal_dibutuhkan) }}</dd>
                  </div>
                  <div class="sm:col-span-2">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Tujuan pengiriman</dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ selectedRequest.tujuan_pengiriman || '-' }}</dd>
                  </div>
                </dl>
              </section>

              <section>
                <h3 class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800">Alasan dan catatan</h3>
                <div class="space-y-3 text-sm">
                  <div>
                    <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">Alasan pengadaan</p>
                    <p class="border border-gray-200 bg-white p-3 leading-relaxed text-gray-700">{{ selectedRequest.alasan || '-' }}</p>
                  </div>
                  <div>
                    <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">Catatan pemohon</p>
                    <p class="border border-gray-200 bg-white p-3 leading-relaxed text-gray-700">{{ selectedRequest.catatan || '-' }}</p>
                  </div>
                </div>
              </section>

              <section>
                <h3 class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800">Dokumen permohonan</h3>
                <div class="space-y-2 text-sm">
                  <a v-if="selectedRequest.surat_permintaan_pembelian_url" :href="selectedRequest.surat_permintaan_pembelian_url" target="_blank" rel="noreferrer" class="flex items-center justify-between gap-3 border border-gray-200 bg-white p-3 text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F]/5">
                    <span><span class="block text-[10px] font-bold uppercase tracking-wider text-gray-500">Surat Permintaan Pembelian</span><span class="mt-1 block font-mono text-xs">{{ selectedRequest.nomor_surat_permintaan_pembelian }}</span></span>
                    <span class="text-xs font-bold">Buka ↗</span>
                  </a>
                  <a v-if="selectedRequest.lampiran_url" :href="selectedRequest.lampiran_url" target="_blank" rel="noreferrer" class="flex items-center justify-between gap-3 border border-gray-200 bg-white p-3 text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F]/5">
                    <span><span class="block text-[10px] font-bold uppercase tracking-wider text-gray-500">Lampiran pendukung</span><span class="mt-1 block text-xs">{{ selectedRequest.lampiran_file }}</span></span>
                    <span class="text-xs font-bold">Buka ↗</span>
                  </a>
                  <p v-if="!selectedRequest.surat_permintaan_pembelian_url && !selectedRequest.lampiran_url" class="border border-dashed border-gray-200 bg-white p-3 text-xs text-gray-500">Dokumen belum dilampirkan.</p>
                </div>
              </section>
            </div>

            <div class="space-y-6 p-4 md:p-6">
              <section class="border border-purple-100 bg-purple-50 p-4">
                <div class="flex items-start gap-3">
                  <div class="flex h-8 w-8 shrink-0 items-center justify-center bg-purple-100 text-purple-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                  </div>
                  <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-purple-700">Approval yang diperlukan</p>
                    <p class="mt-1 text-sm font-bold text-purple-950">Logistik → Kepala Biro 2 → WR2</p>
                    <p class="mt-1 text-xs leading-relaxed text-purple-800">Estimasi {{ selectedRequest.anggaran }} melewati ambang Rp100 juta, sehingga keputusan Anda menjadi tahap final sebelum proses pembelian.</p>
                  </div>
                </div>
              </section>

              <section>
                <h3 class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800">Daftar barang dan spesifikasi</h3>
                <div v-if="selectedDetails.length" class="space-y-3">
                  <article v-for="detail in selectedDetails" :key="detail.detail_id" class="border border-gray-200 bg-white p-3">
                    <div class="flex items-start justify-between gap-3">
                      <div>
                        <p class="font-bold text-gray-800">{{ detail.nama_barang }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ detail.jumlah }} {{ detail.satuan || 'Unit' }} · {{ formatCurrency(detail.harga_satuan) }}/unit</p>
                      </div>
                      <p class="shrink-0 text-sm font-bold text-gray-900">{{ formatCurrency(detail.subtotal) }}</p>
                    </div>
                    <p v-if="detail.spesifikasi" class="mt-3 border-t border-gray-100 pt-3 text-xs leading-relaxed text-gray-600">{{ detail.spesifikasi }}</p>
                    <p v-if="detail.catatan" class="mt-2 text-xs text-gray-500">Catatan: {{ detail.catatan }}</p>
                  </article>
                </div>
                <p v-else class="border border-dashed border-gray-200 px-3 py-4 text-xs text-gray-500">Detail barang belum tersedia.</p>
              </section>

              <section>
                <h3 class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800">Ringkasan anggaran</h3>
                <div class="grid grid-cols-2 gap-3">
                  <div class="border border-gray-200 bg-gray-50 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Estimasi permintaan</p>
                    <p class="mt-1 text-lg font-bold text-gray-900">{{ selectedRequest.anggaran }}</p>
                  </div>
                  <div class="border border-purple-100 bg-purple-50 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-purple-700">Ambang WR2</p>
                    <p class="mt-1 text-lg font-bold text-purple-900">Rp100 juta</p>
                  </div>
                </div>
              </section>

              <section>
                <h3 class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800">Riwayat persetujuan</h3>
                <div v-if="selectedApprovals.length" class="space-y-3 border-l-2 border-gray-100 pl-4">
                  <article v-for="approval in selectedApprovals" :key="approval.approval_id" class="relative">
                    <div class="absolute -left-[23px] top-1 h-3 w-3 rounded-full border-2 border-white" :class="approval.status === 'disetujui' ? 'bg-[#2F6B3F]' : 'bg-gray-400'"></div>
                    <p class="text-xs font-bold text-gray-800">{{ approval.level_label }}</p>
                    <p class="mt-0.5 text-xs text-gray-500">{{ approvalStatusLabel(approval.status) }} · {{ formatDateTime(approval.diputuskan_pada) }}</p>
                    <p v-if="approval.catatan" class="mt-1 text-xs leading-relaxed text-gray-600">“{{ approval.catatan }}”</p>
                  </article>
                </div>
                <p v-else class="text-xs text-gray-500">Riwayat persetujuan belum tersedia.</p>
              </section>

              <section v-if="canDecideSelected">
                <h3 class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800">Keputusan Wakil Rektor 2</h3>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-500" for="wr2-decision-note">Catatan keputusan</label>
                <textarea id="wr2-decision-note" v-model="decisionNote" rows="4" class="mt-1.5 w-full border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white" placeholder="Tambahkan catatan untuk Biro 2 atau Unit Pemohon..."></textarea>
              </section>
            </div>
          </div>
        </div>

        <footer class="flex shrink-0 flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between md:p-5">
          <button type="button" class="border border-transparent px-4 py-2 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-200" @click="closeModal">Tutup</button>
          <div v-if="canDecideSelected" class="flex flex-wrap justify-end gap-2">
            <button type="button" :disabled="deciding" class="border border-rose-200 bg-white px-4 py-2 text-xs font-bold text-rose-600 transition-colors hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-60" @click="handleDecision('tolak')">Tolak</button>
            <button type="button" :disabled="deciding" class="border border-amber-200 bg-white px-4 py-2 text-xs font-bold text-amber-700 transition-colors hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-60" @click="handleDecision('revisi')">Minta revisi</button>
            <button type="button" :disabled="deciding" class="border border-[#2F6B3F] bg-[#2F6B3F] px-5 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-60" @click="handleDecision('approve')">{{ deciding ? 'Menyimpan...' : 'Setujui final' }}</button>
          </div>
          <p v-else class="text-xs text-gray-500">Permintaan ini sudah tidak berada di antrean keputusan WR2.</p>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import AppPagination from '../../components/common/AppPagination.vue'
import { useAlert } from '../../composables/useAlert'
import { useIncomingRequestStore, type IncomingRequest } from '../../stores/incoming-request.store'

type Decision = 'approve' | 'tolak' | 'revisi'

const store = useIncomingRequestStore()
const { items, meta, loading, deciding, error } = storeToRefs(store)
const { showConfirm, showConfirmInput, showSuccess, showError } = useAlert()

const searchQuery = ref('')
const filterUnit = ref('')
const filterPriority = ref('')
const currentPage = ref(1)
const requestsPerPage = 10
const selectedRequest = ref<IncomingRequest | null>(null)
const decisionNote = ref('')
const detailLoading = ref(false)
const detailError = ref('')
let detailSequence = 0
let filterTimer: number | undefined
let refreshTimer: number | undefined

const requests = computed(() => items.value)
const unitOptions = computed(() => meta.value?.filters.units ?? [])
const selectedDetails = computed(() => selectedRequest.value?.detail_barang ?? [])
const selectedApprovals = computed(() => [...(selectedRequest.value?.approval ?? [])].sort((left, right) => left.level - right.level))
const canDecideSelected = computed(() => selectedRequest.value?.can_decide === true && selectedRequest.value?.decision_role === 'wakil_rektor_2' && selectedRequest.value?.status_code === 'menunggu_approval_wr2')

const pagination = computed(() => {
  const apiPagination = meta.value?.pagination
  if (apiPagination) return apiPagination

  const total = meta.value?.total ?? requests.value.length
  const lastPage = Math.max(1, Math.ceil(total / requestsPerPage))
  const from = total > 0 ? (currentPage.value - 1) * requestsPerPage + 1 : null
  const to = total > 0 ? Math.min(currentPage.value * requestsPerPage, total) : null

  return {
    current_page: currentPage.value,
    per_page: requestsPerPage,
    total,
    last_page: lastPage,
    from,
    to,
  }
})

const currentFilters = (page = currentPage.value) => ({
  scope: 'approval_wr2' as const,
  status: 'menunggu_approval_wr2',
  q: searchQuery.value.trim(),
  unit: filterUnit.value,
  prioritas: filterPriority.value,
  page,
  limit: requestsPerPage,
})

const fetchData = async (showFailure = false, page = currentPage.value): Promise<void> => {
  currentPage.value = page
  const loaded = await store.fetchAll(currentFilters(page))

  if (!loaded) {
    if (showFailure) {
      await showError('Data gagal dimuat', error.value || 'Antrean approval WR2 gagal dimuat.')
    }
    return
  }

  currentPage.value = meta.value?.pagination?.current_page ?? page
}

const refreshData = (): void => {
  void fetchData(true, currentPage.value)
}

const resetFilters = (): void => {
  searchQuery.value = ''
  filterUnit.value = ''
  filterPriority.value = ''
  currentPage.value = 1
}

const scheduleFilterReload = (): void => {
  if (filterTimer !== undefined) window.clearTimeout(filterTimer)
  filterTimer = window.setTimeout(() => {
    void fetchData(false, 1)
  }, 300)
}

watch([searchQuery, filterUnit, filterPriority], scheduleFilterReload)

onMounted(() => {
  void fetchData(false, 1)
  refreshTimer = window.setInterval(() => {
    void fetchData(false, currentPage.value)
  }, 30000)
})

onBeforeUnmount(() => {
  if (filterTimer !== undefined) window.clearTimeout(filterTimer)
  if (refreshTimer !== undefined) window.clearInterval(refreshTimer)
  document.body.style.overflow = ''
})

const handlePageChange = (page: number): void => {
  void fetchData(false, page)
}

const openDetail = async (request: IncomingRequest): Promise<void> => {
  const sequence = ++detailSequence
  selectedRequest.value = request
  decisionNote.value = ''
  detailLoading.value = true
  detailError.value = ''
  document.body.style.overflow = 'hidden'

  const detail = await store.fetchDetail(request.permohonan_id)
  if (sequence !== detailSequence) return

  if (detail) {
    selectedRequest.value = detail
  } else {
    detailError.value = error.value || 'Detail permohonan gagal dimuat.'
  }

  detailLoading.value = false
}

const closeModal = (): void => {
  detailSequence += 1
  selectedRequest.value = null
  decisionNote.value = ''
  detailLoading.value = false
  detailError.value = ''
  document.body.style.overflow = ''
}

const handleDecision = async (decision: Decision): Promise<void> => {
  const request = selectedRequest.value
  if (!request || !canDecideSelected.value || deciding.value) return

  let note = decisionNote.value.trim()

  if (decision === 'approve') {
    const confirmed = await showConfirm({
      title: 'Setujui approval final?',
      message: `Permintaan ${request.id} akan disetujui sebagai keputusan final dan diteruskan ke proses pembelian.`,
      confirmText: 'Ya, setujui',
      cancelText: 'Batal',
      confirmButtonClass: 'bg-[#2F6B3F] text-white hover:bg-[#245230] focus:ring-[#2F6B3F]',
    })
    if (!confirmed) return
  } else {
    const result = await showConfirmInput({
      title: decision === 'tolak' ? 'Tolak permintaan?' : 'Minta revisi permintaan?',
      message: decision === 'tolak'
        ? `Permintaan ${request.id} akan ditolak. Alasan wajib dicatat untuk Unit Pemohon.`
        : `Unit Pemohon akan diminta memperbaiki permintaan ${request.id}.`,
      confirmText: decision === 'tolak' ? 'Ya, tolak' : 'Kirim permintaan revisi',
      cancelText: 'Batal',
      confirmButtonClass: decision === 'tolak'
        ? 'bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-600'
        : 'bg-amber-500 text-white hover:bg-amber-600 focus:ring-amber-500',
      inputLabel: decision === 'tolak' ? 'Alasan penolakan' : 'Catatan revisi',
      inputPlaceholder: 'Tuliskan catatan secara jelas...',
      inputRequired: true,
      inputValue: note,
    })
    if (!result.confirmed) return
    note = result.value
  }

  const decided = await store.decide(request.permohonan_id, decision, note)
  if (!decided) {
    await showError('Keputusan gagal disimpan', error.value || `Keputusan untuk ${request.id} gagal diproses.`)
    return
  }

  await fetchData(false, currentPage.value)
  closeModal()
  await showSuccess('Keputusan berhasil disimpan', `${request.id} berhasil diproses.`)
}

const formatDate = (value: string | null | undefined): string => {
  if (!value) return '-'
  const date = new Date(value.length === 10 ? `${value}T00:00:00` : value)
  if (Number.isNaN(date.getTime())) return '-'
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' }).format(date)
}

const formatDateTime = (value: string | null | undefined): string => {
  if (!value) return '-'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '-'
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date)
}

const formatCurrency = (value: number): string => `Rp ${new Intl.NumberFormat('id-ID').format(value || 0)}`

const approvalDate = (request: IncomingRequest): string => {
  const approval = request.approval.find((item) => item.level === 1)
  return approval?.diputuskan_pada ? formatDateTime(approval.diputuskan_pada) : '-'
}

const approvalStatusLabel = (status: string): string => {
  return {
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    revisi: 'Revisi diminta',
  }[status] || status
}
</script>
