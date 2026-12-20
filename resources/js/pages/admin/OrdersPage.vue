<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/api/client';
import { dateTime, money, ORDER_STATUS_OPTIONS as STATUS_OPTIONS } from '@/format';
import type { Order } from '@/types';
import DataTable from '@/components/admin/DataTable.vue';
import Pager from '@/components/admin/Pager.vue';
import StatusBadge from '@/components/order/StatusBadge.vue';

/** Danh sách đơn hàng (FR-16): lọc theo trạng thái, thanh toán, tìm theo mã/tên/SĐT. */
type Row = Order & { customer?: { name: string; email: string } };
const route = useRoute();
const router = useRouter();
const rows = ref<Row[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const loading = ref(false);
const q = ref((route.query.q as string) ?? '');
const status = ref((route.query.status as string) ?? '');
const method = ref((route.query.payment_method as string) ?? '');

async function load() {
  loading.value = true;
  const r = await api.get<{ data: Row[]; meta: typeof meta.value }>('/admin/orders', {
    q: route.query.q as string, status: route.query.status as string, payment_method: route.query.payment_method as string, page: route.query.page as string,
  });
  rows.value = r.data;
  meta.value = r.meta;
  loading.value = false;
}
watch(() => route.query, load, { immediate: true });
const apply = () => router.replace({ query: { q: q.value || undefined, status: status.value || undefined, payment_method: method.value || undefined } });
const go = (page: number) => router.replace({ query: { ...route.query, page } });
</script>

<template>
  <h1 class="text-3xl">Đơn hàng</h1>
  <form class="mt-6 flex flex-wrap gap-3" @submit.prevent="apply">
    <input v-model="q" type="search" class="field max-w-xs" placeholder="Mã đơn, tên hoặc SĐT người nhận" aria-label="Tìm đơn" />
    <select v-model="status" class="field w-auto" aria-label="Trạng thái" @change="apply">
      <option value="">Mọi trạng thái</option>
      <option v-for="[v, l] in STATUS_OPTIONS" :key="v" :value="v">{{ l }}</option>
    </select>
    <select v-model="method" class="field w-auto" aria-label="Phương thức" @change="apply">
      <option value="">Mọi phương thức</option><option value="cod">COD</option><option value="vietqr">Chuyển khoản QR (SePay)</option><option value="momo">MoMo (đơn cũ)</option>
    </select>
    <button class="btn-secondary">Tìm</button>
  </form>
  <div class="mt-4">
    <DataTable :rows="rows" :loading="loading" row-key="id" empty="Không có đơn nào khớp bộ lọc."
      :columns="[{ key: 'order_code', label: 'Mã đơn' }, { key: 'recipient_name', label: 'Người nhận' }, { key: 'created_at', label: 'Ngày đặt' },
        { key: 'payment_method_label', label: 'Thanh toán' }, { key: 'total_amount', label: 'Tổng', align: 'right' }, { key: 'status', label: 'Trạng thái' }]">
      <template #cell-order_code="{ row }"><RouterLink :to="`/quan-tri/don-hang/${row.order_code}`" class="font-mono font-semibold text-tea-700 hover:underline">{{ row.order_code }}</RouterLink></template>
      <template #cell-recipient_name="{ row }">{{ row.recipient_name }}<span class="block text-xs text-ink-muted">{{ row.recipient_phone }}</span></template>
      <template #cell-created_at="{ row }">{{ dateTime(row.created_at) }}</template>
      <template #cell-payment_method_label="{ row }">{{ row.payment_method.toUpperCase() }}<span class="block text-xs text-ink-muted">{{ row.payment_status_label }}</span></template>
      <template #cell-total_amount="{ row }">{{ money(row.total_amount) }}</template>
      <template #cell-status="{ row }"><StatusBadge :status="row.status" :label="row.status_label" /></template>
    </DataTable>
    <Pager :meta="meta" @go="go" />
  </div>
</template>
