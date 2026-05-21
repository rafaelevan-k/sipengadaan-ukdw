<template>
  <section class="bg-white border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Tugas Operasional Biro 2</h3>
        <p class="text-xs text-gray-400 mt-0.5">Berdasarkan Activity Diagram — {{ pendingCount }} tugas menunggu</p>
      </div>
      <span class="text-xs font-bold text-rose-600 border border-rose-200 bg-rose-50 px-2 py-1">{{ urgentCount }} Mendesak</span>
    </div>
    <div class="space-y-2">
      <div v-for="task in tasks" :key="task.id"
        class="flex items-start gap-3 p-3 border border-gray-100 hover:border-gray-200 hover:bg-gray-50/50 transition-all group cursor-pointer">
        <input type="checkbox" :checked="task.done"
          class="mt-0.5 w-4 h-4 border-gray-300 text-[#2F6B3F] focus:ring-[#2F6B3F] shrink-0 cursor-pointer" />
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <p :class="task.done ? 'line-through text-gray-400' : 'text-gray-800'"
              class="text-sm font-semibold tracking-tight">{{ task.title }}</p>
            <span :class="priorityClass(task.priority)" class="text-[10px] font-bold px-2 py-0.5 uppercase tracking-wide">{{ task.priority }}</span>
          </div>
          <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">{{ task.desc }}</p>
          <div class="flex items-center gap-3 mt-1.5">
            <span class="text-[10px] text-gray-400 flex items-center gap-1">
              <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              {{ task.sla }}
            </span>
            <span v-if="task.ref" class="text-[10px] text-[#2F6B3F] font-mono">{{ task.ref }}</span>
          </div>
        </div>
        <button class="text-[11px] text-[#2F6B3F] font-bold border border-[#2F6B3F] px-2 py-1 opacity-0 group-hover:opacity-100 transition-opacity hover:bg-[#2F6B3F] hover:text-white whitespace-nowrap">
          Tindak Lanjut
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'

const tasks = [
  { id: 1, title: 'Verifikasi permohonan baru', desc: '12 permohonan menunggu verifikasi kelengkapan dokumen dan alasan pengajuan', priority: 'Mendesak', sla: 'Batas: Hari ini, 17.00', ref: 'PRM-2026-0505, +11 lainnya', done: false },
  { id: 2, title: 'Cek alasan pengajuan barang', desc: 'Validasi kesesuaian alasan pengajuan FTI dengan kebutuhan aktual dan ketersediaan anggaran unit', priority: 'Mendesak', sla: 'Batas: Besok, 12.00', ref: 'PRM-2026-0512', done: false },
  { id: 3, title: 'Konfirmasi ulang pembelian', desc: 'Konfirmasi ulang spesifikasi dan harga kepada supplier sebelum PO diterbitkan', priority: 'Normal', sla: 'Batas: 23 Mei 2026', ref: 'PBL-2026-031', done: false },
  { id: 4, title: 'Pilih supplier untuk pengadaan AC', desc: 'Evaluasi 3 penawaran supplier berdasarkan harga, reputasi, dan garansi produk', priority: 'Normal', sla: 'Batas: 24 Mei 2026', ref: 'PRM-2026-0429', done: false },
  { id: 5, title: 'Buat Purchase Order', desc: 'Terbitkan PO untuk pembelian Server Dell yang sudah mendapat approval WR2', priority: 'Mendesak', sla: 'Batas: Hari ini, 16.00', ref: 'PRM-2026-0501', done: false },
  { id: 6, title: 'Upload invoice dari supplier', desc: 'Unggah invoice dari CV Maju Bersama untuk pembelian proyektor FTI', priority: 'Normal', sla: 'Batas: 25 Mei 2026', ref: 'INV-2026-045', done: false },
  { id: 7, title: 'Cek status pelunasan pembayaran', desc: 'Koordinasi dengan Kasir untuk konfirmasi status pembayaran DP invoice INV-2026-039', priority: 'Normal', sla: 'Batas: 27 Mei 2026', ref: 'INV-2026-039', done: false },
  { id: 8, title: 'Distribusi barang ke unit penerima', desc: '11 item barang siap distribusi, 3 di antaranya melewati jadwal distribusi yang ditetapkan', priority: 'Mendesak', sla: 'Terlambat 2 hari', ref: 'DST-2026-019', done: false },
  { id: 9, title: 'Tindak lanjut laporan kerusakan', desc: 'Verifikasi laporan kerusakan AC dari KRT, konversi menjadi permohonan pengadaan jika diperlukan', priority: 'Opsional', sla: 'Batas: 30 Mei 2026', ref: 'KRS-2026-089', done: true },
]

const pendingCount = computed(() => tasks.filter(t => !t.done).length)
const urgentCount = computed(() => tasks.filter(t => t.priority === 'Mendesak' && !t.done).length)

const priorityClass = (p) => ({
  'Mendesak': 'bg-rose-50 text-rose-700 border border-rose-200',
  'Normal': 'bg-blue-50 text-blue-700 border border-blue-200',
  'Opsional': 'bg-gray-100 text-gray-500 border border-gray-200',
}[p] || 'bg-gray-100 text-gray-500')
</script>
