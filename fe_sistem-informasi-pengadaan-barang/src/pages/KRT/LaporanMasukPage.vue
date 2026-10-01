<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-sm border border-gray-200 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <h1 class="text-2xl font-light text-gray-900 tracking-tight mb-2">Laporan Kerusakan Masuk</h1>
        <p class="text-sm text-gray-500 mt-1">Daftar laporan kerusakan barang dari unit yang perlu diverifikasi secara fisik.</p>
      </div>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-4 rounded-sm border border-gray-200 shadow-sm flex flex-col md:flex-row gap-3">
      <div class="relative flex-1">
        <input type="text" v-model="searchQuery" placeholder="Cari ID, Nama Barang, Lokasi, atau Unit..." class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-sm text-sm focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all" />
        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      </div>
      <div class="grid grid-cols-2 md:flex gap-3">
        <select v-model="filterStatus" class="px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-sm text-sm text-gray-700 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all">
          <option value="">Semua Status</option>
          <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
          <option value="perlu_pengecekan_ulang">Perlu Pengecekan Ulang</option>
        </select>
        <select v-model="filterUnit" class="px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-sm text-sm text-gray-700 focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all">
          <option value="">Semua Unit</option>
          <option v-for="unit in unitOptions" :key="unit" :value="unit">{{ unit }}</option>
        </select>
      </div>
    </div>

    <div v-if="krtStore.error" class="border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
      {{ krtStore.error }}
    </div>

    <!-- Main List -->
    <div class="bg-white rounded-sm border border-gray-200 shadow-sm overflow-hidden">
      <!-- Loading Skeleton -->
      <div
        v-if="showSkeleton"
        class="animate-pulse"
        role="status"
        aria-label="Memuat laporan kerusakan masuk"
        aria-live="polite"
      >
        <span class="sr-only">Memuat laporan kerusakan masuk...</span>

        <!-- Desktop Table Skeleton -->
        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full text-left border-collapse min-w-[1000px]">
            <thead>
              <tr class="text-xs font-bold uppercase tracking-widest border-b border-gray-100 bg-gray-50">
                <th class="px-6 py-4"><div class="h-3 w-28 bg-gray-200 rounded-sm"></div></th>
                <th class="px-6 py-4"><div class="h-3 w-28 bg-gray-200 rounded-sm"></div></th>
                <th class="px-6 py-4"><div class="h-3 w-32 bg-gray-200 rounded-sm"></div></th>
                <th class="px-6 py-4"><div class="h-3 w-16 bg-gray-200 rounded-sm mx-auto"></div></th>
                <th class="px-6 py-4"><div class="h-3 w-12 bg-gray-200 rounded-sm mx-auto"></div></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
              <tr v-for="row in 5" :key="`krt-incoming-row-skeleton-${row}`">
                <td class="px-6 py-4">
                  <div class="h-4 w-24 bg-gray-200 rounded-sm"></div>
                  <div class="h-3 w-36 bg-gray-100 rounded-sm mt-1"></div>
                </td>
                <td class="px-6 py-4">
                  <div class="h-4 w-36 bg-gray-200 rounded-sm"></div>
                  <div class="h-3 w-28 bg-gray-100 rounded-sm mt-1"></div>
                </td>
                <td class="px-6 py-4">
                  <div class="h-4 w-20 bg-gray-100 rounded-sm"></div>
                  <div class="h-4 w-16 bg-gray-100 rounded-sm mt-1"></div>
                </td>
                <td class="px-6 py-4">
                  <div class="h-5 w-24 bg-gray-100 rounded-sm mx-auto"></div>
                </td>
                <td class="px-6 py-4">
                  <div class="h-8 w-24 bg-gray-200 rounded-sm mx-auto"></div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mobile Cards Skeleton -->
        <div class="lg:hidden divide-y divide-gray-100">
          <div
            v-for="card in 5"
            :key="`krt-incoming-card-skeleton-${card}`"
            class="p-4 bg-white"
          >
            <div class="flex justify-between items-start mb-2">
              <div>
                <div class="h-2.5 w-20 bg-gray-100 rounded-sm"></div>
                <div class="h-4 w-40 bg-gray-200 rounded-sm mt-0.5"></div>
              </div>
              <div class="h-5 w-24 bg-gray-100 rounded-sm ml-2"></div>
            </div>
            <div class="mb-3 space-y-1">
              <div class="h-3 w-32 bg-gray-100 rounded-sm"></div>
              <div class="h-3 w-28 bg-gray-100 rounded-sm"></div>
            </div>
            <div class="flex justify-between items-center mb-4">
              <div class="h-3 w-20 bg-gray-100 rounded-sm"></div>
              <div class="h-4 w-16 bg-gray-100 rounded-sm"></div>
            </div>
            <div class="h-10 w-full bg-gray-200 rounded-sm"></div>
          </div>
        </div>
      </div>

      <template v-else>
      <!-- Desktop Table -->
      <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[1000px]">
          <thead>
            <tr class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50">
              <th class="px-6 py-4">ID / Unit Pelapor</th>
              <th class="px-6 py-4">Barang & Lokasi</th>
              <th class="px-6 py-4">Tanggal & Prioritas</th>
              <th class="px-6 py-4 text-center">Status</th>
              <th class="px-6 py-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 text-sm">
            <tr v-for="item in filteredReports" :key="item.id" class="hover:bg-gray-50 transition-colors">
              <td class="px-6 py-4">
                <p class="font-bold text-gray-800">{{ item.id }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ item.unit }}</p>
              </td>
              <td class="px-6 py-4">
                <p class="font-bold text-gray-800">{{ item.barang }}</p>
                <p class="text-xs text-gray-500 mt-0.5 flex items-center gap-1">
                  <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                  {{ item.lokasi }}
                </p>
              </td>
              <td class="px-6 py-4">
                <p class="text-gray-600">{{ item.tanggal }}</p>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-sm text-[10px] font-bold uppercase tracking-wider" :class="getPriorityClass(displayPriority(item))">
                  {{ displayPriority(item) }}
                </span>
              </td>
              <td class="px-6 py-4 text-center">
                <StatusBadge :status="item.status_laporan" />
              </td>
              <td class="px-6 py-4 text-center">
                <button @click="openModal(item)" class="bg-[#2F6B3F] hover:bg-[#1e4a2a] text-white px-4 py-2 rounded-sm text-xs font-bold transition-all shadow-sm">
                  Detail
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="lg:hidden divide-y divide-gray-100">
        <div v-for="item in filteredReports" :key="item.id + '_mobile'" class="p-4 bg-white hover:bg-gray-50 transition-colors">
          <div class="flex justify-between items-start mb-2">
            <div>
              <span class="text-[10px] font-bold text-gray-400 tracking-wider">{{ item.id }}</span>
              <h3 class="font-bold text-gray-800 text-sm leading-tight mt-0.5">{{ item.barang }}</h3>
            </div>
            <StatusBadge :status="item.status_laporan" class="ml-2 text-center" />
          </div>
          <div class="mb-3 space-y-1">
            <p class="text-xs text-gray-600 font-bold">{{ item.unit }}</p>
            <p class="text-[11px] text-gray-500 flex items-center gap-1">
              <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              {{ item.lokasi }}
            </p>
          </div>
          <div class="flex justify-between items-center text-xs mb-4">
            <p class="text-gray-500">{{ item.tanggal }}</p>
            <span class="px-2 py-0.5 rounded-sm text-[10px] font-bold uppercase tracking-wider" :class="getPriorityClass(displayPriority(item))">{{ displayPriority(item) }}</span>
          </div>
          <button @click="openModal(item)" class="w-full bg-[#2F6B3F] hover:bg-[#1e4a2a] active:bg-[#15301c] text-white px-4 py-2.5 rounded-sm text-sm font-bold transition-all shadow-sm">
            Lihat Detail
          </button>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="filteredReports.length === 0" class="py-12 text-center">
        <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <h3 class="text-lg font-bold text-gray-700">Tidak ada laporan masuk</h3>
        <p class="text-gray-500 text-sm mt-1">Semua laporan telah selesai diverifikasi.</p>
      </div>
      </template>

      <AppPagination
        :current-page="pagination.current_page"
        :last-page="pagination.last_page"
        :total="pagination.total"
        :from="pagination.from"
        :to="pagination.to"
        :disabled="krtStore.loading"
        label="laporan"
        @change="handlePageChange"
      />
    </div>

    <!-- DETAIL MODAL -->
    <div v-if="selectedItem" class="fixed inset-0 z-50 flex items-start md:items-center justify-center p-0 md:p-6" @click.self="closeModal">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" @click="closeModal"></div>
      
      <div class="relative bg-white md:rounded-sm shadow-2xl w-full max-w-4xl h-full md:h-auto md:max-h-[90vh] flex flex-col overflow-hidden animate-slide-up">
        
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-4 md:px-6 py-4 border-b border-gray-200 bg-gray-50 shrink-0">
          <div>
            <h2 class="text-lg font-bold text-gray-800 uppercase tracking-widest">{{ verificationMode ? 'Verifikasi Laporan Kerusakan' : 'Detail Laporan Kerusakan' }}</h2>
            <p class="text-xs text-gray-500 font-bold tracking-wider mt-0.5">{{ selectedItem.id }}</p>
          </div>
          <button @click="closeModal" class="p-2 text-gray-400 hover:text-rose-500 hover:bg-rose-50 rounded-full transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        </div>
        
        <!-- Modal Body (Scrollable) -->
        <div class="flex-1 overflow-y-auto custom-scrollbar flex flex-col md:flex-row">
          
          <!-- Left Column: Report Details -->
          <div class="w-full md:w-1/2 p-4 md:p-6 md:border-r border-gray-200 bg-gray-50/50 space-y-6">
            <div>
              <h3 class="font-bold text-gray-800 border-b border-gray-200 pb-2 mb-3 text-sm uppercase tracking-wider">Detail Laporan</h3>
              <div class="space-y-4 text-sm">
                <div>
                  <p class="text-gray-500 text-xs mb-1 uppercase tracking-wider font-bold">Unit Pelapor / Nama Pelapor</p>
                  <p class="font-bold text-gray-800">{{ selectedItem.unit }}</p>
                  <p class="text-gray-600">{{ selectedItem.pelapor }}</p>
                  <p v-if="selectedItem.pelapor_email" class="text-xs text-gray-500">{{ selectedItem.pelapor_email }}</p>
                </div>
                <div>
                  <p class="text-gray-500 text-xs mb-1 uppercase tracking-wider font-bold">Nama Barang Rusak</p>
                  <p class="font-bold text-gray-800">{{ selectedItem.barang }}</p>
                </div>
                <div>
                  <p class="text-gray-500 text-xs mb-1 uppercase tracking-wider font-bold">Lokasi Barang</p>
                  <p class="font-bold text-gray-800">{{ selectedItem.lokasi }}</p>
                </div>
                <div>
                  <p class="text-gray-500 text-xs mb-1 uppercase tracking-wider font-bold">Deskripsi Kerusakan</p>
                  <div class="bg-white p-3 rounded-sm border border-gray-200 text-gray-700 italic">
                    "{{ selectedItem.deskripsi }}"
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <p class="text-gray-500 text-xs mb-1 uppercase tracking-wider font-bold">Tanggal Lapor</p>
                    <p class="font-bold text-gray-800">{{ selectedItem.tanggal }}</p>
                  </div>
                  <div>
                    <p class="text-gray-500 text-xs mb-1 uppercase tracking-wider font-bold">Prioritas</p>
                    <span class="inline-block px-2 py-0.5 rounded-sm text-[10px] font-bold uppercase tracking-wider" :class="getPriorityClass(displayPriority(selectedItem))">
                      {{ displayPriority(selectedItem) }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <div>
              <h3 class="font-bold text-gray-800 border-b border-gray-200 pb-2 mb-3 text-sm uppercase tracking-wider">Foto Bukti Kerusakan</h3>
              <div class="bg-white border border-gray-200 rounded-sm p-2">
                <div class="aspect-video bg-gray-100 rounded-sm flex items-center justify-center border border-gray-200 relative group overflow-hidden">
                  <img v-if="selectedItem.foto_url" :src="selectedItem.foto_url" :alt="`Foto ${selectedItem.barang}`" class="w-full h-full object-contain" />
                  <svg v-else class="w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                  <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center cursor-pointer">
                    <a v-if="selectedItem.foto_url" :href="selectedItem.foto_url" target="_blank" rel="noopener" class="text-white text-sm font-medium flex items-center gap-2">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                      Perbesar
                    </a>
                  </div>
                </div>
                <div class="flex justify-between items-center mt-2 px-1">
                  <p class="text-[10px] text-gray-500 font-bold">{{ selectedItem.foto_file ? fileName(selectedItem.foto_file) : 'Belum ada foto' }}</p>
                  <p class="text-[10px] text-gray-400">Diunggah: {{ selectedItem.tanggal }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Column: Report Summary or Verification Form -->
          <div class="w-full md:w-1/2 p-4 md:p-6 bg-white flex flex-col">
            <template v-if="!verificationMode">
              <div class="flex-1 space-y-5">
                <div v-if="detailLoading" class="border border-blue-100 bg-blue-50 px-3 py-2 text-xs text-blue-700">
                  Memuat detail terbaru dari server...
                </div>
                <div v-if="detailError" class="border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                  {{ detailError }}
                </div>

                <div>
                  <h3 class="font-bold text-gray-800 border-b border-gray-200 pb-2 mb-3 text-sm uppercase tracking-wider">Status Laporan</h3>
                  <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                      <p class="text-gray-500 text-xs mb-1 uppercase tracking-wider font-bold">Status Saat Ini</p>
                      <StatusBadge :status="selectedItem.status_laporan" />
                    </div>
                    <div>
                      <p class="text-gray-500 text-xs mb-1 uppercase tracking-wider font-bold">Diteruskan ke KRT</p>
                      <p class="font-bold text-gray-800">{{ formatDateTime(selectedItem.diteruskan_ke_krt_at) }}</p>
                    </div>
                  </div>
                </div>

                <div v-if="selectedItem.permohonan">
                  <h3 class="font-bold text-gray-800 border-b border-gray-200 pb-2 mb-3 text-sm uppercase tracking-wider">Permohonan Terkait</h3>
                  <div class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                      <span class="text-gray-500">Nomor permohonan</span>
                      <span class="font-bold text-gray-800 text-right">{{ selectedItem.permohonan.id }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                      <span class="text-gray-500">Status permohonan</span>
                      <span class="font-bold text-gray-800 text-right">{{ selectedItem.permohonan.status }}</span>
                    </div>
                    <div>
                      <p class="text-gray-500 mb-1">Alasan pengadaan</p>
                      <p class="bg-gray-50 border border-gray-100 p-3 text-gray-700">{{ selectedItem.permohonan.alasan || '-' }}</p>
                    </div>
                    <div v-if="selectedItem.permohonan.detail_barang.length > 0">
                      <p class="text-gray-500 mb-1">Daftar barang permohonan</p>
                      <div class="border border-gray-200 divide-y divide-gray-100">
                        <div v-for="detail in selectedItem.permohonan.detail_barang" :key="detail.detail_id" class="px-3 py-2 flex justify-between gap-3 text-xs">
                          <span class="font-bold text-gray-700">{{ detail.nama_barang }}</span>
                          <span class="text-gray-500">{{ detail.jumlah }} {{ detail.satuan || 'Unit' }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div>
                  <h3 class="font-bold text-gray-800 border-b border-gray-200 pb-2 mb-3 text-sm uppercase tracking-wider">Riwayat Verifikasi</h3>
                  <div v-if="selectedItem.verifikasi.length > 0" class="space-y-3">
                    <div v-for="verification in selectedItem.verifikasi" :key="verification.verifikasi_id" class="border border-gray-200 bg-gray-50 p-3 text-xs">
                      <div class="flex justify-between items-start gap-3">
                        <StatusBadge :status="verification.hasil" />
                        <span class="text-gray-500">{{ verification.tanggalVerifikasi }}</span>
                      </div>
                      <p class="text-gray-600 mt-2 italic">{{ verification.catatan || 'Tidak ada catatan.' }}</p>
                      <p class="text-gray-400 mt-2">Petugas: {{ verification.petugas }}</p>
                    </div>
                  </div>
                  <p v-else class="text-sm text-gray-500">Belum ada hasil verifikasi untuk laporan ini.</p>
                </div>
              </div>

              <div class="mt-6 pt-4 border-t border-gray-200 flex gap-3 sticky bottom-0 bg-white pb-safe lg:pb-0">
                <button type="button" @click="closeModal" class="flex-1 px-4 py-3 border border-gray-300 text-gray-700 font-bold rounded-sm hover:bg-gray-50 transition-colors uppercase tracking-widest text-xs">
                  Tutup
                </button>
                <button
                  v-if="canVerifySelected"
                  type="button"
                  :disabled="detailLoading"
                  @click="startVerification"
                  class="flex-1 px-4 py-3 bg-[#2F6B3F] hover:bg-[#1e4a2a] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold rounded-sm transition-colors shadow-sm uppercase tracking-widest text-xs"
                >
                  Verifikasi Laporan
                </button>
              </div>
            </template>

            <template v-else>
              <h3 class="font-bold text-gray-800 border-b border-gray-200 pb-2 mb-4 text-sm uppercase tracking-wider">Formulir Verifikasi KRT</h3>

              <form @submit.prevent="confirmSubmit" class="flex-1 flex flex-col space-y-5">
                <div class="space-y-3">
                  <label class="block text-sm font-bold text-gray-700 uppercase tracking-wider">Hasil Verifikasi Fisik <span class="text-rose-500">*</span></label>
                  <div class="space-y-2">
                    <label class="flex items-center p-3 border border-gray-200 rounded-sm cursor-pointer hover:bg-gray-50 transition-colors" :class="form.hasil === 'Terverifikasi Rusak' ? 'bg-emerald-50 border-emerald-500 ring-1 ring-emerald-500' : ''">
                      <input type="radio" v-model="form.hasil" value="Terverifikasi Rusak" class="w-4 h-4 text-emerald-600 bg-gray-100 border-gray-300 focus:ring-emerald-500" required>
                      <span class="ml-3 text-sm font-bold text-gray-800">Terverifikasi Rusak</span>
                      <span class="ml-auto text-[10px] bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold uppercase tracking-wider px-2 py-0.5 rounded-sm">Lanjut Pengadaan</span>
                    </label>

                    <label class="flex items-center p-3 border border-gray-200 rounded-sm cursor-pointer hover:bg-gray-50 transition-colors" :class="form.hasil === 'Tidak Rusak' ? 'bg-gray-100 border-gray-500 ring-1 ring-gray-500' : ''">
                      <input type="radio" v-model="form.hasil" value="Tidak Rusak" class="w-4 h-4 text-gray-600 bg-gray-100 border-gray-300 focus:ring-gray-500" required>
                      <span class="ml-3 text-sm font-bold text-gray-800">Tidak Rusak</span>
                      <span class="ml-auto text-[10px] bg-gray-50 border border-gray-200 text-gray-600 font-bold uppercase tracking-wider px-2 py-0.5 rounded-sm">Tolak Pengajuan</span>
                    </label>

                    <label class="flex items-center p-3 border border-gray-200 rounded-sm cursor-pointer hover:bg-gray-50 transition-colors" :class="form.hasil === 'Perlu Pengecekan Ulang' ? 'bg-blue-50 border-blue-500 ring-1 ring-blue-500' : ''">
                      <input type="radio" v-model="form.hasil" value="Perlu Pengecekan Ulang" class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 focus:ring-blue-500" required>
                      <span class="ml-3 text-sm font-bold text-gray-800">Perlu Pengecekan Ulang</span>
                      <span class="ml-auto text-[10px] bg-blue-50 border border-blue-200 text-blue-700 font-bold uppercase tracking-wider px-2 py-0.5 rounded-sm">Tunda</span>
                    </label>
                  </div>
                </div>

                <div class="space-y-2">
                  <label class="block text-sm font-bold text-gray-700 uppercase tracking-wider">Catatan Verifikasi <span class="text-rose-500">*</span></label>
                  <textarea v-model="form.catatan" rows="4" placeholder="Tuliskan hasil pengecekan kondisi barang, penyebab kerusakan, atau catatan tindak lanjut..." class="w-full px-4 py-3 bg-white border border-gray-300 rounded-sm text-gray-800 text-sm focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all resize-none" required></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4 pt-2">
                  <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Tanggal Verifikasi</label>
                    <input type="date" v-model="form.tanggalVerifikasi" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-sm text-gray-800 text-sm focus:ring-2 focus:ring-[#2F6B3F]/20 focus:border-[#2F6B3F] outline-none transition-all" required />
                  </div>
                  <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Petugas Verifikasi</label>
                    <input type="text" v-model="form.petugas" readonly class="w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-sm text-gray-600 text-sm focus:outline-none" />
                  </div>
                </div>

                <div class="mt-auto pt-6 flex gap-3 sticky bottom-0 bg-white pb-safe lg:pb-0">
                  <button type="button" @click="verificationMode = false" class="flex-1 px-4 py-3 border border-gray-300 text-gray-700 font-bold rounded-sm hover:bg-gray-50 transition-colors uppercase tracking-widest text-xs">
                    Kembali ke Detail
                  </button>
                  <button type="submit" :disabled="krtStore.saving" class="flex-1 px-4 py-3 bg-[#2F6B3F] hover:bg-[#1e4a2a] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold rounded-sm transition-colors shadow-sm uppercase tracking-widest text-xs">
                    {{ krtStore.saving ? 'Menyimpan...' : 'Simpan Verifikasi' }}
                  </button>
                </div>
              </form>
            </template>
          </div>

        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, reactive, onBeforeUnmount, onMounted, watch } from 'vue';
import { useAlert } from '../../composables/useAlert';
import StatusBadge from '../../components/StatusBadge.vue';
import AppPagination from '../../components/common/AppPagination.vue';
import { useKrtStore } from '../../stores/krt.store';

const { showConfirm, showSuccess, showError } = useAlert();
const krtStore = useKrtStore();

const searchQuery = ref('');
const filterStatus = ref('');
const filterUnit = ref('');
const selectedItem = ref(null);
const reportsReady = ref(false);
const showSkeleton = computed(() => !reportsReady.value);
const verificationMode = ref(false);
const detailError = ref('');
const currentPage = ref(1);
const reportsPerPage = 10;

const form = reactive({
  hasil: '',
  catatan: '',
  tanggalVerifikasi: new Date().toISOString().split('T')[0],
  petugas: 'Unit KRT (Inspeksi)'
});

const reports = computed(() => krtStore.reports);
const unitOptions = computed(() => krtStore.reportMeta?.units ?? []);
const filteredReports = computed(() => reports.value);
const pagination = computed(() => {
  const apiPagination = krtStore.reportMeta?.pagination;
  if (apiPagination) return apiPagination;

  const total = krtStore.reportMeta?.total ?? reports.value.length;
  const lastPage = Math.max(1, Math.ceil(total / reportsPerPage));
  const from = total > 0 ? (currentPage.value - 1) * reportsPerPage + 1 : null;
  const to = total > 0 ? Math.min(currentPage.value * reportsPerPage, total) : null;

  return {
    current_page: currentPage.value,
    per_page: reportsPerPage,
    total,
    last_page: lastPage,
    from,
    to,
  };
});

let refreshTimer;
let filterTimer;

const buildIncomingFilters = (page = 1) => ({
  page,
  limit: reportsPerPage,
  q: searchQuery.value.trim(),
  status: filterStatus.value,
  unit: filterUnit.value,
});

const loadIncomingReports = async (page = 1) => {
  currentPage.value = page;
  await krtStore.fetchIncomingReports(buildIncomingFilters(page));
  reportsReady.value = true;
};

const handlePageChange = (page) => {
  void loadIncomingReports(page);
};

const scheduleFilterReload = () => {
  if (filterTimer) {
    window.clearTimeout(filterTimer);
  }

  filterTimer = window.setTimeout(() => {
    void loadIncomingReports(1);
  }, 300);
};

watch([searchQuery, filterStatus, filterUnit], scheduleFilterReload);

onMounted(async () => {
  await loadIncomingReports(1);
  refreshTimer = window.setInterval(() => {
    void loadIncomingReports(pagination.value.current_page);
  }, 30000);
});

onBeforeUnmount(() => {
  if (refreshTimer) {
    window.clearInterval(refreshTimer);
  }

  if (filterTimer) {
    window.clearTimeout(filterTimer);
  }
});

const canVerifySelected = computed(() => {
  const status = selectedItem.value?.status_code;
  return status === 'menunggu_verifikasi' || status === 'perlu_pengecekan_ulang';
});

const formatDateTime = (value) => {
  if (!value) return '-';

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? '-'
    : new Intl.DateTimeFormat('id-ID', { dateStyle: 'long', timeStyle: 'short' }).format(date);
};

const resetVerificationForm = () => {
  form.hasil = '';
  form.catatan = '';
  form.tanggalVerifikasi = new Date().toISOString().split('T')[0];
};

const openModal = async (item) => {
  selectedItem.value = item;
  verificationMode.value = false;
  detailError.value = '';
  document.body.style.overflow = 'hidden';

  const detail = await krtStore.fetchReportDetails(item.laporan_id);

  if (selectedItem.value?.laporan_id !== item.laporan_id) return;

  if (detail) {
    selectedItem.value = detail;
  } else {
    detailError.value = krtStore.error || 'Detail laporan gagal dimuat.';
  }
};

const closeModal = () => {
  selectedItem.value = null;
  verificationMode.value = false;
  detailError.value = '';
  document.body.style.overflow = '';
};

const startVerification = () => {
  if (!canVerifySelected.value) return;

  resetVerificationForm();
  verificationMode.value = true;
};

const confirmSubmit = async () => {
  const confirmed = await showConfirm({
    title: 'Simpan Verifikasi?',
    message: 'Apakah Anda yakin ingin menyimpan hasil verifikasi ini?',
    confirmText: 'Ya, Simpan',
    cancelText: 'Batalkan',
    type: 'confirm'
  });
  
  if (confirmed && selectedItem.value) {
    const result = {
      'Terverifikasi Rusak': 'rusak',
      'Tidak Rusak': 'tidak_rusak',
      'Perlu Pengecekan Ulang': 'perlu_pengecekan_ulang',
    }[form.hasil];

    if (!result) {
      await showError('Data Tidak Lengkap', 'Pilih hasil verifikasi terlebih dahulu.');
      return;
    }

    const saved = await krtStore.verifyReport(selectedItem.value.laporan_id, {
      hasil: result,
      catatan: form.catatan,
      verifikasi_tgl: form.tanggalVerifikasi,
    }, buildIncomingFilters(pagination.value.current_page));

    if (saved) {
      await showSuccess('Data Berhasil Disimpan', 'Hasil verifikasi kerusakan berhasil disimpan.');
      closeModal();
    } else {
      await showError('Verifikasi Gagal', krtStore.error || 'Hasil verifikasi gagal disimpan.');
    }
  }
};

const fileName = (path) => path.split(/[\\/]/).pop() || path;


const displayPriority = (item) => item?.prioritas || item?.urgensi || 'Rendah';

const getPriorityClass = (priority) => {
  switch (priority) {
    case 'Tinggi':
    case 'Mendesak': return 'bg-rose-50 text-rose-700 border border-rose-200';
    case 'Sedang':
    case 'Normal': return 'bg-blue-50 text-blue-700 border border-blue-200';
    case 'Rendah': return 'bg-gray-50 text-gray-700 border border-gray-200';
    default: return 'bg-gray-50 text-gray-700 border border-gray-200';
  }
};
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

.animate-slide-up {
  animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes slideUp {
  from { opacity: 0; transform: translateY(20px) scale(0.98); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}

.pb-safe {
  padding-bottom: env(safe-area-inset-bottom);
}
</style>
