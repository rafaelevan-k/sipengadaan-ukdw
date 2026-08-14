<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full relative">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Laporan Pengadaan</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Laporan Seluruh Siklus Pengadaan yang Telah Selesai
            </p>
          </div>
          <div class="flex items-center gap-3">
            <button
              class="text-sm font-bold text-gray-600 border border-gray-300 hover:bg-gray-50 px-4 py-2 transition-colors flex items-center gap-2"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                />
              </svg>
              Export Laporan
            </button>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-6">
        <!-- FILTER SECTION -->
        <div class="bg-white border border-gray-200 p-4 shadow-sm">
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3">
            <div class="md:col-span-2 relative">
              <input
                type="text"
                placeholder="Cari ID Pengajuan, Barang atau Supplier..."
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
            <div>
              <select
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
              >
                <option value="">Tahun</option>
                <option>2026</option>
                <option>2025</option>
              </select>
            </div>
            <div>
              <select
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
              >
                <option value="">Kategori</option>
                <option>Peralatan TI</option>
                <option>Perlengkapan Lab</option>
                <option>ATK</option>
              </select>
            </div>
            <div>
              <select
                class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
              >
                <option value="">Status Akhir</option>
                <option>Selesai</option>
                <option>Arsip</option>
                <option>Ditutup</option>
                <option>Ditolak</option>
              </select>
            </div>
            <div>
              <button
                class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-600 text-sm font-bold transition-colors"
              >
                Terapkan
              </button>
            </div>
          </div>
        </div>

        <!-- HISTORY TABLE -->
        <div class="bg-white border border-gray-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
              <thead>
                <tr
                  class="text-[11px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                >
                  <th class="px-5 py-4">ID & Unit</th>
                  <th class="px-5 py-4">Barang Utama</th>
                  <th class="px-5 py-4">Total Anggaran</th>
                  <th class="px-5 py-4">Supplier & Distribusi</th>
                  <th class="px-5 py-4">Status Akhir</th>
                  <th class="px-5 py-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="req in historyRequests"
                  :key="req.id"
                  class="hover:bg-gray-50/50 transition-colors"
                >
                  <td class="px-5 py-4">
                    <p class="font-mono text-gray-500 text-xs">{{ req.id }}</p>
                    <p class="font-bold text-gray-800 text-xs mt-1">{{ req.unit }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="font-bold text-gray-800">{{ req.barang }}</p>
                    <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                      <svg
                        class="w-3 h-3 text-gray-400"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                      >
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                        />
                      </svg>
                      {{ req.tglSelesai }}
                    </p>
                  </td>
                  <td class="px-5 py-4 font-bold text-gray-700">{{ req.anggaran }}</td>
                  <td class="px-5 py-4">
                    <p class="font-semibold text-gray-700 text-xs">{{ req.supplier || '—' }}</p>
                    <p class="text-xs text-gray-500 mt-1">
                      Distribusi: {{ req.distribusi || '—' }}
                    </p>
                  </td>
                  <td class="px-5 py-4">
                    <span
                      :class="statusClass(req.status)"
                      class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border"
                      >{{ req.status }}</span
                    >
                  </td>
                  <td class="px-5 py-4 text-center">
                    <button
                      class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#2F6B3F] hover:text-white transition-colors"
                      @click="openDetail(req)"
                    >
                      Detail
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div
            class="px-5 py-3 border-t border-gray-100 bg-gray-50 flex justify-between items-center text-xs text-gray-500"
          >
            <span>Menampilkan 1 - 5 dari 856 arsip pengadaan</span>
            <div class="flex gap-1">
              <button class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100">
                &lt;
              </button>
              <button
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100 text-[#2F6B3F] font-bold"
              >
                1
              </button>
              <button class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100">2</button>
              <button class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100">3</button>
              <span class="px-2 py-1">...</span>
              <button class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100">
                &gt;
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- DETAIL MODAL / SLIDE OVER -->
      <div
        v-if="selectedItem"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
      >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-sm" @click="closeDetail"></div>

        <!-- Modal Content -->
        <div class="relative w-full max-w-2xl bg-white shadow-2xl flex flex-col max-h-[90vh]">
          <div
            class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50"
          >
            <div>
              <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">
                Detail Siklus Pengadaan
              </h3>
              <p class="text-[11px] font-mono text-gray-500 mt-0.5">{{ selectedItem.id }}</p>
            </div>
            <button
              class="text-gray-400 hover:text-gray-700 transition-colors"
              @click="closeDetail"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M6 18L18 6M6 6l12 12"
                />
              </svg>
            </button>
          </div>

          <div class="px-6 py-6 overflow-y-auto flex-1">
            <div class="mb-6 pb-6 border-b border-gray-100">
              <h4 class="text-lg font-bold text-gray-900">{{ selectedItem.barang }}</h4>
              <p class="text-sm text-gray-600 mt-1">{{ selectedItem.unit }}</p>
              <div class="flex gap-4 mt-4">
                <div class="flex-1 bg-gray-50 p-3 border border-gray-200">
                  <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">
                    Total Anggaran
                  </p>
                  <p class="text-sm font-bold text-gray-800">{{ selectedItem.anggaran }}</p>
                </div>
                <div class="flex-1 bg-gray-50 p-3 border border-gray-200">
                  <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">
                    Supplier Terpilih
                  </p>
                  <p class="text-sm font-bold text-gray-800">{{ selectedItem.supplier || '—' }}</p>
                </div>
              </div>
            </div>

            <!-- Vertical Timeline -->
            <div class="relative pl-3">
              <div class="absolute left-[15px] top-2 bottom-2 w-0.5 bg-gray-200"></div>

              <div
                v-for="(step, idx) in dummyTimeline"
                :key="idx"
                class="relative flex gap-5 mb-6 last:mb-0"
              >
                <div
                  class="relative z-10 w-2.5 h-2.5 mt-1.5 rounded-full ring-4 ring-white"
                  :class="step.done ? 'bg-[#2F6B3F]' : 'bg-gray-300'"
                ></div>
                <div class="flex-1">
                  <div class="flex justify-between items-start">
                    <p class="text-sm font-bold text-gray-800">{{ step.title }}</p>
                    <span class="text-xs text-gray-400 font-mono">{{ step.date }}</span>
                  </div>
                  <p class="text-xs text-gray-600 mt-1">{{ step.desc }}</p>
                  <div
                    v-if="step.actor"
                    class="mt-2 inline-block px-2 py-0.5 bg-gray-100 border border-gray-200 text-[10px] font-bold text-gray-500 uppercase tracking-widest rounded-sm"
                  >
                    Aktor: {{ step.actor }}
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end">
            <button
              class="text-sm font-bold text-gray-700 bg-white border border-gray-300 px-5 py-2 hover:bg-gray-50 transition-colors"
              @click="closeDetail"
            >
              Tutup Detail
            </button>
          </div>
        </div>
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup>
import { ref } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'

const selectedItem = ref(null)

const openDetail = (item) => {
  selectedItem.value = item
}

const closeDetail = () => {
  selectedItem.value = null
}

const historyRequests = ref([
  {
    id: 'PRM-2026-0412',
    unit: 'Fakultas Teknologi Informasi',
    barang: 'Laboratorium Komputer i7 Gen 13',
    anggaran: 'Rp 850.000.000',
    supplier: 'PT Datascrip',
    tglSelesai: '12 Apr 2026',
    distribusi: 'Selesai Diterima',
    status: 'Selesai',
  },
  {
    id: 'PRM-2026-0480',
    unit: 'Fakultas Kedokteran',
    barang: 'Manekin Anatomi & Alat Peraga Lab',
    anggaran: 'Rp 125.000.000',
    supplier: 'CV Maju Bersama',
    tglSelesai: '05 Mei 2026',
    distribusi: 'Selesai Diterima',
    status: 'Selesai',
  },
  {
    id: 'PRM-2026-0390',
    unit: 'Kerumahtanggaan',
    barang: 'Renovasi AC & Instalasi Listrik Rektorat',
    anggaran: 'Rp 85.000.000',
    supplier: '',
    tglSelesai: '28 Mar 2026',
    distribusi: '',
    status: 'Ditolak',
  },
  {
    id: 'PRM-2025-1102',
    unit: 'Biro Administrasi Akademik',
    barang: 'Mesin Cetak Kartu Mahasiswa (KTM)',
    anggaran: 'Rp 45.000.000',
    supplier: 'PT Swadharma Sarana',
    tglSelesai: '15 Des 2025',
    distribusi: 'Selesai Diterima',
    status: 'Arsip',
  },
  {
    id: 'PRM-2025-0955',
    unit: 'Perpustakaan',
    barang: 'Buku Literatur Import Berbahasa Asing',
    anggaran: 'Rp 35.000.000',
    supplier: 'CV Gramedia Utama',
    tglSelesai: '10 Nov 2025',
    distribusi: 'Selesai Diterima',
    status: 'Arsip',
  },
])

const statusClass = (s) =>
  ({
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Arsip: 'bg-slate-50 text-slate-600 border-slate-200',
    Ditutup: 'bg-gray-100 text-gray-700 border-gray-300',
    Ditolak: 'bg-rose-50 text-rose-700 border-rose-200',
  })[s] || 'bg-gray-50 text-gray-500 border-gray-200'

const dummyTimeline = ref([
  {
    title: 'Pengajuan Permohonan',
    desc: 'Permohonan berhasil dibuat beserta spesifikasi barang.',
    date: '01 Mar 2026, 09:12',
    actor: 'Unit Pemohon',
    done: true,
  },
  {
    title: 'Verifikasi Dokumen',
    desc: 'Dokumen lengkap, estimasi anggaran disetujui sesuai pagu.',
    date: '02 Mar 2026, 14:30',
    actor: 'Biro 2',
    done: true,
  },
  {
    title: 'Approval Wakil Rektor 2',
    desc: 'Pengadaan disetujui untuk diteruskan ke tahap pembelian.',
    date: '05 Mar 2026, 10:15',
    actor: 'Wakil Rektor 2',
    done: true,
  },
  {
    title: 'Proses Pembelian (PO)',
    desc: 'Purchase Order diterbitkan dan dikirim ke supplier (PT Datascrip).',
    date: '08 Mar 2026, 11:00',
    actor: 'Biro 2',
    done: true,
  },
  {
    title: 'Penerimaan Invoice & Barang',
    desc: 'Barang diterima di gudang, invoice masuk antrean pembayaran.',
    date: '25 Mar 2026, 13:45',
    actor: 'Biro 2',
    done: true,
  },
  {
    title: 'Pembayaran Lunas',
    desc: 'Pembayaran ke supplier telah dikonfirmasi.',
    date: '02 Apr 2026, 15:20',
    actor: 'Biro Keuangan',
    done: true,
  },
  {
    title: 'Distribusi Barang',
    desc: 'Barang didistribusikan ke Fakultas Teknologi Informasi.',
    date: '10 Apr 2026, 09:00',
    actor: 'Biro 2',
    done: true,
  },
  {
    title: 'Pengadaan Selesai',
    desc: 'Unit telah mengkonfirmasi penerimaan barang. Siklus ditutup.',
    date: '12 Apr 2026, 16:30',
    actor: 'Sistem',
    done: true,
  },
])
</script>
