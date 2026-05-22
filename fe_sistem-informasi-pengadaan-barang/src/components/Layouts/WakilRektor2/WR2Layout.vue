<template>
  <div class="min-h-screen bg-[#F4F5F7] flex font-sans text-[#1E293B]">
    <WR2Sidebar />
    
    <div class="flex-1 flex flex-col min-h-screen min-w-0 h-screen overflow-y-auto">
      <WR2Navbar />
      
      <main class="flex-1 p-8">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import WR2Sidebar from './WR2Sidebar.vue';
import WR2Navbar from './WR2Navbar.vue';
</script>
