<script setup lang="ts">
import TasteLeaves from './TasteLeaves.vue';

/** Thang độ chát 1–5 kèm tên vị (thông tin hiển thị theo FR-04). */
defineProps<{ value: number | null; label?: string }>();
</script>

<template>
  <div v-if="value" class="flex items-center gap-3">
    <span class="text-sm text-ink-muted">Độ chát</span>
    <TasteLeaves :value="value" />
    <span v-if="label" class="text-sm font-medium">{{ label }}</span>
  </div>
</template>
