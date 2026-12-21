<script setup lang="ts">
import { dateTime, money } from '@/format';
import type { OrderInfo } from '@/stores/advisor';
import Icon from '@/components/ui/Icon.vue';

defineProps<{ order: OrderInfo }>();
</script>

<template>
  <RouterLink :to="order.url" class="flex w-full max-w-[92%] items-center gap-3 rounded-2xl bg-white p-3 text-sm ring-1 ring-paper-200 hover:ring-tea-300" data-test="order-card">
    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-leaf-100 text-tea-700"><Icon name="truck" :size="20" /></span>
    <span class="min-w-0 flex-1">
      <span class="block font-semibold text-ink">{{ order.code }} <span class="font-normal text-ink-muted">· {{ money(order.total) }}</span></span>
      <span class="block text-xs text-ink-muted">{{ order.status_label }} · {{ order.payment_status_label }}<template v-if="order.placed_at"> · {{ dateTime(order.placed_at) }}</template></span>
    </span>
    <Icon name="chevron" :size="16" class="-rotate-90 text-ink-muted" />
  </RouterLink>
</template>
