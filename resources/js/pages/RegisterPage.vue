<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useForm } from '@/composables/useForm';
import AuthCard from '@/components/form/AuthCard.vue';
import TextField from '@/components/form/TextField.vue';

/** Đăng ký tài khoản (FR-01, UC-01): tạo xong chuyển sang trang nhắc kiểm tra email. */
const auth = useAuthStore();
const router = useRouter();
const { data, errors, message, busy, submit } = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '' });

async function onSubmit() {
  const ok = await submit(async (d) => {
    await auth.register({ ...d });
    return true;
  });
  if (ok) router.replace('/xac-minh-email?moi=1');
}
</script>

<template>
  <AuthCard title="Tạo tài khoản" subtitle="Chúng tôi sẽ gửi một liên kết xác minh tới email của bạn.">
    <form class="space-y-4" novalidate @submit.prevent="onSubmit">
      <TextField id="name" v-model="data.name" label="Họ và tên" autocomplete="name" :error="errors.name" required />
      <TextField id="email" v-model="data.email" label="Email" type="email" autocomplete="email" :error="errors.email" required />
      <TextField id="phone" v-model="data.phone" label="Số điện thoại" type="tel" autocomplete="tel" :error="errors.phone" required />
      <TextField
        id="password"
        v-model="data.password"
        label="Mật khẩu"
        type="password"
        autocomplete="new-password"
        :error="errors.password"
        hint="Ít nhất 8 ký tự, gồm cả chữ và số."
        required
      />
      <TextField id="password_confirmation" v-model="data.password_confirmation" label="Nhập lại mật khẩu" type="password" autocomplete="new-password" required />
      <p v-if="message" class="field-error" role="alert">{{ message }}</p>
      <button type="submit" class="btn-primary w-full py-3" :disabled="busy" data-test="register-submit">{{ busy ? 'Đang tạo tài khoản…' : 'Tạo tài khoản' }}</button>
    </form>
    <p class="mt-6 text-center text-sm text-ink-muted">
      Đã có tài khoản? <RouterLink to="/dang-nhap" class="font-semibold text-tea-700 hover:underline">Đăng nhập</RouterLink>
    </p>
  </AuthCard>
</template>
