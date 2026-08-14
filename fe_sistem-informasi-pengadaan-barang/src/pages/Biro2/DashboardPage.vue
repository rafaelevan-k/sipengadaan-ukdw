<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Dashboard</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Pusat Kendali Operasional Pengadaan — Biro 2 UKDW
            </p>
          </div>
          <div class="flex items-center gap-3">
            <span class="text-sm text-gray-400 font-medium">{{ currentDateTime }}</span>
            <div class="w-px h-4 bg-gray-200"></div>
            <button
              class="text-sm font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-50 transition-colors flex items-center gap-1.5"
            >
              <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                />
              </svg>
              Export Laporan
            </button>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-5">
        <!-- SECTION 1: 4 Critical KPI Cards -->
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
                <p v-if="kpi.sublabel" class="text-xs text-gray-400 mt-0.5">{{ kpi.sublabel }}</p>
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
              <span
                v-if="kpi.urgent > 0"
                class="text-xs font-bold text-rose-600 border border-rose-200 bg-rose-50 px-2 py-0.5 mb-1 shrink-0 ml-2"
                >{{ kpi.urgent }} Mendesak</span
              >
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

        <!-- SECTION 2: Compact Procurement Pipeline -->
        <div class="bg-white border border-gray-200 px-6 py-4">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h2 class="text-xs font-bold text-gray-700 uppercase tracking-widest">
                Alur Pengadaan Aktif
              </h2>
              <p class="text-xs text-gray-400 mt-0.5">
                Status permohonan di setiap tahap proses pengadaan
              </p>
            </div>
            <router-link
              :to="{ name: 'KepalaProsesPengadaan' }"
              class="text-sm text-[#2F6B3F] font-semibold hover:underline"
              >Lihat Detail →</router-link
            >
          </div>
          <div class="flex items-stretch overflow-x-auto gap-0 pb-1">
            <div
              v-for="(stage, idx) in pipeline"
              :key="stage.key"
              class="flex items-center shrink-0"
            >
              <div
                :class="[
                  'border px-3 py-2 min-w-[100px] cursor-pointer transition-all',
                  stage.count > 0 ? 'border-gray-200 hover:border-gray-300' : 'border-gray-100',
                ]"
              >
                <div class="flex items-center justify-between mb-1.5">
                  <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest">{{
                    stage.key
                  }}</span>
                  <div class="flex items-center gap-1">
                    <span v-if="stage.urgent" class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                    <span
                      :class="stage.count > 0 ? 'text-gray-700 font-bold' : 'text-gray-300'"
                      class="text-sm font-semibold"
                      >{{ stage.count }}</span
                    >
                  </div>
                </div>
                <p class="text-xs font-medium text-gray-600 leading-tight">{{ stage.label }}</p>
                <div class="mt-1.5 h-0.5 bg-gray-100">
                  <div
                    :class="stage.urgent ? 'bg-rose-400' : 'bg-[#2F6B3F]/40'"
                    :style="{ width: stage.count > 0 ? '100%' : '0%' }"
                    class="h-full"
                  ></div>
                </div>
              </div>
              <div v-if="idx < pipeline.length - 1" class="px-0.5 shrink-0">
                <svg
                  class="w-3 h-3 text-gray-300"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M9 5l7 7-7 7"
                  />
                </svg>
              </div>
            </div>
          </div>
        </div>

        <!-- SECTION 3 + 4: Approval Table + Activity Feed (side by side) -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
          <!-- Left: Approval Monitoring Table (span 2) -->
          <div class="xl:col-span-2 bg-white border border-gray-200">
            <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
              <div>
                <h2 class="text-xs font-bold text-gray-700 uppercase tracking-widest">
                  Monitoring Persetujuan
                </h2>
                <p class="text-xs text-gray-400 mt-0.5">5 permohonan aktif terbaru</p>
              </div>
              <router-link
                :to="{ name: 'KepalaPengajuanMasuk' }"
                class="text-sm text-[#2F6B3F] font-semibold hover:underline"
                >Lihat Semua →</router-link
              >
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr
                    class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50/50"
                  >
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Unit / Barang</th>
                    <th class="px-4 py-3">Estimasi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Pending di</th>
                    <th class="px-4 py-3">SLA</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                  <tr
                    v-for="req in approvalRequests"
                    :key="req.id"
                    class="hover:bg-gray-50/60 transition-colors"
                  >
                    <td class="px-4 py-3 font-mono text-gray-400 text-xs whitespace-nowrap">
                      {{ req.id }}
                    </td>
                    <td class="px-4 py-3">
                      <p class="font-semibold text-gray-800 leading-tight text-sm">
                        {{ req.barang }}
                      </p>
                      <p class="text-gray-400 text-xs mt-0.5">{{ req.unit }}</p>
                    </td>
                    <td class="px-4 py-3 font-semibold text-gray-700 whitespace-nowrap text-sm">
                      {{ req.anggaran }}
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                      <span
                        :class="statusClass(req.status)"
                        class="text-[9px] font-bold px-2 py-1 border uppercase tracking-wide"
                        >{{ req.status }}</span
                      >
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-sm whitespace-nowrap">
                      {{ req.pendingDi || '—' }}
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                      <span
                        :class="req.slaOverdue ? 'text-rose-600 font-bold' : 'text-gray-500'"
                        class="text-sm"
                        >{{ req.sla }}</span
                      >
                    </td>
                    <td class="px-4 py-3 text-right">
                      <button
                        class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F] px-2.5 py-1 hover:bg-[#2F6B3F] hover:text-white transition-colors"
                      >
                        Detail
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Right: Recent Activity Feed -->
          <div class="bg-white border border-gray-200">
            <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
              <div>
                <h2 class="text-xs font-bold text-gray-700 uppercase tracking-widest">
                  Aktivitas Terkini
                </h2>
                <p class="text-xs text-gray-400 mt-0.5">5 aktivitas terakhir</p>
              </div>
              <router-link
                :to="{ name: 'KepalaLogAktivitas' }"
                class="text-sm text-[#2F6B3F] font-semibold hover:underline"
                >Semua →</router-link
              >
            </div>
            <div class="p-4 space-y-0 relative">
              <div class="absolute left-[26px] top-6 bottom-6 w-px bg-gray-100"></div>
              <div v-for="(evt, idx) in activities" :key="idx" class="relative flex gap-3 pb-4">
                <div class="relative z-10 flex-shrink-0 mt-0.5">
                  <div
                    :class="evt.dotColor"
                    class="w-2.5 h-2.5 rounded-full border-2 border-white shadow-sm"
                  ></div>
                </div>
                <div class="flex-1 min-w-0">
                  <p class="text-sm text-gray-700 leading-snug">
                    <span :class="evt.actorColor" class="font-bold">{{ evt.actor }} - </span>
                    <span class="text-gray-600"> {{ evt.action }}</span>
                  </p>
                  <p class="text-xs font-mono text-gray-400 mt-0.5">{{ evt.ref }}</p>
                  <p class="text-xs text-gray-400 mt-0.5">{{ evt.time }}</p>
                </div>
              </div>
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
import { getCurrentDateTime } from '../../helper/helper'

const currentDateTime = ref(getCurrentDateTime())

const kpiCards = ref([
  {
    key: 'verifikasi',
    label: 'Menunggu Verifikasi',
    sublabel: 'Permohonan baru di Biro 2',
    value: 12,
    desc: 'dari 47 permohonan bulan ini',
    urgent: 3,
    iconBg: 'bg-amber-50',
    iconColor: 'text-amber-600',
    barColor: 'bg-amber-400',
    barPct: 100,
    iconPath:
      'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  },
  {
    key: 'approval',
    label: 'Menunggu Approval',
    sublabel: 'Kepala Biro 2 + WR2',
    value: 13,
    desc: '8 di Kepala Biro · 5 di WR2',
    urgent: 2,
    iconBg: 'bg-purple-50',
    iconColor: 'text-purple-600',
    barColor: 'bg-purple-400',
    barPct: 100,
    iconPath:
      'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
  },
  {
    key: 'pembelian',
    label: 'Pembelian Diproses',
    sublabel: 'Transaksi pengadaan aktif',
    value: 9,
    desc: 'Total Rp 892M dalam proses',
    urgent: 0,
    iconBg: 'bg-blue-50',
    iconColor: 'text-blue-600',
    barColor: 'bg-blue-400',
    barPct: 65,
    iconPath:
      'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
  },
  {
    key: 'issue',
    label: 'Issue Operasional',
    sublabel: 'Invoice · Distribusi · SLA',
    value: 20,
    desc: '6 invoice · 11 distribusi · 3 SLA',
    urgent: 3,
    iconBg: 'bg-rose-50',
    iconColor: 'text-rose-600',
    barColor: 'bg-rose-400',
    barPct: 100,
    iconPath:
      'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
  },
])

const pipeline = ref([
  { key: '01', label: 'Permohonan', count: 47, urgent: false },
  { key: '02', label: 'Verifikasi', count: 12, urgent: true },
  { key: '03', label: 'Approval Kepala', count: 8, urgent: false },
  { key: '04', label: 'Approval WR2', count: 5, urgent: false },
  { key: '05', label: 'Pembelian', count: 9, urgent: false },
  { key: '06', label: 'Invoice', count: 6, urgent: true },
  { key: '07', label: 'Pembayaran', count: 4, urgent: false },
  { key: '08', label: 'Distribusi', count: 11, urgent: true },
  { key: '09', label: 'Selesai', count: 56, urgent: false },
])

const approvalRequests = ref([
  {
    id: 'PRM-2026-0512',
    unit: 'FTI',
    barang: 'Server Dell PowerEdge R750',
    anggaran: 'Rp 348.000.000',
    status: 'Pending WR2',
    pendingDi: 'Wakil Rektor 2',
    sla: '1 hari',
    slaOverdue: true,
  },
  {
    id: 'PRM-2026-0508',
    unit: 'BAA',
    barang: 'Lisensi Microsoft 365 E3',
    anggaran: 'Rp 126.000.000',
    status: 'Pending Kepala Biro',
    pendingDi: 'Kepala Biro 2',
    sla: '3 hari',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0505',
    unit: 'Fak. Bisnis',
    barang: 'Proyektor Epson EB-1485Fi',
    anggaran: 'Rp 89.600.000',
    status: 'Menunggu Verifikasi',
    pendingDi: 'Biro 2',
    sla: '5 hari',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0503',
    unit: 'Perpustakaan',
    barang: 'Sistem RFID Koleksi',
    anggaran: 'Rp 215.000.000',
    status: 'Revisi',
    pendingDi: 'Unit Pemohon',
    sla: 'Menunggu',
    slaOverdue: false,
  },
  {
    id: 'PRM-2026-0429',
    unit: 'Kerumahtanggaan',
    barang: 'AC Daikin 2 PK Inverter',
    anggaran: 'Rp 68.000.000',
    status: 'Disetujui',
    pendingDi: '',
    sla: '—',
    slaOverdue: false,
  },
])

const statusClass = (s) =>
  ({
    'Menunggu Verifikasi': 'bg-amber-50 text-amber-800 border-amber-200',
    'Pending Kepala Biro': 'bg-orange-50 text-orange-800 border-orange-200',
    'Pending WR2': 'bg-purple-50 text-purple-800 border-purple-200',
    Revisi: 'bg-yellow-50 text-yellow-800 border-yellow-200',
    Disetujui: 'bg-green-50 text-green-800 border-green-200',
    Ditolak: 'bg-rose-50 text-rose-800 border-rose-200',
  })[s] || 'bg-gray-50 text-gray-600 border-gray-200'

const activities = ref([
  {
    actor: 'Biro 2',
    action: 'mendistribusikan barang ke FTI',
    ref: 'DST-2026-018',
    time: '10 menit lalu',
    dotColor: 'bg-[#2F6B3F]',
    actorColor: 'text-[#2F6B3F]',
  },
  {
    actor: 'Unit Kasir',
    action: 'mengkonfirmasi pelunasan invoice',
    ref: 'INV-2026-039',
    time: '45 menit lalu',
    dotColor: 'bg-blue-500',
    actorColor: 'text-blue-700',
  },
  {
    actor: 'WR2',
    action: 'memberikan approval final',
    ref: 'PRM-2026-0501',
    time: '2 jam lalu',
    dotColor: 'bg-amber-500',
    actorColor: 'text-amber-700',
  },
  {
    actor: 'Biro 2',
    action: 'menerbitkan Purchase Order',
    ref: 'PBL-2026-041',
    time: '3 jam lalu',
    dotColor: 'bg-[#2F6B3F]',
    actorColor: 'text-[#2F6B3F]',
  },
  {
    actor: 'FTI',
    action: 'mengajukan permohonan baru',
    ref: 'PRM-2026-0512',
    time: 'Kemarin, 14.32',
    dotColor: 'bg-slate-400',
    actorColor: 'text-slate-600',
  },
])
</script>
