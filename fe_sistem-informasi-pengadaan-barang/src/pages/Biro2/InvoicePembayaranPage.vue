<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <h1 class="text-xl font-light tracking-tight text-gray-900">Invoice & Pembayaran</h1>
        <p class="text-[11px] text-gray-400 mt-1 uppercase tracking-widest">Tabel invoice, status pembayaran, dan monitoring overdue</p>
      </div>
      <div class="px-8 py-6"><Biro2InvoicePembayaran /></div>
    </div>
  </Biro2Layout>
</template>
<script setup>
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import Biro2InvoicePembayaran from '../../components/common/Biro2InvoicePembayaran.vue'
</script>
