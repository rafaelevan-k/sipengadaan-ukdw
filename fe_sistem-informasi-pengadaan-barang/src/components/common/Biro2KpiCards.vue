<template>
  <section>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-2">
      <div v-for="kpi in kpiCards" :key="kpi.key"
        class="bg-white border border-gray-200 p-5 flex flex-col justify-between min-h-[130px] hover:border-gray-300 transition-colors">
        <div class="flex justify-between items-start">
          <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-widest leading-tight max-w-[140px]">{{ kpi.label }}</p>
          <div :class="kpi.iconBg" class="w-8 h-8 flex items-center justify-center shrink-0 ml-2">
            <component :is="'svg'" class="w-4 h-4" :class="kpi.iconColor" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="kpi.iconPath" />
            </component>
          </div>
        </div>
        <div class="mt-3">
          <div class="flex items-end gap-2">
            <span class="text-[32px] font-light tracking-tight text-gray-900 leading-none">{{ kpi.value }}</span>
            <span v-if="kpi.unit" class="text-sm text-gray-400 mb-1">{{ kpi.unit }}</span>
          </div>
          <div class="flex items-center mt-2">
            <span class="w-2 h-2 rounded-full mr-2 shrink-0" :class="kpi.dotColor"></span>
            <p class="text-xs text-gray-500 tracking-tight">{{ kpi.statusText }}</p>
          </div>
        </div>
        <div class="mt-3 h-0.5 w-full" :class="kpi.barColor"></div>
      </div>
    </div>
  </section>
</template>

<script setup>
const kpiCards = [
  {
    key: 'masuk', label: 'Permohonan Masuk', value: 47, unit: 'permohonan',
    statusText: '+8 dari minggu lalu',
    iconBg: 'bg-slate-100', iconColor: 'text-slate-500', dotColor: 'bg-slate-400', barColor: 'bg-slate-200',
    iconPath: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'
  },
  {
    key: 'verifikasi', label: 'Menunggu Verifikasi Biro 2', value: 12, unit: 'permohonan',
    statusText: 'Perlu ditindaklanjuti segera',
    iconBg: 'bg-amber-50', iconColor: 'text-amber-600', dotColor: 'bg-amber-400', barColor: 'bg-amber-300',
    iconPath: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'
  },
  {
    key: 'approval_kb', label: 'Menunggu Approval Kepala Biro 2', value: 8, unit: 'permohonan',
    statusText: 'Rata-rata SLA: 2.1 hari',
    iconBg: 'bg-orange-50', iconColor: 'text-orange-600', dotColor: 'bg-orange-400', barColor: 'bg-orange-300',
    iconPath: 'M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z'
  },
  {
    key: 'approval_wr2', label: 'Menunggu Approval WR2', value: 5, unit: 'permohonan',
    statusText: 'Escalated untuk keputusan final',
    iconBg: 'bg-purple-50', iconColor: 'text-purple-600', dotColor: 'bg-purple-400', barColor: 'bg-purple-300',
    iconPath: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'
  },
  {
    key: 'pembelian', label: 'Pembelian Diproses', value: 9, unit: 'transaksi',
    statusText: 'Koordinasi aktif dengan supplier',
    iconBg: 'bg-blue-50', iconColor: 'text-blue-600', dotColor: 'bg-blue-400', barColor: 'bg-blue-300',
    iconPath: 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z'
  },
  {
    key: 'invoice', label: 'Invoice Belum Dibayar', value: 6, unit: 'invoice',
    statusText: 'Total: Rp 428.500.000',
    iconBg: 'bg-rose-50', iconColor: 'text-rose-600', dotColor: 'bg-rose-500', barColor: 'bg-rose-400',
    iconPath: 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'
  },
  {
    key: 'distribusi', label: 'Barang Belum Didistribusikan', value: 11, unit: 'item',
    statusText: '3 mendesak (melewati jadwal)',
    iconBg: 'bg-yellow-50', iconColor: 'text-yellow-700', dotColor: 'bg-yellow-500', barColor: 'bg-yellow-400',
    iconPath: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10'
  },
  {
    key: 'selesai', label: 'Pengadaan Selesai', value: 56, unit: 'pengadaan',
    statusText: 'Bulan berjalan (Mei 2026)',
    iconBg: 'bg-green-50', iconColor: 'text-[#2F6B3F]', dotColor: 'bg-[#2F6B3F]', barColor: 'bg-[#2F6B3F]',
    iconPath: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'
  }
]
</script>
