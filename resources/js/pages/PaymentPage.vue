<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/api/client';
import { money } from '@/format';
import type { Order } from '@/types';
import PaymentCountdown from '@/components/order/PaymentCountdown.vue';
import { useUiStore } from '@/stores/ui';

/**
 * Thanh toán chuyển khoản QR qua SePay (UC-07). Trình duyệt không bao giờ tự coi là đã trả (PAY-09):
 * chỉ webhook SePay (máy chủ) hoặc quản trị viên ghi nhận; trang này chỉ hỏi lại trạng thái đơn.
 */
const route = useRoute();
const router = useRouter();
const ui = useUiStore();
const code = route.params.code as string;
const order = ref<Order | null>(null);
const qrUrl = ref<string | null>(null);
const error = ref('');
const busy = ref(false);
const expired = ref(false);
let poll: ReturnType<typeof setInterval> | undefined;
let left = false; // khách đã sang trang khác: câu trả lời đến muộn không được kéo họ về trang đơn

const detailUrl = computed(() => `/tai-khoan/don-hang/${code}`);

async function load() {
  order.value = (await api.get<{ data: Order }>(`/orders/${encodeURIComponent(code)}`)).data;
  if (left) return;
  if (order.value.status !== 'pending_payment') {
    router.replace(detailUrl.value);
    return;
  }
  if (order.value.payment_method === 'vietqr') {
    await start(); // phát (hoặc lấy lại) mã QR
    if (!left) poll ??= setInterval(checkPaid, 5000);
  }
}

/**
 * Hỏi lại trạng thái đơn. Máy chủ tự hỏi lịch sử giao dịch SePay nếu webhook chưa đến, nên tiền về là trang chuyển ngay;
 * khi đã trả xong, mã QR biến mất để khách không quét trả lần nữa.
 */
async function checkPaid() {
  if (expired.value) return clearInterval(poll);
  try {
    const o = (await api.post<{ data: { status: string; payment_status: string } }>(`/orders/${encodeURIComponent(code)}/payments/check`)).data;
    if (left) return;
    if (o.status !== 'pending_payment') {
      qrUrl.value = null;
      clearInterval(poll);
      if (o.payment_status === 'paid') ui.toast('Đã nhận thanh toán. Cảm ơn bạn!');
      router.replace(detailUrl.value);
    }
  } catch {
    /* lỗi mạng tạm thời: thử lại ở lượt sau */
  }
}

async function start() {
  if (!order.value) return;
  busy.value = true;
  error.value = '';
  try {
    const r = (await api.post<{ data: { qr_url: string | null } }>(`/orders/${encodeURIComponent(code)}/payments`, { method: order.value.payment_method })).data;
    qrUrl.value = r.qr_url;
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}

async function copy(text: string, what: string) {
  await navigator.clipboard?.writeText(text);
  ui.toast(`Đã sao chép ${what}.`);
}

onMounted(() => load().catch((e) => (error.value = (e as Error).message)));
onBeforeUnmount(() => {
  left = true;
  clearInterval(poll);
});
</script>

<template>
  <div class="container-page max-w-2xl py-10">
    <p class="text-sm text-ink-muted"><RouterLink :to="detailUrl" class="hover:text-tea-700">Đơn {{ code }}</RouterLink></p>
    <h1 class="mt-1 text-3xl sm:text-4xl">Thanh toán đơn hàng</h1>

    <div v-if="!order && !error" class="mt-8 h-64 animate-pulse rounded-[var(--radius-card)] bg-leaf-100" />
    <p v-if="error" class="field-error mt-6" role="alert">{{ error }}</p>

    <div v-if="order" class="card mt-8 p-6 sm:p-8">
      <div class="flex flex-wrap items-end justify-between gap-4 border-b border-paper-200 pb-5">
        <div>
          <p class="text-sm text-ink-muted">Số tiền cần thanh toán</p>
          <p class="text-3xl font-semibold tabular-nums text-tea-900" data-test="pay-amount">{{ money(order.total_amount) }}</p>
        </div>
        <div v-if="order.payment_expires_at" class="text-right">
          <p class="text-sm text-ink-muted">Thời gian còn lại</p>
          <p class="text-3xl font-semibold tabular-nums" :class="expired ? 'text-ink-muted' : 'text-sun-600'">
            <PaymentCountdown :expires-at="order.payment_expires_at" @expired="expired = true" />
          </p>
        </div>
      </div>

      <p v-if="order.payment_method === 'momo'" class="mt-5">Ví MoMo đã ngừng hỗ trợ. Hãy đổi sang chuyển khoản QR hoặc thanh toán khi nhận hàng ở trang chi tiết đơn.</p>

      <template v-else-if="order.payment_method === 'vietqr' && !expired">
        <div class="mt-6 grid gap-6 sm:grid-cols-[220px_1fr] sm:items-start">
          <img v-if="qrUrl" :src="qrUrl" alt="Mã QR chuyển khoản" width="220" height="220" class="mx-auto w-[220px] rounded-[10px] border border-paper-200 bg-white" />
          <div v-else class="mx-auto h-[220px] w-[220px] animate-pulse rounded-[10px] bg-leaf-100" />
          <dl class="space-y-3 text-sm">
            <div>
              <dt class="text-ink-muted">Nội dung chuyển khoản (bắt buộc ghi đúng)</dt>
              <dd class="flex items-center gap-2"><span class="font-mono text-lg font-semibold">{{ order.order_code }}</span>
                <button type="button" class="btn-ghost px-2 py-1 text-xs" @click="copy(order.order_code, 'nội dung')">Sao chép</button></dd>
            </div>
            <div>
              <dt class="text-ink-muted">Số tiền</dt>
              <dd class="flex items-center gap-2"><span class="text-lg font-semibold">{{ money(order.total_amount) }}</span>
                <button type="button" class="btn-ghost px-2 py-1 text-xs" @click="copy(String(order.total_amount), 'số tiền')">Sao chép</button></dd>
            </div>
          </dl>
        </div>
        <p class="mt-6 rounded-lg bg-leaf-50 p-4 text-sm" data-test="sepay-note">
          Đơn được xác nhận tự động vài giây sau khi tiền về tài khoản cửa hàng (qua SePay), trang này sẽ tự chuyển. Hãy giữ đúng nội dung chuyển khoản là mã đơn.
          Bạn cũng có thể đóng trang; trạng thái đơn vẫn cập nhật trong mục Đơn hàng.
        </p>
        <p class="mt-3 text-sm font-medium text-sun-600" data-test="pay-once">
          Chỉ chuyển khoản một lần cho mỗi đơn. Nếu lỡ chuyển trùng, cửa hàng sẽ tự ghi nhận và hoàn lại khoản thừa.
        </p>
      </template>

      <p v-if="expired" class="mt-5 text-sm text-ink-muted">Đã hết thời gian thanh toán. Mở lại trang đơn hàng để xem trạng thái mới nhất.</p>
      <RouterLink :to="detailUrl" class="btn-ghost mt-6">Xem chi tiết đơn</RouterLink>
    </div>
  </div>
</template>
