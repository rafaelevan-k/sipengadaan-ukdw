<template>
  <div class="relative min-h-screen overflow-hidden bg-[#edf2ec] px-3 py-3 font-sans text-[#183022] sm:px-5 sm:py-5 lg:px-8">
    <div class="pointer-events-none absolute -left-32 top-12 h-72 w-72 rounded-full bg-[#c8dccb]/50 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-40 right-0 h-96 w-96 rounded-full bg-[#F7C85C]/20 blur-3xl"></div>

    <div class="relative mx-auto flex min-h-[calc(100vh-1.5rem)] w-full max-w-[1180px] flex-col overflow-hidden rounded-[26px] border border-[#d5e0d4] bg-[#fbfcf8] shadow-[0_30px_90px_-32px_rgba(20,55,32,0.45)] sm:min-h-[calc(100vh-2.5rem)] lg:min-h-[700px] lg:flex-row">
      <AuthBrandPanel />

      <main class="flex flex-1 bg-[#fbfcf8]">
        <div class="mx-auto flex w-full max-w-[560px] flex-1 flex-col justify-center px-6 py-10 sm:px-10 sm:py-12 lg:px-14 lg:py-14 xl:px-20">
          <div class="mb-8">
            <p class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.24em] text-[#2f6b3f]">
              <span class="h-2 w-2 rounded-full bg-[#F7C85C]"></span>
              Akses sistem
            </p>
            <h2 class="mt-4 font-serif text-[2.5rem] leading-[1.02] tracking-[-0.035em] text-[#183022] sm:text-5xl">
              Selamat datang<br />
              <span class="text-[#2f6b3f]">kembali.</span>
            </h2>
            <p class="mt-5 max-w-md text-sm leading-6 text-[#68776c]">
              Masuk untuk melanjutkan pengelolaan proses pengadaan di lingkungan UKDW.
            </p>
          </div>

          <form class="space-y-5" @submit.prevent="handleLogin">
            <div>
              <label for="login-email" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-[#435248]">
                Email
              </label>
              <div class="relative">
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#7b9180]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 9h3m-3 3h3m-3 3h3M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2zm3-11h1a1 1 0 011 1v1a1 1 0 01-1 1H9a1 1 0 01-1-1v-1a1 1 0 011-1z" />
                </svg>
                <input
                  id="login-email"
                  v-model="form.email"
                  type="email"
                  name="email"
                  autocomplete="username"
                  required
                  placeholder="Masukkan email Anda"
                  class="block w-full rounded-xl border border-[#d7e1d7] bg-white px-4 py-3.5 pl-12 text-sm text-[#183022] shadow-[0_4px_16px_-12px_rgba(20,55,32,0.5)] outline-none transition placeholder:text-[#9aa89e] focus:border-[#2f6b3f] focus:ring-4 focus:ring-[#2f6b3f]/10"
                />
              </div>
            </div>

            <div>
              <label for="login-password" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-[#435248]">
                Password
              </label>
              <div class="relative">
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#7b9180]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M16 10V7a4 4 0 00-8 0v3m-2 0h12a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6a2 2 0 012-2z" />
                </svg>
                <input
                  id="login-password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  name="password"
                  autocomplete="current-password"
                  required
                  placeholder="Masukkan password"
                  class="block w-full rounded-xl border border-[#d7e1d7] bg-white px-4 py-3.5 pl-12 pr-12 text-sm text-[#183022] shadow-[0_4px_16px_-12px_rgba(20,55,32,0.5)] outline-none transition placeholder:text-[#9aa89e] focus:border-[#2f6b3f] focus:ring-4 focus:ring-[#2f6b3f]/10"
                />
                <button
                  type="button"
                  :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                  class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-[#718077] transition hover:bg-[#eef3ef] hover:text-[#255632] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C]"
                  @click="showPassword = !showPassword"
                >
                  <svg v-if="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M2.5 12s3.4-5 9.5-5 9.5 5 9.5 5-3.4 5-9.5 5-9.5-5-9.5-5z" />
                    <circle cx="12" cy="12" r="2.5" stroke-width="1.7" />
                  </svg>
                  <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 3l18 18M10.6 6.2A10.8 10.8 0 0112 6c6.1 0 9.5 6 9.5 6a16.5 16.5 0 01-3.1 3.6M6.2 6.3C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.2-.6" />
                  </svg>
                </button>
              </div>
            </div>

            <button
              type="submit"
              :disabled="auth.loading"
              class="group mt-2 inline-flex w-full items-center justify-center gap-3 rounded-xl bg-[#1c4025] px-5 py-3.5 text-sm font-bold text-white shadow-[0_12px_24px_-14px_rgba(28,64,37,0.9)] transition hover:bg-[#2f6b3f] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#F7C85C]/60 active:translate-y-px disabled:cursor-not-allowed disabled:opacity-60"
            >
              <span>{{ auth.loading ? 'Memeriksa akses...' : 'Masuk ke Portal' }}</span>
              <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14m-6-6l6 6-6 6" />
              </svg>
            </button>
          </form>

          <div class="mt-9 flex flex-col gap-3 border-t border-[#dce5dc] pt-5 text-sm sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[#718077]">Belum memiliki akun?</p>
            <router-link
              to="/register"
              class="group inline-flex items-center gap-2 font-bold text-[#255632] transition hover:text-[#1c4025] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C]"
            >
              Registrasi akun baru
              <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14m-6-6l6 6-6 6" />
              </svg>
            </router-link>
          </div>

          <p class="mt-8 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#9aa89e]">
            SIP UKDW <span class="mx-1 text-[#F7C85C]">•</span> 2026
          </p>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AuthBrandPanel from '@/components/Auth/AuthBrandPanel.vue'
import { useAuthStore } from '@/stores/auth.store'
import { useAlert } from '@/composables/useAlert'

const router = useRouter()
const auth = useAuthStore()
const { showSuccess, showError } = useAlert()
const showPassword = ref(false)

const form = reactive({
  email: '',
  password: ''
})

const handleLogin = async () => {
  try {
    const user = await auth.login(form.email, form.password)
    form.password = ''
    await router.replace(auth.homePath)
    if (user.password_reset_required) return
    const roleName = user.role?.trim() || user.role_code?.replaceAll('_', ' ') || 'Pengguna'

    void showSuccess(
      'Login Berhasil',
      `Selamat datang, ${user.name}. Anda masuk sebagai ${roleName}.`,
      { autoClose: 3000 },
    )
  } catch (cause) {
    await showError(
      'Login Gagal',
      cause instanceof Error ? cause.message : 'Email atau password tidak sesuai.',
    )
  }
}
</script>
