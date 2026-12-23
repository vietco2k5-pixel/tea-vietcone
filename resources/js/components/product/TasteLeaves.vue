<script setup lang="ts">
/** Năm chiếc lá thể hiện độ chát 1–5. */
defineProps<{ value: number }>();
</script>

<template>
  <span class="flex gap-1" role="img" :aria-label="`Độ chát ${value} trên 5`">
    <svg v-for="i in 5" :key="i" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
      <path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15" :fill="i <= value ? 'var(--color-tea-700)' : 'none'" stroke="var(--color-tea-700)" stroke-width="1.5" />
    </svg>
  </span>
</template>
