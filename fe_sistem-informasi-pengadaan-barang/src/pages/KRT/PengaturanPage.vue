<template>
  <div class="space-y-6">
    <KRTPageDescriptionCard description="Kelola kata sandi akses Unit KRT Anda." />
    <AccountSettings
      hide-hero
      password-only
      edge-layout
      role-label="Unit KRT"
      role-description="Kelola kata sandi akses Unit KRT Anda."
    />
  </div>
</template>

<script setup lang="ts">
import AccountSettings from '../../components/common/AccountSettings.vue'
import KRTPageDescriptionCard from '../../components/Layouts/KRT/KRTPageDescriptionCard.vue'
</script>
