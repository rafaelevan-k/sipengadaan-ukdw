<template>
  <header
    class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-10 shadow-[0_1px_2px_rgba(0,0,0,0.03)] shrink-0"
  >
    <!-- Left: Breadcrumb & Context -->
    <div class="flex min-w-0 flex-1 items-center">
      <nav class="min-w-0" aria-label="Breadcrumb">
        <ol class="flex min-w-0 items-center overflow-hidden text-sm font-medium tracking-tight">
          <template v-for="(item, index) in breadcrumbs" :key="`${index}-${item.label}`">
            <li class="min-w-0 shrink-0">
              <router-link
                v-if="item.to"
                :to="item.to"
                class="text-[#2F6B3F] hover:underline focus:outline-none focus:ring-2 focus:ring-[#2F6B3F]/30"
              >
                {{ item.label }}
              </router-link>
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

    <!-- Right: Search & Profile -->
    <div class="flex items-center space-x-6">
      <div class="flex items-center space-x-4">
        <span v-if="isKepalaBiro2" class="hidden text-xs font-medium text-gray-400 lg:inline">
          {{ currentDateTime }}
        </span>
        <div v-if="isKepalaBiro2" class="hidden h-6 w-px bg-gray-200 lg:block"></div>
        <div class="flex items-center space-x-2 cursor-pointer group">
          <div class="text-right hidden md:block">
            <p class="text-xs font-bold text-gray-800 leading-tight">{{ accountIdentity.name }}</p>
          </div>
          <div
            class="w-8 h-8 rounded bg-[#2F6B3F] text-white flex items-center justify-center font-bold text-xs uppercase shadow-sm"
            :aria-label="accountIdentity.name"
          >
            {{ accountIdentity.initials }}
          </div>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import { getCurrentDateTime } from '../../../helper/helper'

const route = useRoute()
const currentDateTime = ref(getCurrentDateTime())
const isKepalaBiro2 = computed(() => route.path.startsWith('/biro2/kepala'))
const accountIdentity = computed(() => {
  if (route.path.startsWith('/biro2/logistik')) {
    return { name: 'Unit Logistik', initials: 'UL' }
  }

  if (route.path.startsWith('/biro2/kasir')) {
    return { name: 'Unit Kasir', initials: 'UK' }
  }

  return { name: 'Kepala Biro 2', initials: 'KB2' }
})

const homeRoute = computed(() => {
  if (route.path.startsWith('/biro2/logistik')) return { name: 'LogistikPengajuanMasuk' }
  if (route.path.startsWith('/biro2/kasir')) return { name: 'KasirBeranda' }

  return { name: 'KepalaDashboard' }
})

const breadcrumbs = computed(() => {
  const title = typeof route.meta.title === 'string' ? route.meta.title : 'Utama'
  const subtitle = typeof route.meta.subtitle === 'string' ? route.meta.subtitle : 'Dashboard'
  const isHomeRoute = route.name === homeRoute.value.name
  const items = [{ label: 'Biro 2', to: homeRoute.value }]

  if (!isHomeRoute) items.push({ label: title })

  items.push({ label: subtitle, current: true })

  return items
})
</script>
