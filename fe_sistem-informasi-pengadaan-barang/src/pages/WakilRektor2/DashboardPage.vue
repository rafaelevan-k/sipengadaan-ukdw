<template>
  <div class="mx-auto max-w-[1600px] space-y-6">
    <section
      class="border border-gray-200 bg-white shadow-sm"
      aria-labelledby="budget-summary-title"
    >
      <header
        class="flex flex-col gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
      >
        <div>
          <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#2F6B3F]">
            Ringkasan Pemantauan
          </p>
          <h2 id="budget-summary-title" class="mt-1 text-sm font-semibold text-gray-500">
            Ringkasan Anggaran Pengadaan
          </h2>
        </div>
        <p class="text-xs text-gray-500">Realisasi dan Komitmen Tahun {{ dashboardYear }}</p>
      </header>

      <div
        class="grid divide-y divide-gray-100 lg:grid-cols-[minmax(0,1.25fr)_minmax(300px,0.75fr)] lg:divide-x lg:divide-y-0"
      >
        <div class="space-y-5 p-5 sm:p-6">
          <div v-for="budget in budgetSummary" :key="budget.label">
            <div
              class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
            >
              <div>
                <p class="text-sm font-semibold text-gray-700">{{ budget.label }}</p>
                <p class="mt-0.5 text-xs text-gray-400">{{ budget.note }}</p>
              </div>
              <p :class="budget.valueClass" class="shrink-0 text-sm font-semibold">
                {{ budget.value }}
              </p>
            </div>
            <div class="mt-3 h-1.5 overflow-hidden bg-gray-100">
              <div
                :class="budget.barClass"
                class="app-bar-grow-x h-full transition-[width] duration-500"
                :style="{ width: budget.percentage + '%' }"
              ></div>
            </div>
          </div>
        </div>

        <div class="p-5 sm:p-6">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-sm font-semibold text-gray-800">Serapan per unit</p>
              <p class="mt-0.5 text-xs text-gray-400">
                Empat unit dengan nilai pengadaan terbesar.
              </p>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{
              dashboardYear
            }}</span>
          </div>
          <div class="mt-5 space-y-4">
            <div v-for="unit in unitSpendings" :key="unit.name">
              <div class="flex items-center justify-between gap-4 text-xs">
                <span class="min-w-0 truncate font-medium text-gray-600">{{ unit.name }}</span>
                <span class="shrink-0 font-semibold text-gray-800">{{ unit.value }}</span>
              </div>
              <div class="mt-2 h-1 overflow-hidden bg-gray-100">
                <div class="app-bar-grow-x h-full bg-[#2F6B3F] transition-[width] duration-500" :style="{ width: unit.percentage + '%' }"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section
      class="border border-gray-200 bg-white shadow-sm"
      aria-labelledby="approval-queue-title"
    >
      <header
        class="flex flex-col gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
      >
        <div>
          <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#2F6B3F]">
            Antrean Keputusan
          </p>
          <h2 id="approval-queue-title" class="mt-1 text-sm font-semibold text-gray-500">
            Permohonan yang Perlu Ditinjau
          </h2>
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
              <td class="px-3 py-4 xl:px-4">
                <div class="h-3 w-20 max-w-full bg-gray-100"></div>
                <div class="mt-2 h-3 w-full max-w-28 bg-gray-100"></div>
              </td>
              <td class="px-3 py-4 xl:px-4">
                <div class="h-3 w-3/4 bg-gray-100"></div>
                <div class="mt-2 h-3 w-full bg-gray-100"></div>
              </td>
              <td class="px-3 py-4 xl:px-4"><div class="h-3 w-full max-w-20 bg-gray-100"></div></td>
              <td class="px-3 py-4 xl:px-4"><div class="h-6 w-full max-w-16 bg-gray-100"></div></td>
              <td class="px-3 py-4 text-right xl:px-4">
                <div class="ml-auto h-8 w-full max-w-16 bg-gray-100"></div>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!urgentApprovals.length">
            <tr>
              <td colspan="5" class="px-4 py-12 text-center">
                <div
                  class="mx-auto flex h-10 w-10 items-center justify-center border border-[#D8E6DB] bg-[#F4F9F5] text-[#2F6B3F]"
                >
                  <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M5 13l4 4L19 7"
                    />
                  </svg>
                </div>
                <p class="mt-3 text-sm font-semibold text-gray-700">
                  Tidak ada keputusan yang tertunda.
                </p>
                <p class="mt-1 text-xs text-gray-500">
                  Permohonan di atas Rp100 juta akan muncul di sini setelah melewati dua tahap
                  approval awal.
                </p>
              </td>
            </tr>
          </tbody>
          <tbody v-else class="app-stagger-rows divide-y divide-gray-100">
            <tr
              v-for="request in urgentApprovals"
              :key="request.id"
              class="transition-colors hover:bg-[#FAFCFA]"
            >
              <td class="min-w-0 px-3 py-4 align-top xl:px-4">
                <p
                  class="truncate font-mono text-[10px] font-semibold text-[#2F6B3F]"
                  :title="request.id"
                >
                  {{ request.id }}
                </p>
                <p class="mt-1 break-words text-xs font-semibold leading-5 text-gray-800">
                  {{ request.unit }}
                </p>
                <span
                  class="mt-1.5 inline-flex border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-gray-500"
                >
                  {{ request.prioritas }}
                </span>
              </td>
              <td class="min-w-0 px-3 py-4 align-top xl:px-4">
                <p
                  class="truncate text-xs font-semibold leading-5 text-gray-800"
                  :title="request.barang"
                >
                  {{ request.barang }}
                </p>
                <p
                  class="mt-1 truncate text-[11px] leading-5 text-gray-500"
                  :title="request.alasan"
                >
                  {{ request.alasan }}
                </p>
              </td>
              <td
                class="break-words px-3 py-4 align-top text-xs font-semibold leading-5 text-gray-800 xl:px-4"
              >
                {{ request.anggaran }}
              </td>
              <td class="px-3 py-4 align-top xl:px-4">
                <span
                  :class="
                    request.slaOverdue
                      ? 'border-rose-200 bg-rose-50 text-rose-700'
                      : 'border-amber-200 bg-amber-50 text-amber-700'
                  "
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

      <div class="app-stagger-rows divide-y divide-gray-100 lg:hidden">
        <div v-if="approvalLoading && !urgentApprovals.length" class="space-y-4 p-5">
          <div v-for="index in 3" :key="index" class="animate-pulse space-y-2">
            <div class="h-3 w-24 bg-gray-100"></div>
            <div class="h-4 w-3/4 bg-gray-100"></div>
            <div class="h-3 w-1/2 bg-gray-100"></div>
          </div>
        </div>
        <div v-else-if="!urgentApprovals.length" class="px-5 py-10 text-center">
          <p class="text-sm font-semibold text-gray-700">Tidak ada keputusan yang tertunda.</p>
          <p class="mt-1 text-xs leading-5 text-gray-500">
            Permohonan yang sesuai kriteria akan muncul otomatis di antrean ini.
          </p>
        </div>
        <article v-for="request in urgentApprovals" v-else :key="request.id" class="p-5">
          <div class="flex items-start justify-between gap-3">
            <div>
              <p class="font-mono text-[11px] font-semibold text-[#2F6B3F]">{{ request.id }}</p>
              <p class="mt-1 text-sm font-semibold text-gray-800">{{ request.unit }}</p>
            </div>
            <span
              :class="
                request.slaOverdue
                  ? 'border-rose-200 bg-rose-50 text-rose-700'
                  : 'border-amber-200 bg-amber-50 text-amber-700'
              "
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
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useIncomingRequestStore } from '../../stores/incoming-request.store'
import { useWr2Store } from '../../stores/wr2.store'

const approvalStore = useIncomingRequestStore()
const wr2Store = useWr2Store()
const { items: approvalItems, loading: approvalLoading } = storeToRefs(approvalStore)
const { dashboard: wr2Dashboard } = storeToRefs(wr2Store)

const dashboardYear = computed(() => wr2Dashboard.value?.period.year ?? new Date().getFullYear())

const urgentApprovals = computed(() => approvalItems.value.slice(0, 5))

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
