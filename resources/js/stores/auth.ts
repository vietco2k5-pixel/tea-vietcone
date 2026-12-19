import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { api, resetCsrf } from '@/api/client';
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

  async function register(payload: Record<string, string>) {
    user.value = (await api.post<{ data: User }>('/auth/register', payload)).data;
    resetCsrf();
    await useCartStore().mergeGuest().catch(() => undefined);
  }

  async function logout() {
    await api.post('/auth/logout');
    user.value = null;
    resetCsrf();
    useCartStore().reset();
  }

  return { user, loaded, isAdmin, isVerified, fetchMe, login, register, logout };
});
