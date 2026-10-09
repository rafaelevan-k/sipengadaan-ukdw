<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
          Status distribusi, konfirmasi penerimaan, dan distribusi tertunda
        </p>
      </div>
      <div class="px-8 py-6"><Biro2DistribusiBarang /></div>
    </div>
  </Biro2Layout>
</template>
<script setup>
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import Biro2DistribusiBarang from '../../components/common/Biro2DistribusiBarang.vue'

</script>
