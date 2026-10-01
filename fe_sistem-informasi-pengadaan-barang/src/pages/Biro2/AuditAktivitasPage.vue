<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
          Log aktivitas seluruh aktor sistem pengadaan
        </p>
      </div>
      <div class="px-8 py-6"><Biro2AuditAktivitas /></div>
    </div>
  </Biro2Layout>
</template>
<script setup>
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import Biro2AuditAktivitas from '../../components/common/Biro2AuditAktivitas.vue'
</script>
