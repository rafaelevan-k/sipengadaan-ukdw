<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-sm border border-gray-200 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
      <div>
        <h1 class="text-2xl md:text-3xl font-light text-gray-900 tracking-tight">Status Pengajuan</h1>
        <p class="text-sm text-gray-500 mt-1">Lacak status terkini dari pengajuan pengadaan barang Anda.</p>
      </div>
      <div class="flex gap-2 w-full sm:w-auto">
        <div class="relative flex-1 sm:w-64">
          <input type="text" v-model="searchQuery" placeholder="Cari ID / Barang..." class="w-full pl-9 pr-4 py-2 bg-white border border-gray-300 rounded-sm text-sm focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all text-gray-700" />
          <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
      </div>
    </div>

    <!-- Active Requests Grid (Cards on mobile, table on desktop) -->
    <div class="bg-white rounded-sm border border-gray-200 shadow-sm overflow-hidden">
      <!-- Desktop Table View -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[800px]">
          <thead>
            <tr class="bg-gray-50 text-gray-500 text-xs font-bold uppercase tracking-widest border-b border-gray-100">
              <th class="px-6 py-4">ID Pengajuan</th>
              <th class="px-6 py-4">Barang Utama</th>
              <th class="px-6 py-4">Tgl Pengajuan</th>
              <th class="px-6 py-4">Status Saat Ini</th>
              <th class="px-6 py-4">Pending Di</th>
              <th class="px-6 py-4 text-right">Est. Anggaran</th>
              <th class="px-6 py-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50 text-sm">
            <tr v-for="item in filteredRequests" :key="item.id" class="hover:bg-gray-50/50 transition-colors group">
              <td class="px-6 py-4 font-medium text-gray-800">{{ item.id }}</td>
              <td class="px-6 py-4">
                <p class="font-medium text-gray-800">{{ item.barang }}</p>
                <p class="text-[11px] text-gray-500 mt-0.5" v-if="item.totalItem > 1">+ {{ item.totalItem - 1 }} barang lainnya</p>
              </td>
              <td class="px-6 py-4 text-gray-600">{{ item.tanggal }}</td>
              <td class="px-6 py-4">
                <span :class="getStatusClass(item.status)" class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide border inline-flex items-center gap-1.5" :style="getStatusBorderStyle(item.status)">
                  <span class="w-1.5 h-1.5 rounded-full" :class="getStatusDotClass(item.status)"></span>
                  {{ item.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-gray-600 font-medium">{{ item.pendingDi }}</td>
              <td class="px-6 py-4 text-right font-medium text-gray-800">Rp {{ item.estimasi.toLocaleString('id-ID') }}</td>
              <td class="px-6 py-4 text-center">
                <button @click="openDetail(item)" class="text-gray-600 border border-gray-300 font-bold text-xs px-3 py-1.5 rounded-sm hover:bg-gray-100 transition-colors">
                  Detail
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards View -->
      <div class="md:hidden divide-y divide-gray-50">
        <div v-for="item in filteredRequests" :key="item.id + '_mobile'" class="p-4 bg-white hover:bg-gray-50/50 active:bg-gray-100 transition-colors cursor-pointer" @click="openDetail(item)">
          <div class="flex justify-between items-start mb-2">
            <div>
              <span class="text-[10px] font-bold text-gray-400 tracking-wider">{{ item.id }}</span>
              <h3 class="font-bold text-gray-800 text-sm leading-tight mt-0.5">{{ item.barang }}</h3>
            </div>
            <span :class="getStatusClass(item.status)" class="px-2 py-1 border text-[10px] font-bold uppercase tracking-wide whitespace-nowrap">
              {{ item.status }}
            </span>
          </div>
          
          <div class="grid grid-cols-2 gap-2 mt-3 text-xs">
            <div>
              <p class="text-gray-500">Tanggal</p>
              <p class="font-medium text-gray-800">{{ item.tanggal }}</p>
            </div>
            <div>
              <p class="text-gray-500">Pending Di</p>
              <p class="font-medium text-gray-800">{{ item.pendingDi }}</p>
            </div>
            <div class="col-span-2">
              <p class="text-gray-500">Estimasi Anggaran</p>
              <p class="font-bold text-[#2F6B3F]">Rp {{ item.estimasi.toLocaleString('id-ID') }}</p>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Empty State -->
      <div v-if="filteredRequests.length === 0" class="py-12 text-center">
        <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <h3 class="text-lg font-bold text-gray-700">Tidak ada pengajuan ditemukan</h3>
        <p class="text-gray-500 text-sm mt-1">Coba gunakan kata kunci pencarian yang lain.</p>
      </div>
    </div>

    <!-- Detail Modal -->
    <div v-if="selectedItem" class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6" @click.self="closeDetail">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" @click="closeDetail"></div>
      
      <div class="relative bg-white rounded-sm shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden animate-slide-up border border-gray-200">
        
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-gray-50">
          <div>
            <h2 class="text-lg font-light text-gray-900">Detail Pengajuan</h2>
            <p class="text-xs text-gray-500 font-bold tracking-widest uppercase mt-1">{{ selectedItem.id }}</p>
          </div>
          <button @click="closeDetail" class="p-2 text-gray-400 hover:text-rose-500 hover:bg-rose-50 rounded-full transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        </div>
        
        <!-- Modal Body -->
        <div class="flex-1 overflow-y-auto p-6 custom-scrollbar">
          
          <!-- Status Banner -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between p-4 rounded-sm mb-6 border" :class="getBannerClass(selectedItem.status)">
            <div class="flex items-center gap-3 mb-2 sm:mb-0">
              <div class="w-10 h-10 rounded-full bg-white/50 flex items-center justify-center shadow-sm">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path v-if="selectedItem.status === 'Disetujui'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  <path v-else-if="selectedItem.status === 'Revisi Diminta'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                  <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
              <div>
                <p class="text-xs font-bold uppercase tracking-wider opacity-80">Status Saat Ini</p>
                <p class="text-lg font-bold leading-tight">{{ selectedItem.status }}</p>
              </div>
            </div>
            <div class="sm:text-right bg-white/40 px-3 py-1.5 rounded-lg inline-block self-start sm:self-auto">
              <p class="text-[10px] font-bold uppercase tracking-wider opacity-80">Pending Di</p>
              <p class="text-sm font-bold">{{ selectedItem.pendingDi }}</p>
            </div>
          </div>
          
          <!-- Catatan / Note if available -->
          <div v-if="selectedItem.catatanBiro" class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-sm flex gap-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
            <div>
              <p class="text-[10px] font-bold text-amber-800 uppercase tracking-widest mb-1">Catatan dari Biro 2</p>
              <p class="text-sm text-amber-900">{{ selectedItem.catatanBiro }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Informasi Pengajuan -->
            <div class="space-y-4">
              <h3 class="font-bold text-gray-800 border-b border-gray-200 pb-2">Informasi Pengajuan</h3>
              <div class="space-y-3 text-sm">
                <div class="grid grid-cols-3 gap-2">
                  <span class="text-gray-500">Unit Pemohon</span>
                  <span class="col-span-2 font-medium text-gray-800">{{ selectedItem.unit }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                  <span class="text-gray-500">Nama Pengaju</span>
                  <span class="col-span-2 font-medium text-gray-800">{{ selectedItem.pengaju }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                  <span class="text-gray-500">Tanggal</span>
                  <span class="col-span-2 font-medium text-gray-800">{{ selectedItem.tanggal }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                  <span class="text-gray-500">Prioritas</span>
                  <span class="col-span-2 font-medium text-gray-800">{{ selectedItem.prioritas }}</span>
                </div>
              </div>
            </div>

            <!-- Alasan Pengadaan -->
            <div class="space-y-4">
              <h3 class="font-bold text-gray-800 border-b border-gray-200 pb-2">Alasan Pengadaan</h3>
              <div class="p-3 bg-gray-50 rounded-sm border border-gray-200">
                <p class="font-semibold text-gray-800 text-sm">{{ selectedItem.alasan }}</p>
                
                <div v-if="selectedItem.alasan === 'Penggantian barang rusak'" class="mt-3 pt-3 border-t border-gray-200 text-sm space-y-2">
                  <p><span class="text-gray-500">Barang Rusak:</span> <span class="font-medium text-gray-800">Monitor Dell 24"</span></p>
                  <p><span class="text-gray-500">Lokasi:</span> <span class="font-medium text-gray-800">Lab Komputer Dasar</span></p>
                  <button class="mt-2 text-xs font-bold text-gray-600 hover:text-gray-800 flex items-center gap-1 uppercase tracking-widest">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    Lihat Bukti Foto
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Detail Barang -->
          <div class="space-y-4">
            <div class="flex justify-between items-end border-b border-gray-200 pb-2">
              <h3 class="font-bold text-gray-800">Detail Barang ({{ selectedItem.totalItem }})</h3>
              <p class="text-sm font-bold text-[#2F6B3F]">Total Est: Rp {{ selectedItem.estimasi.toLocaleString('id-ID') }}</p>
            </div>
            
            <div class="space-y-3">
              <div class="bg-white border border-gray-200 rounded-sm p-3 sm:p-4 flex flex-col sm:flex-row justify-between gap-3 shadow-sm">
                <div>
                  <h4 class="font-bold text-gray-800 text-sm">{{ selectedItem.barang }}</h4>
                  <p class="text-xs text-gray-500 mt-1 line-clamp-2">Monitor 24 inch IPS Panel, 75Hz, dengan stand adjustable. Kebutuhan lab komputer dasar untuk praktikum.</p>
                </div>
                <div class="flex flex-row sm:flex-col justify-between sm:justify-center items-center sm:items-end sm:text-right shrink-0 border-t sm:border-t-0 pt-2 sm:pt-0 border-gray-100">
                  <p class="font-bold text-gray-800 text-sm">15 Unit</p>
                  <p class="text-[11px] text-gray-500">@ Rp 2.500.000</p>
                </div>
              </div>
              
              <!-- Dummy additional item if total > 1 -->
              <div v-if="selectedItem.totalItem > 1" class="bg-white border border-gray-200 rounded-sm p-3 sm:p-4 flex flex-col sm:flex-row justify-between gap-3 shadow-sm">
                <div>
                  <h4 class="font-bold text-gray-800 text-sm">Kabel HDMI 2 Meter</h4>
                  <p class="text-xs text-gray-500 mt-1 line-clamp-2">Kabel HDMI braided kualitas tinggi untuk koneksi monitor ke PC.</p>
                </div>
                <div class="flex flex-row sm:flex-col justify-between sm:justify-center items-center sm:items-end sm:text-right shrink-0 border-t sm:border-t-0 pt-2 sm:pt-0 border-gray-100">
                  <p class="font-bold text-gray-800 text-sm">15 Buah</p>
                  <p class="text-[11px] text-gray-500">@ Rp 50.000</p>
                </div>
              </div>
            </div>
          </div>
          
        </div>
        
        <!-- Modal Footer -->
        <div class="p-4 sm:p-6 border-t border-gray-200 bg-gray-50 flex justify-end">
          <button @click="closeDetail" class="w-full sm:w-auto px-6 py-2.5 bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 font-bold uppercase tracking-widest text-[10px] rounded-sm transition-colors">
            Tutup
          </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const searchQuery = ref('');
const selectedItem = ref(null);

const requests = ref([
  { id: 'PGD-2026-05-001', barang: 'Monitor Dell 24"', totalItem: 2, tanggal: '12 Mei 2026', status: 'Menunggu Verifikasi', pendingDi: 'Biro 2', estimasi: 38250000, unit: 'Fakultas Teknologi Informasi', pengaju: 'Budi Santoso', prioritas: 'Normal', alasan: 'Penggantian barang rusak' },
  { id: 'PGD-2026-05-002', barang: 'Printer Epson L3210', totalItem: 1, tanggal: '10 Mei 2026', status: 'Pending Kepala Biro 2', pendingDi: 'Kepala Biro 2', estimasi: 12500000, unit: 'Fakultas Teknologi Informasi', pengaju: 'Budi Santoso', prioritas: 'Normal', alasan: 'Penambahan kebutuhan' },
  { id: 'PGD-2026-05-003', barang: 'Lisensi Adobe CC', totalItem: 1, tanggal: '08 Mei 2026', status: 'Pending WR2', pendingDi: 'Wakil Rektor 2', estimasi: 45000000, unit: 'Fakultas Teknologi Informasi', pengaju: 'Andi Kusuma', prioritas: 'Mendesak', alasan: 'Kebutuhan kegiatan' },
  { id: 'PGD-2026-04-015', barang: 'AC Daikin 2PK', totalItem: 1, tanggal: '28 Apr 2026', status: 'Diproses Pembelian', pendingDi: 'Tim Pembelian', estimasi: 16000000, unit: 'Fakultas Teknologi Informasi', pengaju: 'Budi Santoso', prioritas: 'Normal', alasan: 'Barang baru' },
  { id: 'PGD-2026-04-012', barang: 'Proyektor Epson', totalItem: 1, tanggal: '25 Apr 2026', status: 'Siap Distribusi', pendingDi: 'Gudang / KRT', estimasi: 8500000, unit: 'Fakultas Teknologi Informasi', pengaju: 'Siti Aminah', prioritas: 'Mendesak', alasan: 'Penggantian barang rusak' },
  { id: 'PGD-2026-04-008', barang: 'Kursi Kerja Ergonomis', totalItem: 1, tanggal: '15 Apr 2026', status: 'Revisi Diminta', pendingDi: 'Unit Pemohon', estimasi: 15000000, unit: 'Fakultas Teknologi Informasi', pengaju: 'Budi Santoso', prioritas: 'Normal', alasan: 'Penambahan kebutuhan', catatanBiro: 'Mohon spesifikasikan merk dan tipe kursi yang diinginkan serta lampirkan foto kursi lama jika alasan penambahan karena kursi lama rusak.' },
]);

const filteredRequests = computed(() => {
  if (!searchQuery.value) return requests.value;
  const q = searchQuery.value.toLowerCase();
  return requests.value.filter(item => 
    item.id.toLowerCase().includes(q) || 
    item.barang.toLowerCase().includes(q)
  );
});

const openDetail = (item) => {
  selectedItem.value = item;
  document.body.style.overflow = 'hidden';
};

const closeDetail = () => {
  selectedItem.value = null;
  document.body.style.overflow = '';
};

const getStatusClass = (status) => {
  if (status.includes('Menunggu Verifikasi') || status.includes('Pending')) return 'bg-amber-50 text-amber-800 border-amber-200';
  if (status === 'Disetujui' || status === 'Selesai') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
  if (status === 'Revisi Diminta' || status === 'Ditolak') return 'bg-rose-50 text-rose-800 border-rose-200';
  if (status === 'Diproses Pembelian' || status === 'Menunggu Pembayaran') return 'bg-blue-50 text-blue-800 border-blue-200';
  if (status === 'Siap Distribusi' || status === 'Dikirim') return 'bg-indigo-50 text-indigo-800 border-indigo-200';
  return 'bg-gray-50 text-gray-800 border-gray-200';
};

const getStatusBorderStyle = (status) => {
  return ''; // Handled in getStatusClass
};

const getStatusDotClass = (status) => {
  if (status.includes('Menunggu Verifikasi') || status.includes('Pending')) return 'bg-amber-500';
  if (status === 'Disetujui' || status === 'Selesai') return 'bg-emerald-500';
  if (status === 'Revisi Diminta' || status === 'Ditolak') return 'bg-rose-500';
  if (status === 'Diproses Pembelian' || status === 'Menunggu Pembayaran') return 'bg-blue-500';
  if (status === 'Siap Distribusi' || status === 'Dikirim') return 'bg-indigo-500';
  return 'bg-slate-500';
};

const getBannerClass = (status) => {
  if (status.includes('Menunggu Verifikasi') || status.includes('Pending')) return 'bg-amber-50 text-amber-800 border-amber-200';
  if (status === 'Disetujui' || status === 'Selesai') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
  if (status === 'Revisi Diminta' || status === 'Ditolak') return 'bg-rose-50 text-rose-800 border-rose-200';
  if (status === 'Diproses Pembelian' || status === 'Menunggu Pembayaran') return 'bg-blue-50 text-blue-800 border-blue-200';
  if (status === 'Siap Distribusi' || status === 'Dikirim') return 'bg-indigo-50 text-indigo-800 border-indigo-200';
  return 'bg-gray-50 text-gray-800 border-gray-200';
};
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

.animate-slide-up {
  animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes slideUp {
  from { opacity: 0; transform: translateY(20px) scale(0.98); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}
</style>
