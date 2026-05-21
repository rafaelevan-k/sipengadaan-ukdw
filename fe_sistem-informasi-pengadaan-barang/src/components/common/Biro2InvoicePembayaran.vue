<template>
  <section class="bg-white border border-gray-200 mb-6">
    <div class="px-6 py-4 border-b border-gray-100">
      <div class="flex justify-between items-start mb-4">
        <div>
          <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Invoice & Pembayaran</h3>
          <p class="text-xs text-gray-400 mt-0.5">Kelola Pembayaran — Entitas: Invoice, Pembayaran (Mei 2026)</p>
        </div>
        <button class="text-[11px] font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#2F6B3F] hover:text-white transition-colors">
          + Upload Invoice
        </button>
      </div>
      <!-- Summary Indicators -->
      <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div v-for="s in invoiceSummary" :key="s.label" class="bg-gray-50 border border-gray-100 px-4 py-3">
          <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">{{ s.label }}</p>
          <p :class="s.valueClass" class="text-xl font-semibold mt-1 tracking-tight">{{ s.value }}</p>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="text-[10px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50/50">
            <th class="px-4 py-3 whitespace-nowrap">Nomor Invoice</th>
            <th class="px-4 py-3 whitespace-nowrap">Supplier</th>
            <th class="px-4 py-3 whitespace-nowrap">Total</th>
            <th class="px-4 py-3 whitespace-nowrap">Tgl Invoice</th>
            <th class="px-4 py-3 whitespace-nowrap">Jenis Pembayaran</th>
            <th class="px-4 py-3 whitespace-nowrap">Status Pembayaran</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-gray-50/70 transition-colors">
            <td class="px-4 py-4 font-mono text-gray-500 text-[11px]">{{ inv.id }}</td>
            <td class="px-4 py-4 font-semibold text-gray-800">{{ inv.supplier }}</td>
            <td class="px-4 py-4 font-bold text-gray-900 whitespace-nowrap">{{ inv.total }}</td>
            <td class="px-4 py-4 text-gray-500 whitespace-nowrap">{{ inv.tanggal }}</td>
            <td class="px-4 py-4">
              <span class="text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-1 uppercase">{{ inv.jenis }}</span>
            </td>
            <td class="px-4 py-4">
              <span :class="invStatusClass(inv.status)" class="text-[10px] font-bold px-2 py-1 border uppercase tracking-wide">{{ inv.status }}</span>
            </td>
            <td class="px-4 py-4 text-right">
              <button class="text-[11px] font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1 hover:bg-[#2F6B3F] hover:text-white transition-colors">Detail</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="px-6 py-3 border-t border-gray-100 bg-gray-50/50">
      <button class="text-[11px] text-[#2F6B3F] font-semibold hover:underline">Lihat Semua Invoice →</button>
    </div>
  </section>
</template>

<script setup>
const invoiceSummary = [
  { label: 'Total Invoice Bulan Ini', value: '14', valueClass: 'text-gray-800' },
  { label: 'Belum Dibayar', value: '6', valueClass: 'text-rose-600' },
  { label: 'Pembayaran DP', value: '3', valueClass: 'text-amber-600' },
  { label: 'Pembayaran Lunas', value: '5', valueClass: 'text-green-700' },
  { label: 'Total Nominal', value: 'Rp 892M', valueClass: 'text-[#2F6B3F]' },
]

const invoices = [
  { id: 'INV-2026-052', supplier: 'PT Datascrip', total: 'Rp 348.000.000', tanggal: '16 Mei 2026', jenis: 'Termin 30%', status: 'Belum Dibayar' },
  { id: 'INV-2026-049', supplier: 'CV Maju Bersama', total: 'Rp 89.600.000', tanggal: '12 Mei 2026', jenis: 'Pelunasan', status: 'Belum Dibayar' },
  { id: 'INV-2026-045', supplier: 'PT Swadharma Sarana', total: 'Rp 72.500.000', tanggal: '10 Mei 2026', jenis: 'DP 50%', status: 'Dibayar Sebagian' },
  { id: 'INV-2026-039', supplier: 'PT Mitra Informatika', total: 'Rp 126.000.000', tanggal: '2 Mei 2026', jenis: 'Pelunasan', status: 'Lunas' },
  { id: 'INV-2026-035', supplier: 'CV Sumber Jaya', total: 'Rp 45.000.000', tanggal: '28 Apr 2026', jenis: 'DP 30%', status: 'Lunas' },
]

const invStatusClass = (s) => ({
  'Belum Dibayar': 'bg-rose-50 text-rose-800 border-rose-200',
  'Dibayar Sebagian': 'bg-amber-50 text-amber-800 border-amber-200',
  'Lunas': 'bg-green-50 text-green-800 border-green-200',
}[s] || 'bg-gray-50 text-gray-600 border-gray-200')
</script>
