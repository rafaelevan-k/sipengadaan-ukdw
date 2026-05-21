<template>
  <section class="bg-white border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Distribusi Barang</h3>
        <p class="text-xs text-gray-400 mt-0.5">Kelola Distribusi — {{ distributions.length }} item aktif</p>
      </div>
    </div>
    <div class="space-y-2">
      <div v-for="d in distributions" :key="d.id"
        class="flex items-center gap-4 p-3 border border-gray-100 hover:border-gray-200 hover:bg-gray-50/30 transition-all text-xs">
        <div class="w-2 h-2 rounded-full shrink-0" :class="distDot(d.status)"></div>
        <div class="flex-1 min-w-0">
          <p class="font-semibold text-gray-800 leading-tight truncate">{{ d.barang }}</p>
          <p class="text-gray-400 mt-0.5">{{ d.qty }}</p>
        </div>
        <div class="text-right shrink-0">
          <p class="font-semibold text-gray-700">{{ d.unit }}</p>
          <p class="text-gray-400 text-[10px]">{{ d.tanggal }}</p>
        </div>
        <div class="shrink-0">
          <span :class="distStatusClass(d.status)" class="text-[10px] font-bold px-2 py-1 border uppercase tracking-wide whitespace-nowrap">{{ d.status }}</span>
        </div>
        <button class="shrink-0 text-[11px] font-bold text-[#2F6B3F] border border-[#2F6B3F] px-2 py-1 hover:bg-[#2F6B3F] hover:text-white transition-colors">
          Konfirmasi
        </button>
      </div>
    </div>
    <div class="mt-4 pt-3 border-t border-gray-100">
      <button class="text-[11px] text-[#2F6B3F] font-semibold hover:underline">Lihat Semua Distribusi →</button>
    </div>
  </section>
</template>

<script setup>
const distributions = [
  { id: 'DST-2026-021', barang: 'Server Rackmount Dell PowerEdge R750', qty: '2 unit', unit: 'FTI — Lab AI', tanggal: '20 Mei 2026', status: 'Siap Distribusi' },
  { id: 'DST-2026-020', barang: 'Proyektor Interaktif Epson EB-1485Fi', qty: '4 unit', unit: 'Fak. Bisnis — Gd. B', tanggal: '18 Mei 2026', status: 'Tertunda' },
  { id: 'DST-2026-019', barang: 'AC Daikin Split 2 PK Inverter', qty: '8 unit', unit: 'Kerumahtanggaan', tanggal: '15 Mei 2026', status: 'Tertunda' },
  { id: 'DST-2026-018', barang: 'Switch Cisco Catalyst 9300', qty: '3 unit', unit: 'FTI — Gd. C Lt. 2', tanggal: '14 Mei 2026', status: 'Diterima Unit' },
  { id: 'DST-2026-017', barang: 'Lisensi Microsoft 365 E3', qty: '150 akun', unit: 'BAA — Seluruh Staf', tanggal: '10 Mei 2026', status: 'Diterima Unit' },
]

const distDot = (s) => ({
  'Siap Distribusi': 'bg-blue-500',
  'Tertunda': 'bg-rose-500',
  'Diterima Unit': 'bg-green-600',
}[s] || 'bg-gray-400')

const distStatusClass = (s) => ({
  'Siap Distribusi': 'bg-blue-50 text-blue-800 border-blue-200',
  'Tertunda': 'bg-rose-50 text-rose-800 border-rose-200',
  'Diterima Unit': 'bg-green-50 text-green-800 border-green-200',
}[s] || 'bg-gray-50 text-gray-600 border-gray-200')
</script>
