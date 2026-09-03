<template>
  <section class="bg-white border border-gray-200 mb-6">
    <!-- Header & Summary -->
    <div class="px-6 py-4 border-b border-gray-100">
      <div class="flex justify-between items-start mb-4">
        <div>
          <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">
            Pembelian & Supplier Monitoring
          </h3>
          <p class="text-xs text-gray-400 mt-0.5">
            Kelola Pembelian — Entitas: Pembelian, Supplier, Purchase Order
          </p>
        </div>
        <button
          class="text-[11px] font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#2F6B3F] hover:text-white transition-colors"
        >
          + Buat PO Baru
        </button>
      </div>
      <div
        v-if="error"
        class="mb-4 flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
      >
        <span>{{ error }}</span>
        <button type="button" class="shrink-0 font-bold hover:underline" @click="loadData">
          Coba lagi
        </button>
      </div>
      <!-- Summary Indicators -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div v-for="s in summary" :key="s.label" :class="s.bg" class="px-4 py-3 border">
          <p class="text-[10px] font-bold uppercase tracking-widest" :class="s.textLabel">
            {{ s.label }}
          </p>
          <p class="text-2xl font-light mt-1" :class="s.textValue">{{ s.value }}</p>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div v-if="loading" class="px-6 py-12 text-center text-sm font-semibold text-gray-500">
      Memuat data pembelian dari database...
    </div>
    <div v-else class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr
            class="text-[10px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50/50"
          >
            <th class="px-4 py-3 whitespace-nowrap">ID Pembelian</th>
            <th class="px-4 py-3 whitespace-nowrap">Supplier</th>
            <th class="px-4 py-3 whitespace-nowrap">Barang</th>
            <th class="px-4 py-3 whitespace-nowrap">Tgl Pesan</th>
            <th class="px-4 py-3 whitespace-nowrap">Status Pembelian</th>
            <th class="px-4 py-3 whitespace-nowrap">Status PO</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <tr v-for="p in purchases" :key="p.id" class="hover:bg-gray-50/70 transition-colors">
            <td class="px-4 py-4 font-mono text-gray-400 text-[11px]">{{ p.id }}</td>
            <td class="px-4 py-4">
              <p class="font-semibold text-gray-800">{{ p.supplier }}</p>
              <p class="text-gray-400 text-[10px]">{{ p.supplierType }}</p>
            </td>
            <td class="px-4 py-4">
              <p class="font-semibold text-gray-700 leading-tight">{{ p.barang }}</p>
              <p class="text-gray-400 text-[10px] mt-0.5">{{ p.qty }}</p>
            </td>
            <td class="px-4 py-4 text-gray-500 whitespace-nowrap">{{ p.tanggal }}</td>
            <td class="px-4 py-4">
              <span
                :class="pembelianStatusClass(p.statusPembelian)"
                class="text-[10px] font-bold px-2 py-1 border uppercase tracking-wide"
              >
                {{ p.statusPembelian }}
              </span>
            </td>
            <td class="px-4 py-4">
              <span
                :class="poStatusClass(p.statusPO)"
                class="text-[10px] font-bold px-2 py-1 border uppercase tracking-wide"
              >
                {{ p.statusPO }}
              </span>
            </td>
            <td class="px-4 py-4 text-right">
              <button
                class="text-[11px] font-bold text-[#2F6B3F] border border-[#2F6B3F] px-3 py-1 hover:bg-[#2F6B3F] hover:text-white transition-colors"
              >
                Detail
              </button>
            </td>
          </tr>
          <tr v-if="purchases.length === 0">
            <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500">
              Belum ada data pembelian atau permohonan yang menunggu supplier.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="px-6 py-3 border-t border-gray-100 bg-gray-50/50">
      <button class="text-[11px] text-[#2F6B3F] font-semibold hover:underline">
        Lihat Semua Pembelian →
      </button>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { usePembelianStore } from '../../stores/pembelian.store'

const store = usePembelianStore()
const { items, summary: summaryData, loading, error } = storeToRefs(store)

const summary = computed(() => [
  {
    label: 'Supplier Belum Dipilih',
    value: summaryData.value?.supplier_belum_dipilih ?? 0,
    bg: 'bg-amber-50 border-amber-200',
    textLabel: 'text-amber-700',
    textValue: 'text-amber-800',
  },
  {
    label: 'PO Belum Dibuat',
    value: summaryData.value?.po_belum_dibuat ?? 0,
    bg: 'bg-orange-50 border-orange-200',
    textLabel: 'text-orange-700',
    textValue: 'text-orange-800',
  },
  {
    label: 'Pembelian Berjalan',
    value: summaryData.value?.pembelian_berjalan ?? 0,
    bg: 'bg-blue-50 border-blue-200',
    textLabel: 'text-blue-700',
    textValue: 'text-blue-800',
  },
  {
    label: 'Pembelian Selesai',
    value: summaryData.value?.pembelian_selesai ?? 0,
    bg: 'bg-green-50 border-green-200',
    textLabel: 'text-green-800',
    textValue: 'text-green-900',
  },
])

const purchases = computed(() => items.value)
const loadData = () => store.fetchAll()

onMounted(loadData)

const pembelianStatusClass = (s: string): string =>
  ({
    Berjalan: 'bg-blue-50 text-blue-800 border-blue-200',
    Selesai: 'bg-green-50 text-green-800 border-green-200',
    'Supplier Belum Dipilih': 'bg-amber-50 text-amber-800 border-amber-200',
    'Konfirmasi Ulang': 'bg-orange-50 text-orange-800 border-orange-200',
  })[s] || 'bg-gray-50 text-gray-600 border-gray-200'

const poStatusClass = (s: string): string =>
  ({
    'PO Diterbitkan': 'bg-blue-50 text-blue-700 border-blue-200',
    'PO Selesai': 'bg-green-50 text-green-700 border-green-200',
    'Belum Dibuat': 'bg-rose-50 text-rose-700 border-rose-200',
    'Draft PO': 'bg-yellow-50 text-yellow-700 border-yellow-200',
  })[s] || 'bg-gray-50 text-gray-600 border-gray-200'
</script>
