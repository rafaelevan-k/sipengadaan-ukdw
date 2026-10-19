<template>
  <Teleport to="body">
    <div
      class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm"
      @click.self="emit('close')"
      @keydown.esc.stop.prevent="emit('close')"
    >
      <section
        ref="panel"
        role="dialog"
        aria-modal="true"
        :aria-labelledby="titleId"
        class="flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-sm border border-gray-200 bg-white shadow-xl"
        @keydown.tab="trapFocus"
      >
        <header class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-200 bg-gray-50 px-5 py-4 sm:px-6">
          <div>
            <h2 :id="titleId" class="text-sm font-bold uppercase tracking-widest text-gray-800">
              Detail Riwayat Pengajuan
            </h2>
            <div class="mt-2 flex flex-wrap items-center gap-2">
              <span class="font-mono text-xs font-semibold text-gray-500">{{ request.id }}</span>
              <span :class="statusBadgeClass(request.status)">{{ request.status }}</span>
            </div>
          </div>
          <button
            ref="closeButton"
            type="button"
            class="app-icon-button"
            aria-label="Tutup detail riwayat pengajuan"
            @click="emit('close')"
          >
            &times;
          </button>
        </header>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5 sm:p-6">
          <article v-for="(item, index) in detailItems" :key="item.detail_id" class="space-y-3">
            <h3 v-if="detailItems.length > 1" class="text-xs font-bold uppercase tracking-widest text-gray-500">
              Barang {{ index + 1 }}
            </h3>
            <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
              <div class="history-detail-section">
                <dt>Nama Barang</dt>
                <dd>{{ item.nama_barang || 'Belum tercatat' }}</dd>
              </div>
              <div class="history-detail-section">
                <dt>Kategori Barang</dt>
                <dd>{{ categoryLabel(item.kategori_barang) }}</dd>
              </div>
              <div class="history-detail-section">
                <dt>Supplier</dt>
                <dd>{{ supplierNames || 'Belum ada supplier' }}</dd>
              </div>
              <div class="history-detail-section">
                <dt>Harga Satuan</dt>
                <dd>{{ formatCurrency(item.harga_satuan) }}</dd>
              </div>
              <div class="history-detail-section">
                <dt>Qty</dt>
                <dd>{{ item.jumlah == null ? request.qty : `${item.jumlah} ${item.satuan || 'Unit'}` }}</dd>
              </div>
              <div class="history-detail-section">
                <dt>Total Harga</dt>
                <dd class="text-[#2F6B3F]">{{ formatCurrency(item.subtotal) }}</dd>
              </div>
              <div class="history-detail-section sm:col-span-2">
                <dt>Spesifikasi Barang</dt>
                <dd class="whitespace-pre-wrap">{{ item.spesifikasi || 'Belum tercatat' }}</dd>
              </div>
              <div class="history-detail-section">
                <dt>Tanggal Diajukan</dt>
                <dd>{{ formatDate(request.tanggal_iso) }}</dd>
              </div>
              <div class="history-detail-section">
                <dt>{{ finalDateLabel }}</dt>
                <dd>{{ finalDate }}</dd>
              </div>
            </dl>
          </article>

          <section
            v-if="request.approval_note || request.status_code === 'ditolak'"
            class="rounded-sm border p-4 text-sm"
            :class="request.status_code === 'ditolak' ? 'border-rose-200 bg-rose-50 text-rose-900' : 'border-gray-200 bg-gray-50 text-gray-700'"
          >
            <h3 class="text-[10px] font-bold uppercase tracking-widest">
              {{ request.status_code === 'ditolak' ? 'Alasan Penolakan' : 'Catatan Biro 2' }}
            </h3>
            <p class="mt-2 whitespace-pre-wrap break-words leading-6">
              {{ request.approval_note || 'Belum ada alasan yang tercatat.' }}
            </p>
          </section>
        </div>

        <footer class="flex shrink-0 justify-end border-t border-gray-200 bg-gray-50 px-5 py-4 sm:px-6">
          <button type="button" class="app-button app-button--secondary" @click="emit('close')">
            Tutup
          </button>
        </footer>
      </section>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId } from 'vue'
import type { UnitPemohonStatusItem } from '@/stores/unitPemohon.store'
import { statusBadgeClass } from '@/utils/statusStyle'

const props = defineProps<{ request: UnitPemohonStatusItem }>()
const emit = defineEmits<{ close: [] }>()
const titleId = `history-detail-${useId()}`
const panel = ref<HTMLElement | null>(null)
const closeButton = ref<HTMLButtonElement | null>(null)
let previousFocus: HTMLElement | null = null
let previousOverflow = ''

const detailItems = computed(() => props.request.detailBarang.length ? props.request.detailBarang : [{
  detail_id: 0,
  nama_barang: props.request.barang,
  kategori_barang: null,
  harga_satuan: null,
  jumlah: null,
  satuan: null,
  subtotal: props.request.estimasi,
  spesifikasi: null,
}])

const supplierNames = computed(() => [...new Set(props.request.pembelian
  .map((purchase) => purchase.supplier?.nama)
  .filter(Boolean))].join(', '))

const categoryLabel = (category: string | null): string => {
  const labels: Record<string, string> = {
    peralatan: 'Peralatan',
    perabotan: 'Perabotan',
    alat_tulis_kantor: 'Alat Tulis Kantor',
  }
  return category ? (labels[category] ?? category) : 'Belum tercatat'
}

const formatCurrency = (amount: number | null): string => amount == null
  ? 'Belum tercatat'
  : new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(amount)

const finalDateLabel = computed(() => props.request.status_code === 'ditolak'
  ? 'Tanggal Ditolak'
  : ['selesai', 'arsip'].includes(props.request.status_code) ? 'Tanggal Selesai' : 'Tanggal Selesai/Ditolak')

const formatDate = (value: string | null): string => {
  if (!value) return 'Belum tercatat'
  const [year, month, day] = value.split('-').map(Number)
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    .format(new Date(year!, month! - 1, day!))
}

const finalDate = computed(() => formatDate(props.request.status_code === 'ditolak'
  ? props.request.tanggal_ditolak
  : props.request.tanggal_selesai))

const trapFocus = (event: KeyboardEvent) => {
  const buttons = panel.value?.querySelectorAll<HTMLButtonElement>('button:not(:disabled)')
  if (!buttons?.length) return
  const first = buttons[0]
  const last = buttons[buttons.length - 1]
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault()
    last?.focus()
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault()
    first?.focus()
  }
}

onMounted(async () => {
  previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null
  previousOverflow = document.body.style.overflow
  document.body.style.overflow = 'hidden'
  await nextTick()
  closeButton.value?.focus()
})

onBeforeUnmount(() => {
  document.body.style.overflow = previousOverflow
  previousFocus?.focus({ preventScroll: true })
})
</script>

<style scoped>
.history-detail-section {
  min-width: 0;
  border: 1px solid #e5e7eb;
  border-radius: 3px;
  background: #f9fafb;
  padding: 16px;
}

.history-detail-section dt {
  color: #6b7280;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.history-detail-section dd {
  margin-top: 8px;
  overflow-wrap: anywhere;
  font-weight: 600;
  line-height: 1.6;
}
</style>
