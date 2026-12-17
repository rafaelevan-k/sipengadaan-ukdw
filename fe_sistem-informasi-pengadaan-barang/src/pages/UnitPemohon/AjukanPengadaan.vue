<template>
  <div class="space-y-6">
    <div v-if="revisionLoading" class="border border-blue-100 bg-blue-50 px-5 py-3 text-sm text-blue-700">
      Memuat data permohonan untuk direvisi...
    </div>

    <section
      v-if="isRevision"
      class="border border-amber-200 bg-amber-50 px-5 py-4 text-amber-900"
      aria-label="Informasi revisi permohonan"
    >
      <p class="text-xs font-bold uppercase tracking-widest text-amber-800">
        Revisi untuk {{ revisionRequestCode }}
      </p>
      <p class="mt-1 text-sm leading-relaxed">
        Perbaiki data yang diminta, kemudian kirim ulang.
        <template v-if="revisionDestination === 'Kepala Biro 2'">
          Permohonan akan langsung kembali ke antrean approval Kepala Biro 2 tanpa verifikasi
          ulang Unit Logistik.
        </template>
        <template v-else>
          Permohonan akan kembali ke antrean {{ revisionDestination }}.
        </template>
      </p>
      <div v-if="revisionNote" class="mt-3 border-t border-amber-200 pt-3">
        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-800">
          Catatan revisi
        </p>
        <p class="mt-1 text-sm leading-relaxed">{{ revisionNote }}</p>
      </div>
    </section>

    <!-- Form Wizard Steps (Mobile friendly) -->
    <div
      class="bg-white rounded-sm border border-gray-200 shadow-sm overflow-hidden app-card"
      aria-labelledby="unit-pemohon-form-title"
    >
      <div class="border-b border-gray-200 bg-white px-6 py-4 app-card-header">
        <h2
          id="unit-pemohon-form-title"
          class="text-xs font-bold uppercase tracking-[0.2em] text-gray-800"
        >
          Formulir Pengadaan
        </h2>
      </div>

      <!-- Steps Indicator -->
      <div class="bg-gray-50 border-b border-gray-100 p-4 md:p-6 app-card-toolbar">
        <div class="flex items-center">
          <template v-for="step in totalSteps" :key="step">
            <div
              class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold transition-colors"
              :class="
                step <= currentStep
                  ? 'bg-[#2F6B3F] text-white border-2 border-[#2F6B3F]'
                  : 'bg-white text-gray-400 border-2 border-gray-200'
              "
            >
              {{ step }}
            </div>

            <div
              v-if="step < totalSteps"
              class="mx-1 h-1 min-w-0 flex-1 rounded-full transition-colors duration-300 md:mx-2"
              :class="step < currentStep ? 'bg-[#2F6B3F]' : 'bg-gray-200'"
              aria-hidden="true"
            ></div>
          </template>
        </div>
        <div class="text-center mt-3 text-xs font-bold text-gray-700 uppercase tracking-widest">
          {{ stepTitles[currentStep - 1] }}
        </div>
      </div>

      <div class="p-6 md:p-8">
        <form @submit.prevent="submitForm">
          <!-- Saran nama barang dari riwayat pengajuan unit (tidak tampil di halaman, hanya sebagai saran saat mengetik) -->
          <datalist :id="routineItemListId">
            <option
              v-for="routineItem in routineItems"
              :key="routineItem.nama_barang"
              :value="routineItem.nama_barang"
            ></option>
          </datalist>
          <!-- Step 1: Informasi Pengajuan -->
          <div v-show="currentStep === 1" class="space-y-6 animate-fade-in">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="space-y-2">
                <label class="block text-sm font-bold text-gray-700"
                  >Unit Pemohon <span class="text-rose-500">*</span></label
                >
                <input
                  type="text"
                  :value="unitLoading ? 'Memuat...' : form.unit || '-'"
                  disabled
                  aria-label="Unit Pemohon"
                  class="w-full px-4 py-2.5 bg-gray-100 border border-gray-300 rounded-sm text-gray-600 cursor-not-allowed focus:outline-none"
                />
              </div>
              <div class="space-y-2">
                <label class="block text-sm font-bold text-gray-700"
                  >No. TOR/Kas Bon/Permintaan <span class="text-rose-500">*</span></label
                >
                <div class="flex gap-2">
                  <select
                    v-model="form.jenisNomor"
                    name="jenis_nomor"
                    aria-label="Template nomor TOR/Kas Bon/Permintaan"
                    class="shrink-0 px-3 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                    required
                  >
                    <option
                      v-for="option in nomorTemplateOptions"
                      :key="option.value"
                      :value="option.value"
                    >
                      {{ option.label }}
                    </option>
                  </select>
                  <input
                    type="text"
                    :value="numberingLoading ? 'Memuat...' : nomorPreview"
                    disabled
                    aria-label="No. TOR/Kas Bon/Permintaan otomatis"
                    class="min-w-0 flex-1 px-4 py-2.5 bg-gray-100 border border-gray-300 rounded-sm font-mono text-gray-600 cursor-not-allowed focus:outline-none"
                  />
                </div>
              </div>
              <div class="space-y-2">
                <label class="block text-sm font-bold text-gray-700"
                  >Tgl. TOR/Kas Bon/Permintaan <span class="text-rose-500">*</span></label
                >
                <input
                  type="date"
                  v-model="form.tanggalTorKasBonPermintaan"
                  :min="startOfYear"
                  :max="today"
                  class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                  required
                />
              </div>
              <div class="space-y-2">
                <label class="block text-sm font-bold text-gray-700"
                  >Kode Budget/COA <span class="text-rose-500">*</span></label
                >
                <input
                  type="text"
                  :value="numberingLoading ? 'Memuat...' : form.kodeBudgetCoa || '-'"
                  disabled
                  aria-label="Kode Budget/COA otomatis"
                  class="w-full px-4 py-2.5 bg-gray-100 border border-gray-300 rounded-sm text-gray-600 cursor-not-allowed focus:outline-none"
                />
                <p v-if="numberingError" class="text-xs font-medium text-rose-600">
                  {{ numberingError }}
                </p>
                <p v-else-if="!numberingLoading && !form.kodeBudgetCoa" class="text-xs font-medium text-rose-600">
                  Anggaran unit Anda untuk tahun {{ numbering?.tahun || currentYear }} belum ditetapkan
                  oleh Kepala Biro 2. Pengajuan belum dapat dikirim.
                </p>
              </div>
              <div class="space-y-2">
                <label class="block text-sm font-bold text-gray-700"
                  >Nama Kegiatan <span class="text-rose-500">*</span></label
                >
                <input
                  type="text"
                  v-model="form.namaKegiatan"
                  placeholder="Contoh: Pengadaan perangkat laboratorium"
                  class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                  required
                />
              </div>
              <div class="space-y-2">
                <label class="block text-sm font-bold text-gray-700"
                  >Tgl. Dibutuhkan <span class="text-rose-500">*</span></label
                >
                <input
                  type="date"
                  v-model="form.tanggalDibutuhkan"
                  :min="form.tanggalTorKasBonPermintaan"
                  class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                  required
                />
              </div>
              <div class="space-y-2 md:col-span-2">
                <label class="block text-sm font-bold text-gray-700"
                  >Tujuan Pengiriman <span class="text-rose-500">*</span></label
                >
                <input
                  type="text"
                  v-model="form.tujuanPengiriman"
                  placeholder="Contoh: Gedung Agape Lantai 3, Ruang FTI"
                  class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                  required
                />
              </div>
            </div>
          </div>

          <!-- Step 2: Alasan Pengadaan & Bukti Kerusakan -->
          <div v-show="currentStep === 2" class="space-y-6 animate-fade-in">
            <div class="space-y-2">
              <label class="block text-sm font-bold text-gray-700"
                >Alasan Pengadaan <span class="text-rose-500">*</span></label
              >
              <select
                v-model="form.alasan"
                class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                required
              >
                <option value="" disabled>Pilih alasan</option>
                <option value="Barang baru">Barang baru</option>
                <option value="Penambahan kebutuhan">Penambahan kebutuhan</option>
                <option value="Penggantian barang rusak">Penggantian barang rusak</option>
                <option value="Kebutuhan kegiatan">Kebutuhan kegiatan</option>
                <option value="Lainnya">Lainnya</option>
              </select>
            </div>

            <!-- Conditional Fields for Barang Rusak -->
            <div
              v-if="form.alasan === 'Penggantian barang rusak'"
              class="bg-rose-50/50 p-5 rounded-sm border border-rose-100 space-y-5"
            >
              <h3
                class="text-xs font-bold text-rose-800 uppercase tracking-widest border-b border-rose-200 pb-2"
              >
                Detail Kerusakan Barang
              </h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-2">
                  <label class="block text-sm font-bold text-gray-700"
                    >Nama Barang Rusak <span class="text-rose-500">*</span></label
                  >
                  <input
                    type="text"
                    v-model="form.barangRusak.nama"
                    placeholder="Contoh: Monitor Dell 24 inc"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 outline-none transition-all"
                    :required="form.alasan === 'Penggantian barang rusak'"
                  />
                </div>
                <div class="space-y-2">
                  <label class="block text-sm font-bold text-gray-700"
                    >Tanggal Ditemukan Kerusakan <span class="text-rose-500">*</span></label
                  >
                  <input
                    type="date"
                    v-model="form.barangRusak.tanggal"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 outline-none transition-all"
                    :required="form.alasan === 'Penggantian barang rusak'"
                  />
                </div>
                <div class="space-y-2 md:col-span-2">
                  <label class="block text-sm font-bold text-gray-700"
                    >Lokasi Barang Rusak <span class="text-rose-500">*</span></label
                  >
                  <input
                    type="text"
                    v-model="form.barangRusak.lokasi"
                    placeholder="Contoh: Gedung Agape Lantai 3, Unit Fakultas Teknologi Informasi"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 outline-none transition-all"
                    :required="form.alasan === 'Penggantian barang rusak'"
                  />
                </div>
                <div class="space-y-2 md:col-span-2">
                  <label class="block text-sm font-bold text-gray-700"
                    >Deskripsi Kerusakan <span class="text-rose-500">*</span></label
                  >
                  <textarea
                    v-model="form.barangRusak.deskripsi"
                    rows="3"
                    placeholder="Jelaskan kondisi kerusakan secara singkat..."
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 outline-none transition-all resize-none"
                    :required="form.alasan === 'Penggantian barang rusak'"
                  ></textarea>
                </div>
                <div class="space-y-2 md:col-span-2">
                  <label class="block text-sm font-bold text-gray-700"
                    >Upload Foto Barang Rusak <span class="text-rose-500">*</span></label
                  >
                  <div
                    class="border-2 border-dashed border-gray-300 rounded-sm p-6 text-center bg-white hover:bg-gray-50 transition-colors cursor-pointer"
                    @click="$refs.fileInput.click()"
                  >
                    <input
                      type="file"
                      ref="fileInput"
                      class="hidden"
                      accept="image/jpeg, image/png, image/jpg"
                      @change="handleFileUpload"
                      :required="
                        form.alasan === 'Penggantian barang rusak' && !photoPreview && !isRevision
                      "
                    />
                    <div v-if="!photoPreview" class="flex flex-col items-center">
                      <svg
                        class="w-10 h-10 text-gray-400 mb-2"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                      >
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="1.5"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                        />
                      </svg>
                      <p class="text-sm text-gray-600 font-bold">Klik untuk upload foto</p>
                      <p class="text-xs text-gray-400 mt-1">JPG, JPEG, PNG (Maks. 5MB)</p>
                    </div>
                    <div v-else class="relative inline-block">
                      <img
                        :src="photoPreview"
                        alt="Preview"
                        class="max-h-40 rounded-sm shadow-sm border border-gray-200"
                      />
                      <button
                        @click.stop="removePhoto"
                        aria-label="Hapus foto barang"
                        type="button"
                        class="absolute -top-2 -right-2 app-icon-button app-icon-button--danger"
                      >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                          />
                        </svg>
                      </button>
                    </div>
                  </div>
                  <p class="text-[11px] text-gray-500 italic mt-1">
                    Lampirkan foto barang yang mengalami kerusakan sebagai bukti pendukung
                    pengajuan.
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Step 3: Detail Barang -->
          <div v-show="currentStep === 3" class="space-y-6 animate-fade-in">
            <div
              v-for="(item, index) in form.items"
              :key="index"
              class="bg-gray-50 p-5 rounded-sm border border-gray-200 relative"
            >
              <h3
                class="text-xs font-bold text-gray-800 uppercase tracking-widest border-b border-gray-200 pb-2 mb-4"
              >
                Barang #{{ index + 1 }}
              </h3>

              <button
                v-if="form.items.length > 1"
                @click="removeItem(index)"
                :aria-label="`Hapus barang ${index + 1}`"
                type="button"
                class="absolute top-4 right-4 app-icon-button app-icon-button--danger"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                  />
                </svg>
              </button>

              <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="space-y-2 md:col-span-4">
                  <label class="block text-sm font-bold text-gray-700"
                    >Nama Barang <span class="text-rose-500">*</span></label
                  >
                  <input
                    type="text"
                    v-model="item.nama"
                    :list="routineItemListId"
                    autocomplete="off"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                    required
                    @input="applyRoutineItem(item, $event)"
                    @change="applyRoutineItem(item, $event)"
                  />
                </div>
                <div class="space-y-2 md:col-span-2">
                  <label class="block text-sm font-bold text-gray-700"
                    >Jumlah <span class="text-rose-500">*</span></label
                  >
                  <input
                    type="number"
                    min="1"
                    max="1000000"
                    step="1"
                    v-model.number="item.jumlah"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                    required
                    @input="sanitizePositiveInteger(item, 'jumlah', maxItemQuantity)"
                  />
                </div>
                <div class="space-y-2 md:col-span-2">
                  <label class="block text-sm font-bold text-gray-700"
                    >Satuan <span class="text-rose-500">*</span></label
                  >
                  <select
                    v-model="item.satuan"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                    required
                  >
                    <option value="Unit">Unit</option>
                    <option value="Buah">Buah</option>
                    <option value="Set">Set</option>
                    <option value="Paket">Paket</option>
                    <option value="Rim">Rim</option>
                  </select>
                </div>
                <div class="space-y-2 md:col-span-4">
                  <label class="block text-sm font-bold text-gray-700"
                    >Kategori Barang <span class="text-rose-500">*</span></label
                  >
                  <select
                    v-model="item.kategoriBarang"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                    required
                  >
                    <option value="" disabled>Pilih kategori barang</option>
                    <option value="peralatan">Peralatan</option>
                    <option value="perabotan">Perabotan</option>
                    <option value="alat_tulis_kantor">Alat Tulis Kantor</option>
                  </select>
                </div>
                <div class="space-y-2 md:col-span-12">
                  <label class="block text-sm font-bold text-gray-700"
                    >Spesifikasi Detail <span class="text-rose-500">*</span></label
                  >
                  <textarea
                    v-model="item.spesifikasi"
                    rows="2"
                    placeholder="Merk, Tipe, Ukuran, Warna, dll..."
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all resize-none"
                    required
                  ></textarea>
                </div>
                <div class="space-y-2 md:col-span-6">
                  <label class="block text-sm font-bold text-gray-700"
                    >Unit Desc. / Merek <span class="text-rose-500">*</span></label
                  >
                  <input
                    type="text"
                    v-model="item.unitDesc"
                    placeholder="Contoh: Acer, Panasonic, Epson"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                    required
                  />
                </div>
                <div class="space-y-2 md:col-span-6">
                  <label class="block text-sm font-bold text-gray-700"
                    >Vendor Rekomendasi User <span class="text-rose-500">*</span></label
                  >
                  <select
                    v-model="item.vendorSelection"
                    required
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                    @change="syncVendorRecommendation(item)"
                  >
                    <option value="" disabled>
                      {{ supplierOptionsLoading ? 'Memuat data supplier...' : 'Pilih vendor rekomendasi' }}
                    </option>
                    <option
                      v-for="supplier in supplierOptions"
                      :key="supplier.supplier_id"
                      :value="String(supplier.supplier_id)"
                    >
                      {{ supplier.supplier_name }}{{ supplier.jenis_barang ? ` — ${supplier.jenis_barang}` : '' }}
                    </option>
                    <option :value="otherVendorOption">Lainnya</option>
                  </select>
                  <p v-if="supplierOptionsError" class="text-xs text-amber-700">
                    Daftar supplier belum dapat dimuat. Pilih Lainnya untuk mengisi vendor secara manual.
                  </p>
                </div>
                <div v-if="item.vendorSelection === otherVendorOption" class="space-y-2 md:col-span-6">
                  <label class="block text-sm font-bold text-gray-700"
                    >Nama Vendor Lainnya <span class="text-rose-500">*</span></label
                  >
                  <input
                    type="text"
                    v-model.trim="item.vendorRekomendasiUser"
                    required
                    maxlength="255"
                    placeholder="Masukkan nama vendor"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                  />
                </div>
                <div class="space-y-2 md:col-span-6">
                  <label class="block text-sm font-bold text-gray-700"
                    >Estimasi Harga Satuan (Rp) <span class="text-rose-500">*</span></label
                  >
                  <CurrencyIntegerInput
                    v-model="item.harga"
                    :min="1"
                    :max="maxUnitPrice"
                    placeholder=""
                    required
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                  />
                </div>
                <div class="space-y-2 md:col-span-6">
                  <label class="block text-sm font-bold text-gray-700"
                    >Catatan Barang (Opsional)</label
                  >
                  <input
                    type="text"
                    v-model="item.catatan"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all"
                  />
                </div>
              </div>
            </div>

            <button
              type="button"
              @click="addItem"
              class="w-full app-button app-button--secondary"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 4v16m8-8H4"
                />
              </svg>
              Tambah Barang Lain
            </button>

            <div
              class="bg-indigo-50 p-4 rounded-sm border border-indigo-100 flex justify-between items-center"
            >
              <div>
                <p class="text-xs text-indigo-600 font-semibold uppercase tracking-wider">
                  Total Item
                </p>
                <p class="text-xl font-bold text-indigo-900">{{ form.items.length }} Macam</p>
              </div>
              <div class="text-right">
                <p class="text-xs text-indigo-600 font-semibold uppercase tracking-wider">
                  Estimasi Total Harga
                </p>
                <p class="text-xl font-bold text-indigo-900">
                  Rp {{ calculateTotal().toLocaleString('id-ID') }}
                </p>
              </div>
            </div>
          </div>

          <!-- Step 4: Lampiran & Catatan -->
          <div v-show="currentStep === 4" class="space-y-6 animate-fade-in">
            <div class="space-y-2">
              <label class="block text-sm font-bold text-gray-700"
                >Lampiran Tambahan (Opsional)</label
              >
              <div
                class="border border-gray-300 rounded-sm px-4 py-3 bg-white flex items-center gap-3 app-card"
              >
                <input
                  ref="attachmentInput"
                  type="file"
                  accept=".pdf,.doc,.docx,.zip"
                  @change="handleAttachmentUpload"
                  class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-sm file:border-0 file:text-sm file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200"
                />
              </div>
              <p class="text-[11px] text-gray-500">
                Proposal pendukung, surat kebutuhan, atau dokumen lain (.pdf, .doc, .zip)
              </p>
            </div>

            <div class="space-y-2">
              <label class="block text-sm font-bold text-gray-700"
                >Catatan Tambahan Pengajuan (Opsional)</label
              >
              <textarea
                v-model="form.catatanUmum"
                rows="4"
                placeholder="Tuliskan catatan tambahan jika diperlukan..."
                class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-sm text-gray-800 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all resize-none"
              ></textarea>
            </div>
          </div>

          <!-- Step 5: Review -->
          <div v-show="currentStep === 5" class="space-y-6 animate-fade-in">
            <div class="bg-gray-50 p-5 md:p-6 rounded-sm border border-gray-200">
              <h3
                class="font-bold text-gray-800 uppercase tracking-widest text-sm border-b border-gray-200 pb-3 mb-4"
              >
                Ringkasan Pengajuan
              </h3>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-6">
                <div>
                  <p class="text-[10px] text-gray-500 font-bold uppercase tracking-widest">
                    Unit Pemohon
                  </p>
                  <p class="font-semibold text-gray-800 text-sm">{{ form.unit }}</p>
                </div>
                <div>
                  <p class="text-[10px] text-gray-500 font-bold uppercase tracking-widest">
                    Alasan Pengadaan
                  </p>
                  <p class="font-semibold text-gray-800 text-sm">{{ form.alasan || '-' }}</p>
                </div>
              </div>

              <div class="mt-4 pt-4 border-t border-gray-200">
                <p class="text-[10px] text-gray-500 font-bold uppercase tracking-widest mb-3">
                  Data Surat Permintaan Pembelian
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                  <div>
                    <span class="text-gray-500">No. TOR/Kas Bon/Permintaan:</span>
                    <span class="font-medium text-gray-800">{{ nomorPreview }}</span>
                  </div>
                  <div>
                    <span class="text-gray-500">Tgl. TOR/Kas Bon/Permintaan:</span>
                    <span class="font-medium text-gray-800">{{
                      form.tanggalTorKasBonPermintaan || '-'
                    }}</span>
                  </div>
                  <div>
                    <span class="text-gray-500">Kode Budget/COA:</span>
                    <span class="font-medium text-gray-800">{{ form.kodeBudgetCoa || '-' }}</span>
                  </div>
                  <div>
                    <span class="text-gray-500">Nama Kegiatan:</span>
                    <span class="font-medium text-gray-800">{{ form.namaKegiatan || '-' }}</span>
                  </div>
                  <div>
                    <span class="text-gray-500">Tgl. Dibutuhkan:</span>
                    <span class="font-medium text-gray-800">{{
                      form.tanggalDibutuhkan || '-'
                    }}</span>
                  </div>
                  <div class="md:col-span-2">
                    <span class="text-gray-500">Tujuan Pengiriman:</span>
                    <span class="font-medium text-gray-800">{{
                      form.tujuanPengiriman || '-'
                    }}</span>
                  </div>
                </div>
              </div>

              <!-- Bukti Kerusakan Summary -->
              <div
                v-if="form.alasan === 'Penggantian barang rusak'"
                class="mt-4 pt-4 border-t border-gray-200"
              >
                <p class="text-[10px] text-rose-600 font-bold mb-2 uppercase tracking-widest">
                  Detail Barang Rusak
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                  <div>
                    <span class="text-gray-500">Barang:</span>
                    <span class="font-medium text-gray-800">{{ form.barangRusak.nama }}</span>
                  </div>
                  <div>
                    <span class="text-gray-500">Tgl Rusak:</span>
                    <span class="font-medium text-gray-800">{{ form.barangRusak.tanggal }}</span>
                  </div>
                  <div class="md:col-span-2">
                    <span class="text-gray-500">Lokasi:</span>
                    <span class="font-medium text-gray-800">{{ form.barangRusak.lokasi }}</span>
                  </div>
                  <div class="md:col-span-2 text-gray-600 italic">
                    "{{ form.barangRusak.deskripsi }}"
                  </div>
                  <div class="md:col-span-2 mt-2">
                    <img
                      v-if="photoPreview"
                      :src="photoPreview"
                      class="h-20 rounded-sm border border-gray-200"
                    />
                  </div>
                </div>
              </div>

              <!-- Item Summary -->
              <div class="mt-6 pt-4 border-t border-gray-200">
                <div class="flex justify-between items-end mb-3">
                  <p class="text-sm font-bold text-gray-800 uppercase tracking-widest">
                    Daftar Barang ({{ form.items.length }})
                  </p>
                  <p class="text-sm font-bold text-[#2F6B3F]">
                    Total: Rp {{ calculateTotal().toLocaleString('id-ID') }}
                  </p>
                </div>
                <div class="space-y-3">
                  <div
                    v-for="(item, idx) in form.items"
                    :key="idx"
                    class="flex justify-between items-start bg-white p-3 rounded-sm border border-gray-200 app-card"
                  >
                    <div>
                      <p class="font-semibold text-gray-800 text-sm">{{ item.nama || '-' }}</p>
                      <p class="text-xs text-gray-500 mt-0.5">{{ item.spesifikasi || '-' }}</p>
                      <p class="text-xs text-gray-500 mt-0.5">
                        Unit Desc: {{ item.unitDesc || '-' }} · Vendor:
                        {{ item.vendorRekomendasiUser || '-' }}
                      </p>
                    </div>
                    <div class="text-right">
                      <p class="font-bold text-gray-800 text-sm">
                        {{ item.jumlah || 0 }} {{ item.satuan }}
                      </p>
                      <p class="text-[10px] text-gray-500 mt-0.5">
                        @ Rp {{ (item.harga || 0).toLocaleString('id-ID') }}
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div
              class="bg-amber-50 border border-amber-200 rounded-sm p-4 flex gap-3 text-amber-800"
            >
              <svg
                class="w-5 h-5 shrink-0 mt-0.5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                />
              </svg>
              <p v-if="isRevision" class="text-sm">
                Perubahan akan dikirim ulang ke antrean {{ revisionDestination }}.
                <template v-if="revisionDestination === 'Kepala Biro 2'">
                  Unit Logistik tidak perlu melakukan verifikasi ulang.
                </template>
              </p>
              <p v-else class="text-sm">
                Pastikan semua data di atas sudah benar. Pengajuan yang telah dikirim tidak dapat
                diubah kembali kecuali diminta revisi oleh Biro 2.
              </p>
            </div>
          </div>

          <!-- Bottom Action Buttons -->
          <div
            class="mt-8 pt-6 border-t border-gray-100 flex flex-col-reverse md:flex-row justify-between gap-4 sticky bottom-0 bg-white pb-4 pt-4 z-10 -mx-6 px-6 md:static md:mx-0 md:px-0 md:bg-transparent"
          >
            <button
              v-if="currentStep > 1"
              type="button"
              @click="currentStep--"
              class="w-full md:w-auto app-button app-button--secondary"
            >
              Kembali
            </button>
            <div v-else class="hidden md:block"></div>

            <div class="flex flex-col md:flex-row gap-3 w-full md:w-auto">
              <button
                v-if="currentStep < totalSteps"
                type="button"
                @click="nextStep"
                class="w-full md:w-auto app-button app-button--primary"
              >
                Selanjutnya
              </button>
              <button
                v-if="currentStep === totalSteps"
                type="submit"
                class="w-full md:w-auto app-button app-button--primary"
              >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"
                  />
                </svg>
                {{ isRevision ? 'Kirim Revisi' : 'Kirim Pengajuan' }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, reactive, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import { useAlert } from '../../composables/useAlert'
import { useKrtStore } from '../../stores/krt.store'
import { useSupplierStore } from '../../stores/supplier.store'
import { useUnitPemohonStore } from '../../stores/unitPemohon.store'
import { useRoutineItems } from '../../composables/useRoutineItems'
import CurrencyIntegerInput from '../../components/common/CurrencyIntegerInput.vue'
import { getJson } from '../../services/api'

const router = useRouter()
const route = useRoute()
const { showWarning, showSuccess, showError } = useAlert()
const krtStore = useKrtStore()
const supplierStore = useSupplierStore()
const unitPemohonStore = useUnitPemohonStore()
const { profile } = storeToRefs(unitPemohonStore)
const {
  options: supplierOptions,
  optionsLoading: supplierOptionsLoading,
  optionsError: supplierOptionsError,
} = storeToRefs(supplierStore)
const otherVendorOption = '__lainnya__'
const maxItemQuantity = 1_000_000
const maxUnitPrice = 999_999_999_999

const currentStep = ref(1)
const totalSteps = 5
const stepTitles = [
  'Informasi Dasar',
  'Alasan Pengadaan',
  'Detail Barang',
  'Lampiran Tambahan',
  'Review & Kirim',
]

const photoPreview = ref(null)
const fileInput = ref(null)
const attachmentInput = ref(null)
const additionalAttachment = ref(null)
const revisionRequestId = ref(null)
const revisionRequestCode = ref('')
const revisionNote = ref('')
const revisionDestination = ref('tahap approval terkait')
const revisionLoading = ref(false)
const isRevision = computed(() => revisionRequestId.value !== null)
const formatDateForInput = (date = new Date()) => {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}
const today = formatDateForInput()
// TOR dates are limited to the current budget year (see StoreProcurementRequest).
const startOfYear = `${new Date().getFullYear()}-01-01`

const nomorTemplateOptions = [
  { value: 'TOR', label: 'TOR' },
  { value: 'KAS', label: 'KAS (Kas Bon)' },
]
const currentYear = new Date().getFullYear()
const numbering = ref(null)
// Both start as loading so the fields show "Memuat..." until data arrives.
const numberingLoading = ref(true)
const unitLoading = ref(true)
const numberingError = ref('')

const form = reactive({
  unit: '',
  jenisNomor: 'TOR',
  // Existing number of a request under revision; new numbers are generated.
  nomorTorKasBonPermintaan: '',
  tanggalTorKasBonPermintaan: today,
  kodeBudgetCoa: '',
  namaKegiatan: '',
  tanggalDibutuhkan: '',
  tujuanPengiriman: '',
  alasan: '',
  barangRusak: {
    nama: '',
    tanggal: '',
    lokasi: '',
    deskripsi: '',
    foto: null,
  },
  items: [
    {
      nama: '',
      jumlah: 1,
      satuan: 'Unit',
      kategoriBarang: '',
      unitDesc: '',
      vendorSelection: '',
      vendorRekomendasiUser: '',
      spesifikasi: '',
      harga: 0,
      catatan: '',
    },
  ],
  catatanUmum: '',
})

const jenisNomorOf = (number) => {
  const jenis = String(number || '').split('/')[0].toUpperCase()

  return nomorTemplateOptions.some((option) => option.value === jenis) ? jenis : null
}

// A revised request keeps its number while the template, unit and year are
// unchanged (mirrors RequestNumberingService::assign on the backend).
const nomorPreview = computed(() => {
  const existing = form.nomorTorKasBonPermintaan
  const prefix = numbering.value
    ? `${form.jenisNomor}/${numbering.value.unit}/${numbering.value.tahun}/`
    : `${form.jenisNomor}/`

  if (isRevision.value && existing && existing.startsWith(prefix)) {
    return existing
  }

  return numbering.value?.nomor?.[form.jenisNomor] || '-'
})

const loadNumbering = async () => {
  numberingLoading.value = true
  numberingError.value = ''

  try {
    const response = await getJson('/api/v1/permohonan-pengadaan/penomoran-otomatis')
    numbering.value = response?.data || null
    // The budget code always follows the current unit budget, also on revision.
    form.kodeBudgetCoa = numbering.value?.kode_budget_coa || ''
  } catch (cause) {
    numbering.value = null
    numberingError.value =
      cause instanceof Error ? cause.message : 'Nomor otomatis dan kode budget gagal dimuat.'
  } finally {
    numberingLoading.value = false
  }
}

const vendorSelectionFor = (vendorName) => {
  const supplier = supplierOptions.value.find(
    (option) => option.supplier_name.toLocaleLowerCase() === String(vendorName).toLocaleLowerCase(),
  )

  return supplier ? String(supplier.supplier_id) : vendorName ? otherVendorOption : ''
}

const sanitizePositiveInteger = (item, field, maximum) => {
  if (item[field] === '') {
    return
  }

  const value = Number(item[field])

  if (!Number.isFinite(value)) {
    item[field] = ''
    return
  }

  item[field] = Math.min(Math.max(Math.trunc(value), 1), maximum)
}

const syncVendorRecommendation = (item) => {
  if (item.vendorSelection === otherVendorOption) {
    item.vendorRekomendasiUser = ''
    return
  }

  const supplier = supplierOptions.value.find(
    (option) => String(option.supplier_id) === item.vendorSelection,
  )
  item.vendorRekomendasiUser = supplier?.supplier_name || ''
}

// Saran barang rutin dari riwayat pengajuan + isian otomatis (lihat composables/useRoutineItems.ts).
const { routineItemListId, routineItems, fetchRoutineItems, applyRoutineItem } = useRoutineItems({
  otherVendorOption,
  maxUnitPrice,
  vendorSelectionFor,
  syncVendorRecommendation,
})

const routeIdentity = () => {
  const userId = String(route.query.user_id ?? '')
  const email = String(route.query.email ?? '')

  if (/^\d+$/.test(userId)) {
    return { user_id: Number(userId) }
  }

  return email ? { email } : undefined
}

onMounted(async () => {
  await Promise.all([
    unitPemohonStore.fetchDashboard(routeIdentity()),
    supplierStore.fetchOptions(),
    loadNumbering(),
    fetchRoutineItems(),
  ])

  if (profile.value) {
    form.unit = profile.value.unit
  }
  unitLoading.value = false

  await loadRevisionRequest()
})

const revisionIdFromRoute = () => {
  const queryValue = Array.isArray(route.query.revisi_id)
    ? route.query.revisi_id[0]
    : route.query.revisi_id
  const requestId = Number(queryValue)

  return Number.isInteger(requestId) && requestId > 0 ? requestId : null
}

const loadRevisionRequest = async () => {
  const requestId = revisionIdFromRoute()
  if (requestId === null) return

  revisionLoading.value = true

  try {
    const response = await getJson(`/api/v1/permohonan-pengadaan/${requestId}`)
    const request = response?.data

    if (!request || request.status_code !== 'revisi_unit_pemohon') {
      throw new Error('Permohonan ini tidak sedang menunggu revisi dari Unit Pemohon.')
    }

    if (request.can_revise === false) {
      throw new Error('Revisi hanya dapat dilakukan oleh akun pengaju permohonan ini.')
    }

    const details = Array.isArray(request.detail_barang) ? request.detail_barang : []
    if (details.length === 0) {
      throw new Error('Detail barang permohonan tidak tersedia untuk direvisi.')
    }

    revisionRequestId.value = request.permohonan_id
    revisionRequestCode.value = request.id || `PRM-${request.permohonan_id}`
    const revisionApproval = [...(request.approval || [])]
      .filter((approval) => String(approval.status || '').toLowerCase() === 'revisi')
      .sort((left, right) => Number(right.approval_id || 0) - Number(left.approval_id || 0))[0]
    revisionNote.value = revisionApproval?.catatan || ''
    revisionDestination.value = {
      verifikasi_biro_2: 'Unit Logistik',
      approval_kepala_biro_2: 'Kepala Biro 2',
      approval_wr2: 'Wakil Rektor 2',
    }[revisionApproval?.level_code] || 'tahap approval terkait'

    form.nomorTorKasBonPermintaan = request.nomor_tor_kas_bon_permintaan || ''
    form.jenisNomor = jenisNomorOf(request.nomor_tor_kas_bon_permintaan) || 'TOR'
    form.tanggalTorKasBonPermintaan = request.tanggal_tor_kas_bon_permintaan || today
    form.namaKegiatan = request.nama_kegiatan || ''
    form.tanggalDibutuhkan = request.tanggal_dibutuhkan || ''
    form.tujuanPengiriman = request.tujuan_pengiriman || ''
    form.alasan = request.alasan || ''
    form.catatanUmum = request.catatan || ''
    form.items.splice(
      0,
      form.items.length,
      ...details.map((detail) => ({
        nama: detail.nama_barang || '',
        jumlah: Number(detail.jumlah || 1),
        satuan: detail.satuan || 'Unit',
        kategoriBarang: detail.kategori_barang || '',
        unitDesc: detail.unit_desc || '',
        vendorSelection: vendorSelectionFor(detail.vendor_rekomendasi_user || ''),
        vendorRekomendasiUser: detail.vendor_rekomendasi_user || '',
        spesifikasi: detail.spesifikasi || '',
        harga: Number(detail.harga_satuan || 0),
        catatan: detail.catatan || '',
      })),
    )

    if (request.laporan_kerusakan) {
      form.barangRusak.nama = request.laporan_kerusakan.nama_barang || ''
      form.barangRusak.tanggal = request.laporan_kerusakan.tanggal || ''
      form.barangRusak.lokasi = request.laporan_kerusakan.lokasi || ''
      form.barangRusak.deskripsi = request.laporan_kerusakan.deskripsi || ''
    }
  } catch (cause) {
    const message = cause instanceof Error ? cause.message : 'Data revisi gagal dimuat.'
    await showError('Revisi Tidak Dapat Dibuka', message)
    await router.replace({ name: 'UnitPemohonStatusPengajuan' })
  } finally {
    revisionLoading.value = false
  }
}

const handleFileUpload = (event) => {
  const file = event.target.files[0]
  if (file) {
    if (file.size > 5 * 1024 * 1024) {
      showWarning('File Terlalu Besar', 'Ukuran file maksimal 5MB')
      return
    }
    form.barangRusak.foto = file
    const reader = new FileReader()
    reader.onload = (e) => {
      photoPreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const removePhoto = () => {
  photoPreview.value = null
  form.barangRusak.foto = null
  if (fileInput.value) fileInput.value.value = ''
}

const handleAttachmentUpload = async (event) => {
  const file = event.target.files?.[0]

  if (!file) {
    return
  }

  const allowedExtensions = ['pdf', 'doc', 'docx', 'zip']
  const extension = file.name.split('.').pop()?.toLowerCase()

  if (!extension || !allowedExtensions.includes(extension)) {
    await showWarning(
      'Format Lampiran Tidak Sesuai',
      'Lampiran hanya boleh berupa PDF, DOC, DOCX, atau ZIP.',
    )
    event.target.value = ''
    return
  }

  if (file.size > 10 * 1024 * 1024) {
    await showWarning('File Terlalu Besar', 'Ukuran lampiran maksimal 10MB.')
    event.target.value = ''
    return
  }

  additionalAttachment.value = file
}

const addItem = () => {
  form.items.push({
    nama: '',
    jumlah: 1,
    satuan: 'Unit',
    kategoriBarang: '',
    unitDesc: '',
    vendorSelection: '',
    vendorRekomendasiUser: '',
    spesifikasi: '',
    harga: 0,
    catatan: '',
  })
}

const removeItem = (index) => {
  if (form.items.length > 1) {
    form.items.splice(index, 1)
  }
}

const calculateTotal = () => {
  return form.items.reduce(
    (total, item) => total
      + Math.max(Number(item.jumlah) || 0, 0) * Math.max(Number(item.harga) || 0, 0),
    0,
  )
}

// Early feedback only; the backend enforces the same limit on submit.
const ensureWithinBudget = async () => {
  const remaining = numbering.value?.anggaran?.sisa_anggaran
  const total = calculateTotal()

  if (typeof remaining !== 'number' || total <= remaining) {
    return true
  }

  await showWarning(
    'Melebihi Sisa Anggaran',
    `Estimasi pengajuan Rp ${total.toLocaleString('id-ID')} melebihi sisa anggaran unit tahun ${numbering.value.anggaran.tahun_anggaran} sebesar Rp ${remaining.toLocaleString('id-ID')}.`,
  )
  return false
}

const validateStep = async () => {
  // Basic validation before moving next
  if (currentStep.value === 1) {
    if (!form.kodeBudgetCoa) {
      await showWarning(
        'Kode Budget Belum Tersedia',
        numberingError.value ||
          `Anggaran unit Anda untuk tahun ${numbering.value?.tahun || currentYear} belum ditetapkan oleh Kepala Biro 2. Hubungi Kepala Biro 2 sebelum mengajukan pengadaan.`,
      )
      return false
    }
    if (
      !form.jenisNomor ||
      !form.tanggalTorKasBonPermintaan ||
      !form.namaKegiatan ||
      !form.tanggalDibutuhkan ||
      !form.tujuanPengiriman
    ) {
      await showWarning(
        'Data Tidak Lengkap',
        'Harap lengkapi semua bidang yang wajib diisi pada langkah ini.',
      )
      return false
    }
    if (form.tanggalTorKasBonPermintaan > today) {
      await showWarning(
        'Tanggal Tidak Sesuai',
        'Tanggal TOR/Kas Bon/Permintaan tidak boleh melebihi hari ini.',
      )
      return false
    }
    if (form.tanggalTorKasBonPermintaan < startOfYear) {
      await showWarning(
        'Tanggal Tidak Sesuai',
        `Tanggal TOR/Kas Bon/Permintaan harus berada di tahun anggaran berjalan (${currentYear}).`,
      )
      return false
    }
    if (form.tanggalDibutuhkan < form.tanggalTorKasBonPermintaan) {
      await showWarning(
        'Tanggal Tidak Sesuai',
        'Tanggal dibutuhkan tidak boleh sebelum tanggal surat/TOR.',
      )
      return false
    }
  } else if (currentStep.value === 2) {
    if (!form.alasan) {
      await showWarning('Data Tidak Lengkap', 'Harap pilih alasan pengadaan.')
      return false
    }
    if (form.alasan === 'Penggantian barang rusak' && !isRevision.value) {
      if (
        !form.barangRusak.nama ||
        !form.barangRusak.tanggal ||
        !form.barangRusak.lokasi ||
        !form.barangRusak.deskripsi ||
        !photoPreview.value
      ) {
        await showWarning(
          'Data Tidak Lengkap',
          'Harap lengkapi semua detail kerusakan barang beserta fotonya.',
        )
        return false
      }
    }
  } else if (currentStep.value === 3) {
    for (let i = 0; i < form.items.length; i++) {
      if (
        !form.items[i].nama ||
        !form.items[i].jumlah ||
        !form.items[i].satuan ||
        !form.items[i].kategoriBarang ||
        !form.items[i].unitDesc ||
        !form.items[i].vendorSelection ||
        !form.items[i].vendorRekomendasiUser ||
        !form.items[i].spesifikasi ||
        Number(form.items[i].harga) < 1
      ) {
        await showWarning('Data Tidak Lengkap', `Harap lengkapi informasi Barang #${i + 1}`)
        return false
      }
    }
    if (!(await ensureWithinBudget())) return false
  } else if (currentStep.value === totalSteps) {
    if (!(await ensureWithinBudget())) return false
  }
  return true
}

const nextStep = async () => {
  if ((await validateStep()) && currentStep.value < totalSteps) {
    currentStep.value++
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
}

const submitForm = async () => {
  if (await validateStep()) {
    const payload = {
      user_id: profile.value?.user_id ?? undefined,
      jenis_nomor: form.jenisNomor,
      tanggal_tor_kas_bon_permintaan: form.tanggalTorKasBonPermintaan,
      nama_kegiatan: form.namaKegiatan,
      tanggal_dibutuhkan: form.tanggalDibutuhkan,
      tujuan_pengiriman: form.tujuanPengiriman,
      alasan: form.alasan,
      catatan: form.catatanUmum,
      lampiran_file: additionalAttachment.value,
      detail_barang: form.items.map((item) => ({
        nama_barang: item.nama,
        jumlah: Number(item.jumlah),
        satuan: item.satuan,
        kategori_barang: item.kategoriBarang,
        unit_desc: item.unitDesc,
        vendor_rekomendasi_user: item.vendorRekomendasiUser,
        spesifikasi: item.spesifikasi,
        harga_satuan: Number(item.harga),
        catatan: item.catatan,
      })),
    }
    const request = isRevision.value
      ? await unitPemohonStore.resubmitRevision(revisionRequestId.value, payload)
      : await unitPemohonStore.createRequest(payload)

    if (!request) {
      await showError(
        'Permohonan Gagal Dikirim',
        unitPemohonStore.error || 'Permohonan pengadaan belum dapat disimpan.',
      )
      return
    }

    if (form.alasan === 'Penggantian barang rusak' && !isRevision.value) {
      const report = await krtStore.createReport({
        user_id: request.user_id,
        permohonan_id: request.permohonan_id,
        unit_pelapor: form.unit,
        nama_barang: form.barangRusak.nama,
        lokasi: form.barangRusak.lokasi,
        deskripsi: form.barangRusak.deskripsi,
        tgl_lapor: form.barangRusak.tanggal,
        foto_file: form.barangRusak.foto,
      })

      if (!report) {
        await showError(
          'Laporan Belum Diteruskan',
          `Permohonan ${request.id} sudah tersimpan, tetapi laporan kerusakan belum dapat diteruskan ke KRT. ${krtStore.error || ''}`.trim(),
        )
        return
      }

      await showSuccess(
        'Laporan Diteruskan ke KRT',
        'Laporan kerusakan berhasil disimpan dan masuk ke antrean verifikasi Unit KRT.',
      )
    } else if (isRevision.value) {
      await showSuccess(
        'Revisi Berhasil Dikirim',
        `Permohonan ${request.id} sudah dikirim ke antrean ${request.pendingDi || revisionDestination.value}.`,
      )
    } else {
      await showSuccess(
        'Permohonan Berhasil Dikirim',
        `Permohonan ${request.id} berhasil dikirim ke antrean verifikasi Biro 2.`,
      )
    }

    router.push('/unit-pemohon/status-pengajuan')
  }
}
</script>

<style scoped>
.animate-fade-in {
  animation: fadeIn 0.3s ease-in-out;
}
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(5px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
