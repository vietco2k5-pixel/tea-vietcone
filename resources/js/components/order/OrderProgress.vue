<script setup lang="ts">
import { computed } from 'vue';
import Icon from '@/components/ui/Icon.vue';

/**
 * Tiến trình đơn theo luồng xử lý của cửa hàng. Đơn COD bỏ bước thanh toán trước.
 * `reached` = số bước đã xong; bước kế tiếp là bước đang chờ. Nhánh lỗi (giao thất bại, hoàn, hủy) tô màu cảnh báo.
 */
const props = defineProps<{ status: string; online: boolean }>();

const REACHED: Record<string, number> = {
  pending_payment: 1, pending_verification: 1, pending_confirmation: 2, confirmed: 3, processing: 3,
  shipping: 4, delivery_failed: 4, returning: 4, returned: 4, completed: 6, cancelled: 0,
};
const steps = computed(() => {
  const all = [
    { key: 'placed', label: 'Đặt hàng' },
    { key: 'paid', label: 'Thanh toán' },
    { key: 'confirmed', label: 'Xác nhận' },
    { key: 'processing', label: 'Chuẩn bị hàng' },
    { key: 'shipping', label: 'Giao hàng' },
    { key: 'completed', label: 'Hoàn thành' },
  ];
  const reached = REACHED[props.status] ?? 0;
  const issue = ['delivery_failed', 'returning', 'returned', 'pending_verification'].includes(props.status);
  const list = all.map((s, i) => ({ ...s, state: i < reached ? 'done' : i === reached ? (issue ? 'issue' : 'current') : 'todo' }));

  return props.online ? list : list.filter((s) => s.key !== 'paid');
});
const ISSUE_LABEL: Record<string, string> = {
  delivery_failed: 'Giao không thành công', returning: 'Đang hoàn hàng', returned: 'Đã hoàn hàng', pending_verification: 'Chờ đối soát',
};
</script>

<template>
  <div v-if="status === 'cancelled'" class="rounded-[10px] bg-paper-200 px-4 py-3 text-sm font-medium text-ink-muted" data-test="order-progress">Đơn đã hủy</div>
  <!-- Theo bề rộng khung chứa: khung hẹp xếp dọc, khung rộng xếp ngang với nhãn nằm dưới số bước. -->
  <div v-else class="@container">
    <ol class="grid gap-2 @xl:auto-cols-fr @xl:grid-flow-col @xl:gap-0" data-test="order-progress" aria-label="Tiến trình đơn hàng">
      <li v-for="(s, i) in steps" :key="s.key" class="relative flex items-center gap-2 @xl:flex-col @xl:px-1 @xl:text-center" :aria-current="s.state === 'current' ? 'step' : undefined">
        <span
          v-if="i < steps.length - 1" class="absolute top-3.5 left-1/2 hidden h-0.5 w-full -translate-y-1/2 @xl:block"
          :class="s.state === 'done' ? 'bg-tea-700' : 'bg-paper-200'" aria-hidden="true"
        />
        <span
          class="relative flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
          :class="{
            'bg-tea-700 text-white': s.state === 'done',
            'bg-white text-tea-900 ring-2 ring-tea-700': s.state === 'current',
            'bg-son-600 text-white': s.state === 'issue',
            'bg-white text-ink-muted ring-1 ring-paper-200': s.state === 'todo',
          }"
        >
          <Icon v-if="s.state === 'done'" name="check" :size="14" /><template v-else>{{ i + 1 }}</template>
        </span>
        <span class="text-sm" :class="s.state === 'todo' ? 'text-ink-muted' : 'font-medium text-ink'">
          {{ s.state === 'issue' ? ISSUE_LABEL[status] : s.label }}
        </span>
      </li>
    </ol>
  </div>
</template>
