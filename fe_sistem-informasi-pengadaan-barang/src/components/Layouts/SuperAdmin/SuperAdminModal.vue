<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import SuperAdminIcon from './SuperAdminIcon.vue'

const props = withDefaults(
  defineProps<{ open: boolean; title: string; busy?: boolean; wide?: boolean }>(),
  { busy: false, wide: false },
)
const emit = defineEmits<{ close: [] }>()
const dialog = ref<HTMLDialogElement | null>(null)
const titleId = useId()
let previousOverflow: string | null = null

function unlockScroll() {
  if (previousOverflow !== null) document.body.style.overflow = previousOverflow
  previousOverflow = null
}

function syncDialog() {
  if (props.open && dialog.value && !dialog.value.open) {
    previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    dialog.value.showModal()
  } else if (!props.open && dialog.value?.open) {
    dialog.value.close()
    unlockScroll()
  }
}

function close() {
  if (!props.busy) emit('close')
}

function onBackdrop(event: MouseEvent) {
  const element = dialog.value
  if (!element || event.target !== element) return
  const bounds = element.getBoundingClientRect()
  if (
    event.clientX < bounds.left ||
    event.clientX > bounds.right ||
    event.clientY < bounds.top ||
    event.clientY > bounds.bottom
  )
    close()
}

watch(() => props.open, syncDialog, { flush: 'post' })
onMounted(syncDialog)
onBeforeUnmount(() => {
  dialog.value?.close()
  unlockScroll()
})
</script>

<template>
  <dialog
    ref="dialog"
    class="sa-dialog"
    :class="{ 'sa-dialog-wide': wide }"
    :aria-labelledby="titleId"
    :aria-busy="busy"
    @cancel.prevent="close"
    @click="onBackdrop"
  >
    <header class="sa-dialog-header">
      <h2 :id="titleId">{{ title }}</h2>
      <button
        type="button"
        class="sa-icon-button"
        aria-label="Tutup dialog"
        :disabled="busy"
        @click="close"
      >
        <SuperAdminIcon name="close" />
      </button>
    </header>
    <div class="sa-dialog-body"><slot /></div>
    <footer v-if="$slots.footer" class="sa-dialog-footer"><slot name="footer" /></footer>
  </dialog>
</template>
