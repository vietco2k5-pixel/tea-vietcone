<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { api, ApiError, ValidationError } from '@/api/client';
import { dateTime, money } from '@/format';
import type { Order, PaymentMethod } from '@/types';
import { useUiStore } from '@/stores/ui';
import StatusBadge from '@/components/order/StatusBadge.vue';
import OrderTimeline from '@/components/order/OrderTimeline.vue';
import CancelOrderDialog, { type CancelPayload } from '@/components/order/CancelOrderDialog.vue';
import NotFoundPage from '@/pages/NotFoundPage.vue';
import ShipmentTrack from '@/components/order/ShipmentTrack.vue';

/** Chi tiết đơn của khách (UC-08): theo dõi, hủy, đổi phương thức, thanh toán tiếp, trả hàng, tải phiếu. */
const route = useRoute();
const ui = useUiStore();
const code = route.params.code as string;
const order = ref<Order | null>(null);
const notFound = ref(false);
const busy = ref(false);
const error = ref('');
const cancelOpen = ref(false);
const methodOpen = ref(false);
const returnOpen = ref(false);
let poll: ReturnType<typeof setInterval> | undefined;

const METHOD_LABEL: Record<PaymentMethod, string> = { cod: 'Thanh toán khi nhận hàng', momo: 'Ví MoMo (ngừng hỗ trợ)', vietqr: 'Chuyển khoản QR (SePay)' };
const RETURN_REASONS = [
  { value: 'chua_su_dung', label: 'Sản phẩm chưa sử dụng, muốn đổi ý', storeFault: false },
  { value: 'khong_con_nhu_cau', label: 'Không còn nhu cầu', storeFault: false },
  { value: 'khong_dung_mo_ta', label: 'Sản phẩm không đúng mô tả', storeFault: true },
  { value: 'san_pham_loi', label: 'Sản phẩm lỗi, hư hỏng', storeFault: true },
];
const ret = reactive({ reason: 'chua_su_dung', note: '', qty: {} as Record<number, number> });
const otherMethods = computed(() => (['cod', 'vietqr'] as PaymentMethod[]).filter((m) => m !== order.value?.payment_method));
const reasons = computed(() => RETURN_REASONS.filter((r) => order.value?.can.return_any_reason || r.storeFault));
const justPaid = route.query['thanh-toan'] === '1';

async function load() {
  try {
    order.value = (await api.get<{ data: Order }>(`/orders/${encodeURIComponent(code)}`)).data;
    document.title = `Đơn ${code} | Chè Việt Tân Cương`;
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) notFound.value = true;
    else throw e;
  }
}

onMounted(async () => {
  await load();
  // Vừa chuyển khoản xong: chờ webhook SePay vài giây rồi tải lại, tối đa ~30 giây.
  if (justPaid && order.value?.status === 'pending_payment') {
    let n = 0;
    poll = setInterval(async () => {
      await load();
      if (++n >= 10 || order.value?.status !== 'pending_payment') clearInterval(poll);
    }, 3000);
  }
});
onBeforeUnmount(() => clearInterval(poll));

async function run(fn: () => Promise<unknown>, done: string) {
  busy.value = true;
  error.value = '';
  try {
    await fn();
    ui.toast(done);
    cancelOpen.value = methodOpen.value = returnOpen.value = false;
    await load();
  } catch (e) {
    error.value = e instanceof ValidationError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : (e as Error).message;
  } finally {
    busy.value = false;
  }
}

const requestCancel = (payload: CancelPayload) =>
  run(() => api.post(`/orders/${encodeURIComponent(code)}/cancel-request`, payload), 'Đã gửi yêu cầu hủy. Cửa hàng sẽ phản hồi sớm.');
const changeMethod = (m: PaymentMethod) =>
  run(() => api.post(`/orders/${encodeURIComponent(code)}/payment-method`, { method: m }), `Đã đổi sang ${METHOD_LABEL[m]}.`);
function openReturn() {
  ret.reason = reasons.value[0]?.value ?? 'san_pham_loi';
  ret.note = '';
  ret.qty = Object.fromEntries((order.value?.items ?? []).map((i) => [i.variant_id ?? 0, i.quantity]));
  error.value = '';
  returnOpen.value = true;
}
const submitReturn = () =>
  run(() => api.post(`/orders/${encodeURIComponent(code)}/return-request`, {
    reason: ret.reason, note: ret.note || undefined,
    items: Object.entries(ret.qty).filter(([, q]) => q > 0).map(([v, q]) => ({ variant_id: Number(v), quantity: q })),
  }), 'Đã gửi yêu cầu trả hàng.');
</script>

<template>
  <NotFoundPage v-if="notFound" />
  <section v-else-if="!order" class="space-y-4" aria-busy="true">
    <div class="h-10 w-1/2 animate-pulse rounded bg-leaf-100" /><div class="h-64 animate-pulse rounded-xl bg-leaf-100" />
  </section>
  <section v-else>
    <RouterLink to="/tai-khoan/don-hang" class="text-sm text-ink-muted hover:text-tea-700">← Tất cả đơn</RouterLink>
    <div class="mt-2 flex flex-wrap items-center gap-3">
      <h2 class="font-mono text-2xl">{{ order.order_code }}</h2>
      <StatusBadge :status="order.status" :label="order.status_label" />
    </div>
    <p class="mt-1 text-sm text-ink-muted">Đặt lúc {{ dateTime(order.created_at) }}</p>

    <p v-if="route.query.moi" class="mt-4 rounded-lg bg-leaf-50 p-4" role="status">Đặt hàng thành công. Cửa hàng sẽ gọi xác nhận trước khi giao.</p>
    <p v-if="justPaid && order.status === 'pending_payment'" class="mt-4 rounded-lg bg-bronze-200/60 p-4" role="status">Đang chờ ngân hàng báo tiền về qua SePay…</p>
    <p v-if="order.pending_cancellation" class="mt-4 rounded-lg bg-bronze-200/60 p-4" role="status">Đơn đang có yêu cầu hủy chờ cửa hàng xử lý.</p>
    <p v-if="order.status === 'pending_verification'" class="mt-4 rounded-lg bg-bronze-200/60 p-4">Cửa hàng đang kiểm tra giao dịch thanh toán của đơn này. Bạn không cần thanh toán lại.</p>

    <div class="mt-6 flex flex-wrap gap-3">
      <RouterLink v-if="order.can.pay" :to="`/thanh-toan/${order.order_code}`" class="btn-primary" data-test="continue-pay">Thanh toán ngay</RouterLink>
      <button v-if="order.can.change_method" type="button" class="btn-secondary" @click="methodOpen = !methodOpen">Đổi phương thức</button>
      <a v-if="order.can.invoice" :href="`/api/v1/orders/${order.order_code}/invoice.pdf`" class="btn-secondary" data-test="invoice">Tải phiếu bán hàng</a>
      <button v-if="order.can.return_request" type="button" class="btn-secondary" @click="openReturn">Yêu cầu trả hàng</button>
      <button v-if="order.can.cancel_request" type="button" class="btn-ghost text-danger" @click="cancelOpen = true">Yêu cầu hủy đơn</button>
    </div>
    <p v-if="error" class="field-error mt-3" role="alert">{{ error }}</p>

    <div v-if="methodOpen" class="card mt-4 p-5">
      <p class="font-semibold">Chọn phương thức mới</p>
      <p class="text-sm text-ink-muted">Đổi phương thức không gia hạn thời gian thanh toán ban đầu.</p>
      <div class="mt-3 flex flex-wrap gap-2">
        <button v-for="m in otherMethods" :key="m" type="button" class="btn-ghost border border-paper-200" :disabled="busy" @click="changeMethod(m)">{{ METHOD_LABEL[m] }}</button>
      </div>
    </div>

    <form v-if="returnOpen" class="card mt-4 space-y-4 p-5" @submit.prevent="submitReturn">
      <p class="font-semibold">Yêu cầu trả hàng</p>
      <p class="text-sm text-ink-muted">
        {{ order.can.return_any_reason ? 'Trong 3 ngày kể từ khi nhận hàng, bạn được trả với mọi lý do.' : 'Đã quá 3 ngày kể từ khi nhận hàng, cửa hàng chỉ nhận trả khi sản phẩm lỗi hoặc không đúng mô tả.' }}
      </p>
      <div>
        <label for="ret-reason" class="label">Lý do</label>
        <select id="ret-reason" v-model="ret.reason" class="field"><option v-for="r in reasons" :key="r.value" :value="r.value">{{ r.label }}</option></select>
      </div>
      <div v-for="i in order.items" :key="i.sku" class="flex items-center justify-between gap-3 text-sm">
        <label :for="`ret-${i.variant_id}`">{{ i.product_name }} · {{ i.variant_label }}</label>
        <input :id="`ret-${i.variant_id}`" v-model.number="ret.qty[i.variant_id ?? 0]" type="number" min="0" :max="i.quantity" class="field w-20" />
      </div>
      <div><label for="ret-note" class="label">Mô tả thêm</label><textarea id="ret-note" v-model="ret.note" rows="2" maxlength="1000" class="field" /></div>
      <div class="flex gap-3"><button class="btn-primary" :disabled="busy">Gửi yêu cầu</button><button type="button" class="btn-ghost" @click="returnOpen = false">Đóng</button></div>
    </form>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_300px]">
      <div class="space-y-8">
        <div class="card overflow-hidden">
          <table class="w-full text-sm">
            <caption class="sr-only">Sản phẩm trong đơn</caption>
            <thead class="bg-leaf-50 text-left"><tr><th class="p-3">Sản phẩm</th><th class="p-3 text-right">Đơn giá</th><th class="p-3 text-right">SL</th><th class="p-3 text-right">Thành tiền</th></tr></thead>
            <tbody>
              <tr v-for="i in order.items" :key="i.sku" class="border-t border-paper-200">
                <td class="p-3">{{ i.product_name }}<span class="block text-ink-muted">{{ i.variant_label }}</span></td>
                <td class="p-3 text-right tabular-nums">{{ money(i.unit_price) }}</td>
                <td class="p-3 text-right">{{ i.quantity }}</td>
                <td class="p-3 text-right tabular-nums">{{ money(i.line_total) }}</td>
              </tr>
            </tbody>
          </table>
          <dl class="space-y-1 border-t border-paper-200 p-4 text-sm">
            <div class="flex justify-between"><dt>Tiền hàng</dt><dd class="tabular-nums">{{ money(order.subtotal) }}</dd></div>
            <div class="flex justify-between"><dt>Phí vận chuyển</dt><dd class="tabular-nums">{{ order.shipping_fee ? money(order.shipping_fee) : 'Miễn phí' }}</dd></div>
            <div class="flex justify-between text-base font-semibold"><dt>Tổng</dt><dd class="tabular-nums">{{ money(order.total_amount) }}</dd></div>
          </dl>
        </div>
        <div>
          <h3 class="text-lg">Hành trình đơn</h3>
          <div class="mt-4"><OrderTimeline :history="order.history ?? []" /></div>
        </div>
      </div>
      <aside class="space-y-6 text-sm">
        <div class="card p-5">
          <h3 class="font-semibold">Giao đến</h3>
          <p class="mt-2">{{ order.recipient_name }} · {{ order.recipient_phone }}</p>
          <p class="text-ink-muted">{{ order.shipping_address }}</p>
          <p v-if="order.tracking_code && !order.shipment" class="mt-2">Mã vận đơn: <span class="font-mono">{{ order.tracking_code }}</span></p>
        </div>
        <div v-if="order.shipment" class="card p-5">
          <h3 class="font-semibold">Hành trình vận chuyển</h3>
          <div class="mt-2"><ShipmentTrack :shipment="order.shipment" /></div>
        </div>
        <div class="card p-5">
          <h3 class="font-semibold">Thanh toán</h3>
          <p class="mt-2">{{ order.payment_method_label }}</p>
          <p class="text-ink-muted">{{ order.payment_status_label }}</p>
          <ul v-if="order.payments?.length" class="mt-3 space-y-1 text-xs text-ink-muted">
            <li v-for="p in order.payments" :key="p.id">{{ dateTime(p.created_at) }}: {{ p.status_label }}</li>
          </ul>
        </div>
        <div v-if="order.refunds?.length" class="card p-5" data-test="refunds">
          <h3 class="font-semibold">Hoàn tiền</h3>
          <ul class="mt-2 space-y-3">
            <li v-for="r in order.refunds" :key="r.id">
              <p class="flex justify-between gap-2"><span>{{ r.kind_label }}</span><span class="font-semibold tabular-nums">{{ money(r.amount) }}</span></p>
              <p :class="r.status === 'completed' ? 'text-tea-700' : 'text-ink-muted'">{{ r.status_label }}<template v-if="r.processed_at"> · {{ dateTime(r.processed_at) }}</template></p>
              <p v-if="r.account" class="text-xs text-ink-muted">Về tài khoản {{ r.account }}</p>
            </li>
          </ul>
        </div>
        <p v-if="order.cancel_reason" class="text-ink-muted">Lý do hủy: {{ order.cancel_reason }}</p>
      </aside>
    </div>

    <CancelOrderDialog :open="cancelOpen" :paid="order.payment_status === 'paid'" :amount="order.total_amount" :busy="busy" :error="error"
      @confirm="requestCancel" @cancel="cancelOpen = false" />
  </section>
</template>
