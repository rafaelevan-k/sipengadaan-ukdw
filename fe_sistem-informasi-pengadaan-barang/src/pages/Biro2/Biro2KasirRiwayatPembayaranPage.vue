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
                <span class="text-4xl font-extralight tracking-tight text-gray-900">369M</span>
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
                <tr v-if="filteredPayments.length === 0">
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
            <div v-if="filteredPayments.length === 0" class="p-6 text-center text-sm text-gray-500">
              Tidak ada riwayat pembayaran yang ditemukan.
            </div>
          </div>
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
                <p class="text-sm font-medium text-gray-700">Veronica S.</p>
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
                  Tanggal Invoice
                </p>
                <p class="text-sm text-gray-600">10 Mei 2026</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Total Invoice
                </p>
                <p class="text-sm font-semibold text-gray-800">
                  {{
                    selectedPayment.jumlah_pembayaran === 'Rp 104.400.000'
                      ? 'Rp 348.000.000'
                      : selectedPayment.jumlah_pembayaran
                  }}
                </p>
              </div>
              <div class="col-span-2">
                <button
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
                </button>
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
                <p class="text-sm font-mono text-gray-600">PO-2026-001</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Unit Pemohon
                </p>
                <p class="text-sm font-medium text-gray-700">Fakultas Teknologi Informasi</p>
              </div>
              <div class="col-span-2">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Barang</p>
                <p class="text-sm font-bold text-gray-800">{{ selectedPayment.barang }}</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Tanggal Pesan
                </p>
                <p class="text-sm text-gray-600">2 Mei 2026</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                  Status Pembelian
                </p>
                <p class="text-sm font-medium text-gray-700">Diproses</p>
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
                <p class="text-[10px] text-gray-400 mt-0.5">10 Mei 2026, 09:12</p>
              </div>
              <div class="relative">
                <div class="absolute w-2.5 h-2.5 bg-gray-300 rounded-full -left-[21px] top-1"></div>
                <p class="text-xs font-bold text-gray-700">Pembayaran DP diproses</p>
                <p class="text-[10px] text-gray-400 mt-0.5">16 Mei 2026, 14:30</p>
              </div>
              <div v-if="selectedPayment.status === 'Berhasil'" class="relative">
                <div
                  class="absolute w-2.5 h-2.5 bg-[#2F6B3F] rounded-full -left-[21px] top-1 shadow-[0_0_0_2px_white]"
                ></div>
                <p class="text-xs font-bold text-[#2F6B3F]">
                  Pembayaran berhasil diverifikasi Bank
                </p>
                <p class="text-[10px] text-gray-400 mt-0.5">
                  {{ selectedPayment.tanggal_pembayaran }}, 08:15
                </p>
              </div>
              <div
                v-if="
                  selectedPayment.jenis_pembayaran === 'Pelunasan' &&
                  selectedPayment.status === 'Berhasil'
                "
                class="relative"
              >
                <div
                  class="absolute w-2.5 h-2.5 bg-[#2F6B3F] rounded-full -left-[21px] top-1 shadow-[0_0_0_2px_white]"
                ></div>
                <p class="text-xs font-bold text-[#2F6B3F]">Pelunasan selesai</p>
                <p class="text-[10px] text-gray-400 mt-0.5">
                  {{ selectedPayment.tanggal_pembayaran }}, 10:00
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
import { ref, computed } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import AppAlertModal from '../../components/AppAlertModal.vue'

const payments = ref([
  {
    id_pembayaran: 'PAY-2026-001',
    no_invoice: 'INV-2026-052',
    supplier: 'PT Datascrip',
    barang: 'Server Dell PowerEdge R750',
    jenis_pembayaran: 'DP 30%',
    jumlah_pembayaran: 'Rp 104.400.000',
    tanggal_pembayaran: '17 Mei 2026',
    status: 'Berhasil',
  },
  {
    id_pembayaran: 'PAY-2026-002',
    no_invoice: 'INV-2026-039',
    supplier: 'PT Mitra Informatika',
    barang: 'Lisensi Microsoft 365 E3',
    jenis_pembayaran: 'Pelunasan',
    jumlah_pembayaran: 'Rp 126.000.000',
    tanggal_pembayaran: '18 Mei 2026',
    status: 'Berhasil',
  },
  {
    id_pembayaran: 'PAY-2026-003',
    no_invoice: 'INV-2026-045',
    supplier: 'PT Swadharma Sarana',
    barang: 'Switch Cisco Catalyst 9300',
    jenis_pembayaran: 'DP 50%',
    jumlah_pembayaran: 'Rp 36.250.000',
    tanggal_pembayaran: '14 Mei 2026',
    status: 'Berhasil',
  },
  {
    id_pembayaran: 'PAY-2026-004',
    no_invoice: 'INV-2026-049',
    supplier: 'CV Maju Bersama',
    barang: 'Proyektor Epson EB-1485Fi',
    jenis_pembayaran: 'Pelunasan',
    jumlah_pembayaran: 'Rp 89.600.000',
    tanggal_pembayaran: '12 Mei 2026',
    status: 'Diproses',
  },
  {
    id_pembayaran: 'PAY-2026-005',
    no_invoice: 'INV-2026-035',
    supplier: 'CV Sumber Jaya',
    barang: 'Rak Buku Baja',
    jenis_pembayaran: 'DP 30%',
    jumlah_pembayaran: 'Rp 13.500.000',
    tanggal_pembayaran: '8 Mei 2026',
    status: 'Berhasil',
  },
])

const totalPembayaran = computed(() => payments.value.length)
const totalDP = computed(
  () => payments.value.filter((p) => p.jenis_pembayaran.includes('DP')).length,
)
const totalPelunasan = computed(
  () => payments.value.filter((p) => p.jenis_pembayaran === 'Pelunasan').length,
)

// State Filter
const searchQuery = ref('')
const filterJenis = ref('')
const filterStatus = ref('')
const filterPeriode = ref('Bulan Ini')

const filteredPayments = computed(() => {
  return payments.value.filter((p) => {
    const matchQuery =
      p.no_invoice.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      p.supplier.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      p.id_pembayaran.toLowerCase().includes(searchQuery.value.toLowerCase())

    const matchJenis = filterJenis.value === '' || p.jenis_pembayaran === filterJenis.value
    const matchStatus = filterStatus.value === '' || p.status === filterStatus.value

    return matchQuery && matchJenis && matchStatus
  })
})

const resetFilters = () => {
  searchQuery.value = ''
  filterJenis.value = ''
  filterStatus.value = ''
  filterPeriode.value = 'Bulan Ini'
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
    Berhasil: 'bg-green-50 text-green-700 border-green-200',
    Diproses: 'bg-amber-50 text-amber-700 border-amber-200',
    Gagal: 'bg-rose-50 text-rose-700 border-rose-200',
    Dibatalkan: 'bg-slate-50 text-slate-600 border-slate-200',
  })[s] || 'bg-gray-50 text-gray-600 border-gray-200'
</script>
