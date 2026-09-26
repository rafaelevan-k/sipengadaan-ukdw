<template>
  <div class="mx-auto max-w-[1600px] space-y-6">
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

    <section aria-label="Ringkasan keputusan" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
      <article
        v-for="kpi in kpiCards"
        :key="kpi.key"
        class="group min-h-[164px] border border-gray-200 bg-white p-5 shadow-sm transition-colors hover:border-[#BFD6C4]"
      >
        <div class="flex items-start justify-between gap-4">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-500">
              {{ kpi.label }}
            </p>
            <p class="mt-1 text-xs leading-5 text-gray-400">{{ kpi.sublabel }}</p>
          </div>
          <span
            :class="kpi.iconSurface"
            class="flex h-9 w-9 shrink-0 items-center justify-center border"
          >
            <svg :class="kpi.iconColor" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="kpi.iconPath" />
            </svg>
          </span>
        </div>
        <p class="mt-5 text-3xl font-semibold tracking-tight text-gray-900">{{ kpi.value }}</p>
        <p class="mt-1.5 text-xs leading-5 text-gray-500">{{ kpi.description }}</p>
      </article>
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.62fr)_minmax(300px,0.88fr)]">
      <section class="border border-gray-200 bg-white shadow-sm" aria-labelledby="approval-queue-title">
        <header class="flex flex-col gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <div class="flex items-center gap-2">
              <span class="h-2 w-2 bg-[#2F6B3F]" aria-hidden="true"></span>
              <h2 id="approval-queue-title" class="text-sm font-semibold text-gray-900">
                Permohonan yang perlu ditinjau
              </h2>
            </div>
            <p class="mt-1 text-xs text-gray-500">Keputusan final yang menunggu tindakan Anda.</p>
          </div>
          <router-link
            to="/wr2/approval-final"
            class="inline-flex items-center gap-1 self-start text-xs font-bold text-[#2F6B3F] transition-colors hover:text-[#245230] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F]"
          >
            Lihat seluruh antrean
            <span aria-hidden="true">→</span>
          </router-link>
        </header>

        <div class="hidden overflow-hidden lg:block">
          <table class="w-full table-fixed text-left">
            <colgroup>
              <col class="w-[22%]" />
              <col class="w-[30%]" />
              <col class="w-[18%]" />
              <col class="w-[15%]" />
              <col class="w-[15%]" />
            </colgroup>
            <thead class="border-b border-gray-100 bg-[#FAFBFA]">
              <tr class="text-[10px] font-bold uppercase tracking-[0.13em] text-gray-500">
                <th scope="col" class="px-3 py-3 text-left xl:px-4">Permohonan</th>
                <th scope="col" class="px-3 py-3 text-left xl:px-4">Kebutuhan</th>
                <th scope="col" class="px-3 py-3 text-left xl:px-4">Nilai</th>
                <th scope="col" class="px-3 py-3 text-left xl:px-4">SLA</th>
                <th scope="col" class="px-3 py-3 text-right xl:px-4">Tindakan</th>
              </tr>
            </thead>
            <tbody v-if="approvalLoading && !urgentApprovals.length" class="divide-y divide-gray-100">
              <tr v-for="index in 3" :key="index" class="animate-pulse">
                <td class="px-3 py-4 xl:px-4"><div class="h-3 w-20 max-w-full bg-gray-100"></div><div class="mt-2 h-3 w-full max-w-28 bg-gray-100"></div></td>
                <td class="px-3 py-4 xl:px-4"><div class="h-3 w-3/4 bg-gray-100"></div><div class="mt-2 h-3 w-full bg-gray-100"></div></td>
                <td class="px-3 py-4 xl:px-4"><div class="h-3 w-full max-w-20 bg-gray-100"></div></td>
                <td class="px-3 py-4 xl:px-4"><div class="h-6 w-full max-w-16 bg-gray-100"></div></td>
                <td class="px-3 py-4 text-right xl:px-4"><div class="ml-auto h-8 w-full max-w-16 bg-gray-100"></div></td>
              </tr>
            </tbody>
            <tbody v-else-if="!urgentApprovals.length">
              <tr>
                <td colspan="5" class="px-4 py-12 text-center">
                  <div class="mx-auto flex h-10 w-10 items-center justify-center border border-[#D8E6DB] bg-[#F4F9F5] text-[#2F6B3F]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7" />
                    </svg>
                  </div>
                  <p class="mt-3 text-sm font-semibold text-gray-700">Tidak ada keputusan yang tertunda.</p>
                  <p class="mt-1 text-xs text-gray-500">Permohonan di atas Rp100 juta akan muncul di sini setelah melewati dua tahap approval awal.</p>
                </td>
              </tr>
            </tbody>
            <tbody v-else class="divide-y divide-gray-100">
              <tr v-for="request in urgentApprovals" :key="request.id" class="transition-colors hover:bg-[#FAFCFA]">
                <td class="min-w-0 px-3 py-4 align-top xl:px-4">
                  <p class="truncate font-mono text-[10px] font-semibold text-[#2F6B3F]" :title="request.id">{{ request.id }}</p>
                  <p class="mt-1 break-words text-xs font-semibold leading-5 text-gray-800">{{ request.unit }}</p>
                  <span class="mt-1.5 inline-flex border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-gray-500">
                    {{ request.prioritas }}
                  </span>
                </td>
                <td class="min-w-0 px-3 py-4 align-top xl:px-4">
                  <p class="truncate text-xs font-semibold leading-5 text-gray-800" :title="request.barang">{{ request.barang }}</p>
                  <p class="mt-1 truncate text-[11px] leading-5 text-gray-500" :title="request.alasan">
                    {{ request.alasan }}
                  </p>
                </td>
                <td class="break-words px-3 py-4 align-top text-xs font-semibold leading-5 text-gray-800 xl:px-4">
                  {{ request.anggaran }}
                </td>
                <td class="px-3 py-4 align-top xl:px-4">
                  <span
                    :class="request.slaOverdue ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-amber-200 bg-amber-50 text-amber-700'"
                    class="inline-flex max-w-full break-words border px-1.5 py-1 text-[9px] font-bold uppercase leading-4 tracking-wide"
                  >
                    {{ request.sla }}
                  </span>
                </td>
                <td class="px-3 py-4 text-right align-top xl:px-4">
                  <router-link
                    to="/wr2/approval-final"
                    :aria-label="'Tinjau ' + request.id"
                    class="inline-flex min-h-8 items-center justify-center border border-[#2F6B3F] px-2.5 py-1.5 text-[10px] font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-2"
                  >
                    Tinjau
                  </router-link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="divide-y divide-gray-100 lg:hidden">
          <div v-if="approvalLoading && !urgentApprovals.length" class="space-y-4 p-5">
            <div v-for="index in 3" :key="index" class="animate-pulse space-y-2">
              <div class="h-3 w-24 bg-gray-100"></div>
              <div class="h-4 w-3/4 bg-gray-100"></div>
              <div class="h-3 w-1/2 bg-gray-100"></div>
            </div>
          </div>
          <div v-else-if="!urgentApprovals.length" class="px-5 py-10 text-center">
            <p class="text-sm font-semibold text-gray-700">Tidak ada keputusan yang tertunda.</p>
            <p class="mt-1 text-xs leading-5 text-gray-500">Permohonan yang sesuai kriteria akan muncul otomatis di antrean ini.</p>
          </div>
          <article v-for="request in urgentApprovals" v-else :key="request.id" class="p-5">
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="font-mono text-[11px] font-semibold text-[#2F6B3F]">{{ request.id }}</p>
                <p class="mt-1 text-sm font-semibold text-gray-800">{{ request.unit }}</p>
              </div>
              <span
                :class="request.slaOverdue ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-amber-200 bg-amber-50 text-amber-700'"
                class="shrink-0 border px-2 py-1 text-[10px] font-bold uppercase tracking-wide"
              >
                {{ request.sla }}
              </span>
            </div>
            <p class="mt-4 text-sm font-semibold leading-5 text-gray-800">{{ request.barang }}</p>
            <p class="mt-1 text-xs leading-5 text-gray-500">{{ request.alasan }}</p>
            <div class="mt-4 flex items-center justify-between gap-3 border-t border-gray-100 pt-3">
              <span class="text-sm font-semibold text-gray-800">{{ request.anggaran }}</span>
              <router-link
                to="/wr2/approval-final"
                :aria-label="'Tinjau ' + request.id"
                class="text-xs font-bold text-[#2F6B3F] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F]"
              >
                Tinjau permohonan →
              </router-link>
            </div>
          </article>
        </div>
      </section>

      <aside class="border border-gray-200 bg-white shadow-sm xl:sticky xl:top-6 xl:self-start" aria-labelledby="decision-flow-title">
        <header class="border-b border-gray-100 px-5 py-4">
          <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#2F6B3F]">Konteks keputusan</p>
          <h2 id="decision-flow-title" class="mt-1 text-sm font-semibold text-gray-900">Alur approval otomatis</h2>
          <p class="mt-1 text-xs leading-5 text-gray-500">Urutan yang berlaku untuk pengadaan di atas Rp100 juta.</p>
        </header>
        <ol class="divide-y divide-gray-100 px-5">
          <li v-for="step in approvalFlow" :key="step.order" class="flex gap-3 py-4">
            <span
              :class="step.current ? 'border-[#2F6B3F] bg-[#2F6B3F] text-white' : 'border-gray-200 bg-gray-50 text-gray-500'"
              class="flex h-7 w-7 shrink-0 items-center justify-center border font-mono text-[10px] font-bold"
            >
              {{ step.order }}
            </span>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm font-semibold text-gray-800">{{ step.title }}</p>
                <span v-if="step.current" class="border border-[#C9DDCE] bg-[#F2F8F3] px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#2F6B3F]">Tahap Anda</span>
              </div>
              <p class="mt-1 text-xs leading-5 text-gray-500">{{ step.description }}</p>
            </div>
          </li>
        </ol>
        <div class="border-t border-[#D8E6DB] bg-[#F7FBF8] px-5 py-4">
          <p class="text-xs font-semibold text-gray-700">Keputusan WR2 langsung meneruskan proses ke tahap pembelian atau revisi penanggung jawab.</p>
        </div>
      </aside>
    </div>

    <section class="border border-gray-200 bg-white shadow-sm" aria-labelledby="budget-summary-title">
      <header class="flex flex-col gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#2F6B3F]">Ringkasan pemantauan</p>
          <h2 id="budget-summary-title" class="mt-1 text-sm font-semibold text-gray-900">Ringkasan anggaran pengadaan</h2>
        </div>
        <p class="text-xs text-gray-500">Realisasi dan komitmen tahun {{ dashboardYear }}</p>
      </header>

      <div class="grid divide-y divide-gray-100 lg:grid-cols-[minmax(0,1.25fr)_minmax(300px,0.75fr)] lg:divide-x lg:divide-y-0">
        <div class="space-y-5 p-5 sm:p-6">
          <div v-for="budget in budgetSummary" :key="budget.label">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
              <div>
                <p class="text-sm font-semibold text-gray-700">{{ budget.label }}</p>
                <p class="mt-0.5 text-xs text-gray-400">{{ budget.note }}</p>
              </div>
              <p :class="budget.valueClass" class="shrink-0 text-sm font-semibold">{{ budget.value }}</p>
            </div>
            <div class="mt-3 h-1.5 overflow-hidden bg-gray-100">
              <div :class="budget.barClass" class="h-full" :style="{ width: budget.percentage + '%' }"></div>
            </div>
          </div>
        </div>

        <div class="p-5 sm:p-6">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-sm font-semibold text-gray-800">Serapan per unit</p>
              <p class="mt-0.5 text-xs text-gray-400">Empat unit dengan nilai pengadaan terbesar.</p>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ dashboardYear }}</span>
          </div>
          <div class="mt-5 space-y-4">
            <div v-for="unit in unitSpendings" :key="unit.name">
              <div class="flex items-center justify-between gap-4 text-xs">
                <span class="min-w-0 truncate font-medium text-gray-600">{{ unit.name }}</span>
                <span class="shrink-0 font-semibold text-gray-800">{{ unit.value }}</span>
              </div>
              <div class="mt-2 h-1 overflow-hidden bg-gray-100">
                <div class="h-full bg-[#2F6B3F]" :style="{ width: unit.percentage + '%' }"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useIncomingRequestStore } from '../../stores/incoming-request.store'
import { useWr2Store } from '../../stores/wr2.store'

const approvalStore = useIncomingRequestStore()
const wr2Store = useWr2Store()
const {
  items: approvalItems,
  meta: approvalMeta,
  loading: approvalLoading,
} = storeToRefs(approvalStore)
const { dashboard: wr2Dashboard } = storeToRefs(wr2Store)

const dashboardYear = computed(() => wr2Dashboard.value?.period.year ?? new Date().getFullYear())

const currentDateTime = ref(
  new Date().toLocaleString('id-ID', { dateStyle: 'full', timeStyle: 'short' }),
)

const pendingApprovalCount = computed(
  () =>
    wr2Dashboard.value?.summary.pending_approval_count ??
    approvalMeta.value?.pagination?.total ??
    approvalMeta.value?.total ??
    0,
)

const urgentApprovals = computed(() => approvalItems.value.slice(0, 5))

const visibleApprovalValue = computed(() =>
  wr2Dashboard.value?.summary.preview_approval_value ??
  urgentApprovals.value.reduce((total, request) => total + (request.estimasi_anggaran || 0), 0),
)

const visibleApprovalCount = computed(
  () => wr2Dashboard.value?.summary.preview_approval_count ?? urgentApprovals.value.length,
)

const slaAttentionCount = computed(
  () =>
    wr2Dashboard.value?.summary.sla_attention_count ??
    urgentApprovals.value.filter(
      (request) =>
        request.slaOverdue ||
        (request.sla_sisa_hari !== null && request.sla_sisa_hari <= 1),
    ).length,
)

const formatCompactRupiah = (value) => {
  if (!value) return 'Rp0'

  if (value >= 1_000_000_000) {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(value / 1_000_000_000)} miliar`
  }

  return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value / 1_000_000)} jt`
}

const kpiCards = computed(() => [
  {
    key: 'menunggu',
    label: 'Menunggu keputusan',
    sublabel: 'Approval final yang aktif',
    value: pendingApprovalCount.value,
    description: pendingApprovalCount.value
      ? `${pendingApprovalCount.value} permohonan siap ditinjau.`
      : 'Tidak ada antrean yang memerlukan tindakan.',
    iconSurface: 'border-[#C9DDCE] bg-[#F2F8F3]',
    iconColor: 'text-[#2F6B3F]',
    iconPath: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
  },
  {
    key: 'nilai-antrean',
    label: 'Nilai yang ditinjau',
    sublabel: 'Total lima antrean teratas',
    value: formatCompactRupiah(visibleApprovalValue.value),
    description: visibleApprovalCount.value
      ? `${visibleApprovalCount.value} permohonan yang tampil di halaman ini.`
      : 'Nilai akan muncul saat ada antrean baru.',
    iconSurface: 'border-amber-200 bg-amber-50',
    iconColor: 'text-amber-700',
    iconPath: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  },
  {
    key: 'ambang',
    label: 'Ambang approval WR2',
    sublabel: 'Aturan eskalasi otomatis',
    value: `${formatCompactRupiah(wr2Dashboard.value?.summary.approval_threshold ?? 100_000_000)}+`,
    description: 'Nominal di atas batas ini memerlukan keputusan WR2.',
    iconSurface: 'border-blue-200 bg-blue-50',
    iconColor: 'text-blue-700',
    iconPath: 'M12 11c0-1.105-.895-2-2-2s-2 .895-2 2 .895 2 2 2 2 .895 2 2m-2-4v6m0 4a8 8 0 100-16 8 8 0 000 16z',
  },
  {
    key: 'sla',
    label: 'Perlu perhatian SLA',
    sublabel: 'Dari antrean yang dimuat',
    value: slaAttentionCount.value,
    description: slaAttentionCount.value
      ? 'Segera tinjau agar proses pengadaan tidak tertunda.'
      : 'Tidak ada antrean yang mendekati atau melewati SLA.',
    iconSurface: 'border-rose-200 bg-rose-50',
    iconColor: 'text-rose-700',
    iconPath: 'M12 9v4m0 4h.01M10.29 3.86l-8.04 13.94A2 2 0 003.98 21h16.04a2 2 0 001.73-3.2L13.71 3.86a2 2 0 00-3.42 0z',
  },
])

const approvalFlow = [
  {
    order: '01',
    title: 'Unit Logistik',
    description: 'Memeriksa kebutuhan, kelengkapan dokumen, dan kesesuaian pengadaan.',
    current: false,
  },
  {
    order: '02',
    title: 'Kepala Biro 2',
    description: 'Memberikan persetujuan administratif sebelum permohonan diteruskan otomatis.',
    current: false,
  },
  {
    order: '03',
    title: 'Wakil Rektor 2',
    description: 'Menetapkan keputusan final untuk permohonan dengan estimasi di atas Rp100 juta.',
    current: true,
  },
]

const budgetStyles = {
  approved: { valueClass: 'text-[#2F6B3F]', barClass: 'bg-[#2F6B3F]' },
  pending: { valueClass: 'text-amber-700', barClass: 'bg-amber-400' },
  rejected_cancelled: { valueClass: 'text-rose-700', barClass: 'bg-rose-400' },
}

const budgetSummary = computed(() =>
  (wr2Dashboard.value?.budget_summary ?? []).map((budget) => ({
    ...budget,
    ...(budgetStyles[budget.key] ?? budgetStyles.pending),
  })),
)

const unitSpendings = computed(() => wr2Dashboard.value?.unit_spendings ?? [])

onMounted(() => {
  void Promise.all([
    approvalStore.fetchAll({ scope: 'approval_wr2', page: 1, limit: 5 }),
    wr2Store.fetchDashboard(),
  ])
})
</script>
