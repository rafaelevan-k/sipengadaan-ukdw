<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-6 rounded-sm border border-gray-200 shadow-sm">
      <div>
        <h1 class="text-2xl md:text-3xl font-light text-gray-900 tracking-tight">Dashboard Unit Pemohon</h1>
        <p class="text-sm text-gray-500 mt-1">Selamat datang, {{ displayUnit }}. Berikut adalah ringkasan pengajuan Anda.</p>
      </div>
      <router-link to="/unit-pemohon/ajukan-pengadaan" class="inline-flex items-center justify-center bg-[#2F6B3F] hover:bg-[#245230] border border-[#2F6B3F] text-white px-5 py-2.5 rounded font-medium transition-all shadow-sm shrink-0 gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Ajukan Pengadaan Baru
      </router-link>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white p-5 rounded-sm border border-gray-200 shadow-sm flex flex-col">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-10 h-10 rounded bg-blue-50 flex items-center justify-center text-blue-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
          </div>
          <p class="text-sm font-bold text-gray-500 uppercase tracking-widest leading-tight">Pengajuan Aktif</p>
        </div>
        <div class="mt-auto">
          <h3 class="text-3xl font-light text-gray-900 tracking-tight">{{ summary?.pengajuan_aktif ?? 0 }}</h3>
        </div>
      </div>

      <div class="bg-white p-5 rounded-sm border border-gray-200 shadow-sm flex flex-col">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-10 h-10 rounded bg-amber-50 flex items-center justify-center text-amber-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </div>
          <p class="text-sm font-bold text-gray-500 uppercase tracking-widest leading-tight">Menunggu Verifikasi</p>
        </div>
        <div class="mt-auto">
          <h3 class="text-3xl font-light text-gray-900 tracking-tight">{{ summary?.menunggu_verifikasi ?? 0 }}</h3>
        </div>
      </div>

      <div class="bg-white p-5 rounded-sm border border-gray-200 shadow-sm flex flex-col">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-10 h-10 rounded bg-emerald-50 flex items-center justify-center text-emerald-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </div>
          <p class="text-sm font-bold text-gray-500 uppercase tracking-widest leading-tight">Disetujui Bulan Ini</p>
        </div>
        <div class="mt-auto">
          <h3 class="text-3xl font-light text-gray-900 tracking-tight">{{ summary?.disetujui_bulan_ini ?? 0 }}</h3>
        </div>
      </div>

      <div class="bg-white p-5 rounded-sm border border-gray-200 shadow-sm flex flex-col">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-10 h-10 rounded bg-indigo-50 flex items-center justify-center text-indigo-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
          </div>
          <p class="text-sm font-bold text-gray-500 uppercase tracking-widest leading-tight">Barang Siap Diterima</p>
        </div>
        <div class="mt-auto">
          <h3 class="text-3xl font-light text-gray-900 tracking-tight">{{ summary?.barang_siap_diterima ?? 0 }}</h3>
        </div>
      </div>
    </div>

    <!-- Status Pengajuan Terbaru -->
    <div class="bg-white rounded-sm border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-white">
        <h2 class="text-lg font-bold text-gray-800 uppercase tracking-widest">Status Pengajuan Terbaru</h2>
        <router-link to="/unit-pemohon/status-pengajuan" class="text-sm font-bold text-[#2F6B3F] hover:text-[#245230] hover:underline">Lihat Semua</router-link>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[600px]">
          <thead>
            <tr class="bg-gray-50 text-gray-500 text-xs font-bold uppercase tracking-widest border-b border-gray-100">
              <th class="px-6 py-4">ID Pengajuan</th>
              <th class="px-6 py-4">Barang Utama</th>
              <th class="px-6 py-4">Tanggal</th>
              <th class="px-6 py-4">Status Saat Ini</th>
              <th class="px-6 py-4">Pending di</th>
              <th class="px-6 py-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50 text-sm">
            <tr v-for="item in recentRequests" :key="item.id" class="hover:bg-gray-50/50 transition-colors">
              <td class="px-6 py-4 font-medium text-gray-800">{{ item.id }}</td>
              <td class="px-6 py-4 text-gray-600">{{ item.barang }}</td>
              <td class="px-6 py-4 text-gray-600">{{ item.tanggal }}</td>
              <td class="px-6 py-4">
                <span :class="getStatusClass(item.status)" class="px-2.5 py-1 text-xs font-bold uppercase tracking-wide border inline-flex items-center">
                  {{ item.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-gray-600">{{ item.pendingDi }}</td>
              <td class="px-6 py-4 text-right">
                <button class="text-gray-600 border border-gray-300 font-bold text-xs px-3 py-1.5 hover:bg-gray-100 transition-colors">
                  Detail
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useRoute } from 'vue-router';
import { useUnitPemohonStore } from '@/stores/unitPemohon.store';

const dashboardStore = useUnitPemohonStore();
const route = useRoute();
const { profile, summary, recentRequests } = storeToRefs(dashboardStore);
const displayUnit = computed(() => profile.value?.unit ?? 'Fakultas Teknologi Informasi');

const routeIdentity = () => {
  const userId = String(route.query.user_id ?? '');
  const email = String(route.query.email ?? '');

  if (/^\d+$/.test(userId)) {
    return { user_id: Number(userId) };
  }

  return email ? { email } : undefined;
};

onMounted(() => {
  dashboardStore.fetchDashboard(routeIdentity());
});

const getStatusClass = (status) => {
  switch (status) {
    case 'Menunggu Verifikasi': return 'bg-amber-50 text-amber-800 border-amber-200';
    case 'Pending Kepala Biro': return 'bg-orange-50 text-orange-800 border-orange-200';
    case 'Disetujui': return 'bg-green-50 text-green-800 border-green-200';
    case 'Diproses Pembelian': return 'bg-green-50 text-green-800 border-green-200';
    case 'Siap Distribusi': return 'bg-blue-50 text-blue-800 border-blue-200';
    case 'Dikirim': return 'bg-blue-50 text-blue-800 border-blue-200';
    case 'Selesai': return 'bg-blue-50 text-blue-800 border-blue-200';
    case 'Revisi Diminta': return 'bg-yellow-50 text-yellow-800 border-yellow-200';
    case 'Ditolak': return 'bg-red-50 text-red-800 border-red-200';
    default: return 'bg-gray-50 text-gray-600 border-gray-200';
  }
};
</script>
