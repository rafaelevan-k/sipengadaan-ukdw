<template>
  <section class="bg-white border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-5">
      <div>
        <h3 class="app-card-title">Log Aktivitas Terkini</h3>
        <p class="text-xs text-gray-400 mt-0.5">Log sistem — seluruh aktor pengadaan</p>
      </div>
      <button
        v-if="canLoadMore"
        type="button"
        :disabled="auditStore.loading"
        class="text-[11px] text-[#2F6B3F] font-semibold hover:underline disabled:cursor-wait disabled:opacity-60 disabled:no-underline"
        @click="loadMore"
      >
        {{ auditStore.loading ? 'Memuat log...' : 'Lihat Log Lengkap →' }}
      </button>
    </div>
    <div class="app-stagger-rows space-y-0 relative">
      <!-- Vertical line -->
      <div class="absolute left-4 top-3 bottom-3 w-px bg-gray-100"></div>
      <div
        v-for="(event, idx) in activities"
        :key="event.audit_id ?? idx"
        :style="{ '--stagger-i': Math.max(idx - batchStart, 0) }"
        class="relative flex gap-4 pb-4"
      >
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
import { computed, onMounted, ref } from 'vue'
import { useAuditStore } from '@/stores/audit.store'

// "Lihat Log Lengkap" adds LOGS_PER_LOAD rows per click, up to MAX_LOGS in total.
const LOGS_PER_LOAD = 10
const MAX_LOGS = 30

const auditStore = useAuditStore()
const limit = ref(LOGS_PER_LOAD)
// Index of the first row of the latest batch, so only that batch staggers from 0ms.
const batchStart = ref(0)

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

const totalLogs = computed(() => auditStore.meta?.total ?? 0)
const canLoadMore = computed(
  () => limit.value < MAX_LOGS && activities.value.length < totalLogs.value,
)

const loadMore = async () => {
  if (!canLoadMore.value || auditStore.loading) return

  const shown = activities.value.length
  const nextLimit = Math.min(limit.value + LOGS_PER_LOAD, MAX_LOGS)
  if (await auditStore.fetchAll({ limit: nextLimit })) {
    batchStart.value = shown
    limit.value = nextLimit
  }
}

onMounted(() => auditStore.fetchAll({ limit: limit.value }))
</script>
