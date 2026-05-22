<template>
  <div class="min-h-screen bg-[#1c4025] flex items-center justify-center p-4 relative overflow-hidden font-sans">
    <!-- Background Decoration (simulating pattern) -->
    <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 32px 32px;"></div>
    
    <div class="flex flex-col md:flex-row w-full max-w-4xl bg-white rounded-xl shadow-2xl overflow-hidden relative z-10 min-h-[500px]">
      
      <!-- Left Side (White) -->
      <div class="w-full md:w-1/2 p-12 flex flex-col items-center justify-center text-center hidden md:flex">
        <img src="@/assets/logo-ukdw.svg" alt="Logo UKDW" class="h-24 mx-auto mb-6 object-contain" />
        <h2 class="text-[#255632] font-bold text-base tracking-wide mb-4">UNIVERSITAS KRISTEN DUTA WACANA</h2>
        <p class="text-gray-600 text-sm leading-relaxed mb-8 text-justify">
          <strong class="text-gray-800 font-semibold">Sistem Informasi Pengadaan UKDW</strong> adalah sistem terintegrasi untuk menunjang proses pengajuan, monitoring, dan evaluasi pengadaan barang di lingkungan Universitas Kristen Duta Wacana Yogyakarta.
        </p>
        
        <div class="text-left w-full">
          <p class="text-[#255632] font-semibold text-sm leading-relaxed">
            <span class="text-lg">S</span>ustainable<br>
            <span class="text-lg">E</span>ntrepreneurial<br>
            <span class="text-lg">R</span>esearch<br>
            <span class="text-lg">U</span>niversity
          </p>
        </div>
      </div>

      <!-- Right Side (Gold) -->
      <div class="w-full md:w-1/2 bg-[#F7C85C] p-8 flex flex-col justify-between">
        <div class="w-full max-w-sm mx-auto flex-1 flex flex-col justify-center">
          <h1 class="text-2xl font-bold text-gray-900 text-center mb-6">Registrasi Akun</h1>
          
          <form @submit.prevent="handleRegister" class="space-y-3.5">
            <div>
              <label class="block text-gray-800 text-xs font-bold mb-1">Nama Lengkap</label>
              <input type="text" v-model="form.nama" required
                class="w-full px-4 py-2 bg-white/90 border border-transparent rounded focus:outline-none focus:ring-2 focus:ring-[#255632] text-gray-800 text-sm transition-all" 
                placeholder="Nama lengkap beserta gelar" />
            </div>

            <div>
              <label class="block text-gray-800 text-xs font-bold mb-1">NIK</label>
              <input type="text" v-model="form.nik" required
                class="w-full px-4 py-2 bg-white/90 border border-transparent rounded focus:outline-none focus:ring-2 focus:ring-[#255632] text-gray-800 text-sm transition-all" 
                placeholder="Nomor Induk Karyawan" />
            </div>

            <div>
              <label class="block text-gray-800 text-xs font-bold mb-1">Unit Kerja / Fakultas</label>
              <select v-model="form.unit" required
                class="w-full px-4 py-2 bg-white/90 border border-transparent rounded focus:outline-none focus:ring-2 focus:ring-[#255632] text-gray-800 text-sm transition-all">
                <option value="" disabled>Pilih Unit Kerja</option>
                <option value="FTI">Fakultas Teknologi Informasi</option>
                <option value="FB">Fakultas Bisnis</option>
                <option value="FT">Fakultas Teologi</option>
                <option value="Biro2">Biro 2 (Keuangan)</option>
              </select>
            </div>
            
            <div>
              <label class="block text-gray-800 text-xs font-bold mb-1">Password</label>
              <input type="password" v-model="form.password" required
                class="w-full px-4 py-2 bg-white/90 border border-transparent rounded focus:outline-none focus:ring-2 focus:ring-[#255632] text-gray-800 text-sm transition-all" 
                placeholder="Buat password baru" />
            </div>
            
            <button type="submit" 
              class="w-full bg-[#1c4025] hover:bg-[#255632] text-white font-bold py-2.5 px-4 rounded mt-3 transition-colors text-sm shadow-sm">
              Daftar Sekarang
            </button>
          </form>

          <div class="text-center mt-5 text-xs text-gray-800">
            <p>Sudah memiliki akun?</p>
            <router-link to="/login" class="font-bold text-[#1c4025] hover:underline mt-0.5 inline-block">Kembali ke Halaman Login</router-link>
          </div>
        </div>

        <div class="text-center mt-6">
          <p class="text-xs font-bold text-gray-800">Versi 1.0 © 2026 UKDW Yogyakarta</p>
        </div>
      </div>
      
    </div>
  </div>
</template>

<script setup>
import { reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAlert } from '../../composables/useAlert'

const router = useRouter()
const { showSuccess } = useAlert()

const form = reactive({
  nama: '',
  nik: '',
  unit: '',
  password: ''
})

const handleRegister = async () => {
  // Mock register - redirect to login
  await showSuccess('Registrasi Berhasil', 'Akun Anda berhasil didaftarkan. Silakan login.')
  router.push('/login')
}
</script>
