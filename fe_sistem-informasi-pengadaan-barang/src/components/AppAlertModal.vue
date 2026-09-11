<template>
  <Teleport to="body">
    <Transition name="fade">
      <div
        v-if="show"
        class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#102218]/70 p-4 backdrop-blur-[3px] md:p-6"
        @keydown.esc="handleEsc"
        tabindex="-1"
        ref="modalRef"
      >
        <!-- Backdrop -->
        <div class="absolute inset-0 transition-opacity" @click="handleBackdropClick"></div>

        <!-- Modal Content -->
        <div
          data-modal-panel
          class="relative z-10 flex w-full max-w-lg flex-col overflow-hidden rounded-sm border border-[#d9e3da] bg-[#fbfcfa] text-left shadow-[0_24px_70px_rgba(16,34,24,0.24)]"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          :aria-describedby="messageId"
        >
          <!-- Institutional accent / document-docket cue -->
          <div class="h-1 w-full bg-gradient-to-r from-[#255632] via-[#2F6B3F] to-[#F7C85C]"></div>

          <div class="flex items-center justify-between border-b border-[#e5ebe6] px-5 py-4">
            <div class="flex min-w-0 items-center gap-3">
              <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-sm bg-[#255632] text-[#F7C85C]"
              >
                <svg
                  class="h-5 w-5"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.8"
                    d="M7 3.75h7.25L19 8.5v11.75H7a2 2 0 01-2-2v-12.5a2 2 0 012-2z"
                  />
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.8"
                    d="M14 3.75V9h5M8.5 13h7M8.5 16h5"
                  />
                </svg>
              </div>
              <div class="min-w-0">
                <p
                  class="truncate text-[16px] font-bold uppercase tracking-[0.12em] text-[#718077]"
                >
                  Sistem Informasi Pengadaan UKDW
                </p>
              </div>
            </div>

            <button
              v-if="!persistent"
              type="button"
              class="ml-4 flex h-8 w-8 shrink-0 items-center justify-center rounded-sm text-[#718077] transition-colors hover:bg-[#eef3ef] hover:text-[#255632] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C] focus-visible:ring-offset-2"
              aria-label="Tutup pesan"
              @click="handleDismiss"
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
                  d="M6 6l12 12M18 6L6 18"
                />
              </svg>
            </button>
          </div>

          <div class="px-5 py-8 sm:px-8">
            <div class="flex items-start gap-4">
              <!-- Icon based on type -->
              <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-sm border"
                :class="iconContainerClass"
              >
                <!-- Success -->
                <svg
                  v-if="type === 'success' || type === 'deleted'"
                  class="h-6 w-6"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M5 13l4 4L19 7"
                  />
                </svg>
                <!-- Error -->
                <svg
                  v-else-if="type === 'error'"
                  class="h-6 w-6"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M6 18L18 6M6 6l12 12"
                  />
                </svg>
                <!-- Warning / Confirm -->
                <svg
                  v-else-if="type === 'warning' || type === 'confirm'"
                  class="h-6 w-6"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                  />
                </svg>
                <!-- Info -->
                <svg v-else class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                  />
                </svg>
              </div>

              <div class="min-w-0 pt-0.5">
                <h3
                  :id="titleId"
                  class="text-[17px] font-bold leading-snug tracking-[-0.01em] text-[#17231b]"
                >
                  {{ title }}
                </h3>
                <p :id="messageId" class="mt-2 text-sm leading-6 text-[#647168]">{{ message }}</p>
              </div>
            </div>

            <div v-if="inputLabel" class="mt-5">
              <label :for="inputId" class="mb-2 block text-sm font-semibold text-[#243328]">
                {{ inputLabel }}
                <span v-if="inputRequired" class="text-rose-600">*</span>
              </label>
              <textarea
                :id="inputId"
                ref="inputRef"
                :value="inputValue"
                :placeholder="inputPlaceholder"
                rows="4"
                maxlength="2000"
                :aria-invalid="inputError ? 'true' : 'false'"
                :aria-describedby="inputError ? inputErrorId : undefined"
                class="w-full resize-y rounded-sm border bg-white px-3 py-2.5 text-sm leading-6 text-[#243328] outline-none transition-colors placeholder:text-[#9aa89d] focus:ring-2 focus:ring-[#F7C85C]/40"
                :class="
                  inputError
                    ? 'border-rose-400 focus:border-rose-500'
                    : 'border-[#cbd7cd] focus:border-[#2F6B3F]'
                "
                @input="handleInput"
              ></textarea>
              <div class="mt-1 flex items-start justify-between gap-3">
                <p v-if="inputError" :id="inputErrorId" class="text-xs text-rose-600">
                  {{ inputError }}
                </p>
                <p v-else class="text-xs text-[#718077]">
                  Alasan ini akan terlihat di detail pengajuan dan riwayat.
                </p>
                <span class="shrink-0 text-xs text-[#9aa89d]">Maks. 2.000 karakter</span>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div
            class="flex flex-col-reverse gap-2 border-t border-[#e5ebe6] bg-[#f5f8f5] px-5 py-4 sm:flex-row sm:justify-end sm:px-8"
          >
            <button
              v-if="type === 'confirm' || type === 'warning'"
              type="button"
              @click="emit('cancel')"
              class="w-full rounded-sm border border-[#cbd7cd] bg-white px-4 py-2.5 text-sm font-semibold text-[#435248] transition-colors hover:border-[#9fb0a2] hover:bg-[#f9fbf9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C] focus-visible:ring-offset-2 sm:w-auto"
            >
              {{ cancelText }}
            </button>
            <button
              type="button"
              @click="handleConfirm"
              class="w-full min-w-[9rem] rounded-sm px-4 py-2.5 text-sm font-semibold shadow-sm transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C] focus-visible:ring-offset-2 sm:w-auto"
              :class="confirmBtnClass"
            >
              {{ confirmText }}
            </button>
            <a
              v-if="actionUrl"
              :href="actionUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="flex w-full items-center justify-center gap-2 rounded-sm border border-[#2F6B3F] bg-white px-4 py-2.5 text-sm font-semibold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F]/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F7C85C] focus-visible:ring-offset-2 sm:w-auto"
            >
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 5h5v5m-1.5-3.5L12 12m7-2v7a2 2 0 01-2 2H7a2 2 0 01-2-2V7a2 2 0 012-2h7" />
              </svg>
              {{ actionText || 'Buka Dokumen' }}
            </a>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, watch, ref, onMounted, onBeforeUnmount, nextTick } from 'vue'

const props = defineProps({
  show: Boolean,
  type: {
    type: String,
    default: 'info',
  },
  title: String,
  message: String,
  confirmText: {
    type: String,
    default: 'Ya',
  },
  cancelText: {
    type: String,
    default: 'Batalkan',
  },
  persistent: {
    type: Boolean,
    default: false,
  },
  confirmButtonClass: {
    type: String,
    default: '',
  },
  actionText: {
    type: String,
    default: '',
  },
  actionUrl: {
    type: String,
    default: '',
  },
  inputLabel: {
    type: String,
    default: '',
  },
  inputPlaceholder: {
    type: String,
    default: '',
  },
  inputRequired: {
    type: Boolean,
    default: false,
  },
  inputValue: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['confirm', 'cancel', 'close', 'input'])

const modalRef = ref(null)
const inputRef = ref(null)
const inputError = ref('')
const titleId = computed(() => `alert-title-${Math.random().toString(36).substring(2, 9)}`)
const messageId = computed(() => `alert-message-${Math.random().toString(36).substring(2, 9)}`)
const inputId = computed(() => `alert-input-${Math.random().toString(36).substring(2, 9)}`)
const inputErrorId = computed(() => `alert-input-error-${Math.random().toString(36).substring(2, 9)}`)

const iconContainerClass = computed(() => {
  switch (props.type) {
    case 'success':
      return 'border-emerald-200 bg-emerald-50 text-emerald-700'
    case 'deleted':
      return 'border-rose-200 bg-rose-50 text-rose-700'
    case 'error':
      return 'border-rose-200 bg-rose-50 text-rose-700'
    case 'warning':
      return 'border-amber-200 bg-amber-50 text-amber-700'
    case 'confirm':
      return 'border-[#ead58a] bg-[#fff8dd] text-[#92700b]'
    case 'info':
    default:
      return 'border-sky-200 bg-sky-50 text-sky-700'
  }
})

const confirmBtnClass = computed(() => {
  if (props.confirmButtonClass) return props.confirmButtonClass

  switch (props.type) {
    case 'success':
      return 'bg-[#2F6B3F] text-white hover:bg-[#255632]'
    case 'deleted':
      return 'bg-rose-600 text-white hover:bg-rose-700'
    case 'error':
      return 'bg-rose-600 text-white hover:bg-rose-700'
    case 'warning':
      return 'bg-[#F7C85C] text-[#243328] hover:bg-[#eab948]'
    case 'confirm':
      return 'bg-[#255632] text-white hover:bg-[#1c4025]'
    case 'info':
    default:
      return 'bg-[#365e7d] text-white hover:bg-[#294a63]'
  }
})

const handleDismiss = () => {
  if (props.type === 'confirm' || props.type === 'warning') {
    emit('cancel')
    return
  }

  emit('close')
}

const handleInput = (event) => {
  const value = event.target?.value ?? ''
  emit('input', value)

  if (inputError.value && value.trim()) {
    inputError.value = ''
  }
}

const handleConfirm = () => {
  if (props.inputRequired && !props.inputValue.trim()) {
    inputError.value = 'Alasan penolakan wajib diisi.'
    nextTick(() => inputRef.value?.focus())
    return
  }

  emit('confirm')
}

const handleBackdropClick = () => {
  if (!props.persistent) {
    handleDismiss()
  }
}

const handleEsc = () => {
  if (!props.persistent && props.show) {
    handleDismiss()
  }
}

watch(
  () => props.show,
  async (newVal) => {
    if (newVal) {
      inputError.value = ''
      document.body.style.overflow = 'hidden'
      await nextTick()
      if (props.inputLabel && inputRef.value) {
        inputRef.value.focus()
      } else if (modalRef.value) {
        modalRef.value.focus()
      }
    } else {
      inputError.value = ''
      document.body.style.overflow = ''
    }
  },
)

onMounted(() => {
  if (props.show) {
    document.body.style.overflow = 'hidden'
  }
})

onBeforeUnmount(() => {
  document.body.style.overflow = ''
})
</script>

<style scoped>
.fade-enter-active {
  transition: opacity 0.2s ease-out;
}

.fade-leave-active {
  transition: opacity 0.22s ease-in;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.fade-enter-active [data-modal-panel] {
  transition:
    transform 0.24s cubic-bezier(0.22, 1, 0.36, 1),
    opacity 0.2s ease-out;
}

.fade-leave-active [data-modal-panel] {
  transition:
    transform 0.18s ease-in,
    opacity 0.18s ease-in;
}

.fade-enter-from [data-modal-panel] {
  opacity: 0;
  transform: translateY(10px) scale(0.98);
}

.fade-leave-to [data-modal-panel] {
  opacity: 0;
  transform: translateY(6px) scale(0.985);
}

@media (prefers-reduced-motion: reduce) {
  .fade-enter-active,
  .fade-leave-active,
  .fade-enter-active [data-modal-panel],
  .fade-leave-active [data-modal-panel] {
    transition-duration: 0.01ms;
  }
}
</style>
