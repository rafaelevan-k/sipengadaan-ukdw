<template>
  <div
    class="relative min-h-screen overflow-hidden bg-[#edf2ec] px-3 py-3 font-sans text-[#183022] sm:px-5 sm:py-5 lg:px-8"
  >
    <div
      class="pointer-events-none absolute -left-32 top-12 h-72 w-72 rounded-full bg-[#c8dccb]/50 blur-3xl"
    ></div>
    <div
      class="pointer-events-none absolute -bottom-40 right-0 h-96 w-96 rounded-full bg-[#F7C85C]/20 blur-3xl"
    ></div>

    <div
      class="relative mx-auto flex min-h-[calc(100vh-1.5rem)] w-full max-w-[1180px] flex-col overflow-hidden rounded-[26px] border border-[#d5e0d4] bg-[#fbfcf8] shadow-[0_30px_90px_-32px_rgba(20,55,32,0.45)] sm:min-h-[calc(100vh-2.5rem)] lg:min-h-[700px] lg:flex-row"
    >
      <AuthBrandPanel />

      <main class="flex flex-1 bg-[#fbfcf8]">
        <div
          class="mx-auto flex w-full max-w-[620px] flex-1 flex-col justify-center px-6 py-9 sm:px-10 sm:py-10 lg:px-12 lg:py-12 xl:px-16"
        >
          <div class="mb-7">
            <p
              class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.24em] text-[#2f6b3f]"
            >
              <span class="h-2 w-2 rounded-full bg-[#F7C85C]"></span>
              Registrasi pengguna
            </p>
            <h2
              class="mt-4 font-serif text-[2.5rem] leading-[1.02] tracking-[-0.035em] text-[#183022] sm:text-5xl"
            >
              Buat akun<br />
              <span class="text-[#2f6b3f]">akses internal.</span>
            </h2>
            <p class="mt-5 max-w-lg text-sm leading-6 text-[#68776c]">
              Daftarkan identitas Anda untuk mulai menggunakan sistem pengadaan UKDW.
            </p>
          </div>

          <form
            class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2"
            @submit.prevent="handleRegister"
          >
            <div class="sm:col-span-2">
              <label
                for="register-name"
                class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-[#435248]"
              >
                Nama lengkap
              </label>
              <div class="relative">
                <svg
                  class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#7b9180]"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M15 19a6 6 0 00-6-6H7a6 6 0 00-6 6m7-9a4 4 0 100-8 4 4 0 000 8zm8 1v6m3-3h-6"
                  />
                </svg>
                <input
                  id="register-name"
                  v-model="form.nama"
                  type="text"
                  name="nama"
                  autocomplete="name"
                  required
                  placeholder="Nama lengkap beserta gelar"
                  class="block w-full rounded-xl border border-[#d7e1d7] bg-white px-4 py-3.5 pl-12 text-sm text-[#183022] shadow-[0_4px_16px_-12px_rgba(20,55,32,0.5)] outline-none transition placeholder:text-[#9aa89e] focus:border-[#2f6b3f] focus:ring-4 focus:ring-[#2f6b3f]/10"
                />
              </div>
            </div>

            <div>
              <label
                for="register-nik"
                class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-[#435248]"
              >
                NIK
              </label>
              <div class="relative">
                <svg
                  class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#7b9180]"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M15 9h3m-3 3h3m-3 3h3M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2zm3-11h1a1 1 0 011 1v1a1 1 0 01-1 1H9a1 1 0 01-1-1v-1a1 1 0 011-1z"
                  />
                </svg>
                <input
                  id="register-nik"
                  v-model="form.nik"
                  type="text"
                  name="nik"
                  autocomplete="username"
                  inputmode="numeric"
                  required
                  placeholder="Nomor induk karyawan"
                  class="block w-full rounded-xl border border-[#d7e1d7] bg-white px-4 py-3.5 pl-12 text-sm text-[#183022] shadow-[0_4px_16px_-12px_rgba(20,55,32,0.5)] outline-none transition placeholder:text-[#9aa89e] focus:border-[#2f6b3f] focus:ring-4 focus:ring-[#2f6b3f]/10"
                />
              </div>
            </div>

            <div>
              <label
                for="register-unit"
                class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-[#435248]"
              >
                Unit kerja / fakultas
              </label>
              <div class="relative z-20">
                <svg
                  class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#7b9180]"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M3 21h18M5 21V6l7-3 7 3v15M8 9h1m3 0h1m3 0h1M8 13h1m3 0h1m3 0h1M8 17h1m3 0h1m3 0h1"
                  />
                </svg>
                <input
                  id="register-unit"
                  ref="unitInput"
                  v-model="unitQuery"
                  name="unit"
                  type="text"
                  role="combobox"
                  required
                  autocomplete="off"
                  spellcheck="false"
                  aria-autocomplete="list"
                  aria-controls="register-unit-options"
                  :aria-expanded="isUnitMenuOpen"
                  :aria-activedescendant="activeUnitOptionId"
                  :disabled="unitsLoading || Boolean(unitsError)"
                  :placeholder="unitsLoading ? 'Memuat unit kerja...' : 'Ketik nama unit'"
                  class="block w-full rounded-xl border border-[#d7e1d7] bg-white px-4 py-3.5 pl-12 pr-12 text-sm text-[#183022] shadow-[0_4px_16px_-12px_rgba(20,55,32,0.5)] outline-none transition placeholder:text-[#9aa89e] focus:border-[#2f6b3f] focus:ring-4 focus:ring-[#2f6b3f]/10 disabled:cursor-not-allowed disabled:bg-[#f4f7f3]"
                  @focus="openUnitMenu"
                  @click="openUnitMenu"
                  @input="handleUnitInput"
                  @blur="handleUnitBlur"
                  @keydown="handleUnitKeydown"
                />
                <svg
                  class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-[#718077] transition-transform duration-200"
                  :class="{ 'rotate-180 text-[#2f6b3f]': isUnitMenuOpen }"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.8"
                    d="M6 9l6 6 6-6"
                  />
                </svg>

                <div
                  v-if="isUnitMenuOpen"
                  id="register-unit-options"
                  role="listbox"
                  class="unit-combobox-menu absolute left-0 right-0 top-full mt-2 overflow-hidden rounded-2xl border border-[#d7e1d7] bg-[#fbfcf8] p-2 shadow-[0_20px_45px_-22px_rgba(20,55,32,0.65)]"
                >
                  <div class="flex items-center justify-between px-3 pb-2 pt-1">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#718077]">
                      Pilih unit kerja
                    </p>
                    <span
                      v-if="filteredUnitOptions.length"
                      class="rounded-full bg-[#eef3ef] px-2 py-1 text-[10px] font-bold tabular-nums text-[#2f6b3f]"
                    >
                      {{ filteredUnitOptions.length }} hasil
                    </span>
                  </div>

                  <div
                    v-if="filteredUnitOptions.length"
                    class="unit-combobox-options max-h-56 space-y-1 overflow-y-auto pr-1"
                  >
                    <button
                      v-for="(unit, index) in filteredUnitOptions"
                      :id="`register-unit-option-${index}`"
                      :key="unit.code"
                      type="button"
                      role="option"
                      :aria-selected="form.unit === unit.code"
                      class="group flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C]"
                      :class="
                        highlightedUnitIndex === index || form.unit === unit.code
                          ? 'bg-[#e8f1e8] text-[#183022]'
                          : 'text-[#435248] hover:bg-[#f0f5ef] hover:text-[#183022]'
                      "
                      @mousedown.prevent="selectUnit(unit)"
                      @mouseenter="highlightedUnitIndex = index"
                    >
                      <span
                        class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#f3e6b6] text-[#896b16] transition-colors group-hover:bg-[#F7C85C]"
                      >
                        <svg
                          class="h-3.5 w-3.5"
                          fill="none"
                          stroke="currentColor"
                          viewBox="0 0 24 24"
                          aria-hidden="true"
                        >
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="1.7"
                            d="M3 21h18M5 21V6l7-3 7 3v15M8 9h1m3 0h1m3 0h1M8 13h1m3 0h1m3 0h1M8 17h1m3 0h1m3 0h1"
                          />
                        </svg>
                      </span>
                      <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold leading-5">{{ unit.name }}</span>
                        <span
                          class="mt-0.5 block truncate text-[10px] font-bold uppercase tracking-[0.12em] text-[#8a9a8d]"
                          >{{ unit.code }}</span
                        >
                      </span>
                      <svg
                        v-if="form.unit === unit.code"
                        class="mt-1 h-4 w-4 shrink-0 text-[#2f6b3f]"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                      >
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M5 12.5l4 4L19 7"
                        />
                      </svg>
                    </button>
                  </div>

                  <div v-else class="px-3 py-4 text-center">
                    <p class="text-sm font-semibold text-[#435248]">Unit tidak ditemukan</p>
                    <p class="mt-1 text-xs leading-5 text-[#8a9a8d]">
                      Coba ketik nama atau kode unit lainnya.
                    </p>
                  </div>
                </div>
              </div>
              <p v-if="unitsError" class="mt-2 text-xs leading-5 text-rose-600">{{ unitsError }}</p>
            </div>

            <div class="sm:col-span-2">
              <label
                for="register-password"
                class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-[#435248]"
              >
                Password
              </label>
              <div class="relative">
                <svg
                  class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#7b9180]"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M16 10V7a4 4 0 00-8 0v3m-2 0h12a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6a2 2 0 012-2z"
                  />
                </svg>
                <input
                  id="register-password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  name="password"
                  autocomplete="new-password"
                  required
                  placeholder="Buat password baru"
                  class="block w-full rounded-xl border border-[#d7e1d7] bg-white px-4 py-3.5 pl-12 pr-12 text-sm text-[#183022] shadow-[0_4px_16px_-12px_rgba(20,55,32,0.5)] outline-none transition placeholder:text-[#9aa89e] focus:border-[#2f6b3f] focus:ring-4 focus:ring-[#2f6b3f]/10"
                />
                <button
                  type="button"
                  :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                  class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-[#718077] transition hover:bg-[#eef3ef] hover:text-[#255632] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C]"
                  @click="showPassword = !showPassword"
                >
                  <svg
                    v-if="!showPassword"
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
                      d="M2.5 12s3.4-5 9.5-5 9.5 5 9.5 5-3.4 5-9.5 5-9.5-5-9.5-5z"
                    />
                    <circle cx="12" cy="12" r="2.5" stroke-width="1.7" />
                  </svg>
                  <svg
                    v-else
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
                      d="M3 3l18 18M10.6 6.2A10.8 10.8 0 0112 6c6.1 0 9.5 6 9.5 6a16.5 16.5 0 01-3.1 3.6M6.2 6.3C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.2-.6"
                    />
                  </svg>
                </button>
              </div>
            </div>

            <div class="sm:col-span-2">
              <label
                for="register-password-confirmation"
                class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-[#435248]"
              >
                Konfirmasi password
              </label>
              <div class="relative">
                <svg
                  class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#7b9180]"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M16 10V7a4 4 0 00-8 0v3m-2 0h12a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6a2 2 0 012-2z"
                  />
                </svg>
                <input
                  id="register-password-confirmation"
                  ref="confirmPasswordInput"
                  v-model="confirmPassword"
                  :type="showConfirmPassword ? 'text' : 'password'"
                  name="password_confirmation"
                  autocomplete="new-password"
                  required
                  :aria-invalid="Boolean(confirmPassword && confirmPassword !== form.password)"
                  placeholder="Ulangi password Anda"
                  class="block w-full rounded-xl border border-[#d7e1d7] bg-white px-4 py-3.5 pl-12 pr-12 text-sm text-[#183022] shadow-[0_4px_16px_-12px_rgba(20,55,32,0.5)] outline-none transition placeholder:text-[#9aa89e] focus:border-[#2f6b3f] focus:ring-4 focus:ring-[#2f6b3f]/10"
                />
                <button
                  type="button"
                  :aria-label="
                    showConfirmPassword
                      ? 'Sembunyikan konfirmasi password'
                      : 'Tampilkan konfirmasi password'
                  "
                  class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-[#718077] transition hover:bg-[#eef3ef] hover:text-[#255632] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C]"
                  @click="showConfirmPassword = !showConfirmPassword"
                >
                  <svg
                    v-if="!showConfirmPassword"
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
                      d="M2.5 12s3.4-5 9.5-5 9.5 5 9.5 5-3.4 5-9.5 5-9.5-5-9.5-5z"
                    />
                    <circle cx="12" cy="12" r="2.5" stroke-width="1.7" />
                  </svg>
                  <svg
                    v-else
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
                      d="M3 3l18 18M10.6 6.2A10.8 10.8 0 0112 6c6.1 0 9.5 6 9.5 6a16.5 16.5 0 01-3.1 3.6M6.2 6.3C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1.2 0 2.3-.2 3.2-.6"
                    />
                  </svg>
                </button>
              </div>
              <p
                v-if="confirmPassword && confirmPassword !== form.password"
                class="mt-2 text-xs leading-5 text-rose-600"
              >
                Password dan konfirmasi password harus sama.
              </p>
            </div>

            <button
              type="submit"
              :disabled="auth.loading"
              class="group mt-1 inline-flex w-full items-center justify-center gap-3 rounded-xl bg-[#1c4025] px-5 py-3.5 text-sm font-bold text-white shadow-[0_12px_24px_-14px_rgba(28,64,37,0.9)] transition hover:bg-[#2f6b3f] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#F7C85C]/60 active:translate-y-px disabled:cursor-not-allowed disabled:opacity-60 sm:col-span-2"
            >
              <span>{{ auth.loading ? 'Mendaftarkan akun...' : 'Daftarkan akun' }}</span>
              <svg
                class="h-4 w-4 transition-transform group-hover:translate-x-1"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="1.8"
                  d="M5 12h14m-6-6l6 6-6 6"
                />
              </svg>
            </button>
          </form>

          <div
            class="mt-7 flex flex-col gap-3 border-t border-[#dce5dc] pt-5 text-sm sm:flex-row sm:items-center sm:justify-between"
          >
            <p class="text-[#718077]">Sudah memiliki akun?</p>
            <router-link
              to="/login"
              class="group inline-flex items-center gap-2 font-bold text-[#255632] transition hover:text-[#1c4025] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C]"
            >
              Kembali ke Login
              <svg
                class="h-4 w-4 transition-transform group-hover:translate-x-1"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="1.8"
                  d="M5 12h14m-6-6l6 6-6 6"
                />
              </svg>
            </router-link>
          </div>

          <p class="mt-7 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#9aa89e]">
            SIP UKDW <span class="mx-1 text-[#F7C85C]">•</span> 2026
          </p>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AuthBrandPanel from '@/components/Auth/AuthBrandPanel.vue'
import { ApiError, getJson } from '@/services/api'
import { useAuthStore } from '@/stores/auth.store'
import { useAlert } from '@/composables/useAlert'

const router = useRouter()
const auth = useAuthStore()
const { showSuccess, showError } = useAlert()
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const confirmPassword = ref('')
const confirmPasswordInput = ref(null)
const unitOptions = ref([])
const unitsLoading = ref(true)
const unitsError = ref('')
const unitQuery = ref('')
const isUnitMenuOpen = ref(false)
const highlightedUnitIndex = ref(0)
const unitInput = ref(null)

const form = reactive({
  nama: '',
  nik: '',
  unit: '',
  password: '',
})

const filteredUnitOptions = computed(() => {
  const query = unitQuery.value.trim().toLocaleLowerCase()

  if (!query) {
    return unitOptions.value
  }

  return unitOptions.value.filter((unit) => {
    const searchableText = `${unit.name} ${unit.code}`.toLocaleLowerCase()
    return searchableText.includes(query)
  })
})

const activeUnitOptionId = computed(() => {
  const activeUnit = filteredUnitOptions.value[highlightedUnitIndex.value]
  return activeUnit ? `register-unit-option-${highlightedUnitIndex.value}` : undefined
})

const openUnitMenu = () => {
  if (unitsLoading.value || unitsError.value) {
    return
  }

  isUnitMenuOpen.value = true

  const selectedIndex = filteredUnitOptions.value.findIndex((unit) => unit.code === form.unit)
  highlightedUnitIndex.value = selectedIndex >= 0 ? selectedIndex : 0
}

const closeUnitMenu = () => {
  isUnitMenuOpen.value = false
}

const selectUnit = (unit) => {
  form.unit = unit.code
  unitQuery.value = unit.name
  highlightedUnitIndex.value = filteredUnitOptions.value.findIndex(
    (option) => option.code === unit.code,
  )
  closeUnitMenu()
}

const handleUnitInput = () => {
  const selectedUnit = unitOptions.value.find((unit) => unit.code === form.unit)

  if (!selectedUnit || selectedUnit.name !== unitQuery.value) {
    form.unit = ''
  }

  highlightedUnitIndex.value = 0
  openUnitMenu()
}

const handleUnitKeydown = (event) => {
  if (event.key === 'ArrowDown') {
    event.preventDefault()

    if (!isUnitMenuOpen.value) {
      openUnitMenu()
      return
    }

    if (filteredUnitOptions.value.length) {
      highlightedUnitIndex.value =
        (highlightedUnitIndex.value + 1) % filteredUnitOptions.value.length
    }
  }

  if (event.key === 'ArrowUp') {
    event.preventDefault()

    if (!isUnitMenuOpen.value) {
      openUnitMenu()
      return
    }

    if (filteredUnitOptions.value.length) {
      highlightedUnitIndex.value =
        highlightedUnitIndex.value <= 0
          ? filteredUnitOptions.value.length - 1
          : highlightedUnitIndex.value - 1
    }
  }

  if (event.key === 'Enter' && isUnitMenuOpen.value && filteredUnitOptions.value.length) {
    event.preventDefault()
    const activeUnit = filteredUnitOptions.value[highlightedUnitIndex.value]

    if (activeUnit) {
      selectUnit(activeUnit)
    }
  }

  if (event.key === 'Escape') {
    closeUnitMenu()
  }
}

const loadUnitOptions = async () => {
  try {
    const response = await getJson('/api/v1/unit-kerja')
    unitOptions.value = response.data
  } catch (cause) {
    unitsError.value =
      cause instanceof Error ? cause.message : 'Daftar unit kerja belum dapat dimuat.'
  } finally {
    unitsLoading.value = false
  }
}

const handleRegister = async () => {
  if (!form.unit) {
    unitInput.value?.focus()
    openUnitMenu()
    return
  }

  if (form.password !== confirmPassword.value) {
    await showError('Password Tidak Sama', 'Password dan konfirmasi password harus sama.')
    confirmPasswordInput.value?.focus()
    return
  }

  try {
    await auth.register({ ...form })
    await showSuccess('Registrasi Berhasil', 'Akun Anda berhasil didaftarkan. Silakan login.')
    await router.push('/login')
  } catch (cause) {
    const validationMessage =
      cause instanceof ApiError ? Object.values(cause.errors).flat()[0] : undefined

    await showError(
      'Registrasi Gagal',
      validationMessage ||
        (cause instanceof Error ? cause.message : 'Data registrasi belum dapat disimpan.'),
    )
  }
}

const handleUnitBlur = () => {
  window.setTimeout(() => {
    closeUnitMenu()
  }, 120)
}

onMounted(loadUnitOptions)
</script>

<style scoped>
.unit-combobox-menu {
  animation: unit-menu-in 160ms ease-out;
  transform-origin: top center;
}

.unit-combobox-options {
  scrollbar-color: #bfd1c0 transparent;
  scrollbar-width: thin;
}

.unit-combobox-options::-webkit-scrollbar {
  width: 5px;
}

.unit-combobox-options::-webkit-scrollbar-track {
  background: transparent;
}

.unit-combobox-options::-webkit-scrollbar-thumb {
  border-radius: 999px;
  background: #bfd1c0;
}

@keyframes unit-menu-in {
  from {
    opacity: 0;
    transform: translateY(-4px) scale(0.985);
  }

  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@media (prefers-reduced-motion: reduce) {
  .unit-combobox-menu {
    animation: none;
  }
}
</style>
