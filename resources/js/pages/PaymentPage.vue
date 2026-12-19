<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/api/client';
import { money } from '@/format';
import type { Order } from '@/types';
import PaymentCountdown from '@/components/order/PaymentCountdown.vue';
import { useUiStore } from '@/stores/ui';

/** Thanh toán trực tuyến (UC-07). Không bao giờ coi là đã trả dựa trên trình duyệt (PAY-09). */
const route = useRoute();
const router = useRouter();
const ui = useUiStore();
const code = route.params.code as string;
const order = ref<Order | null>(null);
const qrUrl = ref<string | null>(null);
const error = ref('');
const busy = ref(false);
const expired = ref(false);

const detailUrl = computed(() => `/tai-khoan/don-hang/${code}`);

async function load() {
  order.value = (await api.get<{ data: Order }>(`/orders/${encodeURIComponent(code)}`)).data;
  if (order.value.status !== 'pending_payment') {
    router.replace(detailUrl.value);
    return;
  }
  if (order.value.payment_method === 'vietqr') await start(); // phát (hoặc lấy lại) mã QR
}

async function start() {
  if (!order.value) return;
  busy.value = true;
  error.value = '';
  try {
    const r = (await api.post<{ data: { pay_url: string | null; qr_url: string | null } }>(`/orders/${encodeURIComponent(code)}/payments`, { method: order.value.payment_method })).data;
    if (r.pay_url) window.location.href = r.pay_url;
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
          <p class="font-display text-3xl text-tea-900" data-test="pay-amount">{{ money(order.total_amount) }}</p>
        </div>
        <div v-if="order.payment_expires_at" class="text-right">
          <p class="text-sm text-ink-muted">Thời gian còn lại</p>
          <p class="font-display text-3xl" :class="expired ? 'text-ink-muted' : 'text-bronze-600'">
            <PaymentCountdown :expires-at="order.payment_expires_at" @expired="expired = true" />
          </p>
        </div>
      </div>

      <template v-if="order.payment_method === 'momo'">
        <p class="mt-5">Bạn sẽ được chuyển sang trang MoMo để xác nhận thanh toán. Sau khi thanh toán xong, MoMo đưa bạn quay lại trang đơn hàng.</p>
        <button type="button" class="btn-primary mt-6 w-full sm:w-auto" :disabled="busy || expired" data-test="pay-momo" @click="start">
          {{ busy ? 'Đang kết nối MoMo…' : 'Thanh toán bằng MoMo' }}
        </button>
      </template>

      <template v-else-if="order.payment_method === 'vietqr'">
        <div class="mt-6 grid gap-6 sm:grid-cols-[220px_1fr] sm:items-start">
          <img v-if="qrUrl" :src="qrUrl" alt="Mã QR chuyển khoản" width="220" height="220" class="mx-auto w-[220px] rounded-xl border border-paper-200 bg-white" />
          <div v-else class="mx-auto h-[220px] w-[220px] animate-pulse rounded-xl bg-leaf-100" />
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
        <p class="mt-6 rounded-lg bg-leaf-50 p-4 text-sm">Cửa hàng xác nhận sau khi kiểm tra giao dịch trên sao kê ngân hàng. Bạn không cần ở lại trang này; trạng thái đơn sẽ cập nhật trong mục Đơn hàng.</p>
      </template>

      <p v-if="expired" class="mt-5 text-sm text-ink-muted">Đã hết thời gian thanh toán. Mở lại trang đơn hàng để xem trạng thái mới nhất.</p>
      <RouterLink :to="detailUrl" class="btn-ghost mt-6">Xem chi tiết đơn</RouterLink>
    </div>
  </div>
</template>
