<template>
  <div class="p-3 shrink-0 bg-black/15 border-t border-[#15301c]">
    <button
      type="button"
      :disabled="auth.loading"
      aria-label="Logout"
      class="w-full min-h-10 inline-flex items-center justify-center gap-2 rounded-sm border border-[#3b7d4c]/70 bg-[#1e4a2a] px-3 py-2 text-xs font-semibold text-slate-100 transition-colors hover:border-[#F7C85C] hover:bg-[#295c37] hover:text-[#F7C85C] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C]/70 disabled:cursor-not-allowed disabled:opacity-60"
      @click="handleLogout"
    >
      <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
      </svg>
      {{ auth.loading ? 'Keluar...' : 'Logout' }}
    </button>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAlert } from '@/composables/useAlert'
import { useAuthStore } from '@/stores/auth.store'

const auth = useAuthStore()
const router = useRouter()
const { showConfirm, showError } = useAlert()

const handleLogout = async () => {
  const confirmed = await showConfirm({
    title: 'Konfirmasi Logout',
    message: 'Apakah Anda yakin ingin keluar dari akun ini?',
    confirmText: 'Ya, Logout',
    cancelText: 'Batalkan',
    type: 'confirm',
    confirmButtonClass: 'bg-rose-600 text-white hover:bg-rose-700 active:bg-rose-800'
  })

  if (!confirmed || auth.loading) {
    return
  }

  try {
    await auth.logout()
    await router.replace({ name: 'Login' })
  } catch {
    await showError('Logout Gagal', auth.error || 'Sesi belum dapat diakhiri. Silakan coba lagi.')
  }
}
</script>
