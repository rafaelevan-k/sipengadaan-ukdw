<template>
  <Biro2Layout>
    <div class="min-h-full bg-gray-50">
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Dashboard</h1>
            <p class="mt-1 text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
              Pusat Kendali Operasional Pengadaan - Biro 2 UKDW
            </p>
          </div>
        </div>
      </div>

      <main class="mx-auto max-w-[1400px] space-y-5 px-5 py-6 lg:px-8">
        <div
          v-if="pageError"
          class="flex items-center justify-between gap-4 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          <span>{{ pageError }}</span>
          <button
            type="button"
            class="shrink-0 font-bold hover:underline"
            @click="fetchDashboardData"
          >
            Coba lagi
          </button>
        </div>

        <div
          v-if="pageLoading && !dashboard"
          class="border border-gray-200 bg-white p-10 text-center"
        >
          <div
            class="mx-auto mb-3 h-6 w-6 animate-spin rounded-full border-2 border-gray-200 border-t-[#2F6B3F]"
          ></div>
          <p class="text-sm font-semibold text-gray-600">Memuat data dashboard dari database...</p>
        </div>

        <template v-else-if="dashboard">
          <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            <section class="border border-gray-200 bg-white">
              <div
                class="flex flex-col gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-end sm:justify-between lg:px-6"
              >
                <div>
                  <h2 class="text-xs font-bold uppercase tracking-widest text-gray-800">
                    Pengadaan Berdasarkan Unit
                  </h2>
                  <p class="mt-1 text-xs text-gray-400">
                    3 Unit dengan Progres anggaran terpakai terbanyak.
                  </p>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400">
                  Tahun Anggaran {{ budgetYear }}
                </span>
              </div>

              <div v-if="budgetLoading" class="px-5 py-10 text-center text-sm text-gray-500">
                Memuat progres anggaran unit...
              </div>
              <div v-else-if="budgetProgressRows.length === 0" class="px-5 py-10 text-center">
                <p class="text-sm font-semibold text-gray-600">Belum ada anggaran unit</p>
                <p class="mt-1 text-xs text-gray-400">
                  Tambahkan anggaran unit terlebih dahulu untuk melihat progres pengadaan.
                </p>
              </div>
              <div v-else class="divide-y divide-gray-100 px-5 lg:px-6">
                <div v-for="unit in budgetProgressRows" :key="unit.id" class="py-4">
                  <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div class="min-w-0">
                      <p class="truncate text-sm font-bold text-gray-800">{{ unit.name }}</p>
                      <p class="mt-0.5 text-xs text-gray-400">
                        Terpakai {{ formatCurrency(unit.used) }} dari
                        {{ formatCurrency(unit.total) }}
                      </p>
                    </div>
                    <span
                      :class="progressTextClass(unit.percentage)"
                      class="shrink-0 text-sm font-bold"
                    >
                      {{ formatPercentage(unit.percentage) }}
                    </span>
                  </div>
                  <div class="mt-2 h-2 w-full overflow-hidden bg-gray-100">
                    <div
                      :class="progressBarClass(unit.percentage)"
                      :style="{ width: `${unit.barPercentage}%` }"
                      class="h-full transition-all duration-500"
                    ></div>
                  </div>
                </div>
              </div>
            </section>

            <section class="border border-gray-200 bg-white">
              <div class="border-b border-gray-100 px-5 py-4 lg:px-6">
                <h2 class="text-xs font-bold uppercase tracking-widest text-gray-800">
                  Pengeluaran Berdasarkan Kategori
                </h2>
                <p class="mt-1 text-xs text-gray-400">
                  Total pembayaran berhasil untuk setiap kategori barang.
                </p>
              </div>

              <div v-if="!hasPaidCategoryExpenses" class="px-5 py-10 text-center">
                <p class="text-sm font-semibold text-gray-600">Belum ada pembayaran berhasil</p>
                <p class="mt-1 text-xs text-gray-400">
                  Grafik akan terisi setelah pembayaran barang tercatat berhasil.
                </p>
              </div>
              <div v-else class="space-y-5 px-5 py-5 lg:px-6">
                <div v-for="(category, index) in categoryExpenseRows" :key="category.code">
                  <div
                    class="mb-1 flex items-center justify-between gap-4 text-[11px] font-semibold text-gray-600"
                  >
                    <div class="flex min-w-0 items-center gap-2">
                      <span
                        :class="categoryDotClass(index)"
                        class="h-2.5 w-2.5 shrink-0 rounded-full"
                      ></span>
                      <span class="truncate">{{ category.label }}</span>
                    </div>
                    <span class="shrink-0 font-bold text-gray-900">
                      {{ formatCurrency(category.total_value) }}
                    </span>
                  </div>
                  <div class="h-3 w-full overflow-hidden bg-gray-100">
                    <div
                      :class="categoryBarClass(index)"
                      :style="{ width: `${category.barPercentage}%` }"
                      class="h-full transition-all duration-500"
                    ></div>
                  </div>
                </div>
                <p
                  class="border-t border-gray-100 pt-3 text-[10px] font-bold uppercase tracking-widest text-gray-400"
                >
                  Sumber: pembayaran berstatus berhasil
                </p>
              </div>
            </section>
          </div>

          <section class="border border-gray-200 bg-white">
            <div
              class="flex items-center justify-between border-b border-gray-100 px-5 py-3.5 lg:px-6"
            >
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
                Lihat Semua &rarr;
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
                      {{ request.pendingAt || '-' }}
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

          <p class="text-right text-[11px] text-gray-400">Diperbarui {{ generatedAt }}</p>
        </template>
      </main>
    </div>
  </Biro2Layout>
</template>

<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { useAnggaranStore } from '../../stores/anggaran.store'
import { useBiro2Store } from '../../stores/biro2.store'

const budgetYear = new Date().getFullYear()

const dashboardStore = useBiro2Store()
const budgetStore = useAnggaranStore()
const { dashboard, loading, error } = storeToRefs(dashboardStore)
const { items: budgetItems, loading: budgetLoading, error: budgetError } = storeToRefs(budgetStore)
const { fetchKepalaDashboard } = dashboardStore

const pageLoading = computed(() => loading.value || budgetLoading.value)
const pageError = computed(() => error.value || budgetError.value)

const formatCurrency = (value: number | string | null, compact = false): string => {
  if (value === null) return 'Belum tersedia'

  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
    notation: compact ? 'compact' : 'standard',
  }).format(Number(value))
}

const formatPercentage = (value: number): string =>
  `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value)}%`

const budgetProgressRows = computed(() =>
  budgetItems.value
    .map((budget) => {
      const total = Math.max(0, Number(budget.total_anggaran) || 0)
      const used = Math.max(0, Number(budget.realisasi_pembelian) || 0)
      const percentage = total > 0 ? (used / total) * 100 : 0

      return {
        id: budget.anggaran_id,
        name: budget.nama_unit,
        total,
        used,
        percentage,
        barPercentage: Math.min(100, percentage),
      }
    })
    .sort((left, right) => right.used - left.used || right.percentage - left.percentage)
    .slice(0, 3),
)

const categoryExpenseRows = computed(() => {
  const rows = (dashboard.value?.category_expenses ?? [])
    .map((category) => ({
      ...category,
      total_value: Math.max(0, Number(category.total_value) || 0),
    }))
    .sort((left, right) => right.total_value - left.total_value)
  const maximum = Math.max(...rows.map((category) => category.total_value), 0)

  return rows.map((category) => ({
    ...category,
    barPercentage: maximum > 0 ? (category.total_value / maximum) * 100 : 0,
  }))
})

const hasPaidCategoryExpenses = computed(() =>
  categoryExpenseRows.value.some((category) => category.total_value > 0),
)

const categoryBarClasses = ['bg-[#2F6B3F]', 'bg-blue-500', 'bg-amber-500']
const categoryDotClasses = ['bg-[#2F6B3F]', 'bg-blue-500', 'bg-amber-500']

const categoryBarClass = (index: number): string =>
  categoryBarClasses[index % categoryBarClasses.length] ?? 'bg-[#2F6B3F]'

const categoryDotClass = (index: number): string =>
  categoryDotClasses[index % categoryDotClasses.length] ?? 'bg-[#2F6B3F]'

const progressBarClass = (percentage: number): string =>
  percentage >= 90 ? 'bg-rose-500' : percentage >= 70 ? 'bg-amber-400' : 'bg-[#2F6B3F]'

const progressTextClass = (percentage: number): string =>
  percentage >= 90 ? 'text-rose-600' : percentage >= 70 ? 'text-amber-600' : 'text-[#2F6B3F]'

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

const generatedAt = computed(() => {
  if (!dashboard.value) return '-'

  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'long',
    timeStyle: 'short',
  }).format(new Date(dashboard.value.generated_at))
})

const fetchDashboardData = async (): Promise<void> => {
  await Promise.all([fetchKepalaDashboard(), budgetStore.fetchByYear(budgetYear)])
}

onMounted(fetchDashboardData)
</script>
