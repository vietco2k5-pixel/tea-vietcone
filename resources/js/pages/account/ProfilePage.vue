<script setup lang="ts">
import { api } from '@/api/client';
import type { User } from '@/types';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { useForm } from '@/composables/useForm';
import TextField from '@/components/form/TextField.vue';

/** Hồ sơ cá nhân (UC-03). Email là định danh đăng nhập nên không đổi ở đây. */
const auth = useAuthStore();
const ui = useUiStore();
const { data, errors, message, busy, submit } = useForm({ name: auth.user?.name ?? '', phone: auth.user?.phone ?? '' });

async function onSubmit() {
  const r = await submit((d) => api.patch<{ data: User }>('/account/profile', d));
  if (r) {
    auth.user = r.data;
    ui.toast('Đã lưu hồ sơ.');
  }
}
</script>

<template>
  <h2 class="text-2xl">Hồ sơ</h2>
  <form class="mt-6 max-w-lg space-y-4" novalidate @submit.prevent="onSubmit">
    <TextField id="email" :model-value="auth.user?.email ?? ''" label="Email" readonly hint="Email dùng để đăng nhập và nhận thông báo đơn hàng." />
    <TextField id="name" v-model="data.name" label="Họ và tên" autocomplete="name" :error="errors.name" required />
    <TextField id="phone" v-model="data.phone" label="Số điện thoại" type="tel" autocomplete="tel" :error="errors.phone" required />
    <p v-if="message" class="field-error" role="alert">{{ message }}</p>
    <button type="submit" class="btn-primary" :disabled="busy">Lưu hồ sơ</button>
  </form>
</template>
