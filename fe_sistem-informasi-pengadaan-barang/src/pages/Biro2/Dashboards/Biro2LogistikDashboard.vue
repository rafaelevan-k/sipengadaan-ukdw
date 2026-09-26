<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Dashboard Logistik & Inventaris</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Pusat Kendali Pengadaan & Distribusi
            </p>
          </div>
          <div class="flex items-center gap-3">
            <span class="text-sm text-gray-400 font-medium">{{ currentDateTime }}</span>
            <button
              type="button"
              :disabled="loading"
              class="border border-gray-300 px-3 py-1.5 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-50 disabled:cursor-wait disabled:opacity-60"
              @click="fetchDashboard"
            >
              {{ loading ? 'Memuat...' : 'Muat Ulang' }}
            </button>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-5">
        <div
          v-if="error"
          class="flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700"
        >
          <span>{{ error }}</span>
          <button type="button" class="font-bold hover:underline" @click="fetchDashboard">
            Coba lagi
          </button>
        </div>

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
              to="/biro2/logistik/proses-pengadaan"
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

        <!-- SECTION 3: Terbaru -->
        <div class="bg-white border border-gray-200">
          <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
            <div>
              <h2 class="text-xs font-bold text-gray-700 uppercase tracking-widest">
                Pengajuan Masuk Terbaru
              </h2>
              <p class="text-xs text-gray-400 mt-0.5">
                {{ approvalRequests.length }} permohonan aktif terbaru dari database
              </p>
            </div>
            <router-link
              to="/biro2/logistik/pengajuan-masuk"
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
                  <th class="px-4 py-3">Status</th>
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
                  <td class="px-4 py-3 whitespace-nowrap">
                    <span
                      class="text-[9px] font-bold px-2 py-1 border uppercase tracking-wide bg-amber-50 text-amber-800 border-amber-200"
                      >{{ req.status }}</span
                    >
                  </td>
                  <td class="px-4 py-3 text-right">
                    <button
                      class="text-xs font-bold text-[#2F6B3F] border border-[#2F6B3F] px-2.5 py-1 hover:bg-[#2F6B3F] hover:text-white transition-colors"
                    >
                      Proses
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <Biro2DistribusiBarang />
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import Biro2Layout from '../../../components/Layouts/Biro2/Biro2Layout.vue'
import Biro2DistribusiBarang from '../../../components/common/Biro2DistribusiBarang.vue'
import { getCurrentDateTime } from '../../../helper/helper'
import { useBiro2Store } from '../../../stores/biro2.store'

const currentDateTime = ref(getCurrentDateTime())
const store = useBiro2Store()
const { dashboard, loading, error } = storeToRefs(store)
const { fetchKepalaDashboard: fetchDashboard } = store

const summary = computed(() => dashboard.value?.summary ?? {
  waiting_verification: 0,
  requests_this_month: 0,
  urgent_verification: 0,
  waiting_head_approval: 0,
  waiting_wr2_approval: 0,
  urgent_approval: 0,
  active_purchases: 0,
  unpaid_invoices: 0,
  pending_payments: 0,
  active_distributions: 0,
  overdue_distributions: 0,
})

const kpiCards = computed(() => {
  const activeProcess = summary.value.waiting_verification
    + summary.value.waiting_head_approval
    + summary.value.waiting_wr2_approval
    + summary.value.active_purchases
    + summary.value.unpaid_invoices
    + summary.value.pending_payments
    + summary.value.active_distributions

  return [
    {
      key: 'verifikasi',
      label: 'Menunggu Verifikasi',
      sublabel: 'Permohonan baru di Biro 2',
      value: summary.value.waiting_verification,
      desc: `${summary.value.requests_this_month} permohonan bulan ini`,
      urgent: summary.value.urgent_verification,
      iconBg: 'bg-amber-50',
      iconColor: 'text-amber-600',
      barColor: 'bg-amber-400',
      barPct: summary.value.waiting_verification > 0 ? 100 : 0,
      iconPath:
        'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
    },
    {
      key: 'pembelian',
      label: 'Pembelian Diproses',
      sublabel: 'Pemilihan Supplier & PO',
      value: summary.value.active_purchases,
      desc: 'Sedang berjalan',
      urgent: 0,
      iconBg: 'bg-blue-50',
      iconColor: 'text-blue-600',
      barColor: 'bg-blue-400',
      barPct: summary.value.active_purchases > 0 ? 100 : 0,
      iconPath:
        'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
    },
    {
      key: 'distribusi',
      label: 'Distribusi Aktif',
      sublabel: 'PO selesai yang siap diproses',
      value: summary.value.active_distributions,
      desc: `${summary.value.overdue_distributions} distribusi melewati tanggal`,
      urgent: summary.value.overdue_distributions,
      iconBg: 'bg-rose-50',
      iconColor: 'text-rose-600',
      barColor: 'bg-rose-400',
      barPct: summary.value.active_distributions > 0 ? 100 : 0,
      iconPath:
        'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10',
    },
    {
      key: 'aktif',
      label: 'Proses Aktif',
      sublabel: 'Total pengadaan berjalan',
      value: activeProcess,
      desc: 'Dihitung dari data database terbaru',
      urgent: 0,
      iconBg: 'bg-[#2F6B3F]/10',
      iconColor: 'text-[#2F6B3F]',
      barColor: 'bg-[#2F6B3F]',
      barPct: activeProcess > 0 ? 100 : 0,
      iconPath: 'M13 10V3L4 14h7v7l9-11h-7z',
    },
  ]
})

const pipeline = computed(() => dashboard.value?.pipeline ?? [])

const statusLabels = {
  diajukan: 'Diajukan',
  menunggu_verifikasi_biro_2: 'Menunggu Verifikasi',
  menunggu_approval_kepala_biro_2: 'Pending Kepala Biro',
  menunggu_approval_wr2: 'Pending WR2',
  revisi_unit_pemohon: 'Revisi',
  disetujui: 'Disetujui',
  ditolak: 'Ditolak',
}

const approvalRequests = computed(() =>
  (dashboard.value?.approval_requests ?? []).map((request) => ({
    id: request.reference,
    unit: request.applicant,
    barang: request.item,
    status: statusLabels[request.status] ?? request.status,
  })),
)

onMounted(fetchDashboard)
</script>
