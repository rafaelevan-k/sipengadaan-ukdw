<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Riwayat Pembayaran</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Arsip pembayaran invoice, DP, dan pelunasan pengadaan barang.
            </p>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-5">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  Total Pembayaran
                </p>
                <p class="text-xs text-gray-400 mt-0.5">Seluruh transaksi tercatat</p>
              </div>
              <div class="bg-blue-50 w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5 text-blue-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  totalPembayaran
                }}</span>
              </div>
            </div>
          </div>
          <div
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  Total Nominal
                </p>
                <p class="text-xs text-gray-400 mt-0.5">Nilai yang sudah diproses</p>
              </div>
              <div class="bg-[#2F6B3F]/10 w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5 text-[#2F6B3F]"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  totalNominal
                }}</span>
              </div>
            </div>
          </div>
          <div
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  Pembayaran DP
                </p>
                <p class="text-xs text-gray-400 mt-0.5">Transaksi pembayaran DP</p>
              </div>
              <div class="bg-amber-50 w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5 text-amber-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  totalDP
                }}</span>
              </div>
            </div>
          </div>
          <div
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  Pelunasan
                </p>
                <p class="text-xs text-gray-400 mt-0.5">Transaksi pelunasan akhir</p>
              </div>
              <div class="bg-emerald-50 w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5 text-emerald-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M5 13l4 4L19 7"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  totalPelunasan
                }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Filter Toolbar -->
        <div class="bg-white border border-gray-200 p-4">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-4 relative">
              <input
                type="text"
                v-model="searchQuery"
                placeholder="Cari nomor invoice, supplier, atau ID pembayaran..."
                class="w-full pl-9 pr-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700 placeholder-gray-400"
              />
              <svg
                class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"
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
            <div class="lg:col-span-2">
              <select
                v-model="filterJenis"
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
              >
                <option value="">Semua Jenis</option>
                <option value="DP 30%">DP 30%</option>
                <option value="DP 50%">DP 50%</option>
                <option value="Pelunasan">Pelunasan</option>
              </select>
            </div>
            <div class="lg:col-span-2">
              <select
                v-model="filterStatus"
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
              >
                <option value="">Semua Status</option>
                <option value="Diproses">Diproses</option>
                <option value="Berhasil">Berhasil</option>
                <option value="Gagal">Gagal</option>
                <option value="Dibatalkan">Dibatalkan</option>
              </select>
            </div>
            <div class="lg:col-span-2">
              <select
                v-model="filterPeriode"
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
              >
                <option value="Bulan Ini">Bulan Ini</option>
                <option value="3 Bulan Terakhir">3 Bulan Terakhir</option>
                <option value="Tahun 2026">Tahun 2026</option>
                <option value="Custom Range">Custom Range</option>
              </select>
            </div>
            <div class="lg:col-span-2 flex gap-2">
              <button
                @click="resetFilters"
                class="flex-1 px-4 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-600 text-sm font-bold transition-colors"
              >
                Reset
              </button>
              <button
                @click="handleExport"
                class="flex-1 px-4 py-2 bg-[#2F6B3F] border border-[#2F6B3F] text-white text-sm font-bold hover:bg-[#245230] transition-colors flex items-center justify-center gap-2"
              >
                Export
              </button>
            </div>
          </div>
        </div>

        <div
          v-if="error"
          class="flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          <span>{{ error }}</span>
          <button type="button" class="font-bold hover:underline" @click="loadData">Coba lagi</button>
        </div>

        <!-- Main Table -->
        <div class="bg-white border border-gray-200 overflow-hidden">
          <div class="overflow-x-auto hidden md:block">
            <table class="w-full text-left text-sm whitespace-nowrap">
              <thead>
                <tr
                  class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                >
                  <th class="px-5 py-4">ID Pemb. & Invoice</th>
                  <th class="px-5 py-4">Barang / Supplier</th>
                  <th class="px-5 py-4">Jenis</th>
                  <th class="px-5 py-4">Nominal</th>
                  <th class="px-5 py-4">Tanggal</th>
                  <th class="px-5 py-4">Status</th>
                  <th class="px-5 py-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="pay in filteredPayments"
                  :key="pay.id_pembayaran"
                  class="hover:bg-gray-50/50 transition-colors"
                >
                  <td class="px-5 py-4">
                    <p class="font-bold text-gray-800">{{ pay.id_pembayaran }}</p>
                    <p class="text-xs font-mono text-gray-400 mt-0.5">{{ pay.no_invoice }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="font-bold text-gray-800">{{ pay.barang }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ pay.supplier }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <span
                      class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border bg-gray-50 text-gray-600 border-gray-200 inline-block"
                    >
                      {{ pay.jenis_pembayaran }}
                    </span>
                  </td>
                  <td class="px-5 py-4 font-bold text-gray-800">
                    {{ pay.jumlah_pembayaran }}
                  </td>
                  <td class="px-5 py-4 text-xs text-gray-600">
                    {{ pay.tanggal_pembayaran }}
                  </td>
                  <td class="px-5 py-4">
                    <span
                      :class="statusClass(pay.status)"
                      class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border inline-block"
                    >
                      {{ pay.status }}
                    </span>
                  </td>
                  <td class="px-5 py-4 text-center">
                    <button
                      @click="openDetail(pay)"
                      class="text-xs font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-100 transition-colors"
                    >
                      Detail
                    </button>
                  </td>
                </tr>
                <tr v-if="loading">
                  <td colspan="7" class="px-5 py-8 text-center text-sm text-gray-500">
                    Memuat riwayat pembayaran...
                  </td>
                </tr>
                <tr v-else-if="filteredPayments.length === 0">
                  <td colspan="7" class="px-5 py-8 text-center text-sm text-gray-500">
                    Tidak ada riwayat pembayaran yang ditemukan.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Mobile Cards -->
          <div class="md:hidden divide-y divide-gray-100">
            <div
              v-for="pay in filteredPayments"
              :key="'mob-' + pay.id_pembayaran"
              class="p-4 bg-white"
            >
              <div class="flex justify-between items-start mb-2">
                <div>
                  <p class="font-bold text-gray-800 text-sm">{{ pay.id_pembayaran }}</p>
                  <p class="text-xs font-mono text-gray-400">{{ pay.no_invoice }}</p>
                </div>
                <span
                  :class="statusClass(pay.status)"
                  class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest border"
                >
                  {{ pay.status }}
                </span>
              </div>
              <p class="font-semibold text-gray-800 text-xs mt-2">{{ pay.barang }}</p>
              <p class="text-xs text-gray-500">{{ pay.supplier }}</p>

              <div class="mt-3 flex items-center justify-between">
                <div>
                  <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    {{ pay.jenis_pembayaran }}
                  </p>
                  <p class="font-bold text-gray-800 text-sm">{{ pay.jumlah_pembayaran }}</p>
                </div>
                <div class="text-right">
                  <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Tanggal
                  </p>
                  <p class="text-xs text-gray-600">{{ pay.tanggal_pembayaran }}</p>
                </div>
              </div>
              <button
                @click="openDetail(pay)"
                class="w-full mt-3 text-xs font-bold text-gray-600 border border-gray-300 px-3 py-2 hover:bg-gray-100 transition-colors"
              >
                Lihat Detail
              </button>
            </div>
            <div v-if="loading" class="p-6 text-center text-sm text-gray-500">
              Memuat riwayat pembayaran...
            </div>
            <div v-else-if="filteredPayments.length === 0" class="p-6 text-center text-sm text-gray-500">
              Tidak ada riwayat pembayaran yang ditemukan.
            </div>
          </div>

          <AppPagination
            :current-page="pagination.current_page"
            :last-page="pagination.last_page"
            :total="pagination.total"
            :from="pagination.from"
            :to="pagination.to"
            :disabled="loading"
            label="pembayaran"
            @change="goToPaymentPage"
          />
        </div>
      </div>
    </div>

    <!-- Detail Drawer / Modal -->
    <div v-if="showDetail" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeDetail"></div>
      <div
        class="bg-white border border-gray-200 shadow-xl w-full max-w-2xl z-10 overflow-hidden flex flex-col max-h-[90vh]"
      >
        <div
          class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50"
        >
          <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">
            Detail Riwayat Pembayaran
          </h3>
          <button
            @click="closeDetail"
            class="text-gray-400 hover:text-gray-600 transition-colors focus:outline-none"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>
        </div>
        <div class="p-6 overflow-y-auto flex-1 space-y-6">
          <!-- Informasi Pembayaran -->
          <div>
            <h4
              class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 border-b border-gray-100 pb-1"
            >
              Informasi Pembayaran
            </h4>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  ID Pembayaran
                </p>
                <p class="text-sm font-bold text-gray-800">{{ selectedPayment.id_pembayaran }}</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Status</p>
                <span
                  :class="statusClass(selectedPayment.status)"
                  class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border inline-block mt-0.5"
                >
                  {{ selectedPayment.status }}
                </span>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Jenis Pembayaran
                </p>
                <p class="text-sm font-medium text-gray-700">
                  {{ selectedPayment.jenis_pembayaran }}
                </p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Jumlah Pembayaran
                </p>
                <p class="text-sm font-bold text-[#2F6B3F]">
                  {{ selectedPayment.jumlah_pembayaran }}
                </p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Tanggal Pembayaran
                </p>
                <p class="text-sm font-medium text-gray-700">
                  {{ selectedPayment.tanggal_pembayaran }}
                </p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Petugas Kasir
                </p>
                <p class="text-sm font-medium text-gray-700">
                  {{ selectedPayment.petugas_kasir || 'Unit Kasir' }}
                </p>
              </div>
              <div class="col-span-2">
                <a
                  v-if="selectedPayment.pembayaran_file_url"
                  :href="selectedPayment.pembayaran_file_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F]/30 px-3 py-1.5 hover:bg-[#2F6B3F]/5 transition-colors inline-flex items-center gap-2"
                >
                  Lihat Bukti Pembayaran PDF
                </a>
                <p v-else class="text-xs text-gray-500">Bukti pembayaran belum tersedia.</p>
              </div>
            </div>
          </div>

          <!-- Informasi Invoice -->
          <div>
            <h4
              class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 border-b border-gray-100 pb-1"
            >
              Informasi Invoice
            </h4>
            <div class="bg-gray-50 border border-gray-200 p-4 grid grid-cols-2 gap-4">
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Nomor Invoice
                </p>
                <p class="text-sm font-mono text-gray-800">{{ selectedPayment.no_invoice }}</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Supplier
                </p>
                <p class="text-sm font-bold text-gray-800">{{ selectedPayment.supplier }}</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Tanggal Upload Invoice
                </p>
                <p class="text-sm text-gray-600">{{ selectedPayment.invoice_tanggal }}</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Total Invoice
                </p>
                <p class="text-sm font-semibold text-gray-800">
                  {{ selectedPayment.invoice_total }}
                </p>
              </div>
              <div class="col-span-2">
                <a
                  v-if="selectedPayment.invoice_file_url"
                  :href="selectedPayment.invoice_file_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="text-xs font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-100 transition-colors flex items-center gap-2"
                >
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"
                    />
                  </svg>
                  Lihat Dokumen Invoice Asli
                </a>
                <p v-else class="text-xs text-gray-500">Dokumen invoice belum tersedia.</p>
              </div>
            </div>
          </div>

          <!-- Informasi Pengadaan -->
          <div>
            <h4
              class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 border-b border-gray-100 pb-1"
            >
              Informasi Pengadaan
            </h4>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  ID Pembelian
                </p>
                <p class="text-sm font-mono text-gray-600">
                  {{ selectedPayment.pembelian_code || '—' }}
                </p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Unit Pemohon
                </p>
                <p class="text-sm font-medium text-gray-700">
                  {{ selectedPayment.unit_pemohon || '—' }}
                </p>
              </div>
              <div class="col-span-2">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Barang</p>
                <p class="text-sm font-bold text-gray-800">{{ selectedPayment.barang }}</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Tanggal Pesan
                </p>
                <p class="text-sm text-gray-600">{{ selectedPayment.pembelian_tanggal }}</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Status Pembelian
                </p>
                <p class="text-sm font-medium text-gray-700">
                  {{ selectedPayment.pembelian_status_label }}
                </p>
              </div>
            </div>
          </div>

          <!-- Riwayat Status -->
          <div>
            <h4
              class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 border-b border-gray-100 pb-1"
            >
              Riwayat Pembayaran
            </h4>
            <div class="space-y-3 border-l-2 border-gray-100 ml-2 pl-4">
              <div class="relative">
                <div class="absolute w-2.5 h-2.5 bg-gray-300 rounded-full -left-[21px] top-1"></div>
                <p class="text-xs font-bold text-gray-700">Invoice diterima dari Unit Logistik</p>
                <p class="text-[10px] text-gray-400 mt-0.5">
                  {{ selectedPayment.invoice_tanggal }}
                </p>
              </div>
              <div
                v-for="event in selectedPayment.riwayat_pembayaran"
                :key="event.pembayaran_id"
                class="relative"
              >
                <div
                  :class="
                    event.status === 'Berhasil'
                      ? 'bg-[#2F6B3F] shadow-[0_0_0_2px_white]'
                      : 'bg-gray-300'
                  "
                  class="absolute w-2.5 h-2.5 rounded-full -left-[21px] top-1"
                ></div>
                <p
                  :class="event.status === 'Berhasil' ? 'text-[#2F6B3F]' : 'text-gray-700'"
                  class="text-xs font-bold"
                >
                  {{ event.jenis }} {{ historyEventVerb(event.status) }}
                </p>
                <p class="text-[10px] text-gray-400 mt-0.5">
                  {{ event.tanggal }}
                </p>
              </div>
            </div>
          </div>
        </div>
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-3">
          <button
            @click="closeDetail"
            class="text-xs font-bold text-gray-600 border border-gray-300 px-4 py-2 hover:bg-gray-100 transition-colors"
          >
            Tutup Detail
          </button>
        </div>
      </div>
    </div>

    <!-- Alert Modal Export -->
    <AppAlertModal
      :show="alertExport"
      type="success"
      title="Export Riwayat Pembayaran"
      message="Riwayat pembayaran berhasil disiapkan untuk diekspor."
      confirmText="Unduh Dokumen"
      @confirm="closeExportModal"
      @close="closeExportModal"
    />
  </Biro2Layout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import AppAlertModal from '../../components/AppAlertModal.vue'
import AppPagination from '../../components/common/AppPagination.vue'
import { usePaymentHistoryStore } from '../../stores/payment-history.store'

const store = usePaymentHistoryStore()
const payments = computed(() => store.items)
const loading = computed(() => store.loading)
const error = computed(() => store.error)
const totalPembayaran = computed(() => store.summary?.total_pembayaran ?? 0)
const totalNominal = computed(() => compactNominal(store.summary?.total_nominal_value ?? 0))
const totalDP = computed(() => store.summary?.pembayaran_dp ?? 0)
const totalPelunasan = computed(() => store.summary?.pelunasan ?? 0)

// State Filter
const searchQuery = ref('')
const filterJenis = ref('')
const filterStatus = ref('')
const filterPeriode = ref('Bulan Ini')
const paymentPerPage = 10
const currentPage = ref(1)

const filteredPayments = computed(() => payments.value)
const pagination = computed(() => {
  const apiPagination = store.meta?.pagination
  if (apiPagination) return apiPagination

  const total = store.meta?.total ?? payments.value.length
  const lastPage = Math.max(1, Math.ceil(total / paymentPerPage))
  const from = total > 0 ? (currentPage.value - 1) * paymentPerPage + 1 : null
  const to = total > 0 ? Math.min(currentPage.value * paymentPerPage, total) : null

  return {
    current_page: currentPage.value,
    per_page: paymentPerPage,
    total,
    last_page: lastPage,
    from,
    to,
  }
})

const backendType = (value) => (value.startsWith('DP') ? 'dp' : value)

const backendPeriod = (value) => {
  if (value === 'Bulan Ini') return 'bulan_ini'
  if (value === '3 Bulan Terakhir') return '3_bulan_terakhir'
  if (value === 'Custom Range') return undefined

  const year = value.match(/^Tahun (\d{4})$/)
  return year ? `tahun_${year[1]}` : value
}

const loadData = async () => {
  await store.fetchAll({
    q: searchQuery.value.trim(),
    jenis: filterJenis.value ? backendType(filterJenis.value) : undefined,
    status: filterStatus.value || undefined,
    periode: backendPeriod(filterPeriode.value),
    page: currentPage.value,
    limit: paymentPerPage,
  })
}

let filterTimer
watch([searchQuery, filterJenis, filterStatus, filterPeriode], () => {
  currentPage.value = 1
  clearTimeout(filterTimer)
  filterTimer = setTimeout(() => {
    void loadData()
  }, 250)
})

const resetFilters = () => {
  searchQuery.value = ''
  filterJenis.value = ''
  filterStatus.value = ''
  filterPeriode.value = 'Bulan Ini'
  currentPage.value = 1
}

const goToPaymentPage = async (page) => {
  currentPage.value = page
  await loadData()
}

// Modal State
const showDetail = ref(false)
const selectedPayment = ref(null)
const alertExport = ref(false)

const openDetail = (payment) => {
  selectedPayment.value = payment
  showDetail.value = true
}

const closeDetail = () => {
  showDetail.value = false
  selectedPayment.value = null
}

const handleExport = () => {
  alertExport.value = true
}

const closeExportModal = () => {
  alertExport.value = false
}

// Helpers
const statusClass = (s) =>
  ({
    Menunggu: 'bg-gray-50 text-gray-600 border-gray-200',
    Berhasil: 'bg-green-50 text-green-700 border-green-200',
    Diproses: 'bg-amber-50 text-amber-700 border-amber-200',
    Gagal: 'bg-rose-50 text-rose-700 border-rose-200',
    Dibatalkan: 'bg-slate-50 text-slate-600 border-slate-200',
  })[s] || 'bg-gray-50 text-gray-600 border-gray-200'

const historyEventVerb = (status) =>
  ({
    Menunggu: 'menunggu diproses',
    Diproses: 'diproses',
    Berhasil: 'berhasil',
    Gagal: 'gagal',
    Dibatalkan: 'dibatalkan',
  })[status] || status

const compactNominal = (amount) => {
  const units = [
    [1_000_000_000, 'B'],
    [1_000_000, 'M'],
    [1_000, 'K'],
  ]

  for (const [threshold, suffix] of units) {
    if (amount >= threshold) {
      const value = amount / threshold
      return `${Number(value.toFixed(value >= 100 ? 0 : 1))}${suffix}`
    }
  }

  return String(amount)
}

onMounted(loadData)
</script>
