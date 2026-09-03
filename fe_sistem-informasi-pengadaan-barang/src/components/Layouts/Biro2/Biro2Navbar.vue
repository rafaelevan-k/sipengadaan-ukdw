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

      <div class="h-4 w-px bg-gray-300 mx-4"></div>

      <select
        class="text-xs border border-gray-200 rounded px-2 py-1 bg-gray-50 text-gray-700 font-semibold tracking-tight focus:outline-none focus:border-[#2F6B3F] cursor-pointer"
      >
        <option>Tahun Anggaran 2026</option>
        <option>Tahun Anggaran 2025</option>
      </select>
    </div>

    <!-- Right: Search & Profile -->
    <div class="flex items-center space-x-6">
      <div class="flex items-center space-x-4">
        <button class="relative text-gray-500 hover:text-[#2F6B3F] transition-colors">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
            ></path>
          </svg>
          <span
            class="absolute top-0 right-0.5 w-2 h-2 bg-rose-500 rounded-full border border-white"
          ></span>
        </button>
        <div class="h-6 w-px bg-gray-200"></div>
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
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()

const dashboardRoute = computed(() => {
  if (route.path.startsWith('/biro2/logistik')) return { name: 'LogistikDashboard' }
  if (route.path.startsWith('/biro2/kasir')) return { name: 'KasirDashboard' }

  return { name: 'KepalaDashboard' }
})
</script>
