import { createRouter, createWebHistory } from 'vue-router';
import biro2Routes from './biro2.router';
import wr2Routes from './wr2.router';
import LoginPage from '../pages/Auth/LoginPage.vue';
import RegisterPage from '../pages/Auth/RegisterPage.vue';
import unitPemohonRoutes from './unitPemohon.router';
import krtRoutes from './krt.router';

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      redirect: '/login'
    },
    {
      path: '/login',
      name: 'Login',
      component: LoginPage
    },
    {
      path: '/register',
      name: 'Register',
      component: RegisterPage
    },
    ...biro2Routes,
    ...wr2Routes,
    ...unitPemohonRoutes,
    ...krtRoutes
  ]
});

// Route guard berbasis role baru akan diaktifkan setelah autentikasi tersedia.
// Metadata allowedRoles pada setiap route tetap disimpan sebagai persiapan integrasi auth.

export default router;
