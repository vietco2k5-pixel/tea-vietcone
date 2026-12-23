<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/api/client';
import { dateTime, money } from '@/format';
import type { Order, Paginated } from '@/types';
import StatusBadge from '@/components/order/StatusBadge.vue';
import Pager from '@/components/admin/Pager.vue';

/** Đơn hàng của tôi (UC-08). */
const page = ref<Paginated<Order> | null>(null);


async function load(p = 1) {

  page.value = await api.get<Paginated<Order>>('/orders', { page: p });
}
onMounted(() => load());
</script>

<template>
  <section>
    <h2 class="text-2xl">Đơn hàng</h2>
    <div v-if="!page" class="mt-6 space-y-3"><div v-for="i in 3" :key="i" class="h-20 animate-pulse rounded-[10px] bg-leaf-100" /></div>
    <div v-else-if="!page.data.length" class="mt-6 rounded-[10px] border border-dashed border-paper-200 p-8">
      <p>Bạn chưa có đơn hàng nào.</p>
      <RouterLink to="/san-pham" class="btn-primary mt-4">Chọn chè</RouterLink>
    </div>
    <ul v-else class="mt-6 space-y-3">
      <li v-for="o in page.data" :key="o.id">
        <RouterLink :to="`/tai-khoan/don-hang/${o.order_code}`" class="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-paper-200 p-4 hover:border-tea-300 sm:p-5" data-test="order-row">
          <div>
            <p class="font-mono font-semibold">{{ o.order_code }}</p>
            <p class="text-sm text-ink-muted">{{ dateTime(o.created_at) }} · {{ o.item_count }} sản phẩm · {{ o.payment_method_label }}</p>
          </div>
          <div class="flex items-center gap-4">
            <span class="font-semibold tabular-nums">{{ money(o.total_amount) }}</span>
            <StatusBadge :status="o.status" :label="o.status_label" />
          </div>
        </RouterLink>
      </li>
    </ul>
    <Pager :meta="page?.meta" @go="load" />
  </section>
</template>
