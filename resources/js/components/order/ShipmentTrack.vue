<script setup lang="ts">
import { computed } from 'vue';
import { dateTime } from '@/format';
import type { Shipment } from '@/types';

/** Hành trình vận chuyển do hãng gửi về (mới nhất ở trên). Vận chuyển mô phỏng được ghi rõ. */
const props = defineProps<{ shipment: Shipment }>();
const events = computed(() => [...props.shipment.events].reverse());
</script>

<template>
  <div data-test="shipment-track">
    <p>
      {{ shipment.carrier_label }} · mã vận đơn <span class="font-mono">{{ shipment.tracking_code }}</span>
    </p>
    <p v-if="shipment.simulated" class="mt-1 text-xs text-ink-muted">Cửa hàng đang dùng vận chuyển mô phỏng, hành trình dưới đây chỉ để minh họa.</p>
    <p v-else-if="shipment.sandbox" class="mt-1 text-xs text-ink-muted">Vận đơn tạo trên môi trường thử nghiệm của Viettel Post, hành trình dưới đây được mô phỏng.</p>
    <ol v-if="events.length" class="mt-3 space-y-3 border-l-2 border-leaf-100 pl-4">
      <li v-for="(e, i) in events" :key="`${e.status_code}-${e.occurred_at}-${i}`" class="relative">
        <span class="absolute top-1.5 -left-[21px] size-2.5 rounded-full" :class="i === 0 ? 'bg-tea-700' : 'bg-leaf-100 ring-1 ring-tea-300'" />
        <p class="font-medium text-ink">{{ e.status_name || `Trạng thái ${e.status_code}` }}{{ shipment.simulated || (shipment.sandbox && e.note?.startsWith('Mô phỏng')) ? ' (mô phỏng)' : '' }}</p>
        <p class="text-xs text-ink-muted">{{ dateTime(e.occurred_at) }}<template v-if="e.note"> · {{ e.note }}</template></p>
      </li>
    </ol>
    <p v-else class="mt-2 text-xs text-ink-muted">Chưa có cập nhật từ hãng vận chuyển.</p>
  </div>
</template>
