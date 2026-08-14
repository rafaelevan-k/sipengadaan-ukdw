<template>
  <section class="bg-white border border-gray-200 mb-6">
    <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
      <div>
        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Monitoring Anggaran per Unit</h3>
        <p class="text-xs text-gray-400 mt-0.5">Realisasi pengadaan — Tahun Anggaran 2026</p>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="text-[10px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50/50">
            <th class="px-4 py-3">Unit</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Total Dana Anggaran</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Total Permohonan</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Total Disetujui</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Realisasi Pembelian</th>
            <th class="px-4 py-3 text-right whitespace-nowrap">Sisa Anggaran</th>
            <th class="px-4 py-3 whitespace-nowrap">% Penggunaan</th>
            <th class="px-4 py-3 text-center whitespace-nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <tr v-for="(b, index) in budgets" :key="index" class="hover:bg-gray-50/70 transition-colors">
            <td class="px-4 py-4 font-semibold text-gray-800">{{ b.unit }}</td>
            <td class="px-4 py-4 text-right font-semibold text-gray-800">{{ b.anggaran }}</td>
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
            <td class="px-4 py-4 text-center">
              <button @click="openEditModal(index)" class="text-[10px] font-bold text-gray-600 border border-gray-300 px-3 py-1 hover:bg-gray-100 transition-colors">Edit</button>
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

    <!-- Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeModal"></div>
      <div class="bg-white border border-gray-200 shadow-xl w-full max-w-md z-10 flex flex-col">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
          <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Edit Anggaran</h3>
          <button @click="closeModal" class="text-gray-400 hover:text-gray-600 transition-colors focus:outline-none">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        </div>
        <div class="p-6">
          <form @submit.prevent="saveEdit" class="space-y-4">
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5">Unit</label>
              <input type="text" v-model="formData.unit" required class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5">Total Dana Anggaran</label>
              <input type="text" v-model="formData.anggaran" required class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5">Total Permohonan</label>
              <input type="text" v-model="formData.permohonan" required class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5">Total Disetujui</label>
              <input type="text" v-model="formData.disetujui" required class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5">Realisasi Pembelian</label>
              <input type="text" v-model="formData.realisasi" required class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-widest mb-1.5">Sisa Anggaran</label>
              <input type="text" v-model="formData.sisa" required class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700">
            </div>
          </form>
        </div>
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-3">
          <button type="button" @click="closeModal" class="text-xs font-bold text-gray-600 border border-gray-300 px-4 py-2 hover:bg-gray-100 transition-colors">
            Batal
          </button>
          <button type="button" @click="saveEdit" class="text-xs font-bold text-white bg-[#2F6B3F] border border-[#2F6B3F] px-4 py-2 hover:bg-[#245230] transition-colors">
            Simpan
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue'

const budgets = ref([
  { unit: 'Fakultas Teknologi Informasi', anggaran: 'Rp 1.000M', permohonan: 'Rp 890M', disetujui: 'Rp 720M', realisasi: 'Rp 648M', sisa: 'Rp 72M', pct: 90 },
  { unit: 'Fakultas Bisnis', anggaran: 'Rp 500M', permohonan: 'Rp 450M', disetujui: 'Rp 380M', realisasi: 'Rp 285M', sisa: 'Rp 95M', pct: 75 },
  { unit: 'Biro Administrasi Akademik', anggaran: 'Rp 350M', permohonan: 'Rp 320M', disetujui: 'Rp 260M', realisasi: 'Rp 182M', sisa: 'Rp 78M', pct: 70 },
  { unit: 'Perpustakaan', anggaran: 'Rp 215M', permohonan: 'Rp 215M', disetujui: 'Rp 215M', realisasi: 'Rp 215M', sisa: 'Rp 0', pct: 100 },
  { unit: 'Kerumahtanggaan', anggaran: 'Rp 200M', permohonan: 'Rp 180M', disetujui: 'Rp 150M', realisasi: 'Rp 68M', sisa: 'Rp 82M', pct: 45 },
  { unit: 'Bagian Kemahasiswaan', anggaran: 'Rp 150M', permohonan: 'Rp 120M', disetujui: 'Rp 95M', realisasi: 'Rp 40M', sisa: 'Rp 55M', pct: 42 },
])

const showModal = ref(false)
const selectedIndex = ref(-1)
const formData = ref({})

const openEditModal = (index) => {
  selectedIndex.value = index
  formData.value = { ...budgets.value[index] }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  selectedIndex.value = -1
}

const saveEdit = () => {
  if (selectedIndex.value > -1) {
    budgets.value[selectedIndex.value] = {
      ...formData.value,
      pct: budgets.value[selectedIndex.value].pct
    }
    closeModal()
  }
}
</script>
