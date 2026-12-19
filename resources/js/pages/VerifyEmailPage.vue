<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRoute } from 'vue-router';
import { api, ApiError } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import AuthCard from '@/components/form/AuthCard.vue';

/** Xác minh email (FR-01): nhắc kiểm tra hộp thư, gửi lại liên kết, hiện kết quả sau khi bấm liên kết. */
const route = useRoute();
const auth = useAuthStore();
const status = computed(() => route.query['trang-thai'] as string | undefined);
const sent = ref('');
const error = ref('');
const busy = ref(false);

if (status.value === 'thanh-cong') auth.fetchMe();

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
  <AuthCard v-if="status === 'thanh-cong'" title="Email đã được xác minh">
    <p>Cảm ơn bạn. Tài khoản đã sẵn sàng để đặt hàng.</p>
    <RouterLink to="/san-pham" class="btn-primary mt-6 w-full py-3">Xem sản phẩm</RouterLink>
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
