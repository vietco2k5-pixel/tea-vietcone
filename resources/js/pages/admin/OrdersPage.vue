<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/api/client';
import { dateTime, money } from '@/format';
import type { Order } from '@/types';
import DataTable from '@/components/admin/DataTable.vue';
import Pager from '@/components/admin/Pager.vue';
import StatusBadge from '@/components/order/StatusBadge.vue';

/**
 * Danh sách đơn hàng (FR-16) sắp theo luồng xử lý: các thẻ trạng thái kèm số đơn, cột "Việc tiếp theo" nói rõ đơn chờ gì.
 * Lọc thêm theo phương thức thanh toán, tìm theo mã/tên/SĐT.
 */
type Row = Order & { customer?: { name: string; email: string }; actions: string[] };
const TABS: { status: string; label: string; work?: boolean }[] = [
  { status: '', label: 'Tất cả' },
  { status: 'pending_confirmation', label: 'Chờ xác nhận', work: true },
  { status: 'confirmed', label: 'Chờ chuẩn bị', work: true },
  { status: 'processing', label: 'Chờ bàn giao', work: true },
  { status: 'shipping', label: 'Đang giao' },
  { status: 'delivery_failed', label: 'Giao thất bại', work: true },
  { status: 'returning', label: 'Đang hoàn', work: true },
  { status: 'pending_payment', label: 'Chờ thanh toán' },
  { status: 'pending_verification', label: 'Chờ đối soát', work: true },
  { status: 'completed', label: 'Hoàn thành' },
  { status: 'returned', label: 'Đã hoàn' },
  { status: 'cancelled', label: 'Đã hủy' },
];
const NEXT: Record<string, string> = {
  confirm: 'Xác nhận đơn', process: 'Chuẩn bị hàng', ship: 'Bàn giao vận chuyển', deliver: 'Chờ hãng giao', redeliver: 'Giao lại / hoàn kho',
  'receive-return': 'Nhận hàng hoàn', 'confirm-transfer': 'Chờ tiền về',
};

const route = useRoute();
const router = useRouter();
const rows = ref<Row[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const counts = ref<Record<string, number>>({});
const loading = ref(false);
const q = ref((route.query.q as string) ?? '');
const method = ref((route.query.payment_method as string) ?? '');
const status = computed(() => (route.query.status as string) ?? '');
const total = computed(() => Object.values(counts.value).reduce((a, b) => a + b, 0));

async function load() {
  loading.value = true;
  try {
    const r = await api.get<{ data: Row[]; meta: typeof meta.value; counts: Record<string, number> }>('/admin/orders', {
      q: route.query.q as string, status: route.query.status as string, payment_method: route.query.payment_method as string, page: route.query.page as string,
    });
    rows.value = r.data;
    meta.value = r.meta;
    counts.value = r.counts ?? {};
  } finally {
    loading.value = false;
  }
}
watch(() => route.query, load, { immediate: true });
const apply = () => router.replace({ query: { ...route.query, q: q.value || undefined, payment_method: method.value || undefined, page: undefined } });
const tab = (s: string) => router.replace({ query: { ...route.query, status: s || undefined, page: undefined } });
const go = (page: number) => router.replace({ query: { ...route.query, page } });
const nextStep = (r: Row) => (r.pending_cancellation ? 'Xử lý yêu cầu hủy' : r.actions?.[0] ? NEXT[r.actions[0]] : '');
</script>

<template>
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-3xl">Đơn hàng</h1>
      <p class="mt-1 text-sm text-ink-muted">Đơn chuyển khoản QR tự sang "Đã xác nhận" khi SePay báo nhận đủ tiền. Thẻ có chấm là việc cần cửa hàng làm.</p>
    </div>
  </div>

  <nav class="-mx-1 mt-6 flex gap-1.5 overflow-x-auto px-1 pb-1" aria-label="Lọc theo trạng thái" data-test="order-tabs">
    <button v-for="t in TABS" :key="t.status" type="button"
      class="inline-flex shrink-0 items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium whitespace-nowrap ring-1 transition-colors"
      :class="status === t.status ? 'bg-tea-900 text-paper ring-tea-900' : 'bg-white text-ink ring-paper-200 hover:bg-leaf-50'"
      :aria-pressed="status === t.status" @click="tab(t.status)">
      <span v-if="t.work && (counts[t.status] ?? 0) > 0" class="size-1.5 rounded-full" :class="status === t.status ? 'bg-paper' : 'bg-bronze-500'" aria-hidden="true" />
      {{ t.label }}
      <span class="tabular-nums" :class="status === t.status ? 'text-paper/80' : 'text-ink-muted'">{{ t.status ? (counts[t.status] ?? 0) : total }}</span>
    </button>
  </nav>

  <form class="mt-4 flex flex-wrap gap-3" @submit.prevent="apply">
    <input v-model="q" type="search" class="field max-w-xs" placeholder="Mã đơn, tên hoặc SĐT người nhận" aria-label="Tìm đơn" />
    <select v-model="method" class="field w-auto" aria-label="Phương thức" @change="apply">
      <option value="">Mọi phương thức</option><option value="cod">COD</option><option value="vietqr">Chuyển khoản QR (SePay)</option><option value="momo">MoMo (đơn cũ)</option>
    </select>
    <button class="btn-secondary">Tìm</button>
  </form>

  <div class="mt-4">
    <DataTable :rows="rows" :loading="loading" row-key="id" empty="Không có đơn nào khớp bộ lọc."
      :columns="[{ key: 'order_code', label: 'Mã đơn' }, { key: 'recipient_name', label: 'Người nhận' }, { key: 'created_at', label: 'Ngày đặt' },
        { key: 'payment_method_label', label: 'Thanh toán' }, { key: 'total_amount', label: 'Tổng', align: 'right' }, { key: 'status', label: 'Trạng thái' }, { key: 'next', label: 'Việc tiếp theo' }]">
      <template #cell-order_code="{ row }"><RouterLink :to="`/quan-tri/don-hang/${row.order_code}`" class="font-mono font-semibold text-tea-700 hover:underline">{{ row.order_code }}</RouterLink></template>
      <template #cell-recipient_name="{ row }">{{ row.recipient_name }}<span class="block text-xs text-ink-muted">{{ row.recipient_phone }}</span></template>
      <template #cell-created_at="{ row }">{{ dateTime(row.created_at) }}</template>
      <template #cell-payment_method_label="{ row }">{{ row.payment_method === 'vietqr' ? 'QR' : row.payment_method.toUpperCase() }}<span class="block text-xs text-ink-muted">{{ row.payment_status_label }}</span></template>
      <template #cell-total_amount="{ row }"><span class="whitespace-nowrap">{{ money(row.total_amount) }}</span></template>
      <template #cell-status="{ row }">
        <StatusBadge :status="row.status" :label="row.status_label" />
        <span v-if="row.shipment" class="mt-1 block text-xs text-ink-muted">{{ row.shipment.status_name || 'Đã tạo vận đơn' }} · <span class="font-mono">{{ row.shipment.tracking_code }}</span></span>
      </template>
      <template #cell-next="{ row }">
        <RouterLink v-if="nextStep(row)" :to="`/quan-tri/don-hang/${row.order_code}`" class="text-sm font-semibold whitespace-nowrap"
          :class="row.pending_cancellation ? 'text-danger' : 'text-tea-700'">{{ nextStep(row) }} →</RouterLink>
        <span v-else class="text-xs text-ink-muted">—</span>
      </template>
    </DataTable>
    <Pager :meta="meta" @go="go" />
  </div>
</template>
