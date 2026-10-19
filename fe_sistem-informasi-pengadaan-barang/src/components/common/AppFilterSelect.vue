<template>
  <div ref="control" class="app-filter-select" :class="$attrs.class" :style="$attrs.style">
    <button
      ref="trigger"
      v-bind="buttonAttributes"
      type="button"
      class="app-filter-select-trigger"
      :class="{ 'is-open': isOpen }"
      :disabled="disabled"
      :aria-label="accessibleLabel"
      :title="String(selectedOption?.label ?? placeholder)"
      :role="searchable ? undefined : 'combobox'"
      aria-haspopup="listbox"
      :aria-expanded="isOpen"
      :aria-controls="listId"
      :aria-activedescendant="isOpen ? activeOptionId : undefined"
      @click="toggleMenu"
      @keydown="handleTriggerKeydown"
    >
      <span class="app-filter-select-value">{{ selectedOption?.label ?? placeholder }}</span>
      <svg
        class="app-filter-select-chevron"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 9l6 6 6-6" />
      </svg>
    </button>

    <Teleport to="body">
      <div v-if="isOpen" ref="menu" class="app-filter-menu" :style="menuStyle">
        <div class="app-filter-menu-heading">
          <span>{{ label }}</span>
        </div>
        <div v-if="searchable" class="app-filter-menu-search">
          <input
            ref="searchInput"
            v-model="searchQuery"
            type="text"
            role="combobox"
            class="app-filter-input"
            autocomplete="off"
            :aria-label="searchPlaceholder"
            aria-autocomplete="list"
            :aria-expanded="isOpen"
            :aria-controls="listId"
            :aria-activedescendant="activeOptionId"
            :placeholder="searchPlaceholder"
            @keydown="handleSearchKeydown"
          />
        </div>
        <div
          :id="listId"
          role="listbox"
          :aria-label="label"
          class="app-filter-menu-options"
          :style="optionsStyle"
        >
          <button
            v-for="(option, index) in filteredOptions"
            :id="`${listId}-${index}`"
            :key="`${typeof option.value}:${option.value}:${index}`"
            type="button"
            role="option"
            tabindex="-1"
            class="app-filter-menu-option"
            :class="{
              'is-active': activeIndex === index,
              'is-selected': valuesMatch(option.value, modelValue),
            }"
            :aria-selected="valuesMatch(option.value, modelValue)"
            :disabled="option.disabled"
            @pointerdown.prevent
            @click="selectOption(option)"
            @mouseenter="activeIndex = option.disabled ? activeIndex : index"
          >
            <span>{{ option.label }}</span>
            <svg
              v-if="valuesMatch(option.value, modelValue)"
              class="app-filter-menu-check"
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
          <p v-if="!filteredOptions.length" class="app-filter-menu-empty" role="status">
            {{ searchQuery.trim() ? 'Tidak ada pilihan yang cocok.' : 'Belum ada pilihan.' }}
          </p>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useAttrs, useId, watch } from 'vue'
import type { CSSProperties } from 'vue'

defineOptions({ inheritAttrs: false })

type FilterValue = string | number | null
type FilterOption = { value: FilterValue; label: string | number; disabled?: boolean }

const props = withDefaults(
  defineProps<{
    modelValue?: FilterValue
    options: readonly FilterOption[]
    label?: string
    placeholder?: string
    disabled?: boolean
    searchable?: boolean
    searchPlaceholder?: string
    modelModifiers?: { number?: boolean }
  }>(),
  {
    modelValue: '',
    label: 'Pilih filter',
    placeholder: 'Pilih filter',
    disabled: false,
    searchable: false,
    searchPlaceholder: 'Ketik untuk mencari...',
    modelModifiers: () => ({}),
  },
)

const emit = defineEmits<{
  'update:modelValue': [value: FilterValue]
  change: []
}>()

const attrs = useAttrs()
const buttonAttributes = computed(() =>
  Object.fromEntries(Object.entries(attrs).filter(([key]) => key !== 'class' && key !== 'style')),
)
const control = ref<HTMLElement | null>(null)
const trigger = ref<HTMLButtonElement | null>(null)
const searchInput = ref<HTMLInputElement | null>(null)
const searchQuery = ref('')
const menu = ref<HTMLElement | null>(null)
const listId = `filter-options-${useId()}`
const isOpen = ref(false)
const activeIndex = ref(-1)
const menuStyle = ref<CSSProperties>({})
const optionsStyle = ref<CSSProperties>({})

const valuesMatch = (left: FilterValue, right: FilterValue | undefined): boolean =>
  left === right || (left != null && right != null && String(left) === String(right))

const selectedOption = computed(() =>
  props.options.find((option) => valuesMatch(option.value, props.modelValue)),
)
const filteredOptions = computed(() => {
  const query = searchQuery.value.trim().toLocaleLowerCase()
  if (!props.searchable || !query) return props.options
  return props.options.filter((option) => String(option.label).toLocaleLowerCase().includes(query))
})
const accessibleLabel = computed(() => {
  const label = typeof attrs['aria-label'] === 'string' ? attrs['aria-label'] : props.label
  return `${label}: ${selectedOption.value?.label ?? props.placeholder}`
})
const activeOptionId = computed(() =>
  activeIndex.value >= 0 && filteredOptions.value[activeIndex.value]
    ? `${listId}-${activeIndex.value}`
    : undefined,
)

const positionMenu = () => {
  if (!trigger.value || !isOpen.value) return
  const rect = trigger.value.getBoundingClientRect()
  const viewportHeight = window.visualViewport?.height ?? window.innerHeight
  const viewportWidth = window.visualViewport?.width ?? window.innerWidth
  const below = viewportHeight - rect.bottom - 16
  const above = rect.top - 16
  const opensAbove = below < 240 && above > below
  const useViewport = Math.max(above, below) < 160
  const available = useViewport
    ? Math.max(80, viewportHeight - 24)
    : Math.max(80, opensAbove ? above : below)
  const height = Math.min(menu.value?.scrollHeight ?? 280, available)
  const width = Math.min(Math.max(rect.width, 260), viewportWidth - 24)
  menuStyle.value = {
    left: `${Math.max(12, Math.min(rect.left, viewportWidth - width - 12))}px`,
    top: `${useViewport ? 12 : opensAbove ? Math.max(12, rect.top - height - 8) : rect.bottom + 8}px`,
    width: `${width}px`,
    maxHeight: `${available}px`,
  }
  const headingHeight = props.searchable ? 108 : 48
  optionsStyle.value = { maxHeight: `${Math.max(48, Math.min(224, available - headingHeight))}px` }
}

const scrollActiveOption = () => {
  if (!activeOptionId.value) return
  menu.value
    ?.querySelector<HTMLElement>(`[id="${activeOptionId.value}"]`)
    ?.scrollIntoView({ block: 'nearest' })
}

const closeMenu = (returnFocus = false) => {
  isOpen.value = false
  if (returnFocus) trigger.value?.focus({ preventScroll: true })
}

const openMenu = async (initialQuery = '') => {
  if (props.disabled || isOpen.value) return
  searchQuery.value = initialQuery
  const selectedIndex = filteredOptions.value.findIndex(
    (option) => valuesMatch(option.value, props.modelValue) && !option.disabled,
  )
  activeIndex.value =
    selectedIndex >= 0 ? selectedIndex : filteredOptions.value.findIndex((option) => !option.disabled)
  isOpen.value = true
  positionMenu()
  await nextTick()
  if (!isOpen.value) return
  positionMenu()
  const focusTarget = props.searchable ? searchInput.value : trigger.value
  focusTarget?.focus({ preventScroll: true })
  scrollActiveOption()
}

const toggleMenu = () => (isOpen.value ? closeMenu() : void openMenu())

const selectOption = (option: FilterOption) => {
  if (props.disabled || option.disabled) return
  let value = option.value
  if (props.modelModifiers.number && value !== null && value !== '') {
    const numericValue = Number.parseFloat(String(value))
    if (!Number.isNaN(numericValue)) value = numericValue
  }
  closeMenu(true)
  if (valuesMatch(value, props.modelValue)) return
  emit('update:modelValue', value)
  emit('change')
}

const moveActiveOption = (direction: number) => {
  const length = filteredOptions.value.length
  if (!length) return
  let candidate = activeIndex.value
  for (let count = 0; count < length; count += 1) {
    candidate = (candidate + direction + length) % length
    if (!filteredOptions.value[candidate]?.disabled) {
      activeIndex.value = candidate
      void nextTick(scrollActiveOption)
      return
    }
  }
}

const handleTriggerKeydown = (event: KeyboardEvent) => {
  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault()
    if (isOpen.value) moveActiveOption(event.key === 'ArrowDown' ? 1 : -1)
    else void openMenu()
  } else if (event.key === 'Enter' || event.key === ' ') {
    event.preventDefault()
    if (!isOpen.value) {
      void openMenu()
      return
    }
    const option = filteredOptions.value[activeIndex.value]
    if (option) selectOption(option)
  } else if (isOpen.value && (event.key === 'Home' || event.key === 'End')) {
    event.preventDefault()
    if (event.key === 'Home') {
      activeIndex.value = filteredOptions.value.findIndex((option) => !option.disabled)
    } else {
      let index = filteredOptions.value.length - 1
      while (index >= 0 && filteredOptions.value[index]?.disabled) index -= 1
      activeIndex.value = index
    }
    void nextTick(scrollActiveOption)
  } else if (isOpen.value && event.key === 'Escape') {
    event.preventDefault()
    event.stopPropagation()
    closeMenu(true)
  } else if (event.key === 'Tab') {
    closeMenu()
  } else if (
    props.searchable &&
    event.key.length === 1 &&
    !event.ctrlKey &&
    !event.metaKey &&
    !event.altKey
  ) {
    event.preventDefault()
    void openMenu(event.key)
  }
}

const handleSearchKeydown = (event: KeyboardEvent) => {
  if (event.isComposing) return
  if (event.key === 'Tab') {
    closeMenu(true)
  } else if (['ArrowDown', 'ArrowUp', 'Enter', 'Escape'].includes(event.key)) {
    handleTriggerKeydown(event)
  }
}

const handleOutsidePointer = (event: PointerEvent) => {
  const target = event.target as Node | null
  if (target && !control.value?.contains(target) && !menu.value?.contains(target)) closeMenu()
}
const handleViewportChange = (event: Event) => {
  if (event.target instanceof Node && menu.value?.contains(event.target)) return
  positionMenu()
}
const removeListeners = () => {
  document.removeEventListener('pointerdown', handleOutsidePointer)
  window.removeEventListener('resize', handleViewportChange)
  window.removeEventListener('scroll', handleViewportChange, true)
  window.visualViewport?.removeEventListener('resize', handleViewportChange)
  window.visualViewport?.removeEventListener('scroll', handleViewportChange)
}

watch(
  isOpen,
  (open) => {
    removeListeners()
    if (open) {
      document.addEventListener('pointerdown', handleOutsidePointer)
      window.addEventListener('resize', handleViewportChange)
      window.addEventListener('scroll', handleViewportChange, true)
      window.visualViewport?.addEventListener('resize', handleViewportChange)
      window.visualViewport?.addEventListener('scroll', handleViewportChange)
    }
  },
  { flush: 'sync' },
)
watch(
  filteredOptions,
  () => {
    if (!isOpen.value) return
    activeIndex.value = filteredOptions.value.findIndex(
      (option) => valuesMatch(option.value, props.modelValue) && !option.disabled,
    )
    if (activeIndex.value < 0)
      activeIndex.value = filteredOptions.value.findIndex((option) => !option.disabled)
    void nextTick(positionMenu)
  },
)
watch(
  () => props.disabled,
  (disabled) => {
    if (disabled) closeMenu()
  },
)
onBeforeUnmount(removeListeners)
defineExpose({ focus: () => trigger.value?.focus(), open: openMenu })
</script>
