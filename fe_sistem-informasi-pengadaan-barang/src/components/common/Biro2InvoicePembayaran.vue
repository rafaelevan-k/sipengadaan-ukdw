<template>
  <section class="mb-6 border border-gray-200 bg-white app-card">
    <div class="border-b border-gray-100 px-6 py-4 app-card-header">
      <div class="mb-4 flex items-start justify-between">
        <div>
          <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            Invoice &amp; Pembayaran
          </h3>
          <p class="mt-0.5 text-xs text-gray-400">
            Kelola Pembayaran - Entitas: Invoice, Pembayaran ({{ listPeriodLabel }})
          </p>
        </div>
        <button
          type="button"
          class="app-button app-button--primary app-button--small"
          @click="openCreateInvoiceModal"
        >
          <span class="text-lg leading-none">+</span> Upload Invoice
        </button>
      </div>

      <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
        <div
          v-for="s in invoiceSummary"
          :key="s.label"
          class="border border-gray-100 bg-gray-50 px-4 py-3"
        >
          <p class="text-[10px] font-bold uppercase tracking-widest text-gray-500">{{ s.label }}</p>
          <p :class="s.valueClass" class="mt-1 text-xl font-semibold tracking-tight">
            {{ s.value }}
          </p>
        </div>
      </div>

      <div
        class="mt-4 flex flex-col gap-3 border border-gray-100 bg-gray-50/70 px-4 py-3 sm:flex-row sm:items-end sm:justify-between"
      >
        <div>
          <label
            for="invoice-period-filter"
            class="text-[10px] font-bold uppercase tracking-widest text-gray-600"
          >
            Filter Periode Invoice
          </label>
          <p class="mt-1 text-xs text-gray-400">
            Pilih bulan dan tahun berdasarkan tanggal invoice.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <input
            id="invoice-period-filter"
            v-model="filterPeriod"
            type="month"
            class="app-filter-input"
            aria-label="Pilih bulan dan tahun invoice"
            @change="applyPeriodFilter"
          />
          <button
            v-if="filterPeriod"
            type="button"
            class="app-button app-button--secondary app-filter-reset"
            @click="clearPeriodFilter"
          >
            Reset Filter
          </button>
        </div>
      </div>

      <div
        v-if="error"
        class="mt-4 flex items-center justify-between gap-3 border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
      >
        <span>{{ error }}</span>
        <button type="button" class="shrink-0 app-button app-button--secondary app-button--small" @click="loadData()">
          Coba lagi
        </button>
      </div>
    </div>

    <div v-if="loading && invoices.length === 0" class="px-6 py-12 text-center text-sm font-semibold text-gray-500">
      Memuat data invoice dari database...
    </div>
    <div v-else-if="invoices.length === 0" class="px-6 py-12 text-center text-sm text-gray-500">
      Belum ada data invoice yang tersedia.
    </div>
    <div v-else class="overflow-x-auto">
      <table class="w-full text-left text-xs app-card-table">
        <thead>
          <tr
            class="border-b border-gray-100 bg-gray-50/50 text-[10px] font-bold uppercase tracking-widest text-gray-400"
          >
            <th class="whitespace-nowrap px-4 py-3">Nomor Invoice</th>
            <th class="whitespace-nowrap px-4 py-3">Supplier</th>
            <th class="whitespace-nowrap px-4 py-3">Total</th>
            <th class="whitespace-nowrap px-4 py-3">Tgl Upload Invoice</th>
            <th class="whitespace-nowrap px-4 py-3">Jenis Pembayaran</th>
            <th class="whitespace-nowrap px-4 py-3">Status Pembayaran</th>
            <th class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="app-stagger-rows divide-y divide-gray-50">
          <tr
            v-for="inv in invoices"
            :key="inv.invoice_id"
            class="transition-colors hover:bg-gray-50/70"
          >
            <td class="whitespace-nowrap px-4 py-4 font-mono text-[11px] text-gray-500">
              {{ inv.id }}
            </td>
            <td class="px-4 py-4 font-semibold text-gray-800">{{ inv.supplier }}</td>
            <td class="whitespace-nowrap px-4 py-4 font-bold text-gray-900">{{ inv.total }}</td>
            <td class="whitespace-nowrap px-4 py-4 text-gray-500">{{ inv.tanggal }}</td>
            <td class="px-4 py-4">
              <span
                class="status-badge status-badge--green invoice-payment-type-badge"
              >
                {{ inv.jenis }}
              </span>
            </td>
            <td class="px-4 py-4">
              <span
                :class="invStatusClass(inv.status)"
                class="border px-2 py-1 text-[11px] font-bold uppercase tracking-wide"
              >
                {{ inv.status }}
              </span>
            </td>
            <td class="px-4 py-4 text-right">
              <div class="flex justify-end gap-2">
                <button
                  type="button"
                  class="app-button app-button--secondary app-button--small"
                  @click="openDetailModal(inv)"
                >
                  Detail
                </button>
                <button
                  type="button"
                  class="app-button app-button--secondary app-button--small"
                  @click="openEditInvoiceModal(inv)"
                >
                  Edit
                </button>
                <button
                  type="button"
                  class="app-button app-button--danger app-button--small"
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

    <AppPagination
      :current-page="pagination.current_page"
      :last-page="pagination.last_page"
      :total="pagination.total"
      :from="pagination.from"
      :to="pagination.to"
      :disabled="loading"
      label="invoice"
      @change="goToInvoicePage"
    />
  </section>

  <!-- Invoice detail and payment actions -->
  <div
    v-if="showDetailModal && selectedInvoice"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
  >
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeDetailModal"></div>
    <div
      class="relative z-10 flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl"
    >
      <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-6 py-4">
        <div>
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">Detail Invoice</h2>
          <p class="mt-1 font-mono text-xs text-gray-400">{{ selectedInvoice.invoice_nomor }}</p>
        </div>
        <button
          type="button"
          class="app-icon-button"
          @click="closeDetailModal"
        >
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
            <span
              :class="invStatusClass(selectedInvoice.status)"
              class="border px-2 py-1 text-[10px] font-bold uppercase"
            >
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
            <p class="detail-label">Tanggal Upload Invoice</p>
            <p class="text-sm text-gray-700">{{ selectedInvoice.tanggal }}</p>
          </div>
          <div>
            <p class="detail-label">Tanggal Jatuh Tempo</p>
            <p class="text-sm text-gray-700">{{ selectedInvoice.jatuh_tempo }}</p>
          </div>
          <div>
            <p class="detail-label">Pembelian</p>
            <p class="font-mono text-sm text-gray-700">
              {{ selectedInvoice.pembelian_code || '-' }}
            </p>
          </div>
          <div class="sm:col-span-2">
            <p class="detail-label">Lampiran Invoice</p>
            <div v-if="selectedInvoice.invoice_file" class="flex flex-wrap items-center gap-3">
              <p class="break-all text-sm text-gray-700">
                {{ invoiceFileName(selectedInvoice.invoice_file) }}
              </p>
              <a
                v-if="selectedInvoice.invoice_file_url"
                :href="selectedInvoice.invoice_file_url"
                target="_blank"
                rel="noopener noreferrer"
                class="app-button app-button--secondary app-button--small"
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
              <h3 class="text-xs font-bold uppercase tracking-widest text-gray-700">
                Riwayat Pembayaran
              </h3>
              <p class="mt-1 text-xs text-gray-400">
                {{ selectedInvoice.payment_count }} transaksi tercatat
              </p>
            </div>
            <button
              type="button"
              class="app-button app-button--primary"
              @click="openCreatePaymentModal(selectedInvoice)"
            >
              + Tambah Pembayaran
            </button>
          </div>

          <div
            v-if="selectedInvoice.pembayaran.length === 0"
            class="border border-dashed border-gray-200 px-4 py-6 text-center text-xs text-gray-500"
          >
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
                  <p class="font-mono text-xs font-bold text-gray-700">
                    {{ payment.id_pembayaran }}
                  </p>
                  <span
                    :class="paymentStatusClass(payment.status)"
                    class="border px-2 py-0.5 text-[10px] font-bold uppercase"
                  >
                    {{ payment.status }}
                  </span>
                  <span v-if="payment.nama_bank" class="status-badge bg-blue-100 text-blue-800">
                    {{ payment.nama_bank }} · {{ payment.no_rekening }}
                  </span>
                </div>
                <p class="mt-1 text-xs text-gray-500">
                  {{ payment.jenis_pembayaran }} - {{ payment.tanggal_pembayaran }}
                </p>
                <a
                  v-if="payment.pembayaran_file_url"
                  :href="payment.pembayaran_file_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="mt-2 app-button app-button--secondary app-button--small"
                >
                  Lihat Bukti Pembayaran PDF
                </a>
              </div>
              <div class="flex items-center justify-between gap-3 sm:justify-end">
                <p class="text-sm font-bold text-gray-900">{{ payment.jumlah_pembayaran }}</p>
                <button
                  type="button"
                  class="app-button app-button--secondary"
                  @click="openEditPaymentModal(payment)"
                >
                  Edit
                </button>
                <button
                  type="button"
                  class="app-button app-button--danger"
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
        <button
          type="button"
          class="mr-auto app-button app-button--secondary"
          @click="closeDetailModal"
        >
          Tutup
        </button>
        <button
          type="button"
          class="app-button app-button--secondary"
          @click="editFromDetail"
        >
          Edit Invoice
        </button>
        <button
          type="button"
          class="app-button app-button--danger"
          @click="openDeleteInvoice(selectedInvoice)"
        >
          Delete Invoice
        </button>
      </div>
    </div>
  </div>

  <!-- Invoice form -->
  <div v-if="showInvoiceModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeInvoiceModal"></div>
    <div
      class="relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl"
    >
      <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-6 py-4">
        <div>
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            {{ editingInvoiceId ? 'Edit Invoice' : 'Upload Invoice' }}
          </h2>
          <p class="mt-1 text-xs text-gray-400">Isi data invoice sesuai pembelian yang dipilih.</p>
        </div>
        <button
          type="button"
          class="app-icon-button"
          @click="closeInvoiceModal"
        >
          &times;
        </button>
      </div>

      <form class="overflow-y-auto" @submit.prevent="submitInvoice">
        <div class="space-y-4 p-6">
          <div
            v-if="error"
            class="border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
          >
            {{ error }}
          </div>

          <div>
            <label class="form-label" for="invoice-pembelian">Pembelian</label>
            <AppFilterSelect
              id="invoice-pembelian"
              ref="purchaseSelect"
              v-model.number="invoiceForm.pembelian_id"
              :options="purchaseSelectOptions"
              label="Pilih Pembelian"
              :placeholder="purchaseLoading ? 'Memuat daftar pembelian...' : 'Pilih pembelian...'"
              searchable
              search-placeholder="Cari nomor PO, barang, atau supplier..."
              aria-required="true"
              :aria-invalid="Boolean(fieldError('pembelian_id'))"
              :disabled="purchaseLoading"
              @change="syncInvoiceNumber"
            />
            <p v-if="fieldError('pembelian_id')" class="field-error">
              {{ fieldError('pembelian_id') }}
            </p>
            <p
              v-else-if="purchaseSelectOptions.length === 0 && !purchaseLoading"
              class="mt-1 text-xs text-amber-600"
            >
              Tidak ada pembelian yang belum memiliki invoice.
            </p>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="form-label" for="invoice-number">
                Nomor Invoice
                <span
                      class="ml-1 status-badge status-badge--green"
                >
                  Otomatis
                </span>
              </label>
              <input
                id="invoice-number"
                v-model="invoiceForm.invoice_nomor"
                required
                maxlength="100"
                type="text"
                readonly
                :placeholder="
                  invoiceForm.pembelian_id
                    ? 'Membuat nomor invoice...'
                    : 'Pilih pembelian terlebih dahulu'
                "
                class="form-control cursor-default bg-gray-50 font-mono tracking-wide text-gray-600"
                :class="{ 'border-rose-400': fieldError('invoice_nomor') }"
              />

              <p v-if="fieldError('invoice_nomor')" class="field-error">
                {{ fieldError('invoice_nomor') }}
              </p>
            </div>
            <div>
              <label class="form-label" for="invoice-upload-date">Tanggal Upload Invoice</label>
              <input
                id="invoice-upload-date"
                v-model="invoiceForm.tgl"
                required
                type="date"
                class="form-control"
                :class="{ 'border-rose-400': fieldError('tgl') }"
              />
              <p v-if="fieldError('tgl')" class="field-error">{{ fieldError('tgl') }}</p>
            </div>
            <div>
              <label class="form-label" for="invoice-due-date">Tanggal Jatuh Tempo</label>
              <input
                id="invoice-due-date"
                v-model="invoiceForm.tgl_jatuh_tempo"
                required
                type="date"
                :min="invoiceForm.tgl"
                class="form-control"
                :class="{ 'border-rose-400': fieldError('tgl_jatuh_tempo') }"
              />
              <p class="mt-1 text-xs text-gray-400">
                Wajib sama atau setelah tanggal upload invoice.
              </p>
              <p v-if="fieldError('tgl_jatuh_tempo')" class="field-error">
                {{ fieldError('tgl_jatuh_tempo') }}
              </p>
            </div>
          </div>

          <div>
            <label class="form-label" for="invoice-total">Total Invoice</label>
            <CurrencyIntegerInput
              id="invoice-total"
              v-model="invoiceForm.total"
              required
              :min="1"
              :max="maxNominal"
              placeholder="Masukkan total invoice"
              class="form-control"
              :class="{ 'border-rose-400': fieldError('total') }"
            />
            <p v-if="fieldError('total')" class="field-error">{{ fieldError('total') }}</p>
          </div>

          <div>
            <p class="form-label">Lampiran Invoice PDF</p>
            <label
              for="invoice-file"
              class="group flex cursor-pointer flex-col gap-4 rounded-sm border border-dashed p-4 transition-colors focus-within:ring-4 sm:flex-row sm:items-center sm:gap-5"
              :class="
                fieldError('invoice_file')
                  ? 'border-rose-300 bg-rose-50/40 focus-within:border-rose-400 focus-within:ring-rose-500/10'
                  : 'border-[#c5d3c7] bg-[#f7faf7] hover:border-[#2F6B3F] hover:bg-[#f2f7f2] focus-within:border-[#2F6B3F] focus-within:ring-[#2F6B3F]/10'
              "
            >
              <input
                id="invoice-file"
                accept=".pdf,application/pdf"
                type="file"
                :required="!editingInvoiceId"
                class="sr-only"
                aria-describedby="invoice-file-help"
                @change="handleInvoiceFileChange"
              />

              <span class="flex min-w-0 flex-1 items-start gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#f3e6b6] text-[#896b16] transition-colors group-hover:bg-[#F7C85C]"
                >
                  <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.7"
                      d="M7 3.75h7.25L19 8.5v11.75H7a2 2 0 01-2-2v-12.5a2 2 0 012-2z"
                    />
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.7"
                      d="M14 3.75V9h5M8.5 13h7M8.5 16h5"
                    />
                  </svg>
                </span>

                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-semibold text-gray-700">
                    {{
                      invoiceForm.invoice_file
                        ? 'File baru siap diunggah'
                        : editingInvoiceId && editingInvoiceFileName
                          ? 'File invoice saat ini'
                          : 'Belum ada file dipilih'
                    }}
                  </span>
                  <span
                    v-if="invoiceForm.invoice_file"
                    class="mt-1 block truncate text-xs text-[#2F6B3F]"
                    :title="invoiceForm.invoice_file.name"
                  >
                    {{ invoiceForm.invoice_file.name }}
                  </span>
                  <span
                    v-else-if="editingInvoiceId && editingInvoiceFileName"
                    class="mt-1 block truncate text-xs text-gray-500"
                    :title="editingInvoiceFileName"
                  >
                    {{ editingInvoiceFileName }}
                  </span>
                  <span v-else class="mt-1 block text-xs text-gray-400"
                    >Pilih dokumen invoice dari perangkat Anda.</span
                  >
                  <span
                    id="invoice-file-help"
                    class="mt-2 block text-[11px] font-medium text-gray-400"
                    >PDF - Ukuran maksimal 3 MB</span
                  >
                </span>
              </span>

              <span
                class="shrink-0 sm:self-center app-button app-button--primary"
              >
                <svg
                  class="h-4 w-4"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.8"
                    d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14.5v3A2.5 2.5 0 007.5 20h9a2.5 2.5 0 002.5-2.5v-3"
                  />
                </svg>
                Pilih file
              </span>
            </label>
            <p v-if="fieldError('invoice_file')" class="field-error">
              {{ fieldError('invoice_file') }}
            </p>
          </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4">
          <button
            type="button"
            class="app-button app-button--secondary"
            @click="closeInvoiceModal"
          >
            Batal
          </button>
          <button
            type="submit"
            class="app-button app-button--primary"
            :disabled="saving"
          >
            {{ saving ? 'Menyimpan...' : editingInvoiceId ? 'Simpan Perubahan' : 'Simpan Invoice' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Payment form -->
  <div v-if="showPaymentModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closePaymentModal"></div>
    <div
      class="relative z-10 flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden border border-gray-200 bg-white shadow-xl"
    >
      <div class="flex items-start justify-between border-b border-gray-200 bg-gray-50 px-6 py-4">
        <div>
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            {{ editingPaymentId ? 'Edit Pembayaran' : 'Tambah Pembayaran' }}
          </h2>
          <p class="mt-1 text-xs text-gray-400">Catat transaksi pembayaran untuk invoice.</p>
        </div>
        <button
          type="button"
          class="app-icon-button"
          @click="closePaymentModal"
        >
          &times;
        </button>
      </div>

      <form class="overflow-y-auto" @submit.prevent="submitPayment">
        <div class="space-y-4 p-6">
          <div
            v-if="error"
            class="border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"
          >
            {{ error }}
          </div>

          <div>
            <p class="form-label payment-invoice-label">Invoice Terpilih</p>
            <div
              id="payment-invoice"
              role="textbox"
              aria-readonly="true"
              aria-disabled="true"
              class="form-control flex cursor-not-allowed items-center justify-between gap-3 bg-gray-100 text-gray-500"
              :class="{ 'border-rose-400': fieldError('invoice_id') }"
            >
              <span v-if="selectedPaymentInvoice" class="payment-invoice-value truncate">
                {{ selectedPaymentInvoice.invoice_nomor }} - {{ selectedPaymentInvoice.supplier }} -
                {{ selectedPaymentInvoice.total }}
              </span>
              <span v-else class="text-gray-400">Invoice belum dipilih</span>
              <svg
                class="h-4 w-4 shrink-0 text-gray-400"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <rect x="5" y="10" width="14" height="10" rx="2" stroke-width="1.8" />
                <path stroke-linecap="round" stroke-width="1.8" d="M8 10V7a4 4 0 018 0v3" />
              </svg>
            </div>
            <p class="mt-1 text-[11px] text-gray-400">
              Invoice mengikuti invoice yang sedang dipilih dan tidak dapat diubah.
            </p>
            <p v-if="fieldError('invoice_id')" class="field-error">
              {{ fieldError('invoice_id') }}
            </p>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="form-label" for="payment-type">Jenis Pembayaran</label>
              <select
                id="payment-type"
                v-model="paymentForm.pembayaran_jenis"
                required
                class="form-control"
                :class="{ 'border-rose-400': fieldError('pembayaran_jenis') }"
              >
                <option value="dp">DP</option>
                <option value="pelunasan">Pelunasan</option>
              </select>
              <p v-if="fieldError('pembayaran_jenis')" class="field-error">
                {{ fieldError('pembayaran_jenis') }}
              </p>
            </div>
            <div>
              <label class="form-label" for="payment-status">Status Pembayaran</label>
              <select
                id="payment-status"
                v-model="paymentForm.pembayaran_status"
                required
                class="form-control"
                :class="{ 'border-rose-400': fieldError('pembayaran_status') }"
              >
                <option value="menunggu">Menunggu</option>
                <option value="diproses">Diproses</option>
                <option value="berhasil">Berhasil</option>
                <option value="gagal">Gagal</option>
              </select>
              <p v-if="fieldError('pembayaran_status')" class="field-error">
                {{ fieldError('pembayaran_status') }}
              </p>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="form-label" for="payment-amount">Jumlah Pembayaran</label>
              <CurrencyIntegerInput
                id="payment-amount"
                v-model="paymentForm.pembayaran_jumlah"
                required
                :min="1"
                :max="maxNominal"
                placeholder="Masukkan nominal"
                class="form-control"
                :class="{ 'border-rose-400': fieldError('pembayaran_jumlah') }"
              />
              <p v-if="fieldError('pembayaran_jumlah')" class="field-error">
                {{ fieldError('pembayaran_jumlah') }}
              </p>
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
              <p v-if="fieldError('pembayaran_tgl')" class="field-error">
                {{ fieldError('pembayaran_tgl') }}
              </p>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="form-label" for="payment-bank">Nama Bank</label>
              <AppFilterSelect
                id="payment-bank"
                ref="bankSelect"
                v-model="paymentForm.nama_bank"
                :options="banks"
                label="Nama Bank"
                :placeholder="banksLoading ? 'Memuat daftar bank...' : 'Pilih bank...'"
                searchable
                search-placeholder="Ketik nama bank..."
                :disabled="banksLoading || saving"
                aria-required="true"
                :aria-invalid="Boolean(fieldError('nama_bank'))"
              />
              <p v-if="fieldError('nama_bank')" class="field-error">{{ fieldError('nama_bank') }}</p>
              <p v-if="banksError" class="field-error">
                {{ banksError }}
                <button type="button" class="underline" @click="store.fetchBanks()">Coba lagi</button>
              </p>
            </div>
            <div>
              <label class="form-label" for="payment-account">No. Rekening</label>
              <input
                id="payment-account"
                :value="paymentForm.no_rekening"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                required
                :minlength="selectedBank?.min_digits ?? 7"
                :maxlength="selectedBank?.max_digits ?? 20"
                :pattern="`[0-9]{${selectedBank?.min_digits ?? 7},${selectedBank?.max_digits ?? 20}}`"
                placeholder="Masukkan nomor rekening"
                class="form-control"
                :class="{ 'border-rose-400': fieldError('no_rekening') }"
                aria-describedby="payment-account-help"
                :aria-invalid="Boolean(fieldError('no_rekening'))"
                @input="handleAccountInput"
              />
              <p id="payment-account-help" class="mt-1 text-[11px] text-gray-400">
                {{ accountLengthHint }}
              </p>
              <p v-if="fieldError('no_rekening')" class="field-error">{{ fieldError('no_rekening') }}</p>
            </div>
          </div>

          <div>
            <p class="form-label">Bukti Pembayaran PDF</p>
            <label
              for="payment-file"
              class="group flex cursor-pointer flex-col gap-4 rounded-sm border border-dashed p-4 transition-colors focus-within:ring-4 sm:flex-row sm:items-center sm:gap-5"
              :class="
                fieldError('pembayaran_file')
                  ? 'border-rose-300 bg-rose-50/40 focus-within:border-rose-400 focus-within:ring-rose-500/10'
                  : 'border-[#c5d3c7] bg-[#f7faf7] hover:border-[#2F6B3F] hover:bg-[#f2f7f2] focus-within:border-[#2F6B3F] focus-within:ring-[#2F6B3F]/10'
              "
            >
              <input
                id="payment-file"
                accept=".pdf,application/pdf"
                type="file"
                :required="!editingPaymentId"
                class="sr-only"
                aria-describedby="payment-file-help"
                @change="handlePaymentFileChange"
              />

              <span class="flex min-w-0 flex-1 items-start gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#f3e6b6] text-[#896b16] transition-colors group-hover:bg-[#F7C85C]"
                >
                  <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.7"
                      d="M7 3.75h7.25L19 8.5v11.75H7a2 2 0 01-2-2v-12.5a2 2 0 012-2z"
                    />
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.7"
                      d="M14 3.75V9h5M8.5 13h7M8.5 16h5"
                    />
                  </svg>
                </span>

                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-semibold text-gray-700">
                    {{
                      paymentForm.pembayaran_file
                        ? 'File baru siap diunggah'
                        : editingPaymentId && editingPaymentFileName
                          ? 'File bukti saat ini'
                          : 'Belum ada file dipilih'
                    }}
                  </span>
                  <span
                    v-if="paymentForm.pembayaran_file"
                    class="mt-1 block truncate text-xs text-[#2F6B3F]"
                    :title="paymentForm.pembayaran_file.name"
                  >
                    {{ paymentForm.pembayaran_file.name }}
                  </span>
                  <span
                    v-else-if="editingPaymentId && editingPaymentFileName"
                    class="mt-1 block truncate text-xs text-gray-500"
                    :title="editingPaymentFileName"
                  >
                    {{ editingPaymentFileName }}
                  </span>
                  <span v-else class="mt-1 block text-xs text-gray-400"
                    >Pilih dokumen bukti pembayaran dari perangkat Anda.</span
                  >
                  <span
                    id="payment-file-help"
                    class="mt-2 block text-[11px] font-medium text-gray-400"
                    >PDF - Ukuran maksimal 3 MB</span
                  >
                  <span class="mt-1 block text-[11px] text-gray-400">
                    {{
                      editingPaymentId
                        ? 'Kosongkan jika tidak ingin mengganti bukti pembayaran.'
                        : 'Wajib diunggah saat menambah pembayaran.'
                    }}
                  </span>
                </span>
              </span>

              <span
                class="shrink-0 sm:self-center app-button app-button--primary"
              >
                <svg
                  class="h-4 w-4"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.8"
                    d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14.5v3A2.5 2.5 0 007.5 20h9a2.5 2.5 0 002.5-2.5v-3"
                  />
                </svg>
                Pilih file
              </span>
            </label>
            <p v-if="fieldError('pembayaran_file')" class="field-error">
              {{ fieldError('pembayaran_file') }}
            </p>
          </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4">
          <button
            type="button"
            class="app-button app-button--secondary"
            @click="closePaymentModal"
          >
            Batal
          </button>
          <button
            type="submit"
            class="app-button app-button--primary"
            :disabled="saving"
          >
            {{
              saving ? 'Menyimpan...' : editingPaymentId ? 'Simpan Perubahan' : 'Simpan Pembayaran'
            }}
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
    confirm-button-class="app-button--danger"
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
import AppFilterSelect from './AppFilterSelect.vue'
import CurrencyIntegerInput from './CurrencyIntegerInput.vue'
import { statusBadgeClass } from '@/utils/statusStyle'

import { computed, onMounted, reactive, ref } from 'vue'
import { storeToRefs } from 'pinia'
import AppAlertModal from '../AppAlertModal.vue'
import AppPagination from './AppPagination.vue'
import {
  useInvoiceStore,
  type InvoicePagination,
  type InvoiceMonitoringItem,
  type InvoicePayload,
  type PaymentMonitoringItem,
  type PaymentPayload,
} from '../../stores/invoice.store'
import { usePembelianStore, type PurchaseMonitoringItem } from '../../stores/pembelian.store'

type FeedbackType = 'success' | 'info' | 'deleted' | 'error'
type DeleteTarget =
  | { type: 'invoice'; invoice: InvoiceMonitoringItem }
  | { type: 'payment'; payment: PaymentMonitoringItem }

interface InvoiceFormState {
  pembelian_id: number | null
  invoice_nomor: string
  tgl: string
  tgl_jatuh_tempo: string
  total: number | null
  invoice_file: File | null
}

interface PaymentFormState {
  invoice_id: number | null
  nama_bank: string
  no_rekening: string
  pembayaran_jenis: PaymentPayload['pembayaran_jenis']
  pembayaran_jumlah: number | null
  pembayaran_tgl: string
  pembayaran_status: PaymentPayload['pembayaran_status']
  pembayaran_file: File | null
}

// Batas nominal invoice/pembayaran (kolom decimal(18,2), dibatasi agar tetap aman di JavaScript).
const maxNominal = 999_999_999_999_999
const store = useInvoiceStore()
const purchaseStore = usePembelianStore()
const {
  banks,
  banksLoading,
  banksError,
  items,
  meta: invoiceMeta,
  summary: summaryData,
  period,
  loading,
  saving,
  deleting,
  error,
  validationErrors,
} = storeToRefs(store)
const { items: purchaseItems, loading: purchaseLoading } = storeToRefs(purchaseStore)

const invoices = computed(() => items.value)
const filterPeriod = ref('')
const periodLabel = computed(() => period.value?.label ?? 'Periode berjalan')
const listPeriodLabel = computed(() =>
  filterPeriod.value ? (period.value?.label ?? 'Periode berjalan') : 'Semua Periode',
)
const summaryPeriodLabel = computed(() => (filterPeriod.value ? periodLabel.value : 'Bulan Ini'))
const invoicePerPage = 10
const currentPage = ref(1)
const pagination = computed<InvoicePagination>(() => {
  const total = invoiceMeta.value?.total ?? invoices.value.length
  const lastPage = Math.max(1, Math.ceil(total / invoicePerPage))
  const activePage = invoiceMeta.value?.pagination?.current_page ?? currentPage.value
  const from = total > 0 ? (activePage - 1) * invoicePerPage + 1 : null
  const to = total > 0 ? Math.min(activePage * invoicePerPage, total) : null

  return (
    invoiceMeta.value?.pagination ?? {
      current_page: activePage,
      per_page: invoicePerPage,
      total,
      last_page: lastPage,
      from,
      to,
    }
  )
})
const purchaseOptions = computed(() =>
  purchaseItems.value.filter((item) => item.pembelian_id !== null),
)
const purchaseSelect = ref<InstanceType<typeof AppFilterSelect> | null>(null)
const purchaseSelectOptions = computed(() => {
  const options = purchaseOptions.value.map((purchase) => ({
    value: purchase.pembelian_id,
    label: `${purchase.id} - ${purchase.barang} - ${purchase.supplier}`,
  }))
  const currentInvoice = invoices.value.find((invoice) => invoice.invoice_id === editingInvoiceId.value)
  if (currentInvoice && !options.some((option) => option.value === currentInvoice.pembelian_id)) {
    options.unshift({
      value: currentInvoice.pembelian_id,
      label: `${currentInvoice.pembelian_code ?? currentInvoice.pembelian_id} - ${currentInvoice.barang} - ${currentInvoice.supplier}`,
    })
  }
  return options
})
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
const editingPaymentFileName = ref<string | null>(null)
const deleteTarget = ref<DeleteTarget | null>(null)

const emptyInvoiceForm = (): InvoiceFormState => ({
  pembelian_id: null,
  invoice_nomor: '',
  tgl: todayValue(),
  tgl_jatuh_tempo: todayValue(),
  total: null,
  invoice_file: null,
})

const emptyPaymentForm = (): PaymentFormState => ({
  invoice_id: null,
  nama_bank: '',
  no_rekening: '',
  pembayaran_jenis: 'dp',
  pembayaran_jumlah: null,
  pembayaran_tgl: todayValue(),
  pembayaran_status: 'menunggu',
  pembayaran_file: null,
})

const invoiceForm = reactive<InvoiceFormState>(emptyInvoiceForm())
const paymentForm = reactive<PaymentFormState>(emptyPaymentForm())
const bankSelect = ref<InstanceType<typeof AppFilterSelect> | null>(null)
const selectedBank = computed(() => banks.value.find((bank) => bank.value === paymentForm.nama_bank))
const accountLengthHint = computed(() => {
  if (!selectedBank.value) return 'Pilih bank untuk melihat ketentuan panjang nomor rekening.'
  const { min_digits, max_digits } = selectedBank.value
  const length = min_digits === max_digits ? `${min_digits}` : `${min_digits}–${max_digits}`
  return `${length} digit angka. Sertakan angka nol di depan jika ada.`
})
const handleAccountInput = (event: Event): void => {
  const input = event.target as HTMLInputElement
  input.value = input.value.replace(/[^0-9]/g, '')
  paymentForm.no_rekening = input.value
}
const selectedPaymentInvoice = computed(
  () => invoices.value.find((invoice) => invoice.invoice_id === paymentForm.invoice_id) ?? null,
)
const selectedPurchase = computed(
  () =>
    purchaseOptions.value.find((purchase) => purchase.pembelian_id === invoiceForm.pembelian_id) ??
    null,
)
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
    label: `Total Invoice ${summaryPeriodLabel.value}`,
    value: summaryData.value?.total_invoice_bulan_ini ?? 0,
    valueClass: 'text-gray-800',
  },
  {
    label: `Belum Dibayar ${summaryPeriodLabel.value}`,
    value: summaryData.value?.belum_dibayar ?? 0,
    valueClass: 'text-rose-600',
  },
  {
    label: `Pembayaran DP ${summaryPeriodLabel.value}`,
    value: summaryData.value?.pembayaran_dp ?? 0,
    valueClass: 'text-amber-600',
  },
  {
    label: `Pembayaran Lunas ${summaryPeriodLabel.value}`,
    value: summaryData.value?.pembayaran_lunas ?? 0,
    valueClass: 'text-green-700',
  },
  {
    label: `Total Nominal ${summaryPeriodLabel.value}`,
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

const loadData = async (includePurchases = false): Promise<void> => {
  const invoiceRequest = store.fetchAll({
    periode: filterPeriod.value || undefined,
    page: currentPage.value,
    limit: invoicePerPage,
  })

  if (includePurchases) {
    await Promise.all([invoiceRequest, purchaseStore.fetchAll({ for_invoice: true })])
    return
  }

  await invoiceRequest
}

const applyPeriodFilter = async (): Promise<void> => {
  currentPage.value = 1
  await loadData()
}

const clearPeriodFilter = async (): Promise<void> => {
  filterPeriod.value = ''
  currentPage.value = 1
  await loadData()
}

const goToInvoicePage = async (page: number): Promise<void> => {
  currentPage.value = page
  await loadData()
}

const openCreateInvoiceModal = (): void => {
  resetMessages()
  editingInvoiceId.value = null
  editingInvoiceFileName.value = null
  Object.assign(invoiceForm, emptyInvoiceForm())
  showInvoiceModal.value = true
  void purchaseStore.fetchAll({ for_invoice: true })
}

const openEditInvoiceModal = (invoice: InvoiceMonitoringItem): void => {
  resetMessages()
  editingInvoiceId.value = invoice.invoice_id
  editingInvoiceFileName.value = invoice.invoice_file ? invoiceFileName(invoice.invoice_file) : null
  Object.assign(invoiceForm, {
    pembelian_id: invoice.pembelian_id,
    invoice_nomor: invoice.invoice_nomor,
    tgl: invoice.tanggal_iso ?? todayValue(),
    tgl_jatuh_tempo: invoice.jatuh_tempo_iso ?? todayValue(),
    total: invoice.total_value,
    invoice_file: null,
  })
  showInvoiceModal.value = true
  void purchaseStore.fetchAll({ for_invoice: true })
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

const handlePaymentFileChange = (event: Event): void => {
  const input = event.target as HTMLInputElement
  paymentForm.pembayaran_file = input.files?.[0] ?? null
}

const invoiceNumberFromPurchase = (purchase: PurchaseMonitoringItem | null): string => {
  const purchaseNumber = purchase?.id.trim() ?? ''

  return /^PBL/i.test(purchaseNumber) ? `INV${purchaseNumber.slice(3)}` : ''
}

const syncInvoiceNumber = (): void => {
  const currentInvoice = invoices.value.find((invoice) => invoice.invoice_id === editingInvoiceId.value)
  invoiceForm.invoice_nomor = currentInvoice?.pembelian_id === invoiceForm.pembelian_id
    ? currentInvoice.invoice_nomor
    : invoiceNumberFromPurchase(selectedPurchase.value)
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
  if (!invoiceForm.pembelian_id) {
    validationErrors.value = { pembelian_id: ['Pembelian wajib dipilih.'] }
    purchaseSelect.value?.focus()
    return
  }
  const action = editingInvoiceId.value ? 'update' : 'create'
  const payload: InvoicePayload = {
    pembelian_id: Number(invoiceForm.pembelian_id),
    invoice_nomor: invoiceForm.invoice_nomor.trim(),
    tgl: invoiceForm.tgl,
    tgl_jatuh_tempo: invoiceForm.tgl_jatuh_tempo,
    total: Number(invoiceForm.total),
    invoice_file: invoiceForm.invoice_file,
  }
  const saved = await store.saveInvoice(payload, editingInvoiceId.value ?? undefined)

  await purchaseStore.fetchAll({ for_invoice: true })
  if (!saved) return

  closeInvoiceModal()
  showFeedback(
    action === 'create' ? 'success' : 'info',
    action === 'create' ? 'Invoice Berhasil Dibuat' : 'Invoice Berhasil Diubah',
    `${saved.invoice_nomor} berhasil ${action === 'create' ? 'ditambahkan' : 'diperbarui'}.`,
  )
}

const openCreatePaymentModal = (invoice: InvoiceMonitoringItem): void => {
  void store.fetchBanks()
  resetMessages()
  editingPaymentId.value = null
  editingPaymentFileName.value = null
  Object.assign(paymentForm, emptyPaymentForm(), { invoice_id: invoice.invoice_id })
  showPaymentModal.value = true
}

const openEditPaymentModal = (payment: PaymentMonitoringItem): void => {
  void store.fetchBanks()
  resetMessages()
  editingPaymentId.value = payment.pembayaran_id
  editingPaymentFileName.value = payment.pembayaran_file
    ? invoiceFileName(payment.pembayaran_file)
    : null
  Object.assign(paymentForm, {
    invoice_id: payment.invoice_id,
    nama_bank: payment.nama_bank ?? '',
    no_rekening: payment.no_rekening ?? '',
    pembayaran_jenis: payment.jenisCode,
    pembayaran_jumlah: payment.jumlah_value,
    pembayaran_tgl: payment.tanggal_iso ?? todayValue(),
    pembayaran_status: payment.statusCode,
    pembayaran_file: null,
  })
  showPaymentModal.value = true
}

const closePaymentModal = (): void => {
  showPaymentModal.value = false
  editingPaymentId.value = null
  editingPaymentFileName.value = null
  resetMessages()
}

const submitPayment = async (): Promise<void> => {
  resetMessages()
  if (!selectedBank.value) {
    validationErrors.value = { nama_bank: ['Nama bank wajib dipilih dari daftar.'] }
    bankSelect.value?.focus()
    return
  }
  const { min_digits, max_digits } = selectedBank.value
  if (
    !new RegExp(`^[0-9]{${min_digits},${max_digits}}$`).test(paymentForm.no_rekening) ||
    /^0+$/.test(paymentForm.no_rekening)
  ) {
    validationErrors.value = {
      no_rekening: ['Nomor rekening harus berisi angka dengan panjang sesuai bank yang dipilih.'],
    }
    return
  }
  const action = editingPaymentId.value ? 'update' : 'create'
  const payload: PaymentPayload = {
    invoice_id: Number(paymentForm.invoice_id),
    nama_bank: paymentForm.nama_bank,
    no_rekening: paymentForm.no_rekening,
    pembayaran_jenis: paymentForm.pembayaran_jenis,
    pembayaran_jumlah: Number(paymentForm.pembayaran_jumlah),
    pembayaran_tgl: paymentForm.pembayaran_tgl,
    pembayaran_status: paymentForm.pembayaran_status,
    pembayaran_file: paymentForm.pembayaran_file,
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

  const success =
    target.type === 'invoice'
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
    await purchaseStore.fetchAll({ for_invoice: true })
    closeDetailModal()
    showFeedback(
      'deleted',
      'Invoice Berhasil Dihapus',
      `${target.invoice.invoice_nomor} berhasil dihapus.`,
    )
  } else {
    showFeedback(
      'deleted',
      'Pembayaran Berhasil Dihapus',
      `${target.payment.id_pembayaran} berhasil dihapus.`,
    )
  }
}

const showFeedback = (type: FeedbackType, title: string, message: string): void => {
  Object.assign(feedback, { show: true, type, title, message })
}

const closeFeedback = (): void => {
  feedback.show = false
}

const invStatusClass = (status: string | null | undefined) => statusBadgeClass(status)

const paymentStatusClass = (status: string | null | undefined) => statusBadgeClass(status)

onMounted(() => loadData(true))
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

.payment-invoice-label {
  color: rgb(156 163 175);
}

.payment-invoice-value {
  color: rgb(156 163 175);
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
