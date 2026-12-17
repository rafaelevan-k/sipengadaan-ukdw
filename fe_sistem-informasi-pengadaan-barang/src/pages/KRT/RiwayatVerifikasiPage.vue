<template>
  <div class="space-y-6">
    <KRTPageDescriptionCard
      description="Daftar laporan kerusakan yang telah diverifikasi oleh Unit KRT."
    />

    <section class="border border-gray-200 bg-white app-card">
      <div class="border-b border-gray-100 px-6 py-4 app-card-header">
        <div class="mb-4">
          <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            Riwayat Verifikasi
          </h3>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div class="relative">
            <input type="text" v-model="searchQuery" placeholder="Cari ID, Barang, Lokasi atau Unit..." class="app-filter-input w-full app-filter-input--icon" />
            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          </div>
          <AppFilterSelect
            v-model="filterHasil"
            label="Filter hasil verifikasi"
            class="w-full"
            :options="[
              { value: '', label: 'Semua Hasil' },
              { value: 'Terverifikasi Rusak', label: 'Terverifikasi Rusak' },
              { value: 'Tidak Rusak', label: 'Tidak Rusak' },
            ]"
          />
          <AppFilterSelect
            v-model="filterPeriode"
            label="Filter periode"
            class="w-full"
            :options="[
              { value: '', label: 'Semua Periode' },
              ...(periodOptions).map((period) => ({ value: period.value, label: String(period.label) })),
            ]"
          />
        </div>
      </div>

      <div v-if="krtStore.error" class="mx-6 mt-4 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        {{ krtStore.error }}
      </div>

    <!-- History List -->
    <div class="overflow-hidden">
      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left whitespace-nowrap min-w-[1000px] app-card-table">
          <thead>
            <tr class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50">
              <th class="px-6 py-4">ID / Unit Pelapor</th>
              <th class="px-6 py-4">Barang & Lokasi</th>
              <th class="px-6 py-4">Hasil Verifikasi</th>
              <th class="px-6 py-4">Tgl Verifikasi</th>
              <th class="px-6 py-4">Catatan Verifikasi</th>
            </tr>
          </thead>
          <tbody class="app-stagger-rows divide-y divide-gray-100 text-sm">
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
      <div class="app-stagger-rows md:hidden divide-y divide-gray-100">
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
          <div class="bg-gray-50 p-3 border border-gray-100 text-xs">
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
    </section>
  </div>
</template>

<script setup>
import AppFilterSelect from '@/components/common/AppFilterSelect.vue'
import { ref, computed, onBeforeUnmount, onMounted, watch } from 'vue';
import StatusBadge from '../../components/StatusBadge.vue';
import AppPagination from '../../components/common/AppPagination.vue';
import KRTPageDescriptionCard from '../../components/Layouts/KRT/KRTPageDescriptionCard.vue';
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
