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
      </select>
      <select v-model="filterBulan" class="w-full sm:w-48 px-4 py-2 bg-gray-50 border border-gray-300 rounded-sm text-sm text-gray-700 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all">
        <option value="">Semua Periode</option>
        <option value="05-2026">Mei 2026</option>
        <option value="04-2026">April 2026</option>
        <option value="03-2026">Maret 2026</option>
        <option value="2025">Tahun 2025</option>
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
              </td>
              <td class="px-6 py-4 text-center">
                <button class="text-gray-600 border border-gray-300 font-bold text-xs px-3 py-1.5 hover:bg-gray-100 transition-colors" title="Lihat Detail">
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

          <button class="w-full py-2 bg-white border border-gray-300 text-gray-600 rounded-sm text-xs font-bold hover:bg-gray-50 transition-colors flex justify-center items-center gap-1.5 uppercase tracking-widest">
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
import { ref, computed } from 'vue';

const searchQuery = ref('');
const filterStatus = ref('');
const filterBulan = ref('');

const historyData = ref([
  { id: 'PGD-2026-03-010', tanggal: '15 Mar 2026', barang: 'Laptop Asus ExpertBook', totalItem: 1, estimasi: 12000000, status: 'Selesai', alasan: 'Penggantian barang rusak', periode: '03-2026' },
  { id: 'PGD-2026-03-005', tanggal: '05 Mar 2026', barang: 'Kertas HVS A4 & F4', totalItem: 4, estimasi: 2500000, status: 'Selesai', alasan: 'Penambahan kebutuhan rutin', periode: '03-2026' },
  { id: 'PGD-2026-02-022', tanggal: '20 Feb 2026', barang: 'Microphone Wireless', totalItem: 2, estimasi: 4000000, status: 'Ditolak', alasan: 'Kebutuhan kegiatan', periode: '2025' }, // Using 2025 just to test filter
  { id: 'PGD-2025-12-040', tanggal: '10 Des 2025', barang: 'Meja Rapat Oval', totalItem: 1, estimasi: 8000000, status: 'Selesai', alasan: 'Barang baru', periode: '2025' },
  { id: 'PGD-2025-10-015', tanggal: '05 Okt 2025', barang: 'Server Rackmount', totalItem: 3, estimasi: 150000000, status: 'Dibatalkan', alasan: 'Penambahan infrastruktur', periode: '2025' },
]);

const filteredHistory = computed(() => {
  return historyData.value.filter(item => {
    const matchSearch = !searchQuery.value || item.id.toLowerCase().includes(searchQuery.value.toLowerCase()) || item.barang.toLowerCase().includes(searchQuery.value.toLowerCase());
    const matchStatus = !filterStatus.value || item.status === filterStatus.value;
    const matchPeriode = !filterBulan.value || item.periode === filterBulan.value;
    
    return matchSearch && matchStatus && matchPeriode;
  });
});

const getStatusClass = (status) => {
  if (status === 'Selesai') return 'bg-emerald-50 border-emerald-200 text-emerald-800';
  if (status === 'Ditolak') return 'bg-rose-50 border-rose-200 text-rose-800';
  if (status === 'Dibatalkan') return 'bg-gray-50 border-gray-200 text-gray-700';
  return 'bg-gray-50 border-gray-200 text-gray-700';
};
</script>
