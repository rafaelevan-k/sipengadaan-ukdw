<template>
  <Biro2Layout>
    <div class="min-h-full bg-gray-50">
      <div class="border-b border-gray-200 bg-white px-5 py-4 lg:px-8">
        <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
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
