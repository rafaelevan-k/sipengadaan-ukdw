<template>
  <div class="space-y-6">
    <!-- Active Requests Grid (Cards on mobile, table on desktop) -->
    <div
      class="bg-white rounded-sm border border-gray-200 shadow-sm overflow-hidden"
      aria-labelledby="unit-pemohon-status-title"
    >
      <div class="border-b border-gray-200 bg-white px-6 py-4">
        <h2
          id="unit-pemohon-status-title"
          class="text-xs font-bold uppercase tracking-[0.2em] text-gray-800"
        >
          Status Pengajuan
        </h2>
      </div>

      <div class="grid grid-cols-1 gap-3 border-b border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-[minmax(18rem,1fr)_14rem_14rem_auto]">
        <div class="relative sm:col-span-2 lg:col-span-1">
          <input
            v-model="searchQuery"
            type="search"
            placeholder="Cari ID atau barang..."
            aria-label="Cari pengajuan"
            class="w-full rounded-sm border border-gray-300 bg-gray-50 py-2 pl-9 pr-3 text-sm text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white focus:ring-1 focus:ring-[#2F6B3F]"
          />
          <svg class="absolute left-3 top-2.5 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
        <select
          v-model="filterStatus"
          aria-label="Filter status pengajuan"
          class="w-full rounded-sm border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white focus:ring-1 focus:ring-[#2F6B3F]"
        >
          <option value="">Semua Status</option>
          <option v-for="status in availableStatuses" :key="status" :value="status">
            {{ status }}
          </option>
        </select>
        <select
          v-model="filterPeriod"
          aria-label="Filter periode pengajuan"
          class="w-full rounded-sm border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white focus:ring-1 focus:ring-[#2F6B3F]"
        >
          <option value="">Semua Periode</option>
          <option v-for="period in availablePeriods" :key="period.value" :value="period.value">
            {{ period.label }}
          </option>
        </select>
        <button
          v-if="searchQuery || filterStatus || filterPeriod"
          type="button"
          class="rounded-sm border border-gray-300 bg-white px-4 py-2 text-xs font-bold uppercase tracking-widest text-gray-600 transition-colors hover:bg-gray-100 sm:col-span-2 lg:col-span-1"
          @click="resetFilters"
        >
          Reset
        </button>
      </div>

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
                <div class="flex justify-center gap-2">
                  <button @click="openDetail(item)" class="text-gray-600 border border-gray-300 font-bold text-xs px-3 py-1.5 rounded-sm hover:bg-gray-100 transition-colors">
                    Detail
                  </button>
                  <button
                    v-if="canRevise(item)"
                    @click="openRevision(item)"
                    class="border border-amber-200 bg-white px-3 py-1.5 text-xs font-bold text-amber-700 transition-colors hover:bg-amber-50"
                  >
                    Revisi
                  </button>
                </div>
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
        <p class="text-gray-500 text-sm mt-1">Coba ubah kata kunci atau filter status dan periode.</p>
      </div>
    </div>

    <ProcurementStatusDetailModal
      v-if="selectedItem"
      :request="selectedItem"
      :can-revise="canRevise(selectedItem)"
      @close="closeDetail"
      @revise="openRevision(selectedItem)"
    />

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useRoute, useRouter } from 'vue-router';
import ProcurementStatusDetailModal from '../../components/common/ProcurementStatusDetailModal.vue';
import { useUnitPemohonStore } from '../../stores/unitPemohon.store';
import { getJson } from '../../services/api';

const route = useRoute();
const router = useRouter();
const unitPemohonStore = useUnitPemohonStore();
const { statusRequests } = storeToRefs(unitPemohonStore);

const searchQuery = ref('');
const filterStatus = ref('');
const filterPeriod = ref('');
const selectedItem = ref(null);
const requests = computed(() => statusRequests.value);
let detailSequence = 0;

const periodLabel = (period) => {
  const [year, month] = period.split('-').map(Number);

  return new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
  }).format(new Date(year, month - 1, 1));
};

const availableStatuses = computed(() =>
  [...new Set(requests.value.map((item) => item.status).filter(Boolean))].sort((left, right) =>
    left.localeCompare(right, 'id'),
  ),
);

const availablePeriods = computed(() =>
  [...new Set(requests.value.map((item) => item.tanggal_iso?.slice(0, 7)).filter(Boolean))]
    .sort((left, right) => right.localeCompare(left))
    .map((value) => ({ value, label: periodLabel(value) })),
);

const routeIdentity = () => {
  const userId = String(route.query.user_id ?? '');
  const email = String(route.query.email ?? '');

  if (/^\d+$/.test(userId)) {
    return { user_id: Number(userId) };
  }

  return email ? { email } : undefined;
};

onMounted(() => {
  unitPemohonStore.fetchStatus(routeIdentity());
});

const filteredRequests = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();

  return requests.value.filter((item) => {
    const matchSearch = !query
      || item.id.toLowerCase().includes(query)
      || item.barang.toLowerCase().includes(query);
    const matchStatus = !filterStatus.value || item.status === filterStatus.value;
    const matchPeriod = !filterPeriod.value || item.tanggal_iso?.startsWith(filterPeriod.value);

    return matchSearch && matchStatus && matchPeriod;
  });
});

const resetFilters = () => {
  searchQuery.value = '';
  filterStatus.value = '';
  filterPeriod.value = '';
};

const openDetail = async (item) => {
  const sequence = ++detailSequence;
  selectedItem.value = item;
  document.body.style.overflow = 'hidden';

  try {
    const response = await getJson('/api/v1/permohonan-pengadaan/' + item.permohonan_id);

    if (sequence !== detailSequence || !response?.data) return;

    // The status collection also contains delivery and approval metadata that
    // is not part of the generic detail resource. Preserve that metadata while
    // replacing every request field with the latest server-side revision.
    const freshItem = { ...item, ...response.data };
    selectedItem.value = freshItem;

    const index = statusRequests.value.findIndex(
      (request) => request.permohonan_id === item.permohonan_id,
    );
    if (index >= 0) statusRequests.value[index] = freshItem;
  } catch {
    // Keep the collection snapshot visible if the detail request cannot be
    // loaded. The next open will retry the no-store request.
  }
};

const closeDetail = () => {
  detailSequence++;
  selectedItem.value = null;
  document.body.style.overflow = '';
};

const canRevise = (item) => item?.status_code === 'revisi_unit_pemohon';

const openRevision = (item) => {
  if (!canRevise(item)) return;

  const query = { revisi_id: String(item.permohonan_id) };
  const userId = route.query.user_id;
  const email = route.query.email;

  if (userId) query.user_id = String(Array.isArray(userId) ? userId[0] : userId);
  if (email) query.email = String(Array.isArray(email) ? email[0] : email);

  closeDetail();
  router.push({ name: 'UnitPemohonAjukanPengadaan', query });
};

const getStatusClass = (status) => {
  if (status.includes('Menunggu Verifikasi') || status.includes('Pending')) return 'bg-amber-50 text-amber-800 border-amber-200';
  if (status === 'Disetujui' || status === 'Selesai') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
  if (status === 'Revisi Diminta' || status === 'Ditolak') return 'bg-rose-50 text-rose-800 border-rose-200';
  if (status === 'Diproses Pembelian' || status === 'Menunggu Pembayaran') return 'bg-blue-50 text-blue-800 border-blue-200';
  if (status === 'Siap Distribusi' || status === 'Dikirim' || status === 'Sedang Dalam Proses Distribusi') return 'bg-indigo-50 text-indigo-800 border-indigo-200';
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
  if (status === 'Siap Distribusi' || status === 'Dikirim' || status === 'Sedang Dalam Proses Distribusi') return 'bg-indigo-500';
  return 'bg-slate-500';
};

</script>
