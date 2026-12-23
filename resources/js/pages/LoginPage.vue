<script setup lang="ts">
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, ApiError } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import { useForm } from '@/composables/useForm';
import AuthCard from '@/components/form/AuthCard.vue';
import TextField from '@/components/form/TextField.vue';
import GoogleButton from '@/components/form/GoogleButton.vue';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const { data, errors, message, busy, submit } = useForm({
  email: typeof route.query.email === 'string' ? route.query.email : '',
  password: '',
  remember: false,
});

/** Thông báo khi quay về từ Google (/auth/google/callback chuyển về /dang-nhap?google=...). */
const googleMessages: Record<string, string> = {
  'google-khac': 'Tài khoản với email này đã liên kết với một tài khoản Google khác. Vui lòng đăng nhập bằng email và mật khẩu.',
  'email-chua-xac-minh': 'Email Google chưa được Google xác minh nên không dùng để đăng nhập được.',
  'da-huy': 'Bạn đã hủy đăng nhập bằng Google.',
  'chua-cau-hinh': 'Đăng nhập bằng Google chưa được bật trên cửa hàng.',
  loi: 'Không đăng nhập được bằng Google, vui lòng thử lại.',
};
const googleMessage = typeof route.query.google === 'string' ? googleMessages[route.query.google] : undefined;

const safeRedirect = () => {
  const r = route.query.redirect;
  return typeof r === 'string' && r.startsWith('/') && !r.startsWith('//') ? r : '/';
};

/** Đăng nhập bị chặn vì chưa bấm liên kết kích hoạt trong email → cho gửi lại email kích hoạt. */
const unverified = ref(false);
const resendBusy = ref(false);
const resendMessage = ref('');

async function resendActivation() {
  resendBusy.value = true;
  resendMessage.value = '';
  try {
    resendMessage.value = (await api.post<{ message: string }>('/auth/email/resend-guest', { email: data.email })).message;
  } catch (e) {
    resendMessage.value = e instanceof ApiError ? e.message : 'Không gửi được email, vui lòng thử lại.';
  } finally {
    resendBusy.value = false;
  }
}

async function onSubmit() {
  unverified.value = false;
  resendMessage.value = '';
  const ok = await submit(async (d) => {
    try {
      await auth.login(d.email, d.password, d.remember);
    } catch (e) {
      if (e instanceof ApiError && e.code === 'email_not_verified') unverified.value = true;
      throw e;
    }
    return true;
  });
  if (ok) router.replace(auth.isAdmin && safeRedirect() === '/' ? '/quan-tri' : safeRedirect());
}
</script>

<template>
  <AuthCard title="Đăng nhập" subtitle="Theo dõi đơn hàng, lưu địa chỉ giao và xem lại các cuộc trò chuyện với trợ lý.">
    <p v-if="route.query.khoa" class="mb-5 rounded-[10px] bg-danger/10 p-3 text-sm text-danger" role="alert">
      Tài khoản của bạn đang bị khóa. Liên hệ 0379 386 955 để được hỗ trợ.
    </p>
    <p v-if="route.query['dat-lai'] === '1'" class="mb-5 rounded-[10px] bg-leaf-100 p-3 text-sm text-tea-900" role="status">
      Đã đặt lại mật khẩu. Đăng nhập bằng mật khẩu mới.
    </p>
    <p v-if="route.query['dang-ky'] === '1'" class="mb-5 rounded-[10px] bg-leaf-100 p-3 text-sm text-tea-900" role="status" data-test="registered-notice">
      Đăng ký thành công. Hãy mở email và bấm liên kết kích hoạt, sau đó đăng nhập tại đây.
    </p>
    <p v-if="route.query['kich-hoat'] === '1'" class="mb-5 rounded-[10px] bg-leaf-100 p-3 text-sm text-tea-900" role="status">
      Tài khoản đã được kích hoạt. Mời bạn đăng nhập.
    </p>
    <p v-if="googleMessage" class="mb-5 rounded-[10px] bg-danger/10 p-3 text-sm text-danger" role="alert" data-test="google-message">{{ googleMessage }}</p>
    <form class="space-y-4" novalidate @submit.prevent="onSubmit">
      <TextField id="email" v-model="data.email" label="Email" type="email" autocomplete="email" :error="errors.email" required />
      <TextField id="password" v-model="data.password" label="Mật khẩu" type="password" autocomplete="current-password" :error="errors.password" required />
      <div class="flex items-center justify-between text-sm">
        <label class="flex items-center gap-2"><input v-model="data.remember" type="checkbox" class="size-4 accent-tea-700" />Ghi nhớ đăng nhập</label>
        <RouterLink to="/quen-mat-khau" class="font-medium text-tea-700 hover:underline">Quên mật khẩu?</RouterLink>
      </div>
      <div v-if="unverified" class="rounded-[10px] bg-danger/10 p-3 text-sm text-danger" role="alert" data-test="unverified-notice">
        <p>{{ message }}</p>
        <button type="button" class="mt-2 font-semibold text-tea-700 hover:underline disabled:opacity-60" :disabled="resendBusy" data-test="resend-activation" @click="resendActivation">
          {{ resendBusy ? 'Đang gửi…' : 'Gửi lại email kích hoạt' }}
        </button>
        <p v-if="resendMessage" class="mt-2 text-tea-900" role="status" data-test="resend-message">{{ resendMessage }}</p>
      </div>
      <p v-else-if="message" class="field-error" role="alert">{{ message }}</p>
      <button type="submit" class="btn-primary w-full py-3" :disabled="busy" data-test="login-submit">{{ busy ? 'Đang đăng nhập…' : 'Đăng nhập' }}</button>
    </form>
    <GoogleButton />
    <p class="mt-6 text-center text-sm text-ink-muted">
      Chưa có tài khoản? <RouterLink to="/dang-ky" class="font-semibold text-tea-700 hover:underline">Đăng ký</RouterLink>
    </p>
  </AuthCard>
</template>
