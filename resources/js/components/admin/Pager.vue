<script setup lang="ts">
defineProps<{ meta?: { current_page: number; last_page: number; total: number } | null }>();
const emit = defineEmits<{ go: [page: number] }>();
</script>

<template>
  <div v-if="meta && meta.last_page > 1" class="mt-4 flex items-center justify-between text-sm text-ink-muted">
    <span>Trang {{ meta.current_page }}/{{ meta.last_page }}, tổng {{ meta.total }}</span>
    <div class="flex gap-2">
      <button class="btn-ghost px-3 py-1.5" :disabled="meta.current_page <= 1" @click="emit('go', meta.current_page - 1)">Trang trước</button>
      <button class="btn-ghost px-3 py-1.5" :disabled="meta.current_page >= meta.last_page" @click="emit('go', meta.current_page + 1)">Trang sau</button>
    </div>
  </div>
</template>
