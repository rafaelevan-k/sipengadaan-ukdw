<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Dashboard Unit Kasir</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Pusat Kendali Invoice & Pembayaran
            </p>
          </div>
          <div class="flex items-center gap-3">
            <span class="text-sm text-gray-400 font-medium">{{ currentDateTime }}</span>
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

        <!-- SECTION 2: Invoice Terbaru -->
        <div class="bg-white border border-gray-200">
          <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
            <div>
              <h2 class="text-xs font-bold text-gray-700 uppercase tracking-widest">
                Invoice Jatuh Tempo / Terbaru
              </h2>
              <p class="text-xs text-gray-400 mt-0.5">Daftar tagihan yang perlu segera diproses</p>
            </div>
            <router-link
              to="/biro2/kasir/invoice-pembayaran"
              class="text-sm text-[#2F6B3F] font-semibold hover:underline"
              >Kelola Invoice →</router-link
            >
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr
                  class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50/50"
                >
                  <th class="px-4 py-3">No Invoice</th>
                  <th class="px-4 py-3">Supplier</th>
                  <th class="px-4 py-3">Jatuh Tempo</th>
                  <th class="px-4 py-3">Nominal</th>
                  <th class="px-4 py-3">Status</th>
                  <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="inv in invoices"
                  :key="inv.id"
                  class="hover:bg-gray-50/60 transition-colors"
                >
                  <td class="px-4 py-3 font-mono text-gray-400 text-xs whitespace-nowrap">
                    {{ inv.id }}
                  </td>
                  <td class="px-4 py-3 font-semibold text-gray-800">
                    {{ inv.supplier }}
                  </td>
                  <td class="px-4 py-3 font-semibold text-rose-600 whitespace-nowrap text-sm">
                    {{ inv.dueDate }}
                  </td>
                  <td class="px-4 py-3 font-semibold text-gray-800 text-sm">
                    {{ inv.nominal }}
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap">
                    <span
                      class="text-[9px] font-bold px-2 py-1 border uppercase tracking-wide bg-amber-50 text-amber-800 border-amber-200"
                      >{{ inv.status }}</span
                    >
                  </td>
                  <td class="px-4 py-3 text-right">
                    <button
                      class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F] px-2.5 py-1 hover:bg-[#2F6B3F] hover:text-white transition-colors"
                    >
                      Bayar
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>
  </Biro2Layout>
</template>

<script setup>
import { ref } from 'vue'
import Biro2Layout from '../../../components/Layouts/Biro2/Biro2Layout.vue'
import { getCurrentDateTime } from '../../../helper/helper'

const currentDateTime = ref(getCurrentDateTime())

const kpiCards = ref([
  {
    key: 'masuk',
    label: 'Invoice Masuk',
    sublabel: 'Belum diproses',
    value: 6,
    desc: 'Menunggu pengecekan kelengkapan',
    urgent: 2,
    iconBg: 'bg-slate-100',
    iconColor: 'text-slate-600',
    barColor: 'bg-slate-400',
    barPct: 30,
    iconPath:
      'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
  },
  {
    key: 'dp',
    label: 'Menunggu DP',
    sublabel: 'Pembayaran Tahap 1',
    value: 4,
    desc: 'Batas waktu hari ini',
    urgent: 4,
    iconBg: 'bg-amber-50',
    iconColor: 'text-amber-600',
    barColor: 'bg-amber-400',
    barPct: 80,
    iconPath:
      'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  },
  {
    key: 'pelunasan',
    label: 'Menunggu Pelunasan',
    sublabel: 'Pembayaran Tahap Akhir',
    value: 8,
    desc: 'Syarat distribusi selesai',
    urgent: 1,
    iconBg: 'bg-blue-50',
    iconColor: 'text-blue-600',
    barColor: 'bg-blue-400',
    barPct: 65,
    iconPath:
      'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
  },
  {
    key: 'selesai',
    label: 'Selesai Bulan Ini',
    sublabel: 'Total pembayaran berhasil',
    value: 24,
    desc: 'Total nominal Rp 4.2M',
    urgent: 0,
    iconBg: 'bg-[#2F6B3F]/10',
    iconColor: 'text-[#2F6B3F]',
    barColor: 'bg-[#2F6B3F]',
    barPct: 100,
    iconPath:
      'M5 13l4 4L19 7',
  },
])

const invoices = ref([
  {
    id: 'INV/2026/05/112',
    supplier: 'PT Datascrip',
    dueDate: 'Hari ini',
    nominal: 'Rp 89.000.000',
    status: 'Menunggu DP',
  },
  {
    id: 'INV/2026/05/108',
    supplier: 'CV Maju Bersama',
    dueDate: 'Besok',
    nominal: 'Rp 14.500.000',
    status: 'Menunggu Pelunasan',
  },
  {
    id: 'INV/2026/05/095',
    supplier: 'PT Wahana Makmur',
    dueDate: '2 hari lagi',
    nominal: 'Rp 45.000.000',
    status: 'Menunggu DP',
  },
])
</script>
