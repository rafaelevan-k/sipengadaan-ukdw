<template>
  <Biro2Layout>
    <div class="min-h-full bg-gray-50">
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
          Rekapitulasi barang dari pengadaan yang telah selesai
        </p>
      </div>

      <div class="mx-auto max-w-[1400px] space-y-6 px-5 py-6 lg:px-8">
        <section class="app-card" aria-labelledby="recap-title" :aria-busy="loading">
          <header class="app-card-header flex items-center justify-between gap-3">
            <div>
              <h2 id="recap-title" class="app-card-title">Rekapitulasi Barang</h2>
            </div>
          </header>

          <div class="app-card-toolbar grid grid-cols-1 gap-3 border-b border-gray-100 sm:grid-cols-2 xl:grid-cols-5">
            <div class="relative sm:col-span-2">
              <label for="recap-search" class="sr-only">Cari rekapitulasi barang</label>
              <input
                id="recap-search"
                v-model="search"
                type="search"
                maxlength="100"
                placeholder="Cari barang, spesifikasi, unit, atau supplier..."
                class="app-filter-input app-filter-input--icon w-full"
                @input="scheduleSearch"
              />
              <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
            <AppFilterSelect
              v-model="unit"
              label="Filter unit pemohon"
              :options="[{ value: '', label: 'Semua Unit' }, ...(meta?.filters.units ?? [])]"
              searchable
              search-placeholder="Cari unit pemohon..."
              @change="applyFilters"
            />
            <AppFilterSelect
              v-model="category"
              label="Filter kategori barang"
              :options="[
                { value: '', label: 'Semua Kategori' },
                { value: 'peralatan', label: 'Peralatan' },
                { value: 'perabotan', label: 'Perabotan' },
                { value: 'alat_tulis_kantor', label: 'Alat Tulis Kantor' },
              ]"
              @change="applyFilters"
            />
            <AppFilterSelect
              v-model.number="year"
              label="Filter periode pengajuan"
              :options="years.map((value) => ({ value, label: `Tahun ${value}` }))"
              @change="applyFilters"
            />
          </div>

          <div v-if="error" class="flex flex-wrap items-center justify-between gap-3 border-b border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-700" role="alert">
            <p>{{ error }}</p>
            <button type="button" class="app-button app-button--secondary app-button--small" @click="loadData">Coba lagi</button>
          </div>
          <div v-if="loading && items.length === 0" class="px-6 py-12 text-center text-sm text-gray-500" role="status">
            Memuat rekapitulasi barang...
          </div>
          <div v-else-if="!error && items.length === 0" class="px-6 py-12 text-center">
            <h3 class="text-sm font-bold text-gray-700">Belum ada rekapitulasi yang sesuai</h3>
            <p class="mt-2 text-xs text-gray-500">Pilih tahun atau filter lain untuk melihat barang dari pengadaan yang telah selesai.</p>
            <button type="button" class="app-button app-button--secondary app-button--small mt-4" @click="resetFilters">Reset Filter</button>
          </div>
          <template v-else-if="!error">
            <div class="overflow-x-auto">
              <table class="app-card-table w-full min-w-[1150px] text-left">
                <caption class="sr-only">Rincian barang pengadaan berstatus selesai pada tahun {{ year }}</caption>
                <thead>
                  <tr>
                    <th scope="col">Unit Pemohon</th>
                    <th scope="col">Nama Barang</th>
                    <th scope="col">Spesifikasi Barang</th>
                    <th scope="col">Kategori Barang</th>
                    <th scope="col" class="text-right">Harga Satuan</th>
                    <th scope="col" class="text-right">Harga Total</th>
                    <th scope="col" class="w-40">Nama Supplier</th>
                  </tr>
                </thead>
                <tbody class="app-stagger-rows">
                  <tr v-for="item in items" :key="item.detail_id" class="transition-colors hover:bg-gray-50/50">
                    <td class="font-medium text-gray-700">{{ item.unit_pemohon }}</td>
                    <td>
                      <p class="font-semibold text-gray-800">{{ item.nama_barang }}</p>
                      <span class="status-badge status-badge--yellow mt-1">{{ item.id }}</span>
                    </td>
                    <td class="max-w-xs whitespace-pre-wrap break-words text-gray-600">{{ item.spesifikasi || 'Belum tercatat' }}</td>
                    <td><span class="status-badge status-badge--green">{{ item.kategori_label }}</span></td>
                    <td class="whitespace-nowrap text-right font-medium text-gray-700">{{ currency(item.harga_satuan) }}</td>
                    <td class="whitespace-nowrap text-right">
                      <p class="font-bold text-[#2F6B3F]">{{ currency(item.harga_total) }}</p>
                      <p class="mt-1 text-[10px] text-gray-400">{{ item.qty }} {{ item.satuan }}</p>
                    </td>
                    <td class="w-40 max-w-40 break-words font-medium text-gray-700">{{ item.nama_supplier }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p v-if="pagination.last_page <= 1" class="border-t border-gray-100 bg-gray-50/50 px-5 py-4 text-xs text-gray-500">
              Menampilkan {{ pagination.total }} rincian barang
            </p>
            <AppPagination
              :current-page="pagination.current_page"
              :last-page="pagination.last_page"
              :total="pagination.total"
              :from="pagination.from"
              :to="pagination.to"
              label="rincian barang"
              :disabled="loading"
              @change="goToPage"
            />
          </template>
        </section>
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import Biro2Layout from '@/components/Layouts/Biro2/Biro2Layout.vue'
import AppFilterSelect from '@/components/common/AppFilterSelect.vue'
import AppPagination from '@/components/common/AppPagination.vue'
import { useRekapitulasiStore } from '@/stores/rekapitulasi.store'

const store = useRekapitulasiStore()
const { items, meta, loading, error } = storeToRefs(store)
const currentYear = new Date().getFullYear()
const year = ref(currentYear)
const category = ref('')
const unit = ref('')
const search = ref('')
const page = ref(1)
let searchTimer: ReturnType<typeof setTimeout> | undefined
const years = computed(() => meta.value?.filters.years ?? [currentYear])
const pagination = computed(() => meta.value?.pagination ?? {
  current_page: 1, last_page: 1, total: 0, from: null, to: null, per_page: 10,
})
const currency = (amount: number): string => new Intl.NumberFormat('id-ID', {
  style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
}).format(amount)

const loadData = () => store.fetchAll({
  tahun: year.value, kategori: category.value, unit: unit.value,
  q: search.value.trim(), page: page.value, per_page: 10,
})
const applyFilters = () => {
  clearTimeout(searchTimer)
  page.value = 1
  void loadData()
}
const scheduleSearch = () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(applyFilters, 300)
}
const goToPage = (value: number) => {
  clearTimeout(searchTimer)
  page.value = value
  void loadData()
}
const resetFilters = () => {
  category.value = ''
  unit.value = ''
  search.value = ''
  applyFilters()
}
onMounted(loadData)
onBeforeUnmount(() => clearTimeout(searchTimer))
</script>
