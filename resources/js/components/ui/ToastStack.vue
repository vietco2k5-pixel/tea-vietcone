<script setup lang="ts">
import { useUiStore } from '@/stores/ui';
const ui = useUiStore();
</script>

<template>
  <div class="pointer-events-none fixed top-24 right-4 z-[60] flex w-[min(20rem,calc(100vw-2rem))] flex-col gap-2" aria-live="polite">
    <p
      v-for="t in ui.toasts"
      :key="t.id"
      class="pointer-events-auto rounded-[10px] px-4 py-3 text-sm font-medium shadow-lg"
      :class="{ 'bg-tea-950 text-white': t.tone === 'success', 'bg-danger text-white': t.tone === 'error', 'bg-white text-ink': t.tone === 'info' }"
    >{{ t.text }}</p>
  </div>
</template>
