<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
      <div>
        <h1 class="text-2xl font-light tracking-tight text-gray-900">Approval Final</h1>
        <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">Evaluasi & Keputusan Akhir Pengadaan</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white border border-gray-200 p-4 shadow-sm">
      <div class="grid grid-cols-5 gap-4">
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Status</label>
          <select class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]">
            <option>Semua Status</option>
            <option>Pending WR2</option>
            <option>Disetujui WR2</option>
            <option>Ditolak WR2</option>
            <option>Revisi Diminta</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Unit</label>
          <select class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]">
            <option>Semua Unit</option>
            <option>Fakultas Teknologi Informasi</option>
            <option>Biro Administrasi Akademik</option>
            <option>Fakultas Bisnis</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Periode Masuk</label>
          <input type="month" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]" />
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Range Anggaran</label>
          <select class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]">
            <option>Semua Nominal</option>
            <option>&lt; Rp 50 Juta</option>
            <option>Rp 50 Juta - Rp 200 Juta</option>
            <option>&gt; Rp 200 Juta</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">SLA</label>
          <select class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F]">
            <option>Semua SLA</option>
            <option>Mendesak (&lt; 2 Hari)</option>
            <option>Aman (&gt; 2 Hari)</option>
            <option>Overdue</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Main Table -->
    <div class="bg-white border border-gray-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="text-xs font-bold text-gray-500 uppercase tracking-widest border-b border-gray-100 bg-gray-50">
              <th class="px-4 py-3">ID / Tanggal Masuk</th>
              <th class="px-4 py-3">Unit / Barang Utama</th>
              <th class="px-4 py-3">Jumlah & Estimasi</th>
              <th class="px-4 py-3">Persetujuan KB2</th>
              <th class="px-4 py-3">SLA</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="req in requests" :key="req.id" class="hover:bg-gray-50/50 transition-colors">
              <td class="px-4 py-3 whitespace-nowrap">
                <p class="font-mono text-gray-500 text-xs">{{ req.id }}</p>
                <p class="text-gray-500 mt-0.5 text-xs">{{ req.tanggalMasuk }}</p>
              </td>
              <td class="px-4 py-3">
                <p class="font-semibold text-gray-800 text-sm">{{ req.unit }}</p>
                <p class="font-medium text-gray-600 mt-0.5 text-xs">{{ req.barang }}</p>
                <p class="text-gray-400 mt-0.5 text-xs truncate max-w-[180px]">{{ req.alasan }}</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <p class="font-semibold text-gray-800 text-sm">{{ req.anggaran }}</p>
                <p class="text-gray-500 mt-0.5 text-xs">{{ req.jmlItem }} Item</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <p class="text-gray-800 text-sm">{{ req.kb2_date }}</p>
                <p class="text-[#2F6B3F] font-semibold mt-0.5 text-xs">Disetujui KB2</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span :class="req.slaOverdue ? 'text-rose-600 font-bold bg-rose-50 px-2 py-1 border border-rose-200' : 'text-amber-600 font-bold bg-amber-50 px-2 py-1 border border-amber-200'" class="text-xs uppercase">{{ req.sla }}</span>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span class="bg-purple-50 text-purple-700 border-purple-200 text-xs font-bold px-2 py-1 border uppercase tracking-wide">
                  {{ req.status }}
                </span>
              </td>
              <td class="px-4 py-3 text-right">
                <button @click="openDetail(req)" class="text-xs font-bold text-white bg-gray-800 border border-gray-800 px-3 py-1.5 hover:bg-gray-700 transition-colors">
                  Tinjau & Putuskan
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <!-- Pagination -->
      <div class="px-5 py-3 border-t border-gray-100 flex items-center justify-between bg-gray-50">
        <span class="text-xs text-gray-500">Menampilkan 1 hingga 5 dari 5 entri</span>
        <div class="flex space-x-1">
          <button class="px-3 py-1 border border-gray-200 text-gray-400 bg-white cursor-not-allowed text-xs">Mundur</button>
          <button class="px-3 py-1 border border-[#2F6B3F] text-white bg-[#2F6B3F] text-xs font-semibold">1</button>
          <button class="px-3 py-1 border border-gray-200 text-gray-600 bg-white hover:bg-gray-50 text-xs">Maju</button>
        </div>
      </div>
    </div>

    <!-- Review Modal/Drawer -->
    <div v-if="isModalOpen" class="fixed inset-0 z-50 flex justify-end">
      <!-- Backdrop -->
      <div class="absolute inset-0 bg-black/30 backdrop-blur-sm" @click="closeModal"></div>
      
      <!-- Drawer Content -->
      <div class="relative w-[600px] bg-white h-full shadow-2xl flex flex-col transform transition-transform border-l border-gray-200">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
          <div>
            <h2 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Tinjauan Approval Final</h2>
            <p class="text-xs font-mono text-gray-500 mt-0.5">{{ selectedReq?.id }}</p>
          </div>
          <button @click="closeModal" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        </div>

        <!-- Body -->
        <div class="flex-1 overflow-y-auto p-6 space-y-6">
          
          <!-- Identity -->
          <div class="bg-gray-50 p-4 border border-gray-100 rounded-sm">
            <div class="grid grid-cols-2 gap-4 text-xs">
              <div>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">Unit Pemohon</p>
                <p class="font-semibold text-gray-800 mt-1">{{ selectedReq?.unit }}</p>
              </div>
              <div>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">Tanggal Masuk WR2</p>
                <p class="text-gray-800 mt-1">{{ selectedReq?.tanggalMasuk }}</p>
              </div>
              <div class="col-span-2">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">Alasan Pengajuan</p>
                <p class="text-gray-800 mt-1">{{ selectedReq?.alasan }}</p>
              </div>
            </div>
          </div>

          <!-- Item List -->
          <div>
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest border-b border-gray-200 pb-2 mb-3">Daftar Barang & Spesifikasi</h3>
            <div class="space-y-3">
              <div class="border border-gray-200 p-3 bg-white">
                <div class="flex justify-between items-start mb-2">
                  <span class="font-semibold text-xs text-gray-800">{{ selectedReq?.barang }}</span>
                  <span class="font-semibold text-xs text-gray-800">{{ selectedReq?.anggaran }}</span>
                </div>
                <p class="text-sm text-gray-600 mb-2">Processor: Intel Xeon Gold, RAM: 128GB, Storage: 4TB NVMe. Dibutuhkan segera untuk lab komputasi lanjut.</p>
                <div class="flex justify-between items-center text-xs text-gray-500">
                  <span>Jumlah: {{ selectedReq?.jmlItem }} Unit</span>
                  <a href="#" class="text-[#2F6B3F] hover:underline flex items-center gap-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                    Brosur_Dell_R750.pdf
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Budget Impact -->
          <div>
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest border-b border-gray-200 pb-2 mb-3">Dampak Anggaran</h3>
            <div class="bg-blue-50 border border-blue-100 p-4 rounded-sm flex items-center justify-between text-xs">
              <div>
                <p class="text-blue-800 font-semibold mb-1">Plafon Sisa Unit (Estimasi)</p>
                <p class="text-blue-600">Rp 1.250.000.000</p>
              </div>
              <div class="text-right">
                <p class="text-blue-800 font-semibold mb-1">Nilai Pengajuan Ini</p>
                <p class="text-rose-600 font-bold">- {{ selectedReq?.anggaran }}</p>
              </div>
            </div>
          </div>

          <!-- Approval History -->
          <div>
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest border-b border-gray-200 pb-2 mb-3">Riwayat Persetujuan</h3>
            <div class="space-y-3 relative pl-4 border-l-2 border-gray-100 ml-2">
              <div class="relative">
                <div class="absolute -left-[23px] top-1 w-3 h-3 bg-[#2F6B3F] rounded-full border-2 border-white"></div>
                <p class="text-xs font-semibold text-gray-800">Disetujui Kepala Biro 2</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ selectedReq?.kb2_date }} — "Anggaran tersedia, spesifikasi sesuai standar universitas."</p>
              </div>
              <div class="relative">
                <div class="absolute -left-[23px] top-1 w-3 h-3 bg-gray-400 rounded-full border-2 border-white"></div>
                <p class="text-xs font-semibold text-gray-800">Verifikasi Biro 2</p>
                <p class="text-xs text-gray-500 mt-0.5">20 Mei 2026, 11:30 — "Dokumen lengkap."</p>
              </div>
            </div>
          </div>

          <!-- Decision Form -->
          <div>
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest border-b border-gray-200 pb-2 mb-3">Keputusan Wakil Rektor 2</h3>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Catatan Keputusan</label>
            <textarea rows="3" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-gray-400 placeholder-gray-400" placeholder="Tambahkan catatan untuk Biro 2 atau Unit Pemohon..."></textarea>
          </div>

        </div>

        <!-- Footer Actions -->
        <div class="p-5 border-t border-gray-200 bg-gray-50 flex justify-between">
          <button @click="closeModal" class="text-xs font-bold text-gray-600 px-4 py-2 hover:bg-gray-200 transition-colors border border-transparent">
            Batal
          </button>
          <div class="flex gap-2">
            <button @click="closeModal" class="text-xs font-bold text-rose-600 bg-white border border-rose-200 px-4 py-2 hover:bg-rose-50 transition-colors">
              Tolak
            </button>
            <button @click="closeModal" class="text-xs font-bold text-amber-600 bg-white border border-amber-200 px-4 py-2 hover:bg-amber-50 transition-colors">
              Minta Revisi
            </button>
            <button @click="closeModal" class="text-xs font-bold text-white bg-[#2F6B3F] border border-[#2F6B3F] px-5 py-2 hover:bg-[#245230] transition-colors shadow-sm">
              Setujui Final
            </button>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref } from 'vue'

const isModalOpen = ref(false)
const selectedReq = ref(null)

const requests = ref([
  { id: 'PRM-2026-0512', tanggalMasuk: '21 Mei 2026, 14:30', unit: 'Fakultas Teknologi Informasi', barang: 'Server Dell PowerEdge R750', alasan: 'Pembaruan server utama lab jaringan yang sudah usia 5 tahun', anggaran: 'Rp 348.000.000', jmlItem: 2, kb2_date: '21 Mei 2026, 11:15', sla: 'Sisa 4 Jam', slaOverdue: true, status: 'Pending WR2' },
  { id: 'PRM-2026-0510', tanggalMasuk: '20 Mei 2026, 09:00', unit: 'Fakultas Kedokteran', barang: 'Manekin Anatomi Full Body', alasan: 'Alat peraga tambahan untuk praktikum angkatan baru', anggaran: 'Rp 125.000.000', jmlItem: 5, kb2_date: '19 Mei 2026, 15:45', sla: 'Sisa 1 Hari', slaOverdue: false, status: 'Pending WR2' },
  { id: 'PRM-2026-0508', tanggalMasuk: '19 Mei 2026, 13:20', unit: 'Biro Administrasi Akademik', barang: 'Lisensi Microsoft 365 E3', alasan: 'Perpanjangan lisensi tahunan untuk seluruh staf BAA', anggaran: 'Rp 126.000.000', jmlItem: 45, kb2_date: '18 Mei 2026, 10:10', sla: 'Sisa 2 Hari', slaOverdue: false, status: 'Pending WR2' },
  { id: 'PRM-2026-0505', tanggalMasuk: '18 Mei 2026, 16:50', unit: 'Fakultas Bisnis', barang: 'Renovasi Ruang Rapat & Instalasi', alasan: 'Perbaikan plafon ruang rapat dekanat dan instalasi proyektor baru', anggaran: 'Rp 89.600.000', jmlItem: 1, kb2_date: '18 Mei 2026, 13:30', sla: 'Sisa 3 Hari', slaOverdue: false, status: 'Pending WR2' },
  { id: 'PRM-2026-0501', tanggalMasuk: '15 Mei 2026, 10:00', unit: 'Perpustakaan', barang: 'Sistem RFID Koleksi Perpustakaan', alasan: 'Otomatisasi peminjaman dan pengembalian buku untuk efisiensi', anggaran: 'Rp 215.000.000', jmlItem: 1, kb2_date: '14 Mei 2026, 09:00', sla: 'Sisa 5 Hari', slaOverdue: false, status: 'Pending WR2' },
])

const openDetail = (req) => {
  selectedReq.value = req
  isModalOpen.value = true
}

const closeModal = () => {
  isModalOpen.value = false
  setTimeout(() => { selectedReq.value = null }, 200)
}
</script>
