<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-sm border border-gray-200 shadow-sm">
      <h1 class="text-2xl md:text-3xl font-light text-gray-900 tracking-tight">Status Distribusi Barang</h1>
      <p class="text-sm text-gray-500 mt-1">Lacak pengiriman dan konfirmasi penerimaan barang untuk pengajuan yang telah disetujui dan diproses.</p>
    </div>

    <!-- Info Alert -->
    <div class="bg-indigo-50 border border-indigo-200 p-4 rounded-xl flex gap-3">
      <svg class="w-5 h-5 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
      <div>
        <p class="text-sm font-bold text-indigo-900">Konfirmasi Penerimaan Barang</p>
        <p class="text-sm text-indigo-800 mt-0.5">Harap segera melakukan "Konfirmasi Terima Barang" jika fisik barang telah Anda terima dalam kondisi baik di unit Anda.</p>
      </div>
    </div>

    <!-- Desktop View: Table -->
    <div v-if="distributionData.length > 0" class="hidden md:block bg-white rounded-sm border border-gray-200 shadow-sm overflow-hidden">
      <table class="w-full text-left border-collapse min-w-[800px]">
        <thead>
          <tr class="bg-gray-50 text-gray-500 text-xs font-bold uppercase tracking-widest border-b border-gray-100">
            <th class="px-6 py-4">ID Pengadaan</th>
            <th class="px-6 py-4">Daftar Barang</th>
            <th class="px-6 py-4">Status Distribusi</th>
            <th class="px-6 py-4">Tgl Update</th>
            <th class="px-6 py-4 text-center">Aksi Konfirmasi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 text-sm">
          <tr v-for="item in distributionData" :key="item.distribusi_id" class="hover:bg-gray-50/50 transition-colors">
            <td class="px-6 py-4 font-medium text-gray-800">{{ item.id }}</td>
            <td class="px-6 py-4">
              <p class="font-medium text-gray-800">{{ item.barang }}</p>
              <p class="text-[11px] text-gray-500 mt-0.5" v-if="item.jumlah">{{ item.jumlah }} Unit</p>
            </td>
            <td class="px-6 py-4">
              <div class="flex items-center gap-2">
                <span :class="getStatusIconClass(item.status)" class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 border">
                  <svg v-if="item.status === 'Siap Distribusi'" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                  <svg v-else-if="item.status === 'Dikirim' || item.status === 'Sedang Dalam Proses Distribusi'" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                  <svg v-else-if="item.status === 'Diterima Unit'" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                  <svg v-else class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="font-bold text-[10px] uppercase tracking-widest" :class="getStatusTextClass(item.status)">{{ item.status }}</span>
              </div>
            </td>
            <td class="px-6 py-4 text-gray-600">{{ item.tanggal }}</td>
            <td class="px-6 py-4 text-center">
              <button 
                v-if="item.status === 'Dikirim' || item.status === 'Sedang Dalam Proses Distribusi'"
                @click="confirmReceipt(item)"
                class="bg-[#2F6B3F] hover:bg-[#245230] border border-[#2F6B3F] text-white px-4 py-2 rounded-sm text-xs font-bold transition-all shadow-sm flex items-center justify-center gap-1.5 mx-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Konfirmasi Terima
              </button>
              <span v-else-if="item.status === 'Diterima Unit' || item.status === 'Selesai'" class="text-emerald-700 text-[10px] uppercase tracking-widest font-bold flex items-center justify-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Sudah Diterima
              </span>
              <span v-else class="text-gray-400 text-xs italic">Menunggu...</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Mobile View: Cards -->
    <div v-if="distributionData.length > 0" class="md:hidden space-y-4">
      <div v-for="item in distributionData" :key="item.distribusi_id + '_mobile'" class="bg-white rounded-sm border border-gray-200 shadow-sm p-4 relative overflow-hidden">
        <!-- Status Indicator line -->
        <div class="absolute left-0 top-0 bottom-0 w-1.5" :class="getMobileStatusBorder(item.status)"></div>
        
        <div class="pl-2">
          <div class="flex justify-between items-start mb-2">
            <div>
              <span class="text-[10px] font-bold text-gray-400 tracking-wider">{{ item.id }}</span>
              <h3 class="font-bold text-gray-800 text-sm leading-tight mt-0.5">{{ item.barang }}</h3>
              <p class="text-[11px] text-gray-500 mt-1">{{ item.jumlah }} Unit</p>
            </div>
          </div>
          
          <div class="bg-gray-50 rounded-sm p-3 my-3 border border-gray-100 flex items-center justify-between">
            <div>
              <p class="text-[10px] text-gray-500 font-bold uppercase tracking-widest mb-1">Status Terkini</p>
              <div class="flex items-center gap-1.5">
                <span class="font-bold text-[10px] uppercase tracking-widest" :class="getStatusTextClass(item.status)">{{ item.status }}</span>
              </div>
            </div>
            <div class="text-right">
              <p class="text-[10px] text-gray-500 font-bold uppercase tracking-widest mb-1">Tgl Update</p>
              <p class="text-xs font-bold text-gray-700">{{ item.tanggal }}</p>
            </div>
          </div>

          <!-- Actions -->
          <button 
            v-if="item.status === 'Dikirim' || item.status === 'Sedang Dalam Proses Distribusi'"
            @click="confirmReceipt(item)"
            class="w-full bg-[#2F6B3F] hover:bg-[#245230] border border-[#2F6B3F] text-white py-2.5 rounded-sm text-sm font-bold transition-all shadow-sm flex items-center justify-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Konfirmasi Terima Barang
          </button>
          
          <div v-else-if="item.status === 'Diterima Unit' || item.status === 'Selesai'" class="w-full bg-emerald-50 text-emerald-700 py-2.5 rounded-sm border border-emerald-200 flex items-center justify-center gap-1.5 uppercase tracking-widest">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span class="text-[10px] font-bold">Barang Telah Diterima</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="bg-white rounded-sm border border-gray-200 shadow-sm py-12 text-center">
      <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
      </svg>
      <h3 class="text-lg font-bold text-gray-700">Tidak ada data distribusi barang</h3>
      <p class="text-gray-500 text-sm mt-1">Belum ada barang yang sedang didistribusikan.</p>
    </div>

  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useRoute } from 'vue-router';
import { useAlert } from '../../composables/useAlert';
import { useDistribusiStore } from '../../stores/distribusi.store';

const route = useRoute();
const distribusiStore = useDistribusiStore();
const { unitItems, unitError } = storeToRefs(distribusiStore);
const { showConfirm, showSuccess, showError } = useAlert();

const routeIdentity = () => {
  const userId = String(route.query.user_id ?? '');
  const email = String(route.query.email ?? '');

  if (/^\d+$/.test(userId)) {
    return { user_id: Number(userId) };
  }

  return email ? { email } : undefined;
};

const distributionData = computed(() => unitItems.value.map(item => ({
  ...item,
  id: item.permohonan_code || item.id,
  jumlah: item.jumlah ?? item.qty_value,
})));

onMounted(async () => {
  const loaded = await distribusiStore.fetchForUnit(routeIdentity());

  if (!loaded) {
    await showError('Data Gagal Dimuat', unitError.value || 'Status distribusi gagal dimuat.');
  }
});

const confirmReceipt = async (item) => {
  const confirmed = await showConfirm({
    title: 'Konfirmasi Penerimaan',
    message: `Apakah Anda yakin telah menerima fisik barang untuk ID ${item.id} dengan baik?`,
    confirmText: 'Ya, Konfirmasi',
    cancelText: 'Batalkan',
    type: 'confirm'
  });
  
  if (confirmed) {
    const updated = await distribusiStore.confirmReceipt(item.distribusi_id, routeIdentity());

    if (updated) {
      await showSuccess('Konfirmasi Berhasil', 'Terima kasih. Penerimaan barang telah dikonfirmasi.');
    } else {
      await showError('Konfirmasi Gagal', distribusiStore.unitError || 'Penerimaan barang belum dapat dikonfirmasi.');
    }
  }
};

const getStatusIconClass = (status) => {
  if (status === 'Siap Distribusi') return 'bg-blue-50 text-blue-600 border-blue-200';
  if (status === 'Dikirim' || status === 'Sedang Dalam Proses Distribusi') return 'bg-indigo-50 text-indigo-600 border-indigo-200';
  if (status === 'Diterima Unit' || status === 'Selesai') return 'bg-emerald-50 text-emerald-600 border-emerald-200';
  return 'bg-amber-50 text-amber-600 border-amber-200'; // Menunggu
};

const getStatusTextClass = (status) => {
  if (status === 'Siap Distribusi') return 'text-blue-700';
  if (status === 'Dikirim' || status === 'Sedang Dalam Proses Distribusi') return 'text-indigo-700';
  if (status === 'Diterima Unit' || status === 'Selesai') return 'text-emerald-700';
  return 'text-amber-700';
};

const getStatusDotClass = (status) => {
  if (status === 'Siap Distribusi') return 'bg-blue-500';
  if (status === 'Dikirim' || status === 'Sedang Dalam Proses Distribusi') return 'bg-indigo-500';
  if (status === 'Diterima Unit' || status === 'Selesai') return 'bg-emerald-500';
  return 'bg-amber-500';
};

const getMobileStatusBorder = (status) => {
  if (status === 'Siap Distribusi') return 'bg-blue-500';
  if (status === 'Dikirim' || status === 'Sedang Dalam Proses Distribusi') return 'bg-indigo-500';
  if (status === 'Diterima Unit' || status === 'Selesai') return 'bg-emerald-500';
  return 'bg-amber-400';
};
</script>
