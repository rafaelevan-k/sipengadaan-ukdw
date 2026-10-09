<template>
  <section
    :class="
      props.hideHero
        ? 'min-h-full'
        : props.minimalHero
          ? 'min-h-full bg-gray-50'
          : 'min-h-full bg-[#f5f7f4]'
    "
  >
    <header
      v-if="!props.hideHero && props.minimalHero"
      class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8"
    >
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
            {{ roleDescription }}
          </p>
        </div>
      </div>
    </header>

    <header v-else-if="!props.hideHero" class="border-b border-[#dce5dc] bg-white">
      <div
        class="mx-auto flex max-w-[1240px] flex-col gap-4 px-5 py-6 sm:px-7 lg:flex-row lg:items-end lg:justify-between lg:px-8"
      >
        <div>
          <p
            class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.22em] text-[#58705d]"
          >
            <span class="h-px w-7 bg-[#d7a92f]"></span>
            Akun &amp; otorisasi
          </p>
          <h1 class="mt-2 text-2xl font-light tracking-tight text-slate-900 sm:text-[28px]">
            Pengaturan akun
          </h1>
          <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-500">
            {{ roleDescription }} Kelola tanda tangan elektronik dan akses masuk Anda dari satu
            tempat.
          </p>
        </div>

        <div
          class="inline-flex w-fit items-center gap-2 border border-[#dce5dc] bg-[#f8fbf8] px-3 py-2 text-xs font-semibold text-[#315f3d]"
        >
          <svg
            class="h-4 w-4 text-[#d7a92f]"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="1.8"
              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
            />
          </svg>
          {{ roleLabel }}
        </div>
      </div>
    </header>

    <main
      :class="
        props.edgeLayout
          ? 'mx-auto max-w-[1240px] space-y-6 px-0 py-0'
          : props.wideContent
            ? 'mx-auto max-w-[1600px] space-y-6'
            : 'mx-auto max-w-[1240px] space-y-6 px-5 py-6 sm:px-7 lg:px-8 lg:py-8'
      "
    >
      <section v-if="!props.passwordOnly" class="border border-gray-200 bg-white">
        <div class="border-b border-gray-100 px-5 py-4 lg:px-6">
          <p class="text-xs font-bold uppercase tracking-widest text-gray-800">
            Pengaturan Tanda Tangan
          </p>
          <p class="mt-1 text-xs leading-relaxed text-gray-500">
            {{
              props.roleLabel === 'Unit Pemohon'
                ? 'Tanda tangan ini akan dicantumkan otomatis pada Surat Permintaan Pembelian saat Anda mengajukan permohonan.'
                : 'Siapkan gambar tanda tangan yang mewakili persetujuan akun Anda.'
            }}
          </p>
        </div>

        <div class="grid xl:grid-cols-2">
          <div class="flex border-b border-gray-100 bg-gray-50 p-5 xl:border-b-0 xl:border-r xl:p-6">
            <div
              class="signature-sheet flex min-h-[238px] flex-1 flex-col overflow-hidden border border-[#d9e5da] bg-white px-5 py-4 sm:px-6"
            >
              <div class="border-b border-dashed border-[#d8e4d9] pb-3">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#54705a]">
                  Penanda tangan
                </p>
                <p class="mt-1 break-all text-sm font-semibold text-slate-700">
                  {{ accountEmail }}
                </p>
              </div>

              <div class="flex flex-1 items-center justify-center py-4">
                <img
                  v-if="savedSignaturePreview"
                  :src="savedSignaturePreview"
                  alt="Pratinjau tanda tangan elektronik tersimpan"
                  class="max-h-24 max-w-full object-contain mix-blend-multiply"
                />
                <div v-else-if="hasSavedSignature" class="text-center">
                  <svg
                    class="mx-auto h-8 w-8 text-[#7b9580]"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.5"
                      d="M16.862 4.487a2.1 2.1 0 113.03 2.91L7.5 20l-4 1 1-4L16.862 4.487z"
                    />
                  </svg>
                  <p class="mt-2 text-xs font-semibold text-slate-600">Tanda tangan tersimpan</p>
                  <p class="mt-0.5 text-[11px] text-slate-400">Pratinjau belum dapat dimuat.</p>
                </div>
                <div v-else class="text-center">
                  <svg
                    class="mx-auto h-9 w-9 text-[#b6c8b9]"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.5"
                      d="M16.862 4.487a2.1 2.1 0 113.03 2.91L7.5 20l-4 1 1-4L16.862 4.487z"
                    />
                  </svg>
                  <p class="mt-2 text-xs font-semibold text-slate-500">
                    Belum ada tanda tangan tersimpan
                  </p>
                </div>
              </div>

              <div class="flex items-end justify-between gap-4 border-t border-[#cfdccf] pt-3">
                <div>
                  <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-[#59745f]">
                    {{ roleLabel }}
                  </p>
                </div>
                <p class="text-right text-[10px] text-slate-400">
                  {{ signatureUpdatedLabel }}
                </p>
              </div>
            </div>

          </div>

          <form class="p-5 lg:p-6" @submit.prevent="saveSignature">
            <div>
              <label
                for="signature-pad"
                class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#54705a]"
                >Buat tanda tangan baru</label
              >
              <p class="mt-1 text-xs leading-relaxed text-slate-500">
                Gambar pada bidang di bawah atau pilih gambar tanda tangan dari perangkat Anda.
              </p>
            </div>

            <div
              class="signature-pad relative mt-4 overflow-hidden border border-[#bfd2c1] bg-white"
            >
              <canvas
                id="signature-pad"
                ref="signatureCanvas"
                class="signature-canvas relative z-10 block h-44 w-full"
                aria-label="Bidang gambar tanda tangan elektronik"
                @contextmenu.prevent
                @pointerdown="startDrawing"
                @pointermove="drawSignature"
                @pointerup="finishDrawing"
                @pointercancel="finishDrawing"
                @pointerleave="finishDrawing"
              ></canvas>
              <div
                v-if="!hasSignatureDraft"
                class="pointer-events-none absolute inset-0 flex items-center justify-center px-6 text-center"
              >
                <p class="text-xs text-[#8ba08f]">Gambar tanda tangan Anda di sini</p>
              </div>
              <div
                class="pointer-events-none absolute inset-x-5 bottom-8 border-b border-[#a8bca9]"
              ></div>
            </div>

            <input
              ref="signatureInput"
              type="file"
              accept="image/png,image/jpeg,image/webp"
              class="sr-only"
              @change="selectSignatureFile"
            />

            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
              <div class="flex flex-wrap gap-2">
                <button
                  type="button"
                  class="inline-flex items-center gap-2 border border-[#cddbcf] bg-white px-3 py-2 text-xs font-bold text-[#315f3d] transition-colors hover:bg-[#eff6f0] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2f6b3f]/35"
                  @click="signatureInput?.click()"
                >
                  <svg
                    class="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.8"
                      d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M12 4v11m0 0l-4-4m4 4l4-4"
                    />
                  </svg>
                  Unggah gambar
                </button>
                <button
                  type="button"
                  :disabled="!hasSignatureDraft || loadingSignatureFile"
                  class="inline-flex items-center gap-2 border border-transparent px-3 py-2 text-xs font-semibold text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-700 disabled:cursor-not-allowed disabled:opacity-45"
                  @click="clearSignatureDraft"
                >
                  Bersihkan bidang
                </button>
              </div>
              <p class="text-[11px] text-slate-400">PNG, JPG, atau WEBP · maks. 2 MB</p>
            </div>

            <p
              v-if="signatureError"
              class="mt-3 border-l-2 border-rose-400 bg-rose-50 px-3 py-2 text-xs text-rose-700"
            >
              {{ signatureError }}
            </p>

            <div
              class="mt-5 flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-between"
            >
              <button
                v-if="hasSavedSignature"
                type="button"
                :disabled="deletingSignature || savingSignature"
                class="w-fit text-xs font-semibold text-rose-600 transition-colors hover:text-rose-700 hover:underline disabled:cursor-not-allowed disabled:opacity-50"
                @click="removeSignature"
              >
                {{ deletingSignature ? 'Menghapus...' : 'Hapus tanda tangan tersimpan' }}
              </button>
              <span v-else class="hidden sm:block"></span>
              <button
                type="submit"
                :disabled="!hasSignatureDraft || savingSignature || loadingSignatureFile"
                class="inline-flex items-center justify-center gap-2 bg-[#2f6b3f] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#255833] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2f6b3f]/35 disabled:cursor-not-allowed disabled:opacity-50"
              >
                <svg
                  v-if="savingSignature"
                  class="h-4 w-4 animate-spin"
                  fill="none"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="9"
                    stroke="currentColor"
                    stroke-width="3"
                  ></circle>
                  <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M12 3a9 9 0 00-9 9h3a6 6 0 016-6V3z"
                  ></path>
                </svg>
                {{ savingSignature ? 'Menyimpan...' : 'Simpan tanda tangan' }}
              </button>
            </div>
          </form>
        </div>
      </section>

      <section
        :class="
          props.edgeLayout
            ? 'overflow-hidden rounded-sm border border-gray-200 bg-white shadow-sm'
            : 'border border-gray-200 bg-white'
        "
      >
        <div class="border-b border-gray-100 px-5 py-4 lg:px-6">
          <p class="text-xs font-bold uppercase tracking-widest text-gray-800">
            Reset Kata Sandi
          </p>
          <p class="mt-1 text-xs leading-relaxed text-gray-500">
            Masukkan kata sandi saat ini untuk menetapkan kata sandi baru pada akun ini.
          </p>
        </div>

        <form class="p-5 lg:p-6" @submit.prevent="savePassword">
          <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(260px,0.72fr)] lg:gap-10">
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="block sm:col-span-2">
                <span class="mb-1.5 block text-xs font-bold text-slate-700"
                  >Kata sandi saat ini</span
                >
                <span class="relative block">
                  <input
                    v-model="passwordForm.currentPassword"
                    :type="passwordVisible.current ? 'text' : 'password'"
                    autocomplete="current-password"
                    class="w-full border border-slate-300 bg-white px-3 py-2.5 pr-11 text-sm text-slate-800 outline-none transition focus:border-[#2f6b3f] focus:ring-2 focus:ring-[#2f6b3f]/15"
                    placeholder="Masukkan kata sandi saat ini"
                  />
                  <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-400 transition-colors hover:text-[#2f6b3f] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2f6b3f]/35"
                    :aria-label="
                      passwordVisible.current
                        ? 'Sembunyikan kata sandi saat ini'
                        : 'Tampilkan kata sandi saat ini'
                    "
                    @click="passwordVisible.current = !passwordVisible.current"
                  >
                    <svg
                      v-if="passwordVisible.current"
                      class="h-4 w-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                      aria-hidden="true"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 4.2A10.7 10.7 0 0112 4c5.5 0 9.5 4.5 10 8-.2 1.2-.8 2.5-1.8 3.6M6.2 6.2C4.3 7.6 2.9 9.7 2 12c.8 3.5 4.8 8 10 8 1.4 0 2.7-.3 3.8-.9"
                      />
                    </svg>
                    <svg
                      v-else
                      class="h-4 w-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                      aria-hidden="true"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"
                      />
                      <circle cx="12" cy="12" r="3" stroke-width="1.8" />
                    </svg>
                  </button>
                </span>
              </label>

              <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-slate-700">Kata sandi baru</span>
                <span class="relative block">
                  <input
                    v-model="passwordForm.password"
                    :type="passwordVisible.new ? 'text' : 'password'"
                    autocomplete="new-password"
                    minlength="8"
                    class="w-full border border-slate-300 bg-white px-3 py-2.5 pr-11 text-sm text-slate-800 outline-none transition focus:border-[#2f6b3f] focus:ring-2 focus:ring-[#2f6b3f]/15"
                    placeholder="Minimal 8 karakter"
                  />
                  <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-400 transition-colors hover:text-[#2f6b3f] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2f6b3f]/35"
                    :aria-label="
                      passwordVisible.new
                        ? 'Sembunyikan kata sandi baru'
                        : 'Tampilkan kata sandi baru'
                    "
                    @click="passwordVisible.new = !passwordVisible.new"
                  >
                    <svg
                      v-if="passwordVisible.new"
                      class="h-4 w-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                      aria-hidden="true"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 4.2A10.7 10.7 0 0112 4c5.5 0 9.5 4.5 10 8-.2 1.2-.8 2.5-1.8 3.6M6.2 6.2C4.3 7.6 2.9 9.7 2 12c.8 3.5 4.8 8 10 8 1.4 0 2.7-.3 3.8-.9"
                      />
                    </svg>
                    <svg
                      v-else
                      class="h-4 w-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                      aria-hidden="true"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"
                      />
                      <circle cx="12" cy="12" r="3" stroke-width="1.8" />
                    </svg>
                  </button>
                </span>
              </label>

              <label class="block">
                <span class="mb-1.5 block text-xs font-bold text-slate-700"
                  >Konfirmasi kata sandi baru</span
                >
                <span class="relative block">
                  <input
                    v-model="passwordForm.confirmation"
                    :type="passwordVisible.confirmation ? 'text' : 'password'"
                    autocomplete="new-password"
                    minlength="8"
                    class="w-full border border-slate-300 bg-white px-3 py-2.5 pr-11 text-sm text-slate-800 outline-none transition focus:border-[#2f6b3f] focus:ring-2 focus:ring-[#2f6b3f]/15"
                    placeholder="Ulangi kata sandi baru"
                  />
                  <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-400 transition-colors hover:text-[#2f6b3f] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2f6b3f]/35"
                    :aria-label="
                      passwordVisible.confirmation
                        ? 'Sembunyikan konfirmasi kata sandi'
                        : 'Tampilkan konfirmasi kata sandi'
                    "
                    @click="passwordVisible.confirmation = !passwordVisible.confirmation"
                  >
                    <svg
                      v-if="passwordVisible.confirmation"
                      class="h-4 w-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                      aria-hidden="true"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 4.2A10.7 10.7 0 0112 4c5.5 0 9.5 4.5 10 8-.2 1.2-.8 2.5-1.8 3.6M6.2 6.2C4.3 7.6 2.9 9.7 2 12c.8 3.5 4.8 8 10 8 1.4 0 2.7-.3 3.8-.9"
                      />
                    </svg>
                    <svg
                      v-else
                      class="h-4 w-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                      aria-hidden="true"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"
                      />
                      <circle cx="12" cy="12" r="3" stroke-width="1.8" />
                    </svg>
                  </button>
                </span>
              </label>
            </div>

            <aside class="border border-gray-200 bg-gray-50 px-4 py-3">
              <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-gray-700">
                Pemeriksaan sebelum menyimpan
              </p>
              <ul class="mt-3 space-y-2 text-xs">
                <li
                  class="flex items-center gap-2"
                  :class="passwordForm.password.length >= 8 ? 'text-emerald-700' : 'text-slate-500'"
                >
                  <span
                    :class="passwordForm.password.length >= 8 ? 'bg-emerald-500' : 'bg-slate-300'"
                    class="h-1.5 w-1.5 rounded-full"
                  ></span>
                  Minimal 8 karakter
                </li>
                <li
                  class="flex items-center gap-2"
                  :class="passwordHasVariety ? 'text-emerald-700' : 'text-slate-500'"
                >
                  <span
                    :class="passwordHasVariety ? 'bg-emerald-500' : 'bg-slate-300'"
                    class="h-1.5 w-1.5 rounded-full"
                  ></span>
                  Gunakan kombinasi huruf dan angka
                </li>
                <li
                  class="flex items-center gap-2"
                  :class="passwordsMatch ? 'text-emerald-700' : 'text-slate-500'"
                >
                  <span
                    :class="passwordsMatch ? 'bg-emerald-500' : 'bg-slate-300'"
                    class="h-1.5 w-1.5 rounded-full"
                  ></span>
                  Konfirmasi kata sandi sama
                </li>
              </ul>
            </aside>
          </div>

          <p
            v-if="passwordError"
            class="mt-4 border-l-2 border-rose-400 bg-rose-50 px-3 py-2 text-xs text-rose-700"
          >
            {{ passwordError }}
          </p>

          <div
            class="mt-5 flex flex-col gap-3 border-t border-[#e8eee8] pt-4 sm:flex-row sm:items-center sm:justify-between"
          >
            <p class="text-xs leading-relaxed text-slate-500">
              Setelah diperbarui, sesi aktif ini tetap dapat digunakan dengan aman.
            </p>
            <button
              type="submit"
              :disabled="!canSavePassword || savingPassword"
              class="inline-flex shrink-0 items-center justify-center gap-2 bg-[#315f3d] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#274e31] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2f6b3f]/35 disabled:cursor-not-allowed disabled:opacity-50"
            >
              <svg
                v-if="savingPassword"
                class="h-4 w-4 animate-spin"
                fill="none"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <circle
                  class="opacity-25"
                  cx="12"
                  cy="12"
                  r="9"
                  stroke="currentColor"
                  stroke-width="3"
                ></circle>
                <path
                  class="opacity-75"
                  fill="currentColor"
                  d="M12 3a9 9 0 00-9 9h3a6 6 0 016-6V3z"
                ></path>
              </svg>
              {{ savingPassword ? 'Memperbarui...' : 'Reset kata sandi' }}
            </button>
          </div>
        </form>
      </section>
    </main>
  </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useAlert } from '../../composables/useAlert'
import { ApiError, deleteJson, getFile, postFormData, putJson } from '../../services/api'
import { useAuthStore, type AuthenticatedUser } from '../../stores/auth.store'

const props = withDefaults(
  defineProps<{
    roleLabel: string
    roleDescription: string
    minimalHero?: boolean
    hideHero?: boolean
    wideContent?: boolean
    passwordOnly?: boolean
    edgeLayout?: boolean
  }>(),
  {
    minimalHero: false,
    hideHero: false,
    wideContent: false,
    passwordOnly: false,
    edgeLayout: false,
  },
)

interface AuthResponse {
  data: AuthenticatedUser
  message?: string
}

const auth = useAuthStore()
const { showConfirm, showError, showSuccess } = useAlert()

const signatureCanvas = ref<HTMLCanvasElement | null>(null)
const signatureInput = ref<HTMLInputElement | null>(null)
const savedSignaturePreview = ref<string | null>(null)
const hasSavedSignature = ref(Boolean(auth.user?.has_signature))
const signatureUpdatedAt = ref<string | null>(auth.user?.signature_updated_at ?? null)
const hasSignatureDraft = ref(false)
const uploadedSignature = ref<File | null>(null)
const loadingSignatureFile = ref(false)
const savingSignature = ref(false)
const deletingSignature = ref(false)
const signatureError = ref('')
const isDrawing = ref(false)
let lastPoint: { x: number; y: number } | null = null

const passwordForm = reactive({
  currentPassword: '',
  password: '',
  confirmation: '',
})
const passwordVisible = reactive({
  current: false,
  new: false,
  confirmation: false,
})
const passwordError = ref('')
const savingPassword = ref(false)

const accountEmail = computed(() => auth.user?.email || auth.user?.name || 'Akun terautentikasi')
const passwordHasVariety = computed(
  () => /[A-Za-z]/.test(passwordForm.password) && /\d/.test(passwordForm.password),
)
const passwordsMatch = computed(
  () => passwordForm.password.length > 0 && passwordForm.password === passwordForm.confirmation,
)
const canSavePassword = computed(
  () =>
    passwordForm.currentPassword.length > 0 &&
    passwordForm.password.length >= 8 &&
    passwordsMatch.value,
)
const signatureUpdatedLabel = computed(() => {
  if (!hasSavedSignature.value) return 'Belum pernah disimpan'
  if (!signatureUpdatedAt.value) return 'Tanda tangan aktif'

  const date = new Date(signatureUpdatedAt.value)
  if (Number.isNaN(date.getTime())) return 'Tanda tangan aktif'

  return `Diperbarui ${new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date)}`
})

const errorMessage = (cause: unknown, fallback: string): string => {
  if (cause instanceof ApiError) {
    return Object.values(cause.errors).flat()[0] || cause.message || fallback
  }

  return cause instanceof Error ? cause.message : fallback
}

const releasePreview = (): void => {
  if (savedSignaturePreview.value) {
    URL.revokeObjectURL(savedSignaturePreview.value)
    savedSignaturePreview.value = null
  }
}

const loadSavedSignature = async (): Promise<void> => {
  if (!hasSavedSignature.value) return

  try {
    const file = await getFile('/api/v1/auth/signature')
    releasePreview()
    savedSignaturePreview.value = URL.createObjectURL(file.blob)
  } catch (cause) {
    signatureError.value = errorMessage(cause, 'Pratinjau tanda tangan tidak dapat dimuat.')
  }
}

const getCanvasContext = (): CanvasRenderingContext2D | null => {
  const canvas = signatureCanvas.value
  if (!canvas) return null

  const context = canvas.getContext('2d')
  if (!context) return null

  context.lineCap = 'round'
  context.lineJoin = 'round'
  context.lineWidth = 2.4
  context.strokeStyle = '#1f2937'
  context.fillStyle = '#1f2937'

  return context
}

const drawImageToCanvas = (image: HTMLImageElement): void => {
  const canvas = signatureCanvas.value
  const context = getCanvasContext()
  if (!canvas || !context) return

  const width = canvas.clientWidth
  const height = canvas.clientHeight
  const scale = Math.min((width - 28) / image.naturalWidth, (height - 28) / image.naturalHeight, 1)
  const imageWidth = image.naturalWidth * scale
  const imageHeight = image.naturalHeight * scale

  context.clearRect(0, 0, width, height)
  context.drawImage(
    image,
    (width - imageWidth) / 2,
    (height - imageHeight) / 2,
    imageWidth,
    imageHeight,
  )
}

const resizeSignatureCanvas = (): void => {
  const canvas = signatureCanvas.value
  if (!canvas) return

  const bounds = canvas.getBoundingClientRect()
  if (bounds.width === 0 || bounds.height === 0) return

  const existingSketch = hasSignatureDraft.value ? canvas.toDataURL('image/png') : null
  const pixelRatio = window.devicePixelRatio || 1
  canvas.width = Math.round(bounds.width * pixelRatio)
  canvas.height = Math.round(bounds.height * pixelRatio)

  const context = getCanvasContext()
  if (!context) return
  context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0)

  if (existingSketch) {
    const image = new Image()
    image.onload = () => drawImageToCanvas(image)
    image.src = existingSketch
  }
}

const pointerPosition = (event: PointerEvent): { x: number; y: number } | null => {
  const canvas = signatureCanvas.value
  if (!canvas) return null

  const bounds = canvas.getBoundingClientRect()
  return {
    x: event.clientX - bounds.left,
    y: event.clientY - bounds.top,
  }
}

const startDrawing = (event: PointerEvent): void => {
  if (event.pointerType === 'mouse' && event.button !== 0) return

  const context = getCanvasContext()
  const point = pointerPosition(event)
  const canvas = signatureCanvas.value
  if (!context || !point || !canvas) return

  event.preventDefault()
  uploadedSignature.value = null
  isDrawing.value = true
  hasSignatureDraft.value = true
  lastPoint = point
  canvas.setPointerCapture?.(event.pointerId)

  context.beginPath()
  context.arc(point.x, point.y, 0.8, 0, Math.PI * 2)
  context.fill()
}

const drawSignature = (event: PointerEvent): void => {
  if (!isDrawing.value || !lastPoint) return

  const context = getCanvasContext()
  const point = pointerPosition(event)
  if (!context || !point) return

  event.preventDefault()
  context.beginPath()
  context.moveTo(lastPoint.x, lastPoint.y)
  context.lineTo(point.x, point.y)
  context.stroke()
  lastPoint = point
}

const finishDrawing = (event: PointerEvent): void => {
  if (!isDrawing.value) return

  const canvas = signatureCanvas.value
  if (canvas?.hasPointerCapture?.(event.pointerId)) {
    canvas.releasePointerCapture(event.pointerId)
  }

  isDrawing.value = false
  lastPoint = null
}

const clearSignatureDraft = (): void => {
  const canvas = signatureCanvas.value
  const context = getCanvasContext()
  if (canvas && context) {
    context.clearRect(0, 0, canvas.clientWidth, canvas.clientHeight)
  }

  uploadedSignature.value = null
  hasSignatureDraft.value = false
  signatureError.value = ''
}

const selectSignatureFile = async (event: Event): Promise<void> => {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''

  if (!file) return

  if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
    signatureError.value = 'Gunakan gambar berformat PNG, JPG, atau WEBP.'
    await showError('Format tidak didukung', signatureError.value)
    return
  }

  if (file.size > 2 * 1024 * 1024) {
    signatureError.value = 'Ukuran gambar tanda tangan maksimal 2 MB.'
    await showError('Berkas terlalu besar', signatureError.value)
    return
  }

  loadingSignatureFile.value = true
  signatureError.value = ''

  const reader = new FileReader()
  reader.onerror = async () => {
    loadingSignatureFile.value = false
    signatureError.value = 'Gambar tanda tangan tidak dapat dibaca.'
    await showError('Berkas tidak dapat dibaca', signatureError.value)
  }
  reader.onload = () => {
    if (typeof reader.result !== 'string') {
      loadingSignatureFile.value = false
      signatureError.value = 'Gambar tanda tangan tidak dapat dibaca.'
      return
    }

    const image = new Image()
    image.onerror = () => {
      loadingSignatureFile.value = false
      signatureError.value = 'Gambar tanda tangan tidak dapat dimuat.'
    }
    image.onload = () => {
      drawImageToCanvas(image)
      uploadedSignature.value = file
      hasSignatureDraft.value = true
      loadingSignatureFile.value = false
    }
    image.src = reader.result
  }
  reader.readAsDataURL(file)
}

const signatureFileFromCanvas = (): Promise<File> =>
  new Promise((resolve, reject) => {
    const canvas = signatureCanvas.value
    if (!canvas) {
      reject(new Error('Bidang tanda tangan belum siap.'))
      return
    }

    canvas.toBlob((blob) => {
      if (!blob) {
        reject(new Error('Tanda tangan tidak dapat diproses.'))
        return
      }

      resolve(new File([blob], 'tanda-tangan-elektronik.png', { type: 'image/png' }))
    }, 'image/png')
  })

const updateAuthenticatedUser = (user: AuthenticatedUser): void => {
  auth.user = user
  hasSavedSignature.value = Boolean(user.has_signature)
  signatureUpdatedAt.value = user.signature_updated_at ?? null
}

const saveSignature = async (): Promise<void> => {
  if (!hasSignatureDraft.value || savingSignature.value) return

  savingSignature.value = true
  signatureError.value = ''

  try {
    const file = uploadedSignature.value ?? (await signatureFileFromCanvas())
    const payload = new FormData()
    payload.append('signature', file)

    const response = await postFormData<AuthResponse>('/api/v1/auth/signature', payload)
    updateAuthenticatedUser(response.data)
    clearSignatureDraft()
    await loadSavedSignature()
    await showSuccess('Tanda tangan tersimpan', 'Tanda tangan elektronik Anda berhasil diperbarui.')
  } catch (cause) {
    signatureError.value = errorMessage(cause, 'Tanda tangan elektronik belum dapat disimpan.')
    await showError('Tanda tangan gagal disimpan', signatureError.value)
  } finally {
    savingSignature.value = false
  }
}

const removeSignature = async (): Promise<void> => {
  if (deletingSignature.value) return

  const confirmed = await showConfirm({
    title: 'Hapus tanda tangan elektronik?',
    message:
      'Tanda tangan tersimpan akan dihapus dari akun ini. Anda dapat mengatur tanda tangan baru kapan saja.',
    confirmText: 'Hapus tanda tangan',
    cancelText: 'Batal',
    confirmButtonClass: 'bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-600',
  })
  if (!confirmed) return

  deletingSignature.value = true
  signatureError.value = ''

  try {
    await deleteJson('/api/v1/auth/signature')
    releasePreview()
    hasSavedSignature.value = false
    signatureUpdatedAt.value = null
    if (auth.user) {
      auth.user = {
        ...auth.user,
        has_signature: false,
        signature_url: null,
        signature_updated_at: null,
      }
    }
    await showSuccess(
      'Tanda tangan dihapus',
      'Tanda tangan elektronik tidak lagi tersimpan pada akun ini.',
    )
  } catch (cause) {
    signatureError.value = errorMessage(cause, 'Tanda tangan elektronik belum dapat dihapus.')
    await showError('Tanda tangan gagal dihapus', signatureError.value)
  } finally {
    deletingSignature.value = false
  }
}

const resetPasswordForm = (): void => {
  passwordForm.currentPassword = ''
  passwordForm.password = ''
  passwordForm.confirmation = ''
  passwordVisible.current = false
  passwordVisible.new = false
  passwordVisible.confirmation = false
}

const savePassword = async (): Promise<void> => {
  if (!canSavePassword.value || savingPassword.value) return

  savingPassword.value = true
  passwordError.value = ''

  try {
    await putJson('/api/v1/auth/password', {
      current_password: passwordForm.currentPassword,
      password: passwordForm.password,
      password_confirmation: passwordForm.confirmation,
    })
    resetPasswordForm()
    await showSuccess(
      'Kata sandi diperbarui',
      'Kata sandi baru sudah dapat digunakan untuk masuk ke sistem.',
    )
  } catch (cause) {
    passwordError.value = errorMessage(cause, 'Kata sandi belum dapat diperbarui.')
    await showError('Reset kata sandi gagal', passwordError.value)
  } finally {
    savingPassword.value = false
  }
}

onMounted(async () => {
  if (props.passwordOnly) return

  await nextTick()
  resizeSignatureCanvas()
  window.addEventListener('resize', resizeSignatureCanvas)
  await loadSavedSignature()
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', resizeSignatureCanvas)
  releasePreview()
})
</script>

<style scoped>
.signature-sheet {
  background-image: linear-gradient(to bottom, transparent 38px, rgba(71, 112, 80, 0.04) 39px);
  background-size: 100% 40px;
}

.signature-pad {
  background-image: linear-gradient(to bottom, transparent 43px, rgba(100, 130, 106, 0.08) 44px);
  background-size: 100% 44px;
}

.signature-canvas {
  cursor: crosshair;
  touch-action: none;
}

@media (prefers-reduced-motion: reduce) {
  .signature-canvas,
  button {
    transition: none !important;
  }
}
</style>
