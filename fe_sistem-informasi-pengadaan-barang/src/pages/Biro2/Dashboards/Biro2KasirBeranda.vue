<template>
  <Biro2Layout>
    <div class="min-h-full bg-gray-50">
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
          Pusat Kendali Invoice &amp; Pembayaran
        </p>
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
          <!-- Invoice dengan jatuh tempo terdekat -->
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
import { useKasirDashboardStore } from '../../../stores/kasir-dashboard.store'
import type {
  KasirDashboardInvoice,
  KasirDashboardPagination,
} from '../../../stores/kasir-dashboard.store'

const store = useKasirDashboardStore()
const { dashboard, loading, error } = storeToRefs(store)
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
