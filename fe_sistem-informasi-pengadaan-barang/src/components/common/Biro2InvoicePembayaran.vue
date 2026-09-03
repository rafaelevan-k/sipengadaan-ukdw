<template>
  <section class="mb-6 border border-gray-200 bg-white">
    <div class="border-b border-gray-100 px-6 py-4">
      <div class="mb-4 flex items-start justify-between">
        <div>
          <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            Invoice &amp; Pembayaran
          </h3>
          <p class="mt-0.5 text-xs text-gray-400">
            Kelola Pembayaran - Entitas: Invoice, Pembayaran ({{ periodLabel }})
          </p>
        </div>
        <button
          type="button"
          class="border border-[#2F6B3F] px-3 py-1.5 text-[11px] font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
          @click="openCreateInvoiceModal"
        >
          + Upload Invoice
        </button>
      </div>

      <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
        <div v-for="s in invoiceSummary" :key="s.label" class="border border-gray-100 bg-gray-50 px-4 py-3">
          <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">{{ s.label }}</p>
          <p :class="s.valueClass" class="mt-1 text-xl font-semibold tracking-tight">{{ s.value }}</p>
        </div>
      </div>

      <div
        v-if="error"
        class="mt-4 flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
      >
        <span>{{ error }}</span>
        <button type="button" class="shrink-0 font-bold hover:underline" @click="loadData">
          Coba lagi
        </button>
      </div>
    </div>

    <div v-if="loading" class="px-6 py-12 text-center text-sm font-semibold text-gray-500">
      Memuat data invoice dari database...
    </div>
    <div v-else-if="invoices.length === 0" class="px-6 py-12 text-center text-sm text-gray-500">
      Belum ada data invoice yang tersedia.
    </div>
    <div v-else class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="border-b border-gray-100 bg-gray-50/50 text-[10px] font-bold uppercase tracking-widest text-gray-400">
            <th class="whitespace-nowrap px-4 py-3">Nomor Invoice</th>
            <th class="whitespace-nowrap px-4 py-3">Supplier</th>
            <th class="whitespace-nowrap px-4 py-3">Total</th>
            <th class="whitespace-nowrap px-4 py-3">Tgl Invoice</th>
            <th class="whitespace-nowrap px-4 py-3">Jenis Pembayaran</th>
            <th class="whitespace-nowrap px-4 py-3">Status Pembayaran</th>
            <th class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <tr v-for="inv in invoices" :key="inv.invoice_id" class="transition-colors hover:bg-gray-50/70">
            <td class="whitespace-nowrap px-4 py-4 font-mono text-[11px] text-gray-500">{{ inv.id }}</td>
            <td class="px-4 py-4 font-semibold text-gray-800">{{ inv.supplier }}</td>
            <td class="whitespace-nowrap px-4 py-4 font-bold text-gray-900">{{ inv.total }}</td>
            <td class="whitespace-nowrap px-4 py-4 text-gray-500">{{ inv.tanggal }}</td>
            <td class="px-4 py-4">
              <span class="border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold uppercase text-blue-700">
                {{ inv.jenis }}
              </span>
            </td>
            <td class="px-4 py-4">
              <span
                :class="invStatusClass(inv.status)"
                class="border px-2 py-1 text-[10px] font-bold uppercase tracking-wide"
              >
                {{ inv.status }}
              </span>
            </td>
            <td class="px-4 py-4 text-right">
              <div class="flex justify-end gap-2">
                <button
                  type="button"
                  class="border border-[#2F6B3F] px-3 py-1 text-[11px] font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                  @click="openDetailModal(inv)"
                >
                  Detail
                </button>
                <button
                  type="button"
                  class="border border-blue-300 px-3 py-1 text-[11px] font-bold text-blue-600 transition-colors hover:bg-blue-50"
                  @click="openEditInvoiceModal(inv)"
                >
                  Edit
                </button>
                <button
                  type="button"
                  class="border border-rose-300 px-3 py-1 text-[11px] font-bold text-rose-600 transition-colors hover:bg-rose-50"
                  @click="openDeleteInvoice(inv)"
                >
                  Delete
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="border-t border-gray-100 bg-gray-50/50 px-6 py-3">
      <button type="button" class="text-[11px] font-semibold text-[#2F6B3F] hover:underline">
        Lihat Semua Invoice &rarr;
      </button>
    </div>
  </section>

  <!-- Invoice detail and payment actions -->
  <div v-if="showDetailModal && selectedInvoice" class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeDetailModal"></div>
    <div class="relative z-10 flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl">
      <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-6 py-4">
        <div>
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">Detail Invoice</h2>
          <p class="mt-1 font-mono text-xs text-gray-400">{{ selectedInvoice.invoice_nomor }}</p>
        </div>
        <button type="button" class="text-xl leading-none text-gray-400 hover:text-gray-600" @click="closeDetailModal">
          &times;
        </button>
      </div>

      <div class="flex-1 space-y-6 overflow-y-auto p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <p class="detail-label">Supplier</p>
            <p class="text-sm font-bold text-gray-800">{{ selectedInvoice.supplier }}</p>
          </div>
          <div>
            <p class="detail-label">Status Pembayaran</p>
            <span :class="invStatusClass(selectedInvoice.status)" class="border px-2 py-1 text-[10px] font-bold uppercase">
              {{ selectedInvoice.status }}
            </span>
          </div>
          <div>
            <p class="detail-label">Barang</p>
            <p class="text-sm font-bold text-gray-800">{{ selectedInvoice.barang }}</p>
            <p class="mt-0.5 text-xs text-gray-500">{{ selectedInvoice.qty }}</p>
          </div>
          <div>
            <p class="detail-label">Total Invoice</p>
            <p class="text-sm font-bold text-[#2F6B3F]">{{ selectedInvoice.total }}</p>
            <p class="mt-0.5 text-xs text-gray-500">Sisa: {{ selectedInvoice.remaining }}</p>
          </div>
          <div>
            <p class="detail-label">Tanggal Invoice</p>
            <p class="text-sm text-gray-700">{{ selectedInvoice.tanggal }}</p>
          </div>
          <div>
            <p class="detail-label">Pembelian</p>
            <p class="font-mono text-sm text-gray-700">{{ selectedInvoice.pembelian_code || '-' }}</p>
          </div>
          <div class="sm:col-span-2">
            <p class="detail-label">Lampiran Invoice</p>
            <div v-if="selectedInvoice.invoice_file" class="flex flex-wrap items-center gap-3">
              <p class="break-all text-sm text-gray-700">{{ invoiceFileName(selectedInvoice.invoice_file) }}</p>
              <a
                v-if="selectedInvoice.invoice_file_url"
                :href="selectedInvoice.invoice_file_url"
                target="_blank"
                rel="noopener noreferrer"
                class="border border-[#2F6B3F] px-2.5 py-1 text-[11px] font-bold text-[#2F6B3F] hover:bg-[#2F6B3F] hover:text-white"
              >
                Lihat PDF
              </a>
            </div>
            <p v-else class="text-sm text-gray-500">Belum ada lampiran PDF</p>
          </div>
        </div>

        <div class="border-t border-gray-100 pt-5">
          <div class="mb-3 flex items-center justify-between gap-3">
            <div>
              <h3 class="text-xs font-bold uppercase tracking-widest text-gray-700">Riwayat Pembayaran</h3>
              <p class="mt-1 text-xs text-gray-400">{{ selectedInvoice.payment_count }} transaksi tercatat</p>
            </div>
            <button
              type="button"
              class="border border-[#2F6B3F] px-3 py-1.5 text-[11px] font-bold text-[#2F6B3F] hover:bg-[#2F6B3F] hover:text-white"
              @click="openCreatePaymentModal(selectedInvoice)"
            >
              + Tambah Pembayaran
            </button>
          </div>

          <div v-if="selectedInvoice.pembayaran.length === 0" class="border border-dashed border-gray-200 px-4 py-6 text-center text-xs text-gray-500">
            Belum ada transaksi pembayaran untuk invoice ini.
          </div>
          <div v-else class="space-y-3">
            <div
              v-for="payment in selectedInvoice.pembayaran"
              :key="payment.pembayaran_id"
              class="flex flex-col gap-3 border border-gray-200 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <p class="font-mono text-xs font-bold text-gray-700">{{ payment.id_pembayaran }}</p>
                  <span :class="paymentStatusClass(payment.status)" class="border px-2 py-0.5 text-[10px] font-bold uppercase">
                    {{ payment.status }}
                  </span>
                </div>
                <p class="mt-1 text-xs text-gray-500">{{ payment.jenis_pembayaran }} - {{ payment.tanggal_pembayaran }}</p>
              </div>
              <div class="flex items-center justify-between gap-3 sm:justify-end">
                <p class="text-sm font-bold text-gray-900">{{ payment.jumlah_pembayaran }}</p>
                <button
                  type="button"
                  class="border border-blue-300 px-2.5 py-1 text-[11px] font-bold text-blue-600 hover:bg-blue-50"
                  @click="openEditPaymentModal(payment)"
                >
                  Edit
                </button>
                <button
                  type="button"
                  class="border border-rose-300 px-2.5 py-1 text-[11px] font-bold text-rose-600 hover:bg-rose-50"
                  @click="openDeletePayment(payment)"
                >
                  Delete
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4">
        <button type="button" class="border border-blue-300 px-3 py-2 text-xs font-bold text-blue-600 hover:bg-blue-50" @click="editFromDetail">
          Edit Invoice
        </button>
        <button type="button" class="border border-rose-300 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50" @click="openDeleteInvoice(selectedInvoice)">
          Delete Invoice
        </button>
        <button type="button" class="border border-gray-300 px-3 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100" @click="closeDetailModal">
          Tutup
        </button>
      </div>
    </div>
  </div>

  <!-- Invoice form -->
  <div v-if="showInvoiceModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeInvoiceModal"></div>
    <div class="relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl">
      <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-6 py-4">
        <div>
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            {{ editingInvoiceId ? 'Edit Invoice' : 'Upload Invoice' }}
          </h2>
          <p class="mt-1 text-xs text-gray-400">Isi data invoice sesuai pembelian yang dipilih.</p>
        </div>
        <button type="button" class="text-xl leading-none text-gray-400 hover:text-gray-600" @click="closeInvoiceModal">
          &times;
        </button>
      </div>

      <form class="overflow-y-auto" @submit.prevent="submitInvoice">
        <div class="space-y-4 p-6">
          <div v-if="error" class="border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ error }}</div>

          <div>
            <label class="form-label" for="invoice-pembelian">Pembelian</label>
            <select
              id="invoice-pembelian"
              v-model.number="invoiceForm.pembelian_id"
              required
              class="form-control"
              :class="{ 'border-rose-400': fieldError('pembelian_id') }"
            >
              <option :value="null">Pilih pembelian...</option>
              <option v-if="purchaseLoading" disabled :value="null">Memuat daftar pembelian...</option>
              <option v-for="purchase in purchaseOptions" :key="purchase.pembelian_id ?? purchase.id" :value="purchase.pembelian_id">
                {{ purchase.id }} - {{ purchase.barang }} - {{ purchase.supplier }}
              </option>
            </select>
            <p v-if="fieldError('pembelian_id')" class="field-error">{{ fieldError('pembelian_id') }}</p>
            <p v-else-if="purchaseOptions.length === 0 && !purchaseLoading" class="mt-1 text-xs text-amber-600">
              Belum ada pembelian aktif yang dapat dipilih.
            </p>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="form-label" for="invoice-number">Nomor Invoice</label>
              <input
                id="invoice-number"
                v-model.trim="invoiceForm.invoice_nomor"
                required
                maxlength="100"
                type="text"
                placeholder="Contoh: INV-2026-005"
                class="form-control"
                :class="{ 'border-rose-400': fieldError('invoice_nomor') }"
              />
              <p v-if="fieldError('invoice_nomor')" class="field-error">{{ fieldError('invoice_nomor') }}</p>
            </div>
            <div>
              <label class="form-label" for="invoice-date">Tanggal Invoice</label>
              <input
                id="invoice-date"
                v-model="invoiceForm.tgl"
                required
                type="date"
                class="form-control"
                :class="{ 'border-rose-400': fieldError('tgl') }"
              />
              <p v-if="fieldError('tgl')" class="field-error">{{ fieldError('tgl') }}</p>
            </div>
          </div>

          <div>
            <label class="form-label" for="invoice-total">Total Invoice</label>
            <input
              id="invoice-total"
              v-model.number="invoiceForm.total"
              required
              min="0.01"
              step="0.01"
              type="number"
              placeholder="Masukkan total invoice"
              class="form-control"
              :class="{ 'border-rose-400': fieldError('total') }"
            />
            <p v-if="fieldError('total')" class="field-error">{{ fieldError('total') }}</p>
          </div>

          <div>
            <label class="form-label" for="invoice-file">Lampiran Invoice PDF</label>
            <input
              id="invoice-file"
              accept=".pdf,application/pdf"
              type="file"
              :required="!editingInvoiceId"
              class="form-control"
              :class="{ 'border-rose-400': fieldError('invoice_file') }"
              @change="handleInvoiceFileChange"
            />
            <p v-if="invoiceForm.invoice_file" class="mt-1 text-xs text-gray-600">
              File dipilih: {{ invoiceForm.invoice_file.name }}
            </p>
            <p v-else-if="editingInvoiceId && editingInvoiceFileName" class="mt-1 text-xs text-gray-500">
              File saat ini: {{ editingInvoiceFileName }}. Kosongkan jika tidak ingin mengganti.
            </p>
            <p class="mt-1 text-[11px] text-gray-400">Hanya PDF dengan ukuran maksimal 3 MB.</p>
            <p v-if="fieldError('invoice_file')" class="field-error">{{ fieldError('invoice_file') }}</p>
          </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4">
          <button type="button" class="border border-gray-300 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100" @click="closeInvoiceModal">
            Batal
          </button>
          <button type="submit" class="bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-60" :disabled="saving">
            {{ saving ? 'Menyimpan...' : editingInvoiceId ? 'Simpan Perubahan' : 'Simpan Invoice' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Payment form -->
  <div v-if="showPaymentModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closePaymentModal"></div>
    <div class="relative z-10 flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl">
      <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-6 py-4">
        <div>
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            {{ editingPaymentId ? 'Edit Pembayaran' : 'Tambah Pembayaran' }}
          </h2>
          <p class="mt-1 text-xs text-gray-400">Catat transaksi pembayaran untuk invoice.</p>
        </div>
        <button type="button" class="text-xl leading-none text-gray-400 hover:text-gray-600" @click="closePaymentModal">
          &times;
        </button>
      </div>

      <form class="overflow-y-auto" @submit.prevent="submitPayment">
        <div class="space-y-4 p-6">
          <div v-if="error" class="border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ error }}</div>

          <div>
            <label class="form-label" for="payment-invoice">Invoice</label>
            <select
              id="payment-invoice"
              v-model.number="paymentForm.invoice_id"
              required
              class="form-control"
              :class="{ 'border-rose-400': fieldError('invoice_id') }"
            >
              <option :value="null">Pilih invoice...</option>
              <option v-for="invoice in invoices" :key="invoice.invoice_id" :value="invoice.invoice_id">
                {{ invoice.invoice_nomor }} - {{ invoice.supplier }} - {{ invoice.total }}
              </option>
            </select>
            <p v-if="fieldError('invoice_id')" class="field-error">{{ fieldError('invoice_id') }}</p>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="form-label" for="payment-type">Jenis Pembayaran</label>
              <select id="payment-type" v-model="paymentForm.pembayaran_jenis" required class="form-control" :class="{ 'border-rose-400': fieldError('pembayaran_jenis') }">
                <option value="dp">DP</option>
                <option value="termin">Termin</option>
                <option value="pelunasan">Pelunasan</option>
              </select>
              <p v-if="fieldError('pembayaran_jenis')" class="field-error">{{ fieldError('pembayaran_jenis') }}</p>
            </div>
            <div>
              <label class="form-label" for="payment-status">Status Pembayaran</label>
              <select id="payment-status" v-model="paymentForm.pembayaran_status" required class="form-control" :class="{ 'border-rose-400': fieldError('pembayaran_status') }">
                <option value="menunggu">Menunggu</option>
                <option value="diproses">Diproses</option>
                <option value="berhasil">Berhasil</option>
                <option value="gagal">Gagal</option>
              </select>
              <p v-if="fieldError('pembayaran_status')" class="field-error">{{ fieldError('pembayaran_status') }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="form-label" for="payment-amount">Jumlah Pembayaran</label>
              <input
                id="payment-amount"
                v-model.number="paymentForm.pembayaran_jumlah"
                required
                min="0.01"
                step="0.01"
                type="number"
                placeholder="Masukkan nominal"
                class="form-control"
                :class="{ 'border-rose-400': fieldError('pembayaran_jumlah') }"
              />
              <p v-if="fieldError('pembayaran_jumlah')" class="field-error">{{ fieldError('pembayaran_jumlah') }}</p>
            </div>
            <div>
              <label class="form-label" for="payment-date">Tanggal Pembayaran</label>
              <input
                id="payment-date"
                v-model="paymentForm.pembayaran_tgl"
                required
                type="date"
                class="form-control"
                :class="{ 'border-rose-400': fieldError('pembayaran_tgl') }"
              />
              <p v-if="fieldError('pembayaran_tgl')" class="field-error">{{ fieldError('pembayaran_tgl') }}</p>
            </div>
          </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4">
          <button type="button" class="border border-gray-300 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100" @click="closePaymentModal">
            Batal
          </button>
          <button type="submit" class="bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-60" :disabled="saving">
            {{ saving ? 'Menyimpan...' : editingPaymentId ? 'Simpan Perubahan' : 'Simpan Pembayaran' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <AppAlertModal
    :show="showDeleteConfirm"
    type="warning"
    title="Konfirmasi Penghapusan"
    :message="deleteConfirmationMessage"
    :persistent="deleting"
    :confirm-text="deleting ? 'Menghapus...' : 'Ya, Delete'"
    cancel-text="Batal"
    confirm-button-class="bg-rose-600 hover:bg-rose-700 focus:ring-rose-600"
    @confirm="executeDelete"
    @cancel="closeDeleteConfirmation"
    @close="closeDeleteConfirmation"
  />

  <AppAlertModal
    :show="feedback.show"
    :type="feedback.type"
    :title="feedback.title"
    :message="feedback.message"
    confirm-text="Tutup"
    @confirm="closeFeedback"
    @close="closeFeedback"
  />
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { storeToRefs } from 'pinia'
import AppAlertModal from '../AppAlertModal.vue'
import {
  useInvoiceStore,
  type InvoiceMonitoringItem,
  type InvoicePayload,
  type PaymentMonitoringItem,
  type PaymentPayload,
} from '../../stores/invoice.store'
import { usePembelianStore } from '../../stores/pembelian.store'

type FeedbackType = 'success' | 'info' | 'deleted' | 'error'
type DeleteTarget =
  | { type: 'invoice'; invoice: InvoiceMonitoringItem }
  | { type: 'payment'; payment: PaymentMonitoringItem }

interface InvoiceFormState {
  pembelian_id: number | null
  invoice_nomor: string
  tgl: string
  total: number | null
  invoice_file: File | null
}

interface PaymentFormState {
  invoice_id: number | null
  pembayaran_jenis: PaymentPayload['pembayaran_jenis']
  pembayaran_jumlah: number | null
  pembayaran_tgl: string
  pembayaran_status: PaymentPayload['pembayaran_status']
}

const store = useInvoiceStore()
const purchaseStore = usePembelianStore()
const { items, summary: summaryData, period, loading, saving, deleting, error, validationErrors } = storeToRefs(store)
const { items: purchaseItems, loading: purchaseLoading } = storeToRefs(purchaseStore)

const periodLabel = computed(() => period.value?.label ?? 'Periode berjalan')
const invoices = computed(() => items.value)
const purchaseOptions = computed(() => purchaseItems.value.filter((item) => item.pembelian_id !== null))
const selectedInvoiceId = ref<number | null>(null)
const selectedInvoice = computed(
  () => items.value.find((item) => item.invoice_id === selectedInvoiceId.value) ?? null,
)

const showDetailModal = ref(false)
const showInvoiceModal = ref(false)
const showPaymentModal = ref(false)
const showDeleteConfirm = ref(false)
const editingInvoiceId = ref<number | null>(null)
const editingInvoiceFileName = ref<string | null>(null)
const editingPaymentId = ref<number | null>(null)
const deleteTarget = ref<DeleteTarget | null>(null)

const emptyInvoiceForm = (): InvoiceFormState => ({
  pembelian_id: null,
  invoice_nomor: '',
  tgl: todayValue(),
  total: null,
  invoice_file: null,
})

const emptyPaymentForm = (): PaymentFormState => ({
  invoice_id: null,
  pembayaran_jenis: 'dp',
  pembayaran_jumlah: null,
  pembayaran_tgl: todayValue(),
  pembayaran_status: 'menunggu',
})

const invoiceForm = reactive<InvoiceFormState>(emptyInvoiceForm())
const paymentForm = reactive<PaymentFormState>(emptyPaymentForm())
const feedback = reactive<{
  show: boolean
  type: FeedbackType
  title: string
  message: string
}>({
  show: false,
  type: 'success',
  title: '',
  message: '',
})

const invoiceSummary = computed(() => [
  {
    label: 'Total Invoice Bulan Ini',
    value: summaryData.value?.total_invoice_bulan_ini ?? 0,
    valueClass: 'text-gray-800',
  },
  {
    label: 'Belum Dibayar',
    value: summaryData.value?.belum_dibayar ?? 0,
    valueClass: 'text-rose-600',
  },
  {
    label: 'Pembayaran DP',
    value: summaryData.value?.pembayaran_dp ?? 0,
    valueClass: 'text-amber-600',
  },
  {
    label: 'Pembayaran Lunas',
    value: summaryData.value?.pembayaran_lunas ?? 0,
    valueClass: 'text-green-700',
  },
  {
    label: 'Total Nominal',
    value: summaryData.value?.total_nominal ?? 'Rp 0',
    valueClass: 'text-[#2F6B3F]',
  },
])

const deleteConfirmationMessage = computed(() => {
  if (!deleteTarget.value) return ''

  if (deleteTarget.value.type === 'invoice') {
    return `Invoice ${deleteTarget.value.invoice.invoice_nomor} akan dihapus permanen. Invoice yang sudah memiliki pembayaran tidak dapat dihapus.`
  }

  return `Pembayaran ${deleteTarget.value.payment.id_pembayaran} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`
})

function invoiceFileName(path: string): string {
  return path.split(/[\\/]/).pop() ?? path
}

function todayValue(): string {
  const today = new Date()
  const year = today.getFullYear()
  const month = String(today.getMonth() + 1).padStart(2, '0')
  const day = String(today.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

const fieldError = (field: string): string | null => validationErrors.value[field]?.[0] ?? null

const resetMessages = (): void => {
  error.value = null
  validationErrors.value = {}
}

const loadData = async (): Promise<void> => {
  await Promise.all([store.fetchAll(), purchaseStore.fetchAll()])
}

const openCreateInvoiceModal = (): void => {
  resetMessages()
  editingInvoiceId.value = null
  editingInvoiceFileName.value = null
  Object.assign(invoiceForm, emptyInvoiceForm())
  showInvoiceModal.value = true
}

const openEditInvoiceModal = (invoice: InvoiceMonitoringItem): void => {
  resetMessages()
  editingInvoiceId.value = invoice.invoice_id
  editingInvoiceFileName.value = invoice.invoice_file ? invoiceFileName(invoice.invoice_file) : null
  Object.assign(invoiceForm, {
    pembelian_id: invoice.pembelian_id,
    invoice_nomor: invoice.invoice_nomor,
    tgl: invoice.tanggal_iso ?? todayValue(),
    total: invoice.total_value,
    invoice_file: null,
  })
  showInvoiceModal.value = true
}

const closeInvoiceModal = (): void => {
  showInvoiceModal.value = false
  editingInvoiceId.value = null
  editingInvoiceFileName.value = null
  resetMessages()
}

const handleInvoiceFileChange = (event: Event): void => {
  const input = event.target as HTMLInputElement
  invoiceForm.invoice_file = input.files?.[0] ?? null
}

const openDetailModal = (invoice: InvoiceMonitoringItem): void => {
  selectedInvoiceId.value = invoice.invoice_id
  showDetailModal.value = true
}

const closeDetailModal = (): void => {
  showDetailModal.value = false
  selectedInvoiceId.value = null
}

const editFromDetail = (): void => {
  if (!selectedInvoice.value) return
  const invoice = selectedInvoice.value
  closeDetailModal()
  openEditInvoiceModal(invoice)
}

const submitInvoice = async (): Promise<void> => {
  resetMessages()
  const action = editingInvoiceId.value ? 'update' : 'create'
  const payload: InvoicePayload = {
    pembelian_id: Number(invoiceForm.pembelian_id),
    invoice_nomor: invoiceForm.invoice_nomor.trim(),
    tgl: invoiceForm.tgl,
    total: Number(invoiceForm.total),
    invoice_file: invoiceForm.invoice_file,
  }
  const saved = await store.saveInvoice(payload, editingInvoiceId.value ?? undefined)

  if (!saved) return

  closeInvoiceModal()
  showFeedback(
    action === 'create' ? 'success' : 'info',
    action === 'create' ? 'Invoice Berhasil Dibuat' : 'Invoice Berhasil Diubah',
    `${saved.invoice_nomor} berhasil ${action === 'create' ? 'ditambahkan' : 'diperbarui'}.`,
  )
}

const openCreatePaymentModal = (invoice: InvoiceMonitoringItem): void => {
  resetMessages()
  editingPaymentId.value = null
  Object.assign(paymentForm, emptyPaymentForm(), { invoice_id: invoice.invoice_id })
  showPaymentModal.value = true
}

const openEditPaymentModal = (payment: PaymentMonitoringItem): void => {
  resetMessages()
  editingPaymentId.value = payment.pembayaran_id
  Object.assign(paymentForm, {
    invoice_id: payment.invoice_id,
    pembayaran_jenis: payment.jenisCode,
    pembayaran_jumlah: payment.jumlah_value,
    pembayaran_tgl: payment.tanggal_iso ?? todayValue(),
    pembayaran_status: payment.statusCode,
  })
  showPaymentModal.value = true
}

const closePaymentModal = (): void => {
  showPaymentModal.value = false
  editingPaymentId.value = null
  resetMessages()
}

const submitPayment = async (): Promise<void> => {
  resetMessages()
  const action = editingPaymentId.value ? 'update' : 'create'
  const payload: PaymentPayload = {
    invoice_id: Number(paymentForm.invoice_id),
    pembayaran_jenis: paymentForm.pembayaran_jenis,
    pembayaran_jumlah: Number(paymentForm.pembayaran_jumlah),
    pembayaran_tgl: paymentForm.pembayaran_tgl,
    pembayaran_status: paymentForm.pembayaran_status,
  }
  const saved = await store.savePayment(payload, editingPaymentId.value ?? undefined)

  if (!saved) return

  closePaymentModal()
  showFeedback(
    action === 'create' ? 'success' : 'info',
    action === 'create' ? 'Pembayaran Berhasil Dibuat' : 'Pembayaran Berhasil Diubah',
    `${saved.id_pembayaran} berhasil ${action === 'create' ? 'ditambahkan' : 'diperbarui'}.`,
  )
}

const openDeleteInvoice = (invoice: InvoiceMonitoringItem): void => {
  resetMessages()
  deleteTarget.value = { type: 'invoice', invoice }
  showDeleteConfirm.value = true
}

const openDeletePayment = (payment: PaymentMonitoringItem): void => {
  resetMessages()
  deleteTarget.value = { type: 'payment', payment }
  showDeleteConfirm.value = true
}

const closeDeleteConfirmation = (): void => {
  if (deleting.value) return
  showDeleteConfirm.value = false
  deleteTarget.value = null
}

const executeDelete = async (): Promise<void> => {
  const target = deleteTarget.value
  if (!target || deleting.value) return

  const success = target.type === 'invoice'
    ? await store.removeInvoice(target.invoice.invoice_id)
    : await store.removePayment(target.payment.pembayaran_id)

  if (!success) {
    const message = error.value ?? 'Data gagal dihapus.'
    showDeleteConfirm.value = false
    deleteTarget.value = null
    resetMessages()
    showFeedback('error', 'Penghapusan Gagal', message)
    return
  }

  showDeleteConfirm.value = false
  deleteTarget.value = null

  if (target.type === 'invoice') {
    closeDetailModal()
    showFeedback('deleted', 'Invoice Berhasil Dihapus', `${target.invoice.invoice_nomor} berhasil dihapus.`)
  } else {
    showFeedback('deleted', 'Pembayaran Berhasil Dihapus', `${target.payment.id_pembayaran} berhasil dihapus.`)
  }
}

const showFeedback = (type: FeedbackType, title: string, message: string): void => {
  Object.assign(feedback, { show: true, type, title, message })
}

const closeFeedback = (): void => {
  feedback.show = false
}

const invStatusClass = (status: string): string => ({
  'Belum Dibayar': 'border-rose-200 bg-rose-50 text-rose-800',
  'Dibayar Sebagian': 'border-amber-200 bg-amber-50 text-amber-800',
  Lunas: 'border-green-200 bg-green-50 text-green-800',
}[status] || 'border-gray-200 bg-gray-50 text-gray-600')

const paymentStatusClass = (status: string): string => ({
  Menunggu: 'border-gray-200 bg-gray-50 text-gray-600',
  Diproses: 'border-amber-200 bg-amber-50 text-amber-700',
  Berhasil: 'border-green-200 bg-green-50 text-green-700',
  Gagal: 'border-rose-200 bg-rose-50 text-rose-700',
}[status] || 'border-gray-200 bg-gray-50 text-gray-600')

onMounted(loadData)
</script>

<style scoped>
.detail-label,
.form-label {
  display: block;
  margin-bottom: 0.375rem;
  color: rgb(107 114 128);
  font-size: 0.625rem;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.form-control {
  width: 100%;
  border: 1px solid rgb(209 213 219);
  background: rgb(249 250 251);
  padding: 0.625rem 0.75rem;
  color: rgb(55 65 81);
  font-size: 0.875rem;
  outline: none;
}

.form-control:focus {
  border-color: rgb(47 107 63);
  box-shadow: 0 0 0 1px rgb(47 107 63);
}

.field-error {
  margin-top: 0.25rem;
  color: rgb(190 24 93);
  font-size: 0.75rem;
}
</style>
