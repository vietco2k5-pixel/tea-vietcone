import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import ShopLayout from '@/layouts/ShopLayout.vue';

export const routes: RouteRecordRaw[] = [
  {
    path: '/',
    component: ShopLayout,
    children: [{ path: '', component: { template: '<div class="container-page py-20"><h1 class="text-4xl">Chè Việt Tân Cương</h1></div>' } }],
  },
];

export const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: (to, _from, saved) => saved ?? (to.hash ? { el: to.hash } : { top: 0 }),
});
