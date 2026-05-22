<template>
  <span :class="computedClass">
    {{ status }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    required: true
  }
})

const computedClass = computed(() => {
  const baseClass = 'px-2 py-1 text-[10px] font-bold uppercase tracking-widest border inline-block'
  
  switch (props.status) {
    case 'Menunggu Verifikasi':
      return `${baseClass} bg-amber-50 text-amber-800 border-amber-200`
    case 'Pending Kepala Biro':
    case 'Perlu Pengecekan Ulang':
      return `${baseClass} bg-orange-50 text-orange-800 border-orange-200`
    case 'Pending WR2':
      return `${baseClass} bg-purple-50 text-purple-800 border-purple-200`
    case 'Revisi':
    case 'Revisi Unit Pemohon':
      return `${baseClass} bg-yellow-50 text-yellow-800 border-yellow-200`
    case 'Disetujui':
    case 'Selesai':
    case 'Terverifikasi Rusak':
      return `${baseClass} bg-emerald-50 text-emerald-800 border-emerald-200`
    case 'Ditolak':
      return `${baseClass} bg-rose-50 text-rose-800 border-rose-200`
    case 'Arsip':
      return `${baseClass} bg-slate-50 text-slate-600 border-slate-200`
    case 'Ditutup':
      return `${baseClass} bg-gray-100 text-gray-700 border-gray-300`
    case 'Tidak Rusak':
      return `${baseClass} bg-slate-50 text-slate-700 border-slate-200`
    case 'Dalam Proses':
      return `${baseClass} bg-blue-50 text-blue-700 border-blue-200`
    case 'Pending':
      return `${baseClass} bg-amber-50 text-amber-700 border-amber-200`
    default:
      return `${baseClass} bg-gray-50 text-gray-600 border-gray-200`
  }
})
</script>
