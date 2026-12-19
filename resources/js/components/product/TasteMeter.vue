<script setup lang="ts">
/** Thang độ chát 1–5 thể hiện bằng các lá chè (thông tin hiển thị theo FR-04). */
defineProps<{ value: number | null; label?: string }>();
</script>

<template>
  <div v-if="value" class="flex items-center gap-3">
    <span class="text-sm text-ink-muted">Độ chát</span>
    <span class="flex gap-1" role="img" :aria-label="`Độ chát ${value} trên 5`">
      <svg v-for="i in 5" :key="i" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
        <path
          d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"
          :fill="i <= value ? 'var(--color-tea-700)' : 'none'"
          stroke="var(--color-tea-700)"
          stroke-width="1.5"
        />
      </svg>
    </span>
    <span v-if="label" class="text-sm font-medium">{{ label }}</span>
  </div>
</template>
