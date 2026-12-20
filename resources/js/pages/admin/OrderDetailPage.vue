<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { api, errorMessage, ValidationError } from '@/api/client';
import { dateTime, money } from '@/format';
import type { Order } from '@/types';
import { useUiStore } from '@/stores/ui';
import StatusBadge from '@/components/order/StatusBadge.vue';
import OrderTimeline from '@/components/order/OrderTimeline.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import ShipmentTrack from '@/components/order/ShipmentTrack.vue';

/** Chi tiết đơn cho quản trị viên: nút thao tác theo trạng thái; backend vẫn là nơi kiểm tra quy tắc. */
type AdminOrder = Order & {
  customer?: { name: string; email: string; phone: string | null };
  actions: string[];
  cancellation_requests?: { id: number; reason: string; status: string; status_label: string; admin_note: string | null; created_at: string }[];
  delivery_failures?: { reason: string; decision: string | null; created_at: string }[];
  refunds?: { id: number; amount: number; status: string; reason: string; note: string | null }[];
  reconciliations?: { id: number; reason_label: string; status: string; result: string | null }[];
};
const ACTION_LABEL: Record<string, string> = {
  confirm: 'Xác nhận đơn', process: 'Bắt đầu chuẩn bị hàng', ship: 'Bàn giao vận chuyển', deliver: 'Giao thành công',
  'confirm-transfer': 'Xác nhận đã nhận chuyển khoản', 'delivery-failed': 'Giao không thành công', redeliver: 'Giao lại', 'return-to-stock': 'Hoàn hàng về kho', 'receive-return': 'Nhận hàng hoàn',
};
const route = useRoute();
const ui = useUiStore();
const code = route.params.code as string;
const order = ref<AdminOrder | null>(null);
const busy = ref(false);
const error = ref('');
const tracking = ref('');
const failOpen = ref(false);
const receiveOpen = ref(false);
const transferOpen = ref(false);
const transfer = reactive({ amount: 0, reference_code: '', note: '' });
const recv = reactive({ note: '', lines: {} as Record<number, { sellable: number; damaged: number }> });

const load = async () => (order.value = (await api.get<{ data: AdminOrder }>(`/admin/orders/${encodeURIComponent(code)}`)).data);
onMounted(load);

async function simulate(status: string) {
  busy.value = true;
  error.value = '';
  try {
    order.value = (await api.post<{ data: AdminOrder }>(`/admin/orders/${encodeURIComponent(code)}/shipment/simulate`, { status_code: status })).data;
    ui.toast('Đã ghi trạng thái vận chuyển mô phỏng.');
  } catch (e) {
    error.value = errorMessage(e);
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
  busy.value = true;
  error.value = '';
  try {
    order.value = (await api.post<{ data: AdminOrder }>(`/admin/orders/${encodeURIComponent(code)}/${action}`, body)).data;
    ui.toast(`${ACTION_LABEL[action]}: xong.`);
    failOpen.value = receiveOpen.value = transferOpen.value = false;
  } catch (e) {
    error.value = e instanceof ValidationError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : (e as Error).message;
  } finally {
    busy.value = false;
  }
}
const submitReceive = () =>
  act('receive-return', {
    note: recv.note,
    lines: Object.entries(recv.lines).map(([v, q]) => ({ variant_id: Number(v), sellable_qty: q.sellable, damaged_qty: q.damaged })),
  });
</script>

<template>
  <div v-if="!order" class="h-64 animate-pulse rounded-xl bg-leaf-100" />
  <div v-else>
    <RouterLink to="/quan-tri/don-hang" class="text-sm text-ink-muted hover:text-tea-700">← Đơn hàng</RouterLink>
    <div class="mt-2 flex flex-wrap items-center gap-3">
      <h1 class="font-mono text-3xl">{{ order.order_code }}</h1>
      <StatusBadge :status="order.status" :label="order.status_label" />
    </div>
    <p class="mt-1 text-sm text-ink-muted">Đặt lúc {{ dateTime(order.created_at) }} · {{ order.payment_method_label }} · {{ order.payment_status_label }}</p>

    <div v-if="order.cancellation_requests?.some((c) => c.status === 'pending')" class="mt-4 rounded-lg bg-bronze-200/60 p-4 text-sm">
      Khách đã gửi yêu cầu hủy. Xử lý trong <RouterLink to="/quan-tri/yeu-cau-huy" class="font-semibold underline">Yêu cầu hủy</RouterLink> trước khi xác nhận đơn.
    </div>

    <div v-if="order.actions.length" class="card mt-6 flex flex-wrap items-end gap-3 p-5 ring-1 ring-paper-200" data-test="order-actions">
      <div v-if="order.actions.includes('ship')">
        <label for="tracking" class="label">Mã vận đơn nhập tay (để trống để tạo vận đơn tự động)</label>
        <input id="tracking" v-model="tracking" class="field w-72" maxlength="50" />
      </div>
      <button v-for="a in order.actions" :key="a" type="button" :data-test="`action-${a}`"
        :class="['delivery-failed', 'return-to-stock'].includes(a) ? 'btn-ghost border border-paper-200' : 'btn-primary'"
        :disabled="busy" @click="act(a, a === 'ship' ? { tracking_code: tracking || undefined } : {})">{{ a === 'confirm-transfer' && order.status === 'cancelled' ? 'Ghi nhận chuyển khoản đến muộn' : ACTION_LABEL[a] }}</button>
    </div>
    <p v-if="error" class="field-error mt-3" role="alert">{{ error }}</p>

    <form v-if="transferOpen" class="card mt-4 grid gap-3 p-5 ring-1 ring-paper-200 sm:grid-cols-2" data-test="transfer-form" @submit.prevent="act('confirm-transfer', { ...transfer })">
      <p class="font-semibold sm:col-span-2">Xác nhận chuyển khoản thủ công (khi webhook SePay chưa báo)</p>
      <p class="text-sm text-ink-muted sm:col-span-2">Chỉ xác nhận khi sao kê có giao dịch đúng nội dung {{ order.order_code }}. {{ order.status === 'cancelled' ? 'Đơn đã hủy nên tiền được ghi nhận và chuyển sang Đối soát để hoàn cho khách.' : 'Số tiền khác tổng đơn sẽ chuyển sang đối soát.' }}</p>
      <div><label for="tf-amount" class="label">Số tiền nhận (đ)</label><input id="tf-amount" v-model.number="transfer.amount" type="number" min="1" class="field" required /></div>
      <div><label for="tf-ref" class="label">Mã giao dịch ngân hàng</label><input id="tf-ref" v-model="transfer.reference_code" class="field" required maxlength="64" data-test="transfer-ref" /></div>
      <div class="sm:col-span-2"><label for="tf-note" class="label">Căn cứ xác nhận</label><input id="tf-note" v-model="transfer.note" class="field" required maxlength="1000" placeholder="Ví dụ: sao kê 10:05, đúng nội dung chuyển khoản" data-test="transfer-note" /></div>
      <div class="flex gap-3 sm:col-span-2"><button class="btn-primary" :disabled="busy" data-test="transfer-submit">Xác nhận đã nhận tiền</button><button type="button" class="btn-ghost" @click="transferOpen = false">Đóng</button></div>
    </form>

    <form v-if="receiveOpen" class="card mt-4 space-y-3 p-5 ring-1 ring-paper-200" @submit.prevent="submitReceive">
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

    <div class="mt-8 grid gap-8 xl:grid-cols-[1fr_320px]">
      <div class="space-y-8">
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
        <div><h2 class="text-xl">Lịch sử trạng thái</h2><div class="mt-4"><OrderTimeline :history="order.history ?? []" /></div></div>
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
        <div v-if="order.shipment" class="card p-5 ring-1 ring-paper-200" data-test="admin-shipment">
          <h2 class="font-semibold">Vận chuyển</h2>
          <div class="mt-2"><ShipmentTrack :shipment="order.shipment" /></div>
          <div v-if="order.shipment.simulated && order.status === 'shipping'" class="mt-4 flex flex-wrap gap-2">
            <button type="button" class="btn-ghost border border-paper-200 px-3 py-1.5 text-xs" :disabled="busy" data-test="simulate-501" @click="simulate('501')">Mô phỏng: giao thành công</button>
            <button type="button" class="btn-ghost border border-paper-200 px-3 py-1.5 text-xs" :disabled="busy" data-test="simulate-505" @click="simulate('505')">Mô phỏng: giao không thành công</button>
          </div>
        </div>
        <div class="card p-5 ring-1 ring-paper-200">
          <h2 class="font-semibold">Giao dịch</h2>
          <p v-if="!order.payments?.length" class="mt-2 text-ink-muted">Chưa có giao dịch.</p>
          <ul class="mt-2 space-y-2">
            <li v-for="p in order.payments" :key="p.id">{{ p.method.toUpperCase() }} · {{ p.status_label }}<span class="block text-xs text-ink-muted">{{ dateTime(p.created_at) }}{{ p.received_amount ? ` · nhận ${money(p.received_amount)}` : '' }}</span></li>
          </ul>
        </div>
        <div v-if="order.delivery_failures?.length || order.refunds?.length || order.reconciliations?.length" class="card space-y-3 p-5 ring-1 ring-paper-200">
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
