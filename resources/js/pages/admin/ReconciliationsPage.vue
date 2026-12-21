<script setup lang="ts">
import { reactive, ref } from 'vue';
import { dateTime, money } from '@/format';
import { useAdminQueue } from '@/composables/useAdminQueue';
import Pager from '@/components/admin/Pager.vue';
import SepayPanel from '@/components/admin/SepayPanel.vue';

/** Đơn chờ đối soát (UC-37): quản trị viên kiểm tra sao kê/cổng thanh toán rồi ghi kết luận kèm căn cứ. */
interface Row {
  id: number; reason: string; reason_label: string; status: string; result: string | null; verified_amount: number | null; reference_code: string | null;
  note: string | null; processed_by: string | null; processed_at: string | null; created_at: string;
  order: { order_code: string; status_label: string; payment_method: string; total_amount: number; recipient_name: string } | null;
  payment: { method: string; status: string; request_id: string | null; transaction_code: string | null; expected_amount: number; received_amount: number | null } | null;
}
const RESULT: Record<string, string> = { paid: 'Đã nhận đủ tiền', unpaid: 'Không nhận được tiền', refund: 'Hoàn tiền cho khách' };
const q = useAdminQueue<Row>('/admin/reconciliations');
const editing = ref<number | null>(null);
const form = reactive({ result: 'paid', verified_amount: 0 as number | null, reference_code: '', note: '' });
function start(r: Row) {
  editing.value = r.id;
  q.error.value = '';
  Object.assign(form, { result: 'paid', verified_amount: r.payment?.received_amount ?? r.order?.total_amount ?? null, reference_code: r.payment?.transaction_code ?? '', note: '' });
}
async function submit(r: Row) {
  const ok = await q.act(r.id, 'resolve', { ...form, reference_code: form.reference_code || null }, 'Đã ghi kết luận đối soát.');
  if (ok) editing.value = null;
}
</script>

<template>
  <h1 class="text-3xl">Đối soát thanh toán</h1>
  <p class="mt-1 text-ink-muted">Giao dịch có kết quả mâu thuẫn, quá hạn hoặc chuyển khoản QR (SePay) cần người kiểm tra trước khi xác nhận.</p>
  <SepayPanel @synced="q.load()" />
  <select v-model="q.status.value" class="field mt-6 w-auto" aria-label="Trạng thái" @change="q.filter">
    <option value="">Mọi trạng thái</option><option value="pending">Chờ xử lý</option><option value="resolved">Đã xử lý</option>
  </select>
  <p v-if="q.loading.value && !q.rows.value.length" class="mt-6 text-ink-muted">Đang tải…</p>
  <p v-else-if="!q.rows.value.length" class="mt-6 text-ink-muted">Không có hồ sơ đối soát nào.</p>
  <ul class="mt-4 space-y-3">
    <li v-for="r in q.rows.value" :key="r.id" class="card p-5 ring-1 ring-paper-200" :class="{ 'opacity-75': r.status === 'resolved' && editing !== r.id }">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <RouterLink v-if="r.order" :to="`/quan-tri/don-hang/${r.order.order_code}`" class="font-mono font-semibold text-tea-700 hover:underline">{{ r.order.order_code }}</RouterLink>
          <p class="text-sm text-ink-muted">{{ r.reason_label }}, tạo {{ dateTime(r.created_at) }}</p>
        </div>
        <button v-if="r.status === 'pending' && editing !== r.id" class="btn-primary px-4 py-1.5" @click="start(r)">Ghi kết luận</button>
        <span v-else-if="r.status === 'resolved'" class="text-sm font-medium text-tea-700">{{ RESULT[r.result ?? ''] ?? r.result }}</span>
      </div>
      <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
        <div v-if="r.order"><dt class="inline text-ink-muted">Tổng đơn: </dt><dd class="inline tabular-nums">{{ money(r.order.total_amount) }} ({{ r.order.payment_method.toUpperCase() }}, {{ r.order.status_label.toLowerCase() }})</dd></div>
        <div v-if="r.payment"><dt class="inline text-ink-muted">Cổng ghi nhận: </dt><dd class="inline tabular-nums">{{ r.payment.received_amount != null ? money(r.payment.received_amount) : 'chưa có' }}</dd></div>
        <div v-if="r.payment?.request_id"><dt class="inline text-ink-muted">Mã yêu cầu: </dt><dd class="inline font-mono">{{ r.payment.request_id }}</dd></div>
        <div v-if="r.payment?.transaction_code"><dt class="inline text-ink-muted">Mã giao dịch: </dt><dd class="inline font-mono">{{ r.payment.transaction_code }}</dd></div>
        <div v-if="r.status === 'resolved'" class="sm:col-span-2"><dt class="inline text-ink-muted">Căn cứ: </dt><dd class="inline">{{ r.note }} ({{ r.processed_by }}, {{ dateTime(r.processed_at) }})</dd></div>
      </dl>
      <form v-if="editing === r.id" class="mt-4 grid gap-3 border-t border-paper-200 pt-4 sm:grid-cols-2" @submit.prevent="submit(r)">
        <fieldset class="sm:col-span-2">
          <legend class="label">Kết luận</legend>
          <div class="flex flex-wrap gap-4">
            <label v-for="(l, v) in RESULT" :key="v" class="flex items-center gap-2"><input v-model="form.result" type="radio" :value="v" />{{ l }}</label>
          </div>
        </fieldset>
        <div v-if="form.result !== 'unpaid'">
          <label :for="`amt-${r.id}`" class="label">Số tiền đã xác minh (đ)</label>
          <input :id="`amt-${r.id}`" v-model.number="form.verified_amount" type="number" min="0" class="field" />
        </div>
        <div v-if="form.result === 'paid'">
          <label :for="`ref-${r.id}`" class="label">Mã tham chiếu ngân hàng/cổng</label>
          <input :id="`ref-${r.id}`" v-model="form.reference_code" class="field" maxlength="64" />
        </div>
        <div class="sm:col-span-2">
          <label :for="`note-${r.id}`" class="label">Căn cứ đối soát</label>
          <textarea :id="`note-${r.id}`" v-model="form.note" rows="2" class="field" required placeholder="Ví dụ: sao kê Vietcombank ngày 24/12 có giao dịch 320.000 đ, nội dung đúng mã đơn" />
        </div>
        <p v-if="q.error.value" class="field-error sm:col-span-2" role="alert">{{ q.error.value }}</p>
        <div class="flex gap-2 sm:col-span-2">
          <button class="btn-primary" :disabled="q.busy.value || !form.note.trim()">Lưu kết luận</button>
          <button type="button" class="btn-ghost" @click="editing = null">Hủy</button>
        </div>
      </form>
    </li>
  </ul>
  <Pager :meta="q.meta.value" @go="q.go" />
</template>
