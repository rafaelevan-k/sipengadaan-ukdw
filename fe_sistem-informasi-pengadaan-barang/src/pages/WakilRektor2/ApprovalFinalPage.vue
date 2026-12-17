<template>
  <div class="space-y-6">
    <div
      v-if="error"
      class="flex items-start justify-between gap-4 border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700"
    >
      <span>{{ error }}</span>
      <button type="button" class="shrink-0 font-bold underline" @click="refreshData">
        Coba lagi
      </button>
    </div>

    <section class="overflow-hidden border border-gray-200 bg-white shadow-sm" aria-live="polite">
      <header class="border-b border-gray-100 px-5 py-4">
        <div class="flex items-center justify-between gap-3">
          <h2 class="text-xs font-bold uppercase tracking-[0.2em] text-gray-800">
            Permintaan menunggu keputusan
          </h2>
          <span
            v-if="loading && requests.length"
            class="text-[10px] font-bold uppercase tracking-wider text-[#2F6B3F]"
          >
            Memperbarui...
          </span>
        </div>

        <div class="mt-3 flex flex-col gap-2 lg:flex-row lg:items-center">
          <label class="relative block min-w-0 flex-1">
            <span class="sr-only">Cari permintaan</span>
            <svg
              class="absolute left-3 h-4 w-4 text-gray-400 top-1/2 -translate-y-1/2 pointer-events-none"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="m21 21-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
              />
            </svg>
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Cari ID, unit, barang, atau alasan..."
              class="app-filter-input w-full app-filter-input--icon"
            />
          </label>
          <label class="block w-full lg:w-48">
            <span class="sr-only">Unit pemohon</span>
            <AppFilterSelect
              v-model="filterUnit"
              label="Filter unit pemohon"
              class="w-full"
              :options="[
                { value: '', label: 'Semua unit' },
                ...(unitOptions).map((unit) => ({ value: unit, label: String(unit) })),
              ]"
            />
          </label>
          <label class="block w-full lg:w-40">
            <span class="sr-only">Prioritas</span>
            <AppFilterSelect
              v-model="filterPriority"
              label="Filter prioritas"
              class="w-full"
              :options="[
                { value: '', label: 'Semua prioritas' },
                { value: 'tinggi', label: 'Tinggi' },
                { value: 'sedang', label: 'Sedang' },
                { value: 'rendah', label: 'Rendah' },
              ]"
            />
          </label>
          <button
            type="button"
            class="w-full shrink-0 border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-100 lg:w-auto app-filter-reset"
            @click="resetFilters"
          >
            Reset filter
          </button>
        </div>
      </header>

      <div class="overflow-x-auto">
        <table
          v-if="requests.length || (loading && !requests.length)"
          class="w-full min-w-[980px] text-left text-xs"
        >
          <thead>
            <tr
              class="border-b border-gray-100 bg-gray-50 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-500"
            >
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
                <div
                  class="h-3 rounded bg-gray-100"
                  :class="cell === 7 ? 'ml-auto w-16' : 'w-28'"
                ></div>
                <div v-if="cell < 6" class="mt-2 h-2.5 w-20 rounded bg-gray-50"></div>
              </td>
            </tr>
          </tbody>
          <tbody v-else class="app-stagger-rows divide-y divide-gray-50">
            <tr
              v-for="request in requests"
              :key="request.permohonan_id"
              class="align-top transition-colors hover:bg-gray-50/70"
            >
              <td class="px-5 py-4">
                <p class="font-mono text-xs font-bold text-gray-700">{{ request.id }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ formatDateTime(request.tanggal_iso) }}</p>
              </td>
              <td class="max-w-[280px] px-5 py-4">
                <p class="font-bold text-gray-800">{{ request.unit }}</p>
                <p class="mt-1 font-medium text-gray-600">{{ request.barang }}</p>
                <p class="mt-1 truncate text-xs text-gray-400" :title="request.alasan">
                  {{ request.alasan || '-' }}
                </p>
              </td>
              <td class="whitespace-nowrap px-5 py-4">
                <p class="text-sm font-bold text-gray-900">{{ request.anggaran }}</p>
                <p class="mt-1 text-xs text-gray-500">
                  {{ request.detail_barang.length }} jenis · {{ request.qty }}
                </p>
              </td>
              <td class="whitespace-nowrap px-5 py-4">
                <p class="font-medium text-gray-700">{{ approvalDate(request) }}</p>
                <p class="mt-1 text-xs font-bold text-[#2F6B3F]">Disetujui Kepala Biro 2</p>
              </td>
              <td class="whitespace-nowrap px-5 py-4">
                <span
                  class="inline-block border px-2 py-1 text-[10px] font-bold uppercase tracking-wider"
                  :class="
                    request.slaOverdue
                      ? 'border-rose-200 bg-rose-50 text-rose-600'
                      : 'border-amber-200 bg-amber-50 text-amber-600'
                  "
                >
                  {{ request.sla }}
                </span>
              </td>
              <td class="whitespace-nowrap px-5 py-4">
                <span
                  class="inline-block border border-purple-200 bg-purple-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-purple-700"
                >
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
          <div
            class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400"
          >
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="1.7"
                d="M9 12h6m-6 4h4m6-8v8a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2h6l4 4h1a2 2 0 012 2z"
              />
            </svg>
          </div>
          <p class="mt-4 text-sm font-bold text-gray-700">
            Tidak ada permintaan yang perlu diputuskan
          </p>
          <p class="mt-1 max-w-md text-xs text-gray-500">
            Permintaan bernilai di atas Rp100 juta akan muncul di sini setelah approval Kepala Biro
            2.
          </p>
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
      <div
        class="relative flex h-full w-full max-w-6xl flex-col overflow-hidden bg-white shadow-2xl md:h-auto md:max-h-[92vh] md:rounded-sm"
      >
        <header
          class="flex shrink-0 items-center justify-between border-b border-gray-200 bg-gray-50 px-4 py-4 md:px-6"
        >
          <div class="min-w-0">
            <h2
              id="wr2-request-detail-title"
              class="text-lg font-bold uppercase tracking-widest text-gray-800"
            >
              Detail Permohonan Pengadaan
            </h2>
            <p class="mt-1 font-mono text-xs font-bold tracking-wider text-gray-500">
              {{ selectedRequest.id }}
            </p>
          </div>
          <button
            type="button"
            class="rounded-full p-2 text-gray-400 transition-colors hover:bg-rose-50 hover:text-rose-500"
            aria-label="Tutup detail permohonan"
            @click="closeModal"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>
        </header>

        <div class="flex-1 overflow-y-auto">
          <div
            v-if="showDetailLoading"
            class="mx-4 mt-4 border border-blue-100 bg-blue-50 px-3 py-2 text-xs text-blue-700 md:mx-6"
          >
            Memuat detail terbaru dari server...
          </div>
          <div
            v-if="detailError"
            class="mx-4 mt-4 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 md:mx-6"
          >
            {{ detailError }}
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2">
            <div class="space-y-6 border-gray-200 bg-gray-50/60 p-4 md:border-r md:p-6">
              <template v-if="!showDecisionHistory">
              <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Informasi pemohon
                </h3>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Unit pemohon
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">{{ selectedRequest.unit || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Role Unit Pemohon
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ selectedRequest.nama_pengaju || selectedRequest.pengaju || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Tanggal pengajuan
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ formatDate(selectedRequest.tanggal_iso) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Nomor permohonan
                    </dt>
                    <dd class="mt-1 font-mono font-bold text-gray-800">{{ selectedRequest.id }}</dd>
                  </div>
                </dl>
              </section>

              <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Informasi permintaan
                </h3>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                  <div class="sm:col-span-2">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Nomor TOR / Kas Bon / Permintaan
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ selectedRequest.nomor_tor_kas_bon_permintaan || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Tanggal dokumen
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ formatDate(selectedRequest.tanggal_tor_kas_bon_permintaan) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Kode budget / COA
                    </dt>
                    <dd class="mt-1 font-mono font-bold text-gray-800">
                      {{ selectedRequest.kode_budget_coa || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Nama kegiatan
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ selectedRequest.nama_kegiatan || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Tanggal dibutuhkan
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ formatDate(selectedRequest.tanggal_dibutuhkan) }}
                    </dd>
                  </div>
                  <div class="sm:col-span-2">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Tujuan pengiriman
                    </dt>
                    <dd class="mt-1 font-bold text-gray-800">
                      {{ selectedRequest.tujuan_pengiriman || '-' }}
                    </dd>
                  </div>
                </dl>
              </section>

              <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Alasan dan catatan
                </h3>
                <div class="space-y-3 text-sm">
                  <div>
                    <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Alasan pengadaan
                    </p>
                    <p class="border border-gray-200 bg-white p-3 leading-relaxed text-gray-700">
                      {{ selectedRequest.alasan || '-' }}
                    </p>
                  </div>
                  <div>
                    <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                      Catatan pemohon
                    </p>
                    <p class="border border-gray-200 bg-white p-3 leading-relaxed text-gray-700">
                      {{ selectedRequest.catatan || '-' }}
                    </p>
                  </div>
                </div>
              </section>

              <section v-if="selectedRequest.requires_krt_verification">
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Verifikasi Unit KRT
                </h3>
                <div
                  class="border p-3 text-sm"
                  :class="
                    selectedRequest.krt_verification_status === 'terverifikasi_rusak'
                      ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                      : selectedRequest.krt_verification_status === 'tidak_rusak'
                        ? 'border-rose-200 bg-rose-50 text-rose-900'
                        : 'border-amber-200 bg-amber-50 text-amber-900'
                  "
                >
                  <p class="font-bold">
                    {{ selectedRequest.krt_verification_label || 'Menunggu verifikasi Unit KRT' }}
                  </p>
                  <p v-if="selectedRequest.krt_verification_note" class="mt-2 leading-relaxed">
                    Catatan KRT: {{ selectedRequest.krt_verification_note }}
                  </p>
                </div>
              </section>

              <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Dokumen permohonan
                </h3>
                <div class="space-y-3 text-sm">
                  <div
                    class="flex flex-wrap items-center justify-between gap-3 border border-gray-200 bg-white p-3"
                  >
                    <div>
                      <p class="text-xs font-bold uppercase tracking-wider text-gray-500">
                        Surat Permintaan Pembelian
                      </p>
                      <p class="mt-1 font-mono text-xs text-gray-700">
                        {{ selectedRequest.nomor_surat_permintaan_pembelian || '-' }}
                      </p>
                    </div>
                    <a
                      v-if="selectedRequest.surat_permintaan_pembelian_url"
                      :href="selectedRequest.surat_permintaan_pembelian_url"
                      target="_blank"
                      rel="noopener"
                      class="border border-[#2F6B3F] px-3 py-1.5 text-xs font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                    >
                      Lihat Surat
                    </a>
                    <span v-else class="text-xs text-gray-400">Belum tersedia</span>
                  </div>
                  <div
                    class="flex flex-wrap items-center justify-between gap-3 border border-gray-200 bg-white p-3"
                  >
                    <div>
                      <p class="text-xs font-bold uppercase tracking-wider text-gray-500">
                        Lampiran Pendukung
                      </p>
                      <p class="mt-1 break-all text-xs text-gray-700">
                        {{ selectedRequest.lampiran_file || 'Tidak ada lampiran' }}
                      </p>
                    </div>
                    <a
                      v-if="selectedRequest.lampiran_url"
                      :href="selectedRequest.lampiran_url"
                      target="_blank"
                      rel="noopener"
                      class="border border-gray-300 px-3 py-1.5 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-100"
                    >
                      Buka Lampiran
                    </a>
                  </div>
                </div>
              </section>
              </template>

              <section v-else class="space-y-5">
                <div>
                  <h3
                    class="mb-2 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                  >
                    Ringkasan Riwayat Unit
                  </h3>
                  <p class="text-xs leading-relaxed text-gray-500">
                    Informasi pendukung keputusan berdasarkan riwayat pengadaan
                    {{ selectedRequest.unit || 'unit pemohon' }}.
                  </p>
                </div>

                <div
                  v-if="decisionContextLoading"
                  class="border border-blue-100 bg-blue-50 p-4 text-sm text-blue-700"
                >
                  Memuat riwayat pengadaan unit...
                </div>
                <div
                  v-else-if="decisionContextError"
                  class="border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"
                >
                  {{ decisionContextError }}
                </div>
                <template v-else>
                  <div class="flex flex-wrap gap-2 border-b border-gray-200 pb-4">
                    <button
                      v-for="option in decisionFilterOptions"
                      :key="option.value"
                      type="button"
                      :aria-pressed="decisionFilter === option.value"
                      :class="
                        decisionFilter === option.value
                          ? 'border-[#2F6B3F] bg-[#2F6B3F] text-white'
                          : 'border-gray-200 bg-white text-gray-600 hover:border-[#2F6B3F] hover:text-[#2F6B3F]'
                      "
                      class="border px-3 py-2 text-[10px] font-bold uppercase tracking-wider transition-colors"
                      @click="decisionFilter = option.value"
                    >
                      {{ option.label }}
                    </button>
                  </div>

                  <div v-if="decisionFilter === 'pengadaan'" class="space-y-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                      <div class="border border-gray-200 bg-white p-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">
                          Total Pengadaan Terlaksana
                        </p>
                        <p class="mt-2 text-2xl font-bold text-gray-800">
                          {{ decisionHistorySummary.total }}
                        </p>
                        <p class="mt-1 text-xs text-gray-400">hanya pengadaan selesai/arsip</p>
                      </div>
                      <div class="border border-gray-200 bg-white p-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">
                          Nilai Pengadaan
                        </p>
                        <p class="mt-2 text-lg font-bold text-[#2F6B3F]">
                          {{ formatCurrency(decisionHistorySummary.totalValue) }}
                        </p>
                        <p class="mt-1 text-xs text-gray-400">berdasarkan pengadaan terlaksana</p>
                      </div>
                    </div>

                    <div class="border border-gray-200 bg-white p-4">
                      <h4 class="mb-3 text-xs font-bold uppercase tracking-widest text-gray-700">
                        Pengadaan Terakhir
                      </h4>
                      <div v-if="decisionRecentHistory.length" class="space-y-3">
                        <div
                          v-for="history in decisionRecentHistory"
                          :key="history.permohonan_id"
                          class="border-b border-gray-100 pb-3 last:border-b-0 last:pb-0"
                        >
                          <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                              <p class="font-mono text-[10px] text-gray-400">{{ history.id }}</p>
                              <p class="mt-1 truncate text-sm font-semibold text-gray-800">
                                {{ history.barang }}
                              </p>
                            </div>
                            <span
                              class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-emerald-700"
                            >
                              {{ history.status }}
                            </span>
                          </div>
                          <div
                            class="mt-1 flex items-center justify-between gap-3 text-xs text-gray-500"
                          >
                            <span>{{ history.tanggal || '-' }}</span>
                            <span class="font-semibold text-gray-700">
                              {{ history.kategori || 'Lainnya' }}
                            </span>
                          </div>
                        </div>
                      </div>
                      <p v-else class="text-sm text-gray-400">
                        Belum ada pengadaan yang sudah terlaksana untuk unit ini.
                      </p>
                    </div>
                  </div>

                  <div v-else class="border border-gray-200 bg-white p-4">
                    <div class="mb-3 flex items-center justify-between gap-3">
                      <h4 class="text-xs font-bold uppercase tracking-widest text-gray-700">
                        Kategori Barang
                      </h4>
                      <span class="text-[10px] text-gray-400">Pengadaan terlaksana</span>
                    </div>
                    <div v-if="decisionCategories.length" class="space-y-2">
                      <div
                        v-for="category in decisionCategories"
                        :key="category.label"
                        class="flex items-center justify-between gap-3 border-b border-gray-100 pb-2 text-sm last:border-b-0 last:pb-0"
                      >
                        <span class="font-semibold text-gray-700">{{ category.label }}</span>
                        <span class="text-xs text-gray-500">
                          {{ category.count }} pengadaan
                        </span>
                      </div>
                    </div>
                    <p v-else class="text-sm text-gray-400">
                      Belum ada kategori barang dari pengadaan terlaksana unit ini.
                    </p>
                  </div>
                </template>
              </section>
            </div>

            <div class="space-y-6 p-4 md:p-6">
              <section>
                <div
                  class="mb-3 flex items-center justify-between gap-3 border-b border-gray-200 pb-2"
                >
                  <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800">
                    Status Permohonan
                  </h3>
                  <span
                    :class="statusClass(selectedRequest.status)"
                    class="border px-2 py-1 text-[10px] font-bold uppercase tracking-wider"
                  >
                    {{ selectedRequest.status || '-' }}
                  </span>
                </div>
                <dl class="grid grid-cols-2 gap-4 text-sm">
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Prioritas
                    </dt>
                    <dd>
                      <span
                        :class="priorityClass(selectedRequest.prioritas)"
                        class="inline-block border px-2 py-1 text-[10px] font-bold uppercase tracking-widest"
                      >
                        {{ selectedRequest.prioritas || '-' }}
                      </span>
                    </dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Menunggu di
                    </dt>
                    <dd class="font-bold text-gray-800">{{ selectedRequest.pendingDi || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      SLA
                    </dt>
                    <dd
                      :class="
                        selectedRequest.slaOverdue
                          ? 'font-bold text-rose-600'
                          : 'font-bold text-amber-600'
                      "
                    >
                      {{ selectedRequest.sla || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Batas SLA
                    </dt>
                    <dd class="font-bold text-gray-800">
                      {{ formatDate(selectedRequest.sla_deadline) }}
                    </dd>
                  </div>
                  <div class="col-span-2 border-t border-gray-100 pt-3">
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Estimasi Anggaran
                    </dt>
                    <dd class="text-xl font-bold text-[#2F6B3F]">
                      {{
                        selectedRequest.anggaran ||
                        formatCurrency(selectedRequest.estimasi_anggaran)
                      }}
                    </dd>
                  </div>
                </dl>
              </section>

              <section class="border border-purple-100 bg-purple-50 p-4">
                <div class="flex items-start gap-3">
                  <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center bg-purple-100 text-purple-700"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                      />
                    </svg>
                  </div>
                  <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-purple-700">
                      Approval yang diperlukan
                    </p>
                    <p class="mt-1 text-sm font-bold text-purple-950">
                      Logistik → Kepala Biro 2 → WR2
                    </p>
                    <p class="mt-1 text-xs leading-relaxed text-purple-800">
                      Estimasi {{ selectedRequest.anggaran }} melewati ambang Rp100 juta, sehingga
                      keputusan Anda menjadi tahap final sebelum proses pembelian.
                    </p>
                  </div>
                </div>
              </section>

              <section>
                <div
                  class="mb-3 flex items-center justify-between gap-3 border-b border-gray-200 pb-2"
                >
                  <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800">
                    Daftar Barang Permohonan
                  </h3>
                  <span class="text-xs text-gray-400">{{ selectedDetails.length }} item</span>
                </div>
                <div v-if="selectedDetails.length" class="overflow-x-auto border border-gray-200">
                  <table class="min-w-[760px] w-full text-left text-xs">
                    <thead
                      class="bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500"
                    >
                      <tr>
                        <th class="px-3 py-3">Barang</th>
                        <th class="px-3 py-3">Spesifikasi</th>
                        <th class="px-3 py-3">Jumlah</th>
                        <th class="px-3 py-3">Unit Desc</th>
                        <th class="px-3 py-3">Vendor Rekomendasi</th>
                        <th class="px-3 py-3 text-right">Harga Satuan</th>
                        <th class="px-3 py-3 text-right">Subtotal</th>
                      </tr>
                    </thead>
                    <tbody class="app-stagger-rows divide-y divide-gray-100">
                      <tr
                        v-for="detail in selectedDetails"
                        :key="detail.detail_id"
                        class="align-top"
                      >
                        <td class="px-3 py-3 font-bold text-gray-800">
                          {{ detail.nama_barang || '-' }}
                        </td>
                        <td class="max-w-[180px] whitespace-normal px-3 py-3 text-gray-600">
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
                          Total Estimasi
                        </td>
                        <td class="px-3 py-3 text-right font-bold text-[#2F6B3F]">
                          {{
                            selectedRequest.anggaran ||
                            formatCurrency(selectedRequest.estimasi_anggaran)
                          }}
                        </td>
                      </tr>
                    </tfoot>
                  </table>
                </div>
                <p v-else class="border border-gray-200 bg-gray-50 p-4 text-sm text-gray-500">
                  Detail barang belum tersedia.
                </p>
              </section>

              <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Riwayat Persetujuan
                </h3>
                <div v-if="selectedApprovals.length" class="space-y-3">
                  <div
                    v-for="approval in selectedApprovals"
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
                        {{ approvalStatusLabel(approval.status) || '-' }}
                      </span>
                    </div>
                    <p v-if="approval.catatan" class="mt-2 italic text-gray-600">
                      Catatan: {{ approval.catatan }}
                    </p>
                    <p class="mt-2 text-gray-400">
                      Diputuskan: {{ formatDateTime(approval.diputuskan_pada) }}
                    </p>
                  </div>
                </div>
                <p v-else class="border border-gray-200 bg-gray-50 p-4 text-sm text-gray-500">
                  Belum ada riwayat persetujuan.
                </p>
              </section>

              <section class="border-t border-gray-200 pt-4">
                <button
                  type="button"
                  class="flex w-full items-center justify-center gap-2 border border-[#2F6B3F] px-4 py-3 text-xs font-bold uppercase tracking-widest text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="decisionContextLoading"
                  :aria-pressed="showDecisionHistory"
                  @click="toggleDecisionHistory"
                >
                  <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"
                    />
                  </svg>
                  {{ showDecisionHistory ? 'Kembali ke Detail Permohonan' : 'Lihat Riwayat' }}
                </button>
              </section>
            </div>
          </div>
        </div>

        <footer
          class="flex shrink-0 flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between md:p-5"
        >
          <button
            type="button"
            class="border border-transparent px-4 py-2 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-200"
            @click="closeModal"
          >
            Tutup
          </button>
          <div v-if="canDecideSelected" class="flex flex-wrap justify-end gap-2">
            <button
              type="button"
              :disabled="deciding"
              class="border border-rose-200 bg-white px-4 py-2 text-xs font-bold text-rose-600 transition-colors hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-60"
              @click="handleDecision('tolak')"
            >
              Tolak
            </button>
            <button
              type="button"
              :disabled="deciding"
              class="border border-amber-200 bg-white px-4 py-2 text-xs font-bold text-amber-700 transition-colors hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-60"
              @click="handleDecision('revisi')"
            >
              Minta revisi
            </button>
            <button
              type="button"
              :disabled="deciding"
              class="border border-[#2F6B3F] bg-[#2F6B3F] px-5 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-60"
              @click="handleDecision('approve')"
            >
              {{ deciding ? 'Menyimpan...' : 'Setujui final' }}
            </button>
          </div>
          <p v-else class="text-xs text-gray-500">
            Permintaan ini sudah tidak berada di antrean keputusan WR2.
          </p>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import AppFilterSelect from '@/components/common/AppFilterSelect.vue'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import AppPagination from '../../components/common/AppPagination.vue'
import { useAlert } from '../../composables/useAlert'
import { useDelayedFlag } from '../../composables/useDelayedFlag'
import { getJson } from '../../services/api'
import { useIncomingRequestStore, type IncomingRequest } from '../../stores/incoming-request.store'
import type { ProcurementHistoryItem } from '../../stores/riwayatPengadaan.store'

type Decision = 'approve' | 'tolak' | 'revisi'

interface ProcurementHistoryResponse {
  data: ProcurementHistoryItem[]
}

const store = useIncomingRequestStore()
const { items, meta, loading, deciding, error } = storeToRefs(store)
const { showConfirm, showConfirmInput, showSuccess, showError } = useAlert()

const searchQuery = ref('')
const filterUnit = ref('')
const filterPriority = ref('')
const currentPage = ref(1)
const requestsPerPage = 10
const selectedRequest = ref<IncomingRequest | null>(null)
const detailLoading = ref(false)
// The modal already shows the row's data; only mention the refresh if it is slow.
const showDetailLoading = useDelayedFlag(detailLoading)
const detailError = ref('')
const showDecisionHistory = ref(false)
const decisionFilter = ref<'pengadaan' | 'kategori'>('pengadaan')
const decisionHistoryRows = ref<ProcurementHistoryItem[]>([])
const decisionContextLoading = ref(false)
const decisionContextError = ref('')
const decisionContextFor = ref<number | null>(null)
const decisionFilterOptions = [
  { value: 'pengadaan' as const, label: 'Pengadaan Terlaksana' },
  { value: 'kategori' as const, label: 'Kategori Barang' },
]
const completedProcurementStatuses = new Set(['selesai', 'arsip'])
let detailSequence = 0
let decisionContextSequence = 0
let filterTimer: number | undefined
let refreshTimer: number | undefined

const requests = computed(() => items.value)
const unitOptions = computed(() => meta.value?.filters.units ?? [])
const selectedDetails = computed(() => selectedRequest.value?.detail_barang ?? [])
const selectedApprovals = computed(() =>
  [...(selectedRequest.value?.approval ?? [])].sort((left, right) => left.level - right.level),
)
const canDecideSelected = computed(
  () =>
    selectedRequest.value?.can_decide === true &&
    selectedRequest.value?.decision_role === 'wakil_rektor_2' &&
    selectedRequest.value?.status_code === 'menunggu_approval_wr2',
)
const decisionHistorySummary = computed(() => ({
  total: decisionHistoryRows.value.length,
  totalValue: decisionHistoryRows.value.reduce(
    (total, item) => total + Number(item.anggaran_value || 0),
    0,
  ),
}))
const decisionCategories = computed(() => {
  const grouped = new Map<string, { label: string; count: number }>()

  decisionHistoryRows.value.forEach((item) => {
    const label = String(item.kategori || 'Lainnya').trim() || 'Lainnya'
    const current = grouped.get(label) || { label, count: 0 }
    current.count += 1
    grouped.set(label, current)
  })

  return [...grouped.values()].sort(
    (left, right) => right.count - left.count || left.label.localeCompare(right.label, 'id'),
  )
})
const decisionRecentHistory = computed(() => decisionHistoryRows.value.slice(0, 3))

const normaliseLookupValue = (value: unknown): string => String(value ?? '').trim().toLowerCase()
const normaliseStatusValue = (value: unknown): string =>
  normaliseLookupValue(value).replace(/\s+/g, '_')

const resetDecisionContext = (): void => {
  decisionContextSequence += 1
  showDecisionHistory.value = false
  decisionFilter.value = 'pengadaan'
  decisionHistoryRows.value = []
  decisionContextLoading.value = false
  decisionContextError.value = ''
  decisionContextFor.value = null
}

const loadDecisionContext = async (): Promise<void> => {
  const request = selectedRequest.value
  const unit = String(request?.unit || '').trim()

  if (!request || !unit || unit === '-') {
    decisionContextError.value = 'Unit pemohon tidak tersedia untuk memuat riwayat.'
    return
  }

  const sequence = ++decisionContextSequence
  decisionContextLoading.value = true
  decisionContextError.value = ''

  try {
    const historyQuery = new URLSearchParams({ q: unit, per_page: '100' })
    const response = await getJson<ProcurementHistoryResponse>(
      '/api/v1/riwayat-pengadaan?' + historyQuery.toString(),
    )

    if (sequence !== decisionContextSequence) return

    const normalisedUnit = normaliseLookupValue(unit)
    decisionHistoryRows.value = (response.data || []).filter((item) => {
      const itemStatus = normaliseStatusValue(item.status_code || item.status)

      return (
        normaliseLookupValue(item.unit) === normalisedUnit &&
        completedProcurementStatuses.has(itemStatus)
      )
    })
    decisionContextFor.value = request.permohonan_id
  } catch (cause) {
    if (sequence !== decisionContextSequence) return

    decisionContextError.value =
      cause instanceof Error ? cause.message : 'Riwayat pengadaan unit gagal dimuat.'
  } finally {
    if (sequence === decisionContextSequence) {
      decisionContextLoading.value = false
    }
  }
}

const toggleDecisionHistory = async (): Promise<void> => {
  if (showDecisionHistory.value) {
    showDecisionHistory.value = false
    return
  }

  showDecisionHistory.value = true

  if (decisionContextLoading.value) return

  if (decisionContextFor.value !== selectedRequest.value?.permohonan_id) {
    await loadDecisionContext()
  }
}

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
  resetDecisionContext()
  selectedRequest.value = request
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
  resetDecisionContext()
  selectedRequest.value = null
  detailLoading.value = false
  detailError.value = ''
  document.body.style.overflow = ''
}

const handleDecision = async (decision: Decision): Promise<void> => {
  const request = selectedRequest.value
  if (!request || !canDecideSelected.value || deciding.value) return

  let note = ''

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
      message:
        decision === 'tolak'
          ? `Permintaan ${request.id} akan ditolak. Alasan wajib dicatat untuk Unit Pemohon.`
          : `Unit Pemohon akan diminta memperbaiki permintaan ${request.id}.`,
      confirmText: decision === 'tolak' ? 'Ya, tolak' : 'Kirim permintaan revisi',
      cancelText: 'Batal',
      confirmButtonClass:
        decision === 'tolak'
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
    await showError(
      'Keputusan gagal disimpan',
      error.value || `Keputusan untuk ${request.id} gagal diproses.`,
    )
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

const formatCurrency = (value: number): string =>
  `Rp ${new Intl.NumberFormat('id-ID').format(value || 0)}`

const approvalDate = (request: IncomingRequest): string => {
  const approval = request.approval.find((item) => item.level === 1)
  return approval?.diputuskan_pada ? formatDateTime(approval.diputuskan_pada) : '-'
}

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

const statusClass = (status: string | null | undefined): string =>
  ({
    'Menunggu Verifikasi': 'bg-amber-50 text-amber-800 border-amber-200',
    'Pending Kepala Biro': 'bg-orange-50 text-orange-800 border-orange-200',
    'Pending WR2': 'bg-purple-50 text-purple-800 border-purple-200',
    'Menunggu Approval WR2': 'bg-purple-50 text-purple-800 border-purple-200',
    'Revisi Unit Pemohon': 'bg-yellow-50 text-yellow-800 border-yellow-200',
    Disetujui: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    Ditolak: 'bg-rose-50 text-rose-800 border-rose-200',
  })[status || ''] || 'bg-gray-50 text-gray-600 border-gray-200'

const priorityClass = (priority: string | null | undefined): string =>
  ({
    Tinggi: 'bg-rose-50 text-rose-700 border-rose-200',
    Sedang: 'bg-amber-50 text-amber-700 border-amber-200',
    Rendah: 'bg-emerald-50 text-emerald-700 border-emerald-200',
  })[priority || ''] || 'bg-gray-50 text-gray-500 border-gray-200'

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
</script>
