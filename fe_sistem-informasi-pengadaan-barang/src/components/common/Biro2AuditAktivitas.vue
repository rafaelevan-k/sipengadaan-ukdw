<template>
  <section class="bg-white border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Log Aktivitas Terkini</h3>
        <p class="text-xs text-gray-400 mt-0.5">Log sistem — seluruh aktor pengadaan</p>
      </div>
      <button class="text-[11px] text-[#2F6B3F] font-semibold hover:underline">Lihat Log Lengkap →</button>
    </div>
    <div class="space-y-0 relative">
      <!-- Vertical line -->
      <div class="absolute left-4 top-3 bottom-3 w-px bg-gray-100"></div>
      <div v-for="(event, idx) in activities" :key="idx" class="relative flex gap-4 pb-4">
        <!-- Dot -->
        <div class="relative z-10 flex-shrink-0 mt-1">
          <div :class="event.dotColor" class="w-3 h-3 rounded-full border-2 border-white shadow-sm"></div>
        </div>
        <!-- Content -->
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between gap-2">
            <div>
              <p class="text-xs font-semibold text-gray-800 leading-tight">
                <span :class="event.actorColor" class="font-bold">{{ event.actor }}</span>
                {{ event.action }}
              </p>
              <p v-if="event.detail" class="text-[11px] text-gray-500 mt-0.5 font-mono">{{ event.detail }}</p>
            </div>
            <p class="text-[10px] text-gray-400 whitespace-nowrap shrink-0">{{ event.time }}</p>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
const activities = [
  { actor: 'Biro 2 ', action: 'mendistribusikan barang ke unit penerima', detail: 'DST-2026-018 → FTI, Switch Cisco Catalyst 9300 (3 unit)', time: '10 menit lalu', dotColor: 'bg-[#2F6B3F]', actorColor: 'text-[#2F6B3F]' },
  { actor: 'Unit Kasir ', action: 'memperbarui status pembayaran menjadi Lunas', detail: 'INV-2026-039 → PT Mitra Informatika, Rp 126.000.000', time: '45 menit lalu', dotColor: 'bg-blue-500', actorColor: 'text-blue-700' },
  { actor: 'Supplier ', action: 'mengirim invoice untuk pembelian Server Dell', detail: 'INV-2026-052 → PT Datascrip, Rp 348.000.000', time: '1 jam lalu', dotColor: 'bg-purple-500', actorColor: 'text-purple-700' },
  { actor: 'Biro 2 ', action: 'menerbitkan Purchase Order untuk pembelian AC', detail: 'PBL-2026-035 → Supplier terpilih: PT Wahana Artha', time: '2 jam lalu', dotColor: 'bg-[#2F6B3F]', actorColor: 'text-[#2F6B3F]' },
  { actor: 'WR2 ', action: 'memberikan approval final untuk permohonan FTI', detail: 'PRM-2026-0501 → Server Rackmount, Rp 348.000.000 — Disetujui', time: '3 jam lalu', dotColor: 'bg-amber-500', actorColor: 'text-amber-700' },
  { actor: 'Kepala Biro 2 ', action: 'menyetujui pengadaan dan meneruskan ke WR2', detail: 'PRM-2026-0512 → Server Dell, eskalasi ke approval WR2', time: '5 jam lalu', dotColor: 'bg-orange-500', actorColor: 'text-orange-700' },
  { actor: 'Biro 2 ', action: 'memverifikasi dan meneruskan permohonan ke Kepala Biro', detail: 'PRM-2026-0508 → Lisensi Microsoft 365, BAA, Rp 126.000.000', time: '7 jam lalu', dotColor: 'bg-[#2F6B3F]', actorColor: 'text-[#2F6B3F]' },
  { actor: 'Unit Pemohon (FTI) ', action: 'membuat permohonan pengadaan baru', detail: 'PRM-2026-0512 → Server Rackmount Dell PowerEdge R750', time: 'Kemarin, 14.32', dotColor: 'bg-slate-400', actorColor: 'text-slate-600' },
]
</script>
