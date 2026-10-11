<template>
  <component :is="auth.roleCode === 'super_admin' ? SuperAdminLayout : Biro2Layout">
    <div class="bg-gray-50 min-h-full flex items-center justify-center p-8">
      <div class="bg-white border border-gray-200 shadow-sm max-w-md w-full p-8 text-center">
        <div
          class="w-16 h-16 bg-rose-50 rounded-full flex items-center justify-center mx-auto mb-6"
        >
          <svg class="w-8 h-8 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
            />
          </svg>
        </div>
        <h1 class="text-2xl font-light tracking-tight text-gray-900 mb-2">Akses Ditolak</h1>
        <p class="text-sm text-gray-500 mb-8 leading-relaxed">
          Anda tidak memiliki hak akses untuk melihat halaman ini berdasarkan role Anda saat ini.
        </p>

        <button
          @click="$router.replace(auth.homePath)"
          class="app-button app-button--primary"
        >
          Kembali ke Halaman Utama
        </button>
      </div>
    </div>
  </component>
</template>

<script setup>
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import SuperAdminLayout from '@/components/Layouts/SuperAdmin/SuperAdminLayout.vue'
import { useAuthStore } from '@/stores/auth.store'

const auth = useAuthStore()
</script>
