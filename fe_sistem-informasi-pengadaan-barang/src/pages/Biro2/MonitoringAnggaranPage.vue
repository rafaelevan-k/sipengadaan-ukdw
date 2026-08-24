<template>
  <Biro2Layout>
    <div class="min-h-full bg-gray-50">
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <h1 class="text-xl font-light tracking-tight text-gray-900">Monitoring Anggaran</h1>
        <p class="mt-1 text-sm uppercase tracking-widest text-gray-400">
          Realisasi anggaran per unit
        </p>
      </div>
      <div class="px-5 py-6 lg:px-8">
        <Biro2BudgetMonitoring />
      </div>
    </div>
  </Biro2Layout>
</template>

<script setup lang="ts">
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import Biro2BudgetMonitoring from '../../components/common/Biro2BudgetMonitoring.vue'
</script>
