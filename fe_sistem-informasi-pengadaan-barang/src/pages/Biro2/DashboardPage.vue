<template>
  <Biro2Layout>
    <div class="min-h-full bg-gray-50">
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Dashboard</h1>
            <p class="mt-1 text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
              Pusat Kendali Operasional Pengadaan — Biro 2 UKDW
            </p>
          </div>
          <div class="flex items-center gap-3">
            <span class="hidden text-sm font-medium text-gray-400 md:inline">{{
              currentDateTime
            }}</span>
            <div class="hidden h-4 w-px bg-gray-200 md:block"></div>
            <button
              type="button"
              :disabled="loading"
              class="flex items-center gap-1.5 border border-gray-300 px-3 py-1.5 text-sm font-bold text-gray-600 transition-colors hover:bg-gray-50 disabled:cursor-wait disabled:opacity-60"
              @click="fetchKepalaDashboard"
            >
              <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                />
              </svg>
              {{ loading ? 'Memuat...' : 'Muat Ulang' }}
            </button>
          </div>
        </div>
      </div>

      <main class="mx-auto max-w-[1400px] space-y-5 px-5 py-6 lg:px-8">
        <div
          v-if="error"
          class="flex items-center justify-between gap-4 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          <span>{{ error }}</span>
          <button
            type="button"
            class="shrink-0 font-bold hover:underline"
            @click="fetchKepalaDashboard"
          >
            Coba lagi
          </button>
        </div>

        <div v-if="loading && !dashboard" class="border border-gray-200 bg-white p-10 text-center">
          <div
            class="mx-auto mb-3 h-6 w-6 animate-spin rounded-full border-2 border-gray-200 border-t-[#2F6B3F]"
          ></div>
          <p class="text-sm font-semibold text-gray-600">Memuat data dashboard dari database...</p>
        </div>

        <template v-else-if="dashboard">
          <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article
              v-for="kpi in kpiCards"
              :key="kpi.key"
              class="flex h-full flex-col border border-gray-200 bg-white p-5 transition-colors hover:border-gray-300"
            >
              <div class="mb-4 flex items-start justify-between">
                <div>
                  <p
                    class="text-xs font-bold uppercase leading-tight tracking-widest text-gray-400"
                  >
                    {{ kpi.label }}
                  </p>
                  <p class="mt-0.5 text-xs text-gray-400">{{ kpi.sublabel }}</p>
                </div>
                <div :class="kpi.iconBg" class="flex h-7 w-7 shrink-0 items-center justify-center">
                  <svg
                    :class="kpi.iconColor"
                    class="h-3.5 w-3.5"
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
              <div class="flex items-end justify-between gap-2">
                <div>
                  <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                    kpi.value
                  }}</span>
                  <p class="mt-1.5 text-sm tracking-tight text-gray-400">{{ kpi.desc }}</p>
                </div>
                <span
                  v-if="kpi.urgent > 0"
                  class="mb-1 shrink-0 border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-bold text-rose-600"
                >
                  {{ kpi.urgent }} Mendesak
                </span>
              </div>
              <div class="mt-auto w-full pt-4">
                <div class="h-0.5 w-full bg-gray-100">
                  <div
                    :class="kpi.barColor"
                    :style="{ width: kpi.value > 0 ? '100%' : '0%' }"
                    class="h-full"
                  ></div>
                </div>
              </div>
            </article>
          </section>

          <section class="border border-gray-200 bg-white px-5 py-4 lg:px-6">
            <div class="mb-4 flex items-center justify-between">
              <div>
                <h2 class="text-xs font-bold uppercase tracking-widest text-gray-700">
                  Alur Pengadaan Aktif
                </h2>
                <p class="mt-0.5 text-xs text-gray-400">
                  Status data di setiap tahap proses pengadaan
                </p>
              </div>
              <router-link
                :to="{ name: 'KepalaProsesPengadaan' }"
                class="text-sm font-semibold text-[#2F6B3F] hover:underline"
              >
                Lihat Detail →
              </router-link>
            </div>
            <div class="flex items-stretch gap-0 overflow-x-auto pb-1">
              <div
                v-for="(stage, index) in pipeline"
                :key="stage.key"
                class="flex shrink-0 items-center"
              >
                <div
                  :class="
                    stage.count > 0 ? 'border-gray-200 hover:border-gray-300' : 'border-gray-100'
                  "
                  class="min-w-[108px] border px-3 py-2 transition-colors"
                >
                  <div class="mb-1.5 flex items-center justify-between">
                    <span class="text-[9px] font-bold uppercase tracking-widest text-gray-400">{{
                      stage.key
                    }}</span>
                    <div class="flex items-center gap-1">
                      <span v-if="stage.urgent" class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                      <span
                        :class="stage.count > 0 ? 'font-bold text-gray-700' : 'text-gray-300'"
                        class="text-sm"
                        >{{ stage.count }}</span
                      >
                    </div>
                  </div>
                  <p class="text-xs font-medium leading-tight text-gray-600">{{ stage.label }}</p>
                  <div class="mt-1.5 h-0.5 bg-gray-100">
                    <div
                      :class="stage.urgent ? 'bg-rose-400' : 'bg-[#2F6B3F]/40'"
                      :style="{ width: stage.count > 0 ? '100%' : '0%' }"
                      class="h-full"
                    ></div>
                  </div>
                </div>
                <svg
                  v-if="index < pipeline.length - 1"
                  class="mx-0.5 h-3 w-3 shrink-0 text-gray-300"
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
          </section>

          <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <section class="border border-gray-200 bg-white xl:col-span-2">
              <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3.5">
                <div>
                  <h2 class="text-xs font-bold uppercase tracking-widest text-gray-700">
                    Monitoring Persetujuan
                  </h2>
                  <p class="mt-0.5 text-xs text-gray-400">
                    {{ approvalRequests.length }} permohonan aktif terbaru
                  </p>
                </div>
                <router-link
                  :to="{ name: 'KepalaPengajuanMasuk' }"
                  class="text-sm font-semibold text-[#2F6B3F] hover:underline"
                >
                  Lihat Semua →
                </router-link>
              </div>
              <div v-if="approvalRequests.length > 0" class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                  <thead>
                    <tr
                      class="border-b border-gray-100 bg-gray-50/50 text-xs font-bold uppercase tracking-widest text-gray-400"
                    >
                      <th class="px-4 py-3">ID</th>
                      <th class="px-4 py-3">Pemohon / Barang</th>
                      <th class="px-4 py-3">Nilai Invoice</th>
                      <th class="px-4 py-3">Status</th>
                      <th class="px-4 py-3">Pending di</th>
                      <th class="px-4 py-3">Umur</th>
                      <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-50">
                    <tr
                      v-for="request in approvalRequests"
                      :key="request.id"
                      class="transition-colors hover:bg-gray-50/60"
                    >
                      <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-gray-400">
                        {{ request.id }}
                      </td>
                      <td class="px-4 py-3">
                        <p class="text-sm font-semibold leading-tight text-gray-800">
                          {{ request.item }}
                        </p>
                        <p class="mt-0.5 text-xs text-gray-400">{{ request.applicant }}</p>
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm font-semibold text-gray-700">
                        {{ request.invoiceValue }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-3">
                        <span
                          :class="statusClass(request.status)"
                          class="border px-2 py-1 text-[9px] font-bold uppercase tracking-wide"
                          >{{ request.status }}</span
                        >
                      </td>
                      <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-500">
                        {{ request.pendingAt || '—' }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-3">
                        <span
                          :class="request.isOverdue ? 'font-bold text-rose-600' : 'text-gray-500'"
                          class="text-sm"
                          >{{ request.age }}</span
                        >
                      </td>
                      <td class="px-4 py-3 text-right">
                        <router-link
                          :to="{ name: 'KepalaPengajuanMasuk' }"
                          class="border border-[#2F6B3F] px-2.5 py-1 text-xs font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                        >
                          Detail
                        </router-link>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else class="px-5 py-10 text-center">
                <p class="text-sm font-semibold text-gray-600">Belum ada permohonan aktif</p>
                <p class="mt-1 text-xs text-gray-400">
                  Data akan muncul setelah permohonan tersimpan.
                </p>
              </div>
            </section>

            <section class="border border-gray-200 bg-white">
              <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3.5">
                <div>
                  <h2 class="text-xs font-bold uppercase tracking-widest text-gray-700">
                    Aktivitas Terkini
                  </h2>
                  <p class="mt-0.5 text-xs text-gray-400">Berdasarkan tanggal transaksi</p>
                </div>
              </div>
              <div v-if="activities.length > 0" class="relative space-y-0 p-4">
                <div class="absolute bottom-6 left-[21px] top-6 w-px bg-gray-100"></div>
                <div
                  v-for="activity in activities"
                  :key="`${activity.reference}-${activity.eventDate}`"
                  class="relative flex gap-3 pb-4"
                >
                  <div class="relative z-10 mt-1 shrink-0">
                    <div
                      :class="activity.dotColor"
                      class="h-2.5 w-2.5 rounded-full border-2 border-white shadow-sm"
                    ></div>
                  </div>
                  <div class="min-w-0 flex-1">
                    <p class="text-sm leading-snug text-gray-700">
                      <span :class="activity.actorColor" class="font-bold"
                        >{{ activity.actor }} —
                      </span>
                      <span class="text-gray-600">{{ activity.action }}</span>
                    </p>
                    <p class="mt-0.5 font-mono text-xs text-gray-400">{{ activity.reference }}</p>
                    <p class="mt-0.5 text-xs text-gray-400">{{ activity.eventDate }}</p>
                  </div>
                </div>
              </div>
              <div v-else class="px-5 py-10 text-center">
                <p class="text-sm font-semibold text-gray-600">Belum ada aktivitas</p>
                <p class="mt-1 text-xs text-gray-400">
                  Transaksi terbaru akan ditampilkan di sini.
                </p>
              </div>
            </section>
          </div>

          <p class="text-right text-[11px] text-gray-400">Diperbarui {{ generatedAt }}</p>
        </template>
      </main>
    </div>
  </Biro2Layout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import dayjs from 'dayjs'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { getCurrentDateTime } from '../../helper/helper'
import { useBiro2Store } from '../../stores/biro2.store'

const currentDateTime = ref(getCurrentDateTime())
const store = useBiro2Store()
const { dashboard, loading, error } = storeToRefs(store)
const { fetchKepalaDashboard } = store

const formatCurrency = (value: string | null, compact = false): string => {
  if (value === null) return 'Belum tersedia'

  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
    notation: compact ? 'compact' : 'standard',
  }).format(Number(value))
}

const kpiCards = computed(() => {
  if (!dashboard.value) return []

  const summary = dashboard.value.summary

  return [
    {
      key: 'verifikasi',
      label: 'Menunggu Verifikasi',
      sublabel: 'Permohonan baru di Biro 2',
      value: summary.waiting_verification,
      desc: `dari ${summary.requests_this_month} permohonan bulan ini`,
      urgent: summary.urgent_verification,
      iconBg: 'bg-amber-50',
      iconColor: 'text-amber-600',
      barColor: 'bg-amber-400',
      iconPath:
        'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
    },
    {
      key: 'approval',
      label: 'Menunggu Approval',
      sublabel: 'Kepala Biro 2 + WR2',
      value: summary.waiting_head_approval + summary.waiting_wr2_approval,
      desc: `${summary.waiting_head_approval} di Kepala Biro · ${summary.waiting_wr2_approval} di WR2`,
      urgent: summary.urgent_approval,
      iconBg: 'bg-purple-50',
      iconColor: 'text-purple-600',
      barColor: 'bg-purple-400',
      iconPath:
        'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
    },
    {
      key: 'pembelian',
      label: 'Pembelian Diproses',
      sublabel: 'Transaksi pengadaan aktif',
      value: summary.active_purchases,
      desc: `${formatCurrency(summary.active_purchase_value, true)} dalam invoice aktif`,
      urgent: 0,
      iconBg: 'bg-blue-50',
      iconColor: 'text-blue-600',
      barColor: 'bg-blue-400',
      iconPath:
        'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
    },
    {
      key: 'issue',
      label: 'Issue Operasional',
      sublabel: 'Invoice · Distribusi',
      value: summary.unpaid_invoices + summary.active_distributions,
      desc: `${summary.unpaid_invoices} invoice · ${summary.active_distributions} distribusi`,
      urgent: summary.overdue_distributions,
      iconBg: 'bg-rose-50',
      iconColor: 'text-rose-600',
      barColor: 'bg-rose-400',
      iconPath:
        'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
    },
  ]
})

const pipeline = computed(() => dashboard.value?.pipeline ?? [])

const statusLabels: Record<string, string> = {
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
    applicant: request.applicant,
    item: request.item,
    invoiceValue: formatCurrency(request.invoice_value),
    status: statusLabels[request.status] ?? request.status,
    pendingAt: request.pending_at,
    age: `${request.age_days} hari`,
    isOverdue: request.is_overdue,
  })),
)

const statusClass = (status: string): string =>
  ({
    Diajukan: 'bg-slate-50 text-slate-700 border-slate-200',
    'Menunggu Verifikasi': 'bg-amber-50 text-amber-800 border-amber-200',
    'Pending Kepala Biro': 'bg-orange-50 text-orange-800 border-orange-200',
    'Pending WR2': 'bg-purple-50 text-purple-800 border-purple-200',
    Revisi: 'bg-yellow-50 text-yellow-800 border-yellow-200',
    Disetujui: 'bg-green-50 text-green-800 border-green-200',
    Ditolak: 'bg-rose-50 text-rose-800 border-rose-200',
  })[status] ?? 'bg-gray-50 text-gray-600 border-gray-200'

const activityColors = {
  permohonan: ['bg-slate-400', 'text-slate-600'],
  pembelian: ['bg-[#2F6B3F]', 'text-[#2F6B3F]'],
  invoice: ['bg-amber-500', 'text-amber-700'],
  pembayaran: ['bg-blue-500', 'text-blue-700'],
  distribusi: ['bg-[#2F6B3F]', 'text-[#2F6B3F]'],
} as const

const activities = computed(() =>
  (dashboard.value?.activities ?? []).map((activity) => ({
    actor: activity.actor,
    action: activity.action,
    reference: activity.reference,
    eventDate: dayjs(activity.event_date).format('D MMMM YYYY'),
    dotColor: activityColors[activity.type][0],
    actorColor: activityColors[activity.type][1],
  })),
)

const generatedAt = computed(() =>
  dashboard.value ? dayjs(dashboard.value.generated_at).format('D MMMM YYYY, HH:mm') : '—',
)

onMounted(fetchKepalaDashboard)
</script>
