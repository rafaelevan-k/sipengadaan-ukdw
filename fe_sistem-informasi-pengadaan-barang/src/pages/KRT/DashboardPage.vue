<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-sm border border-gray-200 shadow-sm">
      <h1 class="text-2xl font-light text-gray-900 tracking-tight mb-2">Dashboard KRT</h1>
      <p class="text-sm text-gray-500">Selamat datang. Berikut adalah ringkasan laporan kerusakan yang perlu Anda verifikasi.</p>
    </div>

    <!-- Loading Skeleton -->
    <div
      v-if="showSkeleton"
      class="space-y-6"
      role="status"
      aria-label="Memuat dashboard KRT"
      aria-live="polite"
    >
      <span class="sr-only">Memuat data dashboard KRT...</span>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div
          v-for="card in 3"
          :key="`krt-kpi-skeleton-${card}`"
          class="bg-white border border-gray-200 p-5 shadow-sm animate-pulse flex flex-col h-full"
        >
          <div class="flex items-start justify-between mb-4">
            <div>
              <div class="h-3 w-28 bg-gray-200 rounded-sm"></div>
              <div class="h-2.5 w-24 bg-gray-100 rounded-sm mt-1"></div>
            </div>
            <div class="w-7 h-7 bg-gray-100 rounded-sm"></div>
          </div>
          <div class="mt-auto">
            <div class="h-9 w-14 bg-gray-200 rounded-sm"></div>
          </div>
        </div>
      </div>

      <section class="bg-white border border-gray-200 shadow-sm overflow-hidden animate-pulse">
        <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-white">
          <div class="h-3 w-48 bg-gray-200 rounded-sm"></div>
          <div class="h-5 w-20 bg-gray-100 rounded-sm"></div>
        </div>

        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-sm whitespace-nowrap">
            <thead>
              <tr class="text-xs font-bold uppercase tracking-widest border-b border-gray-100 bg-gray-50">
                <th class="px-5 py-4"><div class="h-3 w-20 bg-gray-200 rounded-sm"></div></th>
                <th class="px-5 py-4"><div class="h-3 w-28 bg-gray-200 rounded-sm"></div></th>
                <th class="px-5 py-4"><div class="h-3 w-24 bg-gray-200 rounded-sm"></div></th>
                <th class="px-5 py-4"><div class="h-3 w-16 bg-gray-200 rounded-sm mx-auto"></div></th>
                <th class="px-5 py-4"><div class="h-3 w-12 bg-gray-200 rounded-sm mx-auto"></div></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
              <tr v-for="row in 5" :key="`krt-row-skeleton-${row}`">
                <td class="px-5 py-4">
                  <div class="h-3 w-24 bg-gray-200 rounded-sm"></div>
                  <div class="h-3 w-28 bg-gray-100 rounded-sm mt-1"></div>
                </td>
                <td class="px-5 py-4">
                  <div class="h-4 w-36 bg-gray-200 rounded-sm"></div>
                  <div class="h-3 w-24 bg-gray-100 rounded-sm mt-1"></div>
                </td>
                <td class="px-5 py-4">
                  <div class="h-3 w-28 bg-gray-100 rounded-sm"></div>
                </td>
                <td class="px-5 py-4">
                  <div class="h-5 w-24 bg-gray-100 rounded-sm mx-auto"></div>
                </td>
                <td class="px-5 py-4">
                  <div class="h-6 w-14 bg-gray-100 rounded-sm mx-auto"></div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="md:hidden divide-y divide-gray-50">
          <div
            v-for="card in 5"
            :key="`krt-mobile-skeleton-${card}`"
            class="p-4 hover:bg-gray-50 transition-colors"
          >
            <div class="flex justify-between items-start mb-2">
              <div>
                <div class="h-2.5 w-20 bg-gray-100 rounded-sm"></div>
                <div class="h-4 w-40 bg-gray-200 rounded-sm mt-0.5"></div>
                <div class="h-3 w-24 bg-gray-100 rounded-sm mt-1"></div>
              </div>
              <div class="h-5 w-24 bg-gray-100 rounded-sm ml-2"></div>
            </div>
            <div class="mt-3 flex justify-between items-center">
              <div class="h-3 w-24 bg-gray-100 rounded-sm"></div>
              <div class="h-3 w-20 bg-gray-100 rounded-sm"></div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <div v-else class="space-y-6">
      <!-- KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors shadow-sm flex flex-col h-full">
        <div class="flex items-start justify-between mb-4">
          <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">Laporan Masuk</p>
            <p class="text-xs text-gray-400 mt-0.5">Belum ditindaklanjuti</p>
          </div>
          <div class="bg-blue-50 w-7 h-7 flex items-center justify-center shrink-0 rounded-sm">
            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
          </div>
        </div>
        <div class="mt-auto">
          <span class="text-3xl font-extralight tracking-tight text-gray-900">{{ krtStore.summary?.aktif ?? 0 }}</span>
        </div>
      </div>

      <div class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors shadow-sm flex flex-col h-full">
        <div class="flex items-start justify-between mb-4">
          <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">Menunggu Verifikasi</p>
            <p class="text-xs text-gray-400 mt-0.5">Perlu inspeksi fisik</p>
          </div>
          <div class="bg-amber-50 w-7 h-7 flex items-center justify-center shrink-0 rounded-sm">
            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </div>
        </div>
        <div class="mt-auto">
          <span class="text-3xl font-extralight tracking-tight text-gray-900">{{ krtStore.summary?.menunggu_verifikasi ?? 0 }}</span>
        </div>
      </div>

      <div class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors shadow-sm flex flex-col h-full">
        <div class="flex items-start justify-between mb-4">
          <div>
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">Selesai Verifikasi</p>
            <p class="text-xs text-gray-400 mt-0.5">Sudah diberikan hasil</p>
          </div>
          <div class="bg-emerald-50 w-7 h-7 flex items-center justify-center shrink-0 rounded-sm">
            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
          </div>
        </div>
        <div class="mt-auto">
          <span class="text-3xl font-extralight tracking-tight text-gray-900">{{ completedVerificationCount }}</span>
        </div>
      </div>
    </div>

      <!-- Latest Reports -->
      <div class="bg-white border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-white">
        <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">Laporan Kerusakan Terbaru</h2>
        <router-link to="/krt/laporan-masuk" class="text-sm font-bold text-[#2F6B3F] hover:text-[#1e4a2a]">Lihat Semua →</router-link>
      </div>
      
      <!-- Desktop Table View -->
      <div v-if="recentReports.length > 0" class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap">
          <thead>
            <tr class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50">
              <th class="px-5 py-4">ID & Unit</th>
              <th class="px-5 py-4">Barang Utama</th>
              <th class="px-5 py-4">Lokasi Barang</th>
              <th class="px-5 py-4 text-center">Status</th>
              <th class="px-5 py-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="item in recentReports" :key="item.id" class="hover:bg-gray-50/50 transition-colors">
              <td class="px-5 py-4">
                <p class="font-mono text-gray-500 text-xs">{{ item.id }}</p>
                <p class="font-bold text-gray-800 text-xs mt-1">{{ item.unit }}</p>
              </td>
              <td class="px-5 py-4">
                <p class="font-bold text-gray-800">{{ item.barang }}</p>
                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                  <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                  {{ item.tanggal }}
                </p>
              </td>
              <td class="px-5 py-4 text-gray-600">{{ item.lokasi }}</td>
              <td class="px-5 py-4 text-center">
                <StatusBadge :status="item.status" />
              </td>
              <td class="px-5 py-4 text-center">
                <router-link to="/krt/laporan-masuk" class="text-xs font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-100 transition-colors">
                  Detail
                </router-link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile List View -->
      <div v-if="recentReports.length > 0" class="md:hidden divide-y divide-gray-50">
        <div v-for="item in recentReports" :key="item.id + '_mobile'" class="p-4 hover:bg-gray-50 transition-colors">
          <div class="flex justify-between items-start mb-2">
            <div>
              <span class="text-[10px] font-bold text-gray-400 tracking-wider font-mono">{{ item.id }}</span>
              <h3 class="font-bold text-gray-800 text-sm leading-tight mt-0.5">{{ item.barang }}</h3>
              <p class="text-xs text-gray-600 mt-1">{{ item.unit }}</p>
            </div>
            <StatusBadge :status="item.status" class="ml-2" />
          </div>
          <div class="mt-3 flex justify-between items-center text-xs">
            <p class="text-gray-500 flex items-center gap-1"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg> {{ item.tanggal }}</p>
            <router-link to="/krt/laporan-masuk" class="font-bold text-[#2F6B3F]">Lihat Detail &rarr;</router-link>
          </div>
        </div>
      </div>

      <div v-else class="px-5 py-12 text-center border-t border-gray-100">
        <div class="w-10 h-10 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center">
          <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a2 2 0 011.414.586l4.414 4.414A2 2 0 0119 9v10a2 2 0 01-2 2z" />
          </svg>
        </div>
        <h3 class="text-sm font-bold text-gray-700">Belum ada permohonan kerusakan</h3>
        <p class="text-xs text-gray-500 mt-1">Permohonan penggantian barang rusak yang diteruskan Biro 2 akan tampil di sini.</p>
      </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { useKrtStore } from '../../stores/krt.store';

const krtStore = useKrtStore();
const recentReports = computed(() => krtStore.reports.slice(0, 5));
const dashboardReady = ref(false);
const showSkeleton = computed(() => !dashboardReady.value);
const completedVerificationCount = computed(() => {
  const summary = krtStore.summary;
  return summary ? summary.total - summary.aktif : 0;
});

onMounted(async () => {
  await krtStore.fetchDashboard();
  dashboardReady.value = true;
});
</script>
