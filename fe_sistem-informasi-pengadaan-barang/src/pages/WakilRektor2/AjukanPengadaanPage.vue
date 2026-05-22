<template>
  <div class="space-y-6 max-w-4xl">
    <!-- Header -->
    <div>
      <h1 class="text-2xl font-light tracking-tight text-gray-900">Ajukan Pengadaan</h1>
      <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">Formulir Permohonan Pengadaan Barang Baru</p>
    </div>

    <div class="bg-blue-50 border border-blue-200 p-4 rounded-sm flex gap-3 shadow-sm">
      <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
      <div>
        <p class="text-xs font-bold text-blue-800 uppercase tracking-widest mb-1">Informasi Alur Pengajuan WR2</p>
        <p class="text-sm text-blue-700 leading-relaxed">Pengajuan yang dibuat melalui formulir ini akan <strong>mengikuti alur verifikasi sistem normal</strong>. Permohonan akan diteruskan ke Biro 2 untuk diverifikasi sebelum akhirnya kembali ke Wakil Rektor 2 untuk Approval Final.</p>
      </div>
    </div>

    <!-- Form Section -->
    <div class="bg-white border border-gray-200 shadow-sm p-6 space-y-8">
      
      <!-- Bagian 1: Identitas Pengaju -->
      <section>
        <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest border-b border-gray-200 pb-2 mb-4">1. Identitas Pengaju</h2>
        <div class="grid grid-cols-2 gap-6">
          <div>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Unit / Pengaju</label>
            <input type="text" disabled value="Wakil Rektor 2" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-100 text-gray-600 focus:outline-none cursor-not-allowed font-semibold" />
          </div>
          <div>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Tanggal Pengajuan</label>
            <input type="text" disabled :value="todayDate" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-100 text-gray-600 focus:outline-none cursor-not-allowed" />
          </div>
        </div>
      </section>

      <!-- Bagian 2: Detail Kebutuhan -->
      <section>
        <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest border-b border-gray-200 pb-2 mb-4">2. Detail Kebutuhan</h2>
        <div class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Alasan Pengadaan <span class="text-rose-500">*</span></label>
            <textarea rows="3" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F] focus:bg-white transition-colors" placeholder="Jelaskan secara rinci mengapa pengadaan ini diperlukan..."></textarea>
          </div>
          <div class="grid grid-cols-2 gap-6">
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Prioritas Kebutuhan <span class="text-rose-500">*</span></label>
              <select class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F] focus:bg-white transition-colors">
                <option value="" disabled selected>Pilih Prioritas</option>
                <option>Rutin / Standar</option>
                <option>Penting (1-2 Minggu)</option>
                <option>Mendesak (&lt; 3 Hari)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Lampiran Pendukung (Brosur/Penawaran)</label>
              <input type="file" class="w-full text-xs border border-gray-200 rounded px-3 py-1.5 bg-gray-50 focus:outline-none focus:border-[#2F6B3F] focus:bg-white file:mr-4 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:tracking-widest file:bg-gray-200 file:text-gray-700 hover:file:bg-gray-300 transition-colors" />
            </div>
          </div>
        </div>
      </section>

      <!-- Bagian 3: Daftar Barang -->
      <section>
        <div class="flex justify-between items-end border-b border-gray-200 pb-2 mb-4">
          <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">3. Daftar Barang</h2>
          <button @click="addItem" class="text-xs font-bold text-[#2F6B3F] hover:underline flex items-center gap-1">
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Barang
          </button>
        </div>
        
        <div class="space-y-4">
          <div v-for="(item, index) in items" :key="index" class="p-4 border border-gray-200 bg-gray-50 relative">
            <button v-if="items.length > 1" @click="removeItem(index)" class="absolute top-2 right-2 text-gray-400 hover:text-rose-500">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <div class="grid grid-cols-12 gap-4">
              <div class="col-span-12 md:col-span-5">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Nama Barang <span class="text-rose-500">*</span></label>
                <input type="text" v-model="item.nama" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#2F6B3F]" placeholder="Contoh: Laptop Asus Zenbook" />
              </div>
              <div class="col-span-6 md:col-span-3">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Estimasi Harga Satuan</label>
                <input type="text" v-model="item.harga" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#2F6B3F]" placeholder="Rp" />
              </div>
              <div class="col-span-6 md:col-span-4">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Jumlah <span class="text-rose-500">*</span></label>
                <div class="flex gap-2">
                  <input type="number" min="1" v-model="item.jumlah" class="w-20 text-xs border border-gray-200 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#2F6B3F]" />
                  <input type="text" v-model="item.satuan" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#2F6B3F]" placeholder="Satuan (Pcs/Unit)" />
                </div>
              </div>
              <div class="col-span-12">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5">Spesifikasi Detail</label>
                <textarea rows="2" v-model="item.spesifikasi" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#2F6B3F]" placeholder="Warna, Ukuran, Merk, Tipe, dll..."></textarea>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Bagian 4: Catatan Tambahan -->
      <section>
        <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest border-b border-gray-200 pb-2 mb-4">4. Catatan Tambahan</h2>
        <div>
          <textarea rows="2" class="w-full text-xs border border-gray-200 rounded px-3 py-2 bg-gray-50 focus:outline-none focus:border-[#2F6B3F] focus:bg-white transition-colors" placeholder="Catatan opsional untuk Biro 2..."></textarea>
        </div>
      </section>

      <!-- Submit Action -->
      <div class="pt-6 border-t border-gray-200 flex justify-end gap-3">
        <button class="text-xs font-bold text-gray-600 px-5 py-2.5 hover:bg-gray-100 transition-colors border border-transparent">
          Batal
        </button>
        <button @click="openConfirmModal" class="text-xs font-bold text-white bg-[#2F6B3F] border border-[#2F6B3F] px-6 py-2.5 hover:bg-[#245230] transition-colors shadow-sm">
          Tinjau & Kirim Permohonan
        </button>
      </div>

    </div>

    <!-- Confirmation Modal -->
    <div v-if="isConfirmOpen" class="fixed inset-0 z-50 flex items-center justify-center">
      <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="closeConfirmModal"></div>
      
      <div class="relative bg-white w-full max-w-2xl shadow-xl border border-gray-200 transform scale-100 transition-transform">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
          <h2 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Konfirmasi Pengajuan Pengadaan</h2>
        </div>
        
        <div class="p-6 space-y-4">
          <div class="bg-amber-50 border border-amber-200 p-3 flex gap-2">
            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <p class="text-sm text-amber-800 leading-relaxed">Harap pastikan semua detail sudah benar. Setelah dikirim, pengajuan ini akan diteruskan ke Biro 2 untuk dilakukan proses verifikasi standar.</p>
          </div>

          <div class="border border-gray-200 p-4 bg-white text-xs">
            <div class="grid grid-cols-3 gap-4 mb-4 border-b border-gray-100 pb-4">
              <div>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">Unit</p>
                <p class="font-semibold text-gray-800 mt-1">Wakil Rektor 2</p>
              </div>
              <div>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">Total Barang</p>
                <p class="font-semibold text-gray-800 mt-1">{{ items.length }} Jenis</p>
              </div>
              <div>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">Prioritas</p>
                <p class="font-semibold text-gray-800 mt-1">Standar</p>
              </div>
            </div>
            
            <div class="space-y-2">
              <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">Barang yang diajukan:</p>
              <ul class="list-disc pl-4 space-y-1 text-gray-700">
                <li v-for="(item, idx) in items" :key="idx">
                  <span class="font-semibold">{{ item.nama || 'Barang belum diisi' }}</span> 
                  ( {{ item.jumlah || 0 }} {{ item.satuan || 'Unit' }} )
                </li>
              </ul>
            </div>
          </div>
        </div>
        
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-3">
          <button @click="closeConfirmModal" class="text-xs font-bold text-gray-600 px-5 py-2 hover:bg-gray-200 transition-colors">
            Kembali Edit
          </button>
          <button @click="submitForm" class="text-xs font-bold text-white bg-[#2F6B3F] border border-[#2F6B3F] px-6 py-2 hover:bg-[#245230] transition-colors shadow-sm">
            Kirim Sekarang
          </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAlert } from '../../composables/useAlert'

const todayDate = ref(new Date().toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' }))
const { showSuccess } = useAlert()

const items = ref([
  { nama: '', harga: '', jumlah: 1, satuan: 'Unit', spesifikasi: '' }
])

const addItem = () => {
  items.value.push({ nama: '', harga: '', jumlah: 1, satuan: 'Unit', spesifikasi: '' })
}

const removeItem = (index) => {
  if (items.value.length > 1) {
    items.value.splice(index, 1)
  }
}

const isConfirmOpen = ref(false)

const openConfirmModal = () => {
  isConfirmOpen.value = true
}

const closeConfirmModal = () => {
  isConfirmOpen.value = false
}

const submitForm = async () => {
  closeConfirmModal()
  await showSuccess('Data Berhasil Ditambahkan', 'Permohonan berhasil dikirim ke Biro 2 untuk diverifikasi.')
  // Reset form logic would go here
  items.value = [{ nama: '', harga: '', jumlah: 1, satuan: 'Unit', spesifikasi: '' }]
}
</script>
