<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-sm border border-gray-200 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <h1 class="text-2xl md:text-3xl font-light text-gray-900 tracking-tight">Riwayat Pengajuan</h1>
        <p class="text-sm text-gray-500 mt-1">Daftar riwayat seluruh pengajuan pengadaan barang dari unit Anda.</p>
      </div>
      <button class="inline-flex items-center justify-center bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 px-4 py-2 rounded-sm font-bold transition-all shadow-sm text-xs uppercase tracking-widest gap-2">
        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Export PDF
      </button>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-4 rounded-sm border border-gray-200 shadow-sm flex flex-col sm:flex-row gap-3">
      <div class="relative flex-1">
        <input type="text" v-model="searchQuery" placeholder="Cari ID / Nama Barang..." class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-300 rounded-sm text-sm focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all text-gray-700" />
        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      </div>
      <select v-model="filterStatus" class="w-full sm:w-48 px-4 py-2 bg-gray-50 border border-gray-300 rounded-sm text-sm text-gray-700 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all">
        <option value="">Semua Status</option>
        <option value="Selesai">Selesai</option>
        <option value="Ditolak">Ditolak</option>
        <option value="Dibatalkan">Dibatalkan</option>
        <option value="Arsip">Arsip</option>
        <option value="Ditutup">Ditutup</option>
      </select>
      <select v-model="filterBulan" class="w-full sm:w-48 px-4 py-2 bg-gray-50 border border-gray-300 rounded-sm text-sm text-gray-700 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all">
        <option value="">Semua Periode</option>
        <option v-for="period in availablePeriods" :key="period.value" :value="period.value">{{ period.label }}</option>
      </select>
    </div>

    <!-- History Data -->
    <div class="bg-white rounded-sm border border-gray-200 shadow-sm overflow-hidden">
      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[800px]">
          <thead>
            <tr class="bg-gray-50 text-gray-500 text-xs font-bold uppercase tracking-widest border-b border-gray-100">
              <th class="px-6 py-4">ID Pengajuan</th>
              <th class="px-6 py-4">Tanggal</th>
              <th class="px-6 py-4">Barang Utama</th>
              <th class="px-6 py-4 text-center">Total Item</th>
              <th class="px-6 py-4 text-right">Total Estimasi</th>
              <th class="px-6 py-4 text-center">Status Akhir</th>
              <th class="px-6 py-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50 text-sm">
            <tr v-for="item in filteredHistory" :key="item.id" class="hover:bg-gray-50/50 transition-colors">
              <td class="px-6 py-4 font-medium text-gray-800">{{ item.id }}</td>
              <td class="px-6 py-4 text-gray-600">{{ item.tanggal }}</td>
              <td class="px-6 py-4">
                <p class="font-medium text-gray-800">{{ item.barang }}</p>
                <p class="text-[11px] text-gray-500">{{ item.alasan }}</p>
              </td>
              <td class="px-6 py-4 text-center font-medium text-gray-800">{{ item.totalItem }}</td>
              <td class="px-6 py-4 text-right font-medium text-gray-800">Rp {{ item.estimasi.toLocaleString('id-ID') }}</td>
              <td class="px-6 py-4 text-center">
                <span :class="getStatusClass(item.status)" class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide border inline-flex items-center">
                  {{ item.status }}
                </span>
                <p v-if="item.status === 'Ditolak' && item.approval_note" class="mt-2 max-w-[220px] whitespace-normal text-left text-[11px] leading-4 text-rose-700">
                  <span class="font-bold">Alasan:</span> {{ item.approval_note }}
                </p>
              </td>
              <td class="px-6 py-4 text-center">
                <button @click="openDetail(item)" class="text-gray-600 border border-gray-300 font-bold text-xs px-3 py-1.5 hover:bg-gray-100 transition-colors" title="Lihat Detail">
                  Detail
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Stacked Cards -->
      <div class="md:hidden divide-y divide-gray-50">
        <div v-for="item in filteredHistory" :key="item.id + '_mobile'" class="p-4 bg-white hover:bg-gray-50/50 transition-colors">
          <div class="flex justify-between items-start mb-3">
            <div>
              <span class="text-[10px] font-bold text-gray-400 tracking-wider">{{ item.id }}</span>
              <h3 class="font-bold text-gray-800 text-sm leading-tight mt-0.5">{{ item.barang }}</h3>
              <p class="text-[11px] text-gray-500 mt-1">{{ item.alasan }}</p>
            </div>
            <span :class="getStatusClass(item.status)" class="px-2 py-1 border text-[10px] font-bold uppercase tracking-wide whitespace-nowrap ml-2">
              {{ item.status }}
            </span>
          </div>
          
          <div class="bg-gray-50 p-3 rounded-sm border border-gray-100 grid grid-cols-2 gap-3 text-xs mb-3">
            <div>
              <p class="text-gray-500 mb-0.5">Tanggal</p>
              <p class="font-medium text-gray-800">{{ item.tanggal }}</p>
            </div>
            <div class="text-right">
              <p class="text-gray-500 mb-0.5">Total Item</p>
              <p class="font-medium text-gray-800">{{ item.totalItem }} Macam</p>
            </div>
            <div class="col-span-2 pt-2 border-t border-gray-200 flex justify-between items-center">
              <p class="text-gray-500">Estimasi Total</p>
              <p class="font-bold text-gray-800">Rp {{ item.estimasi.toLocaleString('id-ID') }}</p>
            </div>
          </div>

          <div v-if="item.status === 'Ditolak' && item.approval_note" class="mb-3 rounded-sm border border-rose-200 bg-rose-50 p-3 text-xs">
            <p class="font-bold uppercase tracking-widest text-rose-800">Alasan Penolakan</p>
            <p class="mt-1 leading-5 text-rose-900">{{ item.approval_note }}</p>
          </div>

          <button @click="openDetail(item)" class="w-full py-2 bg-white border border-gray-300 text-gray-600 rounded-sm text-xs font-bold hover:bg-gray-50 transition-colors flex justify-center items-center gap-1.5 uppercase tracking-widest">
            Lihat Detail
          </button>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="filteredHistory.length === 0" class="py-12 text-center">
        <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <h3 class="text-lg font-bold text-gray-700">Tidak ada riwayat pengajuan</h3>
        <p class="text-gray-500 text-sm mt-1">Belum ada data riwayat yang sesuai dengan filter.</p>
      </div>
      
      <!-- Pagination -->
      <div v-if="filteredHistory.length > 0" class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex items-center justify-between">
        <p class="text-xs text-gray-500">Menampilkan <span class="font-bold text-gray-700">1</span> sampai <span class="font-bold text-gray-700">{{ filteredHistory.length }}</span> dari <span class="font-bold text-gray-700">{{ filteredHistory.length }}</span> data</p>
        <div class="flex gap-1">
          <button disabled class="w-8 h-8 rounded-sm border border-gray-300 bg-gray-100 text-gray-400 flex items-center justify-center opacity-50 cursor-not-allowed">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
          </button>
          <button class="w-8 h-8 rounded-sm border border-[#2F6B3F] bg-[#2F6B3F] text-white flex items-center justify-center text-sm font-bold">1</button>
          <button disabled class="w-8 h-8 rounded-sm border border-gray-300 bg-gray-100 text-gray-400 flex items-center justify-center opacity-50 cursor-not-allowed">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { storeToRefs } from 'pinia';
import { useRoute } from 'vue-router';
import { useUnitPemohonStore } from '../../stores/unitPemohon.store';
import { useAlert } from '../../composables/useAlert';

const route = useRoute();
const unitPemohonStore = useUnitPemohonStore();
const { historyRequests } = storeToRefs(unitPemohonStore);
const { showInfo } = useAlert();

const searchQuery = ref('');
const filterStatus = ref('');
const filterBulan = ref('');

const routeIdentity = () => {
  const userId = String(route.query.user_id ?? '');
  const email = String(route.query.email ?? '');

  if (/^\d+$/.test(userId)) {
    return { user_id: Number(userId) };
  }

  return email ? { email } : undefined;
};

const toPeriod = (date) => {
  if (!date) return '';

  const [year, month] = date.split('-');
  return month && year ? `${month}-${year}` : '';
};

const periodLabel = (period) => {
  const [month, year] = period.split('-');

  if (!month || !year) return period;

  return new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
  }).format(new Date(Number(year), Number(month) - 1, 1));
};

const historyData = computed(() => historyRequests.value.map(item => ({
  ...item,
  periode: toPeriod(item.tanggal_iso),
})));

const availablePeriods = computed(() => {
  return [...new Set(historyData.value.map(item => item.periode).filter(Boolean))]
    .sort((left, right) => {
      const [leftMonth, leftYear] = left.split('-');
      const [rightMonth, rightYear] = right.split('-');

      return `${rightYear}-${rightMonth}`.localeCompare(`${leftYear}-${leftMonth}`);
    })
    .map(period => ({ value: period, label: periodLabel(period) }));
});

const filteredHistory = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();

  return historyData.value.filter(item => {
    const matchSearch = !query
      || item.id.toLowerCase().includes(query)
      || item.barang.toLowerCase().includes(query)
      || (item.alasan || '').toLowerCase().includes(query);
    const matchStatus = !filterStatus.value || item.status === filterStatus.value;
    const matchPeriode = !filterBulan.value || item.periode === filterBulan.value;

    return matchSearch && matchStatus && matchPeriode;
  });
});

const openDetail = async (item) => {
  const decisionNote = item.status === 'Ditolak'
    ? `Alasan penolakan: ${item.approval_note || 'Belum ada alasan yang tercatat.'}`
    : item.approval_note
      ? `Catatan Biro 2: ${item.approval_note}`
      : '';

  const message = [
    `${item.barang} (${item.qty}) diajukan pada ${item.tanggal}. Estimasi anggaran Rp ${item.estimasi.toLocaleString('id-ID')}.`,
    decisionNote,
  ].filter(Boolean).join(' ');

  await showInfo(`Detail ${item.id}`, message);
};

onMounted(() => {
  unitPemohonStore.fetchHistory(routeIdentity());
});

const getStatusClass = (status) => {
  if (status === 'Selesai') return 'bg-emerald-50 border-emerald-200 text-emerald-800';
  if (status === 'Ditolak') return 'bg-rose-50 border-rose-200 text-rose-800';
  if (status === 'Dibatalkan' || status === 'Ditutup') return 'bg-gray-50 border-gray-200 text-gray-700';
  if (status === 'Arsip') return 'bg-slate-50 border-slate-200 text-slate-700';
  return 'bg-gray-50 border-gray-200 text-gray-700';
};
</script>
