<template>
  <Biro2Layout>
    <div class="min-h-full bg-gray-50">
      <div class="border-b border-gray-200 bg-white px-8 py-4">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Dashboard Unit Kasir</h1>
            <p class="mt-1 text-sm font-medium uppercase tracking-widest text-gray-400">
              Pusat Kendali Invoice &amp; Pembayaran
            </p>
          </div>
          <div class="flex items-center gap-3">
            <span class="text-sm font-medium text-gray-400">{{ currentDateTime }}</span>
            <button
              type="button"
              :disabled="loading"
              class="border border-gray-300 px-3 py-2 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50"
              @click="fetchDashboard"
            >
              {{ loading ? 'Memuat...' : 'Muat ulang' }}
            </button>
          </div>
        </div>
      </div>

      <div class="mx-auto max-w-[1400px] space-y-5 px-8 py-6">
        <div
          v-if="error"
          class="flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          <span>{{ error }}</span>
          <button type="button" class="shrink-0 font-bold hover:underline" @click="fetchDashboard">
            Coba lagi
          </button>
        </div>

        <div
          v-if="loading && !dashboard"
          class="border border-gray-200 bg-white px-5 py-10 text-center text-sm text-gray-500"
        >
          Memuat ringkasan invoice dan pembayaran...
        </div>

        <template v-else-if="dashboard">
          <!-- SECTION 1: KPI -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
              v-for="kpi in kpiCards"
              :key="kpi.key"
              class="group flex h-full cursor-pointer flex-col border border-gray-200 bg-white p-5 transition-colors hover:border-gray-300"
            >
              <div class="mb-4 flex items-start justify-between">
                <div>
                  <p
                    class="text-xs font-bold uppercase leading-tight tracking-widest text-gray-400"
                  >
                    {{ kpi.label }}
                  </p>
                  <p v-if="kpi.sublabel" class="mt-0.5 text-xs text-gray-400">
                    {{ kpi.sublabel }}
                  </p>
                </div>
                <div :class="kpi.iconBg" class="flex h-7 w-7 shrink-0 items-center justify-center">
                  <svg
                    class="h-3.5 w-3.5"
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
                  <span class="text-4xl font-extralight tracking-tight text-gray-900">
                    {{ kpi.value }}
                  </span>
                  <p class="mt-1.5 text-sm tracking-tight text-gray-400">{{ kpi.desc }}</p>
                </div>
                <span
                  v-if="kpi.urgent > 0"
                  class="mb-1 ml-2 shrink-0 border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-bold text-rose-600"
                >
                  {{ kpi.urgent }} Mendesak
                </span>
              </div>
              <div class="mt-auto w-full pt-4">
                <div class="h-0.5 w-full bg-gray-100">
                  <div
                    :class="kpi.barColor"
                    :style="{ width: `${kpi.barPct}%` }"
                    class="h-full"
                  ></div>
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION 2: Invoice dengan jatuh tempo terdekat -->
          <div class="border border-gray-200 bg-white">
            <div
              class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-3.5"
            >
              <div>
                <h2 class="text-xs font-bold uppercase tracking-widest text-gray-700">
                  Invoice Jatuh Tempo / Terbaru
                </h2>
                <p class="mt-0.5 text-xs text-gray-400">
                  Jatuh tempo dihitung dari data invoice yang tersimpan.
                </p>
              </div>
              <router-link
                to="/biro2/kasir/invoice-pembayaran"
                class="shrink-0 text-sm font-semibold text-[#2F6B3F] hover:underline"
              >
                Kelola Invoice
              </router-link>
            </div>

            <div v-if="invoices.length === 0" class="px-5 py-10 text-center text-sm text-gray-500">
              Belum ada invoice yang dapat ditampilkan.
            </div>
            <div v-else class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr
                    class="border-b border-gray-100 bg-gray-50/50 text-xs font-bold uppercase tracking-widest text-gray-400"
                  >
                    <th class="whitespace-nowrap px-4 py-3">No Invoice</th>
                    <th class="px-4 py-3">Supplier</th>
                    <th class="whitespace-nowrap px-4 py-3">Jatuh Tempo</th>
                    <th class="whitespace-nowrap px-4 py-3">Nominal</th>
                    <th class="whitespace-nowrap px-4 py-3">Status</th>
                    <th class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                  <tr
                    v-for="invoice in invoices"
                    :key="invoice.invoice_id"
                    class="transition-colors hover:bg-gray-50/60"
                  >
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-gray-400">
                      {{ invoice.id }}
                    </td>
                    <td class="px-4 py-3 font-semibold text-gray-800">{{ invoice.supplier }}</td>
                    <td class="whitespace-nowrap px-4 py-3">
                      <span :class="dueDateClass(invoice.due_status)" class="text-sm font-semibold">
                        {{ invoice.due_date }}
                      </span>
                      <span
                        v-if="invoice.due_date_iso"
                        class="block text-[10px] font-normal text-gray-400"
                      >
                        {{ formatDate(invoice.due_date_iso) }}
                      </span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm font-semibold text-gray-800">
                      {{ invoice.total }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                      <span
                        :class="statusClass(invoice)"
                        class="border px-2 py-1 text-[9px] font-bold uppercase tracking-wide"
                      >
                        {{ statusLabel(invoice) }}
                      </span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                      <router-link
                        to="/biro2/kasir/invoice-pembayaran"
                        class="border border-[#2F6B3F] px-2.5 py-1 text-xs font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                      >
                        Bayar
                      </router-link>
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
              label="invoice"
              @change="goToDashboardPage"
            />
          </div>
        </template>
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup lang="ts">
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref } from 'vue'
import Biro2Layout from '../../../components/Layouts/Biro2/Biro2Layout.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import { getCurrentDateTime } from '../../../helper/helper'
import { useKasirDashboardStore } from '../../../stores/kasir-dashboard.store'
import type {
  KasirDashboardInvoice,
  KasirDashboardPagination,
} from '../../../stores/kasir-dashboard.store'

const store = useKasirDashboardStore()
const { dashboard, loading, error } = storeToRefs(store)
const currentDateTime = ref(getCurrentDateTime())
const invoices = computed(() => dashboard.value?.invoices ?? [])
const dashboardPerPage = 10
const currentPage = ref(1)
const pagination = computed<KasirDashboardPagination>(() => {
  const total = dashboard.value?.invoice_pagination?.total ?? invoices.value.length
  const lastPage = Math.max(1, Math.ceil(total / dashboardPerPage))
  const activePage = dashboard.value?.invoice_pagination?.current_page ?? currentPage.value
  const from = total > 0 ? (activePage - 1) * dashboardPerPage + 1 : null
  const to = total > 0 ? Math.min(activePage * dashboardPerPage, total) : null

  return (
    dashboard.value?.invoice_pagination ?? {
      current_page: activePage,
      per_page: dashboardPerPage,
      total,
      last_page: lastPage,
      from,
      to,
    }
  )
})

const percentage = (value: number, total: number): number => {
  if (value <= 0) return 0

  return Math.min(100, Math.round((value / Math.max(total, 1)) * 100))
}

const kpiCards = computed(() => {
  if (!dashboard.value) return []

  const summary = dashboard.value.summary
  const invoiceTotal = Math.max(summary.total_invoice_bulan_ini, 1)

  return [
    {
      key: 'masuk',
      label: 'Invoice Masuk',
      sublabel: 'Belum ada pembayaran',
      value: summary.invoice_masuk,
      desc: 'Menunggu pengecekan dan pembayaran',
      urgent: summary.invoice_terlambat,
      iconBg: 'bg-slate-100',
      iconColor: 'text-slate-600',
      barColor: 'bg-slate-400',
      barPct: percentage(summary.invoice_masuk, invoiceTotal),
      iconPath:
        'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
    },
    {
      key: 'dp',
      label: 'Menunggu DP',
      sublabel: 'Pembayaran tahap 1',
      value: summary.menunggu_dp,
      desc: 'Menunggu pembayaran pertama',
      urgent: summary.invoice_jatuh_tempo_hari_ini,
      iconBg: 'bg-amber-50',
      iconColor: 'text-amber-600',
      barColor: 'bg-amber-400',
      barPct: percentage(summary.menunggu_dp, Math.max(summary.invoice_belum_lunas, 1)),
      iconPath:
        'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    {
      key: 'pelunasan',
      label: 'Menunggu Pelunasan',
      sublabel: 'Pembayaran tahap akhir',
      value: summary.menunggu_pelunasan,
      desc: 'Menunggu pembayaran akhir',
      urgent: summary.invoice_terlambat,
      iconBg: 'bg-blue-50',
      iconColor: 'text-blue-600',
      barColor: 'bg-blue-400',
      barPct: percentage(summary.menunggu_pelunasan, Math.max(summary.invoice_belum_lunas, 1)),
      iconPath:
        'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 00-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
    },
    {
      key: 'selesai',
      label: 'Selesai Bulan Ini',
      sublabel: 'Pembayaran berhasil',
      value: summary.selesai_bulan_ini,
      desc: `Total nominal ${summary.total_nominal_bulan_ini}`,
      urgent: 0,
      iconBg: 'bg-[#2F6B3F]/10',
      iconColor: 'text-[#2F6B3F]',
      barColor: 'bg-[#2F6B3F]',
      barPct: percentage(summary.selesai_bulan_ini, summary.total_pembayaran_bulan_ini),
      iconPath: 'M5 13l4 4L19 7',
    },
  ]
})

const statusLabel = (invoice: KasirDashboardInvoice): string =>
  invoice.attention_reason ?? invoice.status

const statusClass = (invoice: KasirDashboardInvoice): string => {
  if (invoice.is_overdue) return 'bg-rose-50 text-rose-700 border-rose-200'
  if (invoice.statusCode === 'lunas') return 'bg-green-50 text-green-700 border-green-200'
  if (invoice.attention_reason === 'Menunggu DP') {
    return 'bg-amber-50 text-amber-800 border-amber-200'
  }

  return 'bg-blue-50 text-blue-700 border-blue-200'
}

const dueDateClass = (status: string): string =>
  ({
    overdue: 'text-rose-600',
    today: 'text-rose-600',
    upcoming: 'text-amber-700',
    paid: 'text-gray-500',
    none: 'text-gray-400',
  })[status] ?? 'text-gray-500'

const formatDate = (value: string | null): string => {
  if (!value) return 'Belum ditentukan'

  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(new Date(`${value}T00:00:00`))
}

const fetchDashboard = (): void => {
  void store.fetchDashboard({ page: currentPage.value, limit: dashboardPerPage })
}

const goToDashboardPage = (page: number): void => {
  currentPage.value = page
  fetchDashboard()
}

onMounted(fetchDashboard)
</script>
