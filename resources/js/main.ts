import '../css/app.css';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import { router } from './router';
import { takeAfterLogin } from './afterLogin';
import { ApiError, errorMessage, onApiError } from './api/client';
import { useAuthStore } from './stores/auth';
import { useCartStore } from './stores/cart';
import { useUiStore } from './stores/ui';

const app = createApp(App).use(createPinia());
const auth = useAuthStore();

onApiError((e) => {
  if (e.status === 401 && auth.user) {
    // Phiên hết hạn giữa chừng: về trạng thái khách; đang ở trang cần đăng nhập thì mời đăng nhập lại rồi quay về đúng trang đó.
    auth.user = null;
    useCartStore().load().catch(() => undefined);
    const now = router.currentRoute.value;
    if (now.matched.some((r) => r.meta.auth || r.meta.admin)) router.push({ path: '/dang-nhap', query: { redirect: now.fullPath } });
  }
  if (e.status === 403 && e.code === 'account_locked') {
    auth.user = null;
    router.push('/dang-nhap?khoa=1');
  }
  if (e.status === 403 && e.code === 'email_unverified') router.push('/xac-minh-email');
});

// Thao tác nào không tự báo lỗi thì báo ở đây, để không có nút nào bấm vào mà im lặng.
app.config.errorHandler = (e) => {
  console.error(e);
  if (e instanceof ApiError && e.status !== 401) useUiStore().toast(errorMessage(e), 'error');
};

// Vừa cập nhật phiên bản mới, tab đang mở còn trỏ tới tệp cũ: tải lại thẳng trang cần đến (mỗi trang một lần, tránh lặp vô hạn).
router.onError((e, to) => {
  const key = 'cv_reload';
  if (!/dynamically imported module|Importing a module script|preload CSS/i.test(String(e)) || sessionStorage.getItem(key) === to.fullPath) return;
  sessionStorage.setItem(key, to.fullPath);
  location.assign(to.fullPath);
});
router.afterEach((_to, _from, failure) => {
  if (!failure) sessionStorage.removeItem('cv_reload');
});

auth.fetchMe().finally(() => {
  const back = auth.user && location.pathname === '/' ? takeAfterLogin() : null;
  if (back) history.replaceState(null, '', back);
  app.use(router).mount('#app');
  useCartStore().load().catch(() => undefined);
});
