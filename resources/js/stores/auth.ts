import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { api, ApiError, closeSession, resetCsrf } from '@/api/client';
import type { User } from '@/types';
import { useCartStore } from './cart';

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null);
  const loaded = ref(false);
  const isAdmin = computed(() => user.value?.role === 'admin');
  const isVerified = computed(() => !!user.value?.email_verified);

  async function fetchMe() {
    try {
      user.value = (await api.get<{ data: User }>('/auth/me')).data;
    } catch {
      user.value = null;
    } finally {
      loaded.value = true;
    }
  }

  async function login(email: string, password: string, remember = false) {
    user.value = (await api.post<{ data: User }>('/auth/login', { email, password, remember })).data;
    resetCsrf();
    await useCartStore().mergeGuest().catch(() => undefined);
  }

  /** Đăng ký không tự đăng nhập: trả về email đã đăng ký để trang hiển thị nhắc kích hoạt. */
  async function register(payload: Record<string, string>): Promise<User> {
    return (await api.post<{ data: User }>('/auth/register', payload)).data;
  }

  /**
   * Giao diện về trạng thái khách ngay, lệnh đăng xuất gửi nền: trang cửa hàng đang tải ảnh và video
   * có thể làm yêu cầu này chậm vài giây. Máy chủ không nhận được thì khôi phục để khách biết mình vẫn đang đăng nhập.
   */
  async function logout() {
    const before = user.value;
    const cart = useCartStore();
    user.value = null;
    cart.reset();
    try {
      await closeSession();
    } catch (e) {
      // Phiên đã hết hạn thì coi như đã đăng xuất.
      if (!(e instanceof ApiError && e.status === 401)) {
        user.value = before;
        cart.load().catch(() => undefined);
        throw e;
      }
    }
    resetCsrf();
  }

  return { user, loaded, isAdmin, isVerified, fetchMe, login, register, logout };
});
