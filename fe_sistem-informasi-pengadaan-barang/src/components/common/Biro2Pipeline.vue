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
        >{{ pipelineLoading ? 'Memuat...' : 'Real-time' }}</span
      >
    </div>
    <div
      v-if="pipelineError"
      class="mb-4 flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
    >
      <span>{{ pipelineError }}</span>
      <button type="button" class="shrink-0 font-bold hover:underline" @click="loadPipeline">
        Coba lagi
      </button>
    </div>
    <div
      v-if="pipelineLoading && stages.length === 0"
      class="border border-gray-100 px-4 py-8 text-center text-xs text-gray-500"
    >
      Memuat data pipeline dari database...
    </div>
    <div
      v-else-if="stages.length === 0"
      class="border border-gray-100 px-4 py-8 text-center text-xs text-gray-500"
    >
      Belum ada data pipeline pengadaan.
    </div>
    <div v-else class="flex items-stretch gap-0 overflow-x-auto pb-2">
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
import { computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useBiro2Store } from '../../stores/biro2.store'

const store = useBiro2Store()
const { procurementPipeline, pipelineLoading, pipelineError } = storeToRefs(store)
const { fetchProcurementPipeline } = store

const stages = computed(() => procurementPipeline.value?.stages ?? [])
const loadPipeline = () => fetchProcurementPipeline()

onMounted(loadPipeline)
</script>
