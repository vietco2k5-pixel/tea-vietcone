<script setup lang="ts">
import { ref } from 'vue';
import { dateTime, money } from '@/format';
import { useAdminQueue } from '@/composables/useAdminQueue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import Pager from '@/components/admin/Pager.vue';

/** Yêu cầu hủy đơn (UC-23): duyệt thì hủy đơn, hoàn kho và tạo yêu cầu hoàn tiền nếu đã thanh toán; từ chối cần lý do. */
interface Row {
  id: number; reason: string; status: string; status_label: string; admin_note: string | null; created_at: string; processed_at: string | null; refund_account: string | null;
  customer: { name: string; email: string } | null;
  order: { order_code: string; status_label: string; payment_method: string; payment_status: string; total_amount: number } | null;
}
const q = useAdminQueue<Row>('/admin/cancellation-requests');
const target = ref<Row | null>(null);
const mode = ref<'approve' | 'reject'>('approve');
const open = (r: Row, m: 'approve' | 'reject') => ((target.value = r), (mode.value = m), (q.error.value = ''));
async function confirm(reason: string) {
  if (!target.value) return;
  const ok = mode.value === 'approve'
    ? await q.act(target.value.id, 'approve', {}, 'Đã duyệt hủy đơn.')
    : await q.act(target.value.id, 'reject', { admin_note: reason }, 'Đã từ chối yêu cầu hủy.');
  if (ok) target.value = null;
}
</script>

<template>
  <h1 class="text-3xl">Yêu cầu hủy đơn</h1>
  <p class="mt-1 text-ink-muted">Khách chỉ gửi yêu cầu khi đơn đã thanh toán hoặc đang chờ xác minh; đơn chưa xác nhận khác được khách tự hủy.</p>
  <select v-model="q.status.value" class="field mt-6 w-auto" aria-label="Trạng thái" @change="q.filter">
    <option value="">Mọi trạng thái</option><option value="pending">Chờ xử lý</option><option value="approved">Đã duyệt</option>
    <option value="rejected">Đã từ chối</option><option value="closed">Đã đóng</option>
  </select>
  <p v-if="q.loading.value && !q.rows.value.length" class="mt-6 text-ink-muted">Đang tải…</p>
  <p v-else-if="!q.rows.value.length" class="mt-6 text-ink-muted">Không có yêu cầu hủy nào.</p>
  <ul class="mt-4 space-y-3">
    <li v-for="r in q.rows.value" :key="r.id" class="card p-5 ring-1 ring-paper-200" :class="{ 'opacity-75': r.status !== 'pending' }">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <RouterLink v-if="r.order" :to="`/quan-tri/don-hang/${r.order.order_code}`" class="font-mono font-semibold text-tea-700 hover:underline">{{ r.order.order_code }}</RouterLink>
          <p class="text-sm text-ink-muted">
            {{ r.customer?.name }}, gửi {{ dateTime(r.created_at) }}<template v-if="r.order">. Đơn {{ r.order.status_label.toLowerCase() }}, {{ money(r.order.total_amount) }}, {{ r.order.payment_method.toUpperCase() }}</template>
          </p>
        </div>
        <div v-if="r.status === 'pending'" class="flex gap-2">
          <button class="btn-ghost px-4 py-1.5" @click="open(r, 'reject')">Từ chối</button>
          <button class="btn-primary px-4 py-1.5" @click="open(r, 'approve')">Duyệt hủy</button>
        </div>
        <span v-else class="text-sm font-medium" :class="r.status === 'approved' ? 'text-tea-700' : 'text-ink-muted'">{{ r.status_label }}</span>
      </div>
      <p class="mt-3"><span class="text-ink-muted">Lý do: </span>{{ r.reason }}</p>
      <p v-if="r.refund_account" class="mt-1 text-sm"><span class="text-ink-muted">Tài khoản nhận hoàn tiền: </span>{{ r.refund_account }}</p>
      <p v-if="r.admin_note" class="mt-1 text-sm"><span class="text-ink-muted">Phản hồi: </span>{{ r.admin_note }}</p>
    </li>
  </ul>
  <Pager :meta="q.meta.value" @go="q.go" />
  <ConfirmDialog
    :open="!!target"
    :title="mode === 'approve' ? `Duyệt hủy ${target?.order?.order_code}` : `Từ chối hủy ${target?.order?.order_code}`"
    :message="mode === 'approve' ? 'Đơn sẽ chuyển sang Đã hủy, hàng được hoàn về kho. Nếu khách đã trả tiền, một yêu cầu hoàn tiền được tạo.' : 'Khách sẽ thấy lý do này trong chi tiết đơn.'"
    :confirm-label="mode === 'approve' ? 'Duyệt hủy' : 'Từ chối'"
    :danger="mode === 'approve'"
    :reason-label="mode === 'reject' ? 'Lý do từ chối' : undefined"
    :busy="q.busy.value"
    :error="q.error.value"
    @confirm="confirm"
    @cancel="target = null"
  />
</template>
