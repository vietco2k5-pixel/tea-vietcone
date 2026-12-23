<script setup lang="ts">
import Icon from '@/components/ui/Icon.vue';

defineProps<{ label: string; value: number | string | null; icon: string; to?: string; tone?: 'default' | 'warn' }>();
</script>

<template>
  <component :is="to ? 'RouterLink' : 'div'" :to="to" class="card block p-4 ring-1 ring-paper-200 transition-shadow" :class="{ 'hover:shadow-md': to }">
    <div class="flex items-center justify-between text-ink-muted">
      <span class="text-sm leading-snug">{{ label }}</span>
      <Icon :name="icon" :size="20" :class="tone === 'warn' ? 'text-son-600' : 'text-tea-500'" />
    </div>
    <p class="mt-2 font-semibold tabular-nums text-2xl sm:text-3xl" :class="tone === 'warn' && value ? 'text-sun-600' : 'text-tea-900'">{{ value ?? '–' }}</p>
  </component>
</template>
