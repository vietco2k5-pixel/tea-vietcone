<script setup lang="ts">
import { reactive, ref } from 'vue';
import { dateTime, money } from '@/format';
import { useAdminQueue } from '@/composables/useAdminQueue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import Pager from '@/components/admin/Pager.vue';

/** Trả hàng (BPM-22): duyệt/từ chối yêu cầu, rồi kiểm hàng nhận về (bán lại được hoặc hỏng) để hoàn kho và tạo hoàn tiền. */
interface Item { variant_id: number; quantity: number; product_name: string | null; variant_label: string | null; unit_price: number | null }
interface Row {
  id: number; reason: string; reason_label: string; status: string; status_label: string; note: string | null; admin_note: string | null; created_at: string;
  items: Item[]; customer: { name: string; email: string } | null;
  order: { order_code: string; status_label: string; delivery_completed_at: string | null } | null;
}
const q = useAdminQueue<Row>('/admin/returns');
const rejecting = ref<Row | null>(null);
const receiving = ref<number | null>(null);
const recv = reactive({ note: '', lines: {} as Record<number, { sellable: number; damaged: number }> });

const approve = (r: Row) => q.act(r.id, 'approve', {}, 'Đã duyệt yêu cầu trả hàng.');
async function reject(reason: string) {
  if (rejecting.value && (await q.act(rejecting.value.id, 'reject', { admin_note: reason }, 'Đã từ chối yêu cầu trả hàng.'))) rejecting.value = null;
}
function startReceive(r: Row) {
  receiving.value = r.id;
  q.error.value = '';
  recv.note = '';
  recv.lines = Object.fromEntries(r.items.map((i) => [i.variant_id, { sellable: i.quantity, damaged: 0 }]));
}
async function receive(r: Row) {
  const lines = Object.entries(recv.lines).map(([v, x]) => ({ variant_id: Number(v), sellable_qty: x.sellable, damaged_qty: x.damaged }));
  if (await q.act(r.id, 'receive', { lines, note: recv.note || null }, 'Đã nhận hàng trả, hoàn kho và tạo yêu cầu hoàn tiền.')) receiving.value = null;
}
</script>

<template>
  <h1 class="text-3xl">Trả hàng</h1>
  <p class="mt-1 text-ink-muted">Khách gửi yêu cầu trong 3 ngày sau khi nhận hàng; lỗi do cửa hàng (sai hàng, hỏng, thiếu) được nhận sau thời hạn.</p>
  <select v-model="q.status.value" class="field mt-6 w-auto" aria-label="Trạng thái" @change="q.filter">
    <option value="">Mọi trạng thái</option><option value="pending">Chờ duyệt</option><option value="approved">Chờ nhận hàng</option>
    <option value="received">Đã nhận hàng trả</option><option value="rejected">Từ chối</option>
  </select>
  <p v-if="q.loading.value && !q.rows.value.length" class="mt-6 text-ink-muted">Đang tải…</p>
  <p v-else-if="!q.rows.value.length" class="mt-6 text-ink-muted">Không có yêu cầu trả hàng nào.</p>
  <ul class="mt-4 space-y-3">
    <li v-for="r in q.rows.value" :key="r.id" class="card p-5 ring-1 ring-paper-200">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <RouterLink v-if="r.order" :to="`/quan-tri/don-hang/${r.order.order_code}`" class="font-mono font-semibold text-tea-700 hover:underline">{{ r.order.order_code }}</RouterLink>
          <p class="text-sm text-ink-muted">{{ r.customer?.name }}, gửi {{ dateTime(r.created_at) }}<template v-if="r.order?.delivery_completed_at">, nhận hàng {{ dateTime(r.order.delivery_completed_at) }}</template></p>
        </div>
        <div v-if="r.status === 'pending'" class="flex gap-2">
          <button class="btn-ghost px-4 py-1.5" @click="(rejecting = r), (q.error.value = '')">Từ chối</button>
          <button class="btn-primary px-4 py-1.5" :disabled="q.busy.value" @click="approve(r)">Duyệt</button>
        </div>
        <button v-else-if="r.status === 'approved' && receiving !== r.id" class="btn-primary px-4 py-1.5" @click="startReceive(r)">Nhận hàng trả</button>
        <span v-else-if="receiving !== r.id" class="text-sm font-medium text-ink-muted">{{ r.status_label }}</span>
      </div>
      <p class="mt-3"><span class="text-ink-muted">Lý do: </span>{{ r.reason_label }}<template v-if="r.note">. {{ r.note }}</template></p>
      <ul class="mt-2 text-sm">
        <li v-for="i in r.items" :key="i.variant_id">{{ i.quantity }} × {{ i.product_name }} <span class="text-ink-muted">{{ i.variant_label }}</span><span v-if="i.unit_price" class="text-ink-muted">, {{ money(i.unit_price) }}</span></li>
      </ul>
      <p v-if="q.error.value && receiving !== r.id && !rejecting" class="field-error" role="alert">{{ q.error.value }}</p>
      <p v-if="r.admin_note" class="mt-1 text-sm"><span class="text-ink-muted">Phản hồi: </span>{{ r.admin_note }}</p>
      <form v-if="receiving === r.id" class="mt-4 space-y-3 border-t border-paper-200 pt-4" @submit.prevent="receive(r)">
        <p class="text-sm text-ink-muted">Đếm hàng nhận về. Hàng bán lại được sẽ cộng vào kho; hàng hỏng chỉ ghi nhận. Tiền hoàn tính theo tổng số lượng nhận.</p>
        <div v-for="i in r.items" :key="i.variant_id" class="grid items-end gap-3 sm:grid-cols-[1fr_120px_120px]">
          <p class="text-sm">{{ i.product_name }} <span class="text-ink-muted">{{ i.variant_label }} (khách trả {{ i.quantity }})</span></p>
          <label class="text-sm">Bán lại được<input v-model.number="recv.lines[i.variant_id].sellable" type="number" min="0" :max="i.quantity" class="field" /></label>
          <label class="text-sm">Hỏng<input v-model.number="recv.lines[i.variant_id].damaged" type="number" min="0" :max="i.quantity" class="field" /></label>
        </div>
        <label class="block text-sm">Ghi chú kiểm hàng<input v-model="recv.note" class="field" maxlength="500" /></label>
        <p v-if="q.error.value" class="field-error" role="alert">{{ q.error.value }}</p>
        <div class="flex gap-2">
          <button class="btn-primary" :disabled="q.busy.value">Xác nhận đã nhận</button>
          <button type="button" class="btn-ghost" @click="receiving = null">Hủy</button>
        </div>
      </form>
    </li>
  </ul>
  <Pager :meta="q.meta.value" @go="q.go" />
  <ConfirmDialog
    :open="!!rejecting"
    :title="`Từ chối trả hàng ${rejecting?.order?.order_code}`"
    message="Khách sẽ thấy lý do này trong chi tiết đơn."
    confirm-label="Từ chối"
    reason-label="Lý do từ chối"
    :busy="q.busy.value"
    :error="q.error.value"
    @confirm="reject"
    @cancel="rejecting = null"
  />
</template>
