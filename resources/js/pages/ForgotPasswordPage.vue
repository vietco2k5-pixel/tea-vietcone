<script setup lang="ts">
import { ref } from 'vue';
import { api } from '@/api/client';
import { useForm } from '@/composables/useForm';
import AuthCard from '@/components/form/AuthCard.vue';
import TextField from '@/components/form/TextField.vue';

const { data, errors, message, busy, submit } = useForm({ email: '' });
const done = ref('');

async function onSubmit() {
  const r = await submit((d) => api.post<{ message: string }>('/auth/password/forgot', d));
  if (r) done.value = r.message;
}
</script>

<template>
  <AuthCard title="Quên mật khẩu" subtitle="Nhập email đã đăng ký, chúng tôi sẽ gửi liên kết đặt lại mật khẩu.">
    <p v-if="done" class="rounded-[10px] bg-leaf-100 p-4 text-tea-900" role="status">{{ done }}</p>
    <form v-else class="space-y-4" novalidate @submit.prevent="onSubmit">
      <TextField id="email" v-model="data.email" label="Email" type="email" autocomplete="email" :error="errors.email" required />
      <p v-if="message" class="field-error" role="alert">{{ message }}</p>
      <button type="submit" class="btn-primary w-full py-3" :disabled="busy">Gửi liên kết đặt lại</button>
    </form>
    <p class="mt-6 text-center text-sm"><RouterLink to="/dang-nhap" class="font-semibold text-tea-700 hover:underline">Quay lại đăng nhập</RouterLink></p>
  </AuthCard>
</template>
