<template>
  <input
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
import { computed, nextTick } from 'vue'

const MAX_UNSIGNED_INT = 4_294_967_295

const props = withDefaults(
  defineProps<{
    modelValue: number | null
    placeholder?: string
  }>(),
  { placeholder: 'Rp 0' },
)

const emit = defineEmits<{
  'update:modelValue': [value: number | null]
}>()

const formatValue = (value: number | null): string => {
  if (value === null) return ''
  return `Rp ${new Intl.NumberFormat('id-ID').format(value)}`
}

const displayValue = computed(() => formatValue(props.modelValue))

const handleInput = async (event: Event): Promise<void> => {
  const input = event.target as HTMLInputElement
  const digits = input.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '')

  if (digits === '') {
    emit('update:modelValue', null)
    input.value = ''
    return
  }

  const parsed = Number(digits)
  const value = Number.isSafeInteger(parsed) ? Math.min(parsed, MAX_UNSIGNED_INT) : MAX_UNSIGNED_INT
  emit('update:modelValue', value)

  await nextTick()
  input.value = formatValue(value)
}

const restoreFormattedValue = (event: FocusEvent): void => {
  const input = event.target as HTMLInputElement
  input.value = displayValue.value
}
</script>
