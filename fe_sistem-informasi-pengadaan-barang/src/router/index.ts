import { createRouter, createWebHistory } from 'vue-router'
import biro2Routes from './biro2.router'
import wr2Routes from './wr2.router'
import LoginPage from '../pages/Auth/LoginPage.vue'
import RegisterPage from '../pages/Auth/RegisterPage.vue'
import unitPemohonRoutes from './unitPemohon.router'
import krtRoutes from './krt.router'
import superAdminRoutes from './superAdmin.router'
import { useAuthStore } from '@/stores/auth.store'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      redirect: '/login',
    },
    {
      path: '/login',
      name: 'Login',
      component: LoginPage,
    },
    {
      path: '/register',
      name: 'Register',
      component: RegisterPage,
    },
    {
      path: '/auth/ganti-kata-sandi',
      name: 'ForcePasswordChange',
      component: () => import('../pages/Auth/ForcePasswordChangePage.vue'),
    },
    ...biro2Routes,
    ...wr2Routes,
    ...unitPemohonRoutes,
    ...krtRoutes,
    ...superAdminRoutes,
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // Preview has its own synthetic data and never creates an authenticated session.
  if (import.meta.env.DEV && to.meta.superAdminDemo === true) return true

  if (!auth.initialized) {
    await auth.fetchMe()
  }

  const isPublicRoute = to.name === 'Login' || to.name === 'Register'

  if (isPublicRoute) {
    return auth.isAuthenticated ? auth.homePath : true
  }

  if (!auth.isAuthenticated) {
    return {
      name: 'Login',
      query: { redirect: to.fullPath },
    }
  }

  if (auth.user?.password_reset_required && to.name !== 'ForcePasswordChange') {
    return { name: 'ForcePasswordChange' }
  }
  if (!auth.user?.password_reset_required && to.name === 'ForcePasswordChange') {
    return auth.homePath
  }

  const allowedRoles = to.matched.flatMap((record) => {
    const roles = record.meta.allowedRoles
    return Array.isArray(roles) ? roles.map(String) : []
  })

  if (allowedRoles.length > 0 && !auth.canAccess(allowedRoles)) {
    return { name: 'Biro2AccessDenied' }
  }

  return true
})

export default router
