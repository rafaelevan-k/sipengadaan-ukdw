<template>
  <section class="bg-white border border-gray-200 mb-6">
    <!-- Table Header -->
    <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Monitoring Persetujuan Pengajuan</h3>
        <p class="text-xs text-gray-400 mt-0.5">Kelola Permohonan & Approval Pengadaan — {{ requests.length }} permohonan aktif</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <select v-model="filterStatus" class="text-xs border border-gray-200 px-3 py-1.5 bg-gray-50 text-gray-700 font-medium focus:outline-none focus:border-[#2F6B3F]">
          <option value="">Semua Status</option>
          <option>Menunggu Verifikasi Biro 2</option>
          <option>Pending Kepala Biro 2</option>
          <option>Pending WR2</option>
          <option>Revisi Unit Pemohon</option>
          <option>Disetujui</option>
          <option>Ditolak</option>
        </select>
        <select v-model="filterUnit" class="text-xs border border-gray-200 px-3 py-1.5 bg-gray-50 text-gray-700 font-medium focus:outline-none focus:border-[#2F6B3F]">
          <option value="">Semua Unit</option>
          <option>FTI</option>
          <option>Fak. Bisnis</option>
          <option>Perpustakaan</option>
          <option>BAA</option>
          <option>Kerumahtanggaan</option>
        </select>
        <select class="text-xs border border-gray-200 px-3 py-1.5 bg-gray-50 text-gray-700 font-medium focus:outline-none focus:border-[#2F6B3F]">
          <option>Periode: Mei 2026</option>
          <option>April 2026</option>
          <option>Maret 2026</option>
        </select>
        <select class="text-xs border border-gray-200 px-3 py-1.5 bg-gray-50 text-gray-700 font-medium focus:outline-none focus:border-[#2F6B3F]">
          <option>Semua Level Approval</option>
          <option>Biro 2</option>
          <option>Kepala Biro 2</option>
          <option>WR2</option>
        </select>
      </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="text-[10px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50/50">
            <th class="px-4 py-3 whitespace-nowrap">ID Permohonan</th>
            <th class="px-4 py-3 whitespace-nowrap">Unit Pemohon</th>
            <th class="px-4 py-3 whitespace-nowrap">Barang Utama</th>
            <th class="px-4 py-3 whitespace-nowrap">Alasan Pengajuan</th>
            <th class="px-4 py-3 whitespace-nowrap">Est. Anggaran</th>
            <th class="px-4 py-3 whitespace-nowrap">Status Approval</th>
            <th class="px-4 py-3 whitespace-nowrap">Pending di</th>
            <th class="px-4 py-3 whitespace-nowrap">Tgl Masuk</th>
            <th class="px-4 py-3 whitespace-nowrap">SLA</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <tr v-for="req in filteredRequests" :key="req.id" class="hover:bg-gray-50/70 transition-colors group">
            <td class="px-4 py-4 font-mono text-gray-400 text-[11px] whitespace-nowrap">{{ req.id }}</td>
            <td class="px-4 py-4 whitespace-nowrap">
              <span class="font-semibold text-gray-700">{{ req.unit }}</span>
            </td>
            <td class="px-4 py-4">
              <p class="font-semibold text-gray-800 leading-tight">{{ req.barang }}</p>
              <p class="text-gray-400 text-[10px] mt-0.5">{{ req.qty }}</p>
            </td>
            <td class="px-4 py-4 max-w-[180px]">
              <p class="text-gray-500 leading-tight line-clamp-2">{{ req.alasan }}</p>
            </td>
            <td class="px-4 py-4 font-semibold text-gray-800 whitespace-nowrap">{{ req.anggaran }}</td>
            <td class="px-4 py-4 whitespace-nowrap">
              <span :class="statusClass(req.status)" class="inline-flex items-center gap-1.5 px-2 py-1 text-[10px] font-bold uppercase tracking-wide border">
                <span class="w-1.5 h-1.5 rounded-full" :class="statusDot(req.status)"></span>
                {{ req.status }}
              </span>
            </td>
            <td class="px-4 py-4 text-gray-500 whitespace-nowrap">{{ req.pendingDi || '—' }}</td>
            <td class="px-4 py-4 text-gray-500 whitespace-nowrap">{{ req.tanggal }}</td>
            <td class="px-4 py-4 whitespace-nowrap">
              <span :class="req.slaOverdue ? 'text-rose-600 font-bold' : 'text-gray-500'">{{ req.sla }}</span>
            </td>
            <td class="px-4 py-4 text-right whitespace-nowrap">
              <button class="text-[11px] font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1 hover:bg-[#2F6B3F] hover:text-white transition-colors">
                Detail
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="px-6 py-3 border-t border-gray-100 bg-gray-50/50 flex justify-between items-center">
      <p class="text-[11px] text-gray-400">Menampilkan {{ filteredRequests.length }} dari {{ requests.length }} permohonan</p>
      <button class="text-[11px] text-[#2F6B3F] font-semibold hover:underline">Lihat Semua Permohonan →</button>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'

const filterStatus = ref('')
const filterUnit = ref('')

const requests = ref([
  { id: 'PRM-2026-0512', unit: 'FTI', barang: 'Server Rackmount Dell PowerEdge R750', qty: '2 Unit', alasan: 'Kapasitas server existing sudah 95%, perlu ekspansi untuk kebutuhan lab AI semester depan', anggaran: 'Rp 348.000.000', status: 'Pending WR2', pendingDi: 'Wakil Rektor 2', tanggal: '12 Mei 2026', sla: '1 hari tersisa', slaOverdue: true },
  { id: 'PRM-2026-0508', unit: 'BAA', barang: 'Pembaruan Lisensi Microsoft 365 E3', qty: '150 akun', alasan: 'Lisensi existing habis 30 Juni 2026, diperlukan pembaruan untuk mendukung operasional akademik', anggaran: 'Rp 126.000.000', status: 'Pending Kepala Biro 2', pendingDi: 'Kepala Biro 2', tanggal: '8 Mei 2026', sla: '3 hari tersisa', slaOverdue: false },
  { id: 'PRM-2026-0505', unit: 'Fak. Bisnis', barang: 'Proyektor Interaktif Epson EB-1485Fi', qty: '4 Unit', alasan: 'Mendukung metode pembelajaran hybrid di ruang kelas berkapasitas 60 orang', anggaran: 'Rp 89.600.000', status: 'Menunggu Verifikasi Biro 2', pendingDi: 'Biro 2', tanggal: '5 Mei 2026', sla: '5 hari tersisa', slaOverdue: false },
  { id: 'PRM-2026-0503', unit: 'Perpustakaan', barang: 'Sistem RFID untuk Manajemen Koleksi', qty: '1 Paket', alasan: 'Modernisasi sistem pencatatan koleksi, menggantikan barcode lama yang sudah tidak akurat', anggaran: 'Rp 215.000.000', status: 'Revisi Unit Pemohon', pendingDi: 'Perpustakaan', tanggal: '3 Mei 2026', sla: 'Menunggu revisi', slaOverdue: false },
  { id: 'PRM-2026-0429', unit: 'Kerumahtanggaan', barang: 'AC Daikin Split 2 PK Inverter', qty: '8 Unit', alasan: 'Penggantian AC lama gedung B yang sudah rusak dan tidak efisien, laporan kerusakan KRT-2026-089', anggaran: 'Rp 68.000.000', status: 'Disetujui', pendingDi: '', tanggal: '29 Apr 2026', sla: '—', slaOverdue: false },
  { id: 'PRM-2026-0425', unit: 'FTI', barang: 'Switch Cisco Catalyst 9300 24-Port', qty: '3 Unit', alasan: 'Ekspansi jaringan lab komputer gedung C lantai 2', anggaran: 'Rp 72.500.000', status: 'Ditolak', pendingDi: '', tanggal: '25 Apr 2026', sla: '—', slaOverdue: false },
])

const filteredRequests = computed(() => {
  return requests.value.filter(r => {
    const matchStatus = !filterStatus.value || r.status === filterStatus.value
    const matchUnit = !filterUnit.value || r.unit === filterUnit.value
    return matchStatus && matchUnit
  })
})

const statusClass = (status) => {
  const m = {
    'Menunggu Verifikasi Biro 2': 'bg-amber-50 text-amber-800 border-amber-200',
    'Pending Kepala Biro 2': 'bg-orange-50 text-orange-800 border-orange-200',
    'Pending WR2': 'bg-purple-50 text-purple-800 border-purple-200',
    'Revisi Unit Pemohon': 'bg-yellow-50 text-yellow-800 border-yellow-200',
    'Disetujui': 'bg-green-50 text-green-800 border-green-200',
    'Ditolak': 'bg-rose-50 text-rose-800 border-rose-200',
  }
  return m[status] || 'bg-gray-50 text-gray-600 border-gray-200'
}

const statusDot = (status) => {
  const m = {
    'Menunggu Verifikasi Biro 2': 'bg-amber-500',
    'Pending Kepala Biro 2': 'bg-orange-500',
    'Pending WR2': 'bg-purple-500',
    'Revisi Unit Pemohon': 'bg-yellow-500',
    'Disetujui': 'bg-green-600',
    'Ditolak': 'bg-rose-500',
  }
  return m[status] || 'bg-gray-400'
}
</script>
