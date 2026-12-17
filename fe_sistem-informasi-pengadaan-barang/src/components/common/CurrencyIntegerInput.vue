<template>
  <input
    ref="inputRef"
    type="text"
    inputmode="numeric"
    autocomplete="off"
    :value="displayValue"
    :placeholder="placeholder"
    @input="handleInput"
    @blur="restoreFormattedValue"
  />
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'

const MAX_UNSIGNED_INT = 4_294_967_295

const props = withDefaults(
  defineProps<{
    modelValue: number | string | null | undefined
    placeholder?: string
    // Batas nilai; nilai di atas max dipotong, nilai di bawah min ditandai tidak valid oleh browser.
    max?: number
    min?: number | null
  }>(),
  { placeholder: 'Rp 0', max: MAX_UNSIGNED_INT, min: null },
)

const emit = defineEmits<{
  'update:modelValue': [value: number | null]
}>()

const inputRef = ref<HTMLInputElement | null>(null)

const normalizedValue = (value: number | string | null | undefined): number | null => {
  if (value === null || value === undefined || value === '') return null
  const parsed = Number(value)
  return Number.isFinite(parsed) ? Math.trunc(parsed) : null
}

const formatValue = (value: number | null): string => {
  if (value === null) return ''
  return `Rp ${new Intl.NumberFormat('id-ID').format(value)}`
}

const displayValue = computed(() => formatValue(normalizedValue(props.modelValue)))

const syncValidity = (): void => {
  const input = inputRef.value
  if (!input) return

  const value = normalizedValue(props.modelValue)
  const tooSmall = props.min !== null && value !== null && value < props.min
  input.setCustomValidity(
    tooSmall ? `Nilai minimal Rp ${new Intl.NumberFormat('id-ID').format(props.min as number)}.` : '',
  )
}

watch(() => [props.modelValue, props.min], syncValidity)
onMounted(syncValidity)

const handleInput = async (event: Event): Promise<void> => {
  const input = event.target as HTMLInputElement
  const digits = input.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '')

  if (digits === '') {
    emit('update:modelValue', null)
    input.value = ''
    return
  }

  const parsed = Number(digits)
  const value = Number.isSafeInteger(parsed) ? Math.min(parsed, props.max) : props.max
  emit('update:modelValue', value)

  await nextTick()
  input.value = formatValue(value)
}

const restoreFormattedValue = (event: FocusEvent): void => {
  const input = event.target as HTMLInputElement
  input.value = displayValue.value
}
</script>
