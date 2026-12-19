<script setup lang="ts">
import { api } from '@/api/client';
import { useUiStore } from '@/stores/ui';
import { useForm } from '@/composables/useForm';
import TextField from '@/components/form/TextField.vue';

const ui = useUiStore();
const { data, errors, message, busy, submit } = useForm({ current_password: '', password: '', password_confirmation: '' });

async function onSubmit() {
  const ok = await submit(async (d) => {
    await api.put('/account/password', d);
    return true;
  });
  if (ok) {
    Object.assign(data, { current_password: '', password: '', password_confirmation: '' });
    ui.toast('Đã đổi mật khẩu.');
  }
}
</script>

<template>
  <h2 class="text-2xl">Đổi mật khẩu</h2>
  <form class="mt-6 max-w-lg space-y-4" novalidate @submit.prevent="onSubmit">
    <TextField id="current_password" v-model="data.current_password" label="Mật khẩu hiện tại" type="password" autocomplete="current-password" :error="errors.current_password" required />
    <TextField id="password" v-model="data.password" label="Mật khẩu mới" type="password" autocomplete="new-password" :error="errors.password" hint="Ít nhất 8 ký tự, gồm cả chữ và số." required />
    <TextField id="password_confirmation" v-model="data.password_confirmation" label="Nhập lại mật khẩu mới" type="password" autocomplete="new-password" required />
    <p v-if="message" class="field-error" role="alert">{{ message }}</p>
    <button type="submit" class="btn-primary" :disabled="busy">Đổi mật khẩu</button>
  </form>
</template>
