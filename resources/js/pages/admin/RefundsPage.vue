<script setup lang="ts">
import { reactive, ref } from 'vue';
import { dateTime, money } from '@/format';
import { useAdminQueue } from '@/composables/useAdminQueue';
import Pager from '@/components/admin/Pager.vue';

/** Hoàn tiền (BPM-16): người quản trị chuyển tiền ngoài hệ thống rồi ghi mã tham chiếu, hoặc đánh dấu thất bại. */
interface Row {
  id: number; amount: number; status: string; reason: string; note: string | null; processed_by: string | null; processed_at: string | null; created_at: string;
  order: { order_code: string; payment_method: string; status_label: string; total_amount: number } | null;
}
const STATUS: Record<string, string> = { pending: 'Chờ hoàn', processing: 'Đang hoàn', completed: 'Đã hoàn', failed: 'Hoàn thất bại' };
const q = useAdminQueue<Row>('/admin/refunds');
const editing = ref<number | null>(null);
const form = reactive({ outcome: 'complete' as 'complete' | 'fail', reference_code: '', note: '' });
function start(r: Row) {
  editing.value = r.id;
  q.error.value = '';
  Object.assign(form, { outcome: 'complete', reference_code: '', note: '' });
}
async function submit(r: Row) {
  const ok = form.outcome === 'complete'
    ? await q.act(r.id, 'complete', { reference_code: form.reference_code, note: form.note }, 'Đã ghi nhận hoàn tiền.')
    : await q.act(r.id, 'fail', { note: form.note }, 'Đã đánh dấu hoàn tiền thất bại.');
  if (ok) editing.value = null;
}
</script>

<template>
  <h1 class="text-3xl">Hoàn tiền</h1>
  <p class="mt-1 text-ink-muted">Tạo tự động khi đơn đã thanh toán bị hủy, trả hàng hoặc đối soát kết luận hoàn tiền.</p>
  <select v-model="q.status.value" class="field mt-6 w-auto" aria-label="Trạng thái" @change="q.filter">
    <option value="">Mọi trạng thái</option>
    <option v-for="(l, v) in STATUS" :key="v" :value="v">{{ l }}</option>
  </select>
  <p v-if="q.loading.value && !q.rows.value.length" class="mt-6 text-ink-muted">Đang tải…</p>
  <p v-else-if="!q.rows.value.length" class="mt-6 text-ink-muted">Không có yêu cầu hoàn tiền nào.</p>
  <ul class="mt-4 space-y-3">
    <li v-for="r in q.rows.value" :key="r.id" class="card p-5 ring-1 ring-paper-200">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p class="font-display text-2xl tabular-nums">{{ money(r.amount) }}</p>
          <p class="text-sm text-ink-muted">
            <RouterLink v-if="r.order" :to="`/quan-tri/don-hang/${r.order.order_code}`" class="font-mono text-tea-700 hover:underline">{{ r.order.order_code }}</RouterLink>
            <template v-if="r.order">, {{ r.order.payment_method.toUpperCase() }}, tổng đơn {{ money(r.order.total_amount) }}</template>, tạo {{ dateTime(r.created_at) }}
          </p>
        </div>
        <button v-if="['pending', 'processing'].includes(r.status) && editing !== r.id" class="btn-primary px-4 py-1.5" @click="start(r)">Ghi kết quả</button>
        <span v-else-if="editing !== r.id" class="text-sm font-medium" :class="r.status === 'completed' ? 'text-tea-700' : 'text-danger'">{{ STATUS[r.status] ?? r.status }}</span>
      </div>
      <p class="mt-3"><span class="text-ink-muted">Lý do: </span>{{ r.reason }}</p>
      <p v-if="r.note" class="mt-1 text-sm"><span class="text-ink-muted">Ghi chú: </span>{{ r.note }}<template v-if="r.processed_by"> ({{ r.processed_by }}, {{ dateTime(r.processed_at) }})</template></p>
      <form v-if="editing === r.id" class="mt-4 grid gap-3 border-t border-paper-200 pt-4 sm:grid-cols-2" @submit.prevent="submit(r)">
        <fieldset class="sm:col-span-2">
          <legend class="label">Kết quả</legend>
          <div class="flex flex-wrap gap-4">
            <label class="flex items-center gap-2"><input v-model="form.outcome" type="radio" value="complete" />Đã chuyển tiền cho khách</label>
            <label class="flex items-center gap-2"><input v-model="form.outcome" type="radio" value="fail" />Không hoàn được</label>
          </div>
        </fieldset>
        <div v-if="form.outcome === 'complete'">
          <label :for="`ref-${r.id}`" class="label">Mã giao dịch chuyển khoản</label>
          <input :id="`ref-${r.id}`" v-model="form.reference_code" class="field" required maxlength="64" />
        </div>
        <div class="sm:col-span-2">
          <label :for="`note-${r.id}`" class="label">Ghi chú</label>
          <textarea :id="`note-${r.id}`" v-model="form.note" rows="2" class="field" required />
        </div>
        <p v-if="q.error.value" class="field-error sm:col-span-2" role="alert">{{ q.error.value }}</p>
        <div class="flex gap-2 sm:col-span-2">
          <button class="btn-primary" :disabled="q.busy.value || !form.note.trim() || (form.outcome === 'complete' && !form.reference_code.trim())">Lưu</button>
          <button type="button" class="btn-ghost" @click="editing = null">Hủy</button>
        </div>
      </form>
    </li>
  </ul>
  <Pager :meta="q.meta.value" @go="q.go" />
</template>
