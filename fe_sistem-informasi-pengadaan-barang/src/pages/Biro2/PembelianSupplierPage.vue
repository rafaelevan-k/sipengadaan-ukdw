<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <h1 v-if="!isKepalaPage" class="text-xl font-light tracking-tight text-gray-900">
          Pembelian
        </h1>
        <p
          :class="
            isKepalaPage
              ? 'text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm'
              : 'mt-1 text-sm uppercase tracking-widest text-gray-400'
          "
        >
          Monitoring supplier, purchase order, dan transaksi pengadaan
        </p>
      </div>
      <div class="px-8 py-6"><Biro2PembelianSupplier /></div>
    </div>
  </Biro2Layout>
</template>
<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import Biro2PembelianSupplier from '../../components/common/Biro2PembelianSupplier.vue'

const route = useRoute()
const isKepalaPage = computed(() => route.path.startsWith('/biro2/kepala/'))
</script>
