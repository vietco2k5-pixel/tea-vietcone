<script setup lang="ts">
import { computed } from 'vue';

/** Nhãn trạng thái đơn, màu theo nhóm: chờ, đang xử lý, xong, có vấn đề. */
const props = defineProps<{ status: string; label: string }>();
const tone = computed(() => {
  if (['completed', 'returned'].includes(props.status)) return 'bg-tea-700 text-white';
  if (['cancelled'].includes(props.status)) return 'bg-paper-200 text-ink-muted';
  if (['delivery_failed', 'pending_verification', 'returning'].includes(props.status)) return 'bg-bronze-200 text-ink';
  if (['pending_payment'].includes(props.status)) return 'bg-bronze-500 text-white';
  return 'bg-leaf-100 text-tea-900';
});
</script>

<template>
  <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap" :class="tone" data-test="status-badge">{{ label }}</span>
</template>
