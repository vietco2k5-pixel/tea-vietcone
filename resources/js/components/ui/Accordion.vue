<script setup lang="ts">
import Icon from './Icon.vue';

/** Mục mở rộng dùng <details> gốc. `sun`: nền vàng nhạt trên khối vàng; mặc định: khung viền trên nền giấy. */
withDefaults(defineProps<{ title: string; open?: boolean; tone?: 'plain' | 'sun' }>(), { tone: 'plain' });
</script>

<template>
  <details :open="open" class="group rounded-[var(--radius-card)]" :class="tone === 'sun' ? 'bg-sun-300' : 'border border-paper-200 bg-white'">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-[var(--radius-card)] px-5 py-4 font-semibold sm:px-6 [&::-webkit-details-marker]:hidden" :class="tone === 'sun' ? 'text-ink' : 'font-display text-xl text-tea-900'">
      {{ title }}
      <Icon name="plus" :size="20" class="shrink-0 group-open:hidden" />
      <Icon name="minus" :size="20" class="hidden shrink-0 group-open:block" />
    </summary>
    <div class="px-5 pb-5 leading-relaxed text-ink/85 sm:px-6 sm:pb-6"><slot /></div>
  </details>
</template>
