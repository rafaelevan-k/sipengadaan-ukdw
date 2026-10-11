<template>
  <header
    class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-10 shadow-[0_1px_2px_rgba(0,0,0,0.03)] shrink-0"
  >
    <div class="flex min-w-0 flex-1 items-center">
      <nav class="min-w-0" aria-label="Breadcrumb">
        <ol class="flex min-w-0 items-center overflow-hidden text-sm font-medium tracking-tight">
          <template v-for="(item, index) in breadcrumbs" :key="`${index}-${item.label}`">
            <li class="min-w-0 shrink-0">
              <RouterLink
                v-if="item.to"
                :to="item.to"
                class="text-[#2F6B3F] hover:underline focus:outline-none focus:ring-2 focus:ring-[#2F6B3F]/30"
              >
                {{ item.label }}
              </RouterLink>
              <span
                v-else
                class="block max-w-40 truncate"
                :class="item.current ? 'text-gray-800' : 'text-[#2F6B3F]'"
                :aria-current="item.current ? 'page' : undefined"
              >
                {{ item.label }}
              </span>
            </li>
            <li
              v-if="index < breadcrumbs.length - 1"
              class="mx-2 shrink-0 text-gray-400"
              aria-hidden="true"
            >
              /
            </li>
          </template>
        </ol>
      </nav>
    </div>

    <div class="flex items-center space-x-6">
      <div class="flex items-center space-x-2">
        <div class="hidden text-right md:block">
          <p class="text-xs font-bold leading-tight text-gray-800">{{ accountName }}</p>
        </div>
        <div
          class="flex h-8 w-8 items-center justify-center rounded bg-[#2F6B3F] text-xs font-bold uppercase text-white shadow-sm"
          :aria-label="accountName"
        >
          {{ accountInitials }}
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { getJson } from '@/services/api'
import { useAuthStore } from '@/stores/auth.store'
import { useRoute } from 'vue-router'

const auth = useAuthStore()
const route = useRoute()
const unitOptions = ref([])
const homeRoute = { name: 'UnitPemohonAjukanPengadaan' }

const accountName = computed(() => {
  const accountUnit = auth.user?.unit?.trim()
  if (!accountUnit) return 'Unit Pemohon'

  const matchingUnit = unitOptions.value.find(
    (unit) =>
      unit.code.toLocaleLowerCase() === accountUnit.toLocaleLowerCase() ||
      unit.name.toLocaleLowerCase() === accountUnit.toLocaleLowerCase(),
  )

  return matchingUnit?.name ?? accountUnit
})
const accountInitials = computed(
  () =>
    accountName.value
      .trim()
      .split(/\s+/)
      .map((word) => word[0])
      .join('')
      .slice(0, 3)
      .toLocaleUpperCase() || 'UP',
)

const loadUnitOptions = async () => {
  try {
    const response = await getJson('/api/v1/unit-kerja')
    unitOptions.value = Array.isArray(response.data) ? response.data : []
  } catch {
    unitOptions.value = []
  }
}

const breadcrumbs = computed(() => {
  const title = typeof route.meta.title === 'string' ? route.meta.title : 'Utama'
  const subtitle = typeof route.meta.subtitle === 'string' ? route.meta.subtitle : 'Dashboard'
  const items = [{ label: 'Unit Pemohon', to: homeRoute }]

  if (title !== 'Utama') items.push({ label: title })

  items.push({ label: subtitle, current: true })

  return items
})

onMounted(loadUnitOptions)
</script>
