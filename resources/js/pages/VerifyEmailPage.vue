<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, ApiError } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import AuthCard from '@/components/form/AuthCard.vue';

/** Xác minh email (FR-01): nhắc kiểm tra hộp thư, gửi lại liên kết, hiện kết quả sau khi bấm liên kết. */
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const status = computed(() => route.query['trang-thai'] as string | undefined);
const sent = ref('');
const error = ref('');
const busy = ref(false);

const countdown = ref(5);
let timer: ReturnType<typeof setInterval> | undefined;
onBeforeUnmount(() => timer && clearInterval(timer));

// Kích hoạt thành công: người đang đăng nhập thì cập nhật lại trạng thái; người chưa đăng nhập (mở link trên
// trình duyệt khác) thì tự chuyển sang trang đăng nhập.
if (status.value === 'thanh-cong') {
  auth.fetchMe().then(() => {
    if (auth.user) return;
    timer = setInterval(() => {
      countdown.value -= 1;
      if (countdown.value <= 0) {
        clearInterval(timer);
        router.replace('/dang-nhap?kich-hoat=1');
      }
    }, 1000);
  });
}

async function resend() {
  busy.value = true;
  sent.value = error.value = '';
  try {
    await api.post('/auth/email/resend');
    sent.value = 'Đã gửi lại liên kết xác minh. Liên kết có hiệu lực trong 60 phút.';
  } catch (e) {
    error.value = e instanceof ApiError ? e.message : 'Không gửi được, vui lòng thử lại.';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AuthCard v-if="status === 'thanh-cong'" title="Kích hoạt tài khoản thành công" data-test="verify-success">
    <p role="status">Cảm ơn bạn. Tài khoản đã được kích hoạt và sẵn sàng để đặt hàng.</p>
    <template v-if="auth.loaded && !auth.user">
      <p class="mt-3 text-sm text-ink-muted">Tự chuyển sang trang đăng nhập sau {{ countdown }} giây…</p>
      <RouterLink to="/dang-nhap?kich-hoat=1" class="btn-primary mt-6 w-full py-3" data-test="verify-login">Đăng nhập ngay</RouterLink>
    </template>
    <RouterLink v-else to="/san-pham" class="btn-primary mt-6 w-full py-3">Xem sản phẩm</RouterLink>
  </AuthCard>
  <AuthCard v-else-if="status === 'het-han' || status === 'that-bai'" title="Liên kết không dùng được">
    <p>{{ status === 'het-han' ? 'Liên kết xác minh đã hết hạn.' : 'Liên kết xác minh không hợp lệ.' }} Đăng nhập rồi bấm gửi lại để nhận liên kết mới.</p>
    <button v-if="auth.user && !auth.isVerified" class="btn-primary mt-6 w-full py-3" :disabled="busy" @click="resend">Gửi lại liên kết xác minh</button>
    <RouterLink v-else-if="!auth.user" to="/dang-nhap?redirect=/xac-minh-email" class="btn-primary mt-6 w-full py-3">Đăng nhập</RouterLink>
    <p v-if="sent" class="mt-4 text-sm text-tea-700" role="status">{{ sent }}</p>
    <p v-if="error" class="field-error" role="alert">{{ error }}</p>
  </AuthCard>
  <AuthCard v-else title="Kiểm tra email của bạn" data-test="verify-notice">
    <p>
      Chúng tôi đã gửi liên kết xác minh tới
      <strong v-if="auth.user">{{ auth.user.email }}</strong><span v-else>email bạn đăng ký</span>. Mở thư và bấm vào liên kết để kích hoạt tài khoản.
    </p>
    <p class="mt-3 text-sm text-ink-muted">Không thấy thư? Xem thêm trong mục thư rác hoặc quảng cáo.</p>
    <button v-if="auth.user && !auth.isVerified" class="btn-secondary mt-6 w-full" :disabled="busy" data-test="resend" @click="resend">
      {{ busy ? 'Đang gửi…' : 'Gửi lại liên kết' }}
    </button>
    <p v-if="sent" class="mt-4 text-sm text-tea-700" role="status">{{ sent }}</p>
    <p v-if="error" class="field-error" role="alert">{{ error }}</p>
  </AuthCard>
</template>
