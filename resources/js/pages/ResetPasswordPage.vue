<script setup lang="ts">
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/api/client';
import { useForm } from '@/composables/useForm';
import AuthCard from '@/components/form/AuthCard.vue';
import TextField from '@/components/form/TextField.vue';

const route = useRoute();
const router = useRouter();
const q = (k: string) => (typeof route.query[k] === 'string' ? (route.query[k] as string) : '');
const { data, errors, message, busy, submit } = useForm({ token: q('token'), email: q('email'), password: '', password_confirmation: '' });

async function onSubmit() {
  const ok = await submit(async (d) => {
    await api.post('/auth/password/reset', d);
    return true;
  });
  if (ok) router.replace('/dang-nhap?dat-lai=1');
}
</script>

<template>
  <AuthCard title="Đặt mật khẩu mới">
    <p v-if="!data.token" class="rounded-[10px] bg-danger/10 p-4 text-danger" role="alert">
      Liên kết thiếu mã đặt lại. Hãy mở lại liên kết trong email hoặc <RouterLink to="/quen-mat-khau" class="underline">yêu cầu liên kết mới</RouterLink>.
    </p>
    <form v-else class="space-y-4" novalidate @submit.prevent="onSubmit">
      <TextField id="email" v-model="data.email" label="Email" type="email" autocomplete="email" :error="errors.email" required />
      <TextField
        id="password"
        v-model="data.password"
        label="Mật khẩu mới"
        type="password"
        autocomplete="new-password"
        :error="errors.password"
        hint="Ít nhất 8 ký tự, gồm cả chữ và số."
        required
      />
      <TextField id="password_confirmation" v-model="data.password_confirmation" label="Nhập lại mật khẩu mới" type="password" autocomplete="new-password" required />
      <p v-if="message || errors.token" class="field-error" role="alert">{{ message || errors.token }}</p>
      <button type="submit" class="btn-primary w-full py-3" :disabled="busy">Lưu mật khẩu mới</button>
    </form>
  </AuthCard>
</template>
