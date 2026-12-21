<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useForm } from '@/composables/useForm';
import AuthCard from '@/components/form/AuthCard.vue';
import TextField from '@/components/form/TextField.vue';
import GoogleButton from '@/components/form/GoogleButton.vue';

/**
 * Đăng ký tài khoản (FR-01, UC-01). Tạo xong không tự đăng nhập: hiện thông báo mở email để kích hoạt,
 * rồi tự chuyển sang trang đăng nhập sau vài giây.
 */
const REDIRECT_SECONDS = 8;
const auth = useAuthStore();
const router = useRouter();
const { data, errors, message, busy, submit } = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '' });
const registeredEmail = ref('');
const countdown = ref(REDIRECT_SECONDS);
let timer: ReturnType<typeof setInterval> | undefined;

function goLogin() {
  if (timer) clearInterval(timer);
  router.replace({ path: '/dang-nhap', query: { 'dang-ky': '1', email: registeredEmail.value } });
}

async function onSubmit() {
  const ok = await submit(async (d) => {
    registeredEmail.value = (await auth.register({ ...d })).email;
    return true;
  });
  if (!ok) return;
  countdown.value = REDIRECT_SECONDS;
  timer = setInterval(() => {
    countdown.value -= 1;
    if (countdown.value <= 0) goLogin();
  }, 1000);
}

onBeforeUnmount(() => timer && clearInterval(timer));
</script>

<template>
  <AuthCard v-if="registeredEmail" title="Kiểm tra email của bạn" data-test="register-success">
    <div role="status">
      <p>
        Đăng ký thành công! Chúng tôi đã gửi liên kết kích hoạt tới <strong>{{ registeredEmail }}</strong>.
        Mở thư và bấm <strong>"Xác minh email"</strong> để kích hoạt tài khoản, sau đó đăng nhập.
      </p>
      <p class="mt-3 text-sm text-ink-muted">Không thấy thư? Xem thêm trong mục thư rác hoặc quảng cáo. Liên kết có hiệu lực trong 60 phút.</p>
      <p class="mt-5 text-sm text-ink-muted">Tự chuyển sang trang đăng nhập sau {{ countdown }} giây…</p>
    </div>
    <button type="button" class="btn-primary mt-4 w-full py-3" data-test="go-login" @click="goLogin">Đến trang đăng nhập</button>
  </AuthCard>
  <AuthCard v-else title="Tạo tài khoản" subtitle="Chúng tôi sẽ gửi một liên kết kích hoạt tới email của bạn.">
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
    <GoogleButton />
    <p class="mt-6 text-center text-sm text-ink-muted">
      Đã có tài khoản? <RouterLink to="/dang-nhap" class="font-semibold text-tea-700 hover:underline">Đăng nhập</RouterLink>
    </p>
  </AuthCard>
</template>
