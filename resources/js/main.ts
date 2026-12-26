import '../css/app.css';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import { router } from './router';
import { takeAfterLogin } from './afterLogin';
import { onApiError } from './api/client';
import { useAuthStore } from './stores/auth';
import { useCartStore } from './stores/cart';

const app = createApp(App).use(createPinia());
const auth = useAuthStore();

onApiError((e) => {
  if (e.status === 401) auth.user = null;
  if (e.status === 403 && e.code === 'account_locked') {
    auth.user = null;
    router.push('/dang-nhap?khoa=1');
  }
  if (e.status === 403 && e.code === 'email_unverified') router.push('/xac-minh-email');
});

auth.fetchMe().finally(() => {
  const back = auth.user && location.pathname === '/' ? takeAfterLogin() : null;
  if (back) history.replaceState(null, '', back);
  app.use(router).mount('#app');
  useCartStore().load().catch(() => undefined);
});
