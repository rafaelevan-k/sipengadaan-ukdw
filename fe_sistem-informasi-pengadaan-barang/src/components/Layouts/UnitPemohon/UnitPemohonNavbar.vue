<template>
  <header class="bg-white border-b border-gray-200 sticky top-0 z-50 hidden md:block">
    <div class="flex items-center justify-between px-6 py-3">
      <!-- Left side (breadcrumbs) -->
      <div class="flex-1 flex items-center">
        <nav class="flex text-sm font-medium text-gray-500 tracking-tight">
          <router-link to="/unit-pemohon/ajukan-pengadaan" class="text-[#2F6B3F] hover:underline cursor-pointer">Unit Pemohon</router-link>
          <span class="mx-2 text-gray-400">/</span>
          <span class="text-[#2F6B3F] cursor-default">{{ route.meta?.title || 'Utama' }}</span>
          <span class="mx-2 text-gray-400">/</span>
          <span class="text-gray-800">{{ route.meta?.subtitle || 'Dashboard' }}</span>
        </nav>
      </div>

      <!-- Right side -->
      <div class="flex items-center gap-4">
        <!-- Notifications -->
        <button class="relative p-1.5 text-gray-400 hover:text-gray-600 transition-colors rounded-full hover:bg-gray-100">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
          <span class="absolute top-1 right-1.5 w-2 h-2 bg-rose-500 rounded-full border-2 border-white"></span>
        </button>

        <!-- Profile Dropdown -->
        <div class="flex items-center gap-2 cursor-pointer p-1 pr-2 rounded-full hover:bg-gray-50 transition-colors border border-transparent hover:border-gray-200">
          <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#2F6B3F] to-[#1e4a2a] flex items-center justify-center text-white font-bold text-xs shadow-sm">
            UP
          </div>
          <div class="hidden sm:block text-left">
            <p class="text-xs font-bold text-gray-800 leading-none mb-0.5">Fakultas Teknologi Informasi</p>
            <p class="text-[10px] text-gray-500 leading-none">Unit Pemohon</p>
          </div>
          <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </div>
      </div>
    </div>
  </header>

  <!-- Mobile Header -->
  <header class="bg-gradient-to-r from-[#2F6B3F] to-[#1e4a2a] sticky top-0 z-50 md:hidden shadow-md">
    <div class="flex items-center justify-between px-4 py-3">
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded bg-white p-1 flex items-center justify-center shadow-sm shrink-0">
          <img src="@/assets/logo-ukdw.svg" alt="Logo UKDW" class="w-full h-full object-contain">
        </div>
        <div>
          <h1 class="text-white font-bold text-[11px] tracking-wide leading-tight">Universitas Kristen<br>Duta Wacana</h1>
        </div>
      </div>
      <button class="relative p-1.5 text-white transition-colors">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full border border-[#2F6B3F]"></span>
      </button>
    </div>
  </header>
</template>

<script setup>
import { useRoute } from 'vue-router'

const route = useRoute()
</script>
