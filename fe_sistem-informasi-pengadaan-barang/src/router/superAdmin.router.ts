import type { RouteRecordRaw } from 'vue-router'
import SuperAdminLayout from '@/components/Layouts/SuperAdmin/SuperAdminLayout.vue'

const children = (demo = false): RouteRecordRaw[] => [
  { path: '', redirect: { name: demo ? 'SuperAdminDemoAkun' : 'SuperAdminKontrolAkun' } },
  {
    path: 'kontrol-akun',
    name: demo ? 'SuperAdminDemoAkun' : 'SuperAdminKontrolAkun',
    component: () => import('@/pages/SuperAdmin/KontrolAkunPage.vue'),
    meta: { title: 'Sistem', subtitle: 'Kontrol Akun' },
  },
  {
    path: 'kontrol-unit',
    name: demo ? 'SuperAdminDemoUnit' : 'SuperAdminKontrolUnit',
    component: () => import('@/pages/SuperAdmin/KontrolUnitPage.vue'),
    meta: { title: 'Sistem', subtitle: 'Kontrol Unit' },
  },
]

const routes: RouteRecordRaw[] = [
  {
    path: '/super-admin',
    component: SuperAdminLayout,
    meta: { allowedRoles: ['super_admin'] },
    children: children(),
  },
]

// Omitted from production builds; no API requests or real account changes in this preview.
if (import.meta.env.DEV) {
  routes.push({
    path: '/super-admin/demo',
    component: SuperAdminLayout,
    meta: { superAdminDemo: true },
    children: children(true),
  })
}

export default routes
