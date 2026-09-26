<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-sm border border-gray-200 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <h1 class="text-2xl font-light text-gray-900 tracking-tight">Riwayat Verifikasi</h1>
        <p class="text-sm text-gray-500 mt-1">Daftar laporan kerusakan yang telah diverifikasi oleh Unit KRT.</p>
      </div>
      <button class="inline-flex items-center justify-center bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 px-4 py-2 rounded-sm font-bold uppercase tracking-widest text-xs transition-all shadow-sm gap-2">
        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Export Riwayat
      </button>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-4 rounded-sm border border-gray-200 shadow-sm flex flex-col sm:flex-row gap-3">
      <div class="relative flex-1">
        <input type="text" v-model="searchQuery" placeholder="Cari ID, Barang, Lokasi atau Unit..." class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-300 rounded-sm text-sm focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all" />
        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      </div>
      <select v-model="filterHasil" class="w-full sm:w-48 px-4 py-2 bg-gray-50 border border-gray-300 rounded-sm text-sm text-gray-700 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all">
        <option value="">Semua Hasil</option>
        <option value="Terverifikasi Rusak">Terverifikasi Rusak</option>
        <option value="Tidak Rusak">Tidak Rusak</option>
      </select>
      <select v-model="filterPeriode" class="w-full sm:w-48 px-4 py-2 bg-gray-50 border border-gray-300 rounded-sm text-sm text-gray-700 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all">
        <option value="">Semua Periode</option>
        <option v-for="period in periodOptions" :key="period.value" :value="period.value">{{ period.label }}</option>
      </select>
    </div>

    <div v-if="krtStore.error" class="border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
      {{ krtStore.error }}
    </div>

    <!-- History List -->
    <div class="bg-white rounded-sm border border-gray-200 shadow-sm overflow-hidden">
      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[1000px]">
          <thead>
            <tr class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50">
              <th class="px-6 py-4">ID / Unit Pelapor</th>
              <th class="px-6 py-4">Barang & Lokasi</th>
              <th class="px-6 py-4">Hasil Verifikasi</th>
              <th class="px-6 py-4">Tgl Verifikasi</th>
              <th class="px-6 py-4">Catatan Verifikasi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 text-sm">
            <tr v-for="item in filteredHistory" :key="item.id" class="hover:bg-gray-50 transition-colors">
              <td class="px-6 py-4">
                <p class="font-bold text-gray-800">{{ item.id }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ item.unit }}</p>
              </td>
              <td class="px-6 py-4">
                <p class="font-bold text-gray-800">{{ item.barang }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ item.lokasi }}</p>
              </td>
              <td class="px-6 py-4">
                <StatusBadge :status="item.hasil" />
              </td>
              <td class="px-6 py-4 text-gray-600 font-bold">{{ item.tanggalVerifikasi }}</td>
              <td class="px-6 py-4">
                <p class="text-gray-600 text-xs line-clamp-2 italic">"{{ item.catatan }}"</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden divide-y divide-gray-100">
        <div v-for="item in filteredHistory" :key="item.id + '_mobile'" class="p-4 bg-white">
          <div class="flex justify-between items-start mb-2">
            <div>
              <span class="text-[10px] font-bold text-gray-400 tracking-wider">{{ item.id }}</span>
              <h3 class="font-bold text-gray-800 text-sm leading-tight mt-0.5">{{ item.barang }}</h3>
            </div>
            <StatusBadge :status="item.hasil" class="ml-2" />
          </div>
          <div class="mb-3">
            <p class="text-xs text-gray-600 font-bold">{{ item.unit }}</p>
            <p class="text-[11px] text-gray-500">{{ item.lokasi }}</p>
          </div>
          <div class="bg-gray-50 p-3 rounded-sm border border-gray-100 text-xs">
            <p class="text-gray-500 mb-1 flex justify-between">
              <span class="font-bold uppercase tracking-widest text-[9px]">Tgl Verifikasi:</span>
              <span class="font-bold text-gray-700">{{ item.tanggalVerifikasi }}</span>
            </p>
            <div class="mt-2 pt-2 border-t border-gray-200">
              <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">Catatan:</p>
              <p class="text-gray-600 italic">"{{ item.catatan }}"</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="filteredHistory.length === 0" class="py-12 text-center">
        <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        <h3 class="text-lg font-bold text-gray-700">Tidak ada riwayat</h3>
        <p class="text-gray-500 text-sm mt-1">Belum ada data riwayat verifikasi yang sesuai.</p>
      </div>
      
      <AppPagination
        :current-page="pagination.current_page"
        :last-page="pagination.last_page"
        :total="pagination.total"
        :from="pagination.from"
        :to="pagination.to"
        :disabled="krtStore.historyLoading"
        label="riwayat verifikasi"
        @change="handlePageChange"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onBeforeUnmount, onMounted, watch } from 'vue';
import StatusBadge from '../../components/StatusBadge.vue';
import AppPagination from '../../components/common/AppPagination.vue';
import { useKrtStore } from '../../stores/krt.store';

const krtStore = useKrtStore();
const searchQuery = ref('');
const filterHasil = ref('');
const filterPeriode = ref('');
const currentPage = ref(1);
const historyPerPage = 10;

const historyData = computed(() => krtStore.history.filter(item => ['rusak', 'tidak_rusak'].includes(item.hasil_code)));
const periodOptions = computed(() => krtStore.historyMeta?.periods || []);
const pagination = computed(() => {
  const apiPagination = krtStore.historyMeta?.pagination;
  if (apiPagination) return apiPagination;

  const total = krtStore.historyMeta?.total ?? historyData.value.length;
  const lastPage = Math.max(1, Math.ceil(total / historyPerPage));
  const from = total > 0 ? (currentPage.value - 1) * historyPerPage + 1 : null;
  const to = total > 0 ? Math.min(currentPage.value * historyPerPage, total) : null;

  return {
    current_page: currentPage.value,
    per_page: historyPerPage,
    total,
    last_page: lastPage,
    from,
    to,
  };
});

const buildHistoryFilters = (page = 1) => ({
  q: searchQuery.value.trim(),
  hasil: {
    'Terverifikasi Rusak': 'rusak',
    'Tidak Rusak': 'tidak_rusak',
  }[filterHasil.value] || '',
  periode: filterPeriode.value,
  page,
  limit: historyPerPage,
});

const loadHistory = async (page = 1) => {
  currentPage.value = page;
  await krtStore.fetchHistory(buildHistoryFilters(page));
};

const handlePageChange = (page) => {
  void loadHistory(page);
};

let filterTimer;

watch([searchQuery, filterHasil, filterPeriode], () => {
  currentPage.value = 1;
  clearTimeout(filterTimer);
  filterTimer = setTimeout(() => {
    void loadHistory(1);
  }, 300);
});

onMounted(() => {
  void loadHistory(1);
});

onBeforeUnmount(() => {
  clearTimeout(filterTimer);
});

const filteredHistory = computed(() => historyData.value);
</script>
