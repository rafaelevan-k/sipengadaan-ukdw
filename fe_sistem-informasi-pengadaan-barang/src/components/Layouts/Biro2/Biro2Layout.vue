<template>
  <div class="min-h-screen bg-[#F4F5F7] flex font-sans text-[#1E293B]">
    <Biro2Sidebar />
    
    <div class="flex-1 flex flex-col min-h-screen min-w-0">
      <Biro2Navbar />
      
      <main class="flex-1">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import Biro2Sidebar from './Biro2Sidebar.vue';
import Biro2Navbar from './Biro2Navbar.vue';
</script>
