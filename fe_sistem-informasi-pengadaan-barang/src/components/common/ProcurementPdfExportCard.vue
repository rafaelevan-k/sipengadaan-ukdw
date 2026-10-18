<template>
  <section
    aria-labelledby="procurement-pdf-title"
    class="overflow-hidden border border-gray-200 bg-white shadow-sm"
  >
    <div
      class="flex flex-col gap-4 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
    >
      <h2
        id="procurement-pdf-title"
        class="text-xs font-bold uppercase tracking-widest text-gray-800"
      >
        Export Ringkasan Anggaran PDF
      </h2>
      <p class="text-[10px] text-gray-400">Format file: PDF</p>
    </div>
    <div class="p-5">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="w-full sm:w-52">
          <label
            for="procurement-pdf-year"
            class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
          >
            Periode tahun <span class="text-[#2F6B3F]">(wajib)</span>
          </label>
          <AppFilterSelect
            id="procurement-pdf-year"
            :model-value="year"
            :options="years.map((value) => ({ value, label: `Tahun ${value}` }))"
            label="Tahun laporan PDF"
            class="w-full"
            @update:model-value="$emit('update:year', Number($event))"
          />
        </div>
        <button
          type="button"
          :disabled="exporting || !year"
          :aria-busy="exporting"
          class="inline-flex items-center justify-center gap-2 bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#245332] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-300"
          @click="exportPdf"
        >
          <svg
            class="h-4 w-4"
            :class="{ 'animate-pulse': exporting }"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
            />
          </svg>
          {{ exporting ? 'Menyiapkan PDF...' : 'Export PDF' }}
        </button>
      </div>
      <div class="mt-4 space-y-1 border-t border-gray-100 pt-3 text-xs">
        <p class="text-gray-500">
          <span class="font-bold text-gray-700">Cakupan ekspor:</span> Tahun {{ year }} · Seluruh
          Unit
        </p>
        <p v-if="error" role="alert" class="font-medium text-rose-600">{{ error }}</p>
        <p v-else role="status" aria-live="polite" class="font-medium text-emerald-700">
          {{ feedback }}
        </p>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import AppFilterSelect from './AppFilterSelect.vue'
import { getJson } from '@/services/api'
import type { ProcurementReportMeta } from '@/stores/laporanPengadaan.store'

const props = defineProps<{ year: number; years: number[] }>()
defineEmits<{ 'update:year': [value: number] }>()
const exporting = ref(false)
const error = ref('')
const feedback = ref('')

watch(
  () => props.year,
  () => {
    error.value = ''
    feedback.value = ''
  },
)

async function exportPdf() {
  if (exporting.value || !props.year) return
  const year = props.year
  exporting.value = true
  error.value = ''
  feedback.value = ''
  try {
    // A fresh, independent snapshot prevents table filters, pagination and shared-store
    // requests from changing the report while its PDF is being generated.
    const [{ meta }, { createProcurementReportPdf }, { default: ukdwPdfLogo }] = await Promise.all([
      getJson<{ meta: ProcurementReportMeta }>(
        `/api/v1/laporan/pengadaan?tahun=${year}&per_page=1`,
      ),
      import('@/utils/procurementReportPdf'),
      import('@/assets/logo-ukdw-pdf.png?inline'),
    ])
    if (meta.analytics.period !== year)
      throw new Error('Periode data laporan tidak sesuai. Silakan coba lagi.')
    const pdf = createProcurementReportPdf(meta, ukdwPdfLogo)
    await pdf.save(`laporan-anggaran-pengadaan-${year}.pdf`, { returnPromise: true })
    feedback.value = `PDF laporan tahun ${year} berhasil dibuat.`
  } catch (cause) {
    error.value =
      cause instanceof Error ? cause.message : 'Laporan PDF gagal dibuat. Silakan coba lagi.'
  } finally {
    exporting.value = false
  }
}
</script>
