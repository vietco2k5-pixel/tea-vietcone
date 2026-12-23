<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api } from '@/api/client';
import { money, ORDER_STATUS_OPTIONS as STATUS_OPTIONS } from '@/format';
import StatCard from '@/components/admin/StatCard.vue';
import RevenueBars from '@/components/admin/RevenueBars.vue';

interface Stats {
  products_active: number; variants_low_stock: number; customers_total: number; customers_new_7d: number; contact_messages_new: number;
  revenue_30d: number; orders_30d: number; orders_by_status: Record<string, number>; revenue_14d: { date: string; revenue: number }[];
  top_products: { product_name: string; quantity: number; revenue: number }[];
  pending_actions: { confirm: number; cancel_requests: number; reconciliations: number; refunds: number; returns: number };
}
const stats = ref<Stats | null>(null);
onMounted(async () => (stats.value = (await api.get<{ data: Stats }>('/admin/dashboard')).data));
const todo = computed(() => {
  const p = stats.value?.pending_actions;
  return [
    { label: 'Đơn chờ xác nhận', n: p?.confirm, to: '/quan-tri/don-hang?status=pending_confirmation' },
    { label: 'Yêu cầu hủy', n: p?.cancel_requests, to: '/quan-tri/yeu-cau-huy?status=pending' },
    { label: 'Chờ đối soát', n: p?.reconciliations, to: '/quan-tri/doi-soat?status=pending' },
    { label: 'Chờ hoàn tiền', n: p?.refunds, to: '/quan-tri/hoan-tien?status=pending' },
    { label: 'Yêu cầu trả hàng', n: p?.returns, to: '/quan-tri/tra-hang' },
    { label: 'Tin nhắn liên hệ mới', n: stats.value?.contact_messages_new, to: '/quan-tri/lien-he' },
  ];
});
/** Chỉ hiện việc đang tồn; hết việc thì một dòng xác nhận thay vì cả hàng số 0. */
const pendingTodo = computed(() => todo.value.filter((t) => t.n));
const statusRows = computed(() => STATUS_OPTIONS.map(([v, l]) => ({ v, l, n: stats.value?.orders_by_status[v] ?? 0 })).filter((r) => r.n));
</script>

<template>
  <h1 class="text-2xl sm:text-3xl">Tổng quan</h1>

  <section class="mt-5" aria-labelledby="todo-h">
    <h2 id="todo-h" class="font-sans text-sm font-semibold text-ink-muted">Việc cần xử lý</h2>
    <div v-if="!stats" class="mt-2 h-10 animate-pulse rounded-[10px] bg-leaf-100" />
    <p v-else-if="!pendingTodo.length" class="mt-2 text-sm text-tea-700" data-test="pending-actions">Không còn việc tồn. Mọi đơn và yêu cầu đã được xử lý.</p>
    <ul v-else class="mt-2 flex flex-wrap gap-2" data-test="pending-actions">
      <li v-for="t in pendingTodo" :key="t.to">
        <RouterLink :to="t.to" class="flex items-center gap-2 rounded-lg bg-sun-200/60 px-4 py-2 text-sm font-medium ring-1 ring-sun-500/40 hover:bg-sun-200">
          {{ t.label }}<span class="font-semibold tabular-nums">{{ t.n }}</span>
        </RouterLink>
      </li>
    </ul>
  </section>

  <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" data-test="dashboard-stats">
    <div class="card col-span-2 p-4 ring-1 ring-paper-200 sm:p-5 xl:col-span-1">
      <p class="text-sm text-ink-muted">Doanh thu 30 ngày</p>
      <p class="mt-2 font-semibold text-2xl text-tea-900 tabular-nums sm:text-3xl" data-test="revenue-30d">{{ stats ? money(stats.revenue_30d) : '–' }}</p>
      <p class="mt-1 text-sm text-ink-muted">{{ stats?.orders_30d ?? '–' }} đơn đặt trong 30 ngày</p>
    </div>
    <StatCard label="Sản phẩm đang bán" :value="stats?.products_active ?? null" icon="box" to="/quan-tri/san-pham?status=active" />
    <StatCard label="Sắp hết hàng" :value="stats?.variants_low_stock ?? null" icon="list" tone="warn" to="/quan-tri/ton-kho?low_stock=1" />
    <StatCard label="Khách hàng" :value="stats?.customers_total ?? null" icon="users" to="/quan-tri/khach-hang" class="col-span-2 sm:col-span-1" />
  </div>

  <div class="mt-4 grid gap-4 lg:grid-cols-[1fr_300px]">
    <section class="card min-w-0 p-4 ring-1 ring-paper-200 sm:p-5">
      <h2 class="font-display text-xl">Doanh thu 14 ngày</h2>
      <p class="text-xs text-ink-muted">Đơn hoàn thành, theo ngày hoàn thành</p>
      <div class="mt-4">
        <div v-if="!stats" class="h-52 animate-pulse rounded-[10px] bg-leaf-100" />
        <RevenueBars v-else :data="stats.revenue_14d" />
      </div>
    </section>
    <section class="card p-4 ring-1 ring-paper-200 sm:p-5">
      <h2 class="font-display text-xl">Đơn theo trạng thái</h2>
      <p v-if="stats && !statusRows.length" class="mt-2 text-sm">Chưa có đơn nào.</p>
      <ul class="mt-3 space-y-1.5 text-sm">
        <li v-for="r in statusRows" :key="r.v" class="flex justify-between">
          <RouterLink :to="`/quan-tri/don-hang?status=${r.v}`" class="hover:text-tea-700 hover:underline">{{ r.l }}</RouterLink><span class="tabular-nums">{{ r.n }}</span>
        </li>
      </ul>
    </section>
  </div>

  <section class="card mt-4 p-4 ring-1 ring-paper-200 sm:p-5">
    <h2 class="font-display text-xl">Bán chạy</h2>
    <p v-if="stats && !stats.top_products.length" class="mt-2 text-sm text-ink-muted">Chưa có đơn hoàn thành.</p>
    <ol class="mt-3 divide-y divide-paper-200 text-sm">
      <li v-for="p in stats?.top_products ?? []" :key="p.product_name" class="flex justify-between gap-4 py-2">
        <span class="min-w-0">{{ p.product_name }}</span><span class="text-right whitespace-nowrap text-ink-muted tabular-nums">{{ p.quantity }} sp · {{ money(p.revenue) }}</span>
      </li>
    </ol>
  </section>
</template>
