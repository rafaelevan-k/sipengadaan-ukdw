import { createRouter, createWebHistory } from 'vue-router';
import biro2Routes from './biro2.router';
import LoginPage from '../pages/Auth/LoginPage.vue';
import RegisterPage from '../pages/Auth/RegisterPage.vue';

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
    ...biro2Routes
  ]
});

export default router;
