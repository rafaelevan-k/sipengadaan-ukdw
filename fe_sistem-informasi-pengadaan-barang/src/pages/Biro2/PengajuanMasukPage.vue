<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Pengajuan Masuk</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Kelola Permohonan & Approval Pengadaan
            </p>
          </div>
          <div class="flex items-center gap-3">
            <button
              class="text-sm font-bold text-white bg-[#2F6B3F] hover:bg-[#245230] px-4 py-2 transition-colors flex items-center gap-2"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                />
              </svg>
              Refresh Data
            </button>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-5">
        <!-- TOP SUMMARY SECTION -->
        <div class="grid grid-cols-4 gap-4">
          <div
            v-for="kpi in kpiCards"
            :key="kpi.key"
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors cursor-pointer group flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  {{ kpi.label }}
                </p>
                <p class="text-xs text-gray-400 mt-0.5">{{ kpi.sublabel }}</p>
              </div>
              <div :class="kpi.iconBg" class="w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5"
                  :class="kpi.iconColor"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    :d="kpi.iconPath"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  kpi.value
                }}</span>
                <p class="text-sm text-gray-400 mt-1.5 tracking-tight">{{ kpi.desc }}</p>
              </div>
            </div>
            <div class="mt-auto pt-4 w-full">
              <div class="h-0.5 w-full bg-gray-100">
                <div
                  :class="kpi.barColor"
                  :style="{ width: kpi.barPct + '%' }"
                  class="h-full"
                ></div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-4 gap-5 items-start">
          <!-- LEFT CONTENT: Filters & Main Table -->
          <div class="xl:col-span-3 space-y-5">
            <!-- FILTER SECTION -->
            <div class="bg-white border border-gray-200 p-4">
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3">
                <div class="md:col-span-2 relative">
                  <input
                    type="text"
                    placeholder="Cari ID Pengajuan atau Barang..."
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
                    <option value="">Status (Semua)</option>
                    <option>Menunggu Verifikasi</option>
                    <option>Pending Kepala Biro</option>
                    <option>Pending WR2</option>
                  </select>
                </div>
                <div>
                  <select
                    class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                  >
                    <option value="">Unit Pemohon</option>
                    <option>FTI</option>
                    <option>BAA</option>
                  </select>
                </div>
                <div>
                  <select
                    class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                  >
                    <option value="">Prioritas</option>
                    <option>Tinggi</option>
                    <option>Sedang</option>
                    <option>Rendah</option>
                  </select>
                </div>
                <div>
                  <button
                    class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-600 text-sm font-bold transition-colors"
                  >
                    Reset Filter
                  </button>
                </div>
              </div>
            </div>

            <!-- MAIN TABLE -->
            <div class="bg-white border border-gray-200 overflow-hidden">
              <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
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
                  <tbody class="divide-y divide-gray-50">
                    <tr
                      v-for="req in incomingRequests"
                      :key="req.id"
                      class="hover:bg-gray-50/50 transition-colors"
                    >
                      <td class="px-5 py-4">
                        <p class="font-mono text-gray-500 text-xs">{{ req.id }}</p>
                        <p class="font-bold text-gray-800 text-xs mt-1">{{ req.unit }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ req.tanggal }}</p>
                      </td>
                      <td class="px-5 py-4">
                        <p class="font-bold text-gray-800">{{ req.barang }}</p>
                        <p
                          class="text-xs text-gray-500 mt-1 max-w-[200px] truncate"
                          :title="req.alasan"
                        >
                          {{ req.alasan }}
                        </p>
                      </td>
                      <td class="px-5 py-4 font-bold text-gray-700">{{ req.anggaran }}</td>
                      <td class="px-5 py-4">
                        <span
                          :class="priorityClass(req.prioritas)"
                          class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border"
                          >{{ req.prioritas }}</span
                        >
                      </td>
                      <td class="px-5 py-4">
                        <p>
                          <span
                            :class="statusClass(req.status)"
                            class="text-[10px] font-bold px-2 py-1 border uppercase tracking-wider inline-block"
                            >{{ req.status }}</span
                          >
                        </p>
                        <p class="text-xs text-gray-500 mt-1">Pending: {{ req.pendingDi }}</p>
                        <p
                          :class="
                            req.slaOverdue
                              ? 'text-rose-600 font-bold'
                              : 'text-amber-600 font-medium'
                          "
                          class="text-xs mt-1"
                        >
                          {{ req.sla }}
                        </p>
                      </td>
                      <td class="px-5 py-4">
                        <div class="flex items-center justify-center gap-2">
                          <button
                            class="text-xs font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-100 transition-colors"
                            @click="handleAction('Detail', req)"
                          >
                            Detail
                          </button>

                          <div class="relative group flex gap-2" v-if="req.status === 'Menunggu Verifikasi'">
                            <button
                              class="text-xs font-bold text-white bg-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#245230] transition-colors"
                              @click="handleAction('Approve', req)"
                            >
                              Approve
                            </button>
                            <button
                              class="text-xs font-bold text-white bg-rose-700 border border-rose-700 px-3 py-1.5 hover:bg-rose-800 transition-colors"
                              @click="handleAction('Tolak', req)"
                            >
                              Tolak
                            </button>
                          </div>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- RIGHT SIDE PANEL -->
          <div class="xl:col-span-1 bg-white border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-100">
              <h2
                class="text-xs font-bold text-gray-800 uppercase tracking-widest flex items-center gap-2"
              >
                <svg
                  class="w-4 h-4 text-rose-500"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                  />
                </svg>
                Permohonan Mendesak
              </h2>
            </div>
            <div class="divide-y divide-gray-50">
              <div
                v-for="urgent in urgentItems"
                :key="urgent.id"
                class="p-4 hover:bg-gray-50/50 transition-colors"
              >
                <p class="font-bold text-sm text-gray-800 leading-tight">{{ urgent.barang }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ urgent.unit }}</p>
                <div class="mt-3 flex items-center justify-between">
                  <span
                    class="text-[10px] font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5"
                    >{{ urgent.sla }}</span
                  >
                  <span class="text-[10px] text-gray-400 font-bold uppercase">{{
                    urgent.stage
                  }}</span>
                </div>
              </div>
            </div>
            <div class="p-4 border-t border-gray-100 bg-gray-50 text-center">
              <a
                href="#"
                class="text-xs font-bold text-[#2F6B3F] hover:underline uppercase tracking-widest"
                >Lihat Semua Mendesak</a
              >
            </div>
          </div>
        </div>
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup>
import { ref } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { useAlert } from '../../composables/useAlert'

const { showSuccess } = useAlert()

const handleAction = async (action, req) => {
  if (action === 'Detail') {
    // Navigate or open modal
  } else {
    await showSuccess('Aksi Berhasil', `${action} berhasil diproses untuk ${req.id}`)
  }
}

const kpiCards = ref([
  {
    key: 'baru',
    label: 'Permohonan Baru',
    sublabel: 'Masuk Hari Ini',
    value: 8,
    desc: 'Belum disentuh',
    iconBg: 'bg-blue-50',
    iconColor: 'text-blue-600',
    barColor: 'bg-blue-400',
    barPct: 20,
    iconPath: 'M12 6v6m0 0v6m0-6h6m-6 0H6',
  },
  {
    key: 'verifikasi',
    label: 'Menunggu Verifikasi',
    sublabel: 'Tugas Biro 2',
    value: 12,
    desc: 'Perlu pemeriksaan dokumen',
    iconBg: 'bg-amber-50',
    iconColor: 'text-amber-600',
    barColor: 'bg-amber-400',
    barPct: 60,
    iconPath:
      'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  },
  {
    key: 'approval',
    label: 'Menunggu Approval',
    sublabel: 'Kepala Biro 2',
    value: 5,
    desc: 'Sudah diverifikasi',
    iconBg: 'bg-purple-50',
    iconColor: 'text-purple-600',
    barColor: 'bg-purple-400',
    barPct: 35,
    iconPath:
      'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
  },
  {
    key: 'sla',
    label: 'SLA Mendekati Deadline',
    sublabel: 'Kurang dari 24 Jam',
    value: 3,
    desc: 'Aksi segera diperlukan',
    iconBg: 'bg-rose-50',
    iconColor: 'text-rose-600',
    barColor: 'bg-rose-400',
    barPct: 100,
    iconPath: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
  },
])

const incomingRequests = ref([
  {
    id: 'PRM-2026-0515',
    unit: 'Fakultas Bisnis',
    tanggal: '22 Mei 2026',
    barang: 'Server Dell PowerEdge R750',
    alasan: 'Upgrade infrastruktur lab bisnis digital',
    anggaran: 'Rp 145.000.000',
    prioritas: 'Tinggi',
    status: 'Menunggu Verifikasi',
    pendingDi: 'Biro 2',
    sla: '1 hari tersisa',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0514',
    unit: 'Fakultas Teknologi Informasi',
    tanggal: '21 Mei 2026',
    barang: 'Proyektor Epson EB-1485Fi',
    alasan: 'Penggantian proyektor rusak di ruang B.2.1',
    anggaran: 'Rp 35.000.000',
    prioritas: 'Sedang',
    status: 'Pending Kepala Biro',
    pendingDi: 'Kepala Biro 2',
    sla: '2 hari tersisa',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0512',
    unit: 'BAA',
    tanggal: '20 Mei 2026',
    barang: 'Lisensi Microsoft 365 E3',
    alasan: 'Lisensi tahunan staff',
    anggaran: 'Rp 126.000.000',
    prioritas: 'Tinggi',
    status: 'Pending WR2',
    pendingDi: 'Wakil Rektor 2',
    sla: 'Melewati SLA',
    slaOverdue: true,
  },
  {
    id: 'PRM-2026-0510',
    unit: 'Kerumahtanggaan',
    tanggal: '18 Mei 2026',
    barang: 'AC Split Daikin 2PK',
    alasan: 'Pemasangan AC baru di ruang rapat rektorat',
    anggaran: 'Rp 18.000.000',
    prioritas: 'Rendah',
    status: 'Revisi Unit Pemohon',
    pendingDi: 'Unit Pemohon',
    sla: '-',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0508',
    unit: 'Perpustakaan',
    tanggal: '15 Mei 2026',
    barang: 'Rak Arsip Baja',
    alasan: 'Penambahan rak untuk buku donasi baru',
    anggaran: 'Rp 22.500.000',
    prioritas: 'Sedang',
    status: 'Menunggu Verifikasi',
    pendingDi: 'Biro 2',
    sla: '3 hari tersisa',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0505',
    unit: 'Bagian Kemahasiswaan',
    tanggal: '14 Mei 2026',
    barang: 'Printer Epson L3210',
    alasan: 'Fasilitas cetak UKM',
    anggaran: 'Rp 3.500.000',
    prioritas: 'Rendah',
    status: 'Disetujui',
    pendingDi: 'Pembelian',
    sla: '-',
    slaOverdue: false,
  },
])

const urgentItems = ref([
  {
    id: 'PRM-2026-0512',
    barang: 'Lisensi Microsoft 365 E3',
    unit: 'BAA',
    sla: 'Terlambat 2 Hari',
    stage: 'App. WR2',
  },
  {
    id: 'PRM-2026-0515',
    barang: 'Server Dell PowerEdge R750',
    unit: 'Fak. Bisnis',
    sla: 'Sisa 12 Jam',
    stage: 'Verif. Biro 2',
  },
  {
    id: 'PRM-2026-0511',
    barang: 'Switch Cisco Catalyst',
    unit: 'FTI',
    sla: 'Sisa 14 Jam',
    stage: 'App. Kepala Biro',
  },
  {
    id: 'PRM-2026-0502',
    barang: 'Sistem RFID Perpustakaan',
    unit: 'Perpustakaan',
    sla: 'Sisa 1 Hari',
    stage: 'Verif. Biro 2',
  },
  {
    id: 'PRM-2026-0498',
    barang: 'Meja Rapat Oval',
    unit: 'Fak. Kedokteran',
    sla: 'Sisa 1 Hari',
    stage: 'App. WR2',
  },
])

const statusClass = (s) =>
  ({
    'Menunggu Verifikasi': 'bg-amber-50 text-amber-800 border-amber-200',
    'Pending Kepala Biro': 'bg-orange-50 text-orange-800 border-orange-200',
    'Pending WR2': 'bg-purple-50 text-purple-800 border-purple-200',
    'Revisi Unit Pemohon': 'bg-yellow-50 text-yellow-800 border-yellow-200',
    Disetujui: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    Ditolak: 'bg-rose-50 text-rose-800 border-rose-200',
  })[s] || 'bg-gray-50 text-gray-600 border-gray-200'

const priorityClass = (p) =>
  ({
    Tinggi: 'bg-rose-50 text-rose-700 border-rose-200',
    Sedang: 'bg-amber-50 text-amber-700 border-amber-200',
    Rendah: 'bg-emerald-50 text-emerald-700 border-emerald-200',
  })[p] || 'bg-gray-50 text-gray-500 border-gray-200'
</script>
