<template>
  <section class="bg-white border border-gray-200 p-6 mb-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">
          Alur Pengadaan Aktif
        </h3>
        <p class="text-xs text-gray-500 mt-0.5 tracking-tight">
          Jumlah permohonan aktif di setiap tahap proses
        </p>
      </div>
      <span
        class="text-[11px] text-gray-400 font-medium uppercase tracking-widest border border-gray-200 px-3 py-1"
        >Real-time</span
      >
    </div>
    <div class="flex items-stretch gap-0 overflow-x-auto pb-2">
      <div v-for="(stage, idx) in stages" :key="stage.key" class="flex items-center shrink-0">
        <!-- Stage Card -->
        <div
          :class="[
            'border px-4 py-3 min-w-[110px] cursor-pointer transition-all group',
            stage.active
              ? 'border-[#F7C85C] bg-[#2F6B3F]/5'
              : 'border-gray-200 bg-white hover:border-gray-300',
          ]"
        >
          <div class="flex items-center justify-between mb-1">
            <span
              :class="stage.active ? 'text-[#2F6B3F]' : 'text-gray-400'"
              class="text-[10px] font-bold uppercase tracking-widest"
              >{{ stage.key }}</span
            >
            <span
              v-if="stage.count > 0"
              :class="stage.urgent ? 'bg-rose-100 text-rose-700' : 'bg-gray-100 text-gray-600'"
              class="text-[10px] font-bold px-1.5 py-0.5 rounded-sm"
              >{{ stage.count }}</span
            >
            <span v-else class="text-[10px] text-gray-300 font-medium">—</span>
          </div>
          <p
            class="text-xs font-semibold text-gray-700 leading-tight mt-1 group-hover:text-[#2F6B3F] transition-colors"
          >
            {{ stage.label }}
          </p>
          <!-- Mini progress bar -->
          <div class="mt-2 h-1 bg-gray-100 rounded-none">
            <div
              :style="{ width: stage.progressPct + '%' }"
              :class="stage.active ? 'bg-[#F7C85C]' : 'bg-gray-300'"
              class="h-full transition-all rounded-none"
            ></div>
          </div>
        </div>
        <!-- Arrow -->
        <div v-if="idx < stages.length - 1" class="flex items-center px-1 shrink-0">
          <svg class="w-4 h-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M9 5l7 7-7 7"
            />
          </svg>
        </div>
      </div>
    </div>
    <div class="flex gap-4 mt-4 pt-4 border-t border-gray-100">
      <div class="flex items-center gap-1.5">
        <span class="w-2 h-2 rounded-full bg-[#F7C85C]"></span>
        <span class="text-[11px] text-gray-500">Tahap aktif</span>
      </div>
      <div class="flex items-center gap-1.5">
        <span class="w-2 h-2 rounded-full bg-rose-400"></span>
        <span class="text-[11px] text-gray-500">Perlu tindakan mendesak</span>
      </div>
      <div class="flex items-center gap-1.5">
        <span class="w-2 h-2 rounded-full bg-gray-300"></span>
        <span class="text-[11px] text-gray-500">Tidak ada antrian</span>
      </div>
    </div>
  </section>
</template>

<script setup>
const stages = [
  {
    key: '01',
    label: 'Permohonan Masuk',
    count: 47,
    active: true,
    urgent: false,
    progressPct: 100,
  },
  { key: '02', label: 'Verifikasi Biro 2', count: 12, active: true, urgent: true, progressPct: 75 },
  {
    key: '03',
    label: 'Approval Kepala Biro 2',
    count: 8,
    active: true,
    urgent: false,
    progressPct: 60,
  },
  { key: '04', label: 'Approval WR2', count: 5, active: true, urgent: false, progressPct: 45 },
  { key: '05', label: 'Proses Pembelian', count: 9, active: true, urgent: false, progressPct: 55 },
  { key: '06', label: 'Invoice', count: 6, active: true, urgent: true, progressPct: 40 },
  { key: '07', label: 'Pembayaran', count: 4, active: true, urgent: false, progressPct: 30 },
  { key: '08', label: 'Distribusi', count: 11, active: true, urgent: true, progressPct: 50 },
  { key: '09', label: 'Selesai', count: 56, active: false, urgent: false, progressPct: 100 },
]
</script>
