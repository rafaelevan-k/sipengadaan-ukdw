<template>
  <Teleport to="body">
    <Transition name="fade">
      <div
        v-if="show"
        class="fixed inset-0 z-[9999] flex items-center justify-center p-4 md:p-6"
        @keydown.esc="handleEsc"
        tabindex="0"
        ref="modalRef"
      >
        <!-- Backdrop -->
        <div
          class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
          @click="handleBackdropClick"
        ></div>

        <!-- Modal Content -->
        <div
          data-modal-panel
          class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm flex flex-col overflow-hidden text-center z-10"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="titleId"
        >
          <div class="px-6 pt-8 pb-6">
            <!-- Icon based on type -->
            <div
              class="mx-auto flex items-center justify-center w-16 h-16 rounded-full mb-5"
              :class="iconContainerClass"
            >
              <!-- Success -->
              <svg
                v-if="type === 'success' || type === 'deleted'"
                class="w-8 h-8"
                :class="type === 'deleted' ? 'text-rose-600' : 'text-emerald-600'"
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
                class="w-8 h-8 text-rose-600"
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
                class="w-8 h-8 text-amber-600"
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
              <svg
                v-else
                class="w-8 h-8 text-blue-600"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                />
              </svg>
            </div>

            <h3 :id="titleId" class="text-lg font-bold text-slate-800 mb-2">{{ title }}</h3>
            <p class="text-sm text-slate-500 leading-relaxed">{{ message }}</p>
          </div>

          <!-- Action Buttons -->
          <div class="px-6 pb-6 pt-2 flex flex-col sm:flex-row gap-3 justify-center">
            <button
              v-if="type === 'confirm' || type === 'warning'"
              @click="$emit('cancel')"
              class="flex-1 px-4 py-2.5 bg-white border border-slate-300 text-slate-700 font-bold rounded-lg hover:bg-slate-50 transition-colors text-sm focus:outline-none focus:ring-2 focus:ring-slate-200"
            >
              {{ cancelText }}
            </button>
            <button
              @click="$emit('confirm')"
              class="flex-1 px-4 py-2.5 text-white font-bold rounded-lg transition-colors text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2"
              :class="confirmBtnClass"
            >
              {{ confirmText }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, watch, ref, onMounted, nextTick } from 'vue'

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
})

const emit = defineEmits(['confirm', 'cancel', 'close'])

const modalRef = ref(null)
const titleId = computed(() => `alert-title-${Math.random().toString(36).substring(2, 9)}`)

const iconContainerClass = computed(() => {
  switch (props.type) {
    case 'success':
      return 'bg-emerald-100'
    case 'deleted':
      return 'bg-rose-100'
    case 'error':
      return 'bg-rose-100'
    case 'warning':
      return 'bg-amber-100'
    case 'confirm':
      return 'bg-amber-100'
    case 'info':
    default:
      return 'bg-blue-100'
  }
})

const confirmBtnClass = computed(() => {
  if (props.confirmButtonClass) return props.confirmButtonClass

  switch (props.type) {
    case 'success':
      return 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-600'
    case 'deleted':
      return 'bg-rose-600 hover:bg-rose-700 focus:ring-rose-600'
    case 'error':
      return 'bg-rose-600 hover:bg-rose-700 focus:ring-rose-600'
    case 'warning':
      return 'bg-[#F7C85C] text-slate-900 hover:bg-[#eab308] focus:ring-[#F7C85C]'
    case 'confirm':
      return 'bg-[#255632] hover:bg-[#1c4025] focus:ring-[#255632]'
    case 'info':
    default:
      return 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-600'
  }
})

const handleBackdropClick = () => {
  if (!props.persistent) {
    if (props.type === 'confirm' || props.type === 'warning') {
      emit('cancel')
    } else {
      emit('close')
    }
  }
}

const handleEsc = () => {
  if (!props.persistent && props.show) {
    if (props.type === 'confirm' || props.type === 'warning') {
      emit('cancel')
    } else {
      emit('close')
    }
  }
}

watch(
  () => props.show,
  async (newVal) => {
    if (newVal) {
      document.body.style.overflow = 'hidden'
      await nextTick()
      if (modalRef.value) {
        modalRef.value.focus()
      }
    } else {
      document.body.style.overflow = ''
    }
  },
)

onMounted(() => {
  if (props.show) {
    document.body.style.overflow = 'hidden'
  }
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
    transform 0.38s cubic-bezier(0.34, 1.56, 0.64, 1),
    opacity 0.2s ease-out;
}

.fade-leave-active [data-modal-panel] {
  transition:
    transform 0.22s cubic-bezier(0.4, 0, 1, 1),
    opacity 0.18s ease-in;
}

.fade-enter-from [data-modal-panel] {
  opacity: 0;
  transform: scale(0.78) translateY(18px);
}

.fade-leave-to [data-modal-panel] {
  opacity: 0;
  transform: scale(0.78) translateY(18px);
}
</style>
