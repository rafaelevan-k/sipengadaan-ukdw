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
      <div v-for="(event, idx) in activities" :key="event.audit_id ?? idx" class="relative flex gap-4 pb-4">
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
import { computed, onMounted } from 'vue'
import { useAuditStore } from '@/stores/audit.store'

const auditStore = useAuditStore()

const activityColors = {
  permohonan: ['bg-slate-400', 'text-slate-600'],
  approval: ['bg-amber-500', 'text-amber-700'],
  pembelian: ['bg-[#2F6B3F]', 'text-[#2F6B3F]'],
  invoice: ['bg-purple-500', 'text-purple-700'],
  pembayaran: ['bg-blue-500', 'text-blue-700'],
  distribusi: ['bg-[#2F6B3F]', 'text-[#2F6B3F]'],
  kerusakan: ['bg-rose-500', 'text-rose-700'],
  verifikasi_kerusakan: ['bg-rose-500', 'text-rose-700'],
  supplier: ['bg-purple-500', 'text-purple-700'],
  anggaran: ['bg-emerald-500', 'text-emerald-700'],
}

const activities = computed(() =>
  auditStore.activities.map((event) => {
    const [dotColor, actorColor] =
      activityColors[event.module_code] ?? ['bg-gray-400', 'text-gray-600']

    return {
      ...event,
      dotColor,
      actorColor,
    }
  }),
)

onMounted(() => auditStore.fetchAll({ limit: 8 }))
</script>
