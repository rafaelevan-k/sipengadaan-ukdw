<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import SidebarUserFooter from '@/components/SidebarUserFooter.vue'
import { useAuthStore } from '@/stores/auth.store'
import { useSuperAdminStore } from '@/stores/superAdmin.store'
import { getCurrentDateTime } from '@/helper/helper'
import SuperAdminIcon from './SuperAdminIcon.vue'
import SuperAdminModal from './SuperAdminModal.vue'
import '@/assets/super-admin.css'

const auth = useAuthStore()
const store = useSuperAdminStore()
const route = useRoute()
const mobileOpen = ref(false)
const showRestore = ref(false)
const menuToggle = ref<HTMLButtonElement | null>(null)
const menuClose = ref<HTMLButtonElement | null>(null)
const currentDateTime = ref(getCurrentDateTime())
const demo = computed(() => import.meta.env.DEV && route.meta.superAdminDemo === true)
const root = computed(() => (demo.value ? '/super-admin/demo' : '/super-admin'))
const name = computed(() => (demo.value ? 'Super Admin Demo' : (auth.user?.name ?? 'Super Admin')))
const initials = computed(() =>
  name.value.includes('@')
    ? 'SA'
    : name.value
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase(),
)
const menu = computed(() => [
  { path: `${root.value}/kontrol-akun`, label: 'Kontrol Akun', icon: 'accounts' as const },
  { path: `${root.value}/kontrol-unit`, label: 'Kontrol Unit', icon: 'unit' as const },
])

watch(demo, (value) => void store.initialize(value), { immediate: true })
watch(
  () => route.fullPath,
  () => {
    mobileOpen.value = false
  },
)
watch(mobileOpen, async (open) => {
  await nextTick()
  if (open) menuClose.value?.focus()
  else menuToggle.value?.focus()
})

async function restore() {
  await store.restoreDemo()
  showRestore.value = false
}
</script>

<template>
  <div class="sa-shell">
    <a class="sa-skip-link" href="#super-admin-content">Langsung ke konten</a>
    <button
      v-if="mobileOpen"
      class="sa-nav-backdrop"
      aria-label="Tutup menu"
      @click="mobileOpen = false"
    ></button>
    <aside
      id="super-admin-navigation"
      class="sa-sidebar"
      :class="{ 'sa-sidebar-open': mobileOpen }"
      aria-label="Menu Super Admin"
      @keydown.esc="mobileOpen = false"
    >
      <div class="sa-sidebar-header">
        <div class="sa-brand">
          <img src="@/assets/logo-ukdw.svg" alt="Logo UKDW" />
          <span>Universitas Kristen<br />Duta Wacana</span>
          <button
            ref="menuClose"
            class="sa-icon-button sa-mobile-close"
            type="button"
            aria-label="Tutup menu"
            @click="mobileOpen = false"
          >
            <SuperAdminIcon name="close" />
          </button>
        </div>
        <div class="sa-role">
          <h2>Super Admin</h2>
          <p>Sistem Informasi Pengadaan</p>
        </div>
      </div>
      <div class="sa-sidebar-divider" aria-hidden="true"></div>
      <nav class="sa-navigation" aria-label="Administrasi sistem">
        <p>Administrasi sistem</p>
        <RouterLink
          v-for="item in menu"
          :key="item.path"
          :to="item.path"
          :aria-current="route.path === item.path ? 'page' : undefined"
          ><SuperAdminIcon :name="item.icon" />{{ item.label }}</RouterLink
        >
      </nav>
      <div v-if="demo" class="sa-demo-footer">
        <RouterLink to="/login" class="sa-demo-exit">
          Kembali ke login <SuperAdminIcon name="arrow" />
        </RouterLink>
      </div>
      <SidebarUserFooter v-else />
    </aside>
    <div class="sa-workspace" :inert="mobileOpen || undefined">
      <header class="sa-topbar">
        <button
          ref="menuToggle"
          type="button"
          class="sa-icon-button sa-menu-toggle"
          aria-label="Buka menu"
          :aria-expanded="mobileOpen"
          aria-controls="super-admin-navigation"
          @click="mobileOpen = !mobileOpen"
        >
          <SuperAdminIcon name="menu" />
        </button>
        <nav aria-label="Breadcrumb" class="sa-breadcrumb">
          <ol>
            <li><RouterLink :to="`${root}/kontrol-akun`">Super Admin</RouterLink></li>
            <li aria-hidden="true" class="sa-breadcrumb-section">/</li>
            <li class="sa-breadcrumb-section sa-breadcrumb-parent">
              {{ route.meta.title || 'Sistem' }}
            </li>
            <li aria-hidden="true">/</li>
            <li class="sa-breadcrumb-current" aria-current="page">{{ route.meta.subtitle }}</li>
          </ol>
        </nav>
        <div class="sa-topbar-account">
          <span class="sa-topbar-date">{{ currentDateTime }}</span>
          <div class="sa-topbar-divider" aria-hidden="true"></div>
          <div class="sa-profile">
            <p class="sa-profile-name" :title="name">{{ name }}</p>
            <span class="sa-avatar" aria-label="Super Admin">{{ initials }}</span>
          </div>
        </div>
      </header>
      <div v-if="demo" class="sa-demo-banner">
        <span
          ><strong>Mode demo.</strong> Data contoh; reset dan merger tidak mengubah akun asli atau
          mengirim email. Perubahan tersimpan di tab ini.</span
        ><button
          type="button"
          :disabled="store.saving || store.loading || !store.loaded"
          @click="showRestore = true"
        >
          Pulihkan data demo
        </button>
      </div>
      <main id="super-admin-content" class="sa-content" tabindex="-1"><slot /><RouterView /></main>
    </div>
    <SuperAdminModal
      :open="showRestore"
      title="Pulihkan data demo?"
      :busy="store.saving"
      @close="showRestore = false"
    >
      <p>
        Nama unit, hasil merger, dan status reset pada data contoh akan dikembalikan ke kondisi
        awal.
      </p>
      <template #footer
        ><button
          type="button"
          class="sa-button sa-button-secondary"
          :disabled="store.saving"
          @click="showRestore = false"
        >
          Batalkan</button
        ><button
          type="button"
          class="sa-button sa-button-primary"
          :disabled="store.saving"
          @click="restore"
        >
          Pulihkan data
        </button></template
      >
    </SuperAdminModal>
  </div>
</template>
