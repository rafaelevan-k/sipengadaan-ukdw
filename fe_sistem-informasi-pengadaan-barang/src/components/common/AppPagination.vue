<script setup lang="ts">
import { computed } from 'vue'

type PageItem = number | 'ellipsis' | 'last'

const props = withDefaults(
  defineProps<{
    currentPage: number
    lastPage: number
    total: number
    from?: number | null
    to?: number | null
    label?: string
    disabled?: boolean
  }>(),
  {
    from: null,
    to: null,
    label: 'data',
    disabled: false,
  },
)

const emit = defineEmits<{
  change: [page: number]
}>()

const pageItems = computed<PageItem[]>(() => {
  const lastPage = Math.max(1, props.lastPage)
  const currentPage = Math.min(Math.max(1, props.currentPage), lastPage)

  if (lastPage <= 10) {
    return Array.from({ length: lastPage }, (_, index) => index + 1)
  }

  if (currentPage <= 5) {
    return [1, 2, 3, 4, 5, 'ellipsis', 'last']
  }

  if (currentPage >= lastPage - 2) {
    return [1, 'ellipsis', lastPage - 2, lastPage - 1, 'last']
  }

  return [1, 'ellipsis', currentPage - 1, currentPage, currentPage + 1, 'ellipsis', 'last']
})

const canGoPrevious = computed(() => props.currentPage > 1 && !props.disabled)
const canGoNext = computed(() => props.currentPage < props.lastPage && !props.disabled)

const goToPage = (page: number): void => {
  if (props.disabled || page < 1 || page > props.lastPage || page === props.currentPage) return

  emit('change', page)
}
</script>

<template>
  <div
    v-if="lastPage > 1"
    class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
  >
    <p class="text-xs text-gray-500">
      Menampilkan
      <span class="font-bold text-gray-700">{{ from ?? '-' }}-{{ to ?? '-' }}</span>
      dari <span class="font-bold text-gray-700">{{ total }}</span> {{ label }}
    </p>

    <nav class="flex flex-wrap items-center gap-1" aria-label="Navigasi halaman">
      <button
        type="button"
        class="app-button app-button--secondary app-button--small app-button--page"
        :disabled="!canGoPrevious"
        aria-label="Halaman sebelumnya"
        title="Halaman sebelumnya"
        @click="goToPage(currentPage - 1)"
      >
        <span class="hidden sm:inline">Sebelumnya</span>
        <span class="sm:hidden">&larr;</span>
      </button>

      <template v-for="(item, index) in pageItems" :key="`${item}-${index}`">
        <span v-if="item === 'ellipsis'" class="px-1.5 text-xs text-gray-400">...</span>
        <button
          v-else-if="item === 'last'"
          type="button"
          class="app-button app-button--small app-button--page"
          :class="
            currentPage === lastPage
              ? 'app-button--primary'
              : 'app-button--secondary'
          "
          :disabled="disabled"
          :aria-current="currentPage === lastPage ? 'page' : undefined"
          @click="goToPage(lastPage)"
        >
          Last
        </button>
        <button
          v-else
          type="button"
          class="min-w-8 app-button app-button--small app-button--page"
          :class="
            currentPage === item
              ? 'app-button--primary'
              : 'app-button--secondary'
          "
          :disabled="disabled"
          :aria-current="currentPage === item ? 'page' : undefined"
          @click="goToPage(item)"
        >
          {{ item }}
        </button>
      </template>

      <button
        type="button"
        class="app-button app-button--secondary app-button--small app-button--page"
        :disabled="!canGoNext"
        aria-label="Halaman berikutnya"
        title="Halaman berikutnya"
        @click="goToPage(currentPage + 1)"
      >
        <span class="hidden sm:inline">Berikutnya</span>
        <span class="sm:hidden">&rarr;</span>
      </button>
    </nav>
  </div>
</template>
