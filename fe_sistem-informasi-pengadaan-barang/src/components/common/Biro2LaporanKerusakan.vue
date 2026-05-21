<template>
  <section class="bg-white border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Laporan Kerusakan & Verifikasi KRT</h3>
        <p class="text-xs text-gray-400 mt-0.5">Entitas: Laporan_Kerusakan, Verifikasi_Kerusakan</p>
      </div>
    </div>

    <!-- 5 Mini Status Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
      <div v-for="s in statusCards" :key="s.label" :class="s.bg" class="border px-4 py-3">
        <p :class="s.labelClass" class="text-[10px] font-bold uppercase tracking-widest leading-tight">{{ s.label }}</p>
        <p :class="s.valueClass" class="text-2xl font-light mt-1">{{ s.value }}</p>
      </div>
    </div>

    <!-- Report List -->
    <div class="space-y-2">
      <div v-for="r in reports" :key="r.id"
        class="flex items-start gap-3 p-3 border border-gray-100 hover:border-gray-200 hover:bg-gray-50/30 transition-all text-xs group">
        <div class="w-8 h-8 border border-gray-200 bg-gray-50 flex items-center justify-center shrink-0 mt-0.5">
          <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
          </svg>
        </div>
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2">
            <p class="font-mono text-gray-400 text-[11px]">{{ r.id }}</p>
            <span :class="reportStatusClass(r.status)" class="text-[10px] font-bold px-2 py-0.5 border uppercase tracking-wide">{{ r.status }}</span>
          </div>
          <p class="font-semibold text-gray-800 mt-0.5">{{ r.barang }}</p>
          <p class="text-gray-500 mt-0.5">Unit: {{ r.unit }} — {{ r.deskripsi }}</p>
          <p class="text-gray-400 text-[10px] mt-0.5">Dilaporkan: {{ r.tanggal }}</p>
        </div>
        <div class="text-right shrink-0">
          <button v-if="r.convertible" class="text-[11px] font-bold text-amber-700 border border-amber-300 bg-amber-50 px-2 py-1 hover:bg-amber-600 hover:text-white hover:border-amber-600 transition-colors whitespace-nowrap">
            Konversi ke Permohonan
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
const statusCards = [
  { label: 'Laporan Masuk', value: 18, bg: 'bg-gray-50 border-gray-200', labelClass: 'text-gray-500', valueClass: 'text-gray-800' },
  { label: 'Menunggu Verifikasi KRT', value: 7, bg: 'bg-amber-50 border-amber-200', labelClass: 'text-amber-700', valueClass: 'text-amber-800' },
  { label: 'Terverifikasi Rusak', value: 5, bg: 'bg-orange-50 border-orange-200', labelClass: 'text-orange-700', valueClass: 'text-orange-800' },
  { label: 'Tidak Perlu Pengadaan', value: 4, bg: 'bg-gray-50 border-gray-200', labelClass: 'text-gray-500', valueClass: 'text-gray-700' },
  { label: 'Jadi Permohonan', value: 2, bg: 'bg-green-50 border-green-200', labelClass: 'text-green-700', valueClass: 'text-green-800' },
]

const reports = [
  { id: 'KRS-2026-089', barang: 'AC Split Daikin 2 PK (Unit B-204)', unit: 'Kerumahtanggaan', deskripsi: 'Kompresor mati, tidak dapat diperbaiki', tanggal: '10 Mei 2026', status: 'Terverifikasi Rusak', convertible: true },
  { id: 'KRS-2026-086', barang: 'Proyektor BenQ W1700 (Ruang Rapat)', unit: 'BAA', deskripsi: 'Lampu proyektor padam, perlu penggantian', tanggal: '8 Mei 2026', status: 'Menunggu Verifikasi KRT', convertible: false },
  { id: 'KRS-2026-082', barang: 'PC Desktop Lab Komputer (5 unit)', unit: 'FTI', deskripsi: 'Motherboard terbakar, tidak dapat diperbaiki', tanggal: '5 Mei 2026', status: 'Jadi Permohonan', convertible: false },
  { id: 'KRS-2026-079', barang: 'Kursi Ergonomis Kantor (3 unit)', unit: 'Kerumahtanggaan', deskripsi: 'Mekanisme sandaran rusak, bisa diperbaiki bengkel', tanggal: '2 Mei 2026', status: 'Tidak Perlu Pengadaan', convertible: false },
]

const reportStatusClass = (s) => ({
  'Menunggu Verifikasi KRT': 'bg-amber-50 text-amber-800 border-amber-200',
  'Terverifikasi Rusak': 'bg-orange-50 text-orange-800 border-orange-200',
  'Jadi Permohonan': 'bg-green-50 text-green-800 border-green-200',
  'Tidak Perlu Pengadaan': 'bg-gray-100 text-gray-600 border-gray-200',
}[s] || 'bg-gray-50 text-gray-600 border-gray-200')
</script>
