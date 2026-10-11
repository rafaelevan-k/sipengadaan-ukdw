<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'
import { useRouter } from 'vue-router'
import AuthBrandPanel from '@/components/Auth/AuthBrandPanel.vue'
import { ApiError } from '@/services/api'
import { useAuthStore } from '@/stores/auth.store'

const auth = useAuthStore()
const router = useRouter()
const password = ref('')
const confirmation = ref('')
const error = ref('')

function clearPasswords() {
  password.value = ''
  confirmation.value = ''
}

async function save() {
  if (auth.loading) return
  error.value = ''
  if (password.value !== confirmation.value) {
    error.value = 'Konfirmasi kata sandi baru belum sama.'
    return
  }
  try {
    await auth.changePassword(password.value, confirmation.value)
    clearPasswords()
    await router.replace(auth.homePath)
  } catch (cause) {
    if (cause instanceof ApiError && cause.status === 401) {
      clearPasswords()
      auth.user = null
      await router.replace({ name: 'Login' })
      return
    }
    error.value =
      cause instanceof ApiError
        ? Object.values(cause.errors).flat().join(' ') || cause.message
        : cause instanceof Error
          ? cause.message
          : 'Kata sandi gagal diperbarui.'
  }
}

async function logout() {
  if (auth.loading) return
  try {
    await auth.logout()
    clearPasswords()
    await router.replace({ name: 'Login' })
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Logout gagal.'
  }
}

onBeforeUnmount(clearPasswords)
</script>

<template>
  <div class="min-h-screen bg-[#edf2ec] px-3 py-3 font-sans text-[#183022] sm:px-5 sm:py-5 lg:px-8">
    <div
      class="mx-auto flex min-h-[calc(100vh-1.5rem)] w-full max-w-[1180px] flex-col overflow-hidden rounded-[26px] border border-[#d5e0d4] bg-[#fbfcf8] shadow-[0_30px_90px_-32px_rgba(20,55,32,0.45)] sm:min-h-[calc(100vh-2.5rem)] lg:min-h-[700px] lg:flex-row"
    >
      <AuthBrandPanel />
      <main class="flex flex-1">
        <div
          class="mx-auto flex w-full max-w-[560px] flex-col justify-center px-6 py-10 sm:px-10 sm:py-12 lg:px-14"
        >
          <h1 class="text-2xl font-bold">Buat kata sandi baru</h1>
          <p class="mt-3 text-sm leading-6 text-[#637469]">
            Kata sandi sementara sudah digunakan. Buat kata sandi baru untuk melanjutkan ke
            aplikasi.
          </p>
          <p class="mt-4 break-all text-sm font-semibold">{{ auth.user?.email }}</p>
          <form class="mt-7 space-y-5" @submit.prevent="save">
            <div>
              <label for="new-password" class="block text-sm font-semibold">Kata sandi baru</label>
              <input
                id="new-password"
                v-model="password"
                type="password"
                autocomplete="new-password"
                required
                minlength="8"
                maxlength="72"
                :disabled="auth.loading"
                aria-describedby="password-help"
                class="mt-2 w-full rounded-lg border border-[#cbd8cc] bg-white px-4 py-3 text-sm focus:border-[#2f6b3f] focus:outline-2 focus:outline-[#2f6b3f] disabled:opacity-50"
              />
              <p id="password-help" class="mt-2 text-xs text-[#637469]">
                8–72 karakter, berbeda dari kata sandi sementara.
              </p>
            </div>
            <div>
              <label for="confirm-password" class="block text-sm font-semibold"
                >Konfirmasi kata sandi baru</label
              >
              <input
                id="confirm-password"
                v-model="confirmation"
                type="password"
                autocomplete="new-password"
                required
                minlength="8"
                maxlength="72"
                :disabled="auth.loading"
                class="mt-2 w-full rounded-lg border border-[#cbd8cc] bg-white px-4 py-3 text-sm focus:border-[#2f6b3f] focus:outline-2 focus:outline-[#2f6b3f] disabled:opacity-50"
              />
            </div>
            <p
              v-if="error"
              role="alert"
              class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700"
            >
              {{ error }}
            </p>
            <button
              type="submit"
              :disabled="auth.loading"
              class="w-full rounded-lg bg-[#2f6b3f] px-4 py-3 text-sm font-bold text-white hover:bg-[#245230] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2f6b3f] disabled:opacity-50"
            >
              {{ auth.loading ? 'Menyimpan...' : 'Simpan kata sandi dan lanjutkan' }}
            </button>
            <button
              type="button"
              :disabled="auth.loading"
              class="w-full rounded-lg border border-[#cbd8cc] px-4 py-3 text-sm font-semibold hover:bg-[#edf2ec] focus-visible:outline-2 focus-visible:outline-[#2f6b3f] disabled:opacity-50"
              @click="logout"
            >
              Keluar
            </button>
          </form>
        </div>
      </main>
    </div>
  </div>
</template>
