<template>
  <Biro2Layout>
    <AccountSettings
      minimal-hero
      password-only
      :role-label="roleLabel"
      :role-description="roleDescription"
    />
  </Biro2Layout>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import AccountSettings from '../../components/common/AccountSettings.vue'

const route = useRoute()
const isLogistik = computed(() => route.path.startsWith('/biro2/logistik/'))
const roleLabel = computed(() => (isLogistik.value ? 'Logistik & Inventaris' : 'Unit Kasir'))
const roleDescription = computed(() =>
  isLogistik.value
    ? 'Kelola kata sandi akses Logistik & Inventaris Anda.'
    : 'Kelola kata sandi akses Unit Kasir Anda.',
)
</script>
