import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { errorMessage } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';

/** Nút đăng xuất dùng chung: khóa nút trong lúc chờ máy chủ, xong thì chuyển trang. */
export function useLogout(to = '/') {
  const auth = useAuthStore();
  const ui = useUiStore();
  const router = useRouter();
  const loggingOut = ref(false);

  async function logout() {
    if (loggingOut.value) return;
    loggingOut.value = true;
    try {
      await auth.logout();
      await router.push(to);
    } catch (e) {
      ui.toast(errorMessage(e), 'error');
    } finally {
      loggingOut.value = false;
    }
  }

  return { loggingOut, logout };
}
