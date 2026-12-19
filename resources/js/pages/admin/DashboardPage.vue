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
  ];
});
const statusRows = computed(() => STATUS_OPTIONS.map(([v, l]) => ({ v, l, n: stats.value?.orders_by_status[v] ?? 0 })).filter((r) => r.n));
</script>

<template>
  <h1 class="text-3xl">Tổng quan</h1>
  <section class="mt-6" aria-labelledby="todo-h">
    <h2 id="todo-h" class="sr-only">Việc cần xử lý</h2>
    <ul class="flex flex-wrap gap-2" data-test="pending-actions">
      <li v-for="t in todo" :key="t.to">
        <RouterLink :to="t.to" class="flex items-center gap-2 rounded-full px-4 py-2 text-sm ring-1"
          :class="t.n ? 'bg-bronze-200/60 font-medium text-ink ring-bronze-500/40' : 'text-ink-muted ring-paper-200'">
          {{ t.label }}<span class="tabular-nums" :class="t.n ? 'font-semibold' : ''">{{ t.n ?? '–' }}</span>
        </RouterLink>
      </li>
    </ul>
  </section>

  <div class="mt-6 grid gap-4 lg:grid-cols-[1fr_320px]">
    <section class="card p-5 ring-1 ring-paper-200">
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-display text-xl">Doanh thu 14 ngày</h2>
        <p class="text-sm text-ink-muted">Chỉ tính đơn hoàn thành, theo ngày hoàn thành</p>
      </div>
      <div class="mt-4">
        <div v-if="!stats" class="h-52 animate-pulse rounded-xl bg-leaf-100" />
        <RevenueBars v-else :data="stats.revenue_14d" />
      </div>
    </section>
    <div class="grid gap-4">
      <div class="card p-5 ring-1 ring-paper-200">
        <p class="text-sm text-ink-muted">Doanh thu 30 ngày</p>
        <p class="mt-2 font-display text-3xl tabular-nums text-tea-900" data-test="revenue-30d">{{ stats ? money(stats.revenue_30d) : '–' }}</p>
        <p class="mt-1 text-sm text-ink-muted">{{ stats?.orders_30d ?? '–' }} đơn đặt trong 30 ngày</p>
      </div>
      <div class="card p-5 ring-1 ring-paper-200">
        <h2 class="text-sm text-ink-muted">Đơn theo trạng thái</h2>
        <p v-if="stats && !statusRows.length" class="mt-2 text-sm">Chưa có đơn nào.</p>
        <ul class="mt-2 space-y-1 text-sm">
          <li v-for="r in statusRows" :key="r.v" class="flex justify-between">
            <RouterLink :to="`/quan-tri/don-hang?status=${r.v}`" class="hover:text-tea-700 hover:underline">{{ r.l }}</RouterLink><span class="tabular-nums">{{ r.n }}</span>
          </li>
        </ul>
      </div>
    </div>
  </div>

  <section class="card mt-4 p-5 ring-1 ring-paper-200">
    <h2 class="font-display text-xl">Bán chạy (đơn hoàn thành)</h2>
    <p v-if="stats && !stats.top_products.length" class="mt-2 text-sm text-ink-muted">Chưa có đơn hoàn thành.</p>
    <ol class="mt-3 divide-y divide-paper-200 text-sm">
      <li v-for="p in stats?.top_products ?? []" :key="p.product_name" class="flex justify-between gap-4 py-2">
        <span>{{ p.product_name }}</span><span class="whitespace-nowrap tabular-nums text-ink-muted">{{ p.quantity }} sp, {{ money(p.revenue) }}</span>
      </li>
    </ol>
  </section>

  <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" data-test="dashboard-stats">
    <StatCard label="Sản phẩm đang bán" :value="stats?.products_active ?? null" icon="box" to="/quan-tri/san-pham?status=active" />
    <StatCard label="Biến thể sắp hết hàng" :value="stats?.variants_low_stock ?? null" icon="list" tone="warn" to="/quan-tri/ton-kho?low_stock=1" />
    <StatCard label="Khách hàng" :value="stats?.customers_total ?? null" icon="users" to="/quan-tri/khach-hang" />
    <StatCard label="Khách mới 7 ngày" :value="stats?.customers_new_7d ?? null" icon="user" />
    <StatCard label="Tin nhắn liên hệ mới" :value="stats?.contact_messages_new ?? null" icon="mail" tone="warn" to="/quan-tri/lien-he" />
  </div>
</template>
