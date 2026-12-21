<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { api, errorMessage, ValidationError } from '@/api/client';
import { dateTime, money } from '@/format';
import type { Order } from '@/types';
import { useUiStore } from '@/stores/ui';
import StatusBadge from '@/components/order/StatusBadge.vue';
import OrderTimeline from '@/components/order/OrderTimeline.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import ShipmentTrack from '@/components/order/ShipmentTrack.vue';
import OrderProgress from '@/components/admin/OrderProgress.vue';
import Icon from '@/components/ui/Icon.vue';

/**
 * Chi tiết đơn cho quản trị viên, sắp theo luồng xử lý: tiến trình → việc cần làm tiếp → vận chuyển → hàng và lịch sử.
 * Nút thao tác lấy theo `actions` backend trả về; backend vẫn là nơi kiểm tra quy tắc.
 */
type Code = { code: string; name: string };
type AdminOrder = Order & {
  customer?: { name: string; email: string; phone: string | null };
  actions: string[];
  carrier: { code: string; label: string; sandbox: boolean };
  shipment_admin?: { carrier_fee: number | null; voided: boolean; simulation: { next: Code | null; options: Code[] } | null } | null;
  cancellation_requests?: { id: number; reason: string; status: string; status_label: string; admin_note: string | null; created_at: string }[];
  delivery_failures?: { reason: string; decision: string | null; created_at: string }[];
  refunds?: { id: number; amount: number; status: string; reason: string; note: string | null }[];
  reconciliations?: { id: number; reason_label: string; status: string; result: string | null }[];
};
const ACTION_LABEL: Record<string, string> = {
  confirm: 'Xác nhận đơn', process: 'Bắt đầu chuẩn bị hàng', ship: 'Bàn giao vận chuyển', deliver: 'Giao thành công',
  'confirm-transfer': 'Xác nhận đã nhận chuyển khoản', 'delivery-failed': 'Giao không thành công', redeliver: 'Giao lại', 'return-to-stock': 'Hoàn hàng về kho', 'receive-return': 'Nhận hàng hoàn',
};
const SECONDARY = ['delivery-failed', 'return-to-stock'];

const route = useRoute();
const ui = useUiStore();
const code = route.params.code as string;
const order = ref<AdminOrder | null>(null);
const busy = ref(false);
const error = ref('');
const tracking = ref('');
const manualTracking = ref(false);
const simCode = ref('');
const failOpen = ref(false);
const receiveOpen = ref(false);
const transferOpen = ref(false);
const transfer = reactive({ amount: 0, reference_code: '', note: '' });
const recv = reactive({ note: '', lines: {} as Record<number, { sellable: number; damaged: number }> });

const load = async () => (order.value = (await api.get<{ data: AdminOrder }>(`/admin/orders/${encodeURIComponent(code)}`)).data);
onMounted(load);

const pendingCancel = computed(() => order.value?.cancellation_requests?.some((c) => c.status === 'pending') ?? false);
const viaCarrier = computed(() => order.value?.shipment && order.value.shipment.carrier !== 'manual');

/** Một câu nói rõ đơn đang chờ ai và làm gì tiếp. */
const hint = computed(() => {
  const o = order.value;
  if (!o) return '';
  if (pendingCancel.value) return 'Khách đang xin hủy đơn. Xử lý yêu cầu hủy trước khi làm tiếp.';
  switch (o.status) {
    case 'pending_payment':
      return 'Đang chờ khách chuyển khoản. Khi SePay báo tiền về đủ, đơn tự chuyển sang "Đã xác nhận", không cần duyệt tay.';
    case 'pending_verification':
      return 'Số tiền nhận lệch hoặc quá hạn chưa rõ kết quả. Kiểm tra ở trang Đối soát.';
    case 'pending_confirmation':
      return 'Kiểm tra thông tin người nhận và tồn kho rồi xác nhận đơn.';
    case 'confirmed':
      return o.payment_status === 'paid'
        ? 'Đã nhận đủ tiền và đơn đã được xác nhận. Bắt đầu chuẩn bị hàng khi đóng gói.'
        : 'Đơn đã xác nhận. Bắt đầu chuẩn bị hàng khi đóng gói.';
    case 'processing':
      return `Đóng gói xong thì bàn giao vận chuyển: hệ thống tạo vận đơn trên ${o.carrier.label}.`;
    case 'shipping':
      return viaCarrier.value && o.shipment_admin?.simulation
        ? 'Đơn đang giao. Môi trường thử nghiệm không có bưu tá thật: dùng khung "Mô phỏng hành trình" để đi từng bước, đơn tự cập nhật như khi hãng báo về.'
        : viaCarrier.value
          ? 'Đơn đang giao. Trạng thái tự cập nhật khi Viettel Post báo về; chỉ ghi nhận tay khi cần.'
          : 'Đơn đang giao bằng mã vận đơn nhập tay. Ghi nhận kết quả giao khi có thông tin.';
    case 'delivery_failed':
      return 'Giao không thành công. Chọn giao lại hoặc hoàn hàng về kho.';
    case 'returning':
      return 'Hàng đang hoàn về. Kiểm hàng khi nhận để nhập lại phần còn bán được.';
    case 'cancelled':
      return o.cancel_reason ? `Đơn đã hủy: ${o.cancel_reason}` : 'Đơn đã hủy.';
    default:
      return 'Đơn đã kết thúc, không còn thao tác.';
  }
});

async function post(path: string, body: Record<string, unknown>, done: string) {
  busy.value = true;
  error.value = '';
  try {
    order.value = (await api.post<{ data: AdminOrder }>(`/admin/orders/${encodeURIComponent(code)}/${path}`, body)).data;
    ui.toast(done);
    failOpen.value = receiveOpen.value = transferOpen.value = false;
    return true;
  } catch (e) {
    error.value = e instanceof ValidationError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : errorMessage(e);
    return false;
  } finally {
    busy.value = false;
  }
}
async function act(action: string, body: Record<string, unknown> = {}) {
  if (action === 'delivery-failed' && !body.reason) return (failOpen.value = true);
  if (action === 'confirm-transfer' && !body.reference_code) {
    Object.assign(transfer, { amount: order.value?.total_amount ?? 0, reference_code: '', note: '' });
    return (transferOpen.value = true);
  }
  if (action === 'receive-return' && !body.lines) {
    recv.note = '';
    recv.lines = Object.fromEntries((order.value?.items ?? []).map((i) => [i.variant_id ?? 0, { sellable: i.quantity, damaged: 0 }]));
    return (receiveOpen.value = true);
  }
  if (action === 'ship') body = { tracking_code: manualTracking.value && tracking.value ? tracking.value : undefined };
  await post(action, body, `${ACTION_LABEL[action]}: xong.`);
}
async function simulate(status: string) {
  if (!status) return;
  if (await post('shipment/simulate', { status_code: status }, 'Đã ghi trạng thái vận chuyển mô phỏng.')) simCode.value = '';
}
const submitReceive = () =>
  act('receive-return', {
    note: recv.note,
    lines: Object.entries(recv.lines).map(([v, q]) => ({ variant_id: Number(v), sellable_qty: q.sellable, damaged_qty: q.damaged })),
  });
</script>

<template>
  <div v-if="!order" class="h-64 animate-pulse rounded-xl bg-leaf-100" />
  <div v-else class="space-y-6">
    <div>
      <RouterLink to="/quan-tri/don-hang" class="text-sm text-ink-muted hover:text-tea-700">← Đơn hàng</RouterLink>
      <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="font-mono text-3xl">{{ order.order_code }}</h1>
        <StatusBadge :status="order.status" :label="order.status_label" />
      </div>
      <p class="mt-1 text-sm text-ink-muted">
        Đặt lúc {{ dateTime(order.created_at) }} · {{ order.payment_method_label }} · {{ order.payment_status_label }} · {{ money(order.total_amount) }}
      </p>
    </div>

    <OrderProgress :status="order.status" :online="order.payment_method !== 'cod'" />

    <!-- Việc cần làm tiếp -->
    <section class="card p-5 ring-1 ring-paper-200 sm:p-6" data-test="order-next">
      <p class="text-xs font-semibold tracking-wide text-ink-muted uppercase">Việc cần làm tiếp</p>
      <p class="mt-1.5 text-base" :class="pendingCancel ? 'text-danger' : 'text-ink'">{{ hint }}</p>
      <RouterLink v-if="pendingCancel" to="/quan-tri/yeu-cau-huy?status=pending" class="mt-2 inline-block text-sm font-semibold text-tea-700 underline">Mở Yêu cầu hủy</RouterLink>
      <RouterLink v-else-if="order.status === 'pending_verification'" to="/quan-tri/doi-soat" class="mt-2 inline-block text-sm font-semibold text-tea-700 underline">Mở Đối soát</RouterLink>

      <div v-if="order.actions.includes('ship')" class="mt-4 rounded-xl bg-leaf-50 p-4 text-sm" data-test="handover">
        <p class="flex items-center gap-2 font-medium">
          <Icon name="truck" :size="18" />Đơn vị vận chuyển: {{ manualTracking ? 'mã vận đơn nhập tay' : order.carrier.label }}
        </p>
        <p v-if="!manualTracking && order.carrier.code === 'viettelpost'" class="mt-1 text-ink-muted">
          Hệ thống gọi API Viettel Post tạo vận đơn ({{ order.payment_method === 'cod' && order.payment_status !== 'paid' ? `thu hộ ${money(order.total_amount)}` : 'không thu hộ' }}). Phí khách trả vẫn theo khu vực của cửa hàng.
        </p>
        <label class="mt-3 flex items-center gap-2"><input v-model="manualTracking" type="checkbox" class="size-4 accent-tea-700" /> Tự nhập mã vận đơn (gửi hàng bằng cách khác)</label>
        <div v-if="manualTracking" class="mt-2">
          <label for="tracking" class="label">Mã vận đơn</label>
          <input id="tracking" v-model="tracking" class="field w-72" maxlength="50" />
        </div>
      </div>

      <div v-if="order.actions.length" class="mt-4 flex flex-wrap gap-3" data-test="order-actions">
        <button v-for="a in order.actions" :key="a" type="button" :data-test="`action-${a}`"
          :class="SECONDARY.includes(a) ? 'btn-ghost border border-paper-200' : 'btn-primary'"
          :disabled="busy || (a === 'ship' && manualTracking && !tracking)" @click="act(a)">
          {{ a === 'confirm-transfer' && order.status === 'cancelled' ? 'Ghi nhận chuyển khoản đến muộn' : ACTION_LABEL[a] }}
        </button>
      </div>
      <p v-if="error" class="field-error mt-3" role="alert">{{ error }}</p>
    </section>

    <form v-if="transferOpen" class="card grid gap-3 p-5 ring-1 ring-paper-200 sm:grid-cols-2" data-test="transfer-form" @submit.prevent="act('confirm-transfer', { ...transfer })">
      <p class="font-semibold sm:col-span-2">Xác nhận chuyển khoản thủ công (khi webhook SePay chưa báo)</p>
      <p class="text-sm text-ink-muted sm:col-span-2">Chỉ xác nhận khi sao kê có giao dịch đúng nội dung {{ order.order_code }}. {{ order.status === 'cancelled' ? 'Đơn đã hủy nên tiền được ghi nhận và chuyển sang Đối soát để hoàn cho khách.' : 'Đủ tiền thì đơn tự xác nhận; số tiền khác tổng đơn sẽ chuyển sang đối soát.' }}</p>
      <div><label for="tf-amount" class="label">Số tiền nhận (đ)</label><input id="tf-amount" v-model.number="transfer.amount" type="number" min="1" class="field" required /></div>
      <div><label for="tf-ref" class="label">Mã giao dịch ngân hàng</label><input id="tf-ref" v-model="transfer.reference_code" class="field" required maxlength="64" data-test="transfer-ref" /></div>
      <div class="sm:col-span-2"><label for="tf-note" class="label">Căn cứ xác nhận</label><input id="tf-note" v-model="transfer.note" class="field" required maxlength="1000" placeholder="Ví dụ: sao kê 10:05, đúng nội dung chuyển khoản" data-test="transfer-note" /></div>
      <div class="flex gap-3 sm:col-span-2"><button class="btn-primary" :disabled="busy" data-test="transfer-submit">Xác nhận đã nhận tiền</button><button type="button" class="btn-ghost" @click="transferOpen = false">Đóng</button></div>
    </form>

    <form v-if="receiveOpen" class="card space-y-3 p-5 ring-1 ring-paper-200" @submit.prevent="submitReceive">
      <p class="font-semibold">Kiểm hàng hoàn về</p>
      <p class="text-sm text-ink-muted">Chỉ phần còn bán được được nhập lại kho; phần hỏng ghi nhận để đối chiếu.</p>
      <div v-for="i in order.items" :key="i.sku" class="grid items-center gap-2 text-sm sm:grid-cols-[1fr_auto_auto]">
        <span>{{ i.product_name }} · {{ i.variant_label }} (đặt {{ i.quantity }})</span>
        <label class="flex items-center gap-2">Bán được <input v-model.number="recv.lines[i.variant_id ?? 0].sellable" type="number" min="0" :max="i.quantity" class="field w-20" /></label>
        <label class="flex items-center gap-2">Hỏng <input v-model.number="recv.lines[i.variant_id ?? 0].damaged" type="number" min="0" :max="i.quantity" class="field w-20" /></label>
      </div>
      <div><label for="recv-note" class="label">Ghi chú kiểm hàng</label><input id="recv-note" v-model="recv.note" class="field" required maxlength="500" /></div>
      <div class="flex gap-3"><button class="btn-primary" :disabled="busy">Xác nhận nhận hàng</button><button type="button" class="btn-ghost" @click="receiveOpen = false">Đóng</button></div>
    </form>

    <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
      <div class="min-w-0 space-y-6">
        <!-- Vận chuyển -->
        <section v-if="order.shipment" class="card p-5 ring-1 ring-paper-200 sm:p-6" data-test="admin-shipment">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <h2 class="text-xl">Vận chuyển</h2>
            <span v-if="order.shipment.sandbox || order.shipment.simulated" class="rounded-full bg-bronze-200 px-2.5 py-0.5 text-xs font-semibold">
              {{ order.shipment.sandbox ? 'Viettel Post · môi trường thử nghiệm' : 'Mô phỏng' }}
            </span>
          </div>
          <p v-if="order.shipment_admin?.voided" class="mt-3 rounded-lg bg-bronze-200/60 p-3 text-sm" role="alert">
            Hãng đã hủy hoặc từ chối vận đơn này ({{ order.shipment.status_name }}). Liên hệ Viettel Post hoặc ghi nhận giao không thành công để xử lý tiếp.
          </p>
          <dl class="mt-3 max-w-md space-y-1 text-sm">
            <div class="flex justify-between gap-3"><dt class="text-ink-muted">Trạng thái hãng</dt><dd class="min-w-0 text-right font-medium">{{ order.shipment.status_name || 'Chưa có' }}<span v-if="order.shipment.status_code" class="ml-1 font-mono text-xs text-ink-muted">({{ order.shipment.status_code }})</span></dd></div>
            <div class="flex justify-between gap-3"><dt class="text-ink-muted">Phí khách trả</dt><dd class="tabular-nums">{{ money(order.shipping_fee) }}</dd></div>
            <div v-if="order.shipment_admin?.carrier_fee != null" class="flex justify-between gap-3"><dt class="text-ink-muted">Cước Viettel Post báo</dt><dd class="tabular-nums">{{ money(order.shipment_admin.carrier_fee) }}</dd></div>
          </dl>
          <div class="mt-4"><ShipmentTrack :shipment="order.shipment" /></div>

          <div v-if="order.shipment_admin?.simulation" class="mt-5 rounded-xl border border-dashed border-tea-300 p-4" data-test="simulation">
            <p class="font-semibold">Mô phỏng hành trình</p>
            <p class="mt-1 text-sm text-ink-muted">Ghi trạng thái bằng đúng mã của Viettel Post và xử lý như khi hãng gửi webhook: 501 hoàn thành đơn (đơn COD ghi nhận đã thu tiền), 505–507 giao không thành công, 508 phát tiếp, 504 chuyển hoàn.</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
              <button v-if="order.shipment_admin.simulation.next" type="button" class="btn-primary px-4 py-2" :disabled="busy" data-test="simulate-next" @click="simulate('next')">
                Bước tiếp theo: {{ order.shipment_admin.simulation.next.name }}
              </button>
              <select v-model="simCode" class="field w-auto! max-w-full py-2 text-sm" aria-label="Chọn trạng thái mô phỏng" data-test="simulate-select">
                <option value="">Chọn trạng thái khác…</option>
                <option v-for="c in order.shipment_admin.simulation.options" :key="c.code" :value="c.code">{{ c.code }} · {{ c.name }}</option>
              </select>
              <button type="button" class="btn-ghost border border-paper-200 px-4 py-2" :disabled="busy || !simCode" data-test="simulate-apply" @click="simulate(simCode)">Ghi trạng thái</button>
            </div>
          </div>
        </section>

        <div class="card overflow-x-auto ring-1 ring-paper-200">
          <table class="w-full min-w-[520px] text-sm">
            <thead class="bg-leaf-50 text-left text-ink-muted"><tr><th class="p-3">Sản phẩm</th><th class="p-3">SKU</th><th class="p-3 text-right">Đơn giá</th><th class="p-3 text-right">SL</th><th class="p-3 text-right">Thành tiền</th></tr></thead>
            <tbody>
              <tr v-for="i in order.items" :key="i.sku" class="border-t border-paper-200">
                <td class="p-3">{{ i.product_name }}<span class="block text-ink-muted">{{ i.variant_label }}</span></td>
                <td class="p-3 font-mono text-xs">{{ i.sku }}</td>
                <td class="p-3 text-right tabular-nums">{{ money(i.unit_price) }}</td>
                <td class="p-3 text-right">{{ i.quantity }}</td>
                <td class="p-3 text-right tabular-nums">{{ money(i.line_total) }}</td>
              </tr>
            </tbody>
          </table>
          <dl class="space-y-1 border-t border-paper-200 p-4 text-sm">
            <div class="flex justify-between"><dt>Tiền hàng</dt><dd class="tabular-nums">{{ money(order.subtotal) }}</dd></div>
            <div class="flex justify-between"><dt>Phí vận chuyển</dt><dd class="tabular-nums">{{ money(order.shipping_fee) }}</dd></div>
            <div class="flex justify-between text-base font-semibold"><dt>Tổng</dt><dd class="tabular-nums">{{ money(order.total_amount) }}</dd></div>
          </dl>
        </div>
        <section><h2 class="text-xl">Lịch sử trạng thái</h2><div class="mt-4"><OrderTimeline :history="order.history ?? []" /></div></section>
      </div>

      <aside class="space-y-5 text-sm">
        <div class="card p-5 ring-1 ring-paper-200">
          <h2 class="font-semibold">Khách hàng</h2>
          <p class="mt-2">{{ order.customer?.name }}</p><p class="text-ink-muted">{{ order.customer?.email }}</p>
          <h2 class="mt-4 font-semibold">Giao đến</h2>
          <p class="mt-2">{{ order.recipient_name }} · {{ order.recipient_phone }}</p><p class="text-ink-muted">{{ order.shipping_address }}</p>
          <p v-if="order.tracking_code && !order.shipment" class="mt-2">Mã vận đơn: <span class="font-mono">{{ order.tracking_code }}</span></p>
          <p v-if="order.note" class="mt-2 rounded bg-leaf-50 p-2">Ghi chú: {{ order.note }}</p>
        </div>
        <div class="card p-5 ring-1 ring-paper-200">
          <h2 class="font-semibold">Thanh toán</h2>
          <p class="mt-2">{{ order.payment_method_label }} · <span class="font-medium">{{ order.payment_status_label }}</span></p>
          <p v-if="!order.payments?.length" class="mt-2 text-ink-muted">Chưa có giao dịch.</p>
          <ul class="mt-2 space-y-2">
            <li v-for="p in order.payments" :key="p.id">{{ p.method.toUpperCase() }} · {{ p.status_label }}<span class="block text-xs text-ink-muted">{{ dateTime(p.created_at) }}{{ p.received_amount ? ` · nhận ${money(p.received_amount)}` : '' }}</span></li>
          </ul>
        </div>
        <div v-if="order.cancellation_requests?.length || order.delivery_failures?.length || order.refunds?.length || order.reconciliations?.length" class="card space-y-3 p-5 ring-1 ring-paper-200">
          <h2 class="font-semibold">Phát sinh</h2>
          <div v-for="c in order.cancellation_requests" :key="`x${c.id}`">Yêu cầu hủy ({{ c.status_label }}): {{ c.reason }}</div>
          <div v-for="(f, i) in order.delivery_failures" :key="`f${i}`">Giao thất bại: {{ f.reason }}<span v-if="f.decision" class="text-ink-muted"> → {{ f.decision === 'redeliver' ? 'giao lại' : 'hoàn về kho' }}</span></div>
          <div v-for="r in order.refunds" :key="`r${r.id}`">Hoàn tiền {{ money(r.amount) }}: {{ r.status }} <RouterLink to="/quan-tri/hoan-tien" class="text-tea-700 underline">xử lý</RouterLink></div>
          <div v-for="r in order.reconciliations" :key="`c${r.id}`">Đối soát: {{ r.reason_label }} ({{ r.status }}) <RouterLink to="/quan-tri/doi-soat" class="text-tea-700 underline">xử lý</RouterLink></div>
        </div>
      </aside>
    </div>

    <ConfirmDialog :open="failOpen" title="Giao không thành công" confirm-label="Ghi nhận" reason-label="Lý do (ví dụ: không liên lạc được người nhận)"
      :busy="busy" :error="error" @confirm="(r) => act('delivery-failed', { reason: r })" @cancel="failOpen = false" />
  </div>
</template>
