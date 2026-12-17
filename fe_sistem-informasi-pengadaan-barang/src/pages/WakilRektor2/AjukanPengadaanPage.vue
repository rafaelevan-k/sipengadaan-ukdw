<template>
  <div class="max-w-4xl space-y-6">
    <div
      class="border border-gray-200 bg-white p-6 shadow-sm"
      aria-labelledby="new-procurement-form-title"
    >
      <h2
        id="new-procurement-form-title"
        class="text-xs font-bold uppercase tracking-[0.2em] text-gray-800"
      >
        {{ isRevision ? 'Revisi Permohonan Pengadaan' : 'Formulir Pengadaan Baru' }}
      </h2>
      <p
        v-if="isRevision"
        class="mt-3 border-l-2 border-amber-400 bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-900"
      >
        Anda sedang memperbarui {{ revisionRequestCode || 'permohonan yang dikembalikan' }}.
        <template v-if="revisionNote"> Catatan revisi: {{ revisionNote }}</template>
      </p>

      <form class="mt-6 space-y-8" @submit.prevent="openConfirmModal">
        <!-- Saran nama barang dari riwayat pengajuan (tidak tampil di halaman, hanya sebagai saran saat mengetik) -->
        <datalist :id="routineItemListId">
          <option
            v-for="routineItem in routineItems"
            :key="routineItem.nama_barang"
            :value="routineItem.nama_barang"
          ></option>
        </datalist>
        <!-- Bagian 1: Informasi Pengajuan -->
        <section>
          <h3
            class="mb-4 border-b border-gray-200 pb-2 text-xs font-bold uppercase tracking-widest text-gray-800"
          >
            1. Identitas Pengaju
          </h3>

          <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                Unit Pemohon
              </label>
              <input
                type="text"
                disabled
                :value="requesterUnit"
                class="w-full cursor-not-allowed rounded border border-gray-200 bg-gray-100 px-3 py-2 text-xs font-semibold text-gray-600 focus:outline-none"
              />
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                No. TOR/Kas Bon/Permintaan <span class="text-rose-500">*</span>
              </label>
              <div class="flex gap-2">
                <select
                  v-model="form.jenisNomor"
                  name="jenis_nomor"
                  required
                  aria-label="Template nomor TOR/Kas Bon/Permintaan"
                  class="shrink-0 rounded border border-gray-200 bg-gray-50 px-2 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
                >
                  <option v-for="option in nomorTemplateOptions" :key="option.value" :value="option.value">
                    {{ option.label }}
                  </option>
                </select>
                <input
                  type="text"
                  disabled
                  :value="numberingLoading ? 'Memuat...' : nomorPreview"
                  aria-label="No. TOR/Kas Bon/Permintaan otomatis"
                  class="min-w-0 flex-1 cursor-not-allowed rounded border border-gray-200 bg-gray-100 px-3 py-2 font-mono text-xs font-semibold text-gray-600 focus:outline-none"
                />
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                Tgl. TOR/Kas Bon/Permintaan <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.tanggalTorKasBonPermintaan"
                type="date"
                required
                :min="startOfYear"
                :max="today"
                class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
              />
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                Kode Budget/COA <span class="text-rose-500">*</span>
              </label>
              <input
                type="text"
                disabled
                :value="numberingLoading ? 'Memuat...' : form.kodeBudgetCoa || '-'"
                aria-label="Kode Budget/COA otomatis"
                class="w-full cursor-not-allowed rounded border border-gray-200 bg-gray-100 px-3 py-2 text-xs font-semibold text-gray-600 focus:outline-none"
              />
              <p v-if="numberingError" class="mt-1 text-xs font-medium text-rose-600">
                {{ numberingError }}
              </p>
              <p v-else-if="!numberingLoading && !form.kodeBudgetCoa" class="mt-1 text-xs font-medium text-rose-600">
                Anggaran Wakil Rektor 2 untuk tahun {{ numbering?.tahun || currentYear }} belum ditetapkan
                oleh Kepala Biro 2. Pengajuan belum dapat dikirim.
              </p>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                Nama Kegiatan <span class="text-rose-500">*</span>
              </label>
              <input
                v-model.trim="form.namaKegiatan"
                type="text"
                required
                maxlength="255"
                placeholder="Contoh: Pengadaan perangkat rapat kerja"
                class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
              />
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                Tgl. Dibutuhkan <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.tanggalDibutuhkan"
                type="date"
                required
                :min="form.tanggalTorKasBonPermintaan"
                class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
              />
            </div>

            <div class="md:col-span-2">
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                Tujuan Pengiriman <span class="text-rose-500">*</span>
              </label>
              <input
                v-model.trim="form.tujuanPengiriman"
                type="text"
                required
                maxlength="255"
                placeholder="Contoh: Gedung Agape Lantai 3, Ruang WR2"
                class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
              />
            </div>
          </div>
        </section>

        <!-- Bagian 2: Alasan Pengadaan -->
        <section>
          <h3
            class="mb-4 border-b border-gray-200 pb-2 text-xs font-bold uppercase tracking-widest text-gray-800"
          >
            2. Detail Kebutuhan
          </h3>

          <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
              Alasan Pengadaan <span class="text-rose-500">*</span>
            </label>
            <select
              v-model="form.alasan"
              required
              class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
            >
              <option value="" disabled>Pilih alasan pengadaan</option>
              <option value="Barang baru">Barang baru</option>
              <option value="Penambahan kebutuhan">Penambahan kebutuhan</option>
              <option value="Penggantian barang rusak">Penggantian barang rusak</option>
              <option value="Kebutuhan kegiatan">Kebutuhan kegiatan</option>
              <option value="Lainnya">Lainnya</option>
            </select>
          </div>

          <div
            v-if="form.alasan === damageReason"
            class="mt-4 space-y-4 border border-rose-100 bg-rose-50/50 p-4"
          >
            <div class="flex items-start gap-2 border-b border-rose-200 pb-3">
              <svg
                class="mt-0.5 h-4 w-4 shrink-0 text-rose-600"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
              </svg>
              <div>
                <h4 class="text-xs font-bold uppercase tracking-widest text-rose-800">
                  Detail Kerusakan Barang
                </h4>
                <p class="mt-1 text-xs leading-relaxed text-rose-700">
                  Data ini akan diteruskan ke Unit KRT untuk verifikasi sebelum pengajuan dapat diputuskan.
                </p>
              </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                  Nama Barang Rusak <span class="text-rose-500">*</span>
                </label>
                <input
                  v-model.trim="form.barangRusak.nama"
                  type="text"
                  :required="form.alasan === damageReason"
                  placeholder="Contoh: Monitor Dell 24 inci"
                  class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-rose-500"
                />
              </div>

              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                  Tanggal Ditemukan Kerusakan <span class="text-rose-500">*</span>
                </label>
                <input
                  v-model="form.barangRusak.tanggal"
                  type="date"
                  :max="today"
                  :required="form.alasan === damageReason"
                  class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-rose-500"
                />
              </div>

              <div class="md:col-span-2">
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                  Lokasi Barang Rusak <span class="text-rose-500">*</span>
                </label>
                <input
                  v-model.trim="form.barangRusak.lokasi"
                  type="text"
                  :required="form.alasan === damageReason"
                  placeholder="Contoh: Gedung Agape Lantai 3, Ruang Rapat"
                  class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-rose-500"
                />
              </div>

              <div class="md:col-span-2">
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                  Deskripsi Kerusakan <span class="text-rose-500">*</span>
                </label>
                <textarea
                  v-model.trim="form.barangRusak.deskripsi"
                  rows="3"
                  :required="form.alasan === damageReason"
                  placeholder="Jelaskan kondisi kerusakan secara singkat..."
                  class="w-full resize-none rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-rose-500"
                ></textarea>
              </div>

              <div class="md:col-span-2">
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                  Upload Foto Barang Rusak <span class="text-rose-500">*</span>
                </label>
                <div class="flex flex-col gap-2 rounded border border-dashed border-rose-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between">
                  <input
                    ref="damagePhotoInput"
                    type="file"
                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                    class="w-full text-xs text-gray-500 file:mr-3 file:border-0 file:bg-rose-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-rose-700 hover:file:bg-rose-100 sm:w-auto"
                    @change="handleDamagePhotoUpload"
                  />
                  <div v-if="damagePhotoName" class="flex items-center gap-2 text-xs text-gray-600">
                    <span class="max-w-[220px] truncate">{{ damagePhotoName }}</span>
                    <button
                      type="button"
                      class="font-bold text-rose-600 hover:text-rose-800"
                      @click="removeDamagePhoto"
                    >
                      Hapus
                    </button>
                  </div>
                </div>
                <p class="mt-1.5 text-[11px] text-gray-500">JPG, JPEG, atau PNG dengan ukuran maksimal 5 MB.</p>
              </div>
            </div>
          </div>
        </section>

        <!-- Bagian 3: Daftar Barang -->
        <section>
          <div class="mb-4 flex items-end justify-between border-b border-gray-200 pb-2">
            <h3 class="text-xs font-bold uppercase tracking-widest text-gray-800">3. Daftar Barang</h3>
            <button
              type="button"
              class="flex items-center gap-1 text-xs font-bold text-[#2F6B3F] hover:underline"
              @click="addItem"
            >
              <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
              Tambah Barang
            </button>
          </div>

          <div class="space-y-4">
            <article
              v-for="(item, index) in form.items"
              :key="index"
              class="relative border border-gray-200 bg-gray-50 p-4"
            >
              <div class="mb-4 flex items-center justify-between border-b border-gray-200 pb-2">
                <h4 class="text-xs font-bold uppercase tracking-widest text-gray-700">Barang #{{ index + 1 }}</h4>
                <button
                  v-if="form.items.length > 1"
                  type="button"
                  class="text-xs font-bold text-rose-600 hover:text-rose-800"
                  @click="removeItem(index)"
                >
                  Hapus
                </button>
              </div>

              <div class="grid grid-cols-1 gap-4 md:grid-cols-6">
                <div class="md:col-span-2">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Nama Barang <span class="text-rose-500">*</span>
                  </label>
                  <input
                    v-model.trim="item.nama"
                    type="text"
                    required
                    maxlength="255"
                    placeholder="Contoh: Laptop Asus Zenbook"
                    :list="routineItemListId"
                    autocomplete="off"
                    @input="applyRoutineItem(item, $event)"
                    @change="applyRoutineItem(item, $event)"
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                  />
                </div>

                <div class="md:col-span-1">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Jumlah <span class="text-rose-500">*</span>
                  </label>
                  <input
                    v-model.number="item.jumlah"
                    type="number"
                    min="1"
                    max="1000000"
                    step="1"
                    required
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                    @input="sanitizePositiveInteger(item, 'jumlah', maxItemQuantity)"
                  />
                </div>

                <div class="md:col-span-1">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Satuan <span class="text-rose-500">*</span>
                  </label>
                  <select
                    v-model="item.satuan"
                    required
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                  >
                    <option value="Unit">Unit</option>
                    <option value="Buah">Buah</option>
                    <option value="Set">Set</option>
                    <option value="Paket">Paket</option>
                    <option value="Rim">Rim</option>
                  </select>
                </div>

                <div class="md:col-span-2">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Kategori Barang <span class="text-rose-500">*</span>
                  </label>
                  <select
                    v-model="item.kategoriBarang"
                    required
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                  >
                    <option value="" disabled>Pilih kategori barang</option>
                    <option value="peralatan">Peralatan</option>
                    <option value="perabotan">Perabotan</option>
                    <option value="alat_tulis_kantor">Alat Tulis Kantor</option>
                  </select>
                </div>

                <div class="md:col-span-6">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Spesifikasi Detail <span class="text-rose-500">*</span>
                  </label>
                  <textarea
                    v-model.trim="item.spesifikasi"
                    rows="2"
                    required
                    maxlength="5000"
                    placeholder="Merk, tipe, ukuran, warna, atau spesifikasi lainnya..."
                    class="w-full resize-none rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                  ></textarea>
                </div>

                <div class="md:col-span-3">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Unit Desc. / Merek <span class="text-rose-500">*</span>
                  </label>
                  <input
                    v-model.trim="item.unitDesc"
                    type="text"
                    required
                    maxlength="255"
                    placeholder="Contoh: Acer, Panasonic, Epson"
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                  />
                </div>

                <div class="md:col-span-3">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Vendor Rekomendasi User <span class="text-rose-500">*</span>
                  </label>
                  <select
                    v-model="item.vendorSelection"
                    required
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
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
                  <p v-if="supplierOptionsError" class="mt-1 text-[11px] text-amber-700">
                    Daftar supplier belum dapat dimuat. Pilih Lainnya untuk mengisi vendor secara manual.
                  </p>
                </div>

                <div v-if="item.vendorSelection === otherVendorOption" class="md:col-span-3">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Nama Vendor Lainnya <span class="text-rose-500">*</span>
                  </label>
                  <input
                    v-model.trim="item.vendorRekomendasiUser"
                    type="text"
                    required
                    maxlength="255"
                    placeholder="Masukkan nama vendor"
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                  />
                </div>

                <div class="md:col-span-3">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Estimasi Harga Satuan (Rp) <span class="text-rose-500">*</span>
                  </label>
                  <CurrencyIntegerInput
                    v-model="item.harga"
                    :min="1"
                    :max="maxUnitPrice"
                    placeholder=""
                    required
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                  />
                </div>

                <div class="md:col-span-3">
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                    Catatan Barang
                  </label>
                  <input
                    v-model.trim="item.catatan"
                    type="text"
                    maxlength="1000"
                    placeholder="Opsional"
                    class="w-full rounded border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 outline-none focus:border-[#2F6B3F]"
                  />
                </div>
              </div>
            </article>

            <div class="flex items-center justify-between border border-gray-200 bg-gray-50 px-4 py-3 text-xs">
              <div>
                <p class="font-bold uppercase tracking-widest text-gray-500">Total Item</p>
                <p class="mt-1 text-sm font-semibold text-gray-800">{{ form.items.length }} jenis barang</p>
              </div>
              <div class="text-right">
                <p class="font-bold uppercase tracking-widest text-gray-500">Estimasi Total</p>
                <p class="mt-1 text-sm font-semibold text-gray-800">{{ formatCurrency(totalEstimated) }}</p>
              </div>
            </div>
          </div>
        </section>

        <!-- Bagian 4: Lampiran dan Catatan -->
        <section>
          <h3
            class="mb-4 border-b border-gray-200 pb-2 text-xs font-bold uppercase tracking-widest text-gray-800"
          >
            4. Lampiran & Catatan
          </h3>

          <div class="space-y-4">
            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                Lampiran Tambahan
              </label>
              <input
                ref="attachmentInput"
                type="file"
                accept=".pdf,.doc,.docx,.zip,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip"
                class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs text-gray-500 outline-none file:mr-4 file:border-0 file:bg-gray-200 file:px-3 file:py-1 file:text-xs file:font-bold file:uppercase file:tracking-widest file:text-gray-700 hover:file:bg-gray-300"
                @change="handleAttachmentUpload"
              />
              <p class="mt-1.5 text-[11px] text-gray-500">
                Proposal pendukung, surat kebutuhan, atau dokumen lain: PDF, DOC, DOCX, atau ZIP (maks. 10 MB).
              </p>
              <p v-if="attachmentName" class="mt-1.5 text-xs text-[#2F6B3F]">{{ attachmentName }}</p>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-500">
                Catatan Tambahan Pengajuan
              </label>
              <textarea
                v-model.trim="form.catatanUmum"
                rows="3"
                maxlength="5000"
                placeholder="Tuliskan catatan tambahan jika diperlukan..."
                class="w-full resize-none rounded border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-800 outline-none transition-colors focus:border-[#2F6B3F] focus:bg-white"
              ></textarea>
            </div>
          </div>
        </section>

        <div class="flex justify-end gap-3 border-t border-gray-200 pt-6">
          <button
            type="button"
            class="border border-transparent px-5 py-2.5 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-100"
            @click="resetForm"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="revisionLoading"
            class="border border-[#2F6B3F] bg-[#2F6B3F] px-6 py-2.5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-60"
          >
            {{ revisionLoading ? 'Memuat revisi...' : (isRevision ? 'Tinjau & Kirim Revisi' : 'Tinjau & Kirim Permohonan') }}
          </button>
        </div>
      </form>
    </div>

    <div v-if="isConfirmOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="closeConfirmModal"></div>

      <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto border border-gray-200 bg-white shadow-xl">
        <div class="border-b border-gray-200 bg-gray-50 px-6 py-4">
          <h2 class="text-sm font-bold uppercase tracking-widest text-gray-800">
            {{ isRevision ? 'Konfirmasi Revisi Permohonan' : 'Konfirmasi Pengajuan Pengadaan' }}
          </h2>
        </div>

        <div class="space-y-4 p-6">
          <div class="flex gap-2 border border-amber-200 bg-amber-50 p-3">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <p class="text-sm leading-relaxed text-amber-800">
              {{
                isRevision
                  ? 'Setelah dikirim, revisi akan diteruskan kembali ke tahap approval yang meminta perbaikan.'
                  : 'Setelah dikirim, sistem membuat Surat Permintaan Pembelian dan meneruskan pengajuan ke alur verifikasi Unit Logistik lalu Kepala Biro 2.'
              }}
            </p>
          </div>

          <div class="border border-gray-200 bg-white p-4 text-xs">
            <div class="mb-4 grid grid-cols-1 gap-4 border-b border-gray-100 pb-4 sm:grid-cols-3">
              <div>
                <p class="text-xs font-bold uppercase tracking-widest text-gray-500">Unit</p>
                <p class="mt-1 font-semibold text-gray-800">{{ requesterUnit }}</p>
              </div>
              <div>
                <p class="text-xs font-bold uppercase tracking-widest text-gray-500">Total Barang</p>
                <p class="mt-1 font-semibold text-gray-800">{{ form.items.length }} jenis</p>
              </div>
              <div>
                <p class="text-xs font-bold uppercase tracking-widest text-gray-500">Estimasi Total</p>
                <p class="mt-1 font-semibold text-gray-800">{{ formatCurrency(totalEstimated) }}</p>
              </div>
            </div>

            <dl class="grid grid-cols-1 gap-x-6 gap-y-2 text-xs sm:grid-cols-2">
              <div>
                <dt class="font-bold uppercase tracking-widest text-gray-500">No. TOR/Kas Bon</dt>
                <dd class="mt-1 text-gray-800">{{ nomorPreview }}</dd>
              </div>
              <div>
                <dt class="font-bold uppercase tracking-widest text-gray-500">Kode Budget/COA</dt>
                <dd class="mt-1 text-gray-800">{{ form.kodeBudgetCoa || '-' }}</dd>
              </div>
              <div>
                <dt class="font-bold uppercase tracking-widest text-gray-500">Alasan</dt>
                <dd class="mt-1 text-gray-800">{{ form.alasan }}</dd>
              </div>
              <div class="sm:col-span-2">
                <dt class="font-bold uppercase tracking-widest text-gray-500">Nama Kegiatan</dt>
                <dd class="mt-1 text-gray-800">{{ form.namaKegiatan }}</dd>
              </div>
            </dl>

            <div class="mt-4 border-t border-gray-100 pt-4">
              <p class="text-xs font-bold uppercase tracking-widest text-gray-500">Barang yang diajukan</p>
              <ul class="mt-2 list-disc space-y-1 pl-4 text-gray-700">
                <li v-for="(item, index) in form.items" :key="index">
                  <span class="font-semibold">{{ item.nama }}</span>
                  ({{ item.jumlah }} {{ item.satuan }})
                </li>
              </ul>
            </div>
          </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
          <button
            type="button"
            :disabled="saving"
            class="px-5 py-2 text-xs font-bold text-gray-600 transition-colors hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-60"
            @click="closeConfirmModal"
          >
            Kembali Edit
          </button>
          <button
            type="button"
            :disabled="saving"
            class="border border-[#2F6B3F] bg-[#2F6B3F] px-6 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#245230] disabled:cursor-not-allowed disabled:opacity-60"
            @click="submitForm"
          >
            {{ saving ? (isRevision ? 'Mengirim revisi...' : 'Mengirim...') : (isRevision ? 'Kirim Revisi' : 'Kirim Sekarang') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import { useAlert } from '../../composables/useAlert'
import { ApiError, getJson, postFormData, putFormData } from '../../services/api'
import { useSupplierStore } from '../../stores/supplier.store'
import { useRoutineItems } from '../../composables/useRoutineItems'
import CurrencyIntegerInput from '../../components/common/CurrencyIntegerInput.vue'

const damageReason = 'Penggantian barang rusak'
const requesterUnit = 'Wakil Rektor 2'
const router = useRouter()
const route = useRoute()
const { showError, showSuccess, showWarning } = useAlert()
const supplierStore = useSupplierStore()
const {
  options: supplierOptions,
  optionsLoading: supplierOptionsLoading,
  optionsError: supplierOptionsError,
} = storeToRefs(supplierStore)
const otherVendorOption = '__lainnya__'

const formatDateForInput = (date = new Date()) => {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

const today = formatDateForInput()
// TOR dates are limited to the current budget year (see StoreProcurementRequest).
const currentYear = new Date().getFullYear()
const startOfYear = `${currentYear}-01-01`
const nomorTemplateOptions = [
  { value: 'TOR', label: 'TOR' },
  { value: 'KAS', label: 'KAS (Kas Bon)' },
]
const numbering = ref(null)
// Starts as loading so the fields show "Memuat..." until data arrives.
const numberingLoading = ref(true)
const numberingError = ref('')
const maxItemQuantity = 1_000_000
const maxUnitPrice = 999_999_999_999
const isConfirmOpen = ref(false)
const saving = ref(false)
const damagePhotoInput = ref(null)
const attachmentInput = ref(null)
const additionalAttachment = ref(null)
const revisionRequestId = ref(null)
const revisionRequestCode = ref('')
const revisionNote = ref('')
const revisionLoading = ref(false)
const isRevision = computed(() => revisionRequestId.value !== null)

const createEmptyItem = () => ({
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

const form = reactive({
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
  items: [createEmptyItem()],
  catatanUmum: '',
})

const totalEstimated = computed(() => form.items.reduce(
  (total, item) => total
    + Math.max(Number(item.jumlah) || 0, 0) * Math.max(Number(item.harga) || 0, 0),
  0,
))
const damagePhotoName = computed(() => form.barangRusak.foto?.name ?? '')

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
    // The budget code always follows the current WR2 budget, also on revision.
    form.kodeBudgetCoa = numbering.value?.kode_budget_coa || ''
  } catch (cause) {
    numbering.value = null
    form.kodeBudgetCoa = ''
    numberingError.value =
      cause instanceof Error ? cause.message : 'Nomor otomatis dan kode budget gagal dimuat.'
  } finally {
    numberingLoading.value = false
  }
}

const attachmentName = computed(() => additionalAttachment.value?.name ?? '')

const formatCurrency = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`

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

const vendorSelectionFor = (vendorName) => {
  const supplier = supplierOptions.value.find(
    (option) => option.supplier_name.toLocaleLowerCase() === String(vendorName).toLocaleLowerCase(),
  )

  return supplier ? String(supplier.supplier_id) : vendorName ? otherVendorOption : ''
}

// Saran barang rutin dari riwayat pengajuan + isian otomatis (lihat composables/useRoutineItems.ts).
const { routineItemListId, routineItems, fetchRoutineItems, applyRoutineItem } = useRoutineItems({
  otherVendorOption,
  maxUnitPrice,
  vendorSelectionFor,
  syncVendorRecommendation,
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
    const response = await getJson('/api/v1/permohonan-pengadaan/' + requestId)
    const request = response?.data

    if (!request || request.status_code !== 'revisi_unit_pemohon') {
      throw new Error('Permohonan ini tidak sedang menunggu revisi dari Wakil Rektor 2.')
    }

    const details = Array.isArray(request.detail_barang) ? request.detail_barang : []
    if (details.length === 0) {
      throw new Error('Detail barang permohonan tidak tersedia untuk direvisi.')
    }

    revisionRequestId.value = request.permohonan_id
    revisionRequestCode.value = request.id || 'PRM-' + request.permohonan_id
    const revisionApproval = [...(request.approval || [])]
      .filter((approval) => String(approval.status || '').toLowerCase() === 'revisi')
      .sort((left, right) => Number(right.approval_id || 0) - Number(left.approval_id || 0))[0]
    revisionNote.value = revisionApproval?.catatan || ''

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
    await router.replace({ name: 'WR2PengajuanSaya' })
  } finally {
    revisionLoading.value = false
  }
}

onMounted(async () => {
  await Promise.all([supplierStore.fetchOptions(), loadNumbering(), fetchRoutineItems()])
  await loadRevisionRequest()
})

const addItem = () => {
  form.items.push(createEmptyItem())
}

const removeItem = (index) => {
  if (form.items.length > 1) {
    form.items.splice(index, 1)
  }
}

const removeDamagePhoto = () => {
  form.barangRusak.foto = null

  if (damagePhotoInput.value) {
    damagePhotoInput.value.value = ''
  }
}

const handleDamagePhotoUpload = async (event) => {
  const input = event.target
  const file = input.files?.[0]

  if (!file) {
    return
  }

  const allowedTypes = ['image/jpeg', 'image/png']
  if (!allowedTypes.includes(file.type)) {
    await showWarning('Format Foto Tidak Sesuai', 'Foto barang rusak hanya boleh berupa JPG, JPEG, atau PNG.')
    input.value = ''
    return
  }

  if (file.size > 5 * 1024 * 1024) {
    await showWarning('File Terlalu Besar', 'Ukuran foto barang rusak maksimal 5 MB.')
    input.value = ''
    return
  }

  form.barangRusak.foto = file
}

const handleAttachmentUpload = async (event) => {
  const input = event.target
  const file = input.files?.[0]

  if (!file) {
    return
  }

  const allowedExtensions = ['pdf', 'doc', 'docx', 'zip']
  const extension = file.name.split('.').pop()?.toLowerCase()

  if (!extension || !allowedExtensions.includes(extension)) {
    await showWarning('Format Lampiran Tidak Sesuai', 'Lampiran hanya boleh berupa PDF, DOC, DOCX, atau ZIP.')
    input.value = ''
    return
  }

  if (file.size > 10 * 1024 * 1024) {
    await showWarning('File Terlalu Besar', 'Ukuran lampiran maksimal 10 MB.')
    input.value = ''
    return
  }

  additionalAttachment.value = file
}

const openConfirmModal = async () => {
  if (!form.kodeBudgetCoa) {
    await showWarning(
      'Kode Budget Belum Tersedia',
      numberingError.value ||
        `Anggaran Wakil Rektor 2 untuk tahun ${numbering.value?.tahun || currentYear} belum ditetapkan oleh Kepala Biro 2. Hubungi Kepala Biro 2 sebelum mengajukan pengadaan.`,
    )
    return
  }

  if (form.tanggalTorKasBonPermintaan < startOfYear || form.tanggalTorKasBonPermintaan > today) {
    await showWarning(
      'Tanggal Tidak Sesuai',
      `Tanggal TOR/Kas Bon/Permintaan harus berada di tahun anggaran berjalan (${currentYear}) dan tidak melebihi hari ini.`,
    )
    return
  }

  // Early feedback only; the backend enforces the same limit on submit.
  const remaining = numbering.value?.anggaran?.sisa_anggaran
  if (typeof remaining === 'number' && totalEstimated.value > remaining) {
    await showWarning(
      'Melebihi Sisa Anggaran',
      `Estimasi pengajuan ${formatCurrency(totalEstimated.value)} melebihi sisa anggaran Wakil Rektor 2 tahun ${numbering.value.anggaran.tahun_anggaran} sebesar ${formatCurrency(remaining)}.`,
    )
    return
  }

  if (!isRevision.value && form.alasan === damageReason && !(form.barangRusak.foto instanceof File)) {
    await showWarning('Foto Kerusakan Belum Diunggah', 'Harap unggah foto barang rusak sebelum mengirim pengajuan.')
    return
  }

  isConfirmOpen.value = true
}

const closeConfirmModal = () => {
  if (!saving.value) {
    isConfirmOpen.value = false
  }
}

const resetForm = () => {
  form.jenisNomor = 'TOR'
  form.nomorTorKasBonPermintaan = ''
  form.tanggalTorKasBonPermintaan = today
  form.namaKegiatan = ''
  form.tanggalDibutuhkan = ''
  form.tujuanPengiriman = ''
  form.alasan = ''
  form.barangRusak.nama = ''
  form.barangRusak.tanggal = ''
  form.barangRusak.lokasi = ''
  form.barangRusak.deskripsi = ''
  form.barangRusak.foto = null
  form.items = [createEmptyItem()]
  form.catatanUmum = ''
  additionalAttachment.value = null

  if (damagePhotoInput.value) {
    damagePhotoInput.value.value = ''
  }

  if (attachmentInput.value) {
    attachmentInput.value.value = ''
  }
}

const errorMessage = (cause, fallback) => {
  if (cause instanceof ApiError) {
    const validationMessage = Object.values(cause.errors).flat()[0]
    return validationMessage || cause.message
  }

  return cause instanceof Error ? cause.message : fallback
}

const submitForm = async () => {
  saving.value = true

  try {
    const requestData = new FormData()
    requestData.append('jenis_nomor', form.jenisNomor)
    requestData.append('tanggal_tor_kas_bon_permintaan', form.tanggalTorKasBonPermintaan)
    requestData.append('nama_kegiatan', form.namaKegiatan)
    requestData.append('tanggal_dibutuhkan', form.tanggalDibutuhkan)
    requestData.append('tujuan_pengiriman', form.tujuanPengiriman)
    requestData.append('alasan', form.alasan)
    requestData.append('detail_barang', JSON.stringify(form.items.map((item) => ({
      nama_barang: item.nama,
      jumlah: Number(item.jumlah),
      satuan: item.satuan,
      kategori_barang: item.kategoriBarang,
      unit_desc: item.unitDesc,
      vendor_rekomendasi_user: item.vendorRekomendasiUser,
      spesifikasi: item.spesifikasi,
      harga_satuan: Number(item.harga),
      catatan: item.catatan || null,
    }))))

    if (form.catatanUmum) {
      requestData.append('catatan', form.catatanUmum)
    }

    if (additionalAttachment.value instanceof File) {
      requestData.append('lampiran_file', additionalAttachment.value)
    }

    const response = isRevision.value
      ? await putFormData(
        '/api/v1/permohonan-pengadaan/' + revisionRequestId.value + '/revisi',
        requestData,
      )
      : await postFormData('/api/v1/permohonan-pengadaan', requestData)
    const request = response.data

    if (!isRevision.value && form.alasan === damageReason) {
      try {
        const damageReportData = new FormData()
        damageReportData.append('permohonan_id', String(request.permohonan_id))
        damageReportData.append('unit_pelapor', requesterUnit)
        damageReportData.append('nama_barang', form.barangRusak.nama)
        damageReportData.append('lokasi', form.barangRusak.lokasi)
        damageReportData.append('deskripsi', form.barangRusak.deskripsi)
        damageReportData.append('tgl_lapor', form.barangRusak.tanggal)
        damageReportData.append('foto_file', form.barangRusak.foto)
        await postFormData('/api/v1/laporan-kerusakan', damageReportData)
      } catch (cause) {
        isConfirmOpen.value = false
        await showError(
          'Permohonan Berhasil, Laporan Kerusakan Belum Terkirim',
          `${request.id ?? 'Permohonan'} sudah tersimpan, tetapi laporan kerusakan belum dapat diteruskan ke KRT. ${errorMessage(cause, 'Silakan hubungi administrator.')}`,
        )
        return
      }
    }

    isConfirmOpen.value = false
    const message = isRevision.value
      ? (request.id ?? 'Permohonan') + ' berhasil dikirim ulang ke antrean '
        + (request.pendingDi || 'approval terkait') + '.'
      : form.alasan === damageReason
        ? (request.id ?? 'Permohonan') + ' beserta laporan kerusakan telah dikirim. Pengajuan akan menunggu verifikasi Unit KRT sebelum diproses oleh Unit Logistik dan Kepala Biro 2.'
        : (request.id ?? 'Permohonan') + ' berhasil dikirim. Surat Permintaan Pembelian telah dibuat dan pengajuan masuk ke antrean Unit Logistik, lalu Kepala Biro 2.'

    await showSuccess(isRevision.value ? 'Revisi Berhasil Dikirim' : 'Permohonan Berhasil Dikirim', message)
    resetForm()
    if (isRevision.value) {
      await router.push({ name: 'WR2PengajuanSaya' })
    } else {
      await loadNumbering()
    }
  } catch (cause) {
    await showError('Permohonan Gagal Dikirim', errorMessage(cause, 'Permohonan pengadaan belum dapat disimpan.'))
  } finally {
    saving.value = false
  }
}
</script>
