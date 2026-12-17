<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
          Kelola Permohonan & Approval Pengadaan
        </p>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-5">
        <!-- PROCUREMENT ANNOUNCEMENTS -->
        <section
          aria-label="Pengumuman pengadaan"
          class="overflow-hidden border border-[#dbe8dd] bg-[#f7faf7] shadow-sm app-card"
        >
          <div class="border-b border-gray-100 px-6 py-4 app-card-header">
            <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
              Pengumuman
            </h3>
          </div>

          <div class="p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3" role="list">
              <article
                v-for="announcement in announcements"
                :key="announcement.title"
                class="flex min-h-24 flex-col justify-center border border-[#dbe8dd] bg-white/80 px-4 py-4"
                role="listitem"
              >
                <p class="text-center text-[10px] font-bold uppercase tracking-[0.14em] text-[#2F6B3F]">
                  {{ announcement.title }}
                </p>
                <p class="mt-2 text-center text-base font-bold uppercase tracking-widest text-gray-400">
                  {{ announcement.value }}
                </p>
                <p class="mt-1 text-center text-xs font-bold uppercase tracking-widest text-gray-400">
                  {{ announcement.description }}
                </p>
              </article>
            </div>
          </div>
        </section>

        <!-- URGENT HORIZONTAL SUMMARY -->
        <section class="bg-white border border-gray-200 shadow-sm overflow-hidden app-card">
          <div
            class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 app-card-header"
          >
            <div class="flex items-center gap-3 min-w-0">
              <div
                class="w-9 h-9 bg-rose-50 text-rose-500 flex items-center justify-center shrink-0"
              >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                  />
                </svg>
              </div>
              <div class="min-w-0">
                <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
                  Permohonan Mendesak
                </h2>
                <p class="text-[11px] text-gray-400 mt-1">
                  {{ urgentItems.length }} permohonan perlu perhatian
                </p>
              </div>
            </div>
            <a
              href="#"
              class="self-start sm:self-auto app-button app-button--secondary app-button--small"
              >Lihat Semua</a
            >
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-px bg-gray-100">
            <div
              v-for="(urgent, index) in urgentSlots"
              :key="urgent ? urgent.id : `urgent-placeholder-${index}`"
              class="bg-white p-4 min-w-0 min-h-[126px] hover:bg-gray-50/50 transition-colors"
            >
              <template v-if="urgent">
                <p
                  class="font-bold text-sm text-gray-800 leading-snug min-h-[2.5rem]"
                  :title="urgent.barang"
                >
                  {{ urgent.barang }}
                </p>
                <p class="text-xs text-gray-500 mt-1 min-h-4" :title="urgent.unit">
                  {{ urgent.unit }}
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                  <span
                    class="status-badge status-badge--red shrink-0"
                    >{{ urgent.sla }}</span
                  >
                  <span
                    class="text-[10px] text-gray-400 font-bold uppercase leading-tight break-words"
                    :title="urgent.stage"
                    >{{ urgent.stage }}</span
                  >
                </div>
              </template>
              <div
                v-else
                class="flex min-h-[94px] items-center justify-center text-2xl font-bold text-black-300"
              >
                -
              </div>
            </div>
          </div>
        </section>

        <!-- FILTER & MAIN TABLE -->
        <section class="border border-gray-200 bg-white app-card overflow-hidden">
          <div class="border-b border-gray-100 px-6 py-4 app-card-header">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
              <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
                Pengajuan Masuk
              </h3>
              <div class="flex gap-2" role="group" aria-label="Urutkan berdasarkan tanggal pengajuan">
                <button
                  v-for="option in sortOptions"
                  :key="option.value"
                  type="button"
                  :aria-pressed="sortOrder === option.value"
                  :class="[
                    'px-3 py-1.5 text-[11px] font-bold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-1',
                    sortOrder === option.value
                      ? 'border border-[#2F6B3F] bg-[#2F6B3F] text-white'
                      : 'border border-gray-200 bg-white text-gray-600 hover:border-[#8BBC97] hover:text-[#2F6B3F]',
                  ]"
                  @click="sortOrder = option.value"
                >
                  {{ option.label }}
                </button>
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3">
              <div class="md:col-span-2 relative">
                <input
                  v-model="searchQuery"
                  type="text"
                  placeholder="Cari ID Pengajuan atau Barang..."
                  class="app-filter-input w-full app-filter-input--icon"
                />
                <svg
                  class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                  />
                </svg>
              </div>
              <div>
                <AppFilterSelect
                  v-model="filterStatus"
                  label="Filter status"
                  class="w-full"
                  :options="[
                    { value: '', label: 'Semua Status' },
                    { value: 'Menunggu Verifikasi', label: 'Menunggu Verifikasi' },
                    { value: 'Pending Kepala Biro', label: 'Pending Kepala Biro' },
                    { value: 'Pending WR2', label: 'Pending WR2' },
                  ]"
                />
              </div>
              <div>
                <AppFilterSelect
                  v-model="filterUnit"
                  label="Filter unit pemohon"
                  class="w-full"
                  :options="[
                    { value: '', label: 'Semua Unit' },
                    ...(unitOptions).map((unit) => ({ value: unit, label: String(unit) })),
                  ]"
                />
              </div>
              <div>
                <AppFilterSelect
                  v-model="filterPriority"
                  label="Filter prioritas"
                  class="w-full"
                  :options="[
                    { value: '', label: 'Semua Prioritas' },
                    { value: 'Tinggi', label: 'Tinggi' },
                    { value: 'Sedang', label: 'Sedang' },
                    { value: 'Rendah', label: 'Rendah' },
                  ]"
                />
              </div>
              <div>
                <button
                  class="w-full app-button app-button--secondary app-filter-reset"
                  @click="resetFilters"
                >
                  Reset Filter
                </button>
              </div>
            </div>
          </div>

          <!-- MAIN TABLE -->
          <div class="overflow-hidden">
            <div class="overflow-x-auto">
              <table
                class="w-full text-left text-sm whitespace-nowrap app-card-table app-card-table--readable"
              >
                <thead>
                  <tr
                    class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                  >
                    <th class="px-5 py-4">ID & Unit</th>
                    <th class="px-5 py-4">Barang Utama</th>
                    <th class="px-5 py-4">Est. Anggaran</th>
                    <th class="px-5 py-4">Prioritas</th>
                    <th class="px-5 py-4">Status & SLA</th>
                    <th class="px-5 py-4 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="app-stagger-rows divide-y divide-gray-50">
                  <tr
                    v-for="req in incomingRequests"
                    :key="req.id"
                    class="hover:bg-gray-50/50 transition-colors"
                  >
                    <td class="px-5 py-4">
                      <p class="font-mono text-gray-500 text-[13px]">{{ req.id }}</p>
                      <p class="font-bold text-gray-800 text-[13px] mt-1">{{ req.unit }}</p>
                      <p class="text-[13px] text-gray-400 mt-0.5">{{ req.tanggal }}</p>
                    </td>
                    <td class="px-5 py-4">
                      <p class="font-bold text-gray-800">{{ req.barang }}</p>
                      <p
                        class="text-[13px] text-gray-500 mt-1 max-w-[200px] truncate"
                        :title="req.alasan"
                      >
                        {{ req.alasan }}
                      </p>
                    </td>
                    <td class="px-5 py-4 font-bold text-gray-700">{{ req.anggaran }}</td>
                    <td class="px-5 py-4">
                      <span
                        :class="priorityClass(req.prioritas)"
                        class="px-2 py-1 text-xs font-bold uppercase tracking-widest border"
                        >{{ req.prioritas }}</span
                      >
                    </td>
                    <td class="px-5 py-4">
                      <p>
                        <span
                          :class="statusClass(req.status)"
                          class="text-xs font-bold px-2 py-1 border uppercase tracking-wider inline-block"
                          >{{ req.status }}</span
                        >
                      </p>
                      <p class="text-[13px] text-gray-500 mt-1">Pending: {{ req.pendingDi }}</p>
                      <p
                        :class="
                          req.slaOverdue ? 'text-rose-600 font-bold' : 'text-amber-600 font-medium'
                        "
                        class="text-[13px] mt-1"
                      >
                        {{ req.sla }}
                      </p>
                    </td>
                    <td class="px-5 py-4">
                      <button
                        class="app-button app-button--secondary app-button--small"
                        @click="openDetail(req)"
                      >
                        Detail
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <AppPagination
              :current-page="pagination.current_page"
              :last-page="pagination.last_page"
              :total="pagination.total"
              :from="pagination.from"
              :to="pagination.to"
              :disabled="loading"
              label="pengajuan"
              @change="handlePageChange"
            />
          </div>
        </section>
      </div>
    </div>

    <!-- DETAIL MODAL -->
    <div
      v-if="selectedRequest"
      class="fixed inset-0 z-50 flex items-start justify-center p-0 md:items-center md:p-6"
      role="dialog"
      aria-modal="true"
      aria-labelledby="incoming-request-detail-title"
      @click.self="closeDetail"
    >
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeDetail"></div>

      <div
        class="relative z-10 flex h-full w-full max-w-6xl flex-col overflow-hidden bg-white shadow-2xl md:h-auto md:max-h-[92vh] md:rounded-sm"
      >
        <!-- Modal Header -->
        <div
          class="flex shrink-0 items-center justify-between border-b border-gray-200 bg-gray-50 px-4 py-4 md:px-6"
        >
          <div class="min-w-0">
            <h2
              id="incoming-request-detail-title"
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
            class="app-icon-button"
            aria-label="Tutup detail permohonan"
            @click="closeDetail"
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
        </div>

        <!-- Modal Body -->
        <div class="flex-1 overflow-y-auto custom-scrollbar">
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
            <!-- Left Column: Request Information -->
            <div class="space-y-6 border-gray-200 bg-gray-50/50 p-4 md:border-r md:p-6">
              <template v-if="!showDecisionHistory">
                <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Informasi Pemohon
                </h3>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Unit Pemohon
                    </dt>
                    <dd class="font-bold text-gray-800">{{ selectedRequest.unit || '-' }}</dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Role Unit Pemohon
                    </dt>
                    <dd class="font-bold text-gray-800">
                      {{ selectedRequest.nama_pengaju || selectedRequest.pengaju || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Tanggal Pengajuan
                    </dt>
                    <dd class="font-bold text-gray-800">
                      {{ formatDate(selectedRequest.tanggal_iso || selectedRequest.tanggal) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Nomor Permohonan
                    </dt>
                    <dd class="font-mono font-bold text-gray-800">{{ selectedRequest.id }}</dd>
                  </div>
                </dl>
                </section>

                <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Informasi Permintaan
                </h3>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                  <div class="sm:col-span-2">
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Nomor TOR / Kas Bon / Permintaan
                    </dt>
                    <dd class="font-bold text-gray-800">
                      {{ selectedRequest.nomor_tor_kas_bon_permintaan || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Tanggal TOR / Kas Bon / Permintaan
                    </dt>
                    <dd class="font-bold text-gray-800">
                      {{ formatDate(selectedRequest.tanggal_tor_kas_bon_permintaan) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Kode Budget / COA
                    </dt>
                    <dd class="font-mono font-bold text-gray-800">
                      {{ selectedRequest.kode_budget_coa || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Nama Kegiatan
                    </dt>
                    <dd class="font-bold text-gray-800">
                      {{ selectedRequest.nama_kegiatan || '-' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Tanggal Dibutuhkan
                    </dt>
                    <dd class="font-bold text-gray-800">
                      {{ formatDate(selectedRequest.tanggal_dibutuhkan) }}
                    </dd>
                  </div>
                  <div class="sm:col-span-2">
                    <dt class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Tujuan Pengiriman
                    </dt>
                    <dd class="font-bold text-gray-800">
                      {{ selectedRequest.tujuan_pengiriman || '-' }}
                    </dd>
                  </div>
                </dl>
                </section>

                <section>
                <h3
                  class="mb-3 border-b border-gray-200 pb-2 text-sm font-bold uppercase tracking-wider text-gray-800"
                >
                  Alasan dan Catatan
                </h3>
                <div class="space-y-3 text-sm">
                  <div>
                    <p class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Alasan Pengadaan
                    </p>
                    <p class="border border-gray-200 bg-white p-3 leading-relaxed text-gray-700">
                      {{ selectedRequest.alasan || '-' }}
                    </p>
                  </div>
                  <div>
                    <p class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-500">
                      Catatan Pemohon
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
                  Dokumen Permohonan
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
                      class="app-button app-button--secondary app-button--small"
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
                        {{
                          selectedRequest.lampiran_file
                            ? fileName(selectedRequest.lampiran_file)
                            : 'Tidak ada lampiran'
                        }}
                      </p>
                    </div>
                    <a
                      v-if="selectedRequest.lampiran_url"
                      :href="selectedRequest.lampiran_url"
                      target="_blank"
                      rel="noopener"
                      class="app-button app-button--secondary app-button--small"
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
                  Memuat riwayat pengadaan dan anggaran unit...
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
                          ? 'app-button--primary'
                          : 'app-button--secondary'
                      "
                      class="app-button app-button--small"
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
                            <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                              {{ history.status }}
                            </span>
                          </div>
                          <div class="mt-1 flex items-center justify-between gap-3 text-xs text-gray-500">
                            <span>{{ history.tanggal || '-' }}</span>
                            <span class="font-semibold text-gray-700">{{ history.kategori || 'Lainnya' }}</span>
                          </div>
                        </div>
                      </div>
                      <p v-else class="text-sm text-gray-400">
                        Belum ada pengadaan yang sudah terlaksana untuk unit ini.
                      </p>
                    </div>
                  </div>

                  <div v-else-if="decisionFilter === 'kategori'" class="border border-gray-200 bg-white p-4">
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
                        <span class="text-xs text-gray-500">{{ category.count }} pengadaan</span>
                      </div>
                    </div>
                    <p v-else class="text-sm text-gray-400">
                      Belum ada kategori barang dari pengadaan terlaksana unit ini.
                    </p>
                  </div>

                  <div v-else class="border border-emerald-200 bg-emerald-50 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                      <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-700">
                          Sisa Anggaran {{ decisionBudget?.tahun_anggaran || decisionBudgetYear }}
                        </p>
                        <p class="mt-2 text-xl font-bold text-emerald-800">
                          {{ decisionBudget ? formatCurrency(decisionBudget.sisa_anggaran) : '-' }}
                        </p>
                      </div>
                      <div v-if="decisionBudget" class="text-right text-xs text-emerald-700">
                        <p>Total: {{ formatCurrency(decisionBudget.total_anggaran) }}</p>
                        <p class="mt-1">Terpakai: {{ formatCurrency(decisionBudget.realisasi_pembelian) }}</p>
                      </div>
                    </div>
                    <div v-if="decisionBudget" class="mt-3 h-1.5 overflow-hidden bg-emerald-100">
                      <div
                        class="app-bar-grow-x h-full bg-emerald-600 transition-all"
                        :style="{ width: `${decisionBudgetUsage}%` }"
                      ></div>
                    </div>
                    <p v-else class="mt-2 text-xs text-emerald-700">
                      Data anggaran unit untuk tahun berjalan belum tersedia.
                    </p>
                  </div>
                </template>
              </section>
            </div>

            <!-- Right Column: Status, Items, and Approval History -->
            <div class="space-y-6 bg-white p-4 md:p-6">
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
                        {{ approval.status || '-' }}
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
                  class="w-full app-button app-button--secondary"
                  :disabled="decisionContextLoading"
                  :aria-pressed="showDecisionHistory"
                  @click="toggleDecisionHistory"
                >
                  <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                  </svg>
                  {{ showDecisionHistory ? 'Kembali ke Detail Permohonan' : 'Lihat Riwayat' }}
                </button>
              </section>
            </div>
          </div>
        </div>

        <!-- Modal Footer -->
        <div
          class="flex shrink-0 flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between md:p-5"
        >
          <button
            type="button"
            class="app-button app-button--secondary"
            @click="closeDetail"
          >
            Tutup
          </button>
          <div v-if="selectedRequest.can_decide" class="flex flex-wrap justify-end gap-2">
            <button
              type="button"
              :disabled="detailLoading || deciding"
              class="app-button app-button--danger"
              @click="handleAction('Tolak', selectedRequest)"
            >
              Tolak
            </button>
            <button
              type="button"
              :disabled="detailLoading || deciding"
              class="app-button app-button--warning"
              @click="handleAction('Revisi', selectedRequest)"
            >
              Minta revisi
            </button>
            <button
              type="button"
              :disabled="detailLoading || deciding"
              class="app-button app-button--primary"
              @click="handleAction('Approve', selectedRequest)"
            >
              {{ deciding ? 'Menyimpan...' : 'Setujui' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup>
import AppFilterSelect from '@/components/common/AppFilterSelect.vue'
import { statusBadgeClass } from '@/utils/statusStyle'

import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute } from 'vue-router'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import AppPagination from '../../components/common/AppPagination.vue'
import { useAlert } from '../../composables/useAlert'
import { useDelayedFlag } from '../../composables/useDelayedFlag'
import { getJson } from '../../services/api'
import { useIncomingRequestStore } from '../../stores/incoming-request.store'

const store = useIncomingRequestStore()
const route = useRoute()
const { items, meta, loading, deciding, error } = storeToRefs(store)
const { showConfirm, showConfirmInput, showSuccess, showError } = useAlert()
const searchQuery = ref('')
const filterStatus = ref('')
const filterUnit = ref('')
const filterPriority = ref('')
// Urutan tanggal di dalam tiap kelompok status (default: terlama dulu).
const sortOrder = ref('terlama')
const sortOptions = [
  { value: 'terlama', label: 'Terlama' },
  { value: 'terbaru', label: 'Terbaru' },
]
const unitOptions = computed(() => meta.value?.filters.units ?? [])
const currentPage = ref(1)
const requestsPerPage = 10
const selectedRequest = ref(null)
const detailLoading = ref(false)
// The modal already shows the row's data; only mention the refresh if it is slow.
const showDetailLoading = useDelayedFlag(detailLoading)
const detailError = ref('')
const showDecisionHistory = ref(false)
const decisionFilter = ref('pengadaan')
const decisionHistoryRows = ref([])
const decisionBudget = ref(null)
const decisionContextLoading = ref(false)
const decisionContextError = ref('')
const decisionContextFor = ref(null)
const decisionBudgetYear = new Date().getFullYear()
const decisionFilterOptions = [
  { value: 'pengadaan', label: 'Pengadaan Terlaksana' },
  { value: 'kategori', label: 'Kategori Barang' },
  { value: 'anggaran', label: 'Sisa Anggaran' },
]
const completedProcurementStatuses = new Set(['selesai', 'arsip'])
let detailSequence = 0
let focusedRequestId = null
let decisionContextSequence = 0
let filterTimer = null

const currentFilters = (page = currentPage.value) => ({
  q: searchQuery.value.trim(),
  status: filterStatus.value,
  unit: filterUnit.value,
  prioritas: filterPriority.value,
  urutan: sortOrder.value,
  page,
  limit: requestsPerPage,
})

const fetchData = async (showFailure = false, page = currentPage.value) => {
  currentPage.value = page
  const loaded = await store.fetchAll(currentFilters(page))
  if (!loaded && showFailure) {
    await showError('Data Gagal Dimuat', error.value || 'Data pengajuan masuk gagal dimuat.')
  }
}

const resetFilters = () => {
  searchQuery.value = ''
  filterStatus.value = ''
  filterUnit.value = ''
  filterPriority.value = ''
  currentPage.value = 1
}

const normaliseLookupValue = (value) => String(value ?? '').trim().toLowerCase()
const normaliseStatusValue = (value) => normaliseLookupValue(value).replace(/\s+/g, '_')

const decisionHistorySummary = computed(() => ({
  total: decisionHistoryRows.value.length,
  totalValue: decisionHistoryRows.value.reduce(
    (total, item) => total + Number(item.anggaran_value || 0),
    0,
  ),
}))

const decisionCategories = computed(() => {
  const grouped = new Map()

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
const decisionBudgetUsage = computed(() =>
  Math.min(100, Math.max(0, Number(decisionBudget.value?.persentase_penggunaan ?? 0))),
)

const resetDecisionContext = () => {
  decisionContextSequence += 1
  showDecisionHistory.value = false
  decisionFilter.value = 'pengadaan'
  decisionHistoryRows.value = []
  decisionBudget.value = null
  decisionContextLoading.value = false
  decisionContextError.value = ''
  decisionContextFor.value = null
}

const loadDecisionContext = async () => {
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
    const [historyResponse, budgetResponse] = await Promise.all([
      getJson(`/api/v1/riwayat-pengadaan?${historyQuery.toString()}`),
      getJson(`/api/v1/anggaran?tahun=${decisionBudgetYear}`),
    ])

    if (sequence !== decisionContextSequence) return

    const historyRows = Array.isArray(historyResponse?.data) ? historyResponse.data : []
    const budgets = Array.isArray(budgetResponse?.data) ? budgetResponse.data : []
    const normalisedUnit = normaliseLookupValue(unit)

    decisionHistoryRows.value = historyRows.filter((item) => {
      const itemStatus = normaliseStatusValue(item.status_code || item.status)

      return (
        normaliseLookupValue(item.unit) === normalisedUnit &&
        completedProcurementStatuses.has(itemStatus)
      )
    })
    decisionBudget.value =
      budgets.find((item) => normaliseLookupValue(item.nama_unit) === normalisedUnit) || null
    decisionContextFor.value = request.permohonan_id
  } catch (cause) {
    if (sequence !== decisionContextSequence) return

    decisionContextError.value =
      cause instanceof Error ? cause.message : 'Riwayat unit dan anggaran gagal dimuat.'
  } finally {
    if (sequence === decisionContextSequence) {
      decisionContextLoading.value = false
    }
  }
}

const toggleDecisionHistory = async () => {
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

const loadDetail = async (permohonanId, initialRequest = null) => {
  const sequence = ++detailSequence
  resetDecisionContext()
  selectedRequest.value = initialRequest
  detailLoading.value = true
  detailError.value = ''
  document.body.style.overflow = 'hidden'

  const detail = await store.fetchDetail(permohonanId)

  if (sequence !== detailSequence) return

  if (detail) {
    selectedRequest.value = detail
  } else {
    detailError.value = error.value || 'Detail pengajuan gagal dimuat.'
  }

  detailLoading.value = false
}

const openDetail = (request) => loadDetail(request.permohonan_id, request)

const openDetailFromRoute = async (rawRequestId) => {
  const queryValue = Array.isArray(rawRequestId) ? rawRequestId[0] : rawRequestId
  const requestId = Number(queryValue)

  if (!Number.isInteger(requestId) || requestId < 1) return
  if (focusedRequestId === requestId && selectedRequest.value?.permohonan_id === requestId) return

  focusedRequestId = requestId
  await loadDetail(requestId)
}

const closeDetail = () => {
  detailSequence += 1
  resetDecisionContext()
  selectedRequest.value = null
  detailLoading.value = false
  detailError.value = ''
  document.body.style.overflow = ''
}

const handleAction = async (action, req) => {
  if (!req) return

  const decision = action === 'Approve' ? 'approve' : action === 'Revisi' ? 'revisi' : 'tolak'
  const isApproval = decision === 'approve'
  const isRevision = decision === 'revisi'
  let note = ''

  if (isApproval) {
    const confirmed = await showConfirm({
      title: 'Approve Pengajuan?',
      message: `Apakah Anda yakin ingin menyetujui pengajuan ${req.id} untuk ${req.barang}? Tindakan ini akan diproses dan tidak dapat dibatalkan dari halaman ini.`,
      confirmText: 'Ya, Approve',
      cancelText: 'Batal',
      type: 'confirm',
      confirmButtonClass: 'app-button--primary',
    })

    if (!confirmed) return
  } else {
    const result = await showConfirmInput({
      title: isRevision ? 'Minta Revisi Pengajuan?' : 'Tolak Pengajuan?',
      message: isRevision
        ? `Pengajuan ${req.id} akan dikembalikan ke Unit Pemohon untuk diperbaiki, tanpa ditolak.`
        : `Pengajuan ${req.id} untuk ${req.barang} akan ditolak. Masukkan alasan penolakan agar dapat dibaca Unit Pemohon dan tercatat di riwayat pengajuan.`,
      confirmText: isRevision ? 'Kirim Permintaan Revisi' : 'Ya, Tolak',
      cancelText: 'Batal',
      type: 'confirm',
      confirmButtonClass: isRevision
        ? 'app-button--warning'
        : 'app-button--danger',
      inputLabel: isRevision ? 'Catatan revisi' : 'Alasan penolakan',
      inputPlaceholder: isRevision
        ? 'Tuliskan bagian yang perlu diperbaiki secara jelas...'
        : 'Tuliskan alasan penolakan secara jelas...',
      inputRequired: true,
    })

    if (!result.confirmed) return

    note = result.value
  }

  const decided = await store.decide(req.permohonan_id, decision, note)
  if (!decided) {
    await showError('Aksi Gagal', error.value || `${action} gagal diproses untuk ${req.id}.`)
    return
  }

  await fetchData(false, currentPage.value)
  closeDetail()
  await showSuccess('Aksi Berhasil', `${action} berhasil diproses untuk ${req.id}`)
}

const announcements = computed(() => {
  const summary = meta.value?.summary ?? {}

  return [
    {
      title: 'Permohonan Baru',
      value: summary.permohonan_baru ?? 0,
      description: 'Masuk Hari Ini',
    },
    {
      title: 'Menunggu Verifikasi',
      value: summary.menunggu_approval ?? 0,
      description: 'Kepala Biro 2',
    },
    {
      title: 'SLA Mendekati Deadline',
      value: summary.sla_mendekati_deadline ?? 0,
      description: 'Kurang dari 24 Jam',
    },
  ]
})

const incomingRequests = computed(() => items.value)
const urgentItems = computed(() => meta.value?.urgent_items ?? [])
const urgentSlots = computed(() =>
  Array.from({ length: 3 }, (_, index) => urgentItems.value[index] ?? null),
)
const selectedDetails = computed(() => selectedRequest.value?.detail_barang ?? [])
const selectedApprovals = computed(() => selectedRequest.value?.approval ?? [])
const pagination = computed(() => {
  const apiPagination = meta.value?.pagination
  if (apiPagination) return apiPagination

  const total = meta.value?.total ?? items.value.length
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

const handlePageChange = (page) => {
  void fetchData(false, page)
}

watch(
  () => route.query.permohonan_id,
  (requestId) => {
    void openDetailFromRoute(requestId)
  },
  { immediate: true },
)

watch(
  [searchQuery, filterStatus, filterUnit, filterPriority, sortOrder],
  () => {
    currentPage.value = 1
    if (filterTimer !== null) clearTimeout(filterTimer)
    filterTimer = setTimeout(() => fetchData(false, 1), 300)
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  if (filterTimer !== null) clearTimeout(filterTimer)
  document.body.style.overflow = ''
})

const formatDate = (value) => {
  if (!value) return '-'

  const source = String(value)
  const date = new Date(source.length === 10 ? `${source}T00:00:00` : source)

  return Number.isNaN(date.getTime())
    ? '-'
    : new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' }).format(date)
}

const formatDateTime = (value) => {
  if (!value) return '-'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '-'
    : new Intl.DateTimeFormat('id-ID', { dateStyle: 'long', timeStyle: 'short' }).format(date)
}

const formatCurrency = (value) => {
  if (value === null || value === undefined || value === '') return '-'

  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(value))
}

const fileName = (path) => {
  if (!path) return '-'

  return String(path).split(/[\\/]/).pop() || String(path)
}

const approvalClass = (status) => statusBadgeClass(status)

const statusClass = (status) => statusBadgeClass(status)

const priorityClass = (status) => statusBadgeClass(status)
</script>
