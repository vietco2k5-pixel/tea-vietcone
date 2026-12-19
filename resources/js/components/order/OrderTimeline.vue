<script setup lang="ts">
import { computed } from 'vue';
import type { OrderHistory } from '@/types';
import { dateTime } from '@/format';

/** Dòng thời gian trạng thái đơn, cũ nhất ở trên. */
const props = defineProps<{ history: OrderHistory[] }>();
const rows = computed(() => [...props.history].sort((a, b) => new Date(a.created_at ?? 0).getTime() - new Date(b.created_at ?? 0).getTime()));
</script>

<template>
  <ol class="relative space-y-5 border-l-2 border-leaf-100 pl-6">
    <li v-for="(h, i) in rows" :key="i" class="relative">
      <span class="absolute top-1 -left-[31px] h-3.5 w-3.5 rounded-full border-2 border-white"
        :class="i === rows.length - 1 ? 'bg-tea-700' : 'bg-tea-300'" aria-hidden="true" />
      <p class="font-semibold">{{ h.to_label }}</p>
      <p class="text-sm text-ink-muted">{{ dateTime(h.created_at) }}</p>
      <p v-if="h.note" class="mt-0.5 text-sm">{{ h.note }}</p>
    </li>
  </ol>
</template>
