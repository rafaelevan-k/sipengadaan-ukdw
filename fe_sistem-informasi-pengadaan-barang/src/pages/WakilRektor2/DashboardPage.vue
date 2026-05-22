<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
      <div>
        <h1 class="text-2xl font-light tracking-tight text-gray-900">Dashboard Eksekutif</h1>
        <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
          Wakil Rektor 2 — Sistem Informasi Pengadaan
        </p>
      </div>
      <div class="flex items-center gap-3">
        <span class="text-sm text-gray-400 font-medium">{{ currentDateTime }}</span>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-4 gap-4">
      <div
        v-for="kpi in kpiCards"
        :key="kpi.key"
        class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors shadow-sm"
      >
        <div class="flex justify-between items-start mb-4">
          <div>
            <p class="text-xs font-bold text-gray-500 uppercase tracking-widest leading-tight">
              {{ kpi.label }}
            </p>
            <p v-if="kpi.sublabel" class="text-xs text-gray-400 mt-0.5">{{ kpi.sublabel }}</p>
          </div>
          <div
            :class="kpi.iconBg"
            class="w-8 h-8 rounded flex items-center justify-center shrink-0"
          >
            <svg
              class="w-4 h-4"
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
        <div>
          <span class="text-3xl font-extralight tracking-tight text-gray-900">{{ kpi.value }}</span>
          <p class="text-sm text-gray-500 mt-1 tracking-tight">{{ kpi.desc }}</p>
        </div>
      </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-3 gap-6">
      <!-- Left Column: Approval Mendesak (span 2) -->
      <div class="col-span-2 space-y-6">
        <!-- Approval Final Mendesak -->
        <div class="bg-white border border-gray-200 shadow-sm">
          <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
            <div>
              <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
                Approval Final Mendesak
              </h2>
              <p class="text-xs text-gray-500 mt-0.5">Membutuhkan keputusan Wakil Rektor 2</p>
            </div>
            <router-link
              to="/wr2/approval-final"
              class="text-sm text-[#2F6B3F] font-semibold hover:underline"
              >Lihat Semua →</router-link
            >
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr
                  class="text-xs font-bold text-gray-500 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                >
                  <th class="px-4 py-3">ID / Unit</th>
                  <th class="px-4 py-3">Barang Utama</th>
                  <th class="px-4 py-3">Estimasi Anggaran</th>
                  <th class="px-4 py-3">SLA</th>
                  <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="req in urgentApprovals"
                  :key="req.id"
                  class="hover:bg-gray-50/50 transition-colors"
                >
                  <td class="px-4 py-3">
                    <p class="font-mono text-gray-500 text-xs">{{ req.id }}</p>
                    <p class="font-semibold text-gray-800 mt-0.5 text-sm">{{ req.unit }}</p>
                  </td>
                  <td class="px-4 py-3">
                    <p class="font-medium text-gray-800 text-sm">{{ req.barang }}</p>
                    <p class="text-gray-500 text-xs mt-0.5 truncate max-w-[150px]">
                      {{ req.alasan }}
                    </p>
                  </td>
                  <td class="px-4 py-3 font-semibold text-gray-800 whitespace-nowrap">
                    {{ req.anggaran }}
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap">
                    <span
                      :class="
                        req.slaOverdue
                          ? 'text-rose-600 font-bold bg-rose-50 px-2 py-1 border border-rose-200'
                          : 'text-amber-600 font-bold bg-amber-50 px-2 py-1 border border-amber-200'
                      "
                      class="text-xs uppercase"
                      >{{ req.sla }}</span
                    >
                  </td>
                  <td class="px-4 py-3 text-right space-x-2">
                    <button
                      class="text-xs font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-100 transition-colors"
                    >
                      Detail
                    </button>
                    <button
                      class="text-xs font-bold text-white bg-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#245230] transition-colors"
                    >
                      Setujui
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Ringkasan Anggaran -->
        <div class="bg-white border border-gray-200 shadow-sm">
          <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
              Ringkasan Anggaran Pengadaan
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">Realisasi vs Target Tahun 2026</p>
          </div>
          <div class="p-5 flex items-center justify-between gap-8">
            <!-- Budget Stats -->
            <div class="flex-1 space-y-4">
              <div>
                <div class="flex justify-between text-sm font-semibold text-gray-600 mb-1">
                  <span>Anggaran Disetujui</span>
                  <span class="text-gray-900">Rp 1.250.000.000</span>
                </div>
                <div class="h-2 w-full bg-gray-100 rounded-full overflow-hidden">
                  <div class="h-full bg-[#2F6B3F] w-[45%]"></div>
                </div>
              </div>
              <div>
                <div class="flex justify-between text-sm font-semibold text-gray-600 mb-1">
                  <span>Menunggu Keputusan</span>
                  <span class="text-amber-600">Rp 348.000.000</span>
                </div>
                <div class="h-2 w-full bg-gray-100 rounded-full overflow-hidden">
                  <div class="h-full bg-amber-400 w-[15%]"></div>
                </div>
              </div>
              <div>
                <div class="flex justify-between text-sm font-semibold text-gray-600 mb-1">
                  <span>Ditolak / Dibatalkan</span>
                  <span class="text-rose-600">Rp 85.000.000</span>
                </div>
                <div class="h-2 w-full bg-gray-100 rounded-full overflow-hidden">
                  <div class="h-full bg-rose-400 w-[5%]"></div>
                </div>
              </div>
            </div>

            <!-- Unit Spending Mini-table -->
            <div class="w-1/2 border-l border-gray-100 pl-6">
              <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-3">
                Top Serapan per Unit
              </p>
              <div class="space-y-2">
                <div class="flex justify-between items-center border-b border-gray-50 pb-2">
                  <span class="text-sm font-medium text-gray-700"
                    >Fakultas Teknologi Informasi</span
                  >
                  <span class="text-sm font-semibold text-gray-900">Rp 450M</span>
                </div>
                <div class="flex justify-between items-center border-b border-gray-50 pb-2">
                  <span class="text-sm font-medium text-gray-700"
                    >Biro Administrasi Akademik</span
                  >
                  <span class="text-sm font-semibold text-gray-900">Rp 210M</span>
                </div>
                <div class="flex justify-between items-center border-b border-gray-50 pb-2">
                  <span class="text-sm font-medium text-gray-700">Fakultas Bisnis</span>
                  <span class="text-sm font-semibold text-gray-900">Rp 185M</span>
                </div>
                <div class="flex justify-between items-center">
                  <span class="text-sm font-medium text-gray-700">Perpustakaan</span>
                  <span class="text-sm font-semibold text-gray-900">Rp 120M</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Aktivitas Terbaru -->
      <div class="bg-white border border-gray-200 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-100">
          <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
            Aktivitas Terkini
          </h2>
          <p class="text-xs text-gray-500 mt-0.5">Jejak audit dan pergerakan permohonan</p>
        </div>
        <div class="p-5 space-y-0 relative">
          <div class="absolute left-[29px] top-7 bottom-6 w-px bg-gray-200"></div>
          <div
            v-for="(evt, idx) in activities"
            :key="idx"
            class="relative flex gap-4 pb-5 last:pb-0"
          >
            <div class="relative z-10 flex-shrink-0 mt-0.5">
              <div
                :class="evt.dotColor"
                class="w-3 h-3 rounded-full border-[3px] border-white shadow-sm ring-1 ring-gray-200"
              ></div>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm text-gray-800 leading-relaxed">
                <span :class="evt.actorColor" class="font-bold">{{ evt.actor }} - </span>
                <span class="text-gray-600"> {{ evt.action }}</span>
              </p>
              <div class="mt-1 flex items-center gap-2">
                <span class="text-xs font-mono text-[#2F6B3F] bg-[#2F6B3F]/10 px-1.5 py-0.5">{{
                  evt.ref
                }}</span>
                <span class="text-xs text-gray-400">{{ evt.time }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const currentDateTime = ref(
  new Date().toLocaleString('id-ID', { dateStyle: 'full', timeStyle: 'short' }),
)

const kpiCards = ref([
  {
    key: 'menunggu',
    label: 'Menunggu Approval',
    sublabel: 'Butuh keputusan final',
    value: 5,
    desc: '3 mendesak (SLA < 1 hari)',
    iconBg: 'bg-purple-100',
    iconColor: 'text-purple-700',
    iconPath:
      'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
  },
  {
    key: 'nilai_menunggu',
    label: 'Nilai Menunggu',
    sublabel: 'Estimasi total permohonan',
    value: 'Rp 348M',
    desc: 'Dari 5 pengajuan',
    iconBg: 'bg-amber-100',
    iconColor: 'text-amber-700',
    iconPath:
      'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  },
  {
    key: 'disetujui',
    label: 'Disetujui Bulan Ini',
    sublabel: 'Total permohonan disahkan',
    value: 18,
    desc: 'Total nilai Rp 1.25M',
    iconBg: 'bg-[#2F6B3F]/20',
    iconColor: 'text-[#2F6B3F]',
    iconPath: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
  },
  {
    key: 'pengajuan_saya',
    label: 'Pengajuan Saya',
    sublabel: 'Status pengadaan WR2',
    value: 2,
    desc: '1 Proses Pembelian, 1 Selesai',
    iconBg: 'bg-blue-100',
    iconColor: 'text-blue-700',
    iconPath: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
  },
])

const urgentApprovals = ref([
  {
    id: 'PRM-2026-0512',
    unit: 'FTI',
    barang: 'Server Dell PowerEdge R750',
    alasan: 'Pembaruan server utama lab jaringan',
    anggaran: 'Rp 348.000.000',
    sla: 'Sisa 4 Jam',
    slaOverdue: true,
  },
  {
    id: 'PRM-2026-0510',
    unit: 'Fakultas Kedokteran',
    barang: 'Manekin Anatomi',
    alasan: 'Alat peraga praktikum angkatan baru',
    anggaran: 'Rp 125.000.000',
    sla: 'Sisa 1 Hari',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0508',
    unit: 'Biro Administrasi Akademik',
    barang: 'Lisensi Microsoft 365 E3',
    alasan: 'Perpanjangan lisensi tahunan staf',
    anggaran: 'Rp 126.000.000',
    sla: 'Sisa 2 Hari',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0505',
    unit: 'Fakultas Bisnis',
    barang: 'Renovasi Ruang Rapat',
    alasan: 'Perbaikan plafon dan instalasi proyektor',
    anggaran: 'Rp 89.600.000',
    sla: 'Sisa 3 Hari',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0501',
    unit: 'Perpustakaan',
    barang: 'Sistem RFID Koleksi',
    alasan: 'Otomatisasi peminjaman buku',
    anggaran: 'Rp 215.000.000',
    sla: 'Sisa 5 Hari',
    slaOverdue: false,
  },
])

const activities = ref([
  {
    actor: 'Wakil Rektor 2',
    action: 'memberikan approval final untuk pengadaan',
    ref: 'PRM-2026-0490',
    time: '1 jam lalu',
    dotColor: 'bg-[#2F6B3F]',
    actorColor: 'text-gray-900',
  },
  {
    actor: 'Wakil Rektor 2',
    action: 'mengajukan permohonan pengadaan baru',
    ref: 'PRM-2026-0515',
    time: '3 jam lalu',
    dotColor: 'bg-blue-500',
    actorColor: 'text-gray-900',
  },
  {
    actor: 'Kepala Biro 2',
    action: 'meneruskan permohonan ke WR2',
    ref: 'PRM-2026-0512',
    time: 'Kemarin, 15:30',
    dotColor: 'bg-purple-500',
    actorColor: 'text-gray-700',
  },
  {
    actor: 'Wakil Rektor 2',
    action: 'menolak pengajuan dengan catatan',
    ref: 'PRM-2026-0485',
    time: '20 Mei, 10:15',
    dotColor: 'bg-rose-500',
    actorColor: 'text-gray-900',
  },
  {
    actor: 'FTI',
    action: 'mengajukan permohonan baru',
    ref: 'PRM-2026-0512',
    time: '19 Mei, 09:00',
    dotColor: 'bg-slate-400',
    actorColor: 'text-gray-700',
  },
])
</script>
