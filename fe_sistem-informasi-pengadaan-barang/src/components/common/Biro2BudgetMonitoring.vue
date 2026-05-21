<template>
  <section class="bg-white border border-gray-200 mb-6">
    <div class="px-6 py-4 border-b border-gray-100">
      <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Monitoring Anggaran per Unit</h3>
      <p class="text-xs text-gray-400 mt-0.5">Realisasi pengadaan — Tahun Anggaran 2026</p>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="text-[10px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50/50">
            <th class="px-4 py-3">Unit</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Total Permohonan</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Total Disetujui</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Realisasi Pembelian</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Sisa Anggaran</th>
            <th class="px-4 py-3 whitespace-nowrap">% Penggunaan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <tr v-for="b in budgets" :key="b.unit" class="hover:bg-gray-50/70 transition-colors">
            <td class="px-4 py-4 font-semibold text-gray-800">{{ b.unit }}</td>
            <td class="px-4 py-4 text-right text-gray-600">{{ b.permohonan }}</td>
            <td class="px-4 py-4 text-right font-semibold text-gray-800">{{ b.disetujui }}</td>
            <td class="px-4 py-4 text-right font-semibold text-gray-800">{{ b.realisasi }}</td>
            <td class="px-4 py-4 text-right" :class="b.pct >= 90 ? 'text-rose-600 font-bold' : b.pct >= 70 ? 'text-amber-600 font-semibold' : 'text-green-700 font-semibold'">
              {{ b.sisa }}
            </td>
            <td class="px-4 py-4 min-w-[160px]">
              <div class="flex items-center gap-2">
                <div class="flex-1 h-1.5 bg-gray-100 rounded-none">
                  <div :style="{ width: b.pct + '%' }"
                    :class="b.pct >= 90 ? 'bg-rose-500' : b.pct >= 70 ? 'bg-amber-400' : 'bg-[#2F6B3F]'"
                    class="h-full transition-all"></div>
                </div>
                <span :class="b.pct >= 90 ? 'text-rose-600 font-bold' : b.pct >= 70 ? 'text-amber-600' : 'text-gray-600'"
                  class="text-[11px] font-semibold w-8 text-right shrink-0">{{ b.pct }}%</span>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="px-6 py-3 border-t border-gray-100 bg-gray-50/50 flex gap-4">
      <div class="flex items-center gap-1.5"><span class="w-2.5 h-1.5 bg-[#2F6B3F]"></span><span class="text-[11px] text-gray-500">Aman (&lt;70%)</span></div>
      <div class="flex items-center gap-1.5"><span class="w-2.5 h-1.5 bg-amber-400"></span><span class="text-[11px] text-gray-500">Perhatian (70–90%)</span></div>
      <div class="flex items-center gap-1.5"><span class="w-2.5 h-1.5 bg-rose-500"></span><span class="text-[11px] text-gray-500">Kritis (&gt;90%)</span></div>
    </div>
  </section>
</template>

<script setup>
const budgets = [
  { unit: 'Fakultas Teknologi Informasi', permohonan: 'Rp 890M', disetujui: 'Rp 720M', realisasi: 'Rp 648M', sisa: 'Rp 72M', pct: 90 },
  { unit: 'Fakultas Bisnis', permohonan: 'Rp 450M', disetujui: 'Rp 380M', realisasi: 'Rp 285M', sisa: 'Rp 95M', pct: 75 },
  { unit: 'Biro Administrasi Akademik', permohonan: 'Rp 320M', disetujui: 'Rp 260M', realisasi: 'Rp 182M', sisa: 'Rp 78M', pct: 70 },
  { unit: 'Perpustakaan', permohonan: 'Rp 215M', disetujui: 'Rp 215M', realisasi: 'Rp 215M', sisa: 'Rp 0', pct: 100 },
  { unit: 'Kerumahtanggaan', permohonan: 'Rp 180M', disetujui: 'Rp 150M', realisasi: 'Rp 68M', sisa: 'Rp 82M', pct: 45 },
  { unit: 'Bagian Kemahasiswaan', permohonan: 'Rp 120M', disetujui: 'Rp 95M', realisasi: 'Rp 40M', sisa: 'Rp 55M', pct: 42 },
]
</script>
