<template>
  <header
    class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-10 shadow-[0_1px_2px_rgba(0,0,0,0.03)] shrink-0"
  >
    <!-- Left: Breadcrumb & Context -->
    <div class="flex-1 flex items-center">
      <nav class="flex text-sm font-medium text-gray-500 tracking-tight">
        <router-link :to="dashboardRoute" class="text-[#2F6B3F] hover:underline cursor-pointer"
          >Biro 2</router-link
        >
        <span class="mx-2 text-gray-400">/</span>
        <span class="text-[#2F6B3F] cursor-default">{{ route.meta?.title || 'Utama' }}</span>
        <span class="mx-2 text-gray-400">/</span>
        <span class="text-gray-800">{{ route.meta?.subtitle || 'Dashboard' }}</span>
      </nav>
    </div>

    <!-- Right: Search & Profile -->
    <div class="flex items-center space-x-6">
      <div class="flex items-center space-x-4">
        <span
          v-if="isKepalaBiro2"
          class="hidden text-xs font-medium text-gray-400 lg:inline"
        >
          {{ currentDateTime }}
        </span>
        <div v-if="isKepalaBiro2" class="hidden h-6 w-px bg-gray-200 lg:block"></div>
        <div class="flex items-center space-x-2 cursor-pointer group">
          <div class="text-right hidden md:block">
            <p class="text-xs font-bold text-gray-800 leading-tight">Dr. Budi Santoso</p>
          </div>
          <div
            class="w-8 h-8 rounded bg-[#2F6B3F] text-white flex items-center justify-center font-bold text-xs uppercase shadow-sm"
          >
            BS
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

const dashboardRoute = computed(() => {
  if (route.path.startsWith('/biro2/logistik')) return { name: 'LogistikDashboard' }
  if (route.path.startsWith('/biro2/kasir')) return { name: 'KasirDashboard' }

  return { name: 'KepalaDashboard' }
})
</script>
