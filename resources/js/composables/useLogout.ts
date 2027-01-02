import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';

/** Nút đăng xuất dùng chung: chuyển trang ngay, báo kết quả khi máy chủ trả lời. */
export function useLogout(to = '/') {
  const auth = useAuthStore();
  const ui = useUiStore();
  const router = useRouter();
  const loggingOut = ref(false);

  async function logout() {
    if (loggingOut.value) return;
    loggingOut.value = true;
    try {
      const done = auth.logout();
      await Promise.all([done, router.push(to)]);
      ui.toast('Bạn đã đăng xuất.');
    } catch {
      ui.toast('Chưa đăng xuất được, bạn vẫn đang đăng nhập. Hãy kiểm tra mạng rồi thử lại.', 'error');
    } finally {
      loggingOut.value = false;
    }
  }

  return { loggingOut, logout };
}
