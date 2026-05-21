<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <h1 class="text-xl font-light tracking-tight text-gray-900">Distribusi Barang</h1>
        <p class="text-[11px] text-gray-400 mt-1 uppercase tracking-widest">Status distribusi, konfirmasi penerimaan, dan distribusi tertunda</p>
      </div>
      <div class="px-8 py-6"><Biro2DistribusiBarang /></div>
    </div>
  </Biro2Layout>
</template>
<script setup>
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import Biro2DistribusiBarang from '../../components/common/Biro2DistribusiBarang.vue'
</script>
